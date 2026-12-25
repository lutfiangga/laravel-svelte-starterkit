<?php

namespace App\Http\Requests;

class ContactMessageRequest extends BaseRequest
{
    public function authorize(): bool
    {
        return true;
    }

    public function rules(): array
    {
        return [
            'name' => ['required', 'string', 'max:100'],
            'email' => ['required', 'string', 'email', 'max:255'],
            'message' => ['required', 'string', 'min:10', 'max:3000'],
            'attachment' => ['nullable', ...$this->fileRules(['pdf', 'jpg', 'jpeg', 'png'])],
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
            'captcha.*' => 'Tunggu sampai pemeriksaan keamanan selesai, lalu coba lagi.',
            'name.required' => 'Isi nama kamu.',
            'email.required' => 'Isi alamat email kamu.',
            'email.email' => 'Alamat email belum benar. Contoh: nama@email.com.',
            'message.required' => 'Tulis pesan kamu.',
            'message.min' => 'Pesan minimal :min karakter.',
            'attachment.mimes' => 'Lampiran harus berupa PDF, JPG, atau PNG.',
            'attachment.extensions' => 'Lampiran harus berupa PDF, JPG, atau PNG.',
            'attachment.max' => 'Ukuran lampiran maksimal 2 MB.',
            'attachment.uploaded' => 'Lampiran gagal diunggah. Ukuran maksimal 2 MB.',
        ];
    }
}
