# Go New Zealand Tours: exact copy of gonewzealandtours.com

A minimal Laravel 12 shell that serves a copy of https://gonewzealandtours.com/ (pages, CSS, JS, fonts, images), with a serve-time optimizer that
lifts its PageSpeed / Lighthouse scores without changing how it looks.

## Run it (port 8010)
Use the production-like router (gzip + long cache headers, which `php artisan serve` does not send):

    cd gonewzealandtours
    php -S 127.0.0.1:8010 -t public scripts/router.php

`php artisan serve --port=8010` also works, but its PageSpeed numbers are much worse (no compression, no caching).
On Apache, `public/.htaccess` does the same (mod_deflate, mod_expires, mod_headers).

## Admin (`/admin`)
Log in at http://127.0.0.1:8010/admin (email and password: `ADMIN_SEED_EMAIL` / `ADMIN_SEED_PASSWORD` in `.env`). Set up once:

    php artisan migrate          # database gonewzealandtours_admin (MySQL, root, no password: see .env)
    php artisan nz:import        # reads resources/mirror: 65 pages, 41 packages, FAQ questions, quiz wording, contact details, form field list; creates the admin user
    php artisan storage:link

- **Enquiries**: the saved site's forms (survey, quote popup, contact, newsletter) post to `/wp-admin/admin-ajax.php` on this site (`FormController`) instead of the original owner's, and land in the inbox: search/filter, status, notes, CSV export, delete, GoHighLevel sync + retry, e-mail to the staff addresses in Site settings.
- **Pages / Packages / FAQs / Quiz / Site settings**: edits show on the website at once. `App\Support\ContentOverrides` swaps the admin value for the live site's original (kept in each row's `original`) when a page is served; `resources/mirror` is never edited. Per page or package: SEO title, meta description, noindex, switch off (404, and removed from card lists), main heading, "find and replace" for any text. Package titles/durations, FAQ questions, quiz wording and the phone, email and social links change wherever that exact text stands on its own (cards, menus, headings). A package added in the admin shows the saved page of an existing package ("layout of") with its own title; it is not added to the card lists.
- **History and Trash** (`/admin/history`, `/admin/trash`): every admin change is recorded (who, when, before/after values: `App\Support\History`, table `revisions`); "Restore this version" puts chosen fields back (packages, pages, admin users, testimonials, quiz wording, page text/link/image edits). Deleted packages and admin users go to the Trash for 60 days (soft deletes), where they can be restored or deleted for good (asks for the admin password). `php artisan nz:purge-trash` (scheduled daily; the pages also tidy up when opened) removes expired trash and history older than a year. Passwords are never recorded.
- **Admin users**, **Integrations** (reCAPTCHA / GoHighLevel keys, stored encrypted), **Speed up the site** (`artisan optimize` from the browser).
- Limits: answer text of FAQs, testimonials (an embedded widget) and images are not editable fields; use "find and replace" for wording. Photos cannot be swapped.
- `?nz=live` bypasses the optimizer and the admin edits (page exactly as saved).

## What is where
- `resources/mirror/<path>/index.html`: the 119 pages exactly as the live site served them (never edited)
- `public/wp-content`, `public/wp-includes`: the live site's assets at the same paths (git-ignored, 357 MB; recreate with the scripts below)
- `app/Http/Controllers/MirrorController.php` + `routes/web.php`: serve every URL from `resources/mirror`
- `app/Support/MirrorOptimizer.php`: the serve-time optimizer (below); `app/Support/ContentOverrides.php`: applies admin edits when a page is served; `app/Http/Controllers/Admin/`, `routes/admin.php`, `resources/views/admin/`, `public/admin-assets/`: the admin; `FormController`: receives the forms
- `public/nz-fixes/` (`fixes.css`, `fixes.js`, `early.js`, `loader.js`): accessibility fixes, the script loader, a phone-only switch
- `public/nz-mobile/mobile-packages.{js,css}`: phone carousels for every card list (swipe row, prev/next, "n / total", autoplay that stops on touch), as on Go Iceland Tours
- `public/nz-assets/`: files the live pages load from other places (quiz icons from dreamtripsireland.com, a 1x1 gif for an image that 404s on live)
- `resources/mirror-snippets/nf-form-3.html`: a saved copy of the survey card's first step (see "Delayed scripts")
- `scripts/router.php`: the local server router; `scripts/compare/`: live-vs-local comparison tools (see its README)

