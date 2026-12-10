<?php

namespace App\Console\Commands;

use App\Models\AdminUser;
use App\Models\Faq;
use App\Models\Package;
use App\Models\Page;
use App\Models\QuizOption;
use App\Models\QuizStep;
use App\Models\SiteSetting;
use App\Models\Testimonial;
use App\Support\ContentOverrides;
use Illuminate\Console\Command;

/**
 * Reads the saved pages in resources/mirror and fills the admin tables: pages, packages, FAQ questions, quiz wording, contact details
 * and the field list the form receiver needs (resources/mirror-snippets/nf-forms.json). Safe to run again: it only adds what is missing
 * and never overwrites edits (the `original` values are the live site's text, kept so edits can be swapped in at serve time).
 */
class NzImport extends Command
{
    protected $signature = 'nz:import {--fresh : forget every edit and import again}';
    protected $description = 'Import the saved gonewzealandtours.com pages into the admin';

    private const PAGES = ['about-us', 'self-drive', 'chauffeur-driven', 'coach-tours', 'blog', 'contact-us', 'terms-and-conditions', 'frequently-asked-questions', 'faq', 'why-us', 'privacy-policies', 'privacy-policy', 'meet-our-team', 'testimonials', 'thank-you', 'explore-ireland', 'small-group-tours', 'private-tours', 'escorted-tours', 'group-tours', 'honeymoon', 'luxury-tours', 'discover-new-zealand', 'self-drive-nz'];

