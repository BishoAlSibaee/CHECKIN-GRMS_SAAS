// A walk through the three web pages of the test copy in a real browser (Chrome): the reception, the dashboard of the operators and the guest app.
// It logs in, takes a picture of each page and reports what the browser complained about (errors in the console, requests that failed).
// node walk.js [guest-mobile guest-code]
const puppeteer = require('puppeteer-core');
const fs = require('fs');
const out = __dirname + '/shots';
fs.mkdirSync(out, { recursive: true });
const problems = [];

async function page(browser, name) {
  const p = await browser.newPage();
  await p.setViewport({ width: 1366, height: 800 });
  p.on('console', (m) => { if (m.type() === 'error') problems.push(`${name} console: ${m.text().slice(0, 200)}`); });
  p.on('pageerror', (e) => problems.push(`${name} page error: ${String(e).slice(0, 200)}`));
  p.on('response', (r) => { if (r.status() >= 400 && !r.url().includes('favicon')) problems.push(`${name} ${r.status()} ${r.request().method()} ${r.url().slice(0, 120)}`); });
  return p;
}
const wait = (ms) => new Promise((r) => setTimeout(r, ms));
async function shot(p, file) { await p.screenshot({ path: `${out}/${file}.png` }); console.log('  picture', file); }

(async () => {
  const browser = await puppeteer.launch({ executablePath: 'C:/Program Files/Google/Chrome/Application/chrome.exe', headless: 'new', args: ['--no-sandbox'] });

  // ---- the reception
  let p = await page(browser, 'reception');
  await p.goto('http://localhost:4203/', { waitUntil: 'networkidle2' });
  await shot(p, '1-reception-login');
  await p.type('#staticEmail', '8001');
  await p.type('input[type=password]', 'Staging-12345');
  await p.click('button[type=button]');
  await wait(9000);
  // open the first floor to see its rooms
  const floors = await p.$$('mat-expansion-panel-header, .mat-expansion-panel-header');
  if (floors.length) { await floors[0].click(); await wait(1500); }
  await shot(p, '2-reception-main');
  console.log('  reception url:', p.url(), '| rooms on the page:', await p.evaluate(() => document.body.innerText.match(/\b(101|102|450)\b/g)?.length || 0));

  // ---- the dashboard of the operators
  p = await page(browser, 'dashboard');
  await p.goto('http://localhost:4205/', { waitUntil: 'networkidle2' });
  await shot(p, '3-dashboard-login');
  const inputs = await p.$$('input');
  await inputs[0].type('staging@example.test');
  await inputs[1].type('Staging-Operator-12345');
  await p.keyboard.press('Enter');
  await wait(3000);
  await shot(p, '4-dashboard-hotels');
  const click = async (text) => { await p.evaluate((t) => { [...document.querySelectorAll('a')].find((x) => x.textContent.trim() === t)?.click(); }, text); await wait(2000); };
  await click('Installers');
  await shot(p, '5-dashboard-installers');
  await click('Installer audit');
  await shot(p, '6-dashboard-audit');
  await click('Hotels');
  await click('Staging Hotel');
  await p.evaluate(() => window.scrollTo(0, 0));
  await shot(p, '6b-dashboard-hotel');
  await p.evaluate(() => { const h = [...document.querySelectorAll('h3')].find((x) => x.textContent.includes('Check-in mood')); h?.scrollIntoView(); });
  await wait(500);
  await shot(p, '6c-dashboard-checkin-runner');

  // ---- the guest app (a mobile and a code are given as arguments)
  if (process.argv[2] && process.argv[3]) {
    p = await page(browser, 'guest');
    await p.setViewport({ width: 420, height: 860, isMobile: true });
    await p.goto('http://localhost:4204/', { waitUntil: 'networkidle2' });
    await shot(p, '7-guest-login');
    const g = await p.$$('input');
    await g[0].type(process.argv[2]);
    await g[1].type(process.argv[3]);
    await p.click('button[type=submit]');
    await wait(7000);
    await shot(p, '8-guest-room');
    console.log('  guest url:', p.url());
  }

  await browser.close();
  console.log(problems.length ? '\nthe browser complained:\n  ' + [...new Set(problems)].join('\n  ') : '\nno complaints');
})().catch((e) => { console.error(e); process.exit(1); });
