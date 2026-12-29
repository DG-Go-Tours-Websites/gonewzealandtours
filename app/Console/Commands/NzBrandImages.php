<?php

namespace App\Console\Commands;

use App\Support\Brand;
use Illuminate\Console\Command;

/** Recolours the logo and favicon to the darker brand orange (see App\Support\Brand). Originals are never touched. */
class NzBrandImages extends Command
{
    protected $signature = 'nz:brand-images';
    protected $description = 'Make logo and favicon copies in the darker brand orange';

    public function handle(): int
    {
        if (! function_exists('imagewebp')) { $this->error('PHP GD with WebP support is needed.'); return self::FAILURE; }
        foreach (Brand::IMAGES as $u) { $this->line((Brand::recolor($u) ? 'made   ' : 'missing ').$u); }

        return self::SUCCESS;
    }
}
