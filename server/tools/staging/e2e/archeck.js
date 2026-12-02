// Arabic check: opens every page of the reception in Arabic and lists the text that is still English (text with Arabic in it is not listed).
// node archeck.js [ar|en] [route ...]   (with "en" it checks the English side)
const puppeteer = require('puppeteer-core');
const wait = (ms) => new Promise((r) => setTimeout(r, ms));
const lang = process.argv[2] === 'en' ? '1' : '2';
const routes = ['mainPage', 'maintenanceRequests', 'reservations', 'upcomingReservations', 'pmsReview', 'searchByRoom', 'searchBySuite', 'searchByFloor', 'searchByBuilding',
  'searchByReservation', 'searchByType', 'searchByClient', 'orderssearch', 'clients', 'guestsRating', 'DoorOpensByRoom', 'DoorOpensByUser', 'allUsers', 'addUser', 'removeUser',
  'changepassword', 'rooms', 'suites', 'buildings', 'floors', 'roomTypes', 'setProjectSettings', 'controlDevices', 'deviceMonitor', 'restaurantManager', 'coffeeShop', 'laundryManager',
  'addMenu', 'addMeal', 'moodsManager'];
const only = process.argv.slice(3);

(async () => {
  const b = await puppeteer.launch({ executablePath: 'C:/Program Files/Google/Chrome/Application/chrome.exe', headless: 'new', args: ['--no-sandbox'] });
  const p = await b.newPage(); await p.setViewport({ width: 1366, height: 900 });
  await p.goto('http://localhost:4203/', { waitUntil: 'networkidle2' });
  await p.evaluate((l) => localStorage.setItem('Language', l), lang); await p.reload({ waitUntil: 'networkidle2' });
  await p.type('#staticEmail', '9001'); await p.type('input[type=password]', 'Staging-12345'); await p.click('button[type=button]'); await wait(9000);
  const all = new Map();
  for (const r of (only.length ? only : routes)) {
    await p.evaluate((r) => { location.hash = '#/' + r; }, r); await wait(2500);
    const left = await p.evaluate(() => {
      const out = new Set();
      const w = document.createTreeWalker(document.body, NodeFilter.SHOW_TEXT);
      let n;
      while ((n = w.nextNode())) {
        const e = n.parentElement;
        if (!e || ['SCRIPT', 'STYLE', 'MAT-ICON', 'OPTION'].includes(e.tagName) || !e.offsetParent) continue;
        const t = n.nodeValue.replace(/\s+/g, ' ').trim();
        if (/[A-Za-z]{3,}/.test(t) && !/[\u0600-\u06FF]/.test(t)) out.add(t);
      }
      document.querySelectorAll('input[placeholder],textarea[placeholder]').forEach((i) => { if (/[A-Za-z]{3,}/.test(i.placeholder) && !/[\u0600-\u06FF]/.test(i.placeholder)) out.add('[placeholder] ' + i.placeholder); });
      return [...out];
    });
    console.log(`== ${r}: ${left.length}`);
    left.forEach((t) => { console.log('   ' + t.slice(0, 110)); all.set(t, (all.get(t) || 0) + 1); });
  }
  console.log('\nUNIQUE leftover:', all.size);
  await b.close();
})();