    public function handle(): int
    {
        if ($this->option('fresh')) {
            foreach ([Testimonial::class, Faq::class, QuizOption::class, QuizStep::class, Package::class, Page::class] as $m) { in_array(\Illuminate\Database\Eloquent\SoftDeletes::class, class_uses_recursive($m)) ? $m::withTrashed()->forceDelete() : $m::query()->delete(); }
        }
        $root = resource_path('mirror');
        $forms = [];
        $pages = $packages = $faqs = $testimonials = 0;
        $seenFaq = [];

        $dirs = [];
        $it = new \RecursiveIteratorIterator(new \RecursiveDirectoryIterator($root, \FilesystemIterator::SKIP_DOTS));
        foreach ($it as $f) { if ($f->getFilename() === 'index.html') { $dirs[] = trim(str_replace('\\', '/', substr($f->getPath(), strlen($root))), '/'); } }
        sort($dirs);

        foreach ($dirs as $rel) {
            $path = $rel === 'index' ? '' : $rel;
            $html = (string) file_get_contents($root.'/'.$rel.'/index.html');
            $isPackage = str_starts_with($path, 'package/');

            $rawTitle = $this->first('~<title>(.*?)</title>~is', $html);
            $seoTitle = html_entity_decode(trim($rawTitle), ENT_QUOTES | ENT_HTML5);
            $short = trim(preg_replace('~\s*[\x{2013}\x{2014}|-]\s*Go ?New ?Zealand ?Tours\s*$~iu', '', $seoTitle)) ?: $seoTitle;
            $desc = html_entity_decode($this->first('~<meta[^>]+name=["\']description["\'][^>]+content=["\']([^"\']*)~i', $html) ?: $this->first('~<meta[^>]+property=["\']og:description["\'][^>]+content=["\']([^"\']*)~i', $html), ENT_QUOTES | ENT_HTML5);
            $h1raw = trim(strip_tags($this->first('~<h1[^>]*>(.*?)</h1>~is', $html)));
            $h1 = html_entity_decode($h1raw, ENT_QUOTES | ENT_HTML5);

            foreach ($this->nfForms($html) as $id => $f) { $forms[$id] = $f; }

            if ($isPackage) {
                $slug = substr($path, 8);
                if (Package::where('slug', $slug)->exists()) { continue; }
                $img = null;
                $duration = $this->first('~(\d+\s*Days?\s*/\s*\d+\s*Nights?(?:\s*Tour)?)~i', strip_tags($html)) ?: null;
                $title = $h1 ?: $short;
                Package::create(['slug' => $slug, 'title' => $title, 'duration' => $duration, 'image_url' => $img, 'seo_title' => $seoTitle, 'meta_description' => $desc ?: null,
                    'original' => ['title' => $title, 'duration' => $duration, 'image_url' => $img, 'seo_title' => $seoTitle, 'meta_description' => $desc ?: null]]);
                $packages++;
            } elseif (! Page::where('path', $path)->exists()) {
                $kind = $path === '' ? 'home' : (str_contains($path, '/') ? explode('/', $path)[0] : (in_array($path, ['self-drive', 'chauffeur-driven', 'coach-tours'], true) ? 'tour_type' : (in_array($path, self::PAGES, true) ? 'page' : 'blog')));
                $title = $h1 ?: $short ?: ($path ?: 'Home');
                Page::create(['path' => $path, 'kind' => $kind, 'title' => $path === '' ? 'Home' : $title, 'h1' => $h1 ?: null, 'seo_title' => $seoTitle, 'meta_description' => $desc ?: null,
                    'original' => ['h1' => $h1 ?: null, 'seo_title' => $seoTitle, 'meta_description' => $desc ?: null]]);
                $pages++;
            }

            // Testimonials (review slides in the carousels)
            foreach (preg_split('~<div class="swiper-slide"~', $html) as $slide) {
                if (! preg_match_all('~<h5 class="elementor-heading-title[^>]*>(.*?)</h5>~s', $slide, $h) || count($h[1]) < 2 || ! preg_match('~<div class="elementor-widget-container">\s*<p>(.*?)</p>~s', $slide, $q) && ! preg_match('~<p>(.{40,}?)</p>~s', $slide, $q)) { continue; }
                $name = trim(html_entity_decode(strip_tags($h[1][0]), ENT_QUOTES | ENT_HTML5)); $when = trim(html_entity_decode(strip_tags($h[1][1]), ENT_QUOTES | ENT_HTML5)); $quote = trim(html_entity_decode(strip_tags($q[1]), ENT_QUOTES | ENT_HTML5));
                if ($name === '' || $quote === '' || Testimonial::where('original_quote', $quote)->exists()) { continue; }
                Testimonial::create(['sort_order' => Testimonial::count(), 'name' => $name, 'when_text' => $when, 'quote' => $quote, 'original_name' => $name, 'original_when' => $when, 'original_quote' => $quote]); $testimonials++;
            }

            // FAQ accordions
            if (preg_match_all('~<div class="e-n-accordion-item-title-text">(.*?)</div>~s', $html, $m)) {
                foreach ($m[1] as $i => $q) {
                    $q = trim(html_entity_decode(strip_tags($q), ENT_QUOTES | ENT_HTML5));
                    if ($q === '' || isset($seenFaq[$q]) || Faq::where('original_question', $q)->exists()) { continue; }
                    $seenFaq[$q] = 1;
                    Faq::create(['page_path' => $path, 'sort_order' => $i, 'question' => $q, 'original_question' => $q]); $faqs++;
                }
            }
        }

        // Form field list for the receiver, and the quiz wording (form 3 is the survey)
        @mkdir(resource_path('mirror-snippets'), 0777, true);
        file_put_contents(resource_path('mirror-snippets/nf-forms.json'), json_encode($forms, JSON_UNESCAPED_SLASHES | JSON_PRETTY_PRINT));
        $steps = 0;
        foreach ($forms[3]['raw'] ?? [] as $i => $f) {
            if (! in_array($f['type'] ?? '', ['listradio', 'listselect'], true) || QuizStep::where('field_id', $f['id'])->exists()) { continue; }
            $label = trim(html_entity_decode(strip_tags($f['label'] ?? ''), ENT_QUOTES | ENT_HTML5));
            if (stripos($label, 'country code') !== false) { continue; }
            $step = QuizStep::create(['field_id' => $f['id'], 'sort_order' => $i, 'type' => $f['type'], 'question' => $label, 'original_question' => $label]);
            foreach (($f['options'] ?? []) as $j => $o) {
                $ol = trim(html_entity_decode(strip_tags((string) ($o['label'] ?? '')), ENT_QUOTES | ENT_HTML5));
                if ($ol !== '') { QuizOption::create(['quiz_step_id' => $step->id, 'sort_order' => $j, 'label' => $ol, 'original_label' => $ol]); }
            }
            $steps++;
        }
        foreach ($forms as &$f) { unset($f['raw']); }
        file_put_contents(resource_path('mirror-snippets/nf-forms.json'), json_encode($forms, JSON_UNESCAPED_SLASHES | JSON_PRETTY_PRINT));

        // Home page: a descriptive title and description in place of the live site's bare "GoNewZealandTours" (only while still untouched)
        if ($home = Page::where('path', '')->first()) {
            $o = $home->original ?? [];
            if ($home->seo_title === ($o['seo_title'] ?? null)) { $home->seo_title = 'Go New Zealand Tours | Self-Drive, Chauffeur & Coach Tours'; }
            if ($home->meta_description === ($o['meta_description'] ?? null) || blank($home->meta_description)) { $home->meta_description = 'Plan your New Zealand holiday with Go New Zealand Tours: self-drive, chauffeur-driven and coach tour packages with expert local guides and 24/7 support.'; }
            $home->save();
        }

        $this->settings($root);
        $this->admin();
        ContentOverrides::forget();
        $this->info("Imported: $pages pages, $packages packages, $faqs FAQ questions, $testimonials testimonials, $steps quiz questions, ".count($forms).' forms.');

        return self::SUCCESS;
    }

