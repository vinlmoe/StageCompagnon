// Outils communs des tests de bout en bout : navigateur, comptes, étapes, contrôles de page,
// accès en lecture à la base et tâches en ligne de commande.
const { chromium } = require('playwright');
const { execFileSync } = require('child_process');
const fs = require('fs');
const path = require('path');

const BASE = process.env.MOODLE_URL || 'http://localhost:8080';
// Répertoire du site de test (code Moodle dans moodle-e2e/, sauvegardes, moodledata) : voir README.md.
if (!process.env.E2E_MT) {
  throw new Error('Définir E2E_MT, répertoire du site de test (voir README.md).');
}
const MT = process.env.E2E_MT;
const MOODLE = MT + '/moodle-e2e';
const HERE = __dirname;
const OUT = path.join(HERE, 'out');
fs.mkdirSync(path.join(OUT, 'shots'), { recursive: true });
fs.mkdirSync(path.join(OUT, 'files'), { recursive: true });

// Mots de passe des jeux de données.
const STAGE_USERS = ['cmartin', 'pdurand', 'jbernard', 'cleroy', 'efournier', 'hroux', 'lgirard', 'lmoreau', 'mbonnet',
  'nlambert', 'tpetit', 'adubois', 'ilefevre', 'smercier'];
function password(user) {
  if (user === 'admin') return 'Admin1234!';
  return STAGE_USERS.includes(user) ? 'Demo-2026!' : 'Test1234!';
}

// ---------------------------------------------------------------- base et CLI
function sql(query) {
  const out = execFileSync('psql', ['-U', 'moodle', '-h', 'localhost', '-d', 'mt_e2e', '-At', '-F', '\t', '-c', query],
    { env: { ...process.env, PGPASSWORD: 'moodle' }, encoding: 'utf8' });
  return out.split('\n').filter((l) => l !== '').map((l) => l.split('\t'));
}
function sqlval(query) {
  const r = sql(query);
  return r.length ? r[0][0] : null;
}
function php(args, opts = {}) {
  return execFileSync('php', args, { cwd: MOODLE, encoding: 'utf8', timeout: 300000, ...opts });
}
function scheduled(task) {
  return php(['admin/cli/scheduled_task.php', '--execute=' + task]);
}
function adhoc() {
  return php(['admin/cli/adhoc_task.php', '--execute']);
}
// Exécute un petit script PHP avec Moodle chargé (lecture ou action documentée par le test).
function phpscript(code) {
  const file = path.join(OUT, 'tmp-' + process.pid + '.php');
  fs.writeFileSync(file, "<?php\ndefine('CLI_SCRIPT', true);\nrequire('" + MOODLE + "/config.php');\n" + code);
  try {
    return php([file]);
  } finally {
    fs.unlinkSync(file);
  }
}

// ---------------------------------------------------------------- PDF minimal
function makePdf(name, text) {
  text = (text || name).replace(/[()\\]/g, '');
  const objs = [];
  objs.push('<< /Type /Catalog /Pages 2 0 R >>');
  objs.push('<< /Type /Pages /Kids [3 0 R] /Count 1 >>');
  objs.push('<< /Type /Page /Parent 2 0 R /MediaBox [0 0 595 842] /Contents 4 0 R /Resources << /Font << /F1 5 0 R >> >> >>');
  const stream = `BT /F1 18 Tf 72 760 Td (${text}) Tj ET`;
  objs.push(`<< /Length ${stream.length} >>\nstream\n${stream}\nendstream`);
  objs.push('<< /Type /Font /Subtype /Type1 /BaseFont /Helvetica >>');
  let body = '%PDF-1.4\n';
  const offsets = [];
  objs.forEach((o, i) => {
    offsets.push(body.length);
    body += `${i + 1} 0 obj\n${o}\nendobj\n`;
  });
  const xref = body.length;
  body += `xref\n0 ${objs.length + 1}\n0000000000 65535 f \n`;
  for (const off of offsets) body += String(off).padStart(10, '0') + ' 00000 n \n';
  body += `trailer\n<< /Size ${objs.length + 1} /Root 1 0 R >>\nstartxref\n${xref}\n%%EOF\n`;
  const file = path.join(OUT, 'files', name.replace(/[^a-z0-9_.-]/gi, '_') + '.pdf');
  fs.writeFileSync(file, body);
  return file;
}

