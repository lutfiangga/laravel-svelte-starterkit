<?php

namespace App\Http\Requests;

use App\Models\FirewallRule;
use Closure;
use Illuminate\Validation\Rule;
use Symfony\Component\HttpFoundation\IpUtils;

class FirewallRuleRequest extends BaseRequest
{
    public function rules(): array
    {
        return [
            'ip' => ['bail', 'required', 'string', 'max:50', $this->ipOrRange(...)],
            'action' => ['required', Rule::in(array_keys(FirewallRule::ACTIONS))],
            'reason' => ['nullable', 'string', 'max:255'],
            'expires_at' => ['bail', 'nullable', 'string', 'date', 'after:now'],
        ];
    }

    /**
     * @return array<string, string>
     */
    public function messages(): array
    {
        return [
            'ip.required' => 'Isi alamat IP.',
            'expires_at.after' => 'Pilih waktu yang belum lewat.',
        ];
    }

    private function ipOrRange(string $attribute, string $value, Closure $fail): void
    {
        [$ip, $prefix] = [...explode('/', $value, 2), null];
        $isV6 = filter_var($ip, FILTER_VALIDATE_IP, FILTER_FLAG_IPV6) !== false;
        // Wider ranges would shut out whole countries by a typing mistake.
        $prefixIsValid = $prefix === null
            || (ctype_digit($prefix) && (int) $prefix >= ($isV6 ? 32 : 16) && (int) $prefix <= ($isV6 ? 128 : 32));

        if (filter_var($ip, FILTER_VALIDATE_IP) === false || ! $prefixIsValid) {
            $fail('Alamat IP belum benar. Contoh: 203.0.113.7 atau 203.0.113.0/24.');
        } elseif ($this->input('action') === 'block' && array_any([(string) $this->ip(), ...$this->attributes->get('networks', [])], fn (string $own): bool => IpUtils::checkIp($own, $value))) {
            $fail('Ini alamat IP kamu sendiri. Kalau diblokir, kamu tidak bisa masuk lagi.');
        }
    }
}