    private function first(string $re, string $s): string
    {
        return preg_match($re, $s, $m) ? $m[1] : '';
    }

    /** @return array<int,array> form id => [title, fields => id => [type,label,key], options => id => [value => label], raw => fields] */
    private function nfForms(string $html): array
    {
        $out = [];
        if (preg_match_all('~form\.id=\'(\d+)\';form\.settings=(\{.*?\});form\.fields=(\[.*?\]);nfForms\.push~s', $html, $m, PREG_SET_ORDER)) {
            foreach ($m as $x) {
                $s = json_decode($x[2], true); $fields = json_decode($x[3], true);
                if (! is_array($fields)) { continue; }
                $f = ['title' => $s['title'] ?? ('Form '.$x[1]), 'fields' => [], 'options' => [], 'raw' => []];
                foreach ($fields as $fl) {
                    $id = (string) ($fl['id'] ?? '');
                    $f['fields'][$id] = ['type' => $fl['type'] ?? '', 'label' => $fl['label'] ?? '', 'key' => $fl['key'] ?? ''];
                    foreach (($fl['options'] ?? []) as $o) { $f['options'][$id][(string) ($o['value'] ?? '')] = trim(strip_tags(html_entity_decode((string) ($o['label'] ?? '')))); }
                    $f['raw'][] = ['id' => $fl['id'] ?? null, 'type' => $fl['type'] ?? '', 'label' => $fl['label'] ?? '', 'options' => $fl['options'] ?? []];
                }
                $out[(int) $x[1]] = $f;
            }
        }

        return $out;
    }

    /** Contact details found on the home page: the originals are what edits in Site settings replace. */
    private function settings(string $root): void
    {
        $html = (string) @file_get_contents($root.'/index/index.html');
        $found = [
            'phone' => $this->first('~href="tel:[^"]*"[^>]*>([^<]+)</a>~', $html),
            'phone_href' => rawurldecode($this->first('~href="tel:([^"]*)"~', $html)),
            'email' => $this->first('~href="mailto:(marketing@[^"]*)"~', $html) ?: $this->first('~href="mailto:([^"]*)"~', $html),
            'social_facebook' => $this->first('~href="(https://www\.facebook\.com/[^"]*)"~', $html),
            'social_instagram' => $this->first('~href="(https://www\.instagram\.com/[^"]*)"~', $html),
        ];
        $orig = ['phone' => 'orig_phone', 'phone_href' => 'orig_phone_href', 'email' => 'orig_email', 'social_facebook' => 'orig_facebook', 'social_instagram' => 'orig_instagram'];
        foreach ($found as $k => $v) {
            if ($v === '') { continue; }
            if (SiteSetting::get($orig[$k]) === null) { SiteSetting::put($orig[$k], $v); }
            if (SiteSetting::get($k) === null) { SiteSetting::put($k, $v); }
        }
        foreach (['brand_name' => 'Go New Zealand Tours', 'company_name' => 'Go New Zealand Tours'] as $k => $v) {
            if (SiteSetting::get($k) === null) { SiteSetting::put($k, $v); }
        }
    }

    private function admin(): void
    {
        $email = config('nz.admin_seed_email'); $pw = config('nz.admin_seed_password');
        if ($email && $pw && ! AdminUser::where('email', $email)->exists()) {
            AdminUser::create(['name' => config('nz.admin_seed_name'), 'email' => $email, 'password' => $pw]);
            $this->info("Admin user created: $email");
        }
    }
}
