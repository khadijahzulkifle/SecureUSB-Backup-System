<?php

namespace App\Http\Controllers;

use App\Models\BackupLog;
use App\Models\EncryptionKey;
use App\Services\AuditService;
use App\Services\EncryptionService;
use Illuminate\Http\JsonResponse;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Auth;
use Illuminate\Support\Facades\Storage;
use Illuminate\View\View;

/**
 * Encrypts already-backed-up files using AES-256-CBC + RSA-2048.
 * Separate from backup so the user can review files before encryption.
 * OWASP A02: Cryptographic Failures prevention.
 */
class EncryptController extends Controller
{
    public function __construct(
        private EncryptionService $encryption,
        private AuditService      $audit,
    ) {}

    /**
     * Show pending (unencrypted) backup files ready for encryption.
     */
    public function index(): View
    {
        $user    = Auth::user();
        $pending = BackupLog::where('user_id', $user->id)
                            ->where('encryption_status', 'pending')
                            ->latest('backup_time')
                            ->get();

        $encrypted = BackupLog::where('user_id', $user->id)
                              ->where('encryption_status', 'encrypted')
                              ->count();

        $usbDrives = BackupController::detectUsbDrives();

        return view('encrypt.index', compact('pending', 'encrypted', 'usbDrives'));
    }

    /**
     * Encrypt selected backup files with AES-256-CBC + RSA-2048.
     * Private key is encrypted with user's derived key and stored securely.
     */
    public function store(Request $request): RedirectResponse|JsonResponse
    {
        $request->validate([
            'backup_ids'   => ['required', 'array', 'min:1'],
            'backup_ids.*' => ['required', 'integer'],
        ]);

        $user  = Auth::user();
        $count = 0;
        $errors = [];
        $encryptedFiles = [];

        foreach ($request->input('backup_ids') as $backupId) {
            $backup = BackupLog::where('id', $backupId)
                               ->where('user_id', $user->id)
                               ->where('encryption_status', 'pending')
                               ->first();

            if (!$backup) {
                continue;
            }

            if (!$backup->original_file_path || !Storage::disk('local')->exists($backup->original_file_path)) {
                $errors[] = "File not found: {$backup->file_name}";
                continue;
            }

            try {
                $contents = Storage::disk('local')->get($backup->original_file_path);

                // 1. Generate RSA-2048 keypair
                $keypair = $this->encryption->generateRsaKeypair();

                // 2. Encrypt the file with AES-256, wrap AES key with RSA public key
                $result = $this->encryption->encryptFile($contents, $keypair['public_key']);

                // 3. Encrypt RSA private key with user's derived key (password-based KDF)
                $encPrivateKey = $this->encryption->encryptPrivateKeyWithPassword(
                    $keypair['private_key'],
                    substr($user->password, 0, 32)
                );

                // 4. Store key record
                $keyRecord = EncryptionKey::create([
                    'user_id'           => $user->id,
                    'aes_key_encrypted' => $encPrivateKey,
                    'rsa_public_key'    => $keypair['public_key'],
                ]);

                // 5. Save encrypted file blob as .enc
                $encFilename = pathinfo($backup->file_name, PATHINFO_FILENAME)
                             . '_' . time() . '.enc';
                $encPath     = 'encrypted/' . $user->id . '/' . $encFilename;

                $encBlob = json_encode([
                    'encrypted_data'    => $result['encrypted_data'],
                    'encrypted_aes_key' => $result['encrypted_aes_key'],
                    'key_id'            => $keyRecord->id,
                    'original_name'     => $backup->file_name,
                ]);

                Storage::disk('local')->put($encPath, $encBlob);

                // 6. Delete original plaintext file from local storage (security)
                Storage::disk('local')->delete($backup->original_file_path);

                // 7. Update backup log
                $backup->update([
                    'encryption_key_id'   => $keyRecord->id,
                    'encryption_status'   => 'encrypted',
                    'encrypted_file_path' => $encPath,
                    'original_file_path'  => null,
                ]);

                $encryptedFiles[] = [
                    'encFilename'      => $encFilename,
                    'encContent'       => base64_encode($encBlob),
                    'originalFilename' => $backup->file_name,
                ];

                $count++;
                $this->audit->info('encrypt_success', "Encrypted: {$backup->file_name}");

            } catch (\Throwable $e) {
                $errors[] = "Failed to encrypt {$backup->file_name}: {$e->getMessage()}";
                $this->audit->critical('encrypt_error', $e->getMessage());
            }
        }

        if ($request->expectsJson()) {
            if (!empty($errors) && $count === 0) {
                return response()->json(['error' => implode('; ', $errors)], 422);
            }
            return response()->json([
                'success' => true,
                'count'   => $count,
                'files'   => $encryptedFiles,
                'errors'  => $errors,
            ]);
        }

        if (!empty($errors)) {
            return back()->withErrors($errors);
        }

        return redirect()->route('encrypt.index')
                         ->with('success', "{$count} file(s) encrypted successfully using AES-256-CBC + RSA-2048.");
    }
}
