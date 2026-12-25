<?php

namespace App\Http\Requests;

use App\Services\CaptchaService;
use App\Services\RemoteFileService;
use Closure;
use Illuminate\Contracts\Validation\ValidationRule;
use Illuminate\Foundation\Http\FormRequest;

abstract class BaseRequest extends FormRequest
{
    /**
     * Upload fields that may also be given as a link, sent as "{field}_link". Pair with <FormField type="file" link>.
     * Signed-in users only: the server does the downloading.
     *
     * @var list<string>
     */
    protected array $fileLinks = [];

    /**
     * Signed-in users only. A public form overrides this, and adds honeypotRules().
     */
    public function authorize(): bool
    {
        return $this->user() !== null;
    }

    /**
     * @return array<string, ValidationRule|array<mixed>|string>
     */
    abstract public function rules(): array;

    /**
     * Fetch pasted links first, so their files pass through the same rules as uploads.
     */
    protected function prepareForValidation(): void
    {
        foreach ($this->user() ? $this->fileLinks : [] as $field) {
            $link = $this->input("{$field}_link");

            if (is_string($link) && $link !== '' && ! $this->hasFile($field)) {
                $this->files->set($field, app(RemoteFileService::class)->fetch($link, $field));
                $this->convertedFiles = null;
            }
        }
    }

    /**
     * Validated input, ready for a service.
     *
     * @return array<string, mixed>
     */
    public function payload(): array
    {
        return $this->safe()->except(['website', 'captcha']);
    }

    /**
     * The record being updated, for Rule::unique(...)->ignore($this->recordId()). Null while creating.
     */
    protected function recordId(): ?string
    {
        return $this->route('id');
    }

    /**
     * Checks the file's real content and its name, so a renamed script is refused.
     *
     * @param  list<string>  $extensions
     * @return list<string>
     */
    protected function fileRules(array $extensions, int $maxKilobytes = 2048): array
    {
        $list = implode(',', $extensions);

        return ['file', "mimes:{$list}", "extensions:{$list}", "max:{$maxKilobytes}"];
    }

    /**
     * Nothing to check while no captcha keys are set in .env. Pair with <BaseForm captcha>.
     *
     * @return array<string, list<mixed>>
     */
    protected function captchaRules(): array
    {
        $captcha = app(CaptchaService::class);

        if (! $captcha->isEnabled()) {
            return [];
        }

        return ['captcha' => ['bail', 'required', 'string', 'max:4096', function (string $attribute, string $value, Closure $fail) use ($captcha): void {
            if (! $captcha->passes($value, $this->ip())) {
                $fail('Pemeriksaan keamanan belum berhasil. Coba sekali lagi.');
            }
        }]];
    }

    /**
     * People never see this field (Honeypot.svelte); bots fill it in and get refused.
     *
     * @return array<string, list<string>>
     */
    protected function honeypotRules(): array
    {
        return ['website' => ['prohibited']];
    }
}
