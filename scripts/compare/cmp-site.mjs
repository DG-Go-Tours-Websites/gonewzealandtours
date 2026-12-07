// Compare the live site and the local copy page by page with headless Chrome (CDP).
// node cmp-site.mjs <urls.txt> <outDir> <desktop|mobile> <workers>
import { spawn } from 'node:child_process'; import fs from 'node:fs'; import path from 'node:path';
const [urlFile, outDir, mode = 'desktop', workers = '3'] = process.argv.slice(2);
const CHROME = 'C:/Program Files/Google/Chrome/Application/chrome.exe';
const LIVE = 'https://gonewzealandtours.com', LOCAL = 'http://127.0.0.1:8010';
const urls = fs.readFileSync(urlFile, 'utf8').split('\n').map((s) => s.trim()).filter(Boolean).map((u) => new URL(u).pathname);
fs.mkdirSync(outDir, { recursive: true });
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

const EVAL = `(async()=>{
  const sleep=ms=>new Promise(r=>setTimeout(r,ms));
  const H=()=>Math.max(document.body.scrollHeight,document.documentElement.scrollHeight);
  const st=document.createElement('style');st.textContent='*,*::before,*::after{animation:none!important;transition:none!important;scroll-behavior:auto!important}';document.head.appendChild(st);
  const freeze=()=>document.querySelectorAll('.swiper').forEach(s=>{try{s.swiper&&s.swiper.autoplay&&s.swiper.autoplay.stop();s.swiper&&(s.swiper.params.loop?s.swiper.slideToLoop(0,0):s.swiper.slideTo(0,0));}catch(e){}});
  freeze(); for(let y=0;y<H();y+=500){scrollTo(0,y);freeze();await sleep(90);} await sleep(900); freeze(); scrollTo(0,0); await sleep(900); freeze(); await sleep(300);
  const imgs=[...document.images].map(i=>({src:(i.currentSrc||i.src||'').replace(/^https?:\\/\\/[^/]+/,''),w:i.naturalWidth,h:i.naturalHeight,ok:i.complete&&i.naturalWidth>0})).filter(i=>i.src&&!i.src.startsWith('data:'));
  const bgs=[];document.querySelectorAll('*').forEach(e=>{const b=getComputedStyle(e).backgroundImage;if(b&&b!=='none'){for(const m of b.matchAll(/url\\(["']?([^"')]+)/g)){if(!m[1].startsWith('data:'))bgs.push(m[1].replace(/^https?:\\/\\/[^/]+/,''));}}});
  const fonts=[...document.fonts].filter(f=>f.status==='loaded').map(f=>f.family.replace(/["']/g,'')+' '+f.weight+' '+f.style).sort();
  const els=['h1','h2','h3','p','a','button','li','nav a','.elementor-button'];const used={};els.forEach(s=>{const e=document.querySelector(s);if(e){const c=getComputedStyle(e);used[s]=c.fontFamily.split(',')[0].replace(/["']/g,'')+'|'+c.fontSize+'|'+c.fontWeight+'|'+c.color}});
  const text=document.body.innerText.replace(/\\s+/g,' ').trim();
  return JSON.stringify({imgs,bgs:[...new Set(bgs)],fonts,used,textLen:text.length,text:text.slice(0,200000),h:H(),title:document.title});
})()`;

async function visit(b, base, p, tag) {
  const reqs = new Map();
  b.on((d) => {
    if (d.method === 'Network.requestWillBeSent') reqs.set(d.params.requestId, { url: d.params.request.url, type: d.params.type });
    if (d.method === 'Network.responseReceived') { const r = reqs.get(d.params.requestId) || {}; r.status = d.params.response.status; r.mime = d.params.response.mimeType; reqs.set(d.params.requestId, r); }
    if (d.method === 'Network.loadingFinished') { const r = reqs.get(d.params.requestId); if (r) r.size = d.params.encodedDataLength; }
    if (d.method === 'Network.loadingFailed') { const r = reqs.get(d.params.requestId); if (r) { r.failed = d.params.errorText; } }
  });
  await b.send('Network.enable'); await b.send('Network.setCacheDisabled', { cacheDisabled: true });
  if (mode === 'mobile') { await b.send('Emulation.setDeviceMetricsOverride', { width: 390, height: 844, deviceScaleFactor: 1, mobile: true }); await b.send('Emulation.setUserAgentOverride', { userAgent: UA_M }); await b.send('Emulation.setTouchEmulationEnabled', { enabled: true }); }
  else { await b.send('Emulation.setDeviceMetricsOverride', { width: 1440, height: 900, deviceScaleFactor: 1, mobile: false }); }
  const url = base + p + (base === LOCAL ? (p.includes('?') ? '&' : '?') + 'nz=live' : '');
  await b.send('Page.navigate', { url }); await sleep(4500);
  const ev = await b.send('Runtime.evaluate', { expression: EVAL, awaitPromise: true, returnByValue: true });
  const data = JSON.parse(ev.result?.result?.value || '{}');
  await b.send('Runtime.evaluate', { expression: `document.querySelectorAll('.cn-button,#cn-accept-cookie,.cookie-notice-container,#cookie-notice').forEach(e=>e.remove());document.querySelectorAll('video').forEach(v=>v.pause())` });
  await sleep(300);
  const h = Math.min(data.h || 900, 12000);
  const shot = await b.send('Page.captureScreenshot', { format: 'png', captureBeyondViewport: true, clip: { x: 0, y: 0, width: mode === 'mobile' ? 390 : 1440, height: h, scale: 1 } });
  const slug = (p === '/' ? 'home' : p.replace(/^\/|\/$/g, '').replace(/\//g, '__'));
  if (shot.result?.data) fs.writeFileSync(path.join(outDir, `${slug}.${tag}.png`), Buffer.from(shot.result.data, 'base64'));
  const net = [...reqs.values()].filter((r) => r.url && !r.url.startsWith('data:')).map((r) => ({ path: SAME.test(r.url) ? r.url.replace(SAME, '').split('#')[0] : r.url, same: SAME.test(r.url), type: r.type, status: r.status, size: r.size, failed: r.failed }));
  b.off();
  return { ...data, text: undefined, textHash: data.text, net };
}

const queue = [...urls]; let done = 0;
async function worker(i) {
  const b = await launch(i);
  while (queue.length) {
    const p = queue.shift(); const slug = (p === '/' ? 'home' : p.replace(/^\/|\/$/g, '').replace(/\//g, '__'));
    const f = path.join(outDir, `${slug}.json`); if (fs.existsSync(f)) { done++; continue; }
    try { const live = await visit(b, LIVE, p, 'live'); const local = await visit(b, LOCAL, p, 'local'); fs.writeFileSync(f, JSON.stringify({ p, live, local })); }
    catch (e) { fs.writeFileSync(f, JSON.stringify({ p, error: String(e) })); }
    done++; if (done % 5 === 0) console.log('done', done, '/', urls.length);
  }
  b.kill();
}
await Promise.all(Array.from({ length: +workers }, (_, i) => worker(i)));
console.log('finished', done);
