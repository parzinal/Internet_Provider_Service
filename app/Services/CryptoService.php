<?php

declare(strict_types=1);

namespace App\Services;

use RuntimeException;

final class CryptoService
{
    private string $key;

    public function __construct()
    {
        $appKey = (string) config('app.key', '');
        if ($appKey === '') {
            throw new RuntimeException('APP_KEY is empty. Run scripts/generate_key.php and update .env');
        }

        $decoded = base64_decode($appKey, true);
        if ($decoded === false) {
            throw new RuntimeException('APP_KEY must be a valid base64 value.');
        }

        $this->key = hash('sha256', $decoded, true);
    }

    public function encrypt(?string $plaintext): ?string
    {
        if ($plaintext === null || $plaintext === '') {
            return null;
        }

        $iv = random_bytes(12);
        $ciphertext = openssl_encrypt($plaintext, 'aes-256-gcm', $this->key, OPENSSL_RAW_DATA, $iv, $tag);
        if ($ciphertext === false) {
            throw new RuntimeException('Failed to encrypt data.');
        }

        return base64_encode($iv . $tag . $ciphertext);
    }

    public function decrypt(?string $payload): ?string
    {
        if ($payload === null || $payload === '') {
            return null;
        }

        $raw = base64_decode($payload, true);
        if ($raw === false || strlen($raw) < 28) {
            throw new RuntimeException('Invalid encrypted payload.');
        }

        $iv = substr($raw, 0, 12);
        $tag = substr($raw, 12, 16);
        $ciphertext = substr($raw, 28);

        $plaintext = openssl_decrypt($ciphertext, 'aes-256-gcm', $this->key, OPENSSL_RAW_DATA, $iv, $tag);
        if ($plaintext === false) {
            throw new RuntimeException('Failed to decrypt data.');
        }

        return $plaintext;
    }
}
