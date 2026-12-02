const puppeteer = require('puppeteer-core');
(async () => {
  const b = await puppeteer.launch({ executablePath: 'C:/Program Files/Google/Chrome/Application/chrome.exe', headless: 'new', args: ['--no-sandbox'] });
  const p = await b.newPage(); await p.setViewport({ width: 420, height: 860, isMobile: true });
  p.on('request', (r) => { if (r.url().includes('reservations/login')) console.log('POST', r.url(), r.headers()['x-hotel'], '|', r.postData()); });
  await p.goto('http://localhost:4204/', { waitUntil: 'networkidle2' });
  await p.waitForSelector('input'); const g = await p.$$('input');
  await g[0].type(process.argv[2]); await g[1].type(process.argv[3]);
  await p.click('button[type=submit]');
  await new Promise(r => setTimeout(r, 4000));
  await b.close();
})();
