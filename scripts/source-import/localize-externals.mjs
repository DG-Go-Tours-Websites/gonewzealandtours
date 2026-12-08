// The live pages load some images from dreamtripsireland.com (quiz icons, a few landing-page photos), over plain http.
// This saves them under public/nz-assets/dti/<path after /uploads/>; MirrorOptimizer points the pages at the local copies.
// Also strips the dead @font-face rules (they point at staging.gonewzealandtours.com, which no longer exists; on the live site those fonts never load either).
import fs from 'node:fs'; import path from 'node:path';
const BS = String.fromCharCode(92);
const urls = new Set();
const walk = (d) => { for (const e of fs.readdirSync(d, { withFileTypes: true })) { const p = path.join(d, e.name); if (e.isDirectory()) walk(p); else if (e.name === 'index.html') { const t = fs.readFileSync(p, 'utf8').split(BS + '/').join('/'); for (const m of t.matchAll(/https?:[/][/](?:www[.])?dreamtripsireland[.]com[/]wp-content[/]uploads[/]([^"'\s)<>]+)/g)) { let u = m[1].split('?')[0]; while (u.endsWith(BS)) u = u.slice(0, -1); urls.add(u); } } } };
walk('resources/mirror');
let ok = 0; const bad = [];
for (const u of urls) { const out = path.join('public/nz-assets/dti', u); if (fs.existsSync(out)) { ok++; continue; } const r = await fetch('https://dreamtripsireland.com/wp-content/uploads/' + u, { headers: { 'User-Agent': 'Mozilla/5.0' } }); if (!r.ok) { bad.push(u + ' ' + r.status); continue; } fs.mkdirSync(path.dirname(out), { recursive: true }); fs.writeFileSync(out, Buffer.from(await r.arrayBuffer())); ok++; }
console.log('external images saved:', ok, 'of', urls.size, bad.length ? 'failed: ' + bad.join(', ') : '');
let removed = 0;
for (const f of fs.readdirSync('public/wp-content/uploads/elementor/google-fonts/css')) { const p = 'public/wp-content/uploads/elementor/google-fonts/css/' + f; if (!f.endsWith('.css')) continue; const s = fs.readFileSync(p, 'utf8'); const n = s.replace(/(?:\/\*[^*]*\*\/\s*)?@font-face\s*{[^}]*staging[.]gonewzealandtours[.]com[^}]*}\s*/g, () => { removed++; return ''; }); if (n !== s) fs.writeFileSync(p, n); }
console.log('dead @font-face rules removed:', removed);
