<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        Schema::create('admin_users', function (Blueprint $t) {
            $t->id(); $t->string('name'); $t->string('email')->unique(); $t->string('password'); $t->rememberToken(); $t->timestamps();
        });
        Schema::create('site_settings', function (Blueprint $t) {
            $t->id(); $t->string('key')->unique(); $t->longText('value')->nullable(); $t->timestamps();
        });
        Schema::create('media', function (Blueprint $t) {
            $t->id(); $t->string('path'); $t->string('alt')->nullable(); $t->unsignedInteger('width')->nullable(); $t->unsignedInteger('height')->nullable();
            $t->json('variants')->nullable(); $t->string('credit')->nullable(); $t->timestamps();
        });

        // Every saved page except /package/*: home, tour types, locations, team, blog, legal and landing pages.
        // `original` is what the live site had when imported; the serve-time layer swaps original -> current.
        Schema::create('pages', function (Blueprint $t) {
            $t->id(); $t->string('path')->unique();        // '' = home, 'about-us', 'location/rotorua'
            $t->string('kind', 20)->index();               // home|page|tour_type|location|team|category|blog
            $t->string('title'); $t->string('h1')->nullable();
            $t->string('seo_title')->nullable(); $t->string('meta_description', 400)->nullable();
            $t->boolean('noindex')->default(false); $t->boolean('is_published')->default(true);
            $t->json('replacements')->nullable();         // [{find, replace}] for this page only
            $t->json('original')->nullable();
            $t->timestamps();
        });
        Schema::create('packages', function (Blueprint $t) {
            $t->id(); $t->string('slug')->unique(); $t->string('title'); $t->string('duration')->nullable();
            $t->string('tour_type', 40)->nullable(); $t->string('image_url', 500)->nullable();
            $t->string('seo_title')->nullable(); $t->string('meta_description', 400)->nullable();
            $t->boolean('noindex')->default(false); $t->boolean('is_published')->default(true);
            $t->json('replacements')->nullable(); $t->json('original')->nullable();
            $t->string('template_slug')->nullable();      // a package added in the admin shows this saved page with its own title
            $t->timestamps();
        });
        Schema::create('faqs', function (Blueprint $t) {
            $t->id(); $t->string('page_path')->index(); $t->unsignedInteger('sort_order')->default(0);
            $t->string('question', 400); $t->string('original_question', 400); $t->timestamps();
        });
        Schema::create('quiz_steps', function (Blueprint $t) {
            $t->id(); $t->unsignedInteger('field_id')->unique(); $t->unsignedInteger('sort_order')->default(0);
            $t->string('type', 30); $t->string('question', 400); $t->string('original_question', 400); $t->timestamps();
        });
        Schema::create('quiz_options', function (Blueprint $t) {
            $t->id(); $t->foreignId('quiz_step_id')->constrained()->cascadeOnDelete(); $t->unsignedInteger('sort_order')->default(0);
            $t->string('label', 300); $t->string('original_label', 300); $t->timestamps();
        });

        Schema::create('enquiries', function (Blueprint $t) {
            $t->id();
            $t->unsignedInteger('form_id')->nullable()->index();
            $t->string('form_name');                          // Main Quiz | Get Quote Popup | Contact Me | Newsletter | ...
            $t->string('first_name')->nullable(); $t->string('last_name')->nullable();
            $t->string('email')->nullable()->index(); $t->string('phone', 40)->nullable();
            $t->string('package_name')->nullable(); $t->string('preferred_date')->nullable();
            $t->text('message')->nullable();
            $t->json('answers')->nullable();                  // [{label, value}] every visible field as the visitor saw it
            $t->boolean('consent_given')->default(false); $t->text('consent_text')->nullable();
            $t->string('ip_address', 45)->nullable(); $t->text('user_agent')->nullable(); $t->text('page_url')->nullable();
            $t->json('tracking')->nullable();                 // utm_*, gclid
            $t->string('status')->default('new')->index();    // new|contacted|quoted|won|lost
            $t->text('notes')->nullable();
            $t->string('ghl_status')->default('off'); $t->string('ghl_contact_id')->nullable(); $t->text('ghl_error')->nullable(); $t->timestamp('ghl_synced_at')->nullable();
            $t->timestamps();
        });
    }

    public function down(): void
    {
        foreach (['enquiries', 'quiz_options', 'quiz_steps', 'faqs', 'packages', 'pages', 'media', 'site_settings', 'admin_users'] as $n) Schema::dropIfExists($n);
    }
};
