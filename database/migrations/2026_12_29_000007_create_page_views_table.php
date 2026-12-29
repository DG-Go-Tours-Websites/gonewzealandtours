<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        // One row per page view. No cookies, no IP address and no user agent are stored: `visitor` is a one-way hash
        // (IP + browser + month + app key) that only lets us count unique visitors within a month.
        Schema::create('page_views', function (Blueprint $t) {
            $t->id();
            $t->date('day')->index();
            $t->char('month', 7)->index();      // 2026-12
            $t->char('visitor', 16);
            $t->string('path', 255);
            $t->string('referrer', 120)->nullable(); // host only
            $t->string('device', 10)->default('desktop');
            $t->timestamp('created_at')->useCurrent();
            $t->index(['month', 'visitor']);
            $t->index(['day', 'visitor']);
        });
    }

    public function down(): void { Schema::dropIfExists('page_views'); }
};
