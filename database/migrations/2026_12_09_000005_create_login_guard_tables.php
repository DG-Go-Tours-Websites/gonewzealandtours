<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        // One row per wrong password, kept only to count recent failures.
        Schema::create('login_attempts', function (Blueprint $table) {
            $table->id();
            $table->string('ip', 45)->index();
            $table->string('email')->nullable();
            $table->timestamp('created_at')->nullable()->index();
        });

        // One row per IP address that has been locked out. `strikes` doubles the next lock.
        Schema::create('login_lockouts', function (Blueprint $table) {
            $table->id();
            $table->string('ip', 45)->unique();
            $table->unsignedInteger('strikes')->default(0);
            $table->timestamp('locked_until')->nullable();
            $table->timestamp('last_locked_at')->nullable();
            $table->timestamps();
        });
    }

    public function down(): void
    {
        Schema::dropIfExists('login_lockouts');
        Schema::dropIfExists('login_attempts');
    }
};
