const puppeteer = require('puppeteer-core');
(async () => {
  const b = await puppeteer.launch({ executablePath: process.env.BROWSER || 'C:/Program Files/Google/Chrome/Application/chrome.exe', headless: 'new', args: ['--no-sandbox'] });
  const p = await b.newPage(); await p.setViewport({ width: 420, height: 860, isMobile: true });
  p.on('response', r => { const u = r.url(); if (/googleapis|firebase|gstatic|8000\/api/.test(u)) console.log(r.status(), r.request().method(), u.slice(0, 130)); });
  p.on('requestfailed', r => console.log('FAILED', r.url().slice(0, 130), r.failure() && r.failure().errorText));
  p.on('console', m => { if (/auth\//.test(m.text())) console.log('console', m.text().slice(0, 200)); });
  await p.goto(process.argv[4] || 'http://localhost:4204/', { waitUntil: 'networkidle2' });
  await p.waitForSelector('input');
  const g = await p.$$('input');
  await g[0].type(process.argv[2]); await g[1].type(process.argv[3]);
  await p.click('button[type=submit]');
  await new Promise(r => setTimeout(r, 8000));
  console.log('url', p.url());
  await b.close();
})();
