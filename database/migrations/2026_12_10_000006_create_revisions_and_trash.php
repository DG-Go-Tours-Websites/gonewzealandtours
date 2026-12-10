<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        // One row = one thing an admin did: who, what, and the values before and after (only the fields that changed).
        Schema::create('revisions', function (Blueprint $t) {
            $t->id();
            $t->unsignedBigInteger('admin_user_id')->nullable();
            $t->string('admin_name', 150)->nullable();
            $t->string('type', 30);                        // package | page | admin_user | testimonial | quiz_step | quiz_option | content
            $t->unsignedBigInteger('subject_id')->nullable();
            $t->string('subject_label', 191)->nullable();   // the item's name at the time
            $t->string('action', 20);                       // created | updated | deleted | restored | purged
            $t->json('before')->nullable();
            $t->json('after')->nullable();
            $t->json('meta')->nullable();                   // content edits: which text/link/image each field is
            $t->timestamp('created_at')->nullable()->index();
            $t->index(['type', 'subject_id']);
        });

        // Deleted packages and admin users go to the Trash for 60 days.
        Schema::table('packages', fn (Blueprint $t) => $t->softDeletes());
        Schema::table('admin_users', fn (Blueprint $t) => $t->softDeletes());
    }

    public function down(): void
    {
        Schema::table('admin_users', fn (Blueprint $t) => $t->dropSoftDeletes());
        Schema::table('packages', fn (Blueprint $t) => $t->dropSoftDeletes());
        Schema::dropIfExists('revisions');
    }
};
