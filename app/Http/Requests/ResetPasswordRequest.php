<?php

namespace App\Http\Requests;

use Illuminate\Validation\Rules\Password;

class ResetPasswordRequest extends BaseRequest
{
    public function authorize(): bool
    {
        return true;
    }

    public function rules(): array
    {
        return [
            'token' => ['required', 'string', 'max:255'],
            'email' => ['required', 'string', 'email', 'max:255'],
            'password' => ['required', 'string', 'max:255', 'confirmed', Password::default()],
        ];
    }

    /**
     * @return array<string, string>
     */
    public function messages(): array
    {
        return [
            'email.required' => 'Isi alamat email kamu.',
            'email.email' => 'Alamat email belum benar. Contoh: nama@email.com.',
            'password.required' => 'Isi kata sandi baru.',
            'password.min' => 'Kata sandi minimal :min karakter.',
            'password.confirmed' => 'Ulangi kata sandi dengan tulisan yang sama.',
        ];
    }
}
