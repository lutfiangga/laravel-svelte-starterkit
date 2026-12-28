<?php

namespace App\Http\Requests;

use App\Http\Requests\Concerns\ChecksPassword;
use Illuminate\Validation\Rule;
use Illuminate\Validation\Rules\Password;

class AccountRequest extends BaseRequest
{
    use ChecksPassword;

    public function rules(): array
    {
        return [
            'name' => ['required', 'string', 'max:100'],
            'email' => ['required', 'string', 'email', 'max:255', Rule::unique('users')->ignore($this->user())],
            'password' => ['nullable', 'string', 'max:255', 'confirmed', Password::default()],
            // Someone at an unlocked computer must not be able to take the account over.
            'current_password' => [
                'bail',
                Rule::requiredIf($this->filled('password') || $this->input('email') !== $this->user()?->email),
                'nullable', 'string', 'current_password',
            ],
        ];
    }

    /**
     * @return array<string, string>
     */
    public function messages(): array
    {
        return [
            'name.required' => 'Isi nama kamu.',
            'email.required' => 'Isi alamat email.',
            'email.email' => 'Alamat email belum benar. Contoh: nama@email.com.',
            'email.unique' => 'Email ini sudah dipakai.',
            ...$this->passwordMessages(),
            'password.confirmed' => 'Ulangi kata sandi baru dengan tulisan yang sama.',
            'current_password.required' => 'Isi kata sandi sekarang untuk mengganti email atau kata sandi.',
            'current_password.current_password' => 'Kata sandi sekarang salah.',
        ];
    }

    public function payload(): array
    {
        return $this->safe()->only(['name', 'email', 'password']);
    }
}
