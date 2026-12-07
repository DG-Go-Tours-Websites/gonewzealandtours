// Exact mirror of gonewzealandtours.com: every page's HTML (resources/mirror/<path>/index.html) and every same-site asset
// (CSS, JS, fonts, images; saved under public/ at the same path, e.g. public/wp-content/...). Page links are rewritten to /mirror/..., asset links to root paths.
// Usage: node scripts/source-import/mirror-live.mjs <urls.txt>
import { readFileSync, writeFileSync, mkdirSync } from 'node:fs';
import { dirname, join } from 'node:path';

const ORIGIN = 'https://gonewzealandtours.com';
const BS = String.fromCharCode(92); // backslash (kept out of regex literals on purpose)
const urls = readFileSync(process.argv[2], 'utf8').split('\n').map((s) => s.trim()).filter(Boolean);
const UA = { 'User-Agent': 'Mozilla/5.0 (Windows NT 10.0; Win64; x64) Chrome/131 Safari/537.36' };
const isAsset = (p) => /^[/](wp-content|wp-includes)[/]/.test(p) || /[.](css|js|png|jpe?g|webp|gif|svg|ico|woff2?|ttf|otf|eot|mp4|webm|json|map)$/i.test(p.split('?')[0]);
const assets = new Map(); const queue = []; const failed = [];
const add = (path) => { const clean = path.split('#')[0].split('?')[0]; if (!clean || assets.has(clean)) return; assets.set(clean, null); queue.push(clean); };

// origin, with plain or JSON-escaped slashes: https://host/x  or  https:\/\/host\/x
const SL = '(?:' + BS + BS + '?/)';
const ORIGIN_RE = new RegExp('https?:' + SL + SL + '(?:www[.])?gonewzealandtours[.]com((?:' + SL + '[^"\'\\s)<>' + BS + BS + ',;]*)?)', 'g');
const URL_FN_RE = /url[(]\s*['"]?(?!data:|https?:|[/][/]|#)([^'")\s]+)['"]?\s*[)]/g;

const find = (text, base = '') => {
  for (const m of text.matchAll(ORIGIN_RE)) { const p = (m[1] || '/').split(BS + '/').join('/'); if (isAsset(p)) add(p); }
  if (base) for (const m of text.matchAll(URL_FN_RE)) { try { const u = new URL(m[1], ORIGIN + base); if (u.origin === ORIGIN) add(u.pathname); } catch { /* ignore */ } }
};
async function get(url, bin = false) {
  for (let i = 0; i < 3; i++) { try { const r = await fetch(url, { headers: UA }); if (!r.ok) return null; return bin ? Buffer.from(await r.arrayBuffer()) : await r.text(); } catch { await new Promise((r) => setTimeout(r, 400)); } }
  return null;
}
const pool = async (items, n, fn) => { let i = 0; await Promise.all(Array.from({ length: n }, async () => { while (i < items.length) { const k = i++; await fn(items[k]); } })); };

const pages = new Map();
await pool(urls, 6, async (u) => { const html = await get(u); if (html) { pages.set(new URL(u).pathname, html); find(html); } else failed.push(u); });
console.log('pages', pages.size, 'first-level assets', queue.length);

while (queue.length) {
  const batch = queue.splice(0, 60);
  await pool(batch, 8, async (p) => {
    const body = await get(ORIGIN + p, true);
    if (!body) { failed.push(p); return; }
    const file = join('public', decodeURIComponent(p));
    mkdirSync(dirname(file), { recursive: true }); writeFileSync(file, body); assets.set(p, true);
    if (/[.](css|js)$/i.test(p)) find(body.toString('utf8'), p);
  });
}

const rewrite = (html) => html.replace(ORIGIN_RE, (m, rest, offset, str) => {
  if (str[offset - 1] === '@') return m; // e-mail-like text such as privacy@https://host/ (a typo on the live site) stays as written
  const escaped = m.includes(BS + '/');
  const p = (rest || '/').split(BS + '/').join('/');
  const bare = p.split('?')[0].split('#')[0];
  let out;
  if (isAsset(bare)) out = p;
  else if (/^[/](wp-json|wp-admin|xmlrpc|wp-login|feed)/.test(p)) return m;
  else out = '/mirror' + p;
  return escaped ? out.split('/').join(BS + '/') : out;
});
for (const [path, html] of pages) {
  const out = join('resources/mirror', path === '/' ? 'index' : path.replace(/^[/]|[/]$/g, ''), 'index.html');
  mkdirSync(dirname(out), { recursive: true }); writeFileSync(out, rewrite(html));
}
console.log('assets saved', [...assets.values()].filter(Boolean).length, 'failed', failed.length);
writeFileSync('storage/app/mirror-failed.txt', failed.join('\n'));
