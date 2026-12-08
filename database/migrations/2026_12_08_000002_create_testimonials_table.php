<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        Schema::create('testimonials', function (Blueprint $t) {
            $t->id(); $t->unsignedInteger('sort_order')->default(0);
            $t->string('name', 150); $t->string('when_text', 100)->nullable(); $t->text('quote');
            $t->string('original_name', 150); $t->string('original_when', 100)->nullable(); $t->text('original_quote');
            $t->timestamps();
        });
    }

    public function down(): void { Schema::dropIfExists('testimonials'); }
};
