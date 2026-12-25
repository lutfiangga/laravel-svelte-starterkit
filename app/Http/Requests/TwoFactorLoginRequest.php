<?php

namespace App\Http\Requests;

use App\Models\User;
use App\Services\FirewallService;
use App\Services\TwoFactorService;
use Illuminate\Support\Facades\RateLimiter;
use Illuminate\Validation\ValidationException;

class TwoFactorLoginRequest extends BaseRequest
{
    public const string PENDING = 'two_factor_login';

    private const int MINUTES = 10;

    /** Seconds => tries. Six digits can be guessed, so a day's worth of tries is kept small as well. */
    private const array LIMITS = [900 => 5, 86400 => 20];

    public function authorize(): bool
    {
        return true;
    }

    public function rules(): array
    {
        return $this->isMethod('GET') ? [] : ['code' => ['required', 'string', 'max:30']];
    }

    /**
     * @return array<string, string>
     */
    public function messages(): array
    {
        return ['code.required' => 'Isi kodenya.'];
    }

    /**
     * Remember who got the password right, without signing them in.
     */
    public static function start(User $user, bool $remember): void
    {
        session()->put(self::PENDING, [
            'id' => $user->id,
            // Ties this step to the password that was checked, so changing it cancels a login that is halfway.
            'password' => hash('sha256', $user->password),
            'remember' => $remember,
            'expires' => now()->addMinutes(self::MINUTES)->getTimestamp(),
        ]);
    }

    public function pendingUser(): ?User
    {
        $pending = $this->session()->get(self::PENDING);

        if (! is_array($pending) || $pending['expires'] <= now()->getTimestamp()) {
            return null;
        }

        $user = User::query()->whereKey($pending['id'])->first();

        return $user !== null && $user->hasTwoFactor() && hash_equals($pending['password'], hash('sha256', $user->password)) ? $user : null;
    }

    /**
     * Every try is counted before the code is checked, so sending many at once gains nothing.
     *
     * @throws ValidationException
     */
    public function authenticate(User $user): void
    {
        foreach (self::LIMITS as $seconds => $tries) {
            $key = $this->limitKey($user, $seconds);

            if (RateLimiter::hit($key, $seconds) > $tries) {
                app(FirewallService::class)->report($this, 'Percobaan masuk berulang');
                $minutes = (int) ceil(RateLimiter::availableIn($key) / 60);

                throw ValidationException::withMessages(['code' => "Terlalu banyak percobaan. Coba lagi dalam {$minutes} menit."]);
            }
        }

        if (! app(TwoFactorService::class)->passes($user, $this->validated('code'))) {
            throw ValidationException::withMessages(['code' => 'Kode salah atau sudah terpakai. Tunggu kode berikutnya, lalu coba lagi.']);
        }

        foreach (array_keys(self::LIMITS) as $seconds) {
            RateLimiter::clear($this->limitKey($user, $seconds));
        }
    }

    /**
     * Someone who knows the password can use up the tries and lock the owner out. A new password starts a new count,
     * so replacing it both stops them and lets the owner back in.
     */
    private function limitKey(User $user, int $seconds): string
    {
        return "two-factor-{$seconds}:{$user->id}:".substr(hash('sha256', $user->password), 0, 16);
    }
}
