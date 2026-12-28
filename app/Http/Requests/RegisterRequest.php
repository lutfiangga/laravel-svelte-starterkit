<?php

namespace App\Http\Requests;

use App\Http\Requests\Concerns\ChecksPassword;
use Illuminate\Validation\Rule;
use Illuminate\Validation\Rules\Password;

class RegisterRequest extends BaseRequest
{
    use ChecksPassword;

    public function authorize(): bool
    {
        return true;
    }

    public function rules(): array
    {
        return [
            'name' => ['required', 'string', 'max:100'],
            'email' => ['required', 'string', 'email', 'max:255', Rule::unique('users')],
            'password' => ['required', 'string', 'max:255', 'confirmed', Password::default()],
            ...$this->honeypotRules(),
            ...$this->captchaRules(),
        ];
    }

    /**
     * @return array<string, string>
     */
    public function messages(): array
    {
        return [
            'name.required' => 'Isi nama kamu.',
            'email.required' => 'Isi alamat email kamu.',
            'email.email' => 'Alamat email belum benar. Contoh: nama@email.com.',
            'email.unique' => 'Email ini sudah dipakai.',
            'password.required' => 'Isi kata sandi baru.',
            ...$this->passwordMessages(),
            'password.confirmed' => 'Ulangi kata sandi dengan tulisan yang sama.',
            'captcha.*' => 'Tunggu sampai pemeriksaan keamanan selesai, lalu coba lagi.',
        ];
    }
}
