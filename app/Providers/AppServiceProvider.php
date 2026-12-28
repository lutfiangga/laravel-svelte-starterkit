<?php

namespace App\Providers;

use App\Models\User;
use App\Services\FirewallService;
use Carbon\CarbonImmutable;
use Closure;
use Illuminate\Auth\Notifications\ResetPassword;
use Illuminate\Auth\Notifications\VerifyEmail;
use Illuminate\Cache\RateLimiting\Limit;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Http\Middleware\TrustProxies;
use Illuminate\Http\Request;
use Illuminate\Notifications\Messages\MailMessage;
use Illuminate\Support\Facades\Date;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Gate;
use Illuminate\Support\Facades\RateLimiter;
use Illuminate\Support\Facades\Route;
use Illuminate\Support\Facades\URL;
use Illuminate\Support\ServiceProvider;
use Illuminate\Validation\Rules\Password;
use InvalidArgumentException;
use Symfony\Component\HttpFoundation\Response;

class AppServiceProvider extends ServiceProvider
{
    /**
     * Register any application services.
     */
    public function register(): void
    {
        //
    }

    /**
     * Bootstrap any application services.
     */
    public function boot(): void
    {
        $this->configureDefaults();
        $this->configureLogsMacro();
        $this->configureFormLimiter();
        $this->configureCrudRoutes();
        $this->configureMails();

        TrustProxies::at(config('firewall.trusted_proxies'));

        Gate::before(fn (User $user): ?bool => $user->isAdmin() ? true : null);
    }

    /**
     * Every table is created with $table->logs(), which includes timestamps().
     */
    protected function configureLogsMacro(): void
    {
        Blueprint::macro('logs', function (): void {
            /** @var Blueprint $this */
            $this->softDeletes()->index();
            // Computed by the database, so it can never disagree with deleted_at.
            $this->boolean('deleted')->virtualAs('deleted_at is not null');
            $this->ulid('created_op')->nullable(); // user
            $this->string('created_pc', 20)->nullable(); // device
            $this->string('created_ip', 45)->nullable(); // ip, 45 fits IPv6
            $this->ulid('updated_op')->nullable(); // user
            $this->string('updated_pc', 20)->nullable(); // device
            $this->string('updated_ip', 45)->nullable(); // ip, 45 fits IPv6
            $this->timestamps();
            // Lists sort by it, the dashboard counts by it and the daily cleanup deletes by it.
            $this->index('created_at');
        });
    }

    /**
     * Route::crud('produk', ProdukController::class) opens everything; a third argument opens only what it names:
     * Route::crud('laporan', LaporanController::class, ['view', 'update']). "purge" (delete for good), "export" and
     * "import" are only opened when named.
     */
    protected function configureCrudRoutes(): void
    {
        Route::macro('crud', function (string $name, string $controller, array $only = ['view', 'create', 'update', 'delete', 'restore']): void {
            $actions = [
                'view' => ['index', 'show'],
                'create' => ['create', 'store'],
                'update' => ['edit', 'update'],
                'delete' => ['destroy'],
                'restore' => [],
                'purge' => [],
                'export' => [],
                'import' => [],
            ];

            if ($unknown = array_diff($only, array_keys($actions))) {
                throw new InvalidArgumentException("Unknown Route::crud() action for [{$name}]: ".implode(', ', $unknown));
            }

            if (in_array('view', $only, true)) {
                Route::get("{$name}/{id}/files/{field}", [$controller, 'file'])->name("{$name}.file");
            }

            if (array_intersect(['update', 'delete', 'restore', 'purge'], $only) !== []) {
                Route::post("{$name}/bulk", [$controller, 'bulk'])->name("{$name}.bulk");
            }

            if (in_array('purge', $only, true)) {
                Route::delete("{$name}/{id}/purge", [$controller, 'purge'])->name("{$name}.purge");
            }

            if (in_array('export', $only, true)) {
                Route::get("{$name}/export", [$controller, 'export'])->name("{$name}.export");
            }

            if (in_array('import', $only, true)) {
                Route::get("{$name}/import", [$controller, 'importTemplate'])->name("{$name}.template");
                Route::post("{$name}/import", [$controller, 'import'])->name("{$name}.import");
            }

            if (in_array('restore', $only, true)) {
                Route::post("{$name}/{id}/restore", [$controller, 'restore'])->name("{$name}.restore");
            }

            Route::resource($name, $controller)
                ->parameters([$name => 'id'])
                ->only(array_merge(...array_map(fn (string $action): array => $actions[$action], array_values($only))));
        });
    }

