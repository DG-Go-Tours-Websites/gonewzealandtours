<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Model;

class Revision extends Model
{
    public const UPDATED_AT = null;

    protected $guarded = [];
    protected $casts = ['before' => 'array', 'after' => 'array', 'meta' => 'array'];
}
