<?php

namespace App\Services;

use Illuminate\Support\Facades\Storage;
use Illuminate\Support\Facades\Log;
use Exception;

class EncryptionService
{
    /**
     * Master encryption key from environment
     */
    protected string $masterKey;

    /**
     * Encryption algorithm (AES-256-GCM)
     */
    protected string $algorithm;

    public function __construct()
    {
        $this->masterKey = config('app.encryption_master_key') ?? env('ENCRYPTION_MASTER_KEY');
        $this->algorithm = config('app.file_encryption_algorithm') ?? 'AES-256-GCM';

        if (empty($this->masterKey)) {
            throw new Exception('ENCRYPTION_MASTER_KEY is not set in .env');
        }
    }

    /**
     * Encrypt a file and store it on the 'encrypted' disk.
     *
     * @param string $filePath Path to the original file (on local disk)
     * @param string $outputPath Destination filename (without path, will be stored in encrypted disk)
     * @return array{iv: string, auth_tag: string, encrypted_size: int, original_size: int}
     * @throws Exception
     */
    public function encryptFile(string $filePath, string $outputPath): array
    {
        $plaintext = file_get_contents($filePath);
        if ($plaintext === false) {
            throw new Exception('Failed to read file: ' . $filePath);
        }

        // Generate random IV (12 bytes recommended for GCM, but we use 16 for compatibility)
        $iv = openssl_random_pseudo_bytes(16);
        $encryptionKey = hash('sha256', $this->masterKey, true);
        $authTag = '';

        $ciphertext = openssl_encrypt(
            $plaintext,
            $this->algorithm,
            $encryptionKey,
            OPENSSL_RAW_DATA,
            $iv,
            $authTag
        );

        if ($ciphertext === false) {
            throw new Exception('Encryption failed: ' . openssl_error_string());
        }

        // Store the encrypted file (IV + auth tag + ciphertext)
        $encryptedData = $iv . $authTag . $ciphertext;
        Storage::disk('encrypted')->put($outputPath, $encryptedData);

        return [
            'iv' => bin2hex($iv),
            'auth_tag' => bin2hex($authTag),
            'encrypted_size' => strlen($ciphertext),
            'original_size' => strlen($plaintext),
        ];
    }

    /**
     * Decrypt a file from the 'encrypted' disk and save to a local temporary path.
     *
     * @param string $encryptedPath Filename on the encrypted disk
     * @param string $outputPath Local path where decrypted file should be saved
     * @param string $ivHex Initialization vector (hex)
     * @param string $authTagHex Authentication tag (hex)
     * @return bool
     * @throws Exception
     */
    public function decryptFile(string $encryptedPath, string $outputPath, string $ivHex, string $authTagHex): bool
    {
        $encryptedData = Storage::disk('encrypted')->get($encryptedPath);
        if (!$encryptedData) {
            throw new Exception('Failed to read encrypted file: ' . $encryptedPath);
        }

        // Extract components (first 16 bytes IV, next 16 bytes auth tag, rest ciphertext)
        $iv = hex2bin($ivHex);
        $authTag = hex2bin($authTagHex);
        $ciphertext = substr($encryptedData, 32); // skip IV and auth tag

        $encryptionKey = hash('sha256', $this->masterKey, true);
        $plaintext = openssl_decrypt(
            $ciphertext,
            $this->algorithm,
            $encryptionKey,
            OPENSSL_RAW_DATA,
            $iv,
            $authTag
        );

        if ($plaintext === false) {
            throw new Exception('Decryption failed: ' . openssl_error_string());
        }

        file_put_contents($outputPath, $plaintext);
        return true;
    }

    /**
     * Generate a SHA-256 hash of a file (for integrity check).
     *
     * @param string $filePath
     * @return string
     */
    public function generateFileHash(string $filePath): string
    {
        return hash_file('sha256', $filePath);
    }

    /**
     * Verify file integrity by comparing stored hash.
     *
     * @param string $filePath
     * @param string $hash
     * @return bool
     */
    public function verifyFileHash(string $filePath, string $hash): bool
    {
        return hash_file('sha256', $filePath) === $hash;
    }

    /**
     * Securely delete a file (3‑pass overwrite).
     *
     * @param string $filePath
     * @return bool
     */
    public function secureDelete(string $filePath): bool
    {
        if (!file_exists($filePath)) {
            return true;
        }

        try {
            $size = filesize($filePath);
            $fp = fopen($filePath, 'r+');
            if ($fp === false) {
                return false;
            }

            // Three passes of random data
            for ($i = 0; $i < 3; $i++) {
                rewind($fp);
                $random = random_bytes($size);
                fwrite($fp, $random);
                fflush($fp);
            }
            fclose($fp);
            unlink($filePath);
            return true;
        } catch (Exception $e) {
            Log::error('Secure delete failed: ' . $e->getMessage());
            return false;
        }
    }
}