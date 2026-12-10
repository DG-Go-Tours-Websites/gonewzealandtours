<?php

use Illuminate\Foundation\Inspiring;
use Illuminate\Support\Facades\Artisan;

Artisan::command('inspire', function () {
    $this->comment(Inspiring::quote());
})->purpose('Display an inspiring quote');

// Trash older than 60 days and history older than a year (needs the usual `php artisan schedule:run` cron; the Trash and History pages also tidy up when opened).
Illuminate\Support\Facades\Schedule::command('nz:purge-trash')->daily();