// ---------------------------------------------------------------- navigateur
let browser = null;
const sessions = {};
let current = null; // Étape en cours : les problèmes de page lui sont rattachés.

function note(problem) {
  if (current && !current.problems.includes(problem)) current.problems.push(problem);
}

function watch(page) {
  page.on('pageerror', (e) => note('Erreur JavaScript : ' + String(e.message).split('\n')[0].slice(0, 300)));
  page.on('response', (r) => {
    try {
      if (r.request().isNavigationRequest() && r.frame() === page.mainFrame() && r.status() >= 500) {
        // Une page d'erreur de Moodle (exception) répond 500 : attendue lors d'un contrôle d'accès.
        if (!(current && current.expectError)) note('HTTP ' + r.status() + ' ' + r.url().replace(BASE, ''));
      }
    } catch (e) { /* page fermée */ }
  });
  page.on('load', () => checkPage(page).catch(() => {}));
}

// Avertissements PHP et messages de débogage affichés (mêmes motifs que shots.js de ThesisManager).
async function checkPage(page) {
  const found = await page.evaluate(() => {
    const out = [];
    for (const el of document.querySelectorAll('.debuggingmessage, .notifytiny')) {
      out.push(el.textContent.replace(/\s+/g, ' ').trim());
    }
    if (document.querySelector('body#page-site-error')) {
      const box = document.querySelector('.errorbox, #region-main, body');
      out.push('ERRORPAGE ' + box.innerText.replace(/\s+/g, ' ').trim());
    }
    const text = document.body ? document.body.innerText : '';
    for (const m of text.match(/(Coding error detected|Exception - |Fatal error|Warning: |Notice: |Deprecated: )[^\n]*/g) || []) {
      out.push(m);
    }
    return out;
  });
  for (const f of found) {
    const errorpage = f.startsWith('ERRORPAGE ') || /^Exception - /.test(f);
    // Page d'erreur attendue (contrôle d'accès) : seule une erreur PHP y est un problème.
    if (errorpage && current && current.expectError) continue;
    note((errorpage ? 'Page d\'erreur Moodle sur ' : 'Message PHP/débogage sur ') + page.url().replace(BASE, '') + ' : ' + f.replace(/^ERRORPAGE /, '').slice(0, 400));
  }
}

async function start() {
  browser = await chromium.launch();
}
async function stop() {
  if (browser) await browser.close();
  browser = null;
  for (const k of Object.keys(sessions)) delete sessions[k];
}

async function newPage() {
  const ctx = await browser.newContext({ viewport: { width: 1280, height: 900 }, locale: 'fr-FR', acceptDownloads: true });
  const page = await ctx.newPage();
  page.setDefaultTimeout(20000);
  // Confirmations du navigateur (window.confirm) : l'utilisateur clique « OK ». Le texte est gardé
  // pour vérification.
  page.on('dialog', (d) => { page.lastDialog = d.message(); d.accept().catch(() => {}); });
  watch(page);
  return page;
}

// Page connectée sous le compte donné (une session par compte, réutilisée).
async function as(user) {
  if (sessions[user]) return sessions[user];
  const page = await newPage();
  if (user === null) return page;
  for (let attempt = 0; attempt < 4; attempt++) {
    await page.goto(BASE + '/login/index.php');
    if (!(await page.locator('#username').count())) break;
    await page.fill('#username', user);
    await page.fill('#password', password(user));
    await Promise.all([page.waitForNavigation(), page.click('#loginbtn')]);
    if (!page.url().includes('/login/')) break;
  }
  if (page.url().includes('/login/')) throw new Error('Connexion impossible : ' + user);
  sessions[user] = page;
  return page;
}
async function anonymous() {
  return newPage();
}

