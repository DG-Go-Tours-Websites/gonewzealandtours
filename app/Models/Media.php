<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Model;

class Media extends Model
{
    protected $table = 'media';
    protected $guarded = [];
    protected $casts = ['variants' => 'array'];

    /** A picture that came with the saved website (public/wp-content/uploads) rather than an admin upload. */
    public function isSite(): bool
    {
        return str_starts_with($this->path, 'wp-content/');
    }

    public static function urlFor(string $path): string
    {
        return str_starts_with($path, 'wp-content/') ? '/'.$path : '/storage/'.$path;
    }

    public function url(): string
    {
        return self::urlFor($this->path);
    }

    /** Smallest saved size that is still at least 300px wide, for the grid. */
    public function thumbUrl(): string
    {
        $best = null;
        foreach ((array) $this->variants as $w => $p) {
            if ((int) $w >= 300 && ($best === null || (int) $w < $best[0])) {
                $best = [(int) $w, $p];
            }
        }

        return self::urlFor($best[1] ?? $this->path);
    }
}
