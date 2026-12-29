<?php

namespace App\Services;

use Illuminate\Http\UploadedFile;
use Illuminate\Support\Facades\Storage;
use Illuminate\Support\Str;

/**
 * Image uploads: validated by the caller (type and size), then re-encoded here.
 * Re-encoding strips metadata and any embedded payload. Output is WebP at several widths.
 */
class MediaService
{
    public const WIDTHS = [480, 800, 1600];

    public const RULES = ['image', 'mimes:jpg,jpeg,png,webp', 'max:6144']; // 6 MB

    /** @return array{path:string,width:int,height:int,variants:array<int,string>} */
    public function storeImage(UploadedFile $file, string $folder = 'uploads'): array
    {
        $source = match ($file->getMimeType()) {
            'image/jpeg' => @imagecreatefromjpeg($file->getRealPath()),
            'image/png' => @imagecreatefrompng($file->getRealPath()),
            'image/webp' => @imagecreatefromwebp($file->getRealPath()),
            default => false,
        };
        if (! $source) {
            throw new \RuntimeException('Could not read that image.');
        }
        imagepalettetotruecolor($source);
        imagealphablending($source, true);
        imagesavealpha($source, true);

        $width = imagesx($source);
        $height = imagesy($source);
        $base = $folder.'/'.date('Y/m').'/'.Str::random(16);
        $disk = Storage::disk('public');
        $variants = [];

        foreach (self::WIDTHS as $w) {
            if ($w > $width && $w !== self::WIDTHS[0]) {
                continue; // never upscale (always keep the smallest size)
            }
            $target = min($w, $width);
            $scaled = imagescale($source, $target, -1, IMG_BICUBIC);
            ob_start();
            imagewebp($scaled, null, $w >= 1600 ? 78 : 82);
            $disk->put("{$base}-{$w}.webp", ob_get_clean());
            $variants[$w] = "{$base}-{$w}.webp";
        }

        $result = [
            'path' => $variants[max(array_keys($variants))],
            'width' => $width,
            'height' => $height,
            'variants' => $variants,
        ];
        try {
            \App\Models\Media::create($result); // listed in Admin > Media
        } catch (\Throwable $e) {
            report($e);
        }

        return $result;
    }

    public function delete(string $path): void
    {
        Storage::disk('public')->delete($path);
    }
}
