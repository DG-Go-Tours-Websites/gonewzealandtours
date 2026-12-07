<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Support\Facades\DB;

/**
 * "Scottish Highlands and Skye" (self drive) was titled "(8 Days)" on gonewzealandtours.com while its itinerary
 * has 10 days. Owner asked to correct it (2026-12-02): 10 days, 9 nights.
 */
return new class extends Migration
{
    public function up(): void
    {
        DB::table('packages')->where('slug', 'scottish-highlands-and-skye-self-drive')
            ->update(['title' => 'Scottish Highlands and Skye (10 Days)', 'nights' => 9]);
    }

    public function down(): void
    {
        DB::table('packages')->where('slug', 'scottish-highlands-and-skye-self-drive')
            ->update(['title' => 'Scottish Highlands and Skye (8 Days)', 'nights' => 7]);
    }
};
