// Merge listing-card data (was-price, "From" price, review count, "N Day / M Night") from the live pages into packages.json.
// Usage: node scripts/source-import/extract-package-cards-nz.mjs <source dir> <packages.json>
// Reads each page through html-to-text.mjs; a card is "## (N Day / M Night Tour)", "## Title", reviews, was price, From price, % off.
import { readFileSync, writeFileSync, readdirSync } from 'node:fs';
import { execFileSync } from 'node:child_process';
import { fileURLToPath } from 'node:url';
const [dir, file] = process.argv.slice(2);
const norm = (s) => s.toLowerCase().replace(/&amp;|&#038;|&/g, 'and').replace(/[^a-z0-9]+/g, ' ').trim();
const num = (s) => +s.replace(/[^\d]/g, '');
const pk = JSON.parse(readFileSync(file, 'utf8'));
const byTitle = new Map(pk.map((p) => [norm(p.title), p]));
let hits = 0;
for (const f of readdirSync(dir + '/html').filter((n) => !n.startsWith('package__'))) {
  const L = execFileSync('node', [fileURLToPath(new URL('./html-to-text.mjs', import.meta.url)), dir + '/html/' + f], { maxBuffer: 1 << 28 }).toString().split('\n').map((l) => l.trim());
  for (let i = 0; i < L.length - 3; i++) {
    const m = L[i].match(/^##\s*\((\d+)\s*Day\s*\/\s*(\d+)\s*Night/i);
    if (!m) continue;
    const p = byTitle.get(norm(L[i + 1].replace(/^##\s*/, '')));
    if (!p) continue;
    const win = L.slice(i + 2, i + 12).join(' | ');
    const from = win.match(/From\s*\$\s?(?:NZ)?\s?([\d,]+)/i), was = win.match(/##\s*\$\s?([\d,]+)\s*\/\s*pp/i), rev = win.match(/(\d+)\s*reviews/i), off = win.match(/(\d+)%\s*off/i);
    if (!from) continue;
    p.card = { price_from: num(from[1]), price_was: was ? num(was[1]) : null, reviews: rev ? +rev[1] : null, days: +m[1], nights: +m[2], off: off ? +off[1] : null };
    hits++;
  }
}
writeFileSync(file, JSON.stringify(pk, null, 1));
const missing = pk.filter((p) => !p.card);
console.log('card matches', hits, '; with a card:', pk.length - missing.length, '; without:', missing.map((p) => p.slug).join(', '));