async function go(page, p) {
  const resp = await page.goto(p.startsWith('http') ? p : BASE + p);
  await page.waitForLoadState('load');
  return resp;
}

async function text(page, selector = 'body') {
  return (await page.locator(selector).first().innerText()).replace(/[ \t  ]+/g, ' ');
}

// Vérifie qu'un texte (chaîne ou expression) est visible dans la page.
async function expectText(page, pattern, selector = '#region-main, [role="main"], body') {
  const t = await text(page, selector);
  const ok = pattern instanceof RegExp ? pattern.test(t) : t.includes(pattern);
  if (!ok) {
    throw new Error(`Texte attendu absent : ${pattern} (page ${page.url().replace(BASE, '')})`);
  }
}
async function expectNoText(page, pattern, selector = '#region-main, [role="main"], body') {
  const t = await text(page, selector);
  const ok = pattern instanceof RegExp ? pattern.test(t) : t.includes(pattern);
  if (ok) throw new Error(`Texte inattendu présent : ${pattern} (page ${page.url().replace(BASE, '')})`);
}

// Page refusée : message d'erreur de Moodle, redirection vers la connexion ou code HTTP d'erreur.
async function expectDenied(page, url) {
  if (current) current.expectError = true;
  const resp = await page.goto(BASE + url);
  const status = resp ? resp.status() : 0;
  const t = await text(page);
  const denied = status >= 400 || /errorcode|Sorry, but you do not currently have permissions|nopermission|pas les permissions|Vous n'avez pas|n'avez pas la permission|Accès refusé|Access denied|Invalid|non valide|invalide|introuvable|plus valide|n'est pas valide|pas \(ou plus\) valide|expiré|Can't find data record|Impossible de trouver|not allowed|n'êtes pas autorisé|requiremodintro|You cannot|Vous ne pouvez pas/i.test(t)
    || page.url().includes('/login/');
  if (!denied) throw new Error(`Page accessible alors qu'elle devrait être refusée : ${url} (HTTP ${status}) : ${t.slice(0, 300)}`);
  if (/Coding error|dml_|Database error|Erreur de lecture de la base|Stack trace|Exception - /.test(t)) {
    throw new Error(`Refus par une erreur technique plutôt qu'un contrôle d'accès : ${url} : ${t.slice(0, 400)}`);
  }
  const box = page.locator('.errorbox, .alert-danger, #notice, .box.errorbox');
  const msg = ((await box.count()) ? await box.first().innerText().catch(() => '') : '') || t.slice(0, 200);
  return `Refusée (HTTP ${status}) : ${msg.replace(/\s+/g, ' ').slice(0, 200)}`;
}

// Clic qui déclenche une navigation.
async function clickNav(page, locator) {
  const loc = typeof locator === 'string' ? page.locator(locator).first() : locator;
  await Promise.all([page.waitForNavigation({ timeout: 60000 }), loc.click()]);
  await page.waitForLoadState('load');
}

// Téléchargement déclenché par un clic, ou par une URL : renvoie {name, size, head}.
async function download(page, trigger) {
  const [dl] = await Promise.all([
    page.waitForEvent('download', { timeout: 60000 }),
    typeof trigger === 'string' ? page.evaluate((u) => { const a = document.createElement('a'); a.href = u; document.body.appendChild(a); a.click(); }, trigger.startsWith('http') ? trigger : BASE + trigger) : trigger.click(),
  ]);
  const file = path.join(OUT, 'files', Date.now() + '-' + dl.suggestedFilename());
  await dl.saveAs(file);
  const buf = fs.readFileSync(file);
  return { name: dl.suggestedFilename(), size: buf.length, head: buf.slice(0, 8).toString('latin1'), file, buf };
}

