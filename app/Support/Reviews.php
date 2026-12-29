<?php

namespace App\Support;

use App\Models\Testimonial;
use Illuminate\Support\Facades\Schema;

/**
 * The reviews section of the saved pages (home, About Us, Testimonials, self-drive...): a desktop grid of review cards plus a
 * phone/tablet slider holding the same reviews. At serve time both are replaced by cards built from the Testimonials list in
 * the admin, in the card design of the saved site:
 *  - 3 reviews or fewer: a centred row (it wraps on narrow screens), no slider
 *  - 4 or more: a slider (3 cards on desktop, 1 on phones) with arrows
 * ?nzoff=reviews shows the page as saved. Package pages have their own per-package reviews and are not touched.
 */
class Reviews
{
    public const SLIDER_FROM = 4;
    private const LABEL = 'See it on Google';

    // --- reading the saved pages ---------------------------------------------------------------------------------------------

    /** [start, end) of the balanced <div> that opens at $start */
    public static function block(string $html, int $start): ?array
    {
        $d = 0;
        if (! preg_match_all('~<(/?)div\b[^>]*>~', $html, $m, PREG_OFFSET_CAPTURE, $start)) {
            return null;
        }
        foreach ($m[0] as $i => [$tag, $off]) {
            $d += $m[1][$i][0] === '/' ? -1 : 1;
            if ($d === 0) {
                return [$start, $off + strlen($tag)];
            }
        }

        return null;
    }

    /** @return array{grid:array{0:int,1:int},carousel:?array,cards:array<int,string>}|null */
    public static function find(string $html): ?array
    {
        if (! str_contains($html, self::LABEL)) {
            return null;
        }
        if (! preg_match_all('~<div class="elementor-element elementor-element-\w+ (?=[^"]*\be-grid\b)(?=[^"]*elementor-hidden-tablet)(?=[^"]*elementor-hidden-mobile)[^"]*"~', $html, $gm, PREG_OFFSET_CAPTURE)) {
            return null;
        }
        foreach ($gm[0] as [$tag, $at]) {
            $grid = self::block($html, $at);
            if (! $grid || ! str_contains(substr($html, $grid[0], $grid[1] - $grid[0]), self::LABEL)) {
                continue;
            }
            // the cards are the grid's direct children
            $inner = $grid[0] + strlen($tag);
            $inner = strpos($html, '>', $inner) + 1;
            $cards = [];
            $pos = $inner;
            while (preg_match('~<div\b~', $html, $cm, PREG_OFFSET_CAPTURE, $pos) && $cm[0][1] < $grid[1]) {
                $b = self::block($html, $cm[0][1]);
                if (! $b || $b[1] > $grid[1]) {
                    break;
                }
                $cards[] = substr($html, $b[0], $b[1] - $b[0]);
                $pos = $b[1];
            }
            $carousel = null;
            if (preg_match('~<div class="elementor-element elementor-element-\w+ (?=[^"]*elementor-hidden-desktop)(?=[^"]*elementor-widget-n-carousel)[^"]*"~', $html, $km, PREG_OFFSET_CAPTURE, $grid[1])) {
                $c = self::block($html, $km[0][1]);
                if ($c && str_contains(substr($html, $c[0], $c[1] - $c[0]), self::LABEL)) {
                    $carousel = $c;
                }
            }

            return ['grid' => $grid, 'carousel' => $carousel, 'cards' => $cards];
        }

        return null;
    }

