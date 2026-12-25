<?php

namespace App\Services;

use App\Models\Activity;
use App\Models\User;
use BaconQrCode\Renderer\Image\SvgImageBackEnd;
use BaconQrCode\Renderer\ImageRenderer;
use BaconQrCode\Renderer\RendererStyle\RendererStyle;
use BaconQrCode\Writer;
use Illuminate\Contracts\Encryption\DecryptException;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Str;
use SensitiveParameter;

/**
 * Six-digit codes from an authenticator app (TOTP, RFC 6238), plus one-time backup codes for a lost phone.
 */
class TwoFactorService
{
    private const string ALPHABET = 'ABCDEFGHIJKLMNOPQRSTUVWXYZ234567';

    /** Seconds each code lasts; every authenticator app assumes 30. */
    private const int PERIOD = 30;

    private const int BACKUP_CODES = 8;

    public function __construct(private readonly EncryptionService $encryption) {}

    public function newSecret(): string
    {
        return $this->randomText(32);
    }

    /**
     * What the QR code says. On a phone it can also be opened as a link.
     */
    public function uri(User $user, #[SensitiveParameter] string $secret): string
    {
        $issuer = rawurlencode((string) config('app.name'));

        return "otpauth://totp/{$issuer}:".rawurlencode($user->email)."?secret={$secret}&issuer={$issuer}";
    }

    /**
     * Drawn on this server, so the secret never goes to an outside QR service.
     *
     * @return string An address for <img src>.
     */
    public function qrCode(#[SensitiveParameter] string $uri): string
    {
        $svg = (new Writer(new ImageRenderer(new RendererStyle(200, 2), new SvgImageBackEnd)))->writeString($uri);

        return 'data:image/svg+xml;base64,'.base64_encode($svg);
    }

    /**
     * Turn it on, once the code proves that the app was set up correctly.
     *
     * @return list<string>|null The backup codes, readable this one time only; null when the code is wrong.
     */
    public function enable(User $user, #[SensitiveParameter] string $secret, string $code): ?array
    {
        $step = $this->matchingStep($secret, $code);

        if ($step === null) {
            return null;
        }

        return DB::transaction(function () use ($user, $secret, $step): array {
            // A new remember token: a device that was remembered with only a password has to sign in again.
            $user->forceFill([
                'two_factor_secret' => $this->encryption->encrypt($secret),
                'two_factor_step' => $step,
                'remember_token' => Str::random(60),
            ])->saveQuietly();
            Activity::record('updated', $user, ['two_factor_on']);

            return $this->storeBackupCodes($user);
        });
    }

    public function disable(User $user): void
    {
        DB::transaction(function () use ($user): void {
            $user->forceFill(['two_factor_secret' => null, 'two_factor_step' => null, 'two_factor_codes' => null])->saveQuietly();
            Activity::record('updated', $user, ['two_factor_off']);
        });
    }

    /**
     * @return list<string>
     */
    public function renewBackupCodes(User $user): array
    {
        return DB::transaction(function () use ($user): array {
            Activity::record('updated', $user, ['two_factor_codes']);

            return $this->storeBackupCodes($user);
        });
    }

    /**
     * Accepts a code from the app or a backup code. Either works only once.
     */
    public function passes(User $user, string $code): bool
    {
        $code = strtoupper((string) preg_replace('/[\s-]+/', '', $code));

        return preg_match('/^\d{6}$/', $code) === 1 ? $this->useAppCode($user, $code) : $this->useBackupCode($user, $code);
    }

    private function useAppCode(User $user, string $code): bool
    {
        try {
            $step = $this->matchingStep($this->encryption->decrypt((string) $user->two_factor_secret), $code);
        } catch (DecryptException $exception) {
            // APP_SECRET was changed. Backup codes do not depend on it and still work.
            report($exception);

            return false;
        }

        // One statement, so a code that was read over someone's shoulder cannot be used a second time, not even at once.
        return $step !== null && User::query()->toBase()
            ->where('id', $user->id)
            ->where(fn ($query) => $query->whereNull('two_factor_step')->orWhere('two_factor_step', '<', $step))
            ->update(['two_factor_step' => $step]) === 1;
    }

    private function useBackupCode(User $user, string $code): bool
    {
        return DB::transaction(function () use ($user, $code): bool {
            $fresh = User::query()->lockForUpdate()->find($user->id);
            $hashes = $fresh->two_factor_codes ?? [];
            $left = array_values(array_filter($hashes, fn (string $hash): bool => ! hash_equals($hash, hash('sha256', $code))));

            if ($fresh === null || count($left) === count($hashes)) {
                return false;
            }

            $fresh->forceFill(['two_factor_codes' => $left])->saveQuietly();

            return true;
        });
    }

    /**
     * Codes are long and random, so a plain hash cannot be guessed back.
     *
     * @return list<string>
     */
    private function storeBackupCodes(User $user): array
    {
        $codes = array_map(fn (): string => $this->randomText(16), range(1, self::BACKUP_CODES));
        $user->forceFill(['two_factor_codes' => array_map(fn (string $code): string => hash('sha256', $code), $codes)])->saveQuietly();

        return array_map(fn (string $code): string => implode('-', str_split($code, 4)), $codes);
    }

    /**
     * Also accepts the code just before and just after, because phone clocks are never exactly right.
     */
    private function matchingStep(#[SensitiveParameter] string $secret, string $code): ?int
    {
        $now = intdiv(now()->getTimestamp(), self::PERIOD);

        foreach ([$now, $now - 1, $now + 1] as $step) {
            if (hash_equals($this->codeAt($secret, $step), $code)) {
                return $step;
            }
        }

        return null;
    }

    private function codeAt(#[SensitiveParameter] string $secret, int $step): string
    {
        $hash = hash_hmac('sha1', pack('J', $step), $this->decodeBase32($secret), true);
        $offset = ord($hash[19]) & 0xF;
        /** @var array{1: int} $number */
        $number = unpack('N', substr($hash, $offset, 4));

        return str_pad((string) (($number[1] & 0x7FFFFFFF) % 1_000_000), 6, '0', STR_PAD_LEFT);
    }

    private function decodeBase32(#[SensitiveParameter] string $text): string
    {
        $bits = '';

        foreach (str_split($text) as $character) {
            $bits .= str_pad(decbin((int) strpos(self::ALPHABET, $character)), 5, '0', STR_PAD_LEFT);
        }

        return implode('', array_map(fn (string $byte): string => chr((int) bindec($byte)), str_split(substr($bits, 0, intdiv(strlen($bits), 8) * 8), 8)));
    }

    private function randomText(int $length): string
    {
        return implode('', array_map(fn (): string => self::ALPHABET[random_int(0, 31)], range(1, $length)));
    }
}
