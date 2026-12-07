import fs from 'node:fs'; import path from 'node:path'; import crypto from 'node:crypto';
const pub = process.argv[2]; const files = [];
const walk = (d) => { for (const e of fs.readdirSync(d, { withFileTypes: true })) { const p = path.join(d, e.name); if (e.isDirectory()) walk(p); else files.push(p); } };
['wp-content', 'wp-includes'].forEach((d) => walk(path.join(pub, d)));
const res = { total: files.length, identical: 0, differ: [], missingOnLive: [] }; let i = 0;
const kind = (f) => (/\.(css|js)$/i.test(f) ? 'text' : 'binary');
async function one(f) {
  const rel = '/' + path.relative(pub, f).split(path.sep).join('/');
  try { const r = await fetch('https://gonewzealandtours.com' + rel.split('/').map((s, k) => (k ? encodeURIComponent(decodeURIComponent(s)) : s)).join('/'), { headers: { 'User-Agent': 'Mozilla/5.0' } });
    if (!r.ok) { res.missingOnLive.push(rel + ' ' + r.status); return; }
    const live = Buffer.from(await r.arrayBuffer()); const loc = fs.readFileSync(f);
    if (live.equals(loc)) res.identical++; else res.differ.push({ rel, kind: kind(f), live: live.length, local: loc.length });
  } catch (e) { res.missingOnLive.push(rel + ' ERR ' + e.message.slice(0, 30)); }
}
const q = [...files]; await Promise.all(Array.from({ length: 12 }, async () => { while (q.length) { await one(q.shift()); if (++i % 400 === 0) console.log('checked', i); } }));
const bin = res.differ.filter((d) => d.kind === 'binary'), txt = res.differ.filter((d) => d.kind === 'text');
console.log(JSON.stringify({ total: res.total, identical: res.identical, differBinary: bin.length, differTextCssJs: txt.length, notFoundOnLive: res.missingOnLive.length }));
console.log('binary files that differ:', JSON.stringify(bin.slice(0, 10))); console.log('not on live:', JSON.stringify(res.missingOnLive.slice(0, 10)));
fs.writeFileSync('verify-assets.json', JSON.stringify(res));
