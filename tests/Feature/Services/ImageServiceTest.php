<?php

use App\Models\ContactMessage;
use App\Services\BaseService;
use App\Services\ImageService;
use Illuminate\Http\UploadedFile;
use Illuminate\Support\Facades\Storage;
use Illuminate\Validation\ValidationException;

function imageUpload(string $name, string $content): UploadedFile
{
    $path = tempnam(sys_get_temp_dir(), 'image');
    file_put_contents($path, $content);

    return new UploadedFile($path, $name, null, null, true);
}

function encoded(GdImage $image, string $format): string
{
    ob_start();
    $format === 'jpg' ? imagejpeg($image) : imagepng($image);

    return (string) ob_get_clean();
}

/**
 * A 60 x 20 photo, red on the left and blue on the right, with an EXIF note that says how to turn it.
 */
function sidewaysPhoto(int $orientation): UploadedFile
{
    $image = imagecreatetruecolor(60, 20);
    imagefilledrectangle($image, 0, 0, 29, 19, imagecolorallocate($image, 255, 0, 0));
    imagefilledrectangle($image, 30, 0, 59, 19, imagecolorallocate($image, 0, 0, 255));
    $exif = "Exif\0\0MM\0*\0\0\0\x08\0\x01\x01\x12\0\x03\0\0\0\x01\0".chr($orientation)."\0\0\0\0\0\0";

    return imageUpload('foto.jpg', "\xFF\xD8\xFF\xE1".pack('n', strlen($exif) + 2).$exif.substr(encoded($image, 'jpg'), 2));
}

it('stores every image as WebP and leaves other files alone', function (string $name, string $extension) {
    Storage::fake('local');
    $file = str_ends_with($name, 'pdf') ? UploadedFile::fake()->create($name, 10, 'application/pdf') : UploadedFile::fake()->image($name);

    $message = BaseService::for(ContactMessage::class)->create([
        'name' => 'Rina', 'email' => 'rina@example.com', 'message' => 'Halo, ini pesan.', 'attachment' => $file,
    ]);

    expect($message->attachment)->toEndWith(".{$extension}");
    if ($extension === 'webp') {
        expect(getimagesizefromstring(Storage::disk('local')->get($message->attachment))['mime'])->toBe('image/webp');
    }
})->with([['a.jpg', 'webp'], ['a.png', 'webp'], ['a.gif', 'webp'], ['a.webp', 'webp'], ['a.pdf', 'pdf']]);

it('shrinks a large image and keeps a small one at its own size', function (int $width, int $height, array $expected) {
    $webp = app(ImageService::class)->toWebp(UploadedFile::fake()->image('a.jpg', $width, $height), 'image');

    expect(array_slice(getimagesizefromstring($webp), 0, 2))->toBe($expected);
})->with([[3000, 1500, [2000, 1000]], [300, 200, [300, 200]]]);

it('keeps transparency, also for a PNG with a palette', function (bool $palette) {
    $image = $palette ? imagecreate(10, 10) : imagecreatetruecolor(10, 10);
    imagealphablending($image, false);
    $clear = imagecolorallocatealpha($image, 0, 0, 0, 127);
    imagefilledrectangle($image, 0, 0, 9, 9, $clear);
    imagesavealpha($image, true);

    $webp = imagecreatefromstring(app(ImageService::class)->toWebp(imageUpload('a.png', encoded($image, 'png')), 'image'));

    expect(imagecolorsforindex($webp, imagecolorat($webp, 5, 5))['alpha'])->toBe(127);
})->with(['truecolor' => false, 'palette' => true]);

it('turns a phone photo upright and drops its EXIF data', function (int $orientation, array $size, array $redAt) {
    $webp = app(ImageService::class)->toWebp(sidewaysPhoto($orientation), 'image');
    $image = imagecreatefromstring($webp);
    $color = imagecolorsforindex($image, imagecolorat($image, ...$redAt));

    expect([imagesx($image), imagesy($image)])->toBe($size)
        ->and($color['red'])->toBeGreaterThan(200)
        ->and($color['blue'])->toBeLessThan(60)
        ->and($webp)->not->toContain('Exif');
})->with([
    'as is' => [1, [60, 20], [5, 10]],
    'mirrored' => [2, [60, 20], [55, 10]],
    'upside down' => [3, [60, 20], [55, 10]],
    'mirrored, upside down' => [4, [60, 20], [5, 10]],
    'mirrored, on its left side' => [5, [20, 60], [10, 5]],
    'on its left side' => [6, [20, 60], [10, 5]],
    'mirrored, on its right side' => [7, [20, 60], [10, 55]],
    'on its right side' => [8, [20, 60], [10, 55]],
])->skip(! function_exists('exif_read_data'), 'Needs the exif extension.');

it('refuses a damaged image and one that would eat all memory', function (Closure $content, string $error) {
    expect(fn () => app(ImageService::class)->toWebp(imageUpload('a.png', $content()), 'image'))
        ->toThrow(ValidationException::class, $error);
})->with([
    'damaged' => [fn () => substr(encoded(imagecreatetruecolor(50, 50), 'png'), 0, 40), 'Gambar rusak'],
    'huge' => [fn () => "\x89PNG\r\n\x1a\n\0\0\0\x0dIHDR".pack('NN', 50000, 50000)."\x08\x02\0\0\0\0\0\0\0", 'Resolusi gambar terlalu besar'],
]);
