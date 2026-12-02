const puppeteer = require('puppeteer-core');
const wait = (ms) => new Promise((r) => setTimeout(r, ms));
(async () => {
  const b = await puppeteer.launch({ executablePath: 'C:/Program Files/Google/Chrome/Application/chrome.exe', headless: 'new', args: ['--no-sandbox'] });
  const p = await b.newPage(); await p.setViewport({ width: 1366, height: 800 });
  await p.goto('http://localhost:4203/', { waitUntil: 'networkidle2' });
  await p.type('#staticEmail', '9001'); await p.type('input[type=password]', 'Staging-12345'); await p.click('button[type=button]'); await wait(9000);
  await p.evaluate(() => { location.hash = '#/maintenanceRequests'; }); await wait(6000);
  console.log(await p.evaluate(() => document.querySelector('.content').innerText.slice(0,300)));
  await b.close();
})();
