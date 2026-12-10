<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\SoftDeletes;

class Package extends Model
{
    use SoftDeletes;

    protected $guarded = [];
    protected $casts = ['replacements' => 'array', 'original' => 'array', 'noindex' => 'boolean', 'is_published' => 'boolean'];
    public function getRouteKeyName(): string { return 'slug'; }
    public function getUrlAttribute(): string { return '/package/'.$this->slug.'/'; }
}
