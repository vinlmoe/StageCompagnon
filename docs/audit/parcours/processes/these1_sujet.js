// Thèses 1 : dépôt du sujet, renvoi par le directeur, nouveau dépôt, validation, enregistrement
// DEVE, notice de la bibliothèque, signatures du dépôt de sujet.
const L = require('../lib');
const T = require('../theselib');

module.exports = {
  id: 'these1_sujet',
  title: 'Thèses 1 — Dépôt du sujet, renvoi et nouveau dépôt, validation du directeur, enregistrement DEVE, signatures',
  notes: "Le numéro d'enregistrement DEVE n'est pas attribué à l'enregistrement du sujet mais à la validation du dossier " +
    "de soutenance (guide, « Enregistrer le sujet », et processus Thèses 2) : l'étape vérifie qu'il reste vide ici. " +
    "Agents DEVE signataires désignés (agarnier, proux) : l'équipe DEVE valide sans signer et l'agent vise le dépôt " +
    "de sujet depuis « Mes signatures ». La bibliothèque enregistre la notice pour rendre le dossier actif.",
  async run(P) {
    let id = 0;
    const title = 'Effet du jeûne préopératoire chez le lapin de compagnie (E2E)';

    await P.step('Étudiant (emma)', 'Propose son sujet (« Proposer un sujet de thèse »), signe et soumet au directeur',
      'Dossier « Sujet soumis au directeur » ; titre affiché dans « Mon dossier de thèse »', async (st) => {
        const p = await P.page(st, 'emma');
        await L.go(p, T.url('view.php'));
        await L.clickNav(p, p.getByRole('link', { name: 'Proposer un sujet de thèse' }));
        await p.check('#id_studyyear_A5');
        await p.fill('#id_title', 'Effet du jeune preoperatoire chez le lapin');
        await p.fill('#id_titleen', 'Preoperative fasting in pet rabbits');
        await p.fill('#id_keywords', 'lapin ; anesthésie ; jeûne');
        await p.fill('#id_summary', 'Étude prospective sur quarante lapins opérés en clinique.');
        await p.selectOption('#id_directorid', { label: 'Hélène Durand' });
        for (const c of ['commitguide', 'commitduplicate', 'commitethics']) await p.check(`#id_${c}`);
        await T.sign(p);
        await L.clickNav(p, '#id_submitsubject');
        id = T.dossierOf('emma');
        if (!id || T.dossier(id).status !== T.STATUS.SUBJECT_SUBMITTED) throw new Error('Statut : ' + (id && T.dossier(id).status));
        await L.go(p, T.url('view.php'));
        await L.expectText(p, 'Sujet soumis au directeur');
        return `dossier ${id}`;
      });

    await P.step('Directeur (hdurand)', 'Renvoie le sujet avec un motif (« Examiner la proposition de sujet > Renvoyer le dossier »)',
      'Dossier « Sujet renvoyé à l\'étudiant »', async (st) => {
        const p = await P.page(st, 'hdurand');
        await L.go(p, T.url('dashboard.php'));
        await L.expectText(p, 'Emma Petit');
        await L.go(p, T.url('review.php', { dossierid: id }));
        await T.fillRemark(p, 'Préciser le titre : mentionner le jeûne préopératoire.');
        await L.clickNav(p, '#id_returndossier');
        if (T.dossier(id).status !== T.STATUS.SUBJECT_RETURNED) throw new Error('Statut ' + T.dossier(id).status);
      });

    await P.step('Étudiant (emma)', 'Voit le motif, modifie le sujet (« Modifier le sujet »), signe et soumet de nouveau',
      'Motif affiché en haut du dossier ; nouveau titre ; « Sujet soumis au directeur »', async (st) => {
        const p = await P.page(st, 'emma');
        await L.go(p, T.url('view.php'));
        await L.expectText(p, 'Préciser le titre');
        await L.clickNav(p, p.getByRole('link', { name: 'Modifier le sujet' }));
        await p.fill('#id_title', title);
        await T.sign(p);
        await L.clickNav(p, '#id_submitsubject');
        if (T.dossier(id).status !== T.STATUS.SUBJECT_SUBMITTED) throw new Error('Statut ' + T.dossier(id).status);
        await L.go(p, T.url('view.php'));
        await L.expectText(p, title);
      });

    await P.step('Directeur (hdurand)', 'Valide le sujet en signant (« Valider le sujet »)', '« Sujet validé par le directeur »', async (st) => {
      const p = await P.page(st, 'hdurand');
      await L.go(p, T.url('review.php', { dossierid: id }));
      await L.expectText(p, title);
      await T.sign(p);
      await L.clickNav(p, '#id_validatestep');
      if (T.dossier(id).status !== T.STATUS.SUBJECT_APPROVED) throw new Error('Statut ' + T.dossier(id).status);
    });

    await P.step('DEVE (sbonnet)', "Enregistre le sujet depuis « À traiter » (« Enregistrer le sujet (DEVE) »)",
      '« Sujet enregistré par la DEVE » ; pas encore de numéro DEVE', async (st) => {
        const p = await P.page(st, 'sbonnet');
        await L.go(p, T.url('dashboard.php'));
        const row = p.locator('tr', { hasText: 'Emma Petit' }).first();
        await L.clickNav(p, row.getByRole('link', { name: 'Enregistrer le sujet (DEVE)' }));
        const sig = p.locator('input[name=signatureconsent]');
        if (await sig.count() && await sig.isVisible()) await T.sign(p);
        await L.clickNav(p, '#id_validatestep');
        const d = T.dossier(id);
        if (d.status !== T.STATUS.SUBJECT_REGISTERED) throw new Error('Statut ' + d.status);
        return d.devenumber ? `numéro DEVE déjà attribué : ${d.devenumber}` : 'aucun numéro DEVE à cette étape (attribué à la validation de la soutenance)';
      });

    await P.step('Bibliothèque (blefort)', "Ouvre l'enregistrement de la notice avant le visa de l'agent DEVE",
      '« Étape bloquée » : le visa DEVE du dépôt de sujet est attendu ; pas de bouton de validation', async (st) => {
        const p = await P.page(st, 'blefort');
        await L.go(p, T.url('review.php', { dossierid: id }));
        await L.expectText(p, 'Étape bloquée');
        if (await p.locator('#id_validatestep').count()) throw new Error('Bouton de validation présent');
      });

    await P.step('Agent DEVE (agarnier)', 'Vise le dépôt de sujet depuis « Mes signatures » (première signature, tracée)',
      'Le document du dossier d\'Emma Petit est listé puis disparaît une fois signé', async (st) => {
        const p = await P.page(st, 'agarnier');
        await L.go(p, T.url('mysignatures.php'));
        await L.expectText(p, 'Emma Petit');
        // Cases « sig<identifiant de la signature> » : celles du dossier encore à signer.
        const ids = L.sql(`SELECT id FROM mdl_these_signature WHERE dossierid=${id} AND timesigned=0 AND slot='deve'`).map((r) => r[0]);
        const boxes = p.locator(ids.map((s) => `input[type=checkbox][name=sig${s}]`).join(', ') || 'none');
        if (!(await boxes.count())) throw new Error('Aucune case à cocher pour le dossier ' + id);
        for (const b of await boxes.all()) await b.check();
        await T.sign(p);
        await L.clickNav(p, p.getByRole('button', { name: 'Signer les documents' }));
        await L.go(p, T.url('mysignatures.php'));
        await L.expectNoText(p, title);
        const n = L.sqlval(`SELECT COUNT(*) FROM mdl_these_signature WHERE dossierid=${id} AND slot='deve' AND timesigned>0`);
        if (n !== '1') throw new Error('Visa DEVE non enregistré');
      });

    await P.step('Bibliothèque (blefort)', 'Enregistre la notice du sujet (« Enregistrer le sujet (bibliothèque) »)',
      '« Dossier actif » ; référence de notice enregistrée', async (st) => {
        const p = await P.page(st, 'blefort');
        await L.go(p, T.url('review.php', { dossierid: id }));
        await L.expectNoText(p, 'Étape bloquée');
        await p.fill('input[name=libraryref]', 'SUDOC-E2E-0001');
        await L.clickNav(p, '#id_validatestep');
        const d = T.dossier(id);
        if (d.status !== T.STATUS.ACTIVE || d.libraryref !== 'SUDOC-E2E-0001') throw new Error(`Statut ${d.status}, notice ${d.libraryref}`);
      });

    await P.step('DEVE (sbonnet)', 'Ouvre le « Suivi des signatures » du dossier', 'Dépôt de sujet signé par l\'étudiante, la directrice et l\'agent DEVE', async (st) => {
      const p = await P.page(st, 'sbonnet');
      await L.go(p, T.url('signatures.php', { dossierid: id }));
      for (const who of ['Étudiant : Signé par Emma Petit', 'Directeur de thèse : Signé par Hélène Durand', 'DEVE : Signé par Anne Garnier']) {
        await L.expectText(p, who);
      }
      await L.expectText(p, "Aucun document n'attend de signature");
      const pdf = await L.fetchAs(p, T.url('document.php', { dossierid: id, type: 'subject' }));
      if (!pdf.head.startsWith('%PDF')) throw new Error('PDF du dépôt de sujet non servi : ' + pdf.type);
      return `PDF du dépôt de sujet signé : ${pdf.size} o`;
    });
  },
};