// Requête HTTP avec les cookies de la page (pour un fichier servi en ligne, PDF par exemple).
async function fetchAs(page, url) {
  const r = await page.context().request.get(url.startsWith('http') ? url : BASE + url);
  const buf = await r.body();
  return { status: r.status(), type: r.headers()['content-type'] || '', size: buf.length, head: buf.slice(0, 8).toString('latin1'), buf,
    disposition: r.headers()['content-disposition'] || '' };
}

// Remplit un sélecteur de fichiers Moodle (filemanager / filepicker) par le dépôt « Déposer un fichier ».
async function uploadFile(page, fieldName, file) {
  const fm = page.locator(`input[name="${fieldName}"]`).locator('xpath=ancestor::div[contains(@class,"fitem")][1]');
  await fm.locator('.fp-btn-add a, a[title="Ajouter..."], a[title="Add..."], .dndupload-arrow, input.fp-btn-choose').first().click();
  const dialog = page.locator('.file-picker.fp-generallayout:visible, .moodle-dialogue-base:visible .file-picker').first();
  await dialog.waitFor();
  // Onglet « Déposer un fichier ».
  const tab = dialog.locator('.fp-repo-area .fp-repo .fp-repo-name', { hasText: /Upload a file|Déposer un fichier|Téléverser/ });
  if (await tab.count()) await tab.first().click();
  // Le formulaire « Déposer un fichier » se charge après le clic sur l'onglet : on attend son champ
  // visible, puis on réessaie une fois si le sélecteur répond « Aucun fichier joint ».
  for (let attempt = 0; attempt < 3; attempt++) {
    const input = dialog.locator('.fp-upload-form input[type=file], input[type=file][name=repo_upload_file]').first();
    await input.waitFor({ state: 'attached' });
    await dialog.locator('.fp-upload-btn').first().waitFor({ state: 'visible' });
    await input.setInputFiles(file);
    await page.waitForTimeout(300);
    await dialog.locator('.fp-upload-btn').first().click();
    const err = page.locator('.moodle-dialogue-base:visible .moodle-dialogue-confirm, .moodle-dialogue-base:visible .moodle-exception, .moodle-dialogue-base:visible button:has-text("OK")');
    const done = page.locator(`input[name="${fieldName}"]`).locator('xpath=ancestor::div[contains(@class,"fitem")][1]').locator('.fp-file, .filepicker-filename a, .fp-filename').first();
    const r = await Promise.race([
      done.waitFor({ timeout: 20000 }).then(() => 'ok', () => 'timeout'),
      err.first().waitFor({ timeout: 20000 }).then(() => 'err', () => 'timeout'),
    ]);
    if (r === 'ok') return;
    if (r === 'err') {
      await page.locator('.moodle-dialogue-base:visible button:has-text("OK")').first().click().catch(() => {});
      await page.waitForTimeout(500);
      continue;
    }
    break;
  }
  await page.locator(`input[name="${fieldName}"]`).locator('xpath=ancestor::div[contains(@class,"fitem")][1]')
    .locator('.fp-file, .filepicker-filename a, .fp-filename').first().waitFor({ timeout: 20000 });
}

// Saisie d'une date Moodle (sélecteurs jour/mois/année[/heure/minute]).
async function setDate(page, name, d, withTime = false) {
  const sel = (k) => page.locator(`select[name="${name}[${k}]"]`);
  const en = page.locator(`input[name="${name}[enabled]"]`);
  if (await en.count() && !(await en.isChecked())) await en.check();
  // Jour d'abord ramené au 1er : un 29, 30 ou 31 hérité ferait déborder un mois plus court.
  await sel('day').selectOption('1');
  await sel('year').selectOption(String(d.getFullYear()));
  await sel('month').selectOption(String(d.getMonth() + 1));
  await sel('day').selectOption(String(d.getDate()));
  if (withTime) {
    await sel('hour').selectOption(String(d.getHours()));
    const m = d.getMinutes();
    const opts = await sel('minute').locator('option').evaluateAll((os) => os.map((o) => o.value));
    await sel('minute').selectOption(opts.includes(String(m)) ? String(m) : opts[0]);
  }
}

