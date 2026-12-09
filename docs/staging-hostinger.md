# Staging on Hostinger

The code and the 106 saved pages come from Git. Three things are NOT in Git and are uploaded once: `vendor/` (Composer packages),
`public/wp-content`, `public/wp-includes`, `public/nz-bundles` (the site's images, styles and scripts, ~350 MB) and the database.
The upload folder `gonewzealandtours-staging-upload/` has them: `vendor.zip`, `assets.zip`, `database.sql`, `env-for-staging.txt`.

## 1. Hostinger (hPanel)
1. Websites → add the staging site or subdomain. Advanced → PHP Configuration: PHP **8.2 or newer** (8.3 recommended).
2. Databases → Management: create a MySQL database and user. Note the names (Hostinger prefixes them, e.g. `u123456789_nz`).
3. Databases → phpMyAdmin → open that database → Import → `database.sql`.

## 2. Code from Git
1. Locally, once: `git push -u origin master` (GitHub asks you to sign in).
2. hPanel → Advanced → **Git**: repository `https://github.com/Profitable-Tradesmen/gonewzealandtours.git`, branch `master`,
   install path: leave empty to use `public_html` (empty folder needed; delete Hostinger's default `index.php`/`default.php` first).
   A private repo needs the deploy key hPanel shows added in GitHub: repo → Settings → Deploy keys.
3. Turn on **Auto deployment** (webhook): hPanel shows a URL; add it in GitHub: repo → Settings → Webhooks (content type JSON, "push" events).
   From then on every `git push` updates staging.

## 3. The files that are not in Git
In File Manager, inside the folder that holds the project (`public_html`):
1. Upload `vendor.zip` there → Extract (gives `vendor/`).
2. Upload `assets.zip` into `public_html/public/` → Extract (gives `public/wp-content`, `public/wp-includes`, `public/nz-bundles`).
   If a 350 MB upload fails in the browser, use SFTP/FTP (hPanel → Files → FTP Accounts) or SSH.
3. Upload `env-for-staging.txt` into `public_html`, rename it to `.env`, and edit: `APP_URL` (the staging address, with https),
   `DB_DATABASE`, `DB_USERNAME`, `DB_PASSWORD`.
4. Folders `storage/` and `bootstrap/cache/` must be writable (File Manager → permissions 755, or 775). Create them if missing:
   `storage/framework/{cache/data,sessions,views}`, `storage/logs`, `bootstrap/cache`.
5. The root `.htaccess` (in the repo) sends every request to `public/`, so the project can sit in `public_html` safely.

## 4. With SSH (Premium/Business plans; hPanel → Advanced → SSH Access) — optional but easier
```
cd ~/domains/<your-domain>/public_html        # or wherever the project is
php artisan package:discover
php artisan migrate --force                   # no-op after the import; safe to run
php artisan optimize                          # caches config, routes and views
```
Without SSH: the site works without these commands (admin → Settings → "Speed up the site" runs `optimize` for you).

## 5. Check
- `https://<staging>/` looks like the local site; `https://<staging>/admin` logs in with the admin email in `.env` (`ADMIN_SEED_EMAIL`)
  and the password you use locally.
- The staging `.env` has `SITE_NOINDEX=true`, which tells search engines not to index it. Remove that line when going live.
- Test the contact form once: the enquiry should appear in admin → Enquiries. Mail is set to `log` (nothing is emailed) until real SMTP is set.

## Updating later
Code, text or admin-code changes: `git push`. New images/assets: upload them to `public/wp-content/...`.
Admin edits (titles, FAQs, packages…) live in the staging database, not in Git.

## After updating to the content editor (admin → Edit content)
Once, on the server (with the PHP 8.4 path): `php artisan migrate --force` (adds the tables for edited content) and `php artisan storage:link`
(lets uploaded images be served from `public/storage`). Uploaded images live in `storage/app/public` and are not in Git.

## Lighter images

After the assets are uploaded (and after any new big PNG is added), run `/opt/alt/php84/usr/bin/php artisan nz:images`. It makes WebP copies of large PNGs and phone-sized copies of hero pictures; the pages use them automatically and fall back to the original if a copy is missing.
