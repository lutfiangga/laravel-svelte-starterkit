<?php

use App\Models\User;
use Illuminate\Support\Facades\File;
use Inertia\Testing\AssertableInertia;

beforeEach(function () {
    $this->folder = sys_get_temp_dir().'/system-log-'.uniqid();
    File::ensureDirectoryExists("{$this->folder}/logs");
    app()->useStoragePath($this->folder);
});

afterEach(fn () => File::deleteDirectory($this->folder));

it('shows entries without their context or stack trace', function () {
    File::put("{$this->folder}/logs/laravel.log", "[2026-01-01 10:00:00] production.ERROR: Gagal kirim {\"password\":\"bocor\"}\n#0 /rahasia.php(1)\n[2026-01-01 11:00:00] production.INFO: [sukses] Selesai\n");

    $this->actingAs(User::factory()->admin()->create())->get('/app/system-logs?filter[level]=error')
        ->assertDontSee('bocor')->assertDontSee('rahasia.php')
        ->assertInertia(fn (AssertableInertia $page) => $page->has('items.data', 1)->where('items.data.0.message', 'Gagal kirim'));
});

it('marks a success message and strips its prefix', function () {
    File::put("{$this->folder}/logs/laravel.log", "[2026-01-01 11:00:00] production.INFO: [sukses] Selesai\n");

    $this->actingAs(User::factory()->admin()->create())->get('/app/system-logs')->assertInertia(fn (AssertableInertia $page) => $page
        ->where('items.data.0.level', 'success')->where('items.data.0.message', 'Selesai'));
});

it('needs permission', function () {
    $this->actingAs(User::factory()->create())->get('/app/system-logs')->assertForbidden();
});

it('hides the values of a failed database query', function () {
    File::put("{$this->folder}/logs/laravel.log", "[2026-01-01 10:00:00] production.ERROR: SQLSTATE[HY000]: gagal (Connection: mysql, Host: db.lokal, SQL: insert into users (email) values (bocor@example.com)) {\"x\":1}\n");

    $this->actingAs(User::factory()->admin()->create())->get('/app/system-logs')
        ->assertDontSee('bocor@example.com')->assertDontSee('db.lokal')
        ->assertInertia(fn (AssertableInertia $page) => $page->where('items.data.0.message', 'SQLSTATE[HY000]: gagal'));
});
