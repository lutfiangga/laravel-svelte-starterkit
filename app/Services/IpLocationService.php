<?php

namespace App\Services;

use Illuminate\Support\Facades\Cache;
use Illuminate\Support\Facades\Http;

/**
 * Where an IP address roughly is, and whose network it belongs to, according to ipwho.is.
 */
class IpLocationService
{
    /**
     * @return array{country: string|null, region: string|null, city: string|null, latitude: float, longitude: float, network: string|null}|null
     */
    public function find(string $ip): ?array
    {
        // Addresses inside an office or on this computer are nowhere on a map.
        if (! filter_var($ip, FILTER_VALIDATE_IP, FILTER_FLAG_NO_PRIV_RANGE | FILTER_FLAG_NO_RES_RANGE)) {
            return null;
        }

        // Null is not kept, so a service that was down is asked again next time.
        return rescue(fn (): ?array => Cache::remember("ip-location:{$ip}", now()->addDay(), fn (): ?array => $this->ask($ip)), report: false);
    }

    /**
     * @return array{country: string|null, region: string|null, city: string|null, latitude: float, longitude: float, network: string|null}|null
     */
    private function ask(string $ip): ?array
    {
        $found = Http::connectTimeout(3)->timeout(5)->get("https://ipwho.is/{$ip}")->throw();

        if ($found->json('success') !== true || ! is_numeric($found->json('latitude')) || ! is_numeric($found->json('longitude'))) {
            return null;
        }

        $text = fn (string $key): ?string => is_string($value = $found->json($key)) && $value !== '' ? mb_substr($value, 0, 100) : null;
        $country = $text('country_code');

        return [
            // The page turns it into a name, which fails on anything else.
            'country' => preg_match('/^[A-Z]{2}$/', (string) $country) ? $country : null,
            'region' => $text('region'),
            'city' => $text('city'),
            'latitude' => (float) $found->json('latitude'),
            'longitude' => (float) $found->json('longitude'),
            'network' => $text('connection.isp') ?? $text('connection.org'),
        ];
    }
}
