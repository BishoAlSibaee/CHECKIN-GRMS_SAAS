// Opens the forms that are pages now (users, clients) and takes pictures. node forms.js [ar|en]
const puppeteer = require('puppeteer-core');
const wait = (ms) => new Promise((r) => setTimeout(r, ms));
const lang = process.argv[2] === 'ar' ? '2' : '1';
(async () => {
  const b = await puppeteer.launch({ executablePath: 'C:/Program Files/Google/Chrome/Application/chrome.exe', headless: 'new', args: ['--no-sandbox'] });
  const p = await b.newPage(); await p.setViewport({ width: 1366, height: 800 });
  const errs = []; p.on('pageerror', (e) => errs.push(String(e).slice(0, 200)));
  await p.goto('http://localhost:4203/', { waitUntil: 'networkidle2' });
  await p.evaluate((l) => localStorage.setItem('Language', l), lang); await p.reload({ waitUntil: 'networkidle2' });
  await p.type('#staticEmail', '9001'); await p.type('input[type=password]', 'Staging-12345'); await p.click('button[type=button]'); await wait(9000);
  const out = __dirname + '/shots/';
  const clickText = (sel, re) => p.evaluate((s, re) => { const el = [...document.querySelectorAll(s)].find((x) => new RegExp(re).test(x.textContent.trim())); if (el) { el.click(); return true; } return false; }, sel, re);

  await p.evaluate(() => { location.hash = '#/allUsers'; }); await wait(2500);
  console.log('modify user click', await clickText('button', '^(Modify User|تعديل المستخدم)$'), await p.evaluate(() => location.hash)); await wait(1500);
  console.log('url', await p.evaluate(() => location.hash)); await p.screenshot({ path: out + 'form-modify-user-' + lang + '.png' });
  console.log('cancel', await clickText('button', '^(Cancel|إلغاء|الغاء)$')); await wait(2000);
  console.log('back at', await p.evaluate(() => location.hash));

  console.log('add user', await p.evaluate(() => { const b = document.querySelector('button.AddButton'); if (b) { b.click(); return true; } return false; })); await wait(1500);
  console.log('url', await p.evaluate(() => location.hash)); await p.screenshot({ path: out + 'form-add-user-' + lang + '.png' });

  await p.evaluate(() => { location.hash = '#/clients'; }); await wait(2500);
  console.log('add client', await p.evaluate(() => { const b = document.querySelector('button.AddButton'); if (b) { b.click(); return true; } return false; })); await wait(1500);
  console.log('url', await p.evaluate(() => location.hash)); await p.screenshot({ path: out + 'form-add-client-' + lang + '.png' });

  await p.evaluate(() => { location.hash = '#/allUsers'; }); await wait(2500);
  console.log('modify control', await clickText('button', '^(Modify Control|تعديل الصلاحيات)$')); await wait(2500);
  console.log('url', await p.evaluate(() => location.hash)); await p.screenshot({ path: out + 'form-modify-control-' + lang + '.png' });
  console.log('page errors', errs.length ? errs : 'none');
  await b.close();
})();
