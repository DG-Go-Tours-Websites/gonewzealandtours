import {readFileSync} from 'node:fs';
const h=readFileSync(process.argv[2],'utf8');
const body=h.slice(h.indexOf('<body'));
const t=body.replace(/<(script|style|noscript|svg)[\s\S]*?<\/\1>/gi,'').replace(/<(h[1-6])[^>]*>/gi,'\n## ').replace(/<li[^>]*>/gi,'\n- ').replace(/<(p|div|br|section|tr)[^>]*>/gi,'\n').replace(/<img[^>]*?(?:data-src|src)="([^"]*)"[^>]*>/gi,(m,s)=>s.includes('wp-content')?`\n[img ${s}]\n`:'').replace(/<[^>]+>/g,'').replace(/&#8217;/g,"'").replace(/&amp;/g,'&').replace(/&nbsp;/g,' ').replace(/[ \t]+/g,' ').replace(/\n\s*\n+/g,'\n');
console.log(t);
