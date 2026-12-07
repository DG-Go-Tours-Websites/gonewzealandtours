// Convert the rendered gonewzealandtours.com pages into typed landing sections.
// Usage: node scripts/source-import/extract-landings-nz.mjs <source dir> <packages.json> <out dir>   (SLUGS=a,b to limit)
// Per page: hero {lines, text, image}, then in source order: nztext (heading, paragraphs, bullets, image, button), nzpackages (slug lists),
// and the shared blocks (nzvalues, nzoffer, nzembark, nzreviews, nzpayments, nzpartners, nznewsletter, nzarticles).
// Text is copied as written (entities normalised).
import { readFileSync, writeFileSync, mkdirSync } from 'node:fs';
import { execFileSync } from 'node:child_process';
import { fileURLToPath } from 'node:url';
import { createRequire } from 'node:module';
import { resolve } from 'node:path';
const [dir, pkFile, outDir] = process.argv.slice(2);
const cheerio = createRequire(resolve(dir, 'package.json'))('cheerio');
mkdirSync(outDir, { recursive: true });
const norm = (s) => s.toLowerCase().replace(/&#8217;|’|'/g, '').replace(/&amp;|&#038;|&/g, 'and').replace(/[^a-z0-9]+/g, ' ').trim();
const pk = JSON.parse(readFileSync(pkFile, 'utf8'));
const bySlug = new Map(pk.map((p) => [norm(p.title), p.slug]));
const ent = (s) => s.replace(/&#8217;|&#039;/g, '’').replace(/&#8211;/g, '–').replace(/&#8230;/g, '…').replace(/&#038;|&amp;/g, '&').replace(/&nbsp;/g, ' ').replace(/&#8220;|&#8221;/g, '"').replace(/&#8216;/g, '‘');
const ref = (u) => (u && /wp-content\/uploads\//.test(u) ? 'src:' + decodeURIComponent(u.split('wp-content/uploads/')[1]).replace(/-\d+x\d+(\.(jpe?g|png|webp))$/i, '$1') : null);
const toText = fileURLToPath(new URL('./html-to-text.mjs', import.meta.url));
const H = (l) => (l.startsWith('## ') ? l.slice(3).trim() : null);
const CARD = /^## (\(\d+ Day|\$|From \$|\d+% off|Package Inclusions|More Info)|^(\d+ reviews|Get a Quote|Get A Quote|Ask Us A Question|More Info)$|^- |^\[img/i;

export function parse(slug) {
  const file = `${dir}/html/${slug}.html`;
  const raw = readFileSync(file, 'utf8');
  let L = execFileSync('node', [toText, file], { maxBuffer: 1 << 28 }).toString().split('\n').map((l) => ent(l.trim())).filter((l) => l !== '' && !/^\[img .*star-icon/.test(l));
  // "-" + text => "- text"; "## " + text => "## text"
  L = L.reduce((a, l) => { const p = a.at(-1); if (p === '-' || p === '##') a[a.length - 1] = p + ' ' + l; else a.push(l); return a; }, []);
  const s0 = L.findIndex((l) => l === '- Contact Us');
  let i = s0 < 0 || s0 > 150 ? 0 : s0 + 1; if (L[i] === 'X') i++;
  const end = L.findIndex((l, k) => k > i && /^## Request your custom quote/.test(l));
  const body = L.slice(i, end < 0 ? L.length : end);

  const sections = []; const hero = { lines: [], text: [] }; let heroDone = false; let cur = null; let lastImg = null;
  const flush = () => { if (cur && (cur.title || cur.paras.length || cur.bullets.length)) sections.push({ type: 'nztext', ...cur }); cur = null; };
  let run = null; const flushRun = () => { if (run?.length) sections.push({ type: 'nzpackages', packages: [...new Set(run)] }); run = null; };
  const skipTo = (k, re) => { while (k + 1 < body.length && !re.test(body[k + 1])) k++; return k; };

  for (let k = 0; k < body.length; k++) {
    const l = body[k]; const h = H(l);
    if (/^\[img /.test(l)) { lastImg = ref(l.slice(5, -1)) || lastImg; continue; }
    if (run) { const sl = h && bySlug.get(norm(h)); if (sl) { run.push(sl); continue; } if (CARD.test(l) || (h && /^\$?\d/.test(h)) || /^★|^\d/.test(l)) continue; flushRun(); }
    if (!heroDone) {
      if (h && /^complete the survey/i.test(h)) { heroDone = true; continue; }
      if (h && !/^Excellent|^Get \$/i.test(h)) { if (hero.lines.length < 2 && !hero.text.length) { hero.lines.push(h); continue; } heroDone = true; }
      else if (!h && hero.lines.length && !l.startsWith('- ')) { hero.text.push(l); continue; }
      else if (!h) continue; // stats and badges above the headline
      else continue;
    }
    if (h) {
      const sl = bySlug.get(norm(h));
      if (sl) { flush(); run = [sl]; continue; }
      if (/^Best Value$/i.test(h)) { flush(); sections.push({ type: 'nzvalues' }); k = skipTo(k, /^## 24\/7 Support/); k += 2; continue; }
      if (/^Special Offers for All Travelers/i.test(h)) { flush(); sections.push({ type: 'nzoffer' }); k = skipTo(k, /^## /); continue; }
      if (/^Embark on Your Next Adventure/i.test(h)) { flush(); sections.push({ type: 'nzembark' }); k = skipTo(k, /^Get Quote Now/i); k++; continue; }
      if (/^(What Travelers Are Saying|What Our Travelers Say|What Travellers)/i.test(h)) {
        flush(); const items = []; const seen = new Set(); let photo = null; k++;
        for (; k < body.length; k++) { const t = body[k];
          if (/^## (Stress-Free|Our Partners|Stay Connected|Our Articles|What Makes)/.test(t)) { k--; break; }
          if (/^\[img /.test(t) && !/quotes-right|Google__G/.test(t)) photo = ref(t.slice(5, -1));
          const nm = H(t), nx = H(body[k + 1] || '');
          if (nm && nx && / ago$/.test(nx) && !/ ago$/.test(nm)) { let text = ''; let j = k + 2; while (j < body.length && !H(body[j]) && !/^See it on Google/.test(body[j]) && !/^\[img/.test(body[j])) { text += (text ? ' ' : '') + body[j]; j++; } const key = nm + text; if (text && !seen.has(key)) { seen.add(key); items.push([nm, nx, text, photo]); photo = null; } k = j - 1; } }
        sections.push({ type: 'nzreviews', title: h, items }); continue; }
      if (/^Stress-Free Payments/i.test(h)) { flush(); sections.push({ type: 'nzpayments' }); k = skipTo(k, /^## (Our Partners|Stay Connected|Our Articles)/); continue; }
      if (/^Our Partners/i.test(h)) { flush(); sections.push({ type: 'nzpartners' }); k = skipTo(k, /^## (Stay Connected|Our Articles)/); continue; }
      if (/^Stay Connected/i.test(h)) { flush(); sections.push({ type: 'nznewsletter' }); k = skipTo(k, /^## Our Articles/); continue; }
      if (/^Our Articles/i.test(h)) { flush(); sections.push({ type: 'nzarticles' }); break; }
      flush(); cur = { title: h, image: lastImg, paras: [], bullets: [] }; lastImg = null; continue;
    }
    cur ||= { title: null, image: lastImg, paras: [], bullets: [] };
    if (l.startsWith('- ')) cur.bullets.push(l.slice(2).trim());
    else if (/^(Get Quote Now!|Get Offer Now!|Request A Quote|Read More|Get Instant Quote|Get Your Custom Quote|Start Planning My Tour)$/i.test(l)) cur.button = l;
    else cur.paras.push(l);
  }
  flush(); flushRun();
  const $ = cheerio.load(raw);
  const title = ent($('title').first().text().replace(/\s*[–-]\s*GoNewZealandTours\s*$/i, '').trim());
  let heroImg = null; const re = /elementor-element-([0-9a-f]{7,8})[^{]*[{][^}]*?background-image:url[(]["']?([^)"']+)/g; let m;
  while ((m = re.exec(raw))) { const el = $('[data-id="' + m[1] + '"]').first(); if (el.closest('.elementskit-megamenu-panel').length === 0 && hero.lines[0] && el.text().includes(hero.lines[0].slice(0, 20))) { heroImg = ref(m[2]); break; } }
  return { slug, title, hero, heroImg, sections };
}
if (process.argv[1] && process.argv[1].endsWith('extract-landings-nz.mjs')) {
  const slugs = (process.env.SLUGS || 'home,self-drive,chauffeur-driven,coach-tours,small-group-tours,private-tours,escorted-tours,group-tours,honeymoon,luxury-tours,discover-new-zealand,self-drive-nz,explore-ireland,why-us,about-us,contact-us,thank-you,testimonials,meet-our-team,frequently-asked-questions,blog,terms-and-conditions,privacy-policy,privacy-policies,faq').split(',');
  for (const s of slugs) { try { const r = parse(s); writeFileSync(`${outDir}/${s}.json`, JSON.stringify(r, null, 1)); console.log(s.padEnd(28), r.hero.lines.join(' | ').slice(0, 55).padEnd(56), r.heroImg ? 'img ' : 'NOIMG', r.sections.map((x) => x.type.replace('nz', '') + (x.packages ? x.packages.length : '')).join(',').slice(0, 140)); } catch (e) { console.log(s, 'ERR', e.message.slice(0, 100)); } }
}

// ---- cleanup + PHP landing files ----
export function cleanup(sections) {
  const seen = new Set(); const out = [];
  for (const s of sections) { const k = JSON.stringify(s); if (['nztext', 'nzreviews'].includes(s.type) && seen.has(k)) continue; seen.add(k); out.push(s); }
  const drop = (s) => s.type === 'nztext' && (/^Excellent • |^Explore 100s of Deals|^No credit card|^Pages$|^travel butler$|^Quick Links$|^Consult with|^Fill out this Form|^Get Instant Quote$|^Save Up to/i.test(s.title || '') || /^Facebook|^Instagram|^Twitter|^Youtube$/i.test(s.title || ''));
  const stat = (s) => s.type === 'nztext' && /^[\d.,+%\/ ]+[A-Za-z+%]{0,3}$/.test((s.title || '').trim()) && s.paras.length <= 1 && !s.bullets.length;
  const small = (s) => s.type === 'nztext' && s.title && !s.image && !s.button && s.bullets.length === 0 && s.paras.length === 1 && s.paras[0].length < 320;
  const res = []; let i = 0; const f = out.filter((s) => !drop(s));
  while (i < f.length) {
    const s = f[i];
    if (stat(s)) { const items = []; while (i < f.length && stat(f[i])) { items.push([f[i].title.trim(), f[i].paras[0] || '']); i++; } res.push({ type: 'nzstats', items }); continue; }
    if (small(s)) { const items = []; while (i < f.length && small(f[i]) && !stat(f[i])) { items.push([f[i].title, f[i].paras[0]]); i++; } if (items.length >= 2) res.push({ type: 'nzcards', items }); else res.push(s); continue; }
    res.push(s); i++;
  }
  // a stats row repeated (responsive copies): keep the first of identical neighbours
  return res.filter((s, n, a) => !(n && JSON.stringify(s) === JSON.stringify(a[n - 1])));
}
if (process.argv[1] && process.argv[1].endsWith('extract-landings-nz.mjs') && process.env.WRITE_PHP) {
  const phpStr = (v) => JSON.stringify(v).replace(/\u([0-9a-f]{4})/gi, (m, h) => String.fromCodePoint(parseInt(h, 16))).replace(/\\//g, '/');
  const slugs = process.env.WRITE_PHP.split(',');
  for (const s of slugs) {
    const r = parse(s); const secs = [{ type: 'nzhero', lines: r.hero.lines, text: r.hero.text, image: r.heroImg }, ...cleanup(r.sections)];
    const php = `<?php\n\n// Landing page copied from gonewzealandtours.com/${s}/ (${new Date().toISOString().slice(0, 10)}); generated by scripts/source-import/extract-landings-nz.mjs, then edit freely.\nreturn json_decode(<<<'JSON'\n${JSON.stringify({ title: r.title, seo_title: r.title + ' | Go New Zealand Tours', meta_description: (r.hero.text[0] || r.title).slice(0, 155), sections: secs }, null, 1)}\nJSON, true);\n`;
    writeFileSync(`${outDir}/../landings-out/${s}.php`, php); console.log('wrote', s, secs.map((x) => x.type.replace('nz', '')).join(','));
  }
}
