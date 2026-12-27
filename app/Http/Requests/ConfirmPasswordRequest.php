<?php

namespace App\Http\Requests;

class ConfirmPasswordRequest extends BaseRequest
{
    public function rules(): array
    {
        return [
            'password' => ['required', 'string', 'current_password'],
        ];
    }

    /**
     * @return array<string, string>
     */
    public function messages(): array
    {
        return [
            'password.required' => 'Isi kata sandi kamu.',
            'password.current_password' => 'Kata sandi salah.',
        ];
    }
}
