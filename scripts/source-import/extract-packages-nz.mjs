// Extract the gonewzealandtours.com packages (rendered Elementor HTML + WP REST dump) into packages.json for SourceImport.
// Usage: node scripts/source-import/extract-packages-nz.mjs <dir with html/ and rest/> <out.json>   (needs `npm i cheerio` outside the repo)
// Text is copied as written (entities and whitespace normalised). Nothing is invented.
import { readFileSync, writeFileSync } from 'node:fs';
import { createRequire } from 'node:module';
import { resolve } from 'node:path';
const dir = process.argv[2], out = process.argv[3];
const cheerio = createRequire(resolve(dir, 'package.json'))('cheerio');
const pkgs = JSON.parse(readFileSync(dir + '/rest/package-1.json', 'utf8'));
const types = Object.fromEntries(JSON.parse(readFileSync(dir + '/rest/tour_type-1.json', 'utf8')).map((t) => [t.id, t.slug]));
const locs = Object.fromEntries(JSON.parse(readFileSync(dir + '/rest/location-1.json', 'utf8')).map((t) => [t.id, t.slug]));
const media = JSON.parse(readFileSync(dir + '/rest/media.json', 'utf8'));
const ref = (u) => (u && /wp-content\/uploads\//.test(u) ? 'src:' + decodeURIComponent(u.split('wp-content/uploads/')[1]).replace(/-\d+x\d+(\.(jpe?g|png|webp))$/i, '$1') : null);
const clean = (s) => s.replace(/\s+/g, ' ').trim();
const lines = ($, el) => { const c = $(el).clone(); c.find('style,script,svg').remove(); c.find('br').replaceWith('\n'); c.find('li,p,h1,h2,h3,h4,h5,h6,div,span.accordion-title').each((i, e) => { $(e).append('\n'); $(e).prepend('\n'); }); return c.text().split('\n').map(clean).filter(Boolean); };

const result = [];
for (const [i, p] of pkgs.entries()) {
  const file = dir + '/html/package__' + p.slug + '.html';
  const $ = cheerio.load(readFileSync(file, 'utf8'));
  const title = clean($('<d>' + p.title.rendered + '</d>').text());
  const tabs = $('.e-n-tabs-content > div').toArray();
  const panel = (name) => tabs.find((t) => lines($, t)[0]?.toLowerCase().startsWith(name));
  // intro under the page title h2 (first paragraph-like text after the banner h2 with the package title)
  const h2 = $('h2').toArray().find((h) => clean($(h).text()).replace(/&#8217;/g, "'") === title) || $('h2').toArray().find((h) => clean($(h).text()) && clean($(h).text()).toLowerCase().includes(title.toLowerCase().slice(0, 15)));
  let description = '';
  if (h2) { const n = $(h2).parent().find('p, .elementor-widget-text-editor').first(); description = clean(n.text()); }
  if (!description && h2) description = clean($(h2).closest('.e-con').find('.elementor-widget-text-editor').first().text());
  const text = $('body').text();
  const dur = ($('h2,h3,h4').toArray().map((h) => $(h)).find((h) => /^duration/i.test(clean(h.text()))) || null);
  const durText = dur ? clean(dur.text().replace(/duration/i, '') || dur.next().text() || dur.parent().text().replace(/duration/i, '')) : '';
  const priceM = text.match(/Price\s*\n?\s*\$\s?(?:NZ)?\s?([\d,]+)/i) || text.match(/\$\s?(?:NZ)?\s?([\d,]{3,})/);
  const booked = (text.match(/(\d+\+?)\s*Booked/i) || [])[1] || null;

  // itinerary (accordion repeater): "Day N" / title / body lines / optional "Overnight:" place
  const itinerary = [];
  const itPanel = panel('itinerary');
  if (itPanel) {
    $(itPanel).find('li.dce-acf-repeater-item, li').each((n, li) => {
      const L = lines($, li);
      if (!L.length) return;
      const label = L[0];
      let titleLine = L[1] || '', rest = L.slice(2);
      let m = label.match(/^(?:day\s*)?(\d+)\s*[:\-–]?\s*(.*)$/i);
      if (!m) return;
      if (m[2]) { titleLine = m[2]; rest = L.slice(1); }
      const oi = rest.findIndex((l) => /^overnight:?$/i.test(l));
      const overnight = oi >= 0 ? rest[oi + 1] || null : null;
      const body = (oi >= 0 ? rest.slice(0, oi) : rest).join('\n');
      itinerary.push({ n: +m[1], title: titleLine, body, overnight, images: [] });
    });
  }
  // highlights panel: "Day N: Title (B, D)" headings followed by bullets
  const highlights = [];
  const hlPanel = panel('tour highlights');
  if (hlPanel) {
    let cur = null;
    for (const l of lines($, hlPanel).slice(1)) {
      if (/^day\s*\d+\s*[:\-–]/i.test(l)) { cur = { title: l.replace(/^day\s*\d+\s*[:\-–]\s*/i, ''), points: [] }; highlights.push(cur); }
      else if (cur) cur.points.push(l); else highlights.push({ title: l, points: [] });
    }
  }
  const acc = panel('accommodations') || panel('overnights');
  const overnights = acc ? lines($, acc).slice(1).filter((l) => !/^accommodations?$/i.test(l)) : [];
  const incPanel = panel('package includes');
  const includes = [];
  if (incPanel) {
    let group = null;
    for (const l of lines($, incPanel).slice(1)) {
      if (/^package includes$/i.test(l)) continue;
      if (/::?$/.test(l) || (l.length < 40 && !/[.;]$/.test(l) && includes.length === 0 && group === null)) { group = l.replace(/:+$/, ''); includes.push({ group, items: [] }); }
      else { if (!includes.length) includes.push({ group: '', items: [] }); includes.at(-1).items.push(l); }
    }
  }
  const imgs = [...new Set($('img').toArray().map((e) => $(e).attr('data-src') || $(e).attr('src')).filter((u) => u && /wp-content\/uploads\/20(25|26)\/\d\d\//.test(u)).map((u) => ref(u)))];
  const fm = media[p.featured_media];
  result.push({
    source_id: p.id, slug: p.slug, url: p.link, title, modified: p.modified,
    tour_type: (p.tour_type || []).map((id) => types[id]).filter(Boolean), locations: (p.location || []).map((id) => locs[id]).filter(Boolean),
    description, duration_text: durText, price_from: priceM ? +priceM[1].replace(/,/g, '') : null, booked,
    itinerary, highlights, overnights, includes, cover: fm ? ref(fm.source_url) : null, cover_alt: fm?.alt_text || '', images: imgs,
  });
}
writeFileSync(out, JSON.stringify(result, null, 1));
for (const r of result) console.log(r.slug.slice(0, 50).padEnd(50), r.tour_type.join(), 'it' + r.itinerary.length, 'hl' + r.highlights.length, 'ov' + r.overnights.length, 'inc' + r.includes.length, 'desc' + r.description.length, '$' + r.price_from, 'loc' + r.locations.length, r.cover ? 'cover' : 'NOCOVER');
