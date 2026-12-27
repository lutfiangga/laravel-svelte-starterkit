<?php

namespace App\Services;

use Illuminate\Contracts\Encryption\DecryptException;
use Illuminate\Encryption\Encrypter;
use RuntimeException;
use SensitiveParameter;

/**
 * Encrypts with APP_CIPHER, keyed by APP_SECRET. A changed value is refused: GCM checks that itself, CBC gets an HMAC.
 */
class EncryptionService
{
    private readonly Encrypter $encrypter;

    public function __construct()
    {
        $cipher = strtolower((string) config('app.secret_cipher'));
        $secret = (string) config('app.secret');

        $keyLength = ['aes-128-cbc' => 16, 'aes-256-cbc' => 32, 'aes-128-gcm' => 16, 'aes-256-gcm' => 32][$cipher] ?? null;

        if ($secret === '' || $keyLength === null) {
            throw new RuntimeException('APP_SECRET is empty or APP_CIPHER is not AES-256-GCM, AES-256-CBC, AES-128-GCM or AES-128-CBC.');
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
