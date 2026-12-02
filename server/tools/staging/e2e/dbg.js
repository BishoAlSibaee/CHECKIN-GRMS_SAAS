const puppeteer = require('puppeteer-core');
(async () => {
  const b = await puppeteer.launch({ executablePath: 'C:/Program Files/Google/Chrome/Application/chrome.exe', headless: 'new', args: ['--no-sandbox'], protocolTimeout: 20000 });
  const p = await b.newPage();
  p.on('console', m => console.log('console:', m.text().slice(0,200)));
  await p.goto('http://localhost:4203/', { waitUntil: 'domcontentloaded' });
  await new Promise(r => setTimeout(r, 4000));
  try { console.log(await p.evaluate(() => document.body.innerText.slice(0,200))); } catch (e) { console.log('HANG', e.message.slice(0,80)); }
  await p.evaluate(() => localStorage.setItem('Language','2')); await p.reload({waitUntil:'domcontentloaded'}); await new Promise(r=>setTimeout(r,4000)); try { console.log('AR:', await p.evaluate(() => document.body.innerText.slice(0,200))); } catch(e) { console.log('HANG AR'); }
  await b.close().catch(()=>{});
  process.exit(0);
})();
