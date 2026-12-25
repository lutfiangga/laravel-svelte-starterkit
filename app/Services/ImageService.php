<?php

namespace App\Services;

use GdImage;
use Illuminate\Http\UploadedFile;
use Illuminate\Validation\ValidationException;
use RuntimeException;

/**
 * Redraws every uploaded image as WebP. Only pixels survive: GPS data and anything hidden inside the file are dropped.
 */
class ImageService
{
    /** Longest side of a stored image. */
    private const int MAX_SIDE = 2000;

    /** A tiny file can unpack into gigabytes; 20 megapixels takes about 80 MB of memory. */
    private const int MAX_PIXELS = 20_000_000;

    private const int QUALITY = 80;

    public function isImage(UploadedFile $file): bool
    {
        return str_starts_with((string) $file->getMimeType(), 'image/');
    }

    /**
     * @return string The WebP file's content.
     *
     * @throws ValidationException When the image is damaged or too large to open; shown under $field.
     */
    public function toWebp(UploadedFile $file, string $field): string
    {
        [$width, $height] = @getimagesize($file->getPathname()) ?: [0, 0];

        if ($width * $height > self::MAX_PIXELS) {
            throw ValidationException::withMessages([$field => 'Resolusi gambar terlalu besar. Maksimal 20 megapiksel.']);
        }

        $image = $width * $height > 0 ? @imagecreatefromstring($file->getContent()) : false;

        if ($image === false) {
            throw ValidationException::withMessages([$field => 'Gambar rusak atau formatnya tidak didukung. Coba file lain.']);
        }

        imagepalettetotruecolor($image);
        $image = $this->turnUpright($this->shrink($image), $file);
        imagesavealpha($image, true);

        ob_start();
        $written = imagewebp($image, null, self::QUALITY);
        $content = (string) ob_get_clean();

        if (! $written || $content === '') {
            throw new RuntimeException('Could not write the image as WebP.');
        }

        return $content;
    }

    private function shrink(GdImage $image): GdImage
    {
        $scale = self::MAX_SIDE / max(imagesx($image), imagesy($image));

        if ($scale >= 1) {
            return $image;
        }

        return imagescale($image, max(1, (int) round(imagesx($image) * $scale)), max(1, (int) round(imagesy($image) * $scale)))
            ?: throw new RuntimeException('Could not resize the image.');
    }

    /**
     * Phones store photos sideways with a note on how to turn them. That note is lost in WebP, so turn the pixels.
     */
    private function turnUpright(GdImage $image, UploadedFile $file): GdImage
    {
        $exif = function_exists('exif_read_data') ? (@exif_read_data($file->getPathname()) ?: []) : [];
        $orientation = $exif['Orientation'] ?? 1;

        if (in_array($orientation, [2, 4, 5, 7], true)) {
            imageflip($image, $orientation === 4 ? IMG_FLIP_VERTICAL : IMG_FLIP_HORIZONTAL);
        }

        $angle = match ($orientation) {
            3 => 180,
            5, 8 => 90,
            6, 7 => -90,
            default => 0,
        };

        return $angle === 0 ? $image : (imagerotate($image, $angle, 0) ?: throw new RuntimeException('Could not rotate the image.'));
    }
}
