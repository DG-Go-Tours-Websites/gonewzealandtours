<?php

namespace App\Services;

use App\Models\Media;
use Illuminate\Support\Facades\Storage;

/**
 * Lists images that are already in storage (uploaded or imported before the Media screen existed).
 * Files of one picture in several widths (name-480.webp, name-1600.webp) become one entry. Safe to run again.
 */
class MediaImporter
{
    /** @return int how many pictures were added */
    public static function run(): int
    {
        $disk = Storage::disk('public');
        $known = [];
        foreach (Media::query()->get(['path', 'variants']) as $m) {
            $known[$m->path] = true;
            foreach ((array) $m->variants as $v) {
                $known[$v] = true;
            }
        }

        $groups = [];
        foreach ($disk->allFiles() as $file) {
            if (! preg_match('~\.(webp|jpe?g|png)$~i', $file) || isset($known[$file])) {
                continue;
            }
            if (preg_match('~^(.*)-(\d+)(\.[a-z]+)$~i', $file, $m)) {
                $groups[$m[1].$m[3]][(int) $m[2]] = $file;
            } else {
                $groups[$file][0] = $file;
            }
        }

        $added = 0;
        foreach ($groups as $variants) {
            ksort($variants);
            $largest = end($variants);
            $size = @getimagesize($disk->path($largest)) ?: [null, null];
            Media::create([
                'path' => $largest, 'width' => $size[0], 'height' => $size[1],
                'variants' => count($variants) > 1 ? $variants : null,
            ]);
            $added++;
        }

        return $added;
    }
}
