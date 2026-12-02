const puppeteer = require('puppeteer-core');
const wait = (ms) => new Promise((r) => setTimeout(r, ms));
const lang = process.argv[2] === 'ar' ? '2' : '1';
(async () => {
  const b = await puppeteer.launch({ executablePath: 'C:/Program Files/Google/Chrome/Application/chrome.exe', headless: 'new', args: ['--no-sandbox'] });
  const p = await b.newPage(); await p.setViewport({ width: 1366, height: 900 });
  await p.goto('http://localhost:4203/', { waitUntil: 'networkidle2' });
  await p.evaluate((l) => localStorage.setItem('Language', l), lang); await p.reload({ waitUntil: 'networkidle2' });
  await p.type('#staticEmail', '9001'); await p.type('input[type=password]', 'Staging-12345'); await p.click('button[type=button]'); await wait(9000);
  for (const g of ['Reports', 'Rooms setup', 'Users', 'Settings']) {
    const ok = await p.evaluate((g) => { const el = [...document.querySelectorAll('.sbHead')].find((x) => x.textContent.includes(g)); if (el) { el.click(); return true; } return false; }, lang === '2' ? ({ 'Reports': 'التقارير', 'Rooms setup': 'إعداد الغرف', 'Users': 'المستخدمون', 'Settings': 'الإعدادات' }[g]) : g);
    await wait(500);
    await p.screenshot({ path: __dirname + '/shots/menu-' + lang + '-' + g.replace(' ', '') + '.png', clip: { x: lang === '2' ? 1146 : 0, y: 0, width: 220, height: 900 } });
    console.log(g, ok);
  }
  console.log('groups:', await p.evaluate(() => [...document.querySelectorAll('.sbHead .sbLabel')].map((x) => x.textContent.trim()).join(' | ')));
  await b.close();
})();
