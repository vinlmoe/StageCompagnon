// Outils propres à mod_stage : identifiants du jeu de données et formulaires répétés.
const L = require('./lib');

const CM2030 = 3;
const CM2031 = 4;
const CMSYNTH = 5;
const THEMES = { libre: 1, compagnie: 2, production: 3, equine: 4, sante: 5 };

const uid = (username) => Number(L.sqlval(`SELECT id FROM mdl_user WHERE username='${username}'`));
const lastEntry = (username, structure) => Number(L.sqlval(
  `SELECT MAX(e.id) FROM mdl_stage_entry e JOIN mdl_user u ON u.id=e.userid WHERE u.username='${username}' AND e.structure='${structure.replace(/'/g, "''")}'`));
const entry = (id) => {
  const r = L.sql(`SELECT status, conventionstatus, structure, retainedduration, COALESCE(tutortoken,'') FROM mdl_stage_entry WHERE id=${id}`)[0];
  return r ? { status: Number(r[0]), conventionstatus: Number(r[1]), structure: r[2], retained: r[3], token: r[4] } : null;
};

async function selectDate(page, prefix, d) {
  await page.selectOption(`select[name="${prefix}[day]"]`, '1');
  await page.selectOption(`select[name="${prefix}[year]"]`, String(d.getFullYear()));
  await page.selectOption(`select[name="${prefix}[month]"]`, String(d.getMonth() + 1));
  await page.selectOption(`select[name="${prefix}[day]"]`, String(d.getDate()));
}

// Formulaire de demande de convention de l'étudiant (student_register.php) ou de la DEVE
// (convention_request.php) : renseigne tous les champs obligatoires.
async function fillRequest(page, o) {
  const has = async (sel) => (await page.locator(sel).count()) > 0;
  // Sections repliées : tout déplier.
  const expand = page.locator('a.collapseexpand:not(.collapse-all)');
  if (await expand.count() && /Tout déplier|Expand all/.test(await expand.first().innerText())) await expand.first().click();
  if (o.theme && await has('select[name=themeid]')) await page.selectOption('select[name=themeid]', String(o.theme));
  if (o.year && await has('select[name=studyyear]')) await page.selectOption('select[name=studyyear]', String(o.year));
  if (o.structure !== undefined && await has('input[name=structure]')) await page.fill('input[name=structure]', o.structure);
  if (await has('input[name=declaredduration]')) await page.fill('input[name=declaredduration]', String(o.duration || 10));
  if (o.start && await has('select[name="perioddatestart[0][day]"]')) {
    await selectDate(page, 'perioddatestart[0]', o.start);
    await selectDate(page, 'perioddateend[0]', o.end);
  }
  if (await has('select[name="studentbirthdate[day]"]')) await selectDate(page, 'studentbirthdate', new Date(2003, 4, 12));
  const fields = {
    studentaddress: '12 rue des Lilas, 69007 Lyon', studentphone: '0600000001', hostaddress: o.hostaddress || '4 place du Marché, 69002 Lyon',
    hostrepresentative: 'Dr Paul Roux', hostrepresentativetitle: 'Directeur', hostservice: 'Clinique', hostphone: '0400000002',
    hostemail: 'clinique@example.com', tutorname: o.tutorname || 'Dr Marie Petit', tutorfunction: 'Vétérinaire',
    tutorphone: '0400000003', tutoremail: o.tutoremail || 'tuteur-e2e@example.com', gratificationamount: '0',
  };
  for (const [k, v] of Object.entries(fields)) {
    const loc = page.locator(`input[name=${k}]`);
    if (await loc.count() && await loc.isEditable() && !(await loc.inputValue())) await loc.fill(v);
  }
  // Check-list des prérequis (thématique choisie) : tout cocher.
  for (const cb of await page.locator('input[type=checkbox][name^=checklistitem_]:visible').all()) await cb.check();
  // Questionnaire de demande de la thématique choisie.
  const t = o.theme || Number(await page.locator('input[name=themeid], select[name=themeid]').first().inputValue());
  const q = (n) => page.locator(`[name="rq_${t}_${n}"], [name="rq_${t}_${n}[]"]`);
  if (await q(20).count()) {
    await page.selectOption(`select[name="rq_${t}_20"]`, 'Non');
    await page.selectOption(`select[name="rq_${t}_21[]"]`, ['Consultations']);
    await page.selectOption(`select[name="rq_${t}_22"]`, 'yes');
    await page.selectOption(`select[name="rq_${t}_23"]`, '4');
    await page.fill(`input[name="rq_${t}_24"]`, '10');
    const en = page.locator(`input[name="rq_${t}_25[enabled]"]`);
    if (await en.count()) await en.check();
    await page.fill(`input[name="rq_${t}_26"]`, 'Lyon');
  }
}

module.exports = { CM2030, CM2031, CMSYNTH, THEMES, uid, lastEntry, entry, fillRequest, selectDate };

// Répond à toutes les questions d'un questionnaire (champs q_<id>) contenu dans « scope ».
async function answerQuestions(page, scope = 'body', text = 'Réponse e2e : stage formateur.') {
  const root = page.locator(scope).first();
  const radios = await root.locator('input[type=radio][name^=q_]').evaluateAll((els) => [...new Set(els.map((e) => e.name))]);
  for (const n of radios) {
    const opts = root.locator(`input[type=radio][name="${n}"]`);
    const c = await opts.count();
    await opts.nth(c >= 4 ? 3 : 0).check();
  }
  const boxes = await root.locator('input[type=checkbox][name^=q_]').evaluateAll((els) => [...new Set(els.map((e) => e.name))]);
  for (const n of boxes) await root.locator(`input[type=checkbox][name="${n}"]`).first().check();
  for (const t of await root.locator('textarea[name^=q_]').all()) await t.fill(text);
  for (const t of await root.locator('input[type=number][name^=q_], input[type=text][name^=q_]').all()) await t.fill('12');
  for (const s of await root.locator('select[name^=q_]').all()) {
    const v = await s.locator('option').evaluateAll((os) => os.map((o) => o.value).filter((x) => x !== ''));
    if (v.length) await s.selectOption(v[0]);
  }
}
module.exports.answerQuestions = answerQuestions;
