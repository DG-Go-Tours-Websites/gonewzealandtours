// node analyze.mjs <outDir>  : compares the live/local results written by cmp-site.mjs
import fs from 'node:fs'; import path from 'node:path'; import { PNG } from 'pngjs'; import pixelmatch from 'pixelmatch';
const dir = process.argv[2]; const files = fs.readdirSync(dir).filter((f) => f.endsWith('.json')).sort();
const strip = (p) => p.split('?')[0];
const set = (a) => new Set(a);
const diff = (a, b) => [...a].filter((x) => !b.has(x));
// third-party noise that differs run to run (analytics, ads, widgets, recaptcha)
const NOISE = /clarity|google|gstatic|doubleclick|bing|facebook|leadconnector|powerstars|hotjar|analytics|recaptcha|gtag|tiktok|linkedin|cookie|ob\.|ping|collect|beacon|gtm|adsystem|trustpilot|msn/i;
const rows = []; const totals = { pages: 0, textDiff: 0, imgMissing: 0, imgBrokenExtra: 0, bgDiff: 0, fontDiff: 0, styleDiff: 0, netMissing: 0, statusDiff: 0, heightDiff: 0 };
const agg = { missingNet: {}, fontsOnlyLive: {}, fontsOnlyLocal: {} };
for (const f of files) {
  const r = JSON.parse(fs.readFileSync(path.join(dir, f), 'utf8')); if (r.error || !r.live || !r.local) { rows.push({ p: r.p || f, error: r.error || 'incomplete' }); continue; }
  const L = r.live, C = r.local; const row = { p: r.p }; totals.pages++;
  // text
  row.text = L.textHash === C.textHash ? 'same' : `DIFF (${L.textLen} vs ${C.textLen})`; if (L.textHash !== C.textHash) totals.textDiff++;
  // images (same-site only; compare by path without query)
  const li = set(L.imgs.map((i) => strip(i.src))), ci = set(C.imgs.map((i) => strip(i.src)));
  const imgOnlyLive = diff(li, ci).filter((x) => x.startsWith('/')), imgOnlyLocal = diff(ci, li).filter((x) => x.startsWith('/'));
  const brokenL = L.imgs.filter((i) => !i.ok).map((i) => strip(i.src)), brokenC = C.imgs.filter((i) => !i.ok).map((i) => strip(i.src));
  const brokenExtra = brokenC.filter((x) => !brokenL.includes(x));
  const dim = L.imgs.filter((i) => i.ok).map((i) => [strip(i.src), i.w, i.h]).filter(([s, w, h]) => { const c = C.imgs.find((x) => strip(x.src) === s); return c && c.ok && (c.w !== w || c.h !== h); });
  row.imgs = { live: li.size, local: ci.size, onlyLive: imgOnlyLive.length, onlyLocal: imgOnlyLocal.length, brokenExtra: brokenExtra.length, sizeDiff: dim.length };
  if (imgOnlyLive.length || brokenExtra.length || dim.length) totals.imgMissing++;
  row.imgDetail = { onlyLive: imgOnlyLive.slice(0, 5), onlyLocal: imgOnlyLocal.slice(0, 5), brokenExtra: brokenExtra.slice(0, 5), dim: dim.slice(0, 3) };
  // backgrounds
  const lb = set(L.bgs.map(strip)), cb = set(C.bgs.map(strip)); const bgOnlyLive = diff(lb, cb).filter((x) => x.startsWith('/')); row.bgOnlyLive = bgOnlyLive.slice(0, 5); if (bgOnlyLive.length) totals.bgDiff++;
  // fonts
  const lf = set(L.fonts), cf = set(C.fonts); const fOL = diff(lf, cf), fOC = diff(cf, lf); row.fonts = fOL.length || fOC.length ? { onlyLive: fOL, onlyLocal: fOC } : 'same';
  fOL.forEach((x) => (agg.fontsOnlyLive[x] = (agg.fontsOnlyLive[x] || 0) + 1)); fOC.forEach((x) => (agg.fontsOnlyLocal[x] = (agg.fontsOnlyLocal[x] || 0) + 1)); if (fOL.length || fOC.length) totals.fontDiff++;
  // computed styles of sample elements
  const sd = Object.keys(L.used).filter((k) => L.used[k] !== C.used[k]).map((k) => `${k}: ${L.used[k]} -> ${C.used[k]}`); row.styles = sd.length ? sd : 'same'; if (sd.length) totals.styleDiff++;
  // network: same-site files (css/js/font/image/doc) live loaded but local did not get, or status differs
  const key = (n) => strip(n.path);
  const ln = new Map(); L.net.filter((n) => n.same).forEach((n) => ln.set(key(n), n)); const cn = new Map(); C.net.filter((n) => n.same).forEach((n) => cn.set(key(n), n));
  const missing = [], statusDiff = [], sizeDiff = [];
  for (const [k, n] of ln) { if (/\/wp-json|admin-ajax|\/wp-admin|nz-mobile/.test(k)) continue; const c = cn.get(k); if (!c) { if (n.status && n.status < 400) missing.push(k); } else if ((n.status || 0) !== (c.status || 0)) statusDiff.push(`${k} ${n.status}->${c.status}`); else if (/Image|Font|Stylesheet|Script/.test(n.type || '') && n.size && c.size && Math.abs(n.size - c.size) > Math.max(300, n.size * 0.03)) sizeDiff.push(`${k} ${n.size}->${c.size}`); }
  row.net = { missing: missing.length, statusDiff: statusDiff.length, sizeDiff: sizeDiff.length }; row.netDetail = { missing: missing.slice(0, 5), statusDiff: statusDiff.slice(0, 5), sizeDiff: sizeDiff.slice(0, 5) };
  missing.forEach((m) => (agg.missingNet[m] = (agg.missingNet[m] || 0) + 1)); if (missing.length) totals.netMissing++; if (statusDiff.length) totals.statusDiff++;
  // height + pixels
  row.height = L.h === C.h ? 'same' : `${L.h} vs ${C.h}`; if (L.h !== C.h) totals.heightDiff++;
  const slug = f.replace(/\.json$/, ''); const a = path.join(dir, slug + '.live.png'), b = path.join(dir, slug + '.local.png');
  if (fs.existsSync(a) && fs.existsSync(b)) {
    try { const A = PNG.sync.read(fs.readFileSync(a)), B = PNG.sync.read(fs.readFileSync(b)); const w = Math.min(A.width, B.width), h = Math.min(A.height, B.height);
      const crop = (P) => { const o = new PNG({ width: w, height: h }); PNG.bitblt(P, o, 0, 0, w, h, 0, 0); return o; }; const A2 = crop(A), B2 = crop(B);
      const d = new PNG({ width: w, height: h }); const n = pixelmatch(A2.data, B2.data, d.data, w, h, { threshold: 0.12 }); row.pixelDiffPct = +(n / (w * h) * 100).toFixed(2); row.dims = A.width === B.width && A.height === B.height ? 'same' : `${A.width}x${A.height} vs ${B.width}x${B.height}`;
      if (row.pixelDiffPct > 0.5) fs.writeFileSync(path.join(dir, slug + '.diff.png'), PNG.sync.write(d)); } catch (e) { row.pixelErr = String(e).slice(0, 60); }
  }
  rows.push(row);
}
fs.writeFileSync(path.join(dir, 'report.json'), JSON.stringify({ totals, rows, agg }, null, 1));
console.log(JSON.stringify(totals));
const bad = rows.filter((r) => !r.error && (r.pixelDiffPct > 0.5 || r.text !== 'same' || r.imgs.onlyLive || r.imgs.brokenExtra || r.imgs.sizeDiff || r.net.missing || r.net.statusDiff || r.fonts !== 'same' || r.styles !== 'same'));
console.log('pages with any difference:', bad.length, 'of', rows.length, '| errors:', rows.filter((r) => r.error).length);
console.log('pixel diff > 0.5%:', rows.filter((r) => r.pixelDiffPct > 0.5).sort((a, b) => b.pixelDiffPct - a.pixelDiffPct).slice(0, 15).map((r) => `${r.p} ${r.pixelDiffPct}%${r.dims !== 'same' ? ' dims ' + r.dims : ''}`).join('\n  '));
console.log('missing net files (count of pages):', JSON.stringify(Object.entries(agg.missingNet).sort((a, b) => b[1] - a[1]).slice(0, 12)));
console.log('fonts only live:', JSON.stringify(agg.fontsOnlyLive), ' only local:', JSON.stringify(agg.fontsOnlyLocal));
