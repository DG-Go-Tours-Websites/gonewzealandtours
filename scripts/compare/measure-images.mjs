// Compare the live site and the local copy page by page with headless Chrome (CDP).
// Measures how wide every picture is drawn on a desktop (1440px) and a phone (390px), saved for App\Support\CardImages.
// Needs the site running on http://127.0.0.1:8010 and Chrome.   node scripts/compare/measure-images.mjs <urls.txt (paths or URLs)> [workers]
import { spawn } from 'node:child_process'; import fs from 'node:fs'; import path from 'node:path';
const [urlFile, workers = '2'] = process.argv.slice(2); const outFile = 'resources/mirror-snippets/image-widths.json'; const mode='desktop';
const CHROME = 'C:/Program Files/Google/Chrome/Application/chrome.exe';
const LIVE = 'https://gonewzealandtours.com', LOCAL = 'http://127.0.0.1:8010';
const sleep = (ms) => new Promise((r) => setTimeout(r, ms));
const SAME = /^(https?:)?\/\/(127\.0\.0\.1:8010|(www\.|staging\.)?gonewzealandtours\.com)/;
const UA_M = 'Mozilla/5.0 (iPhone; CPU iPhone OS 17_0 like Mac OS X) AppleWebKit/605.1.15 (KHTML, like Gecko) Version/17.0 Mobile/15E148 Safari/604.1';

async function launch(i) {
  const port = 9500 + i;
  const ch = spawn(CHROME, ['--headless=new', '--disable-gpu', '--hide-scrollbars', `--remote-debugging-port=${port}`, '--user-data-dir=' + process.env.TEMP + '/cmp-prof-' + i, 'about:blank'], { stdio: 'ignore' });
  let ws;
  for (let k = 0; k < 50; k++) { try { const t = await (await fetch(`http://127.0.0.1:${port}/json`)).json(); ws = new WebSocket(t.find((x) => x.type === 'page').webSocketDebuggerUrl); await new Promise((r, j) => { ws.onopen = r; ws.onerror = j; }); break; } catch { await sleep(300); } }
  let id = 0; const pend = new Map(); const handlers = [];
  ws.onmessage = (m) => { const d = JSON.parse(m.data); if (d.id && pend.has(d.id)) { pend.get(d.id)(d); pend.delete(d.id); } else if (d.method) handlers.forEach((h) => h(d)); };
  const send = (method, params = {}) => new Promise((r) => { const n = ++id; pend.set(n, r); ws.send(JSON.stringify({ id: n, method, params })); });
  return { send, on: (h) => handlers.push(h), off: () => (handlers.length = 0), kill: () => { try { ws.close(); } catch {} ch.kill(); } };
}

const MEASURE = `(async()=>{
  const sleep=ms=>new Promise(r=>setTimeout(r,ms));
  const H=()=>Math.max(document.body.scrollHeight,document.documentElement.scrollHeight);
  const st=document.createElement('style');st.textContent='*,*::before,*::after{animation:none!important;transition:none!important}';document.head.appendChild(st);
  for(let y=0;y<H();y+=500){scrollTo(0,y);await sleep(80);} await sleep(800);scrollTo(0,0);await sleep(400);
  const out={bg:{},img:{}};const norm=u=>u.replace(/^https?:\\/\\/[^/]+/,'').split('?')[0];
  document.querySelectorAll('*').forEach(e=>{const cs=getComputedStyle(e);const b=cs.backgroundImage;if(b&&b!=='none'){const r=e.getBoundingClientRect();if(r.width<2)return;for(const m of b.matchAll(/url\\(["']?([^"')]+)/g)){const u=norm(m[1]);if(u.startsWith('data:'))continue;const o=out.bg[u]??={w:0,h:0,hidden:true};o.w=Math.max(o.w,Math.round(r.width));o.h=Math.max(o.h,Math.round(r.height));if(cs.visibility!=='hidden'&&cs.display!=='none')o.hidden=false}}});
  document.querySelectorAll('img').forEach(i=>{const r=i.getBoundingClientRect();const u=norm(i.currentSrc||i.src);if(!u||u.startsWith('data:'))return;const o=out.img[u]??={w:0,nat:i.naturalWidth};o.w=Math.max(o.w,Math.round(r.width))});
  return JSON.stringify(out)})()`;
const urls0 = fs.readFileSync(urlFile, 'utf8').split('\n').map((s) => s.trim()).filter(Boolean);
const res = {}; const q = [...urls0];
async function worker(i) {
  const b = await launch(i + 20);
  while (q.length) {
    const u = q.shift(); const p = (u.startsWith('http') ? new URL(u).pathname : u);
    for (const [tag, w, h, mob] of [['desktop', 1440, 900, false], ['mobile', 390, 844, true]]) {
      await b.send('Emulation.setDeviceMetricsOverride', { width: w, height: h, deviceScaleFactor: 1, mobile: mob });
      if (mob) await b.send('Emulation.setUserAgentOverride', { userAgent: UA_M });
      await b.send('Page.navigate', { url: LOCAL + p + '?nzoff=cardimg' }); await sleep(4500);
      const ev = await b.send('Runtime.evaluate', { expression: MEASURE, awaitPromise: true, returnByValue: true });
      (res[p] ??= {})[tag] = JSON.parse(ev.result?.result?.value || '{}');
    }
  }
  b.kill();
}
await Promise.all(Array.from({ length: +workers }, (_, i) => worker(i)));
const norm = (u) => u.replace(/^[/]nz-img[/]960[/]/, '/wp-content/uploads/');
let old = {}; try { old = JSON.parse(fs.readFileSync(outFile, 'utf8')); } catch {}
for (const [p, v] of Object.entries(res)) {
  const o = { bg: {}, img: {} };
  for (const kind of ['bg', 'img']) {
    const d = v.desktop[kind] || {}, m = v.mobile[kind] || {};
    for (const u of new Set([...Object.keys(d), ...Object.keys(m)])) { const k = norm(u); const a = [d[u]?.w || 0, m[u]?.w || 0]; const b = o[kind][k]; o[kind][k] = b ? [Math.max(a[0], b[0]), Math.max(a[1], b[1])] : a; }
  }
  old[p] = o;
}
fs.writeFileSync(outFile, JSON.stringify(old)); console.log('measured', Object.keys(res).length, 'pages ->', outFile);
