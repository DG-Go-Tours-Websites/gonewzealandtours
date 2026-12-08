// The ElementsKit icon font (public/wp-content/plugins/elementskit-lite/.../fonts/elementskit.woff, 454 KB, hundreds of icons) is
// loaded on every page although the site uses a few dozen icons. This writes a copy that holds only the icons the 106 saved pages use
// (identical glyphs), keeping the full original next to it as elementskit.full.woff.
// Usage: node scripts/source-import/subset-icon-font.mjs        (needs `npm i subset-font` outside the repo, path in SUBSET_FONT)
import fs from 'node:fs'; import path from 'node:path'; import { createRequire } from 'node:module';
const BS = String.fromCharCode(92);
const dir = 'public/wp-content/plugins/elementskit-lite/modules/elementskit-icon-pack/assets';
const css = fs.readFileSync(path.join(dir, 'css/ekiticons.css'), 'utf8');
const map = new Map();
// rules look like  .ekit-wid-con .icon.icon-home::before,.icon.icon-home::before{content:"\e800"}
for (const m of css.matchAll(new RegExp('[.](icon-[a-z0-9_-]+)::?before[^{]*[{]\\s*content:\\s*"' + '[' + BS + BS + ']' + '([0-9a-fA-F]+)"', 'g'))) map.set(m[1], parseInt(m[2], 16));
console.log('icons in the css:', map.size);
if (map.size < 100) throw new Error('icon rules not found: refusing to touch the font');
const used = new Set();
const walk = (d) => { for (const e of fs.readdirSync(d, { withFileTypes: true })) { const p = path.join(d, e.name); if (e.isDirectory()) walk(p); else if (e.name === 'index.html') { const t = fs.readFileSync(p, 'utf8'); for (const m of t.matchAll(/class=["']([^"']*)["']/g)) for (const c of m[1].split(/\s+/)) if (map.has(c)) used.add(map.get(c)); } } };
walk('resources/mirror');
// icons that other stylesheets draw with this font (content: "\eXXX" in a rule that sets font-family: elementskit)
const cssFiles = []; const walkc = (d) => { for (const e of fs.readdirSync(d, { withFileTypes: true })) { const p = path.join(d, e.name); if (e.isDirectory()) walkc(p); else if (e.name.endsWith('.css') && !p.includes('nz-bundles') && !p.endsWith('ekiticons.css')) cssFiles.push(p); } };
walkc('public/wp-content');
const reRule = new RegExp('font-family:\\s*["\']?elementskit["\']?[^}]{0,300}content:\\s*"' + '[' + BS + BS + ']' + '([0-9a-fA-F]+)"', 'g');
const reRule2 = new RegExp('content:\\s*"' + '[' + BS + BS + ']' + '([0-9a-fA-F]+)"[^}]{0,300}font-family:\\s*["\']?elementskit', 'g');
let other = 0; for (const f of cssFiles) { const t = fs.readFileSync(f, 'utf8'); for (const re of [reRule, reRule2]) for (const m of t.matchAll(re)) { used.add(parseInt(m[1], 16)); other++; } }
console.log('icons used by the pages:', used.size, '(+', other, 'rules in other stylesheets)');
const full = path.join(dir, 'fonts/elementskit.full.woff'); const woff = path.join(dir, 'fonts/elementskit.woff');
if (!fs.existsSync(full)) fs.copyFileSync(woff, full);
const subset = createRequire(process.env.SUBSET_FONT || 'package.json')('subset-font');
const text = [...used].map((c) => String.fromCodePoint(c)).join('');
const out = await subset(fs.readFileSync(full), text, { targetFormat: 'woff' });
fs.writeFileSync(woff, out);
console.log('elementskit.woff:', fs.statSync(full).size, 'bytes ->', out.length, 'bytes');
