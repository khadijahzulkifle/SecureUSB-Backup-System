<?php

namespace App\Services;

use RuntimeException;

/**
 * Implements Hybrid AES-256-CBC + RSA-2048 encryption as documented in the FYP report.
 * - AES-256-CBC encrypts the file data (fast for large files)
 * - RSA-2048 encrypts the AES key (secure key management, OWASP A02)
 */
class EncryptionService
{
    private const AES_CIPHER  = 'aes-256-cbc';
    private const RSA_BITS    = 2048;
    private const RSA_CONFIG  = [
        'digest_alg'       => 'sha256',
        'private_key_bits' => self::RSA_BITS,
        'private_key_type' => OPENSSL_KEYTYPE_RSA,
    ];

    /**
     * Generate an RSA-2048 keypair.
     * Returns ['private_key' => PEM, 'public_key' => PEM]
     */
    public function generateRsaKeypair(): array
    {
        $config = self::RSA_CONFIG;

        // On Windows, OpenSSL requires the openssl.cnf path to be specified explicitly.
        if (PHP_OS_FAMILY === 'Windows') {
            $cnfPath = dirname(PHP_BINARY) . DIRECTORY_SEPARATOR . 'extras' . DIRECTORY_SEPARATOR . 'ssl' . DIRECTORY_SEPARATOR . 'openssl.cnf';
            if (file_exists($cnfPath)) {
                $config['config'] = $cnfPath;
            }
        }

        $res = openssl_pkey_new($config);
        if (!$res) {
            throw new RuntimeException('Failed to generate RSA keypair: ' . openssl_error_string());
        }

        openssl_pkey_export($res, $privateKey, null, $config);
        $details   = openssl_pkey_get_details($res);
        $publicKey = $details['key'];

        return ['private_key' => $privateKey, 'public_key' => $publicKey];
    }

    /**
     * Generate a random 256-bit AES key.
     */
    public function generateAesKey(): string
    {
        return random_bytes(32); // 256 bits
    }

    /**
     * Encrypt the AES key with RSA public key.
     * Returns base64-encoded encrypted key.
     */
    public function encryptAesKey(string $aesKey, string $rsaPublicKey): string
    {
        $encrypted = '';
        if (!openssl_public_encrypt($aesKey, $encrypted, $rsaPublicKey, OPENSSL_PKCS1_OAEP_PADDING)) {
            throw new RuntimeException('RSA key encryption failed: ' . openssl_error_string());
        }
        return base64_encode($encrypted);
    }

    /**
     * Decrypt the AES key with RSA private key.
     */
    public function decryptAesKey(string $encryptedAesKeyB64, string $rsaPrivateKey): string
    {
        $decrypted = '';
        $ciphertext = base64_decode($encryptedAesKeyB64, true);
        if ($ciphertext === false || !openssl_private_decrypt($ciphertext, $decrypted, $rsaPrivateKey, OPENSSL_PKCS1_OAEP_PADDING)) {
            throw new RuntimeException('RSA key decryption failed: ' . openssl_error_string());
        }
        return $decrypted;
    }

    /**
     * Encrypt file contents using AES-256-CBC.
     * Format: base64(iv + ciphertext)
     * Returns the encrypted blob as a string.
     */
    public function encryptFileData(string $plaintext, string $aesKey): string
    {
        $iv         = random_bytes(openssl_cipher_iv_length(self::AES_CIPHER));
        $ciphertext = openssl_encrypt($plaintext, self::AES_CIPHER, $aesKey, OPENSSL_RAW_DATA, $iv);

        if ($ciphertext === false) {
            throw new RuntimeException('AES encryption failed: ' . openssl_error_string());
        }

        // Prepend IV so it can be recovered during decryption
        return base64_encode($iv . $ciphertext);
    }

    /**
     * Decrypt file contents using AES-256-CBC.
     */
    public function decryptFileData(string $encryptedB64, string $aesKey): string
    {
        $raw       = base64_decode($encryptedB64, true);
        if ($raw === false) {
            throw new RuntimeException('Invalid encrypted data encoding.');
        }

        $ivLen     = openssl_cipher_iv_length(self::AES_CIPHER);
        $iv        = substr($raw, 0, $ivLen);
        $ciphertext = substr($raw, $ivLen);

        $plaintext = openssl_decrypt($ciphertext, self::AES_CIPHER, $aesKey, OPENSSL_RAW_DATA, $iv);

        if ($plaintext === false) {
            throw new RuntimeException('AES decryption failed. Wrong key or corrupted data.');
        }

        return $plaintext;
    }

    /**
     * Full encrypt pipeline:
     * 1. Generate AES key
     * 2. Encrypt file data with AES
     * 3. Encrypt AES key with RSA public key
     * Returns ['encrypted_data', 'encrypted_aes_key']
     */
    public function encryptFile(string $fileContents, string $rsaPublicKey): array
    {
        $aesKey          = $this->generateAesKey();
        $encryptedData   = $this->encryptFileData($fileContents, $aesKey);
        $encryptedAesKey = $this->encryptAesKey($aesKey, $rsaPublicKey);

        return [
            'encrypted_data'    => $encryptedData,
            'encrypted_aes_key' => $encryptedAesKey,
        ];
    }

    /**
     * Full decrypt pipeline:
     * 1. Decrypt AES key with RSA private key
     * 2. Decrypt file data with AES key
     */
    public function decryptFile(string $encryptedData, string $encryptedAesKey, string $rsaPrivateKey): string
    {
        $aesKey = $this->decryptAesKey($encryptedAesKey, $rsaPrivateKey);
        return $this->decryptFileData($encryptedData, $aesKey);
    }

    /**
     * Encrypt the RSA private key using the user's password (AES-256-CBC).
     * This protects the private key at rest — OWASP A02.
     */
    public function encryptPrivateKeyWithPassword(string $privateKey, string $password): string
    {
        $key        = hash('sha256', $password, true);
        $iv         = random_bytes(openssl_cipher_iv_length(self::AES_CIPHER));
        $ciphertext = openssl_encrypt($privateKey, self::AES_CIPHER, $key, OPENSSL_RAW_DATA, $iv);

        if ($ciphertext === false) {
            throw new RuntimeException('Failed to encrypt private key.');
        }

        return base64_encode($iv . $ciphertext);
    }

    /**
     * Decrypt the RSA private key using the user's password.
     */
    public function decryptPrivateKeyWithPassword(string $encryptedB64, string $password): string
    {
        $raw        = base64_decode($encryptedB64, true);
        if ($raw === false) {
            throw new RuntimeException('Invalid private key data.');
        }

        $key        = hash('sha256', $password, true);
        $ivLen      = openssl_cipher_iv_length(self::AES_CIPHER);
        $iv         = substr($raw, 0, $ivLen);
        $ciphertext = substr($raw, $ivLen);

        $plaintext = openssl_decrypt($ciphertext, self::AES_CIPHER, $key, OPENSSL_RAW_DATA, $iv);

        if ($plaintext === false) {
            throw new RuntimeException('Failed to decrypt private key. Wrong password?');
        }

        return $plaintext;
    }
}
