# Build: Go New Zealand Tours

Build a new website that duplicates the content and look of **https://gonewzealandtours.com/**, on the Standard platform (the Go New Zealand Tours codebase: https://github.com/xfranzce/Go-Scottish-Tours.git) so it has the same admin, dashboards and features.

## Setup steps
1. Clone the platform into this folder, delete `.git`, run `git init`.
2. Create a new empty MySQL database, run `composer setup`, set `APP_NAME`, `APP_URL`, DB name in `.env`, then `npm install && npm run build`.
3. Read `CLAUDE.md` and `docs/reference/CLONE_PROMPT.md` first. Keep `CLAUDE.md` updated.
4. Run `php artisan test` after each stage; keep it green.

## Must stay working
- Admin (`/admin`): Administrator and Editor roles; dashboard (7/30/90 days, attention list, KPIs, charts, site health); enquiries inbox/detail/CSV; content (packages, tour types, destinations, travel styles, hero quiz, pages, guides, testimonials, FAQs, team, media); settings and tools (site settings, code snippets, maintenance, GoHighLevel, Google Sheets, reCAPTCHA, admin users, History).
- Enquiry system: single `POST /enquiry` via `<x-enquiry-form>`; consent evidence; reCAPTCHA v2 fail-closed; honeypot; rate limits; E.164 phones; UTM/gclid first/last touch; GTM events; GHL and Sheets optional and non-blocking.
- Public structure: mega-menu header, home, tour types, packages, destinations, travel styles, guides, About, Team, Testimonials, FAQs, Contact, thank-you, Terms, Privacy, Photo credits, 404, maintenance, sitemap.xml, robots.txt. SEO via `Seo::make()`, `<x-picture>`, one `<h1>`, Lighthouse 90+.

## Map source onto platform
- Use `scripts/source-import/*`, landings in `database/seeders/data/source/landings/{slug}.php`, then `php artisan source:import`. List every source URL in `docs/reference/CONTENT_SOURCES.md`; add 301 redirects.
- Tours -> Packages; categories -> Tour types; places -> Destinations. Every source page gets a matching platform page.
- If source is not a tour business, ask before remapping.
- Placeholders: `[CONFIRM: ...]`, `SAMPLE`, `PLACEHOLDER`, listed in `docs/reference/CONTENT_TO_CONFIRM.md`.

## Re-brand checklist
- Rename `config/gonewzealand.php` and all `gonewzealand.` refs, cookie names, brand name; new logo, favicon, colours, fonts (`resources/css/app.css` `@theme`, `Seo::fontPreloads()`).
- Replace Scotland map component, seeders, seed images, `credits.json`; then `grep -ri "scotland\|scottish\|skye\|edinburgh\|highland\|whisky\|gst"` in `app/ resources/ database/ tests/` until clean.
- Own GHL location, Google Sheet + Apps Script token, reCAPTCHA keys, GTM container, Ads conversion, notification email. Keys go in admin screens, never code.
- Terms/Privacy/consent need legal review; bump terms version.
- Hosting details in git-ignored `.deploy.env`; deploy with `scripts/deploy.sh`. Never commit passwords.

## What to copy
Design and layout, page structure and navigation, text (faithfully; never invent facts; mark unknowns `[CONFIRM: ...]`), images and logos, features (forms, sliders, search, filters, pop-ups). Owner confirms rights to source content. Do not copy tracking codes, analytics IDs, API keys or third-party account details.

## Rules
Responsive, WCAG AA, fast; one `<h1>`, title and meta description per page.

## How to work
1. Set up platform copy; run tests before changing anything.
2. Visit source site; list its pages and mapping to platform pages/packages/tour types/destinations. **Wait for owner's OK before importing.**
3. Re-brand, import content and images, fix copy until nothing of Go New Zealand Tours is left.
4. Keep admin, dashboards, enquiry rules working; tests green.
5. Acceptance: submit one enquiry from each form (hero quiz, modal, package sidebar, contact); confirm in dashboard and Enquiries with consent evidence and tracking.
6. Finish with `docs/reference/CONTENT_TO_CONFIRM.md` (placeholders, keys, domain, photos, legal review).
