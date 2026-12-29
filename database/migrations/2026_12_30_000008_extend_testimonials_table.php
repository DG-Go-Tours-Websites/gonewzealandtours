<?php

use App\Support\Reviews;
use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        Schema::table('testimonials', function (Blueprint $t) {
            $t->boolean('is_published')->default(true);
            $t->boolean('manual')->default(false);          // added in the admin (not imported from the saved site)
            $t->json('pages')->nullable();                  // pages it shows on (null = every page that has a reviews section)
            $t->string('avatar', 300)->nullable();          // photo; empty = initials
            $t->string('source_label', 60)->nullable();     // e.g. "See it on Google"; empty = no label
        });
        // The first import also picked up carousel slides that are not reviews: rebuild the list from the saved pages.
        Reviews::sync();
    }

    public function down(): void
    {
        Schema::table('testimonials', function (Blueprint $t) {
            $t->dropColumn(['is_published', 'manual', 'pages', 'avatar', 'source_label']);
        });
    }
};
