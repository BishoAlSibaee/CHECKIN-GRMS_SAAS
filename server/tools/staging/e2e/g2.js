const puppeteer = require('puppeteer-core');
(async () => {
  const b = await puppeteer.launch({ executablePath: 'C:/Program Files/Google/Chrome/Application/chrome.exe', headless: 'new', args: ['--no-sandbox'] });
  const p = await b.newPage(); await p.setViewport({ width: 420, height: 860, isMobile: true });
  p.on('console', m => console.log('console', m.type(), m.text().slice(0,150)));
  p.on('requestfailed', r => console.log('failed', r.url().slice(0,100)));
  await p.goto('http://localhost:4204/', { waitUntil: 'networkidle2' });
  await new Promise(r => setTimeout(r, 3000));
  console.log(p.url(), (await p.evaluate(() => document.body.innerText)).slice(0,200).replace(/\n/g,' | '));
  console.log('inputs', await p.evaluate(() => document.querySelectorAll('input').length));
  await b.close();
})();
