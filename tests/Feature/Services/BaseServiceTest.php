<?php

use App\Models\ContactMessage;
use App\Models\User;
use App\Services\BaseService;
use Illuminate\Http\UploadedFile;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Storage;

beforeEach(function () {
    Storage::fake('local');
    $this->service = BaseService::for(ContactMessage::class);
});

function messageWithFile(): ContactMessage
{
    return BaseService::for(ContactMessage::class)->create([
        'name' => 'Rina', 'email' => 'rina@example.com', 'message' => 'Halo, ini pesan.',
        'attachment' => UploadedFile::fake()->image('a.png'),
    ]);
}

it('soft deletes the record, removes its file and records who did it', function () {
    $message = messageWithFile();
    $user = User::factory()->create();

    $this->actingAs($user);
    $this->service->delete($message);

    expect(ContactMessage::find($message->id))->toBeNull();
    $row = DB::table('contact_messages')->find($message->id);
    expect((int) $row->deleted)->toBe(1)
        ->and($row->deleted_at)->not->toBeNull()
        ->and($row->updated_op)->toBe((string) $user->id);
    Storage::disk('local')->assertMissing($message->attachment);
});

it('restores a record and clears both delete columns', function () {
    $message = messageWithFile();
    $this->service->delete($message);

    $this->service->restore($this->service->findTrashed($message->id));

    $row = DB::table('contact_messages')->find($message->id);
    expect((int) $row->deleted)->toBe(0)->and($row->deleted_at)->toBeNull();
});

it('replaces the old file on update and keeps it when the file is not touched', function () {
    $message = messageWithFile();
    $old = $message->attachment;

    $this->service->update($message, ['name' => 'Sari', 'attachment' => null]);
    Storage::disk('local')->assertExists($old);

    $this->service->update($message, ['attachment' => UploadedFile::fake()->image('b.png')]);
    Storage::disk('local')->assertMissing($old);
    Storage::disk('local')->assertExists($message->attachment);
});

it('keeps the file when the delete is rolled back', function () {
    $message = messageWithFile();

    DB::beginTransaction();
    $this->service->delete($message);
    DB::rollBack();

    Storage::disk('local')->assertExists($message->attachment);
    expect(ContactMessage::find($message->id))->not->toBeNull();
});

it('leaves no orphan file when saving fails', function () {
    expect(fn () => $this->service->create(['name' => null, 'attachment' => UploadedFile::fake()->image('a.png')]))
        ->toThrow(Exception::class);

    expect(Storage::disk('local')->allFiles())->toBe([]);
});

it('searches, filters and sorts only by the columns the model allows', function () {
    ContactMessage::factory()->create(['name' => 'Budi', 'email' => 'budi@example.com', 'message' => 'kasir']);
    ContactMessage::factory()->create(['name' => 'Ani', 'email' => 'ani@example.com', 'message' => 'kasir']);
    ContactMessage::factory()->create(['name' => 'Citra', 'email' => 'citra@example.com', 'message' => 'laporan']);
    $names = fn (array $options) => collect($this->service->paginate($options)->items())->pluck('name')->all();

    expect($names(['search' => 'kasir', 'sort' => 'name', 'direction' => 'asc']))->toBe(['Ani', 'Budi'])
        ->and($names(['filter' => ['email' => 'citra@example.com']]))->toBe(['Citra'])
        ->and($names(['filter' => ['created_ip' => 'x'], 'sort' => 'message; drop table users']))->toBe(['Citra', 'Ani', 'Budi'])
        ->and($names(['search' => ['x'], 'filter' => 'x', 'sort' => ['x'], 'per_page' => ['x']]))->toHaveCount(3);
});

it('caps the page size at 100', function () {
    expect($this->service->paginate(['per_page' => '999999'])->perPage())->toBe(100);
});
