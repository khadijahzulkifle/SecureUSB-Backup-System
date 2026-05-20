<?php

namespace App\Http\Controllers;

use App\Models\BackupLog;
use App\Services\AuditService;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Auth;
use Illuminate\Support\Facades\Storage;
use Illuminate\View\View;

/**
 * Handles file backup (upload & store) — separate from encryption.
 * Files are stored in private (non-web-accessible) storage.
 * Users then use EncryptController to encrypt the backed-up files.
 */
class BackupController extends Controller
{
    private const ALLOWED_MIME = [
        'application/pdf',
        'image/jpeg',
        'image/png',
        'image/gif',
        'application/msword',
        'application/vnd.openxmlformats-officedocument.wordprocessingml.document',
        'application/vnd.ms-excel',
        'application/vnd.openxmlformats-officedocument.spreadsheetml.sheet',
        'text/plain',
    ];

    private const MAX_SIZE_KB = 10240;

    public function __construct(private AuditService $audit) {}

    public function index(): View
    {
        $user    = Auth::user();
        $logs    = BackupLog::where('user_id', $user->id)
                            ->latest('backup_time')
                            ->paginate(10);
        $usbDrives = self::detectUsbDrives();

        return view('backup.index', compact('logs', 'usbDrives'));
    }

    /**
     * Extract drive letter (e.g. "E:") from destination label like "KINGSTON (E:)" or "USB Drive (E:)".
     */
    public static function extractDriveLetter(string $destination): ?string
    {
        if (preg_match('/\(([A-Z]:)\)/i', $destination, $m)) {
            return strtoupper($m[1]);
        }
        return null;
    }

    /**
     * Detect removable USB drives on Windows using wmic.
     * Falls back to common drive letters if wmic is unavailable.
     *
     * @return array<int, array{letter: string, label: string}>
     */
    public static function detectUsbDrives(): array
    {
        $drives = [];

        if (PHP_OS_FAMILY === 'Windows') {
            try {
                $output = shell_exec('wmic logicaldisk where drivetype=2 get deviceid,volumename /format:csv 2>nul');
                if ($output) {
                    foreach (explode("\n", $output) as $line) {
                        $line = trim($line);
                        if (empty($line) || str_starts_with(strtolower($line), 'node')) {
                            continue;
                        }
                        // CSV format: Node,DeviceID,VolumeName
                        $parts = array_map('trim', str_getcsv($line));
                        if (count($parts) >= 2) {
                            $letter = rtrim($parts[1] ?? '', ':');
                            $label  = trim($parts[2] ?? '');
                            if (strlen($letter) === 1 && ctype_alpha($letter)) {
                                $display = $label !== '' ? "{$label} ({$letter}:)" : "USB Drive ({$letter}:)";
                                $drives[] = ['letter' => strtoupper($letter) . ':', 'label' => $display];
                            }
                        }
                    }
                }
            } catch (\Throwable) {
                // Silently fall through to fallback
            }
        }

        // Fallback: no removable drives detected
        if (empty($drives)) {
            $drives = [
                ['letter' => 'E:', 'label' => 'USB Drive (E:)'],
            ];
        }

        return $drives;
    }

    /**
     * Upload files and store them as plaintext backups.
     * Files are stored in private storage and NOT web-accessible.
     */
    public function store(Request $request): RedirectResponse
    {
        $request->validate([
            'files'       => ['required', 'array', 'min:1', 'max:10'],
            'files.*'     => ['required', 'file', 'max:' . self::MAX_SIZE_KB,
                              'mimes:pdf,jpg,jpeg,png,gif,doc,docx,xls,xlsx,txt'],
            'destination' => ['required', 'string', 'max:100'],
        ]);

        $user        = Auth::user();
        $destination = strip_tags($request->input('destination'));
        $count       = 0;

        foreach ($request->file('files') as $file) {
            if (!in_array($file->getMimeType(), self::ALLOWED_MIME, true)) {
                $this->audit->warning('backup_rejected', "Disallowed MIME: " . $file->getMimeType());
                continue;
            }

            // Store file in private/backups/{user_id}/
            $safeName    = preg_replace('/[^a-zA-Z0-9_\-\.]/', '_', $file->getClientOriginalName());
            $storagePath = 'backups/' . $user->id . '/' . time() . '_' . $safeName;
            Storage::disk('local')->put($storagePath, file_get_contents($file->getRealPath()));

            // Copy original file to USB drive under SecureUSB\ folder
            $driveLetter = self::extractDriveLetter($destination);
            if ($driveLetter) {
                $usbFolder = $driveLetter . DIRECTORY_SEPARATOR . 'SecureUSB' . DIRECTORY_SEPARATOR;
                if (!is_dir($usbFolder)) {
                    @mkdir($usbFolder, 0755, true);
                }
                @file_put_contents(
                    $usbFolder . $file->getClientOriginalName(),
                    file_get_contents($file->getRealPath())
                );
            }

            BackupLog::create([
                'user_id'           => $user->id,
                'file_name'         => $file->getClientOriginalName(),
                'file_size'         => $this->humanSize($file->getSize()),
                'mime_type'         => $file->getMimeType(),
                'destination'       => $destination,
                'original_file_path'=> $storagePath,
                'encryption_status' => 'pending',
                'status'            => 'success',
                'backup_time'       => now(),
            ]);

            $count++;
        }

        $this->audit->info('backup_success', "Backed up {$count} file(s) to {$destination}");

        return back()->with('success', "{$count} file(s) backed up successfully. You can now encrypt them.");
    }

    public function history(): View
    {
        $user    = Auth::user();
        $logs    = BackupLog::where('user_id', $user->id)
                            ->with('encryptionKey')
                            ->latest('backup_time')
                            ->paginate(20);
        $allLogs = BackupLog::where('user_id', $user->id)->get(['encryption_status']);

        return view('backup.history', compact('logs', 'allLogs'));
    }

    public function destroy(BackupLog $backup): RedirectResponse
    {
        // A01: ensure user owns this record
        if ($backup->user_id !== Auth::id()) {
            abort(403);
        }

        // Delete stored file if it still exists
        if ($backup->original_file_path && Storage::disk('local')->exists($backup->original_file_path)) {
            Storage::disk('local')->delete($backup->original_file_path);
        }

        $backup->delete();

        $this->audit->info('backup_deleted', "Deleted backup record #{$backup->id}: {$backup->file_name}");

        return back()->with('success', "'{$backup->file_name}' has been deleted.");
    }

    private function humanSize(int $bytes): string
    {
        if ($bytes < 1024)       return $bytes . ' B';
        if ($bytes < 1048576)    return round($bytes / 1024, 1) . ' KB';
        if ($bytes < 1073741824) return round($bytes / 1048576, 1) . ' MB';
        return round($bytes / 1073741824, 2) . ' GB';
    }
}
