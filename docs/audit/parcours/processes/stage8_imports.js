// Stages 8 : toutes les pages d'import de mod_stage, avec un fichier valide et un fichier en erreur.
const path = require('path');
const { execFileSync } = require('child_process');
const L = require('../lib');
const S = require('../stagelib');

const FIX = path.join(__dirname, '..', 'fixtures', 'stage');
const F = (n) => path.join(FIX, n);
const count = (where) => Number(L.sqlval(`SELECT COUNT(*) FROM mdl_stage_entry e JOIN mdl_user u ON u.id=e.userid WHERE ${where}`));
const body = async (p) => (await L.text(p, 'body')).replace(/\s+/g, ' ');
// Extrait les messages (notifications) de la page.
const notes = async (p) => (await p.locator('.alert').allInnerTexts()).map((s) => s.replace(/\s+/g, ' ').replace(/×?\s*Dismiss this notification/, '').trim()).filter(Boolean).join(' / ');

async function upload(p, url, field, file, button) {
  await L.go(p, url);
  await p.setInputFiles(`input[type=file][name=${field}]`, file);
  await L.clickNav(p, p.getByRole('button', { name: button }).first());
}

module.exports = {
  id: 'stage8_imports',
  title: "Stages 8 — Imports : CSV de stages, export global, historique, StageVet, organismes, mobilités, référents, reprise d'une autre activité",
  notes: "Fichiers dans fixtures/stage/ (régénérés par fixtures/make_fixtures.py) ; le classeur valide des organismes est " +
    "construit à partir du modèle téléchargé (fixtures/fill_placement_template.py). Seuls l'ancien suivi Excel " +
    "(« Analyser et prévisualiser ») et l'export global (« Analyser la sauvegarde ») ont une prévisualisation suivie " +
    "d'une confirmation ; l'import StageVet ne s'arrête que pour les lignes à arbitrer ; les autres pages importent " +
    "directement et affichent le bilan.",
  async run(P) {
    const cm = S.CM2030;

    // ---------------------------------------------------------------- CSV de stages
    await P.step('DEVE (cmartin)', 'Importe fixtures/stage/stages_ok.csv (« Importer un fichier CSV »)', '« 2 stage(s) importé(s) » ; stages listés dans « Enregistrer des stages »', async (st) => {
      const p = await P.page(st, 'cmartin');
      await upload(p, `/mod/stage/import.php?id=${cm}`, 'csvfile', F('stages_ok.csv'), 'Importer');
      const n = await notes(p);
      if (!/\b2\b/.test(n)) throw new Error('Bilan : ' + n);
      await L.go(p, `/mod/stage/register.php?id=${cm}&search=Roux`);
      if (!S.lastEntry('hroux', 'Import E2E Refuge du Pilat') || !S.lastEntry('mbonnet', 'Import E2E Ferme pédagogique')) throw new Error('Stages absents');
      return n;
    });
    await P.step('DEVE (cmartin)', 'Importe stages_erreurs.csv (adresse inconnue, date invalide)', 'Ligne valide importée ; les deux autres signalées et non importées', async (st) => {
      const p = await P.page(st, 'cmartin');
      await upload(p, `/mod/stage/import.php?id=${cm}`, 'csvfile', F('stages_erreurs.csv'), 'Importer');
      const n = await notes(p);
      if (!/inconnu@example\.com/.test(n)) throw new Error('Adresse inconnue non signalée : ' + n);
      if (!/Ligne 4|2027-02-31|date/i.test(n)) throw new Error('Date invalide non signalée : ' + n);
      if (count("e.structure='Import E2E Adresse inconnue'") || count("e.structure='Import E2E Date invalide'")) throw new Error('Ligne en erreur importée');
      if (!count("e.structure='Import E2E Ligne valide'")) throw new Error('Ligne valide non importée');
      return n;
    }, { soft: true });

    // ---------------------------------------------------------------- Export global réimporté
    await P.step('DEVE (cmartin)', 'Restaurer un export global : fichier qui n\'est pas un export (mobilites_ok.xlsx)', 'Fichier refusé, rien de restauré', async (st) => {
      const p = await P.page(st, 'cmartin');
      const before = count('e.stageid=2');
      await upload(p, `/mod/stage/import_global.php?id=${S.CM2031}`, 'xlsxfile', F('mobilites_ok.xlsx'), 'Analyser la sauvegarde');
      const n = await notes(p);
      if (!/feuille|compatible|invalide/i.test(n)) throw new Error('Message : ' + n);
      if (count('e.stageid=2') !== before) throw new Error('Stages créés');
      return n;
    }, { soft: true });
    await P.step('DEVE (cmartin)', 'Réimporte l\'export global de la promotion 2030 dans elle-même (prévisualisation puis confirmation)', '0 stage à restaurer : stages déjà présents ignorés, aucun doublon', async (st) => {
      const p = await P.page(st, 'cmartin');
      await L.go(p, `/mod/stage/register.php?id=${cm}`);
      const f = await L.download(p, p.getByRole('link', { name: 'Exporter en Excel' }));
      const before = count('e.stageid=1');
      await upload(p, `/mod/stage/import_global.php?id=${cm}`, 'xlsxfile', f.file, 'Analyser la sauvegarde');
      const t = await body(p);
      const m = t.match(/Prévisualisation : (\d+) stage\(s\) prêt\(s\) à restaurer/);
      if (!m) throw new Error('Pas de prévisualisation : ' + (await notes(p)));
      const confirm = p.getByRole('button', { name: 'Confirmer la restauration' });
      if (await confirm.count()) await L.clickNav(p, confirm);
      if (count('e.stageid=1') !== before + Number(m[1])) throw new Error(`Stages : ${before} → ${count('e.stageid=1')} pour ${m[1]} annoncé(s)`);
      if (Number(m[1]) !== 0) throw new Error(`${m[1]} stage(s) restauré(s) en double`);
      return m[0];
    }, { soft: true });

    // ---------------------------------------------------------------- Ancien suivi Excel
    await P.step('DEVE (cmartin)', 'Importe historique_ok.xlsx : « Analyser et prévisualiser » puis « Confirmer l\'import »', 'Prévisualisation de 2 stages sans rien créer ; après confirmation, 2 stages « Validé DEVE »', async (st) => {
      const p = await P.page(st, 'cmartin');
      await L.go(p, `/mod/stage/import_historical.php?id=${cm}`);
      await p.setInputFiles('input[name=xlsxfile]', F('historique_ok.xlsx'));
      await p.selectOption('select[name=epthemeid]', '1');
      await L.clickNav(p, p.getByRole('button', { name: 'Analyser et prévisualiser' }));
      await L.expectText(p, /Prévisualisation : 2 stage\(s\) prêt\(s\) à importer/, 'body');
      if (count("e.structure LIKE 'Historique E2E%'")) throw new Error('Stages créés dès la prévisualisation');
      await L.clickNav(p, p.getByRole('button', { name: /Confirmer l.import/ }));
      const n = count("e.structure LIKE '%Historique E2E%' AND e.status=3");
      if (n !== 2) throw new Error(`${n} stage(s) validé(s) importé(s) ; ${await notes(p)}`);
      return await notes(p);
    });
    await P.step('DEVE (cmartin)', 'Prévisualise historique_erreurs.xlsx (adresse inconnue, dates illisibles)', 'Avertissements affichés ; la ligne à adresse inconnue n\'est pas proposée', async (st) => {
      const p = await P.page(st, 'cmartin');
      await L.go(p, `/mod/stage/import_historical.php?id=${cm}`);
      await p.setInputFiles('input[name=xlsxfile]', F('historique_erreurs.xlsx'));
      await p.selectOption('select[name=epthemeid]', '1');
      await L.clickNav(p, p.getByRole('button', { name: 'Analyser et prévisualiser' }));
      const t = await body(p);
      if (!/inconnu@example\.com/.test(t)) throw new Error('Adresse inconnue non signalée');
      if (!/dates non reconnues|Dates non reconnues/i.test(t)) throw new Error('Dates illisibles non signalées');
      const m = t.match(/Prévisualisation : (\d+) stage/);
      const confirm = p.getByRole('button', { name: /Confirmer l.import/ });
      if (await confirm.count()) await L.clickNav(p, confirm);
      if (count("e.structure LIKE '%Adresse inconnue%'")) throw new Error('Ligne à adresse inconnue importée');
      return `prévisualisation : ${m ? m[1] : '?'} stage(s) ; ${(t.match(/\d+ avertissement\(s\)[^.]*/) || [''])[0]}`;
    }, { soft: true });

    // ---------------------------------------------------------------- StageVet
    await P.step('DEVE (cmartin)', 'Importe stagevet_ok.csv (« Importer un export StageVet »)', 'Stage créé au statut de convention « Signée (StageVet) »', async (st) => {
      const p = await P.page(st, 'cmartin');
      await upload(p, `/mod/stage/import_stagevet.php?id=${cm}`, 'csvfile', F('stagevet_ok.csv'), 'Importer');
      const id = S.lastEntry('tpetit', 'StageVet E2E Clinique du Mont');
      if (!id || S.entry(id).conventionstatus !== 4) throw new Error(`Stage ${id} ; ${await notes(p)}`);
      return await notes(p);
    });
    await P.step('DEVE (cmartin)', 'Importe stagevet_erreurs.csv (ligne sans dates, thématique inconnue)', 'Lignes en erreur signalées et ignorées ; ligne valide importée', async (st) => {
      const p = await P.page(st, 'cmartin');
      await upload(p, `/mod/stage/import_stagevet.php?id=${cm}`, 'csvfile', F('stagevet_erreurs.csv'), 'Importer');
      const n = await notes(p) || (await body(p)).slice(0, 600);
      if (count("e.structure IN ('StageVet E2E Sans dates','StageVet E2E Thème inconnu')")) throw new Error('Ligne en erreur importée : ' + n);
      if (!count("e.structure='StageVet E2E Ligne valide'")) throw new Error('Ligne valide non importée : ' + n);
      if (!/Thématique inexistante|thématique/i.test(n)) throw new Error('Thématique inconnue non signalée : ' + n);
      return n;
    }, { soft: true });

    // ---------------------------------------------------------------- Organismes proposés
    let filled = null;
    await P.step('DEVE (cmartin)', 'Télécharge le modèle Excel des organismes (« Animaux de production »), y ajoute un organisme et une place, l\'importe',
      '« 1 organisme(s) ajouté(s), N mis à jour » ; nouvel organisme listé', async (st) => {
        const p = await P.page(st, 'cmartin');
        await L.go(p, `/mod/stage/placement_import.php?id=${cm}&themeid=${S.THEMES.production}`);
        const f = await L.download(p, p.getByRole('link', { name: 'Télécharger le modèle Excel' }));
        filled = path.join(L.OUT, 'files', 'organismes_modele_complete.xlsx');
        const out = execFileSync('python3', ['-I', path.join(__dirname, '..', 'fixtures', 'fill_placement_template.py'), f.file, filled]).toString();
        const before = Number(L.sqlval(`SELECT COUNT(*) FROM mdl_stage_placement_offer WHERE themeid=${S.THEMES.production}`));
        await upload(p, `/mod/stage/placement_import.php?id=${cm}&themeid=${S.THEMES.production}`, 'xlsxfile', filled, 'Importer');
        const n = await notes(p);
        const after = Number(L.sqlval(`SELECT COUNT(*) FROM mdl_stage_placement_offer WHERE themeid=${S.THEMES.production}`));
        if (after !== before + 1 || !/1 organisme\(s\) ajouté\(s\)/.test(n)) throw new Error(`Organismes ${before} → ${after} ; ${n}`);
        await L.go(p, `/mod/stage/placement_offers.php?id=${cm}&themeid=${S.THEMES.production}`);
        await L.expectText(p, 'Import E2E Clinique du modèle');
        return `${n} ; ${out.trim().replace(/\n/g, ' ; ')}`;
      });
    await P.step('DEVE (cmartin)', 'Réimporte le même classeur', '« 0 organisme(s) ajouté(s) », organismes mis à jour, aucun doublon', async (st) => {
      const p = await P.page(st, 'cmartin');
      const before = Number(L.sqlval(`SELECT COUNT(*) FROM mdl_stage_placement_offer WHERE themeid=${S.THEMES.production}`));
      await upload(p, `/mod/stage/placement_import.php?id=${cm}&themeid=${S.THEMES.production}`, 'xlsxfile', filled, 'Importer');
      const n = await notes(p);
      const after = Number(L.sqlval(`SELECT COUNT(*) FROM mdl_stage_placement_offer WHERE themeid=${S.THEMES.production}`));
      const dup = L.sqlval(`SELECT COUNT(*) FROM (SELECT name FROM mdl_stage_placement_offer WHERE themeid=${S.THEMES.production} GROUP BY name HAVING COUNT(*)>1) x`);
      if (after !== before || dup !== '0' || !/0 organisme\(s\) ajouté\(s\)/.test(n)) throw new Error(`Organismes ${before} → ${after}, doublons ${dup} ; ${n}`);
      return n;
    }, { soft: true });
    await P.step('DEVE (cmartin)', 'Importe organismes_erreurs.xlsx (SIRET faux, courriel faux, dates fausses, nom manquant)', 'Erreurs affichées par ligne ; aucun organisme erroné créé', async (st) => {
      const p = await P.page(st, 'cmartin');
      await upload(p, `/mod/stage/placement_import.php?id=${cm}&themeid=${S.THEMES.production}`, 'xlsxfile', F('organismes_erreurs.xlsx'), 'Importer');
      const n = await notes(p);
      for (const re of [/SIRET/i, /courriel/i, /date/i, /nom de l'organisme manquant/i]) if (!re.test(n)) throw new Error(`Erreur non signalée (${re}) : ${n}`);
      const bad = Number(L.sqlval(`SELECT COUNT(*) FROM mdl_stage_placement_offer WHERE name IN ('Import E2E SIRET faux','Import E2E Courriel faux','Import E2E Dates fausses')`));
      if (bad) throw new Error(`${bad} organisme(s) erroné(s) créé(s)`);
      const valid = L.sqlval("SELECT COUNT(*) FROM mdl_stage_placement_offer WHERE name='Import E2E Organisme valide'");
      return `${n} ; ligne valide ${valid === '1' ? 'importée' : 'non importée (fichier refusé en bloc)'}`;
    }, { soft: true });

    // ---------------------------------------------------------------- Mobilités d'études
    await P.step('DEVE (cmartin)', 'Importe mobilites_ok.xlsx (« Import Excel des mobilités d\'études »)', '« validées : 2 » ; mobilité affichée à l\'étudiante', async (st) => {
      const p = await P.page(st, 'cmartin');
      await upload(p, `/mod/stage/study_mobility_import.php?id=${cm}`, 'xlsxfile', F('mobilites_ok.xlsx'), 'Importer');
      const n = await notes(p);
      if (!/validées : 2/.test(n)) throw new Error('Bilan : ' + n);
      const s = await P.page(st, 'cleroy');
      await L.go(s, `/mod/stage/view.php?id=${cm}`);
      await L.expectText(s, 'Université de Liège');
      return n;
    });
    await P.step('DEVE (cmartin)', 'Importe mobilites_erreurs.xlsx (adresse inconnue, lieu manquant, valeur non reconnue)', 'Lignes signalées ; seule la ligne valide est prise en compte', async (st) => {
      const p = await P.page(st, 'cmartin');
      await upload(p, `/mod/stage/study_mobility_import.php?id=${cm}`, 'xlsxfile', F('mobilites_erreurs.xlsx'), 'Importer');
      const n = await notes(p);
      for (const re of [/inconnu@example\.com/, /lieu manquant/, /peut-être/]) if (!re.test(n)) throw new Error(`Non signalé (${re}) : ${n}`);
      if (!/validées : 1/.test(n)) throw new Error('Bilan : ' + n);
      return n;
    }, { soft: true });

    // ---------------------------------------------------------------- Référents
    await P.step('DEVE (cmartin)', 'Importe referents_ok.csv (« Enseignants référents > Importer un fichier CSV »)', '« 2 étudiant(s) mis à jour » ; Emma Fournier rattachée à Julie Bernard', async (st) => {
      const p = await P.page(st, 'cmartin');
      await upload(p, `/mod/stage/teachers_import.php?id=${cm}`, 'csvfile', F('referents_ok.csv'), 'Importer');
      const n = await notes(p);
      if (!/2 étudiant\(s\) mis à jour/.test(n)) throw new Error('Bilan : ' + n);
      await L.go(p, `/mod/stage/teachers.php?id=${cm}`);
      const row = (await p.locator('tr', { hasText: 'Emma Fournier' }).first().innerText()).replace(/\s+/g, ' ');
      if (!/Julie Bernard/.test(row)) throw new Error('Ligne : ' + row);
      return n;
    });
    await P.step('DEVE (cmartin)', 'Importe referents_erreurs.csv (référent inconnu, étudiant inconnu)', 'Lignes signalées ; attribution existante de Louis Girard conservée', async (st) => {
      const p = await P.page(st, 'cmartin');
      await upload(p, `/mod/stage/teachers_import.php?id=${cm}`, 'csvfile', F('referents_erreurs.csv'), 'Importer');
      const n = await notes(p);
      if (!/inconnu@example\.com/.test(n) || !/personne@example\.com/.test(n)) throw new Error('Erreurs : ' + n);
      await L.go(p, `/mod/stage/teachers.php?id=${cm}`);
      const row = (await p.locator('tr', { hasText: 'Louis Girard' }).first().innerText()).replace(/\s+/g, ' ');
      if (!/Julie Bernard/.test(row)) throw new Error('Attribution de Louis Girard perdue : ' + row);
      return n;
    }, { soft: true });

    // ---------------------------------------------------------------- Reprise d'une autre activité
    await P.step('DEVE (cmartin)', 'Promotion 2032 : « Importer depuis un autre cours » sans rien cocher', 'Formulaire refusé (rien de sélectionné)', async (st) => {
      const p = await P.page(st, 'cmartin');
      await L.go(p, '/mod/stage/administration_import.php?id=6');
      for (const c of ['importthemes', 'importtemplates', 'importlogos', 'importemails', 'importestablishment']) await p.uncheck(`#id_${c}`);
      await p.click('#id_submitbutton');
      await p.waitForLoadState('load');
      await p.waitForTimeout(500);
      if (L.sqlval('SELECT COUNT(*) FROM mdl_stage_theme WHERE stageid=3') !== '0') throw new Error('Thématiques importées');
      await L.expectText(p, /Instance source/);
    }, { soft: true });
    await P.step('DEVE (cmartin)', 'Promotion 2032 : reprend thématiques, gabarits et établissement de la promotion 2030', 'Message de bilan ; 5 thématiques et 2 gabarits visibles dans la promotion 2032', async (st) => {
      const p = await P.page(st, 'cmartin');
      await L.go(p, '/mod/stage/administration_import.php?id=6');
      await p.selectOption('#id_sourcestageid', '1');
      for (const c of ['importthemes', 'importtemplates', 'importestablishment']) await p.check(`#id_${c}`);
      for (const c of ['importlogos', 'importemails']) await p.uncheck(`#id_${c}`);
      await L.clickNav(p, '#id_submitbutton');
      const n = await notes(p);
      await L.go(p, '/mod/stage/themes.php?id=6');
      await L.expectText(p, 'Animaux de compagnie');
      await L.go(p, '/mod/stage/convention_templates.php?id=6');
      await L.expectText(p, 'Convention standard (France)');
      return `${n} ; thématiques en base : ${L.sqlval('SELECT COUNT(*) FROM mdl_stage_theme WHERE stageid=3')}`;
    });
    await P.step('DEVE (cmartin)', 'Refait la même reprise des thématiques', 'Pas de thématique en double', async (st) => {
      const p = await P.page(st, 'cmartin');
      await L.go(p, '/mod/stage/administration_import.php?id=6');
      await p.selectOption('#id_sourcestageid', '1');
      for (const c of ['importtemplates', 'importlogos', 'importemails', 'importestablishment']) await p.uncheck(`#id_${c}`);
      await p.check('#id_importthemes');
      await L.clickNav(p, '#id_submitbutton');
      const dup = L.sqlval('SELECT COUNT(*) FROM (SELECT name FROM mdl_stage_theme WHERE stageid=3 GROUP BY name HAVING COUNT(*)>1) x');
      const n = await notes(p);
      if (dup !== '0') throw new Error(`${dup} thématique(s) en double après la seconde reprise ; ${n}`);
      return n;
    }, { soft: true });
  },
};
