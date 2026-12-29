<?php

namespace App\Services;

use App\Models\Media;
use Illuminate\Support\Facades\File;
use Illuminate\Support\Facades\Storage;

/**
 * Lists images that are already on the server: the pictures of the saved website (public/wp-content/uploads) and
 * anything in storage from earlier uploads. Several sizes of one picture (name-480.webp, name-300x200.jpg) become one
 * entry. Safe to run again.
 */
class MediaImporter
{
    /** @return int how many pictures were added */
    public static function run(): int
    {
        $known = [];
        foreach (Media::query()->get(['path', 'variants']) as $m) {
            foreach (array_merge([$m->path], array_values((array) $m->variants)) as $f) {
                $known[self::split($f)[0]] = true;
            }
        }

        $added = 0;
        $disk = Storage::disk('public');
        $added += self::import($disk->allFiles(), fn ($f) => $disk->path($f), $known);

        $root = public_path();
        $site = [];
        if (is_dir($root.'/wp-content/uploads')) {
            foreach (File::allFiles($root.'/wp-content/uploads') as $f) {
                $site[] = 'wp-content/uploads/'.str_replace('\\', '/', $f->getRelativePathname());
            }
        }
        $added += self::import($site, fn ($f) => $root.'/'.$f, $known);

        return $added;
    }

    /** [folder/name without extension and size suffix, width] */
    private static function split(string $file): array
    {
        $stem = preg_replace('~\.[a-z]+$~i', '', $file);
        if (preg_match('~^(.*)-(\d+)x\d+$~', $stem, $m) || preg_match('~^(.*)-(\d{2,4})$~', $stem, $m)) {
            return [$m[1], (int) $m[2]];
        }

        return [$stem, 0];
    }

    private static function import(array $files, \Closure $abs, array $known): int
    {
        // group: folder/name (without size suffix and extension) => ext => [width => file]
        $groups = [];
        foreach ($files as $file) {
            if (! preg_match('~\.(webp|jpe?g|png)$~i', $file, $e)) {
                continue;
            }
            $ext = strtolower($e[1]);
            [$stem, $width] = self::split($file);
            if (isset($known[$stem])) {
                continue; // this picture (in any format or size) is already listed
            }
            $groups[$stem][$ext][$width] = $file;
        }

        $added = 0;
        foreach ($groups as $byExt) {
            $files = $byExt['webp'] ?? reset($byExt);
            ksort($files);
            $path = $files[0] ?? end($files);
            $variants = array_filter($files, fn ($f) => $f !== $path);
            $size = @getimagesize($abs($path)) ?: [null, null];
            Media::create([
                'path' => $path, 'width' => $size[0], 'height' => $size[1],
                'variants' => $variants ?: null,
            ]);
            $added++;
        }

        return $added;
    }
}
