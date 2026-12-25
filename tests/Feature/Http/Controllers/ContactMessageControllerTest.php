<?php

use App\Models\ContactMessage;
use App\Models\User;
use Illuminate\Http\UploadedFile;
use Illuminate\Support\Facades\Storage;

beforeEach(function () {
    Storage::fake('local');
    Storage::fake('public');
});

function contactPayload(array $overrides = []): array
{
    return [...['name' => 'Rina', 'email' => 'rina@example.com', 'message' => 'Saya mau membuat aplikasi kasir.'], ...$overrides];
}

/**
 * Laravel's fake uploads guess their type from the name; this one is inspected by content, like a real upload.
 */
function realUpload(string $name, string $content): UploadedFile
{
    $path = tempnam(sys_get_temp_dir(), 'upload');
    file_put_contents($path, $content);

    return new UploadedFile($path, $name, null, null, true);
}

it('stores a guest message with a private attachment and log stamps', function () {
    $this->withHeader('User-Agent', 'Mozilla/5.0 (Windows NT 10.0) Chrome/140.0 Safari/537.36')
        ->post(route('contact-messages.store'), contactPayload(['attachment' => UploadedFile::fake()->image('denah.png')]))
        ->assertRedirect()
        ->assertSessionHasNoErrors();

    $message = ContactMessage::sole();
    expect($message->created_pc)->toBe('Chrome/Windows')
        ->and($message->created_ip)->toBe('127.0.0.1')
        ->and($message->created_op)->toBeNull();
    Storage::disk('local')->assertExists($message->attachment);
    expect(Storage::disk('public')->allFiles())->toBe([]);
});

it('rejects invalid input with a readable message', function (array $overrides, string $field, string $error) {
    $this->post(route('contact-messages.store'), contactPayload($overrides))
        ->assertSessionHasErrors([$field => $error]);

    expect(ContactMessage::count())->toBe(0);
})->with([
    'no name' => [['name' => ''], 'name', 'Isi nama kamu.'],
    'bad email' => [['email' => 'bukan-email'], 'email', 'Alamat email belum benar. Contoh: nama@email.com.'],
    'short message' => [['message' => 'halo'], 'message', 'Pesan minimal 10 karakter.'],
    'script upload' => [fn () => ['attachment' => UploadedFile::fake()->createWithContent('shell.php', '<?php echo 1;')], 'attachment', 'Lampiran harus berupa PDF, JPG, atau PNG.'],
    'script renamed to png' => [fn () => ['attachment' => realUpload('shell.png', '<?php echo 1;')], 'attachment', 'Lampiran harus berupa PDF, JPG, atau PNG.'],
    'too large' => [fn () => ['attachment' => UploadedFile::fake()->create('besar.pdf', 2049, 'application/pdf')], 'attachment', 'Ukuran lampiran maksimal 2 MB.'],
]);

it('rejects a bot that fills in the honeypot', function () {
    $this->post(route('contact-messages.store'), contactPayload(['website' => 'https://spam.test']))
        ->assertSessionHasErrors('website');

    expect(ContactMessage::count())->toBe(0);
});

it('blocks the eleventh submission within a minute', function () {
    foreach (range(1, 10) as $attempt) {
        $this->post(route('contact-messages.store'), contactPayload())->assertSessionHasNoErrors();
    }

    $this->post(route('contact-messages.store'), contactPayload())->assertSessionHasErrors('form');
    $this->get(route('home'))->assertOk();

    expect(ContactMessage::count())->toBe(10);
});

it('gives a signed-in user more submissions per minute than a guest', function () {
    $this->actingAs(User::factory()->create());

    foreach (range(1, 11) as $attempt) {
        $this->post(route('contact-messages.store'), contactPayload())->assertSessionHasNoErrors();
    }

    expect(ContactMessage::count())->toBe(11);
});

it('stops a guest who keeps sending all hour, whatever address of their IPv6 network they use', function () {
    foreach (range(1, 20) as $attempt) {
        $this->withServerVariables(['REMOTE_ADDR' => "2001:db8:1:2::{$attempt}"])
            ->post(route('contact-messages.store'), contactPayload())->assertSessionHasNoErrors();
        $this->travel(61)->seconds();
    }

    $this->withServerVariables(['REMOTE_ADDR' => '2001:db8:1:2::99'])->post(route('contact-messages.store'), contactPayload())->assertSessionHasErrors('form');
    $this->withServerVariables(['REMOTE_ADDR' => '2001:db8:1:3::1'])->post(route('contact-messages.store'), contactPayload())->assertSessionHasNoErrors();

    expect(ContactMessage::count())->toBe(21);
});
