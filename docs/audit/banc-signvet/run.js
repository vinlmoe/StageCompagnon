// Banc d'essai de la signature électronique (voir README.md) : rythme de relecture des demandes
// chez Sign.vet et réglage « tous les signataires en même temps », joués dans un navigateur sur un
// Moodle de banc où un faux service tient lieu de Sign.vet.
// Usage : node run.js <config.php du site de banc> [adresse du site]   (défaut : http://localhost:8080)
const { chromium } = require('playwright');
const { execFileSync } = require('child_process');
const fs = require('fs');
const path = require('path');

const CONFIG = process.argv[2];
const BASE = process.argv[3] || 'http://localhost:8080';
const PASSWORD = 'Demo-2026!';
const BAD = /\b(Warning|Notice|Deprecated|Fatal error): |Exception - |Stack trace:|line \d+ of \//;
const MAILS = {
  student: 'cleroy@env-demo.example.com',
  tutor: 's.garnier@clinique-demo.example.com',
  host: 'contact@clinique-demo.example.com',
  referent: 'pdurand@env-demo.example.com',
  establishment: 'claire.martin@env-demo.example.com',
};
const MIN = 60;
const HOUR = 3600;

// La réponse est la dernière ligne : la tâche planifiée écrit son compte rendu avant elle.
const ctl = (...args) => JSON.parse(
  execFileSync('php', [path.join(__dirname, 'ctl.php'), CONFIG, ...args], { encoding: 'utf8' }).trim().split('\n').pop()
);
const results = [];
let section = '';
const check = (label, ok, detail = '') => {
  results.push({ section, label, ok: !!ok, detail });
  console.log(`${ok ? '[OK]   ' : '[ÉCHEC]'} ${section} — ${label}${ok || !detail ? '' : ' : ' + detail}`);
};

