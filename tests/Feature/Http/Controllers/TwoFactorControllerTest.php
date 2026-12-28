<?php

use App\Models\Role;
use App\Models\User;
use App\Services\ActivityService;
use App\Services\TwoFactorService;
use Database\Seeders\AccessSeeder;
use Illuminate\Support\Facades\Auth;
use Inertia\Testing\AssertableInertia;

const TOTP_SECRET = 'GEZDGNBVGY3TQOJQGEZDGNBVGY3TQOJQ';
const TOTP_TIME = 1111111109;
const TOTP_CODE = '081804';

/**
 * @return array{User, list<string>} The user and their backup codes; the app shows TOTP_CODE and it is still unused.
 */
function userWithTwoFactor(): array
{
    test()->travelTo(now()->setTimestamp(TOTP_TIME));
    $user = User::factory()->create();
    $codes = app(TwoFactorService::class)->enable($user, TOTP_SECRET, TOTP_CODE);
    $user->forceFill(['two_factor_step' => null])->saveQuietly();

    return [$user, $codes];
}

function passwordStep(User $user)
{
    return test()->post('/login', ['email' => $user->email, 'password' => 'password', 'remember' => '1']);
}

it('sets up with the password, then a code from the app, and stores nothing readable', function () {
    $user = User::factory()->create();
    $this->actingAs($user);

    $this->post('/app/account/two-factor', ['current_password' => 'salah'])->assertSessionHasErrors('current_password');
    $this->post('/app/account/two-factor', ['current_password' => 'password'])->assertSessionHasNoErrors();
    $secret = null;
    $this->get('/app/account')->assertInertia(function (AssertableInertia $page) use (&$secret) {
        $secret = $page->toArray()['props']['twoFactor']['setup']['secret'];
        $page->where('twoFactor.enabled', false)->where('twoFactor.setup.qr', fn (string $qr) => str_starts_with($qr, 'data:image/svg+xml;base64,'));
    });

    $this->put('/app/account/two-factor', ['code' => 'abcdef'])->assertSessionHasErrors('code');
    expect($user->refresh()->hasTwoFactor())->toBeFalse();

    $code = (fn () => $this->codeAt($secret, intdiv(now()->getTimestamp(), 30)))->call(app(TwoFactorService::class));
    $this->put('/app/account/two-factor', ['code' => $code])->assertSessionHasNoErrors();

    expect($user->refresh()->hasTwoFactor())->toBeTrue()
        ->and($user->getRawOriginal('two_factor_secret'))->not->toContain($secret)
        ->and($user->two_factor_codes)->toHaveCount(8)
        ->and(app(ActivityService::class)->entries()->sole()['fields'])->toBe('two_factor_on')
        ->and(json_encode($user))->not->toContain('two_factor');
    $this->get('/app/account')->assertInertia(fn (AssertableInertia $page) => $page->where('twoFactor.enabled', true)->where('twoFactor.setup', null));
});

it('gives up on a setup that is left open', function () {
    $this->actingAs(User::factory()->create())->post('/app/account/two-factor', ['current_password' => 'password']);
    $this->travel(11)->minutes();

    $this->get('/app/account')->assertInertia(fn (AssertableInertia $page) => $page->where('twoFactor.setup', null));
    $this->put('/app/account/two-factor', ['code' => '123456'])->assertSessionHasErrors('form');
});

it('keeps someone with only the password out', function () {
    [$user] = userWithTwoFactor();

    passwordStep($user)->assertRedirect('/login/two-factor');

    $this->assertGuest();
    $this->get('/app')->assertRedirect('/login');
    $this->get('/login/two-factor')->assertOk();
    $this->post('/login/two-factor', ['code' => '000000'])->assertSessionHasErrors('code');
    $this->assertGuest();
});

it('signs in with a code from the app, which then never works again', function () {
    [$user] = userWithTwoFactor();
    passwordStep($user);

    $this->post('/login/two-factor', ['code' => '081 804'])->assertRedirect('/app')->assertCookie(Auth::guard('web')->getRecallerName());
    $this->assertAuthenticatedAs($user);

    $this->post('/logout');
    passwordStep($user);
    $this->post('/login/two-factor', ['code' => TOTP_CODE])->assertSessionHasErrors('code');
    $this->assertGuest();
});