## Re-making the copy
    node scripts/source-import/mirror-live.mjs scripts/source-import/urls.txt   # pages + assets from the live site
    node scripts/source-import/fix-asset-urls.mjs                               # point absolute asset URLs in css/js at local paths
    node scripts/source-import/localize-externals.mjs                           # save the dreamtripsireland.com images, remove dead @font-face rules
    SUBSET_FONT=<dir with `npm i subset-font`>/package.json node scripts/source-import/subset-icon-font.mjs   # 454 KB icon font -> ~12 KB (same glyphs; the full file stays as elementskit.full.woff)

## What the optimizer changes (when a page is served; nothing in `resources/mirror` is edited)
- removes the original owner's tracking (Google tags, Bing, Facebook pixel, click tracker) and WordPress emoji
- one stylesheet instead of ~40, same order (cached in `public/nz-bundles`); the unused dashicons sheet is left out
- localises images from dreamtripsireland.com; repairs links like `https://self-drive/`; makes the canonical link absolute; adds a meta description (from the page's own text) when missing
- hero section shows its background at once and its image is preloaded (a 768px copy on phones where WordPress made one); the two hero web fonts and, on wide screens, the icon font are preloaded; the survey and the ticker have reserved heights (no layout shift)
- plugin libraries the page does not use (DataTables, Plyr, tooltips, smooth scroll) are not loaded
- Delayed scripts: Ninja Forms (the survey and other forms), the chat widget and reCAPTCHA load on the first scroll, tap, key press or mouse move. The survey's first question is already on the page (a saved copy), so it is visible at once and works as soon as the scripts arrive (about a second).
- Phones only (`early.js`): Elementor's own carousel widgets are not started, because `mobile-packages.js` replaces them
- `fixes.js` gives icon-only links a name, adds context to "More Info" links, alt text, sensible heading levels, removes empty list roles and nudges text colours that fail WCAG AA contrast (only as far as needed)

Switches: `?nz=live` serves the page exactly as saved (no optimizer, no phone carousels); `?nzoff=css,nf,fx,early,mob` turns single parts off (for debugging).

## Measured with Lighthouse (local copy, router above)
| Page | Performance | Accessibility | Best practices | SEO |
|---|---|---|---|---|
| Home, desktop | 99 | 97 | 100 | 100 |
| Package page, desktop | 95 | 95 | 100 | 100 |
| Home, mobile | 92 | 97 | 100 | 100 |
| Package page, mobile | 91 | 95 | 100 | 100 |
Mobile results vary by a few points from run to run. PageSpeed Insights itself needs a public URL; numbers there will also depend on the host.

## Known differences from the live site
- Inter, Inter Tight, Plus Jakarta Sans, Roboto and Spectral: the live CSS points at `staging.gonewzealandtours.com`, which no longer exists, so those fonts never load on live either (the site shows a system font). The dead font rules are removed; nothing visible changes. To get the intended fonts, add real font files.
- The survey, chat widget and reCAPTCHA start after the first interaction; forms still call the live site's services.
- Text colours that failed contrast are slightly darker or lighter; phone carousels replace stacked card lists on phones.

### Edit content (admin → Pages / Packages → Edit content)
Every text, link and image of every page is editable (`App\Support\ContentItems` reads the page as served; edits are stored in `content_items` and applied at serve time by `ContentOverrides`).
Repeated blocks (FAQ entries, testimonials, package cards, itinerary days) can be removed, restored or copied (`content_blocks`). Header/footer text can apply to the whole site.
Limits: background photos set in CSS, the structure of menus, the quiz steps (see Quiz) and brand-new pages are not editable here.
