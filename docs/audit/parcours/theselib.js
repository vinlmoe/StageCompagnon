// Outils propres à mod_these : identifiants du jeu de données (seed.php) et gestes répétés.
const L = require('./lib');

const CM = 1;
const SYNTH = 2;
// Identifiants des dossiers produits par seed.php (ids.json).
const IDS = { hugo: 1, nathan: 2, ines: 3, jules: 4, lucas: 5, romain: 6, chloe: 7, arthur: 8, zoe: 9, manon: 10, lea: 11,
  camille: 12, clara: 13, theo: 14, sarah: 15, emilie: 16, alice: 17, pauline: 18, maxime: 19 };

const STATUS = { DRAFT: 0, SUBJECT_SUBMITTED: 10, SUBJECT_RETURNED: 15, SUBJECT_APPROVED: 20, SUBJECT_REGISTERED: 30, ACTIVE: 40,
  DEFENSE_SUBMITTED: 50, DEFENSE_RETURNED: 55, DEFENSE_APPROVED: 60, DEFENSE_VALIDATED: 70, CONFORM: 80, SCHEDULED: 90,
  CORRECTIONS: 92, CORRECTIONS_SUBMITTED: 94, CORRECTIONS_APPROVED: 96, CORRECTIONS_CONFORM: 98, CLOSED: 100, CANCELLED: -1 };

const dossier = (id) => {
  const r = L.sql(`SELECT status, COALESCE(devenumber,''), defensedate, COALESCE(libraryref,'') FROM mdl_these_dossier WHERE id=${id}`)[0];
  return r ? { status: Number(r[0]), devenumber: r[1], defensedate: Number(r[2] || 0), libraryref: r[3] } : null;
};
const dossierOf = (username) => Number(L.sqlval(`SELECT MAX(d.id) FROM mdl_these_dossier d JOIN mdl_user u ON u.id=d.userid WHERE u.username='${username}'`));
const url = (script, params = {}) => `/mod/these/${script}?` + new URLSearchParams({ id: CM, ...params });

// Signature : signature enregistrée si proposée, sinon un trait sur le bloc de signature ;
// puis la certification.
async function sign(page, scope = 'body') {
  const root = page.locator(scope).first();
  const saved = root.locator('input[type=checkbox][name=usesavedsignature]');
  if (await saved.count() && await saved.isVisible()) {
    if (!(await saved.isChecked())) await saved.check();
  } else {
    const canvas = root.locator('canvas').first();
    await canvas.scrollIntoViewIfNeeded();
    const b = await canvas.boundingBox();
    await page.mouse.move(b.x + 20, b.y + b.height / 2);
    await page.mouse.down();
    for (let i = 1; i <= 12; i++) await page.mouse.move(b.x + 20 + i * 15, b.y + b.height / 2 + (i % 2 ? -15 : 15));
    await page.mouse.up();
    const data = await root.locator('input[name=signaturedata]').first().inputValue();
    if (!data.startsWith('data:image/png')) throw new Error('Signature non capturée');
  }
  const consent = root.locator('input[type=checkbox][name=signatureconsent]');
  if (await consent.count()) await consent.check();
}

// Commentaire de renvoi : le champ peut se trouver dans une section repliée.
async function fillRemark(page, text) {
  const f = page.locator('textarea[name=remark], textarea[name=comment], textarea[name=returnreason]').first();
  if (!(await f.isVisible())) {
    const hdr = page.locator('#id_remarkheader .fheader, a[href="#id_remarkheadercontainer"]').first();
    if (await hdr.count()) await hdr.click();
  }
  await f.fill(text);
}

module.exports = { CM, SYNTH, IDS, STATUS, dossier, dossierOf, url, sign, fillRemark };

// Signature sur place recueillie par la DEVE (Suivi des signatures > Signer sur place).
async function signOnSite(page, dossierid, slot) {
  await L.go(page, url('sign.php', { dossierid, slot }));
  await page.check('input[type=checkbox][name=identityverified]');
  await L.clickNav(page, '#id_submitbutton');
  await sign(page);
  await L.clickNav(page, page.locator('input[type=submit]:not([name=cancel])').first());
}

