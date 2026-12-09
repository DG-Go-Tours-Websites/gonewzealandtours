<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration {
    public function up(): void
    {
        // One row = one edited piece of a page (text, link, image address or image alt text). "page" is the page path ('' = home) or '*' for the whole site.
        Schema::create('content_items', function (Blueprint $t) {
            $t->id();
            $t->string('page', 191)->index();
            $t->string('kind', 10); // text | href | src | alt
            $t->char('hash', 32);   // md5(kind . original)
            $t->mediumText('original');
            $t->mediumText('value');
            $t->boolean('rich')->default(false); // value may hold simple formatting tags (strong, em, br...)
            $t->timestamps();
            $t->unique(['page', 'hash']);
        });
    }

    public function down(): void
    {
        Schema::dropIfExists('content_items');
    }
};
