<?php

namespace App\Http\Requests;

class ForgotPasswordRequest extends BaseRequest
{
    public function authorize(): bool
    {
        return true;
    }

    public function rules(): array
    {
        return [
            'email' => ['required', 'string', 'email', 'max:255'],
            ...$this->captchaRules(),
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
            'captcha.*' => 'Tunggu sampai pemeriksaan keamanan selesai, lalu coba lagi.',
        ];
    }
}
