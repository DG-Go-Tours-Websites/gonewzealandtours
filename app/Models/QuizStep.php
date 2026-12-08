<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Model;

class QuizStep extends Model
{
    protected $guarded = [];
    public function options() { return $this->hasMany(QuizOption::class)->orderBy('sort_order'); }
}
