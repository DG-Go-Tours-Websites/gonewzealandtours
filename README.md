# Go New Zealand Tours: exact copy of gonewzealandtours.com

A minimal Laravel 12 shell that serves a 100% static copy of https://gonewzealandtours.com/ (pages, CSS, JS, fonts, images).

- `resources/mirror/<path>/index.html`: the 106 pages as the live site serves them
- `public/wp-content`, `public/wp-includes`: the live site's assets, at the same paths (git-ignored: 357 MB; regenerate with the script below)
- `app/Http/Controllers/MirrorController.php` + `routes/web.php`: serve every URL from `resources/mirror`
- `scripts/source-import/mirror-live.mjs` + `urls.txt`: re-make the copy: `node scripts/source-import/mirror-live.mjs scripts/source-import/urls.txt`

Run locally: `php artisan serve --port=8010` then open http://127.0.0.1:8010/

Not copied: the live site's server-side features. Forms, search and reCAPTCHA still call the live site and Google; Google Tag Manager / analytics scripts are still in the pages.

After running the mirror script, also run `node scripts/source-import/fix-asset-urls.mjs` (points absolute live-site asset URLs inside CSS/JS at local paths).
Elementor loads some bundles only at runtime (public/wp-content/plugins/elementor/assets/js/chunks/*, elementor-pro/assets/js/*.bundle.min.js); these were fetched separately.
