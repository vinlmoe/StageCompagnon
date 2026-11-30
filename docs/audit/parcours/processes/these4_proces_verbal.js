// Thèses 4 : procès-verbal avec chaque décision (admis, corrections demandées, ajourné) et suites.
const L = require('../lib');
const T = require('../theselib');

async function transmit(p, id) {
  await L.go(p, T.url('documents.php', { dossierid: id }));
  const gen = p.getByRole('button', { name: /Générer les documents|Régénérer les documents/ });
  if (!(await p.locator('#region-main a[href*="pluginfile.php"]').count())) await L.clickNav(p, gen.first());
  await L.clickNav(p, p.getByRole('button', { name: /Transmettre au jury et à l'université/ }));
  if (T.dossier(id).status !== T.STATUS.SCHEDULED) throw new Error('Après transmission, statut ' + T.dossier(id).status);
}

async function recordMinutes(p, id, { result, mention, corrections }) {
  await L.go(p, T.url('minutes.php', { dossierid: id }));
  await L.expectNoText(p, 'Étape bloquée');
  await L.uploadFile(p, 'pv', L.makePdf(`pv-${id}`, 'Proces-verbal signe par le jury'));
  await p.selectOption('select[name=defenseresult]', String(result));
  if (mention) await p.selectOption('select[name=mention]', mention);
  if (corrections) {
    await p.check('input[type=checkbox][name=correctionsrequested]');
    await p.fill('textarea[name=correctionsnote]', corrections);
  }
  await L.clickNav(p, '#id_submitbutton');
}

// Signatures de l'université (CCEM, présidence) : scans des pièces revenues signées, déposés par
// la DEVE (« Ajouter un scan signé »), un par document, en cochant les signataires de l'université.
async function universityScans(p, id) {
  let n = 0;
  for (const doctype of ['agreement', 'signaletique', 'contract', 'conclusions']) {
    await L.go(p, T.url('scan.php', { dossierid: id }));
    await p.selectOption('select[name=doctype]', doctype);
    await p.waitForTimeout(300);
    const boxes = p.locator(`input[type=checkbox][name=sign_${doctype}_ccem]:visible, input[type=checkbox][name=sign_${doctype}_ucbl]:visible`);
    if (!(await boxes.count())) continue;
    for (const b of await boxes.all()) await b.check();
    await L.uploadFile(p, 'scan', L.makePdf(`scan-${doctype}-${id}`, `Scan ${doctype} signe par l universite`));
    await L.clickNav(p, '#id_submitbutton');
    n++;
  }
  await L.go(p, T.url('minutes.php', { dossierid: id }));
  if ((await L.text(p, '#region-main')).includes('Étape bloquée')) throw new Error(`Procès-verbal encore bloqué après ${n} scan(s)`);
  return n;
}

module.exports = {
  id: 'these4_proces_verbal',
  title: 'Thèses 4 — Procès-verbal : admis, corrections demandées (dépôt, validations, clôture), ajourné (retour, nouveau dépôt)',
  notes: "Admis sans corrections : Théo Lefèvre (soutenance programmée, contrat attendant la présidence de l'université : " +
    "la DEVE dépose d'abord le scan signé). Corrections : Camille Martin (documents générés, la DEVE les transmet, puis " +
    "dépose les scans des pièces revenues signées par l'université). Ajournement : Clara Morel (même préparation).",
  async run(P) {
    const theo = T.IDS.theo;
    const camille = T.IDS.camille;
    const clara = T.IDS.clara;

    await P.step('DEVE (sbonnet)', "Ouvre « Déposer le procès-verbal » de Théo Lefèvre avant le retour de l'université",
      '« Étape bloquée » : scan du contrat signé par l\'université attendu', async (st) => {
        const p = await P.page(st, 'sbonnet');
        await L.go(p, T.url('minutes.php', { dossierid: theo }));
        await L.expectText(p, 'Étape bloquée');
      });

    await P.step('DEVE (sbonnet)', "Dépose le scan du contrat de diffusion signé par la présidence de l'université (« Ajouter un scan signé »)",
      'Signature de la présidence inscrite « à la main, scan joint »', async (st) => {
        const p = await P.page(st, 'sbonnet');
        await L.go(p, T.url('scan.php', { dossierid: theo }));
        await p.selectOption('select[name=doctype]', 'contract');
        await L.uploadFile(p, 'scan', L.makePdf('scan-contrat-theo', 'Contrat signe par la presidence'));
        await p.check('input[type=checkbox][name=sign_contract_ucbl]');
        await L.clickNav(p, '#id_submitbutton');
        const r = L.sqlval(`SELECT method FROM mdl_these_signature WHERE dossierid=${theo} AND doctype='contract' AND slot='ucbl' AND timesigned>0`);
        if (!r) throw new Error('Signature de la présidence non enregistrée');
        return 'méthode : ' + r;
      });

    await P.step('DEVE (sbonnet)', 'Enregistre le procès-verbal de Théo Lefèvre : admis, mention très honorable, sans corrections',
      '« Dossier clôturé » ; résultat et mention visibles dans le dossier', async (st) => {
        const p = await P.page(st, 'sbonnet');
        await recordMinutes(p, theo, { result: 1, mention: 'treshonorable' });
        if (T.dossier(theo).status !== T.STATUS.CLOSED) throw new Error('Statut ' + T.dossier(theo).status);
        await L.go(p, T.url('dossier.php', { dossierid: theo }));
        await L.expectText(p, 'Dossier clôturé');
        await L.expectText(p, /très honorable/i);
      });

    await P.step('Étudiant (theo)', 'Consulte son dossier', 'Dossier clôturé, thèse admise', async (st) => {
      const p = await P.page(st, 'theo');
      await L.go(p, T.url('view.php'));
      await L.expectText(p, 'Dossier clôturé');
    });

    await P.step('DEVE (sbonnet)', 'Transmet les documents de Camille Martin et dépose les scans des pièces signées par l\'université',
      '« Soutenance programmée » ; procès-verbal débloqué', async (st) => {
        const p = await P.page(st, 'sbonnet');
        await transmit(p, camille);
        return `${await universityScans(p, camille)} scan(s) déposé(s)`;
      });

    await P.step('DEVE (sbonnet)', 'Enregistre le procès-verbal de Camille Martin : admise avec corrections demandées',
      '« Corrections demandées par le jury »', async (st) => {
        const p = await P.page(st, 'sbonnet');
        await recordMinutes(p, camille, { result: 1, mention: 'honorable', corrections: 'Reprendre la discussion (partie 4).' });
        if (T.dossier(camille).status !== T.STATUS.CORRECTIONS) throw new Error('Statut ' + T.dossier(camille).status);
      });

    await P.step('Étudiant (camille)', 'Dépose son manuscrit corrigé et décrit les corrections (« Déposer les corrections »)',
      'Corrections demandées rappelées ; « Corrections déposées »', async (st) => {
        const p = await P.page(st, 'camille');
        await L.go(p, T.url('view.php'));
        await L.expectText(p, 'Reprendre la discussion');
        await L.clickNav(p, p.getByRole('link', { name: 'Déposer les corrections' }).first());
        await L.uploadFile(p, 'corrections', L.makePdf('manuscrit-corrige-camille', 'Manuscrit corrige'));
        await p.fill('textarea[name=correctionsdone]', 'Discussion reprise, partie 4 réécrite.');
        await L.clickNav(p, '#id_submitbutton');
        if (T.dossier(camille).status !== T.STATUS.CORRECTIONS_SUBMITTED) throw new Error('Statut ' + T.dossier(camille).status);
      });

    for (const [actor, user, status] of [['Directeur', 'hdurand', T.STATUS.CORRECTIONS_APPROVED], ['Bibliothèque', 'blefort', T.STATUS.CORRECTIONS_CONFORM],
      ['DEVE', 'sbonnet', T.STATUS.CLOSED]]) {
      await P.step(`${actor} (${user})`, `Valide les corrections${user === 'sbonnet' ? ' et clôt le dossier' : ''}`,
        user === 'sbonnet' ? '« Dossier clôturé »' : `Statut ${status}`, async (st) => {
          const p = await P.page(st, user);
          await L.go(p, T.url('review.php', { dossierid: camille }));
          const sig = p.locator('input[type=checkbox][name=signatureconsent]');
          if (await sig.count() && await sig.isVisible()) await T.sign(p);
          await L.clickNav(p, '#id_validatestep');
          if (T.dossier(camille).status !== status) throw new Error('Statut ' + T.dossier(camille).status);
        });
    }

    await P.step('DEVE (sbonnet)', 'Transmet les documents de Clara Morel, dépose les scans de l\'université, enregistre un procès-verbal « Ajourné »',
      'Dossier revenu en « Dossier actif » ; procès-verbal d\'ajournement archivé', async (st) => {
        const p = await P.page(st, 'sbonnet');
        await transmit(p, clara);
        await universityScans(p, clara);
        await recordMinutes(p, clara, { result: 2 });
        if (T.dossier(clara).status !== T.STATUS.ACTIVE) throw new Error('Statut ' + T.dossier(clara).status);
        await L.go(p, T.url('dossier.php', { dossierid: clara }));
        await L.expectText(p, /ajournement/i);
      });

    await P.step('Étudiant (clara)', 'Voit l\'ajournement et dépose un nouveau dossier de soutenance (nouvelle date)',
      'Message d\'ajournement ; « Soutenance proposée au directeur » après le nouveau dépôt (jury complété : le jury du jeu de données n\'a que 2 votants)', async (st) => {
        const p = await P.page(st, 'clara');
        await L.go(p, T.url('view.php'));
        await L.expectText(p, /ajourn/i);
        await L.clickNav(p, p.getByRole('link', { name: 'Déposer les documents de soutenance' }));
        await T.fillDefense(p, new Date(2027, 3, 14, 14, 0), null);
        await L.clickNav(p, '#id_submitdefense');
        const d = T.dossier(clara);
        if (d.status !== T.STATUS.DEFENSE_SUBMITTED) {
          const errs = (await p.locator('.invalid-feedback:visible, .alert-danger:visible').allInnerTexts()).join(' / ');
          throw new Error(`Statut ${d.status} ; erreurs : ${errs}`);
        }
      });
  },
};