    /**
     * Applied to the whole web group, so every form is limited without extra work.
     */
    protected function configureFormLimiter(): void
    {
        RateLimiter::for('forms', function (Request $request): Limit {
            if ($request->isMethodSafe()) {
                return Limit::none();
            }

            // Staff entering data all day need more room than an anonymous visitor.
            return Limit::perMinute($request->user() ? 60 : 10)
                ->by((string) ($request->user()?->getAuthIdentifier() ?? FirewallService::visitor((string) $request->ip())))
                ->response($this->tooMany('Terlalu banyak percobaan. Tunggu satu menit, lalu kirim lagi.'));
        });

        // Forms that ask for your own password: someone with a stolen session must not be able to guess it there.
        RateLimiter::for('password', fn (Request $request): Limit => Limit::perMinutes(15, 10)
            ->by((string) $request->user()?->getAuthIdentifier())
            ->response($this->tooMany('Terlalu banyak percobaan. Coba lagi 15 menit lagi.')));

        // Public forms that store a file or send an email: without this, one visitor could fill the disk or other people's inboxes.
        RateLimiter::for('contact', fn (Request $request): Limit => $request->user()
            ? Limit::none()
            : Limit::perHour(20)->by(FirewallService::visitor((string) $request->ip()))
                ->response($this->tooMany('Terlalu banyak kiriman dari jaringan ini. Coba lagi satu jam lagi.')));
    }

    /**
     * Nothing that was typed is kept in the session, where a password would be readable.
     *
     * @return Closure(Request, array<string, mixed>): Response
     */
    private function tooMany(string $message): Closure
    {
        return fn (Request $request, array $headers): Response => $request->expectsJson()
            ? response()->json(['message' => $message], 429, $headers)
            : back()->withErrors(['form' => $message]);
    }

    /**
     * Laravel's own emails, in our words.
     */
    protected function configureMails(): void
    {
        ResetPassword::toMailUsing(fn (User $user, string $token): MailMessage => (new MailMessage)
            ->subject('Ganti kata sandi')
            ->markdown('mail.link', [
                'text' => 'Ada permintaan untuk mengganti kata sandi akunmu. Link ini berlaku '.config('auth.passwords.users.expire').' menit.',
                'button' => 'Ganti kata sandi',
                'url' => route('password.reset', ['token' => $token, 'email' => $user->email]),
                'ignore' => 'Kalau bukan kamu yang meminta, abaikan email ini. Kata sandimu tidak berubah.',
            ]));

        VerifyEmail::toMailUsing(fn (User $user, string $url): MailMessage => (new MailMessage)
            ->subject('Verifikasi email')
            ->markdown('mail.link', [
                'text' => 'Klik tombol di bawah untuk memastikan email ini milikmu.',
                'button' => 'Verifikasi email',
                'url' => $url,
                'ignore' => 'Kalau kamu tidak membuat akun, abaikan email ini.',
            ]));
    }

    /**
     * Configure default behaviors for production-ready applications.
     */
    protected function configureDefaults(): void
    {
        Date::use(CarbonImmutable::class);

        Model::preventLazyLoading(! app()->isProduction());

        URL::forceHttps(app()->isProduction());

        DB::prohibitDestructiveCommands(
            app()->isProduction(),
        );

        Password::defaults(function (): Password {
            // FormField "strict" shows these while typing; keep the two the same.
            $rule = Password::min(8)->mixedCase()->numbers()->symbols();

            // Asks a service on the internet, so not while developing.
            return app()->isProduction() ? $rule->uncompromised() : $rule;
        });
    }
}
