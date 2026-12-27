<?php

use App\Services\EncryptionService;
use Illuminate\Contracts\Encryption\DecryptException;

dataset('ciphers', ['AES-256-GCM', 'AES-256-CBC', 'AES-128-GCM', 'AES-128-CBC']);

beforeEach(function () {
    config(['app.secret' => 'teks bebas, panjangnya terserah', 'app.secret_cipher' => 'AES-256-CBC']);
});

it('decrypts what it encrypted and never repeats a ciphertext', function (string $cipher) {
    config(['app.secret_cipher' => $cipher]);
    $service = new EncryptionService;
    $payload = $service->encrypt('3174000000000001');

    expect($service->decrypt($payload))->toBe('3174000000000001')
        ->and($service->encrypt('3174000000000001'))->not->toBe($payload);
})->with('ciphers');

it('rejects a payload that was changed', function (string $cipher) {
    config(['app.secret_cipher' => $cipher]);
    $service = new EncryptionService;
    $payload = json_decode(base64_decode($service->encrypt('saldo 100')), true);
    $payload['value'] = base64_encode(str_repeat('x', 16));

    $service->decrypt(base64_encode(json_encode($payload)));
})->with('ciphers')->throws(DecryptException::class);

it('cannot be read with another secret', function () {
    $payload = (new EncryptionService)->encrypt('rahasia');
    config(['app.secret' => 'teks lain']);

    (new EncryptionService)->decrypt($payload);
})->throws(DecryptException::class);

it('refuses to run without a secret and a cipher that notices changes', function (?string $secret, string $cipher) {
    config(['app.secret' => $secret, 'app.secret_cipher' => $cipher]);

    new EncryptionService;
})->with([
    'missing secret' => [null, 'AES-256-CBC'],
    'cipher without a check' => ['teks bebas', 'AES-256-CTR'],
])->throws(RuntimeException::class);
