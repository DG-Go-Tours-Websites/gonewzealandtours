<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration {
    public function up(): void
    {
        // A repeated block of a page (FAQ entry, testimonial, package card, itinerary day...) that was removed, or a copy added after one.
        Schema::create('content_blocks', function (Blueprint $t) {
            $t->id();
            $t->string('page', 191)->index();
            $t->string('op', 8);            // remove | add
            $t->char('hash', 32);            // md5 of the original block (the anchor)
            $t->mediumText('anchor');        // the original block exactly as the page holds it
            $t->mediumText('html')->nullable(); // for 'add': the copy's markup
            $t->timestamps();
        });
    }

    public function down(): void
    {
        Schema::dropIfExists('content_blocks');
    }
};
