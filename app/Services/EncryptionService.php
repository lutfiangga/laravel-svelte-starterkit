<?php

namespace App\Services;

use Illuminate\Contracts\Encryption\DecryptException;
use Illuminate\Encryption\Encrypter;
use RuntimeException;
use SensitiveParameter;

/**
 * Encrypts with APP_CIPHER and signs with HMAC-SHA256, both keyed by APP_SECRET.
 */
class EncryptionService
{
    private readonly Encrypter $encrypter;

    public function __construct()
    {
        $cipher = strtolower((string) config('app.secret_cipher'));
        $secret = (string) config('app.secret');

        // GCM ciphers are left out because Laravel does not add an HMAC to them.
        $keyLength = ['aes-128-cbc' => 16, 'aes-256-cbc' => 32][$cipher] ?? null;

        if ($secret === '' || $keyLength === null) {
            throw new RuntimeException('APP_SECRET is empty or APP_CIPHER is not AES-128-CBC or AES-256-CBC.');
        }

        // APP_SECRET may be any text; HKDF turns it into a key of the exact length the cipher needs.
        $this->encrypter = new Encrypter(hash_hkdf('sha256', $secret, $keyLength, 'app-secret'), $cipher);
    }

    public function encrypt(#[SensitiveParameter] string $value): string
    {
        return $this->encrypter->encryptString($value);
    }

    /**
     * @throws DecryptException when the value was changed or was encrypted with another APP_SECRET
     */
    public function decrypt(string $payload): string
    {
        return $this->encrypter->decryptString($payload);
    }
}
