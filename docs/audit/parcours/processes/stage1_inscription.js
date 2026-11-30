// Stages 1 : inscription d'un stage par l'étudiant, modification, annulation.
const L = require('../lib');
const S = require('../stagelib');

module.exports = {
  id: 'stage1_inscription',
  title: "Stages 1 — Inscription d'un stage par l'étudiant, modification et annulation",
  async run(P) {
    const cm = S.CM2030;
    const name = 'Refuge E2E des Alpes';
    const renamed = 'Refuge E2E des Alpes (antenne de Grenoble)';
    let id = 0;

    await P.step('Étudiant (hroux)', "Inscrit un stage « Thème libre » par « Faire une demande de convention (hors StageVet) »",
      'Message de confirmation ; la ligne du stage apparaît dans « Tous mes stages » avec « En attente de validation enseignante »', async (st) => {
        const p = await P.page(st, 'hroux');
        await L.go(p, `/mod/stage/view.php?id=${cm}`);
        await L.clickNav(p, p.getByRole('link', { name: 'Faire une demande de convention (hors StageVet)' }));
        await S.fillRequest(p, { theme: S.THEMES.libre, year: 5, structure: name, duration: 10,
          start: new Date(2027, 1, 1), end: new Date(2027, 1, 12) });
        await L.clickNav(p, '#id_submitbutton');
        await L.expectText(p, /enregistré|validation/i);
        const row = p.locator('tr', { hasText: name });
        if (!(await row.count())) throw new Error('Ligne du stage absente de « Mes stages »');
        const t = await row.first().innerText();
        if (!/En attente de validation enseignante/.test(t)) throw new Error('Statut de convention inattendu : ' + t);
        id = S.lastEntry('hroux', name);
        return `Stage ${id} : ${t.replace(/\s+/g, ' ')}`;
      });

    await P.step('Étudiant (hroux)', 'Rouvre le formulaire du stage par son URL alors que la demande est en cours',
      'Modification refusée (retour à « Mes stages » avec un message), pas de formulaire', async (st) => {
        const p = await P.page(st, 'hroux');
        await L.go(p, `/mod/stage/student_register.php?id=${cm}&entryid=${id}`);
        if (await p.locator('input[name=structure]').count()) throw new Error('Le formulaire de modification est proposé');
        await L.expectText(p, /déjà|en cours|demandée/i);
        return p.url();
      });

    await P.step('Enseignant référent (pdurand)', 'Refuse la demande avec un commentaire depuis « Validation enseignant »',
      "Message de refus ; la demande sort de la liste « Demandes de convention à valider »", async (st) => {
        const p = await P.page(st, 'pdurand');
        await L.go(p, `/mod/stage/teacher.php?id=${cm}`);
        const row = p.locator('tr', { hasText: 'Hugo Roux' }).filter({ hasText: 'Thème libre' });
        await L.clickNav(p, row.getByRole('link', { name: 'Valider la demande' }));
        await p.fill('textarea[name=rejectcomment]', 'Préciser la structure : antenne de Grenoble.');
        await L.clickNav(p, '#id_rejectconvention');
        await L.expectText(p, /refus/i);
        await L.go(p, `/mod/stage/teacher.php?id=${cm}`);
        const left = p.locator('tr', { hasText: 'Hugo Roux' }).filter({ hasText: 'Thème libre' });
        if (await left.count()) throw new Error('La demande est encore à valider');
        if (S.entry(id).conventionstatus === 5) throw new Error('Statut de convention inchangé en base');
      });

    await P.step('Étudiant (hroux)', 'Voit la demande refusée, la modifie (structure, durée) et la soumet à nouveau',
      '« Refusée » sur la ligne, puis formulaire prérempli ; après envoi, nouvelle structure et durée 12 affichées, demande de nouveau en attente', async (st) => {
        const p = await P.page(st, 'hroux');
        await L.go(p, `/mod/stage/view.php?id=${cm}`);
        const row = p.locator('tr', { hasText: name });
        const t = await row.first().innerText();
        if (!/Refusée/.test(t)) throw new Error('Statut « Refusée » absent : ' + t);
        await L.go(p, `/mod/stage/student_register.php?id=${cm}&entryid=${id}`);
        if ((await p.inputValue('input[name=structure]')) !== name) throw new Error('Formulaire non prérempli');
        await p.fill('input[name=structure]', renamed);
        await S.fillRequest(p, { theme: S.THEMES.libre, duration: 12 });
        await L.clickNav(p, '#id_submitbutton');
        const row2 = p.locator('tr', { hasText: renamed });
        if (!(await row2.count())) throw new Error('Nouvelle structure absente de la liste');
        const t2 = (await row2.first().innerText()).replace(/\s+/g, ' ');
        if (!/12/.test(t2) || !/En attente de validation enseignante/.test(t2)) throw new Error('Ligne inattendue : ' + t2);
        return t2;
      });

    await P.step('DEVE (cmartin)', "Annule le stage sans motif, puis avec un motif (« Enregistrer des stages > Annuler ce stage »)",
      'Sans motif : formulaire refusé ; avec motif : stage « Annulé » dans la liste', async (st) => {
        const p = await P.page(st, 'cmartin');
        await L.go(p, `/mod/stage/cancel_entry.php?id=${cm}&entryid=${id}`);
        await p.click('#id_submitbutton');
        await p.waitForLoadState('load');
        if (!(await p.locator('textarea[name=cancelcomment]').count())) throw new Error('Annulation acceptée sans motif');
        await p.fill('textarea[name=cancelcomment]', "Stage abandonné par l'étudiant (test e2e).");
        await p.keyboard.press('Tab'); // La validation côté client de Moodle se refait à la sortie du champ.
        await L.clickNav(p, '#id_submitbutton');
        if (S.entry(id).status !== -2) throw new Error('Statut en base : ' + S.entry(id).status);
        await L.go(p, `/mod/stage/register.php?id=${cm}&search=Hugo&status=-2`);
        await L.expectText(p, 'Annulé');
      });

    await P.step('Étudiant (hroux)', 'Consulte « Mes stages »', 'Le stage apparaît « Annulé », sans action de modification', async (st) => {
      const p = await P.page(st, 'hroux');
      await L.go(p, `/mod/stage/view.php?id=${cm}`);
      const row = p.locator('tr', { hasText: renamed });
      const t = (await row.first().innerText()).replace(/\s+/g, ' ');
      if (!/Annulé/.test(t)) throw new Error('Ligne : ' + t);
      if (await row.locator('a[href*="student_register.php"]').count()) throw new Error('Action de modification encore proposée');
      return t;
    });
  },
};