(async () => {
  const browser = await chromium.launch();
  const sessions = {};
  // Une session de navigateur par compte ; null : visiteur sans compte.
  const pageFor = async (user) => {
    const key = user || 'anonyme';
    if (sessions[key]) return sessions[key];
    const context = await browser.newContext({ viewport: { width: 1280, height: 900 }, deviceScaleFactor: 2 });
    const page = await context.newPage();
    if (user) {
      for (let attempt = 0; attempt < 4; attempt++) {
        await page.goto(BASE + '/login/index.php');
        if (!(await page.locator('#username').count())) break;
        await page.fill('#username', user);
        await page.fill('#password', PASSWORD);
        await Promise.all([page.waitForNavigation(), page.click('#loginbtn')]);
        if (!page.url().includes('/login/')) break;
      }
      if (page.url().includes('/login/')) throw new Error('Connexion impossible : ' + user);
    }
    sessions[key] = page;
    return page;
  };
  const text = (page) => page.evaluate(() => document.querySelector('#region-main, body').innerText).catch(() => '');
  // Ouvre une page et rend son texte ; un avertissement PHP ou un message de débogage est un échec.
  // « refused » : la page attendue est un refus d'accès, dont Moodle affiche la trace en mode débogage.
  const open = async (user, url, refused = false) => {
    const page = await pageFor(user);
    const response = await page.goto(BASE + url);
    const content = await text(page);
    if (!refused && BAD.test(content)) check(`page sans avertissement (${user || 'anonyme'} ${url.slice(0, 50)})`, false, content.slice(0, 300));
    return { page, content, status: response ? response.status() : 0 };
  };
  const press = async (page, label) => {
    await Promise.all([
      page.waitForNavigation(),
      page.locator(`#region-main button:has-text("${label}"), #region-main input[value="${label}"]`).first().click(),
    ]);
    return text(page);
  };
  // Capture d'un élément de la page, dans out/.
  const shot = async (page, name, selector) => {
    fs.mkdirSync(path.join(__dirname, 'out'), { recursive: true });
    await page.locator(selector).first().screenshot({ path: path.join(__dirname, 'out', name + '.png') });
  };
  const state0 = ctl('state');
  const follow = `/mod/stage/convention_signvet.php?id=${state0.cm}&entryid=${state0.entry}`;
  // Envoi par la page de la DEVE : le bandeau crée la demande chez le service puis recharge la page.
  const send = async () => {
    const { page } = await open('cmartin', follow);
    await press(page, 'Envoyer en signature');
    for (let i = 0; i < 60; i++) {
      const state = ctl('state');
      const last = state.requests[state.requests.length - 1];
      if (last && last.state !== 'pending') break;
      await page.waitForTimeout(500);
    }
    await page.waitForTimeout(1500);
    return ctl('state');
  };
  const statusOf = (state, email, index = 0) => (state.requests[index].recipients.find((r) => r.email === email) || {}).status;

  // ------------------------------------------------------------------------------------------
  section = 'A. Relecture';
  ctl('reset', '0');
  let state = await send();
  check('A1 envoi par la page : une demande envoyée à quatre signataires, établissement à part',
    state.requests.length === 1 && state.requests[0].state === 'sent' && state.requests[0].recipients.length === 4
      && !statusOf(state, MAILS.establishment), JSON.stringify(state.requests));
  let reminder = ctl('reminder').text;
  check('A2 rappel à l\'étudiant : « l\'établissement signe en dernier »', reminder.includes('signe en dernier'), reminder);

  ctl('sign', MAILS.student);
  let before = ctl('state').reads;
  state = ctl('sync');
  check('A3 tâche planifiée, demande lue à l\'instant : aucune lecture', state.reads === before, `${before} → ${state.reads}`);
  ctl('age', String(3 * HOUR));
  state = ctl('sync');
  check('A4 tâche planifiée, demande lue il y a 3 h : aucune lecture (ancien délai : 2 h)',
    state.reads === before && statusOf(state, MAILS.student) !== 'COMPLETED', `${before} → ${state.reads}`);
  ctl('age', String(23 * HOUR));
  state = ctl('sync');
  check('A5 tâche planifiée, demande lue il y a 23 h : aucune lecture', state.reads === before, `${before} → ${state.reads}`);
  ctl('age', String(25 * HOUR));
  state = ctl('sync');
  check('A6 tâche planifiée, demande lue il y a 25 h : une lecture, signature de l\'étudiant connue',
    state.reads === before + 1 && statusOf(state, MAILS.student) === 'COMPLETED', `${before} → ${state.reads}`);

  ctl('sign', MAILS.tutor);
  ctl('age', String(5 * MIN));
  before = ctl('state').reads;
  let view = await open('cmartin', follow);
  state = ctl('state');
  check('A7 page de la DEVE, demande lue il y a 5 min : aucune lecture',
    state.reads === before && statusOf(state, MAILS.tutor) !== 'COMPLETED', `${before} → ${state.reads}`);
  ctl('age', String(11 * MIN));
  view = await open('cmartin', follow);
  state = ctl('state');
  const tutorRow = view.content.split('\n').find((line) => line.includes('s.garnier@')) || '';
  check('A8 page de la DEVE, demande lue il y a 11 min : une lecture, signature affichée dès ce chargement',
    state.reads === before + 1 && tutorRow.includes('A signé'), `${before} → ${state.reads} ; ${tutorRow}`);

  ctl('sign', MAILS.host);
  before = state.reads;
  await press(view.page, 'Actualiser');
  state = ctl('state');
  check('A9 bouton « Actualiser », demande lue à l\'instant : une lecture immédiate',
    state.reads === before + 1 && statusOf(state, MAILS.host) === 'COMPLETED', `${before} → ${state.reads}`);

  const token = state.requests[0].token;
  for (const [label, user, url] of [
    ['A10 page de l\'étudiant', 'cleroy', follow],
    ['A11 page de l\'enseignant référent', 'pdurand', follow],
    ['A12 page du maître de stage (jeton, sans compte)', null, `/mod/stage/signvet_status.php?token=${token}`],
  ]) {
    ctl('age', String(11 * MIN));
    before = ctl('state').reads;
    view = await open(user, url);
    const first = ctl('state').reads;
    await open(user, url);
    const second = ctl('state').reads;
    check(`${label} : une lecture à l'ouverture, aucune au rechargement`,
      first === before + 1 && second === first && view.content.includes('Camille'), `${before} → ${first} → ${second}`);
  }

  ctl('age', String(11 * MIN));
  before = ctl('state').reads;
  view = await open('tpetit', follow, true);
  state = ctl('state');
  check('A13 autre étudiant : accès refusé, aucune lecture',
    state.reads === before && !view.content.includes('Signataires') && view.content.includes('nopermissions'),
    `${before} → ${state.reads}`);
  view = await open(null, `/mod/stage/signvet_status.php?token=${'e'.repeat(64)}`);
  check('A14 jeton inconnu : rien d\'affiché, aucune lecture', ctl('state').reads === before && !view.content.includes('Camille'));

  ctl('fail', '503');
  ctl('age', String(11 * MIN));
  before = ctl('state').reads;
  view = await open('cmartin', follow);
  const failed = ctl('state');
  await open('cmartin', follow);
  state = ctl('state');
  check('A15 service en panne : la page s\'affiche avec l\'état connu, et ne réinterroge pas au rechargement',
    view.status === 200 && view.content.includes('Signataires') && failed.reads === before + 1 && state.reads === failed.reads
      && state.requests[0].state === 'sent', `HTTP ${view.status} ; ${before} → ${failed.reads} → ${state.reads}`);

  ctl('sign', MAILS.referent);
  ctl('age', String(11 * MIN));
  view = await open('cmartin', follow);
  state = ctl('state');
  check('A16 dernière signature des parties vue à l\'ouverture de la page : l\'étape 2 part à l\'établissement seul',
    state.requests.length === 2 && state.requests[0].state === 'completed' && state.requests[1].state === 'sent'
      && state.requests[1].phase === 2 && state.requests[1].recipients.length === 1
      && state.requests[1].recipients[0].email === MAILS.establishment && !state.signed, JSON.stringify(state.requests));
  ctl('sign', 'all');
  view = await open('cmartin', follow);
  await press(view.page, 'Actualiser');
  state = ctl('state');
  check('A17 signature de l\'établissement : convention signée (circuit en deux étapes inchangé)',
    state.signed && state.requests[1].state === 'completed' && state.transactions === 2, JSON.stringify(state.requests));

  // ------------------------------------------------------------------------------------------
  section = 'B. Tous en même temps';
  ctl('reset', '0');
  view = await open('cmartin', follow);
  let row = view.content.split('\n').find((line) => line.includes('claire.martin@')) || '';
  check('B1 réglage décoché, avant envoi : l\'établissement « Signera en dernier »',
    row.includes('Signera en dernier') && view.content.includes('sollicité en dernier'), row);

  const admin = await open('admin', '/admin/settings.php?section=modsettingstage');
  const box = admin.page.locator('#id_s_mod_stage_signvetsimultaneous');
  const present = (await box.count()) === 1 && admin.content.includes('Solliciter tous les signataires en même temps');
  if (present) {
    await box.check();
    await shot(admin.page, 'reglage', '#admin-signvetsimultaneous');
    await Promise.all([admin.page.waitForNavigation(), admin.page.locator('form#adminsettings button[type=submit]').first().click()]);
  }
  view = await open('cmartin', follow);
  row = view.content.split('\n').find((line) => line.includes('claire.martin@')) || '';
  check('B2 réglage coché par l\'administrateur dans les réglages du module : la page d\'envoi l\'annonce',
    present && row.includes('À solliciter') && !row.includes('Signera en dernier') && view.content.includes('en même temps'), row);

  state = await send();
  check('B3 envoi : une seule demande, cinq signataires dont l\'établissement',
    state.requests.length === 1 && state.transactions === 1 && state.requests[0].state === 'sent'
      && state.requests[0].recipients.length === 5 && statusOf(state, MAILS.establishment) === 'REQUESTED',
    JSON.stringify(state.requests));
  view = await open('cmartin', follow);
  await shot(view.page, 'suivi-tous-en-meme-temps', '#region-main');
  check('B4 page de suivi : pas de « En attente des autres signatures », ordre libre annoncé',
    !view.content.includes('En attente des autres signatures') && view.content.includes('en même temps'));
  reminder = ctl('reminder').text;
  check('B5 rappel à l\'étudiant : plus de « l\'établissement signe en dernier »',
    !reminder.includes('signe en dernier') && reminder.includes('signature électronique'), reminder);

  ctl('sign', MAILS.establishment);
  await press(view.page, 'Actualiser');
  state = ctl('state');
  check('B6 l\'établissement signe le premier : sa signature est enregistrée, la demande reste en cours',
    statusOf(state, MAILS.establishment) === 'COMPLETED' && state.requests[0].state === 'sent' && !state.signed);
  view = await open('cleroy', follow);
  check('B7 page de l\'étudiant : cinq signataires, convention en cours de signature',
    view.content.includes('en cours de signature') && view.content.includes('Claire Martin') && !view.content.includes('@'));

  ctl('simultaneous', '0');
  ctl('sign', 'all');
  ctl('age', String(11 * MIN));
  view = await open(null, `/mod/stage/signvet_status.php?token=${state.requests[0].token}`);
  state = ctl('state');
  check('B8 réglage décoché en cours de route, tous ont signé : convention signée sans étape 2',
    state.signed && state.requests.length === 1 && state.requests[0].state === 'completed' && state.transactions === 1,
    JSON.stringify(state.requests));
  check('B9 page du maître de stage : « signée par toutes les parties » dès l\'ouverture',
    view.content.includes('signée par toutes les parties'), view.content.slice(0, 300));
  view = await open('cmartin', follow);
  check('B10 page de la DEVE : convention signée, pas de renvoi « à l\'établissement seulement »',
    view.content.includes('signée') && !view.content.includes('établissement seulement'));

  ctl('reset', '1', MAILS.referent);
  state = await send();
  const merged = state.requests[0].recipients.find((r) => r.email === MAILS.referent) || { roles: [] };
  check('B11 établissement et enseignant référent à la même adresse : un seul signataire aux deux qualités',
    state.requests[0].recipients.length === 4 && merged.roles.includes('referent') && merged.roles.includes('establishment'),
    JSON.stringify(state.requests[0].recipients));
  ctl('sign', 'all');
  view = await open('cmartin', follow);
  await press(view.page, 'Actualiser');
  state = ctl('state');
  check('B12 ... et la convention est signée quand tous ont signé', state.signed && state.requests.length === 1);

  ctl('reset', '1');
  state = await send();
  ctl('sign', MAILS.student);
  ctl('refuse', MAILS.establishment, 'Dates à revoir');
  view = await open('cmartin', follow);
  const after = await press(view.page, 'Actualiser');
  state = ctl('state');
  view = await open('cmartin', follow);
  check('B13 refus de l\'établissement : demande refusée, seul un nouvel envoi à tous est proposé',
    state.requests[0].state === 'refused' && !state.signed && view.content.includes('Envoyer en signature')
      && !view.content.includes('établissement seulement') && view.content.includes('Dates à revoir'),
    state.requests[0].state + ' ; ' + after.slice(0, 200));

  ctl('simultaneous', '0');
  state = await send();
  const last = state.requests[state.requests.length - 1];
  check('B14 réglage décoché : le nouvel envoi reprend le circuit en deux étapes',
    last.state === 'sent' && last.recipients.length === 4 && !last.recipients.some((r) => r.roles.includes('establishment')),
    JSON.stringify(last));

  await browser.close();
  const failures = results.filter((r) => !r.ok).length;
  const lines = [`# Banc d'essai Sign.vet — ${results.length - failures} réussis sur ${results.length}`, ''];
  for (const r of results) lines.push(`- ${r.ok ? 'OK' : 'ÉCHEC'} — ${r.section} — ${r.label}${r.ok || !r.detail ? '' : ' : ' + r.detail}`);
  fs.mkdirSync(path.join(__dirname, 'out'), { recursive: true });
  fs.writeFileSync(path.join(__dirname, 'out', 'results.md'), lines.join('\n') + '\n');
  console.log(`\n${results.length - failures} réussis sur ${results.length}`);
  process.exit(failures ? 1 : 0);
})().catch((e) => { console.error(e); process.exit(2); });
