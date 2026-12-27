<?php

use App\Models\FirewallRule;
use App\Models\User;
use App\Services\TwoFactorService;
use Database\Seeders\AccessSeeder;
use Illuminate\Foundation\Inspiring;
use Illuminate\Support\Facades\Artisan;
use Illuminate\Support\Facades\Schedule;
use Illuminate\Support\Facades\Validator;
use Illuminate\Validation\Rules\Password;
use Symfony\Component\HttpFoundation\IpUtils;

use function Laravel\Prompts\password;
use function Laravel\Prompts\text;

Artisan::command('inspire', function () {
    $this->comment(Inspiring::quote());
})->purpose('Display an inspiring quote');

Artisan::command('make:crud {name : Model name, e.g. Produk}', function (string $name) {
    $this->call('make:model', ['name' => $name, '--migration' => true, '--factory' => true, '--resource' => true, '--policy' => true]);
    $this->call('make:request', ['name' => "{$name}Request"]);
    $this->call('make:resource', ['name' => "{$name}Resource"]);
})->purpose('Create the model, migration, factory, policy, controller, request and resource of a module');

Artisan::command('make:admin', function () {
    $this->callSilently('db:seed', ['--class' => AccessSeeder::class, '--force' => true]);

    $check = fn (string $field, array $rules) => fn (string $value) => Validator::make([$field => $value], [$field => $rules])->errors()->first($field) ?: null;

    $user = User::create([
        'name' => text('Nama', required: true),
        'email' => text('Email', required: true, validate: $check('email', ['email', 'max:255', 'unique:users'])),
        'password' => password('Kata sandi', required: true, validate: $check('password', [Password::default()])),
    ]);
    $user->assignRole(User::ADMIN_ROLE);
    $user->markEmailAsVerified();

    $this->info("Admin {$user->email} siap. Masuk lewat ".route('login'));
})->purpose('Create an admin account; the password is typed hidden and never logged');

Artisan::command('user:rescue {email}', function (TwoFactorService $twoFactor, string $email) {
    $user = User::query()->where('email', $email)->firstOrFail();
    $user->update(['password' => password('Kata sandi baru', required: true, validate: fn (string $value) => Validator::make(['password' => $value], ['password' => [Password::default()]])->errors()->first('password') ?: null)]);
    $twoFactor->disable($user);
    $user->markEmailAsVerified();

    $this->info("Kata sandi {$user->email} diganti dan login dua langkahnya dimatikan.");
})->purpose('Let someone back in who lost their password, phone and backup codes, such as the only admin');

Artisan::command('firewall:unblock {ip}', function (string $ip) {
    $rules = FirewallRule::query()->where('action', 'block')->get()->filter(fn (FirewallRule $rule): bool => IpUtils::checkIp($ip, $rule->ip));
    $rules->each->delete();

    $this->info($rules->count().' blokir dihapus.');
})->purpose('Remove every block that covers an IP, for when you locked yourself out');

Schedule::command('model:prune')->daily();

// Neither store ever removes expired entries by itself, and the firewall adds some for every visitor.
Schedule::command('cache:clear')->dailyAt('03:10');
Schedule::command('cache:clear', [config('cache.limiter') ?? config('cache.default')])->dailyAt('03:15');
