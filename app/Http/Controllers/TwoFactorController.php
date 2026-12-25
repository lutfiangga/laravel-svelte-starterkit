<?php

namespace App\Http\Controllers;

use App\Models\User;
use App\Services\EncryptionService;
use App\Services\TwoFactorService;
use Illuminate\Container\Attributes\CurrentUser;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Gate;
use Illuminate\Validation\ValidationException;
use Inertia\Inertia;

/**
 * Two-step login of your own account, and switching it off for someone who lost their phone.
 */
class TwoFactorController extends Controller
{
    public const string SETUP = 'two_factor_setup';

    /** Setting up asks for the password first, so an abandoned setup must not stay open. */
    public const int SETUP_MINUTES = 10;

    public function __construct(private TwoFactorService $twoFactor) {}

    public function store(Request $request, #[CurrentUser] User $user, EncryptionService $encryption): RedirectResponse
    {
        abort_if($user->hasTwoFactor(), 409);
        $this->confirmPassword($request);

        $request->session()->put(self::SETUP, [
            'secret' => $encryption->encrypt($this->twoFactor->newSecret()),
            'expires' => now()->addMinutes(self::SETUP_MINUTES)->getTimestamp(),
        ]);

        return back();
    }

    public function update(Request $request, #[CurrentUser] User $user): RedirectResponse
    {
        abort_if($user->hasTwoFactor(), 409);
        $input = $request->validate(['code' => ['required', 'string', 'max:20']], ['code.required' => 'Isi 6 angka dari aplikasi.']);
        $secret = self::pendingSecret($request) ?? throw ValidationException::withMessages(['form' => 'Waktu pemasangan habis. Mulai lagi dari awal.']);
        $codes = $this->twoFactor->enable($user, $secret, (string) preg_replace('/\s+/', '', $input['code']));

        if ($codes === null) {
            throw ValidationException::withMessages(['code' => 'Kode salah atau sudah lewat. Tunggu kode berikutnya, dan cek jam di HP kamu.']);
        }

        $request->session()->forget(self::SETUP);
        $this->signOutOtherDevices($request, $user);
        Inertia::flash('backupCodes', $codes);

        return $this->success('Login dua langkah aktif.');
    }

    public function codes(Request $request, #[CurrentUser] User $user): RedirectResponse
    {
        abort_unless($user->hasTwoFactor(), 409);
        $this->confirmPassword($request);
        Inertia::flash('backupCodes', $this->twoFactor->renewBackupCodes($user));

        return $this->success('Kode cadangan lama tidak berlaku lagi.');
    }

    public function destroy(Request $request, #[CurrentUser] User $user): RedirectResponse
    {
        abort_if((bool) config('auth.two_factor_required'), 403);
        $this->confirmPassword($request);
        $this->twoFactor->disable($user);

        return $this->success('Login dua langkah dimatikan.');
    }

    /**
     * For someone who lost both the phone and the backup codes. Your own needs your password, on the account page.
     */
    public function reset(#[CurrentUser] User $user, User $account): RedirectResponse
    {
        Gate::authorize('update', $account);
        abort_if($account->is($user), 403);
        $this->twoFactor->disable($account);

        return $this->success("Login dua langkah {$account->name} dimatikan.");
    }

    public static function pendingSecret(Request $request): ?string
    {
        $setup = $request->session()->get(self::SETUP);

        return is_array($setup) && $setup['expires'] > now()->getTimestamp()
            ? app(EncryptionService::class)->decrypt($setup['secret'])
            : null;
    }

    private function confirmPassword(Request $request): void
    {
        $request->validate(['current_password' => ['bail', 'required', 'string', 'current_password']], [
            'current_password.required' => 'Isi kata sandi kamu.',
            'current_password.current_password' => 'Kata sandi salah.',
        ]);
    }

    private function signOutOtherDevices(Request $request, User $user): void
    {
        if (config('session.driver') === 'database') {
            DB::connection(config('session.connection'))->table(config('session.table'))
                ->where('user_id', $user->id)
                ->where('id', '!=', $request->session()->getId())
                ->delete();
        }
    }
}