    /** name, when, quote, avatar of one saved review card */
    public static function parseCard(string $card): ?array
    {
        if (! preg_match_all('~<h5\b[^>]*>(.*?)</h5>~s', $card, $h) || count($h[1]) < 2 || ! preg_match('~<p>(.*?)</p>~s', $card, $q)) {
            return null;
        }
        $txt = fn (string $s) => trim(html_entity_decode(strip_tags($s), ENT_QUOTES | ENT_HTML5));
        $avatar = preg_match('~<img[^>]*src="([^"]+)"[^>]*width="55"|<img[^>]*width="55"[^>]*src="([^"]+)"~', $card, $a) ? ($a[1] ?: $a[2]) : null;
        $row = ['name' => $txt($h[1][0]), 'when' => $txt($h[1][1]), 'quote' => $txt($q[1]), 'avatar' => $avatar, 'source' => str_contains($card, self::LABEL) ? self::LABEL : null];

        return $row['name'] !== '' && $row['quote'] !== '' ? $row : null;
    }

    // --- the list: rebuilt from the saved pages -----------------------------------------------------------------------------

    /** Make the Testimonials list match the reviews on the saved pages (idempotent; admin edits and added reviews are kept). */
    public static function sync(): array
    {
        $seen = [];
        $added = 0;
        $root = resource_path('mirror');
        $it = new \RecursiveIteratorIterator(new \RecursiveDirectoryIterator($root, \FilesystemIterator::SKIP_DOTS));
        foreach ($it as $f) {
            if ($f->getFilename() !== 'index.html') {
                continue;
            }
            $path = trim(str_replace('\\', '/', substr($f->getPath(), strlen($root))), '/');
            $html = (string) file_get_contents($f->getPathname());
            if (! ($found = self::find($html))) {
                continue;
            }
            $page = $path === 'index' ? '' : $path;
            foreach ($found['cards'] as $card) {
                if (! ($c = self::parseCard($card))) {
                    continue;
                }
                $t = Testimonial::where('original_quote', $c['quote'])->first();
                if (! $t) {
                    $t = Testimonial::create(['sort_order' => Testimonial::count(), 'name' => $c['name'], 'when_text' => $c['when'], 'quote' => $c['quote'],
                        'original_name' => $c['name'], 'original_when' => $c['when'], 'original_quote' => $c['quote'], 'avatar' => $c['avatar'], 'source_label' => $c['source']]);
                    $added++;
                }
                // the first import sometimes took the wrong heading as the name: correct rows nobody has edited
                if (! $t->manual && $t->name === $t->original_name && $t->when_text === $t->original_when) {
                    $t->fill(['name' => $c['name'], 'when_text' => $c['when'], 'original_name' => $c['name'], 'original_when' => $c['when']]);
                }
                $pages = (array) ($t->pages ?? []);
                if (! in_array($page, $pages, true)) {
                    $pages[] = $page;
                    $t->pages = $pages;
                }
                $t->avatar = $t->avatar ?: $c['avatar'];
                if ($t->source_label === null && $c['source']) { $t->source_label = $c['source']; } // an empty string = an admin removed it
                $t->save();
                $seen[$t->id] = true;
            }
        }
        // rows that came from the first import but are not reviews on any saved page (carousel slides of packages, buttons...)
        $removed = $seen ? Testimonial::where('manual', false)->whereNotIn('id', array_keys($seen))->delete() : 0;
        ContentOverrides::forget();

        return ['added' => $added, 'removed' => $removed, 'total' => Testimonial::count()];
    }

    // --- serving -------------------------------------------------------------------------------------------------------------

    /** The reviews to show on a page (path '' = home) */
    public static function forPage(string $path)
    {
        return Testimonial::where('is_published', true)->orderBy('sort_order')->orderBy('id')->get()
            ->filter(fn ($t) => $t->pages === null || in_array($path, (array) $t->pages, true))->values();
    }

    public static function apply(string $html, string $path): string
    {
        try {
            if (! str_contains($html, self::LABEL) || ! Schema::hasColumn('testimonials', 'is_published')) {
                return $html;
            }
            $found = self::find($html);
            if (! $found || ! $found['cards'] || ! ($rows = self::forPage($path))->count()) {
                return $html;
            }
            $new = self::render($found['cards'][0], $rows);
            // replace the later block first so the earlier offsets stay valid
            if ($found['carousel']) {
                $html = substr($html, 0, $found['carousel'][0]).substr($html, $found['carousel'][1]);
            }

            return substr($html, 0, $found['grid'][0]).$new.substr($html, $found['grid'][1]);
        } catch (\Throwable $e) {
            report($e);

            return $html;
        }
    }

