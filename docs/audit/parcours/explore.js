// Outil d'exploration : node explore.js <compte|-> <url> [--html]
const L = require('./lib');
(async () => {
  await L.start();
  const [user, url, flag] = process.argv.slice(2);
  const page = user === '-' ? await L.anonymous() : await L.as(user);
  const st = { problems: [] };
  const r = await L.go(page, url);
  console.log('URL', page.url(), 'HTTP', r && r.status());
  const main = (await page.locator('#region-main').count()) ? '#region-main' : 'body';
  console.log((await L.text(page, main)).slice(0, 12000));
  const forms = await page.evaluate(() => [...document.querySelectorAll('#region-main input, #region-main select, #region-main textarea, #region-main button, [role=main] input, [role=main] select, [role=main] textarea, [role=main] button')].map(e => {
    const lab = e.id && document.querySelector(`label[for="${e.id}"]`);
    return `${e.tagName.toLowerCase()} type=${e.type} name=${e.name} id=${e.id} value=${(e.value||'').slice(0,40)} label=${lab ? lab.innerText.trim().slice(0,60) : ''}${e.tagName==='SELECT' ? ' opts=' + [...e.options].map(o=>o.value+':'+o.text).join('|').slice(0,300) : ''}`;
  }));
  console.log('--- CHAMPS'); console.log(forms.filter(f => !/type=hidden/.test(f) || /sesskey/.test(f)===false).join('\n'));
  const links = await page.evaluate(() => [...document.querySelectorAll('[role=main] a[href], #region-main a[href]')].map(a => a.innerText.trim().slice(0,60) + ' -> ' + a.getAttribute('href')));
  console.log('--- LIENS'); console.log([...new Set(links)].join('\n'));
  if (flag === '--html') console.log(await page.locator(main).innerHTML());
  await L.stop();
})().catch(e => { console.error(e); process.exit(1); });
