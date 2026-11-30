// Thèses 6 : effacement RGPD d'un étudiant dont le procès-verbal est enregistré (outil de
// confidentialité de Moodle) : dossier réduit au procès-verbal, clos et archivé.
const L = require('../lib');
const T = require('../theselib');

module.exports = {
  id: 'these6_rgpd',
  title: "Thèses 6 — Effacement RGPD (outil de confidentialité de Moodle) d'un dossier réduit à son procès-verbal",
  notes: "Le module implémente l'API de confidentialité de Moodle (guide, « Données personnelles ») : l'effacement passe " +
    "par une demande « Delete all of my personal data » créée et approuvée par l'administrateur, puis traitée par les " +
    "tâches ad hoc (lancées en CLI). Étudiante : Émilie Robin (procès-verbal enregistré, corrections demandées). " +
    "Le guide prévoit que le dossier reste listé, clos et archivé (« sort du circuit ») : le test vérifie qu'il sort de " +
    "« À traiter », passe « Dossier clôturé », garde le PV et le titre et perd le reste.",
  async run(P) {
    const id = T.IDS.emilie;

    await P.step('Administrateur (admin)', "Crée une demande d'effacement des données d'Émilie Robin (« Data requests > New request »)",
      'Demande listée dans « Data requests »', async (st) => {
        const p = await P.page(st, 'admin');
        await L.go(p, '/admin/tool/dataprivacy/createdatarequest.php?manage=1');
        await p.locator('#fitem_id_userid input[type=text]').fill('Robin');
        await p.locator('#fitem_id_userid [role=option]').first().waitFor();
        // La souris ne sélectionne pas l'utilisateur dans cette liste (la valeur reste vide) : clavier.
        await p.keyboard.press('ArrowDown');
        await p.keyboard.press('Enter');
        await p.selectOption('#id_type', '2');
        await L.clickNav(p, '#id_submitbutton');
        await L.expectText(p, 'Émilie Robin');
      });

    await P.step('Administrateur (admin)', 'Approuve la demande (menu d\'actions > Approve)', 'Demande approuvée', async (st) => {
      const p = await P.page(st, 'admin');
      await L.go(p, '/admin/tool/dataprivacy/datarequests.php');
      const reqid = L.sqlval(`SELECT MAX(r.id) FROM mdl_tool_dataprivacy_request r JOIN mdl_user u ON u.id=r.userid WHERE u.username='emilie' AND r.type=2`);
      const row = p.locator('tr', { has: p.locator(`[data-requestid="${reqid}"]`) });
      await row.locator('.dropdown-toggle, [data-toggle=dropdown], [data-bs-toggle=dropdown]').first().click();
      await row.locator(`[data-action=approve][data-requestid="${reqid}"]`).click();
      const btn = p.locator('.modal.show button[data-action=save], .modal.show .btn-primary').first();
      await btn.waitFor();
      await btn.click();
      await p.waitForTimeout(2000);
      const status = L.sqlval(`SELECT status FROM mdl_tool_dataprivacy_request WHERE id=${reqid}`);
      return `demande ${reqid}, statut ${status}`;
    });

    await P.step('Tâches ad hoc (CLI)', 'Lance adhoc_task.php --execute (traitement de la demande)', 'Demande traitée ; dossier marqué effacé (erasedtime)', async () => {
      L.adhoc();
      L.adhoc();
      const r = L.sql(`SELECT status, erasedtime, COALESCE(summary,''), COALESCE(title,'') FROM mdl_these_dossier WHERE id=${id}`)[0];
      if (!r || r[1] === '0') throw new Error('Dossier non effacé : ' + JSON.stringify(r));
      if (Number(r[0]) !== T.STATUS.CLOSED) throw new Error('Statut après effacement : ' + r[0]);
      if (r[2]) throw new Error('Résumé encore présent : ' + r[2]);
      return `statut ${r[0]}, titre conservé : « ${r[3]} »`;
    });

    await P.step('DEVE (sbonnet)', 'Ouvre le tableau de bord puis le dossier effacé', '« À traiter » sans le dossier ; page en lecture seule avec avis d\'archivage, PV et titre conservés, aucune action', async (st) => {
      const p = await P.page(st, 'sbonnet');
      await L.go(p, T.url('dashboard.php'));
      const todo = await p.locator('table').first().innerText();
      if (todo.includes('Hygiène de la traite')) throw new Error('Dossier encore dans « À traiter »');
      await L.go(p, T.url('dossier.php', { dossierid: id }));
      await L.expectText(p, 'Hygiène de la traite');
      await L.expectText(p, /archiv/i);
      await L.expectNoText(p, 'Suivi de dix élevages');
      const actions = await p.locator('#region-main a[href*="review.php"], #region-main a[href*="cancel.php"], #region-main a[href*="edit.php"], #region-main a[href*="signatures.php"]').count();
      if (actions) throw new Error(`${actions} action(s) encore proposée(s) sur le dossier archivé`);
      const pv = L.sqlval(`SELECT COUNT(*) FROM mdl_files WHERE component='mod_these' AND filearea='pv' AND itemid=${id} AND filename<>'.'`);
      if (pv === '0') throw new Error('Procès-verbal scanné supprimé');
      return `PV conservé (${pv} fichier)`;
    });

    await P.step('DEVE (sbonnet)', 'Tente une action sur le dossier archivé (modification par URL)', 'Action refusée', async (st) => {
      const p = await P.page(st, 'sbonnet');
      return await L.expectDenied(p, T.url('edit.php', { dossierid: id }));
    }, { soft: true });
  },
};
