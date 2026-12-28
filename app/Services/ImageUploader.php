<?php

namespace App\Services;

use GdImage;
use Illuminate\Http\UploadedFile;
use Illuminate\Support\Facades\Storage;
use Illuminate\Support\Str;
use InvalidArgumentException;

class ImageUploader
{
    /** @var array<string, string> */
    private const MIME_TO_EXT = [
        'image/jpeg' => 'jpg',
        'image/png' => 'png',
        'image/webp' => 'webp',
    ];

    /**
     * Store a validated raster image with a random filename and server-derived extension.
     * SVG and other script-capable formats are rejected. Returns storage-relative path on public disk.
     */
    public function store(UploadedFile $file, string $directory = 'uploads', int $maxKilobytes = 2048): string
    {
        if (! $file->isValid()) {
            throw new InvalidArgumentException('The uploaded file is invalid.');
        }

        $realPath = $file->getRealPath();
        if ($realPath === false || $file->getSize() > ($maxKilobytes * 1024)) {
            throw new InvalidArgumentException('The uploaded image exceeds the maximum allowed size.');
        }

        $info = @getimagesize($realPath);
        if ($info === false || ! isset($info['mime']) || ! isset(self::MIME_TO_EXT[$info['mime']])) {
            throw new InvalidArgumentException('Only JPG, PNG, and WebP images are allowed.');
        }

        $width = (int) ($info[0] ?? 0);
        $height = (int) ($info[1] ?? 0);
        if ($width < 16 || $height < 16 || $width > 6000 || $height > 6000) {
            throw new InvalidArgumentException('Image dimensions must be between 16px and 6000px.');
        }

        $extension = self::MIME_TO_EXT[$info['mime']];
        $cleanDir = trim(preg_replace('/[^a-zA-Z0-9\/_-]/', '', $directory) ?? 'uploads', '/');
        $filename = Str::random(40).'.'.$extension;

        $path = $file->storeAs($cleanDir, $filename, 'public');
        if (! is_string($path)) {
            throw new InvalidArgumentException('Unable to store the uploaded image.');
        }

        return $path;
    }

    public function delete(?string $path): void
    {
        if (! $path || str_contains($path, '..') || str_starts_with($path, '/') || str_starts_with($path, 'http')) {
            return;
        }

        Storage::disk('public')->delete($path);
    }

    /**
     * Generate an original branded placeholder image locally using GD (seeders & fallbacks).
     */
    public static function generatePlaceholder(string $absolutePath, string $label, string $subLabel = 'Mero Bazaar', int $width = 800, int $height = 800, string $bgHex = '#eef4ff', string $accentHex = '#1e3a8a'): void
    {
        $dir = dirname($absolutePath);
        if (! is_dir($dir)) {
            mkdir($dir, 0755, true);
        }

        $im = imagecreatetruecolor($width, $height);
        [$br, $bg, $bb] = self::hexToRgb($bgHex);
        [$ar, $ag, $ab] = self::hexToRgb($accentHex);
        $bgColor = imagecolorallocate($im, $br, $bg, $bb);
        $accent = imagecolorallocate($im, $ar, $ag, $ab);
        $emerald = imagecolorallocate($im, 16, 185, 129);

        imagefill($im, 0, 0, $bgColor);
        imagefilledellipse($im, (int) ($width * 0.95), (int) ($height * 0.98), (int) ($width * 0.5), (int) ($width * 0.5), $emerald);
        imagefilledellipse($im, (int) ($width * 0.02), (int) ($height * 1.02), (int) ($width * 0.4), (int) ($width * 0.4), $accent);

        $cleanLabel = trim(preg_replace(['/[^\x20-\x7E]/', '/\s+/'], ['', ' '], $label) ?? '');
        if ($cleanLabel !== '') {
            $unit = min($width, $height);
            $lines = array_slice(explode("\n", wordwrap($cleanLabel, 14, "\n")), 0, 4);
            $top = $height * 0.42 - count($lines) * $unit * 0.05;
            foreach ($lines as $i => $line) {
                self::drawLargeText($im, $line, (int) ($top + $i * $unit * 0.1), (int) ($unit * 0.055), $accentHex, $bgHex);
            }
            self::drawLargeText($im, $subLabel, (int) ($top + count($lines) * $unit * 0.1 + $unit * 0.02), (int) ($unit * 0.022), $accentHex, $bgHex);
        }

        imagejpeg($im, $absolutePath, 88);
    }

    /**
     * GD's built-in font is tiny, so each line is drawn small and then enlarged onto the image.
     */
    private static function drawLargeText(GdImage $im, string $text, int $top, int $charWidth, string $colorHex, string $bgHex): void
    {
        $width = imagefontwidth(5) * strlen($text);
        if ($width === 0) {
            return;
        }

        $line = imagecreatetruecolor($width, imagefontheight(5));
        imagefill($line, 0, 0, imagecolorallocate($line, ...self::hexToRgb($bgHex)));
        imagestring($line, 5, 0, 0, $text, imagecolorallocate($line, ...self::hexToRgb($colorHex)));

        $targetWidth = min($charWidth * strlen($text), (int) (imagesx($im) * 0.9));
        $targetHeight = (int) ($targetWidth / $width * imagefontheight(5));
        imagecopyresampled($im, $line, (int) ((imagesx($im) - $targetWidth) / 2), $top, 0, 0, $targetWidth, $targetHeight, $width, imagefontheight(5));
    }

    private static function hexToRgb(string $hex): array
    {
        $hex = ltrim($hex, '#');

        return [hexdec(substr($hex, 0, 2)), hexdec(substr($hex, 2, 2)), hexdec(substr($hex, 4, 2))];
    }
}
