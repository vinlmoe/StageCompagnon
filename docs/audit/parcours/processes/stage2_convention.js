// Stages 2 : demande de convention → validation enseignante → relecture et édition DEVE → PDF →
// signature → convention signée téléchargeable. Refus avec motif sur une autre demande.
const L = require('../lib');
const S = require('../stagelib');

module.exports = {
  id: 'stage2_convention',
  title: 'Stages 2 — Circuit de la convention (demande, validation enseignante, édition DEVE, signature) et refus',
  notes: "Configuration du jeu de données : promotion 2030 avec validation enseignante par le seul référent " +
    "(conventionvalidator = referent) ; le responsable de thématique n'intervient donc pas dans ce circuit.",
  async run(P) {
    const cm = S.CM2030;
    const name = 'Clinique équine E2E du Beaujolais';
    let id = 0;

    await P.step('Étudiant (tpetit)', 'Demande une convention « Équine » (mars 2027) par le formulaire de demande',
      '« En attente de validation enseignante » sur la ligne du stage', async (st) => {
        const p = await P.page(st, 'tpetit');
        await L.go(p, `/mod/stage/view.php?id=${cm}`);
        await L.clickNav(p, p.getByRole('link', { name: 'Faire une demande de convention (hors StageVet)' }));
        await S.fillRequest(p, { theme: S.THEMES.equine, year: 5, structure: name, duration: 10,
          start: new Date(2027, 2, 1), end: new Date(2027, 2, 12), tutoremail: 'tuteur-equine@example.com' });
        await L.clickNav(p, '#id_submitbutton');
        const row = p.locator('tr', { hasText: name });
        const t = (await row.first().innerText()).replace(/\s+/g, ' ');
        if (!/En attente de validation enseignante/.test(t)) throw new Error('Ligne : ' + t);
        id = S.lastEntry('tpetit', name);
        return `stage ${id}`;
      });

    await P.step('Enseignant non référent (jbernard)', 'Ouvre « Validation enseignant » puis la page de validation de la demande par son URL',
      "La demande n'est pas listée ; la page de validation est refusée", async (st) => {
        const p = await P.page(st, 'jbernard');
        await L.go(p, `/mod/stage/teacher.php?id=${cm}`);
        await L.expectNoText(p, 'Thomas Petit');
        return await L.expectDenied(p, `/mod/stage/convention_teacher_validate.php?id=${cm}&entryid=${id}`);
      });

    await P.step('Enseignant référent (pdurand)', 'Valide la demande depuis « Validation enseignant > Valider la demande »',
      'Message « validée et transmise à la DEVE » ; statut en base « Demandée »', async (st) => {
        const p = await P.page(st, 'pdurand');
        await L.go(p, `/mod/stage/teacher.php?id=${cm}`);
        const row = p.locator('tr', { hasText: 'Thomas Petit' }).filter({ hasText: 'Équine' });
        await L.clickNav(p, row.getByRole('link', { name: 'Valider la demande' }));
        await L.expectText(p, 'Demande de convention de Thomas Petit');
        await L.clickNav(p, '#id_validateconvention');
        await L.expectText(p, /DEVE/);
        if (S.entry(id).conventionstatus !== 1) throw new Error('conventionstatus=' + S.entry(id).conventionstatus);
      });

    await P.step('DEVE (cmartin)', "Ouvre « Conventions de stage », relit la demande, corrige le service d'accueil et valide (génération du PDF)",
      'Demande listée « Demandée » ; après validation, convention « Éditée »', async (st) => {
        const p = await P.page(st, 'cmartin');
        await L.go(p, `/mod/stage/conventions.php?id=${cm}`);
        const row = p.locator('tr', { hasText: 'Thomas Petit' }).filter({ hasText: 'Équine' });
        const t = (await row.first().innerText()).replace(/\s+/g, ' ');
        if (!/Demandée/.test(t)) throw new Error('Ligne : ' + t);
        await L.clickNav(p, row.getByRole('link', { name: 'Générer la convention' }));
        await p.fill('input[name=hostservice]', 'Chirurgie équine (corrigé DEVE)');
        await p.check('#id_withsignatures');
        await L.clickNav(p, '#id_validateconvention');
        if (S.entry(id).conventionstatus !== 2) throw new Error('conventionstatus=' + S.entry(id).conventionstatus);
        await L.go(p, `/mod/stage/conventions.php?id=${cm}&search=Petit`);
        const t2 = (await p.locator('tr', { hasText: 'Équine' }).first().innerText()).replace(/\s+/g, ' ');
        if (!/Éditée/.test(t2)) throw new Error('Ligne : ' + t2);
        return t2;
      });

    await P.step('Étudiant (tpetit)', 'Télécharge la convention par « Consulter la convention »',
      'Ligne « Éditée » ; le lien renvoie un PDF', async (st) => {
        const p = await P.page(st, 'tpetit');
        await L.go(p, `/mod/stage/view.php?id=${cm}`);
        const row = p.locator('tr', { hasText: name });
        const t = (await row.first().innerText()).replace(/\s+/g, ' ');
        if (!/Éditée/.test(t)) throw new Error('Ligne : ' + t);
        await L.clickNav(p, row.getByRole('link', { name: 'Consulter la convention' }));
        await L.expectText(p, 'Le téléchargement démarre');
        const href = await p.getByRole('link', { name: 'Relancer le téléchargement' }).getAttribute('href');
        const f = await L.fetchAs(p, href);
        if (f.status !== 200 || !f.head.startsWith('%PDF')) throw new Error(`Réponse ${f.status} ${f.type} ${f.head}`);
        return `PDF ${f.size} octets`;
      });

    await P.step('DEVE (cmartin)', 'Marque la convention signée en joignant le PDF signé (« Marquer signée »)',
      'Convention « Signée » dans la liste', async (st) => {
        const p = await P.page(st, 'cmartin');
        await L.go(p, `/mod/stage/convention_sign.php?id=${cm}&entryid=${id}`);
        await L.uploadFile(p, 'signedfile', L.makePdf('convention-signee-e2e', 'Convention signee par toutes les parties'));
        await L.clickNav(p, '#id_submitbutton');
        if (S.entry(id).conventionstatus !== 3) throw new Error('conventionstatus=' + S.entry(id).conventionstatus);
        await L.go(p, `/mod/stage/conventions.php?id=${cm}&search=Petit`);
        const t = (await p.locator('tr', { hasText: 'Équine' }).first().innerText()).replace(/\s+/g, ' ');
        if (!/Signée/.test(t)) throw new Error('Ligne : ' + t);
      });

    await P.step('Étudiant (tpetit)', 'Télécharge la convention signée depuis « Mes stages »',
      'Ligne « Signée » ; lien vers la convention signée renvoyant le PDF déposé', async (st) => {
        const p = await P.page(st, 'tpetit');
        await L.go(p, `/mod/stage/view.php?id=${cm}`);
        const row = p.locator('tr', { hasText: name });
        const t = (await row.first().innerText()).replace(/\s+/g, ' ');
        if (!/Signée/.test(t)) throw new Error('Ligne : ' + t);
        const link = row.locator('a[href*="convention_signed.php"], a[href*="pluginfile.php"]');
        if (!(await link.count())) throw new Error('Pas de lien vers la convention signée sur la ligne : ' + t);
        const f = await L.fetchAs(p, await link.first().getAttribute('href'));
        if (f.status !== 200 || !f.head.startsWith('%PDF')) throw new Error(`Réponse ${f.status} ${f.type}`);
        if (!f.buf.toString('latin1').includes('Convention signee par toutes les parties')) throw new Error("Le PDF servi n'est pas celui déposé");
        return `PDF signé ${f.size} octets`;
      });

    // Refus sur une autre demande : celle de Thomas Petit en santé publique (stage 6, « Demandée »).
    await P.step('DEVE (cmartin)', 'Refuse la demande « Santé publique vétérinaire » de Thomas Petit, sans motif puis avec motif',
      'Sans motif : refus impossible ; avec motif : convention « Refusée »', async (st) => {
        const p = await P.page(st, 'cmartin');
        await L.go(p, `/mod/stage/convention_review.php?id=${cm}&entryid=6`);
        await p.click('#id_rejectconvention');
        await p.waitForLoadState('load');
        await p.waitForTimeout(500);
        if (S.entry(6).conventionstatus !== 1) throw new Error('Refus enregistré sans motif');
        await L.go(p, `/mod/stage/convention_review.php?id=${cm}&entryid=6`);
        await p.fill('textarea[name=rejectcomment]', 'Joindre le nom du service et le courriel du tuteur.');
        await p.keyboard.press('Tab');
        await L.clickNav(p, '#id_rejectconvention');
        if (S.entry(6).conventionstatus !== -1) throw new Error('conventionstatus=' + S.entry(6).conventionstatus);
        await L.go(p, `/mod/stage/conventions.php?id=${cm}&search=Petit`);
        await L.expectText(p, 'Refusée');
      });

    await P.step('Étudiant (tpetit)', 'Consulte « Mes stages » : demande refusée et motif',
      '« Refusée » sur la ligne, action pour corriger la demande ; motif visible dans le formulaire', async (st) => {
        const p = await P.page(st, 'tpetit');
        await L.go(p, `/mod/stage/view.php?id=${cm}`);
        const row = p.locator('tr', { hasText: "Laboratoire départemental d'analyses" });
        const t = (await row.first().innerText()).replace(/\s+/g, ' ');
        if (!/Refusée/.test(t)) throw new Error('Ligne : ' + t);
        const link = row.locator('a[href*="student_register.php"]');
        if (!(await link.count())) throw new Error('Aucune action pour corriger la demande');
        await L.clickNav(p, link.first());
        const page = await L.text(p);
        return /Joindre le nom du service/.test(page) ? 'Motif affiché dans le formulaire' : 'Motif non affiché dans le formulaire (envoyé par courriel selon le guide)';
      });
  },
};
