import fs from 'node:fs'; import path from 'node:path';
const BS = String.fromCharCode(92);
const re = new RegExp('https?:(?:' + BS + BS + '?/){2}(?:www[.])?gonewzealandtours[.]com((?:' + BS + BS + '?/)(?:wp-content|wp-includes))', 'g');
let files = 0, hits = 0;
const walk = (d) => { for (const e of fs.readdirSync(d, { withFileTypes: true })) { const p = path.join(d, e.name); if (e.isDirectory()) walk(p); else if (/[.](css|js)$/i.test(e.name)) { const s = fs.readFileSync(p, 'utf8'); const n = s.replace(re, (m, rest) => { hits++; return rest; }); if (n !== s) { fs.writeFileSync(p, n); files++; } } } };
walk('public/wp-content'); walk('public/wp-includes');
console.log('files changed', files, 'replacements', hits);
