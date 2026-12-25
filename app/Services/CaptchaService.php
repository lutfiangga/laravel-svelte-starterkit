<?php

namespace App\Services;

use Illuminate\Support\Facades\Http;
use LogicException;
use Throwable;

class CaptchaService
{
    /**
     * One key without the other is a mistake that would silently leave forms open, so it stops the app instead.
     */
    public function isEnabled(): bool
    {
        $hasSiteKey = filled(config('captcha.site_key'));

        if ($hasSiteKey !== filled(config('captcha.secret_key'))) {
            throw new LogicException('Fill in both CAPTCHA_SITE_KEY and CAPTCHA_SECRET_KEY, or leave both empty.');
        }

        return $hasSiteKey;
    }

    /**
     * What the browser needs to draw the widget. The secret key never leaves the server.
     *
     * @return array{siteKey: string, script: string, global: string}|null
     */
    public function widget(): ?array
    {
        return $this->isEnabled() ? [
            'siteKey' => config('captcha.site_key'),
            'script' => $this->driver()['script'],
            'global' => $this->driver()['global'],
        ] : null;
    }

    /**
     * Sites the content security policy has to allow.
     */
    public function origins(): string
    {
        return $this->isEnabled() ? implode(' ', $this->driver()['origins']) : '';
    }

    /**
     * An unreachable provider counts as failed: letting everyone in is what an attacker would wait for.
     */
    public function passes(string $token, ?string $ip): bool
    {
        try {
            return Http::asForm()->timeout(5)
                ->post($this->driver()['verify'], ['secret' => config('captcha.secret_key'), 'response' => $token, 'remoteip' => $ip])
                ->json('success') === true;
        } catch (Throwable $exception) {
            report($exception);

            return false;
        }
    }

    /**
     * @return array{verify: string, script: string, global: string, origins: list<string>}
     */
    private function driver(): array
    {
        $driver = config('captcha.driver');

        return config("captcha.drivers.{$driver}") ?? throw new LogicException("Unknown CAPTCHA_DRIVER [{$driver}].");
    }
}
