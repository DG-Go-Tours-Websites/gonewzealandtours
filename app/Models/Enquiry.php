<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Model;

class Enquiry extends Model
{
    protected $guarded = ['id'];
    protected $casts = ['answers' => 'array', 'tracking' => 'array', 'consent_given' => 'boolean', 'ghl_synced_at' => 'datetime'];
    public function getFullNameAttribute(): string { return trim($this->first_name.' '.$this->last_name) ?: ($this->email ?: 'Unknown'); }
}
