<?php

namespace App\Http\Requests;

use App\Models\WafRule;
use Closure;
use Illuminate\Support\Facades\Route;
use Illuminate\Support\Str;
use Illuminate\Validation\Rule;

class WafRuleRequest extends BaseRequest
{
    public function rules(): array
    {
        return [
            'name' => ['required', 'string', 'max:100', Rule::unique('waf_rules')->ignore($this->recordId())->withoutTrashed()],
            'target' => ['required', Rule::in(array_keys(WafRule::TARGETS))],
            'type' => ['required', Rule::in(array_keys(WafRule::TYPES))],
            'pattern' => ['bail', 'required', 'string', 'min:3', 'max:500', 'not_regex:/[\x00-\x1f]/', $this->isSafePattern(...)],
            'action' => ['required', Rule::in(array_keys(WafRule::ACTIONS))],
            'status' => ['required', Rule::in(array_keys(WafRule::STATUSES))],
        ];
    }

    /**
     * @return array<string, string>
     */
    public function messages(): array
    {
        return [
            'name.unique' => 'Nama ini sudah dipakai aturan lain.',
            'pattern.required' => 'Isi pola yang mau diblokir.',
            'pattern.min' => 'Pola terlalu pendek, bisa memblokir pengunjung biasa. Minimal 3 karakter.',
        ];
    }

    /**
     * A rule applies to everybody, signed in or not, so one that matches the site itself would lock everyone out.
     */
    private function isSafePattern(string $attribute, string $value, Closure $fail): void
    {
        $type = $this->input('type') === 'regex' ? 'regex' : 'contains';
        $expression = WafRule::expression($type, $value);

        if (@preg_match($expression, '') === false) {
            $fail('Regex belum benar. Tulis tanpa pembatas di awal dan akhir, contoh: \.(sql|bak)$');

            return;
        }

        if ($this->exhaustsMatchLimit($expression)) {
            $fail('Pola ini terlalu berat (backtracking berlebihan) dan bisa berhenti menyaring saat beban tinggi. Sederhanakan, hindari grup bersarang seperti (.*)+ atau (a+)+.');

            return;
        }

        if ($this->input('target') === 'user_agent') {
            if (preg_match($expression, (string) $this->userAgent()) !== 0) {
                $fail('Pola ini cocok dengan browser yang sedang kamu pakai. Kamu bisa terkunci dari panel.');
            }

            return;
        }

        foreach ($this->ownAddresses() as $address) {
            if (preg_match($expression, $address) !== 0) {
                $fail("Pola ini ikut memblokir halaman aplikasi ini sendiri: {$address}");

                return;
            }
        }
    }

    /**
     * A pattern that already blows the match budget (WafRule::expression sets *LIMIT_MATCH) on a plausible-size input
     * would stop filtering silently under load, so it is refused here instead of being saved and shipped.
     */
    private function exhaustsMatchLimit(string $expression): bool
    {
        foreach ([str_repeat('a', 1500).'!', str_repeat('1', 1500).'!', str_repeat('/', 1500).'!', str_repeat('.', 1500).'!', str_repeat('aA1/', 400).'!'] as $probe) {
            if (@preg_match($expression, $probe) === false && preg_last_error() !== PREG_NO_ERROR) {
                return true;
            }
        }

        return false;
    }

    /**
     * @return list<string>
     */
    private function ownAddresses(): array
    {
        $addresses = [];

        foreach (Route::getRoutes()->getRoutesByName() as $name => $route) {
            if (Str::is(['admin.*', 'home', 'contact*', 'login*', 'logout', 'register*', 'password.*', 'verification.*'], $name)) {
                $addresses[] = '/'.ltrim((string) preg_replace('/\{\w+\??\}/', '01kdayzw3hq8v5n2m7r4t6x9bc', $route->uri()), '/');
            }
        }

        $list = route('admin.dashboard', absolute: false);

        return [...$addresses, "{$list}?page=2&per_page=15&search=kopi&filter[status]=active&sort=name&direction=asc&trashed=1"];
    }
}
