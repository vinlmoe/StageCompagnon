// Pages de la signature électronique ouvertes dans un navigateur, sur le site de test des parcours
// (docs/audit/parcours/README.md) après « demo_signvet.php parties » : chaque page doit s'afficher
// sans avertissement PHP ni message de débogage, et montrer ou refuser ce que son rôle permet.
// Usage : node signvet_pages.js [adresse du site]   (défaut : http://localhost:8080)
const { chromium } = require('playwright');

const BASE = process.argv[2] || 'http://localhost:8080';
const CM = 3;
const ENTRY = 5;
const TOKEN = 'd'.repeat(64);
const BAD = /\b(Warning|Notice|Deprecated|Fatal error): |Exception - |Stack trace:|line \d+ of \//;

const pages = [
  // Rôle, mot de passe, adresse, texte attendu, texte interdit.
  ['cmartin', 'Demo-2026!', `/mod/stage/convention_signvet.php?id=${CM}&entryid=${ENTRY}`, 'Suivi des signatures', null],
  ['cmartin', 'Demo-2026!', `/mod/stage/conventions.php?id=${CM}`, 'Conventions de stage', null],
  ['cmartin', 'Demo-2026!', `/mod/stage/deve_actions.php?id=${CM}`, 'Actions', null],
  ['cmartin', 'Demo-2026!', `/mod/stage/convention_sign.php?id=${CM}&entryid=${ENTRY}&paper=1`, 'convention signée', null],
  ['cleroy', 'Demo-2026!', `/mod/stage/convention_signvet.php?id=${CM}&entryid=${ENTRY}`, 'Suivi des signatures', '@'],
  ['pdurand', 'Demo-2026!', `/mod/stage/convention_signvet.php?id=${CM}&entryid=${ENTRY}`, 'Suivi des signatures', null],
  ['tpetit', 'Demo-2026!', `/mod/stage/convention_signvet.php?id=${CM}&entryid=${ENTRY}`, null, 'Signataires'],
  ['tpetit', 'Demo-2026!', `/mod/stage/convention_signvet.php?id=${CM}&entryid=${ENTRY}&action=file&requestid=1&type=envoi`, null, '%PDF'],
  [null, null, `/mod/stage/signvet_status.php?token=${TOKEN}`, 'Camille', '@'],
  [null, null, `/mod/stage/signvet_status.php?token=${'e'.repeat(64)}`, null, 'Camille'],
];

(async () => {
  const browser = await chromium.launch();
  let failures = 0;
  let current = '';
  let context = null;
  let page = null;
  for (const [user, password, url, expected, forbidden] of pages) {
    if (user !== current || !context) {
      if (context) await context.close();
      context = await browser.newContext();
      page = await context.newPage();
      current = user;
      if (user) {
        // Comme dans les parcours : la connexion est retentée, le serveur intégré de PHP la manque parfois.
        for (let attempt = 0; attempt < 4; attempt++) {
          await page.goto(BASE + '/login/index.php');
          if (!(await page.locator('#username').count())) break;
          await page.fill('#username', user);
          await page.fill('#password', password);
          await Promise.all([page.waitForNavigation(), page.click('#loginbtn')]);
          if (!page.url().includes('/login/')) break;
        }
        if (page.url().includes('/login/')) throw new Error('Connexion impossible : ' + user);
      }
    }
    let status = 0;
    try {
      const response = await page.goto(BASE + url);
      status = response ? response.status() : 0;
    } catch (e) {
      // Téléchargement : la navigation est interrompue, la page précédente reste affichée.
    }
    const text = await page.evaluate(() => document.querySelector('#region-main, body').innerText).catch(() => '');
    const problems = [];
    if (BAD.test(text)) problems.push('avertissement ou trace affichés');
    if (expected && !text.includes(expected)) problems.push(`« ${expected} » absent`);
    if (forbidden && text.includes(forbidden)) problems.push(`« ${forbidden} » présent`);
    if (problems.length) failures++;
    if (problems.length && process.env.DEBUG) console.log(text.replace(/\s+/g, ' ').slice(0, 700));
    console.log(`${problems.length ? '[ÉCHEC]' : '[OK]'} ${user || 'anonyme'} ${url.replace(/token=(.{8}).*/, 'token=$1…')} (HTTP ${status})`
      + (problems.length ? ' : ' + problems.join(' ; ') : ''));
  }
  await browser.close();
  process.exit(failures ? 1 : 0);
})();
