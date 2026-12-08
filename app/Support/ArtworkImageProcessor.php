<?php

namespace App\Support;

use GdImage;
use Illuminate\Support\Facades\Storage;
use Illuminate\Support\Str;
use RuntimeException;

/**
 * Turns an uploaded photo of a painting into web-sized JPEGs on the public disk.
 *
 * Phone photos are often 3–8 MB; the gallery only needs a fraction of that.
 */
class ArtworkImageProcessor
{
    public const LargeEdge = 1600;

    public const ThumbnailEdge = 800;

    public const Quality = 82;

    /**
     * Create the large image and thumbnail from an image file's contents.
     *
     * @return array{image: string, thumbnail: string, width: int, height: int}
     */
    public function process(string $contents): array
    {
        $this->raiseMemoryLimit();

        $source = @imagecreatefromstring($contents);

        if (! $source instanceof GdImage) {
            throw new RuntimeException('The artwork image could not be read.');
        }

        $source = $this->flattenOnWhite($this->applyExifOrientation($source, $contents));
        $name = 'artworks/'.Str::random(40);

        $large = $this->resize($source, self::LargeEdge);
        $thumbnail = $this->resize($source, self::ThumbnailEdge);

        $result = [
            'image' => $this->storeJpeg($large, "{$name}.jpg"),
            'thumbnail' => $this->storeJpeg($thumbnail, "{$name}-sm.jpg"),
            'width' => imagesx($large),
            'height' => imagesy($large),
        ];

        imagedestroy($source);
        imagedestroy($large);
        imagedestroy($thumbnail);

        return $result;
    }

    private function resize(GdImage $source, int $longestEdge): GdImage
    {
        $width = imagesx($source);
        $height = imagesy($source);
        $scale = min(1, $longestEdge / max($width, $height));
        $targetWidth = max(1, (int) round($width * $scale));
        $targetHeight = max(1, (int) round($height * $scale));

        $resized = imagecreatetruecolor($targetWidth, $targetHeight);
        imagecopyresampled($resized, $source, 0, 0, 0, 0, $targetWidth, $targetHeight, $width, $height);

        return $resized;
    }

    /**
     * Phones save photos sideways and record the rotation in EXIF; browsers then disagree on whether to honour it.
     */
    private function applyExifOrientation(GdImage $image, string $contents): GdImage
    {
        if (! function_exists('exif_read_data') || ! str_starts_with($contents, "\xFF\xD8")) {
            return $image;
        }

        $exif = @exif_read_data('data://image/jpeg;base64,'.base64_encode($contents));
        $orientation = is_array($exif) ? (int) ($exif['Orientation'] ?? 1) : 1;

        $rotated = match ($orientation) {
            3 => imagerotate($image, 180, 0),
            6 => imagerotate($image, -90, 0),
            8 => imagerotate($image, 90, 0),
            default => $image,
        };

        if ($rotated instanceof GdImage && $rotated !== $image) {
            imagedestroy($image);

            return $rotated;
        }

        return $image;
    }

    /**
     * JPEG has no transparency, so transparent PNG and WebP areas become white instead of black.
     */
    private function flattenOnWhite(GdImage $image): GdImage
    {
        $flattened = imagecreatetruecolor(imagesx($image), imagesy($image));
        imagefill($flattened, 0, 0, imagecolorallocate($flattened, 255, 255, 255));
        imagecopy($flattened, $image, 0, 0, 0, 0, imagesx($image), imagesy($image));
        imagedestroy($image);

        return $flattened;
    }

    private function storeJpeg(GdImage $image, string $path): string
    {
        imageinterlace($image, true);

        ob_start();
        imagejpeg($image, null, self::Quality);
        $jpeg = (string) ob_get_clean();

        if (! Storage::disk('public')->put($path, $jpeg)) {
            throw new RuntimeException('The artwork image could not be stored.');
        }

        return $path;
    }

    /**
     * Decoding a 12-megapixel photo needs more memory than PHP's default 128M allows once resized copies exist.
     */
    private function raiseMemoryLimit(): void
    {
        $current = ini_get('memory_limit');

        if ($current !== false && $current !== '-1' && $this->toBytes($current) < 512 * 1024 * 1024) {
            ini_set('memory_limit', '512M');
        }
    }

    private function toBytes(string $value): int
    {
        $number = (int) $value;

        return match (strtolower(substr(trim($value), -1))) {
            'g' => $number * 1024 ** 3,
            'm' => $number * 1024 ** 2,
            'k' => $number * 1024,
            default => $number,
        };
    }
}