    /** One card from the saved card used as the template */
    public static function card(string $tpl, Testimonial $t): string
    {
        $tpl = preg_replace('~\sdata-id="\w+"~', '', $tpl);       // ids must stay unique on the page
        $n = 0;
        $tpl = preg_replace_callback('~(<h5\b[^>]*>)(.*?)(</h5>)~s', function ($m) use (&$n, $t) {
            $n++;

            return $m[1].htmlspecialchars($n === 1 ? $t->name : (string) $t->when_text, ENT_QUOTES | ENT_SUBSTITUTE).$m[3];
        }, $tpl, 2);
        $tpl = preg_replace_callback('~<p>.*?</p>~s', fn () => '<p>'.nl2br(htmlspecialchars($t->quote, ENT_QUOTES | ENT_SUBSTITUTE)).'</p>', $tpl, 1);
        // photo, or the initials when there is none
        $tpl = preg_replace_callback('~<img\b[^>]*width="55"[^>]*>~', function ($m) use ($t) {
            if ($t->avatar) {
                return preg_replace('~src="[^"]*"~', 'src="'.htmlspecialchars($t->avatar, ENT_QUOTES).'"', preg_replace('~\s(srcset|sizes)="[^"]*"~', '', $m[0]));
            }
            $ini = collect(preg_split('~[\s&]+~', trim($t->name)))->filter()->take(2)->map(fn ($w) => mb_strtoupper(mb_substr($w, 0, 1)))->implode('');

            return '<span class="nz-avatar" aria-hidden="true">'.htmlspecialchars($ini).'</span>';
        }, $tpl, 1);
        // the "See it on Google" label
        $tpl = preg_replace_callback('~(<span class="elementor-heading-title[^>]*>)'.preg_quote(self::LABEL, '~').'(</span>)~', function ($m) use ($t) {
            return $m[1].htmlspecialchars((string) $t->source_label, ENT_QUOTES | ENT_SUBSTITUTE).$m[2];
        }, $tpl, 1);
        if (blank($t->source_label)) {
            // drop the whole row (Google logo + label): the innermost container around the label
            $at = strpos($tpl, '<span class="elementor-heading-title');
            if ($at !== false && preg_match_all('~<div class="elementor-element[^"]*\be-con\b[^"]*"~', substr($tpl, 0, $at), $cm, PREG_OFFSET_CAPTURE)) {
                foreach (array_reverse($cm[0]) as [$tag, $off]) {
                    $blk = self::block($tpl, $off);
                    if ($blk && $blk[1] > $at) {
                        $tpl = substr($tpl, 0, $blk[0]).substr($tpl, $blk[1]);
                        break;
                    }
                }
            }
        }

        return $tpl;
    }

    public static function render(string $template, $rows): string
    {
        $cards = $rows->map(fn ($t) => '<div class="nz-review">'.self::card($template, $t).'</div>')->implode('');
        if ($rows->count() < self::SLIDER_FROM) {
            return '<div class="nz-reviews nz-reviews--row" data-count="'.$rows->count().'">'.$cards.'</div>';
        }

        return '<div class="nz-reviews-wrap" data-nz-slider><button type="button" class="nz-reviews-btn nz-reviews-prev" aria-label="Previous reviews">&#8249;</button>'
            .'<div class="nz-reviews nz-reviews--slider" role="region" aria-roledescription="carousel" aria-label="Customer reviews" tabindex="0" data-count="'.$rows->count().'">'.$cards.'</div>'
            .'<button type="button" class="nz-reviews-btn nz-reviews-next" aria-label="Next reviews">&#8250;</button></div>';
    }
}
