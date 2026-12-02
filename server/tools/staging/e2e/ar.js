const puppeteer = require('puppeteer-core');
const wait = (ms) => new Promise((r) => setTimeout(r, ms));
(async () => {
  const b = await puppeteer.launch({ executablePath: 'C:/Program Files/Google/Chrome/Application/chrome.exe', headless: 'new', args: ['--no-sandbox'] });
  const p = await b.newPage(); await p.setViewport({ width: 1640, height: 600 });
  await p.goto('http://localhost:4203/', { waitUntil: 'networkidle2' });
  await p.evaluate(() => localStorage.setItem('Language', '2')); await p.reload({ waitUntil: 'networkidle2' });
  await p.type('#staticEmail', '9001'); await p.type('input[type=password]', 'Staging-12345'); await p.click('button[type=button]'); await wait(9000);
  await p.evaluate(() => { location.hash = '#/clients'; }); await wait(2500);
  console.log(await p.evaluate(() => { const h = document.querySelector('.content h5'); const c = document.querySelector('.content').getBoundingClientRect(); const r = h.getBoundingClientRect(); return `${h.className} ${getComputedStyle(h).textAlign} dir=${getComputedStyle(h).direction} w=${Math.round(r.width)} left=${Math.round(r.left)} contentLeft=${Math.round(c.left)}`; }));
  await p.screenshot({ path: __dirname + '/shots/ar-clients.png' });
  await b.close();
})();
