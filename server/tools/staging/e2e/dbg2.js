const puppeteer = require('puppeteer-core');
const wait = (ms) => new Promise((r) => setTimeout(r, ms));
(async () => {
  const b = await puppeteer.launch({ executablePath: 'C:/Program Files/Google/Chrome/Application/chrome.exe', headless: 'new', args: ['--no-sandbox'], protocolTimeout: 30000 });
  const p = await b.newPage(); if (process.argv[2]==='noobs') await p.evaluateOnNewDocument(() => { window.MutationObserver = class { observe(){} disconnect(){} takeRecords(){return []} }; });
  await p.goto('http://localhost:4203/', { waitUntil: 'networkidle2' });
  await p.evaluate(() => localStorage.setItem('Language','2')); await p.reload({ waitUntil: 'networkidle2' });
  await p.type('#staticEmail', '9001'); await p.type('input[type=password]', 'Staging-12345'); await p.click('button[type=button]');
  for (let i = 0; i < 8; i++) { await wait(2000); try { const t = await p.evaluate(() => location.hash + ' | ' + document.body.innerText.length); console.log(i, t); } catch (e) { console.log(i, 'HANG'); break; } }
  await b.close().catch(()=>{}); process.exit(0);
})();
