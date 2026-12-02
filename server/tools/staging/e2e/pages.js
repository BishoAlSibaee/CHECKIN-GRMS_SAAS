// Pictures of the pages of the reception inside the new shell (side menu), to check the unified look.
// node pages.js [out-prefix]
const puppeteer = require('puppeteer-core');
const fs = require('fs');
const out = __dirname + '/shots';
fs.mkdirSync(out, { recursive: true });
const prefix = process.argv[2] || 'pg';
const wait = (ms) => new Promise((r) => setTimeout(r, ms));

// [menu group, item text, file]
const PAGES = [
  ['Bookings', 'Upcoming reservations', 'upcoming'],
  ['Bookings', 'PMS review', 'pmsreview'],
  ['Guests', 'Guests rating', 'rating'],
  ['Rooms', 'Maintenance Orders', 'maintenance'],
  ['Bookings', 'Reservations', 'reservations'],
  ['Orders', 'Orders By Room', 'orders-room'],
  ['Guests', 'Clients', 'clients'],
  ['Reports', 'Door Opens By Room', 'doors-room'],
  ['Settings', 'Show All Users', 'users'],
  ['Settings', 'Rooms', 'rooms'],
];

(async () => {
  const browser = await puppeteer.launch({ executablePath: 'C:/Program Files/Google/Chrome/Application/chrome.exe', headless: 'new', args: ['--no-sandbox'] });
  const p = await browser.newPage();
  await p.setViewport({ width: 1366, height: 800 });
  const problems = [];
  p.on('pageerror', (e) => problems.push(String(e).slice(0, 200)));
  await p.goto('http://localhost:4203/', { waitUntil: 'networkidle2' });
  await p.type('#staticEmail', '9001');
  await p.type('input[type=password]', 'Staging-12345');
  await p.click('button[type=button]');
  await wait(9000);

  const find = (sel, t, exact) => p.evaluate((s, t, exact) => {
    const norm = (x) => x.textContent.trim().toLowerCase().replace(/\s+/g, ' ');
    const el = [...document.querySelectorAll(s)].find((x) => exact ? norm(x) === t.toLowerCase() : norm(x).includes(t.toLowerCase()));
    if (el) { el.click(); return true; } return false;
  }, sel, t, exact);

  for (const [group, item, file] of PAGES) {
    let i = await find('.sbItems button', item, true);
    if (!i) { await find('.sbHead', group, false); await wait(400); i = await find('.sbItems button', item, true); }
    await wait(2500);
    console.log(file, 'item', i, p.url());
    await p.screenshot({ path: `${out}/${prefix}-${file}.png` });
  }
  console.log('page errors:', problems.length ? problems : 'none');
  await browser.close();
})();

