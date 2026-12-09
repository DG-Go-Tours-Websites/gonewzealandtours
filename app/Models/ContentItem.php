<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Model;

class ContentItem extends Model
{
    protected $guarded = [];
    protected $casts = ['rich' => 'boolean'];

    public static function hash(string $kind, string $original): string
    {
        return md5($kind."\0".$original);
    }
}