it('signs in with a backup code once', function () {
    [$user, $codes] = userWithTwoFactor();
    passwordStep($user);

    $this->post('/login/two-factor', ['code' => strtolower($codes[3])])->assertRedirect('/app');
    expect($user->refresh()->two_factor_codes)->toHaveCount(7);

    $this->post('/logout');
    passwordStep($user);
    $this->post('/login/two-factor', ['code' => $codes[3]])->assertSessionHasErrors('code');
});

it('stops guessing after five codes, even when the next one is right', function () {
    [$user] = userWithTwoFactor();
    passwordStep($user);

    foreach (range(1, 5) as $attempt) {
        $this->post('/login/two-factor', ['code' => '000000']);
    }

    $this->post('/login/two-factor', ['code' => TOTP_CODE])->assertSessionHasErrors('code');
    $this->assertGuest();
});

it('forgets a half finished login after a while or when the password changes', function (Closure $event) {
    [$user, $codes] = userWithTwoFactor();
    passwordStep($user);
    $event($user);

    $this->get('/login/two-factor')->assertRedirect('/login');
    $this->post('/login/two-factor', ['code' => $codes[0]])->assertRedirect('/login');
    $this->assertGuest();
})->with([
    'time' => [fn () => test()->travel(11)->minutes()],
    'password' => [fn (User $user) => $user->update(['password' => 'Kata-sandi-baru1'])],
]);

it('needs the password to switch it off or renew the backup codes', function () {
    [$user] = userWithTwoFactor();
    $this->actingAs($user);
    $before = $user->two_factor_codes;

    $this->delete('/app/account/two-factor')->assertSessionHasErrors('current_password');
    $this->post('/app/account/two-factor/codes')->assertSessionHasErrors('current_password');
    expect($user->refresh()->two_factor_codes)->toBe($before);

    $this->post('/app/account/two-factor/codes', ['current_password' => 'password']);
    expect($user->refresh()->two_factor_codes)->toHaveCount(8)->not->toBe($before);

    $this->delete('/app/account/two-factor', ['current_password' => 'password']);
    expect($user->refresh()->hasTwoFactor())->toBeFalse();
});

it('keeps the panel closed until it is set up when it is required', function () {
    config(['auth.two_factor_required' => true]);
    $this->actingAs(User::factory()->admin()->create())->get('/app/products')->assertRedirect('/app/account');
    $this->getJson('/app/search?search=kopi')->assertForbidden();
    $this->get('/app/account')->assertOk();

    [$user] = userWithTwoFactor();
    $this->actingAs($user)->get('/app')->assertOk();
    $this->delete('/app/account/two-factor', ['current_password' => 'password'])->assertForbidden();
});

it('lets staff reset it for others, but not for a stronger account or themselves', function () {
    $this->seed(AccessSeeder::class);
    Role::findOrCreate('Staf')->givePermissionTo(['user.view', 'user.update']);
    [$user] = userWithTwoFactor();
    $admin = User::factory()->admin()->create();
    $staff = User::factory()->create()->assignRole('Staf');

    $this->actingAs(User::factory()->create())->delete("/app/users/{$user->id}/two-factor")->assertForbidden();
    $this->actingAs($staff);
    $this->delete("/app/users/{$admin->id}/two-factor")->assertForbidden();
    $this->delete("/app/users/{$staff->id}/two-factor")->assertForbidden();
    $this->delete("/app/users/{$user->id}/two-factor")->assertRedirect();

    expect($user->refresh()->hasTwoFactor())->toBeFalse();
});

it('lets the owner back in with a new password after someone used up the tries', function () {
    [$user, $codes] = userWithTwoFactor();
    passwordStep($user);

    foreach (range(1, 6) as $attempt) {
        $this->post('/login/two-factor', ['code' => '000000']);
    }

    $user->update(['password' => 'Kata-sandi-baru1']);
    $this->post('/login', ['email' => $user->email, 'password' => 'Kata-sandi-baru1'])->assertRedirect('/login/two-factor');
    $this->post('/login/two-factor', ['code' => $codes[0]])->assertRedirect('/app');
});

it('rescues an account from the command line', function () {
    [$user] = userWithTwoFactor();

    $this->artisan('user:rescue', ['email' => $user->email])->expectsQuestion('Kata sandi baru', 'Kata-sandi-baru1')->assertSuccessful();

    expect($user->refresh()->hasTwoFactor())->toBeFalse();
    $this->post('/login', ['email' => $user->email, 'password' => 'Kata-sandi-baru1'])->assertRedirect('/app');
});
