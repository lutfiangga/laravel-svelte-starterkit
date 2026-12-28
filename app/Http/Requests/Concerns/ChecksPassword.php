<?php

namespace App\Http\Requests\Concerns;

/**
 * What Password::default() says when a new password is too weak. Pair with <FormField type="password" strict>.
 */
trait ChecksPassword
{
    /**
     * @return array<string, string>
     */
    protected function passwordMessages(): array
    {
        return [
            'password.min' => 'Kata sandi minimal :min karakter.',
            'password.mixed' => 'Kata sandi harus punya huruf besar dan huruf kecil.',
            'password.numbers' => 'Kata sandi harus punya angka.',
            'password.symbols' => 'Kata sandi harus punya simbol, misalnya ! atau -.',
            'password.uncompromised' => 'Kata sandi ini pernah bocor di internet. Pakai yang lain.',
        ];
    }
}