// Signature d'un agent DEVE depuis « Mes signatures » : coche les documents du dossier pour les
// emplacements donnés.
async function signMine(page, dossierid, slots) {
  await L.go(page, url('mysignatures.php'));
  const ids = L.sql(`SELECT id FROM mdl_these_signature WHERE dossierid=${dossierid} AND timesigned=0 AND slot IN (${slots.map((s) => `'${s}'`).join(',')})`).map((r) => r[0]);
  const boxes = page.locator(ids.map((s) => `input[type=checkbox][name=sig${s}]`).join(', ') || 'none');
  const n = await boxes.count();
  if (!n) throw new Error(`Aucun document à signer pour le dossier ${dossierid} (${slots.join(', ')}) dans « Mes signatures »`);
  for (const b of await boxes.all()) await b.check();
  await sign(page);
  await L.clickNav(page, page.getByRole('button', { name: 'Signer les documents' }));
  return n;
}
module.exports.signOnSite = signOnSite;
module.exports.signMine = signMine;

// Remplit le formulaire de dépôt de la soutenance (defense.php).
async function fillDefense(p, date, manuscript) {
  await L.expandAll(p);
  await L.setDate(p, 'proposeddate', date, true);
  if (manuscript) await L.uploadFile(p, 'manuscript', manuscript);
  const jury = [['0', '1'], ['2', '6'], ['3', '4']]; // Président Pr DUPONT, membres Dr CURIE et Dr COLIN.
  for (const [row, juror] of jury) {
    const role = p.locator(`select[name="juryrole[${row}]"]`);
    if (row !== '0' && await role.count()) await role.selectOption('member');
    const sel = p.locator(`select[name="jurorid[${row}]"]`);
    if (await sel.count()) await sel.selectOption(juror);
  }
  await L.setDate(p, 'bbirthdate', new Date(2001, 2, 14));
  const text = { bbirthplace: 'Lyon', bbirthdept: '69', bnationality: 'Française', bstreet: '3 rue Bourgelat', bpostcode: '69280',
    bcity: "Marcy-l'Étoile", bcountry: 'France', bphone: '0600000009', bpersonalemail: 'etudiant.perso@example.org', bnbpages: '98',
    bnbrefs: '64', q3: 'Laboratoire de bactériologie' };
  for (const [k, v] of Object.entries(text)) {
    const f = p.locator(`input[name=${k}]`);
    if (await f.count() && !(await f.inputValue())) await f.fill(v);
  }
  const titleen = p.locator('textarea[name=titleen]');
  if (await titleen.count() && !(await titleen.inputValue())) await titleen.fill('Thesis title in English');
  const concl = p.locator('textarea[name=conclusions]');
  if (!(await concl.inputValue())) await concl.fill("L'enquête montre une résistance fréquente aux céphalosporines.");
  for (const cb of await p.locator('input[type=checkbox][name^=grid_]').all()) await cb.check();
  await p.check('input[type=checkbox][name=gridconfirm]');
  const consent = p.locator('input[type=checkbox][name=bemailconsent]');
  if (await consent.count()) await consent.check();
  await p.selectOption('select[name=bdiffusion]', 'internet');
  await p.selectOption('select[name=q1]', 'Chat');
  await p.check('input[type=checkbox][name=q2_0]');
  await sign(p);
}

module.exports.fillDefense = fillDefense;

// Jeton de signature régénéré en CLI par la fonction qu'appelle « Envoyer le lien »
// (\mod_these\local\signaturetokens::request_signature, qui renvoie le jeton en clair).
function newSignatureToken(dossierid, slot) {
  const out = L.phpscript(`
require_once($CFG->dirroot . '/mod/these/locallib.php');
\\core\\session\\manager::set_user(get_admin());
$d = $DB->get_record('these_dossier', ['id' => ${Number(dossierid)}], '*', MUST_EXIST);
$these = $DB->get_record('these', ['id' => $d->theseid], '*', MUST_EXIST);
$cm = get_coursemodule_from_instance('these', $these->id);
echo 'TOKEN=' . \\mod_these\\local\\signaturetokens::request_signature($these, $cm, $d, '${slot}') . "\\n";`);
  const token = ((out.match(/TOKEN=(\w+)/) || [])[1]) || '';
  if (!token) throw new Error('Pas de jeton : ' + out.slice(-300));
  return token;
}

// Signature par le lien à jeton, dans une page sans compte.
async function signByToken(page, token) {
  await L.go(page, `/mod/these/sign.php?token=${token}`);
  await sign(page);
  await L.clickNav(page, page.locator('input[type=submit]:not([name=cancel])').first());
}
module.exports.newSignatureToken = newSignatureToken;
module.exports.signByToken = signByToken;
