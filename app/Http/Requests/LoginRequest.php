<?php

namespace App\Http\Requests;

use App\Models\User;
use App\Services\FirewallService;
use Illuminate\Support\Facades\Auth;
use Illuminate\Support\Facades\RateLimiter;
use Illuminate\Support\Str;
use Illuminate\Validation\ValidationException;

class LoginRequest extends BaseRequest
{
    public function authorize(): bool
    {
        return true;
    }

    public function rules(): array
    {
        return [
            'email' => ['required', 'string', 'email', 'max:255'],
            'password' => ['required', 'string', 'max:255'],
            'remember' => ['boolean'],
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
            'password.required' => 'Isi kata sandi kamu.',
        ];
    }

    /**
     * Checks the password without signing in. The message never says which part is wrong, so nobody can find out which emails have an account.
     *
     * @throws ValidationException
     */
    public function authenticate(): User
    {
        foreach ($this->limits() as $key => [$maxAttempts]) {
            if (RateLimiter::tooManyAttempts($key, $maxAttempts)) {
                app(FirewallService::class)->report($this, 'Percobaan masuk berulang');
                $minutes = (int) ceil(RateLimiter::availableIn($key) / 60);

                throw ValidationException::withMessages(['email' => "Terlalu banyak percobaan. Coba lagi dalam {$minutes} menit."]);
            }
        }

        $credentials = $this->safe()->only(['email', 'password']);
        $user = Auth::guard('web')->validate($credentials) ? Auth::guard('web')->getLastAttempted() : null;

        if (! $user instanceof User) {
            foreach ($this->limits() as $key => [, $seconds]) {
                RateLimiter::hit($key, $seconds);
            }

            throw ValidationException::withMessages(['email' => 'Email atau kata sandi salah.']);
        }

        RateLimiter::clear(array_key_first($this->limits()));
        // Auth::attempt() would do this too: hash again after BCRYPT_ROUNDS was raised.
        Auth::guard('web')->getProvider()->rehashPasswordIfRequired($user, $credentials);

        return $user;
    }

    /**
     * Three ways to guess passwords, three counters: [failures allowed, within seconds].
     *
     * @return non-empty-array<string, array{int, int}>
     */
    private function limits(): array
    {
        $visitor = FirewallService::visitor((string) $this->ip());
        $email = Str::transliterate(Str::lower($this->string('email')));

        return [
            "login:{$email}|{$visitor}" => [5, 60],
            // One attacker trying many accounts.
            "login-ip:{$visitor}" => [30, 900],
            // Many attackers trying one account. High, so strangers cannot easily lock the owner out.
            "login-email:{$email}" => [100, 3600],
        ];
    }
}
