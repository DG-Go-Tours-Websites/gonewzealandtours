# Compare the local copy with the live site

Needs `npm i pngjs pixelmatch` next to the scripts, Chrome, and the site running on http://127.0.0.1:8010.

- `node cmp-site.mjs ../source-import/urls.txt out desktop 3` loads every page on live and local (animations and carousel autoplay frozen), records images, fonts, CSS/JS requests, text and a full-page screenshot.
- `node analyze.mjs out` summarises differences (text, images, fonts, files, height, pixel diff) in `out/report.json`.
- `node verify-assets.mjs <path to public>` downloads every file under `public/wp-content` and `public/wp-includes` from live and compares the bytes.
- Add `?nz=live` to a local URL to get the page without the phone package carousels.
