const puppeteer = require('puppeteer-core');
const wait = (ms) => new Promise((r) => setTimeout(r, ms));
const routes = ['maintenanceRequests','reservations','searchByRoom','searchBySuite','searchByReservation','searchByClient','searchByType','clients','DoorOpensByRoom','DoorOpensByUser','allUsers','rooms','suites','buildings','floors','roomTypes','setProjectSettings','controlDevices','deviceMonitor','restaurantManager','coffeeShop','laundryManager'];
(async () => {
  const b = await puppeteer.launch({ executablePath: 'C:/Program Files/Google/Chrome/Application/chrome.exe', headless: 'new', args: ['--no-sandbox'] });
  const p = await b.newPage(); await p.setViewport({ width: 1366, height: 800 });
  await p.goto('http://localhost:4203/', { waitUntil: 'networkidle2' });
  await p.type('#staticEmail', '9001'); await p.type('input[type=password]', 'Staging-12345'); await p.click('button[type=button]'); await wait(9000);
  for (const r of routes) {
    await p.evaluate((r) => { location.hash = '#/' + r; }, r); await wait(2500);
    const info = await p.evaluate(() => {
      const c = document.querySelector('.content'); const cr = c.getBoundingClientRect();
      const h = [...c.querySelectorAll('h1,h2,h3,h4,h5,h6,.title')].find(e => e.offsetParent && e.innerText.trim());
      if (!h) return 'NO HEADING';
      const r = h.getBoundingClientRect(); const mid = (r.left + r.right) / 2, cmid = (cr.left + cr.right) / 2;
      return `${h.tagName}.${h.className} "${h.innerText.trim().slice(0,30)}" w=${Math.round(r.width)} text-align=${getComputedStyle(h).textAlign} centerOffset=${Math.round(mid - cmid)}`;
    });
    console.log(r.padEnd(22), info);
  }
  await b.close();
})();
