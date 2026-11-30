// Stages 6 : export de la promotion, import CSV, suppression en lot et restauration d'un export
// global (prévisualisation puis confirmation).
const fs = require('fs');
const path = require('path');
const L = require('../lib');
const S = require('../stagelib');

module.exports = {
  id: 'stage6_exports',
  title: 'Stages 6 — Exports et restauration (export Excel, suppression en lot, restauration avec prévisualisation)',
  notes: "Les imports (CSV de stages et autres pages) sont couverts par Stages 8. Le parcours " +
    "« prévisualisation puis confirmation » est joué sur la restauration d'un export global (« Restaurer un export " +
    "global », fichier XLSX de « Exporter en Excel ») de la promotion 2031, après suppression en lot du stage restauré.",
  async run(P) {
    let xlsx2031 = null;

    await P.step('DEVE (cmartin)', 'Exporte la promotion 2030 (« Enregistrer des stages > Exporter en Excel »)',
      'Classeur XLSX téléchargé, avec les stages de la promotion', async (st) => {
        const p = await P.page(st, 'cmartin');
        await L.go(p, `/mod/stage/register.php?id=${S.CM2030}`);
        const f = await L.download(p, p.getByRole('link', { name: 'Exporter en Excel' }));
        if (!f.head.startsWith('PK') || f.size < 2000) throw new Error(`Fichier ${f.name} ${f.size} o, en-tête ${f.head}`);
        const strings = L.xlsxText(f.file);
        if (!strings.includes('Clinique vétérinaire des Tilleuls')) throw new Error("Stage de Léa Moreau absent de l'export");
        return `${f.name} (${f.size} o)`;
      });

    await P.step('DEVE (cmartin)', 'Exporte la promotion 2031 en Excel (sauvegarde avant suppression)',
      'Classeur XLSX téléchargé', async (st) => {
        const p = await P.page(st, 'cmartin');
        await L.go(p, `/mod/stage/register.php?id=${S.CM2031}`);
        const f = await L.download(p, p.getByRole('link', { name: 'Exporter en Excel' }));
        if (!f.head.startsWith('PK')) throw new Error('Pas un XLSX');
        xlsx2031 = f.file;
        return `${f.name} (${f.size} o)`;
      });

    await P.step('DEVE (cmartin)', "Supprime le stage d'Arthur Dubois (2031) par « Supprimer des stages », avec la double confirmation",
      "Sans confirmation : rien n'est supprimé ; confirmé : le stage disparaît", async (st) => {
        const p = await P.page(st, 'cmartin');
        await L.go(p, `/mod/stage/delete_entries.php?id=${S.CM2031}`);
        await p.check('input[name="selected[]"][value="12"]');
        await L.clickNav(p, p.locator('button[name=scope][value=selected]'));
        await L.expectText(p, /1 stage\(s\) vont être supprimés définitivement/);
        const submit = p.getByRole('button', { name: /Supprimer définitivement/ });
        await submit.click();
        await p.waitForLoadState('load');
        await p.waitForTimeout(500);
        if (!L.sqlval('SELECT id FROM mdl_stage_entry WHERE id=12')) throw new Error('Supprimé sans confirmation');
        await L.go(p, `/mod/stage/delete_entries.php?id=${S.CM2031}`);
        await p.check('input[name="selected[]"][value="12"]');
        await L.clickNav(p, p.locator('button[name=scope][value=selected]'));
        await p.locator('#region-main form input[type=checkbox]:not([name="selected[]"])').last().check();
        await p.fill('input[name=confirmcount]', '1');
        await L.clickNav(p, p.getByRole('button', { name: /Supprimer définitivement/ }));
        if (L.sqlval('SELECT id FROM mdl_stage_entry WHERE id=12')) throw new Error('Stage non supprimé');
      });

    await P.step('DEVE (cmartin)', "Restaure l'export de 2031 : « Analyser la sauvegarde » (prévisualisation) puis « Confirmer la restauration »",
      'Prévisualisation « 1 stage(s) prêt(s) à restaurer » sans rien créer ; après confirmation, le stage d\'Arthur Dubois est de retour', async (st) => {
        const p = await P.page(st, 'cmartin');
        await L.go(p, `/mod/stage/import_global.php?id=${S.CM2031}`);
        await p.setInputFiles('input[name=xlsxfile]', xlsx2031);
        await L.clickNav(p, p.getByRole('button', { name: 'Analyser la sauvegarde' }));
        await L.expectText(p, /1 stage\(s\) prêt\(s\) à restaurer/);
        if (L.sqlval(`SELECT COUNT(*) FROM mdl_stage_entry WHERE stageid=2`) !== '0') throw new Error('Stage créé dès la prévisualisation');
        await L.clickNav(p, p.getByRole('button', { name: 'Confirmer la restauration' }));
        await L.expectText(p, /1 stage\(s\) restauré\(s\)/, 'body');
        const n = L.sqlval(`SELECT COUNT(*) FROM mdl_stage_entry e JOIN mdl_user u ON u.id=e.userid WHERE e.stageid=2 AND u.username='adubois'`);
        if (n !== '1') throw new Error('Stages d\'Arthur Dubois en 2031 : ' + n);
      });
  },
};