// Déplie toutes les sections repliées d'un formulaire Moodle.
async function expandAll(page) {
  await page.evaluate(() => document.querySelectorAll('fieldset.collapsible.collapsed .fheader, fieldset.collapsed a.fheader, a.fheader.collapsed')
    .forEach((a) => a.click()));
  await page.waitForTimeout(300);
}

async function shot(page, name) {
  const file = path.join(OUT, 'shots', name.replace(/[^a-z0-9_.-]/gi, '_') + '.png');
  try {
    await page.screenshot({ path: file, fullPage: true });
    return file;
  } catch (e) {
    return null;
  }
}

// ---------------------------------------------------------------- étapes et processus
class Process {
  constructor(def) {
    this.id = def.id;
    this.title = def.title;
    this.steps = [];
    this.aborted = false;
    this.lastPage = null;
  }

  // Étape : acteur, action, vérification attendue. La fonction reçoit l'étape et renvoie
  // éventuellement un texte d'observation. Une étape « soft » n'interrompt pas le processus.
  async step(actor, action, expected, fn, opts = {}) {
    const st = { actor, action, expected, status: 'OK', error: '', observed: '', problems: [], screenshot: null, url: '' };
    this.steps.push(st);
    if (this.aborted && !opts.always) {
      st.status = 'NON JOUÉ';
      st.error = 'Étape précédente en échec';
      return null;
    }
    current = st;
    const t0 = Date.now();
    let result = null;
    try {
      result = await fn(st);
      if (typeof result === 'string') st.observed = result;
      // Laisse aux contrôles de page (événement load) le temps de finir.
      await new Promise((r) => setTimeout(r, 150));
      if (st.problems.length) throw new Error('Avertissements PHP/débogage relevés dans la page');
    } catch (e) {
      st.status = 'ÉCHEC';
      st.error = String(e && e.message || e).split('\n').slice(0, 6).join(' | ').slice(0, 1500);
      const page = st.page || this.lastPage;
      if (page) {
        try { st.url = page.url().replace(BASE, ''); } catch (x) { /* fermé */ }
        st.screenshot = await shot(page, `${this.id}-${this.steps.length}`);
      }
      if (!opts.soft) this.aborted = true;
    }
    if (st.page) {
      this.lastPage = st.page;
      try { if (!st.url) st.url = st.page.url().replace(BASE, ''); } catch (x) { /* fermé */ }
    }
    delete st.page;
    st.ms = Date.now() - t0;
    current = null;
    console.log(`  [${st.status}] ${actor} — ${action}${st.error ? ' : ' + st.error : ''}`);
    return result;
  }

  // Page de l'acteur, rattachée à l'étape en cours (capture d'écran en cas d'échec).
  async page(st, user) {
    const p = user === null ? await anonymous() : await as(user);
    st.page = p;
    return p;
  }
}

// Texte de toutes les feuilles et chaînes partagées d'un classeur XLSX.
function xlsxText(file) {
  return execFileSync('sh', ['-c', 'unzip -p "$1" "xl/sharedStrings.xml" "xl/worksheets/*.xml" 2>/dev/null || true', 'x', file]).toString();
}

module.exports = {
  expandAll, xlsxText, BASE, MT, MOODLE, OUT, sql, sqlval, php, phpscript, scheduled, adhoc, makePdf, start, stop, as, anonymous, go, text,
  expectText, expectNoText, expectDenied, clickNav, download, fetchAs, uploadFile, setDate, shot, Process, checkPage,
};
