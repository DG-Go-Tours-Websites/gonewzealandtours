<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Model;

class Page extends Model
{
    protected $guarded = [];
    protected $casts = ['replacements' => 'array', 'original' => 'array', 'noindex' => 'boolean', 'is_published' => 'boolean'];
    public function getUrlAttribute(): string { return '/'.($this->path === '' ? '' : $this->path.'/'); }
}
