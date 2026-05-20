<?php

namespace App\Http\Controllers;

use App\Models\BackupLog;
use App\Models\EncryptionKey;
use App\Services\AuditService;
use App\Services\EncryptionService;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;
use Illuminate\Http\Response;
use Illuminate\Http\JsonResponse;
use Illuminate\Support\Facades\Auth;
use Illuminate\Support\Facades\Hash;
use Illuminate\Support\Facades\Storage;
use Illuminate\View\View;

/**
 * Decrypt encrypted backup files.
 * OWASP A01 (access control), A02 (cryptography), A07 (auth required).
 */
class DecryptionController extends Controller
{
    public function __construct(
        private EncryptionService $encryption,
        private AuditService      $audit,
    ) {}

    public function index(): View
    {
        $user = Auth::user();
        $logs = BackupLog::where('user_id', $user->id)
                         ->where('encryption_status', 'encrypted')
                         ->latest('backup_time')
                         ->get();

        $usbDrives = BackupController::detectUsbDrives();

        return view('decryption.index', compact('logs', 'usbDrives'));
    }

    /**
     * Decrypt a backup file and return it as a download.
     * Password is required to decrypt the stored RSA private key.
     * Returns JSON errors on AJAX/fetch requests, redirects otherwise.
     */
    public function decrypt(Request $request): Response|RedirectResponse|JsonResponse
    {
        $request->validate([
            'backup_id' => ['required', 'integer'],
            'password'  => ['required', 'string'],
        ]);

        $ajax   = $request->expectsJson();
        $user   = Auth::user();
        $backup = BackupLog::where('id', $request->input('backup_id'))
                           ->where('user_id', $user->id)
                           ->with('encryptionKey')
                           ->first();

        if (!$backup) {
            $this->audit->warning('decrypt_unauthorized', "Unauthorized decrypt attempt on backup #{$request->input('backup_id')}");
            if ($ajax) return response()->json(['error' => 'Access denied.'], 403);
            abort(403, 'You do not have access to this backup record.');
        }

        if (!$backup->encrypted_file_path || !Storage::disk('local')->exists($backup->encrypted_file_path)) {
            if ($ajax) return response()->json(['error' => 'Encrypted file not found on server.'], 404);
            return back()->withErrors(['backup_id' => 'Encrypted file not found on server.']);
        }

        $keyRecord = $backup->encryptionKey;
        if (!$keyRecord) {
            if ($ajax) return response()->json(['error' => 'Encryption key record not found.'], 404);
            return back()->withErrors(['backup_id' => 'Encryption key record not found.']);
        }

        if (!Hash::check($request->input('password'), $user->password)) {
            $this->audit->warning('decrypt_wrong_password', "Wrong password supplied for backup #{$backup->id} by user {$user->id}");
            if ($ajax) return response()->json(['error' => 'Incorrect password. Cannot decrypt.'], 422);
            return back()->withErrors(['password' => 'Incorrect password. Cannot decrypt.']);
        }

        try {
            $privateKey = $this->encryption->decryptPrivateKeyWithPassword(
                $keyRecord->aes_key_encrypted,
                substr($user->password, 0, 32)
            );
        } catch (\RuntimeException $e) {
            $this->audit->warning('decrypt_key_fail', "Failed to decrypt private key: {$e->getMessage()}");
            if ($ajax) return response()->json(['error' => 'Incorrect password or invalid key. Cannot decrypt.'], 422);
            return back()->withErrors(['password' => 'Incorrect password or invalid key. Cannot decrypt.']);
        }

        $blob = json_decode(Storage::disk('local')->get($backup->encrypted_file_path), true);
        if (!$blob) {
            if ($ajax) return response()->json(['error' => 'Corrupted backup data.'], 422);
            return back()->withErrors(['backup_id' => 'Corrupted backup data.']);
        }

        try {
            $plaintext = $this->encryption->decryptFile(
                $blob['encrypted_data'],
                $blob['encrypted_aes_key'],
                $privateKey
            );
        } catch (\RuntimeException $e) {
            $this->audit->warning('decrypt_fail', "Decryption error: {$e->getMessage()}");
            if ($ajax) return response()->json(['error' => 'Decryption failed. Wrong password or corrupted data.'], 422);
            return back()->withErrors(['password' => 'Decryption failed. Wrong password or corrupted data.']);
        }

        $backup->update(['encryption_status' => 'decrypted']);
        $this->audit->info('decrypt_success', "File decrypted: {$backup->file_name}");

        $token = $request->input('download_token', '');

        return response($plaintext, 200, [
            'Content-Type'        => 'application/octet-stream',
            'Content-Disposition' => 'attachment; filename="' . addslashes($backup->file_name) . '"',
            'Content-Length'      => strlen($plaintext),
        ])->cookie('downloadToken', $token, 1, '/', null, false, false);
    }

    /**
     * Decrypt an uploaded .enc file supplied directly by the user (e.g. from USB).
     * The .enc blob contains key_id; key must belong to the authenticated user.
     */
    public function decryptUpload(Request $request): Response|JsonResponse
    {
        $request->validate([
            'enc_file' => ['required', 'file', 'max:51200'],
            'password' => ['required', 'string'],
        ]);

        $user = Auth::user();
        $file = $request->file('enc_file');

        $blob = json_decode(file_get_contents($file->getRealPath()), true);
        if (!$blob || !isset($blob['encrypted_data'], $blob['encrypted_aes_key'], $blob['key_id'])) {
            return response()->json(['error' => 'Invalid or corrupted .enc file.'], 422);
        }

        // Ensure the key belongs to this user (OWASP A01)
        $keyRecord = EncryptionKey::where('id', $blob['key_id'])
                                  ->where('user_id', $user->id)
                                  ->first();

        if (!$keyRecord) {
            $this->audit->warning('decrypt_upload_unauth', "User {$user->id} tried to decrypt key #{$blob['key_id']}");
            return response()->json(['error' => 'This file does not belong to your account.'], 403);
        }

        if (!Hash::check($request->input('password'), $user->password)) {
            $this->audit->warning('decrypt_upload_wrong_password', "Wrong password for uploaded .enc by user {$user->id}");
            return response()->json(['error' => 'Incorrect password. Cannot decrypt.'], 422);
        }

        try {
            $privateKey = $this->encryption->decryptPrivateKeyWithPassword(
                $keyRecord->aes_key_encrypted,
                substr($user->password, 0, 32)
            );
        } catch (\RuntimeException $e) {
            return response()->json(['error' => 'Incorrect password or invalid key. Cannot decrypt.'], 422);
        }

        try {
            $plaintext = $this->encryption->decryptFile(
                $blob['encrypted_data'],
                $blob['encrypted_aes_key'],
                $privateKey
            );
        } catch (\RuntimeException $e) {
            return response()->json(['error' => 'Decryption failed. Wrong password or corrupted data.'], 422);
        }

        $originalName = $blob['original_name'] ?? pathinfo($file->getClientOriginalName(), PATHINFO_FILENAME);
        $this->audit->info('decrypt_upload_success', "Uploaded .enc decrypted: {$originalName}");

        return response($plaintext, 200, [
            'Content-Type'        => 'application/octet-stream',
            'Content-Disposition' => 'attachment; filename="' . addslashes($originalName) . '"',
            'Content-Length'      => strlen($plaintext),
        ]);
    }
}
