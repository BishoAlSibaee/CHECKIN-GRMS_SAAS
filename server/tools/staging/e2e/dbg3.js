const puppeteer = require('puppeteer-core');
const wait = (ms) => new Promise((r) => setTimeout(r, ms));
(async () => {
  const b = await puppeteer.launch({ executablePath: 'C:/Program Files/Google/Chrome/Application/chrome.exe', headless: 'new', args: ['--no-sandbox'], protocolTimeout: 30000 });
  const p = await b.newPage();
  p.on('console', m => { const t = m.text(); if (t.startsWith('LOOP')) console.log(t.slice(0, 600)); });
  await p.evaluateOnNewDocument(() => {
    const Orig = window.MutationObserver; let n = 0;
    window.MutationObserver = class extends Orig {
      constructor(cb) { super((recs, obs) => { n++; if (n > 3000) { if (n === 3001) { const r = recs[0]; console.log('LOOP ' + recs.length + ' type=' + r.type + ' target=' + r.target.nodeName + ' attr=' + r.attributeName + ' val=' + String(r.target.nodeValue || (r.target.getAttribute && r.target.getAttribute(r.attributeName))).slice(0, 120) + ' parent=' + (r.target.parentElement && r.target.parentElement.tagName)); } obs.disconnect(); return; } cb(recs, obs); }); }
    };
  });
  await p.goto('http://localhost:4203/', { waitUntil: 'networkidle2' });
  await p.evaluate(() => localStorage.setItem('Language','2')); await p.reload({ waitUntil: 'networkidle2' });
  await p.type('#staticEmail', '9001'); await p.type('input[type=password]', 'Staging-12345'); await p.click('button[type=button]');
  await wait(9000);
  await b.close().catch(()=>{}); process.exit(0);
})();
