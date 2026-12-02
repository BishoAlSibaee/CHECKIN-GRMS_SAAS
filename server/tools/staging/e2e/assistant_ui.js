// The guest app against the test copy: login, open the assistant, ask for a cleanup and for food (the cart must open). node assistant_ui.js
const puppeteer = require('puppeteer-core');
const sleep = (ms) => new Promise(r => setTimeout(r, ms));
(async () => {
  const b = await puppeteer.launch({ executablePath: 'C:/Program Files/Google/Chrome/Application/chrome.exe', headless: 'new', args: ['--no-sandbox'] });
  const p = await b.newPage(); await p.setViewport({ width: 420, height: 860, isMobile: true });
  p.on('pageerror', e => console.log('PAGEERROR', e.message));
  p.on('console', m => { if (m.type() === 'error') console.log('CONSOLE', m.text().slice(0, 200)); });
  p.on('response', r => { if (r.url().includes('guestAssistant')) console.log('ASSISTANT', r.status()); });
  await p.goto('http://localhost:4204/', { waitUntil: 'networkidle2' });
  await p.waitForSelector('input'); const g = await p.$$('input');
  await g[0].type('0509998877'); await g[1].type('424242');
  await p.click('button[type=submit]');
  await sleep(6000);
  await p.screenshot({ path: 'shots/g_room.png' });
  const fab = await p.$('.assistantFab');
  console.log('fab', !!fab);
  if (!fab) { await b.close(); return; }
  await fab.click(); await sleep(800);
  const say = async (text) => {
    await p.type('app-assistant-dialog input[name=m]', text);
    await p.click('app-assistant-dialog button[type=submit]');
    await sleep(9000);
  };
  await say('أريد تنظيف للغرفة');
  await p.screenshot({ path: 'shots/g_chat1.png' });
  await say('أضف بيتزا مارغريتا وبرجر جبن للسلة');
  await p.screenshot({ path: 'shots/g_chat2.png' });
  await sleep(1500);
  console.log('url', p.url());
  await p.screenshot({ path: 'shots/g_cart.png' });
  await b.close();
})();
