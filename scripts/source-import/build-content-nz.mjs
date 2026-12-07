// Build the structured content for the importer from the parsed pages + REST dumps of gonewzealandtours.com.
// Usage: node scripts/source-import/build-content-nz.mjs <source dir> <packages.json> <data/source dir>
// Writes page-content.json (terms, privacy, faqs, team, testimonials) and posts.json. Text is copied as written.
import { readFileSync, writeFileSync } from 'node:fs';
import { parse, cleanup } from './extract-landings-nz.mjs';
const [dir, , out] = process.argv.slice(2);
const ent = (s) => s.replace(/&#8217;|&#039;|&#39;|&#8216;/g, '’').replace(/&#8220;|&#8221;/g, '"').replace(/&#8211;/g, '–').replace(/&#8212;/g, '—').replace(/&#8230;/g, '…').replace(/&#038;/g, '&').replace(/&nbsp;|&#160;/g, ' ');
const esc = (s) => s.replace(/&/g, '&amp;').replace(/</g, '&lt;').replace(/>/g, '&gt;');
const html = (sections) => sections.filter((s) => s.type === 'nztext').map((s) => (s.title ? `<h2>${esc(s.title)}</h2>` : '') + s.paras.map((p) => `<p>${esc(p)}</p>`).join('') + (s.bullets.length ? `<ul>${s.bullets.map((b) => `<li>${esc(b)}</li>`).join('')}</ul>` : '')).join('\n');

const pg = (slug) => { const r = parse(slug); return { ...r, sections: cleanup(r.sections) }; };
// legal pages: the hero line is the title; the numbered headings are the sections
const legal = (slug) => { const r = parse(slug); const secs = r.sections.filter((s) => s.type === 'nztext'); return { title: r.hero.lines[0] || r.title, seo: r.title, body: html(secs) }; };
const terms = legal('terms-and-conditions'), privacy = legal('privacy-policy');

// FAQs: "N. Question" followed by answer paragraphs, under group headings
const faqPage = parse('frequently-asked-questions'); const faqs = [];
for (const s of faqPage.sections.filter((x) => x.type === 'nztext')) {
  let cur = null;
  for (const p of s.paras) { const m = p.match(/^\d+\.\s*(.+)$/); if (m && p.length < 200 && p.trim().endsWith('?')) { cur = { group: s.title, q: m[1], a: [] }; faqs.push(cur); } else if (cur) cur.a.push(p); }
}
const rev = parse('testimonials').sections.find((s) => s.type === 'nzreviews');
const teamPage = parse('meet-our-team').sections.filter((s) => s.type === 'nztext');
const teamPhotos = { micheal: 'src:2025/10/michael-69df5f6d75af8.webp', roman: 'src:2025/10/roman-69df5f6ef07b2.webp', adam: 'src:2025/10/adam-69df5f6c2834d.webp', mike: 'src:2025/10/mike-69df5f6ee945d.webp', brian: 'src:2025/10/brian-69df5f6c21870.webp', shaun: 'src:2025/10/shaun-69df5f7032941.webp' };
const restTeam = JSON.parse(readFileSync(dir + '/rest/team-1.json', 'utf8'));
const team = teamPage.map((s) => { const nm = s.title.replace(/[​\s]+$/g, '').trim(); const key = nm.toLowerCase(); const full = restTeam.find((t) => ent(t.title.rendered).toLowerCase().startsWith(key)); return { name: full ? ent(full.title.rendered) : nm, role: 'Travel Consultant', bio: s.paras.join(' '), photo: teamPhotos[key] || null }; });

writeFileSync(out + '/page-content.json', JSON.stringify({
  terms, privacy, faqs: faqs.map((f) => ({ q: f.q, a: f.a.join('\n'), group: f.group })),
  testimonials: (rev?.items || []).map(([name, when, text, photo]) => ({ name, date: when, text, photo })), team,
}, null, 1));

// blog posts (REST dump with _embed)
const cats = Object.fromEntries(JSON.parse(readFileSync(dir + '/rest/categories-1.json', 'utf8')).map((c) => [c.id, ent(c.name)]));
const posts = JSON.parse(readFileSync(dir + '/rest/posts-full.json', 'utf8'));
const clean = (h) => { h = h.replace(/<(script|style|noscript|form|iframe|svg|button)[\s\S]*?<\/\1>/gi, '').replace(/<img[^>]*>/gi, '').replace(/<(\/?)(h1|h2)(\s[^>]*)?>/gi, '<$1h2>').replace(/<(\/?)(h3|h4|h5|h6)(\s[^>]*)?>/gi, '<$1h3>').replace(/<(\/?)(p|ul|ol|li|strong|b|em|i|blockquote|br)(\s[^>]*)?>/gi, (m, c, t) => `<${c}${t.toLowerCase() === 'b' ? 'strong' : t.toLowerCase() === 'i' ? 'em' : t.toLowerCase()}>`).replace(/<a\s[^>]*href="([^"]+)"[^>]*>/gi, (m, href) => `<a href="${href.replace(/^https?:\/\/(www\.)?gonewzealandtours\.com/i, '')}">`).replace(/<(?!\/?(h2|h3|p|ul|ol|li|strong|em|blockquote|br|a)\b)[^>]+>/gi, ''); return ent(h).replace(/<p>\s*<\/p>|<h[23]>\s*<\/h[23]>|<li>\s*<\/li>/g, '').replace(/[ \t]+/g, ' ').replace(/\s*\n\s*/g, '\n').replace(/\n{2,}/g, '\n').trim(); };
const txt = (h) => ent(h.replace(/<[^>]+>/g, ' ')).replace(/\s+/g, ' ').trim();
const ref = (u) => (u && /wp-content\/uploads\//.test(u) ? 'src:' + decodeURIComponent(u.split('wp-content/uploads/')[1]).replace(/-\d+x\d+(\.(jpe?g|png|webp))$/i, '$1') : null);
writeFileSync(out + '/posts.json', JSON.stringify(posts.map((p) => { const body = clean(p.content.rendered); const fm = p._embedded?.['wp:featuredmedia']?.[0];
  return { source_id: p.id, slug: p.slug, url: p.link, date: p.date, title: txt(p.title.rendered), excerpt: txt(p.excerpt?.rendered || '').replace(/\s*\[…\]|\s*Read More.*$/i, '').slice(0, 300), category: (p.categories || []).map((c) => cats[c]).filter(Boolean)[0] || null, body, image: fm ? { url: fm.source_url, alt: fm.alt_text || '' } : null }; }), null, 1));
console.log('terms', terms.body.length, 'privacy', privacy.body.length, 'faqs', faqs.length, 'reviews', rev?.items.length, 'team', team.length, 'posts', posts.length);
