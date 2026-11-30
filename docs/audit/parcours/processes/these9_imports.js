// Thèses 9 : imports de mod_these / mod_thesesynthesis (dossiers, validations des études, annuaire du
// jury, transfert de paramètres vers une autre activité).
const fs = require('fs');
const path = require('path');
const L = require('../lib');
const T = require('../theselib');

const FIX = path.join(__dirname, '..', 'fixtures', 'these');
const F = (n) => path.join(FIX, n);
const notes = async (p) => (await p.locator('.alert').allInnerTexts()).map((s) => s.replace(/\s+/g, ' ').replace(/×?\s*Dismiss this notification/, '').trim()).filter(Boolean).join(' / ');
const mainText = async (p) => (await L.text(p, '#region-main')).replace(/\s+/g, ' ');

async function importFile(p, url, field, file, dryrun) {
  await L.go(p, url);
  await L.uploadFile(p, field, file);
  const d = p.locator('#id_dryrun');
  if (await d.count()) { if (dryrun) await d.check(); else await d.uncheck(); }
  await L.clickNav(p, '#id_submitbutton');
}

module.exports = {
  id: 'these9_imports',
  title: "Thèses 9 — Imports : dossiers, validations des études (A6/DEFV), annuaire du jury, transfert des paramètres",
  notes: "Fichiers dans fixtures/these/. Trois comptes sans dossier (e2eimp1..3) sont créés par l'outil d'import " +
    "d'utilisateurs de Moodle en CLI. Le transfert de paramètres exige une seconde activité « Gestion des thèses » : " +
    "l'administrateur l'ajoute au cours THESES par le formulaire d'ajout d'activité de Moodle.",
  async run(P) {
    let newcm = 0;
    let json = null;

    await P.step('Préparation (CLI)', 'Crée trois comptes étudiants sans dossier (uploaduser.php)', 'Comptes e2eimp1..3 inscrits au cours THESES', async () => {
      L.php(['admin/tool/uploaduser/cli/uploaduser.php', `--file=${F('utilisateurs_import.csv')}`, '--uutype=0', '--uupasswordnew=0']);
      const n = L.sqlval("SELECT COUNT(*) FROM mdl_user WHERE username LIKE 'e2eimp%'");
      if (n !== '3') throw new Error(n + ' compte(s)');
    });

    // ---------------------------------------------------------------- Dossiers
    await P.step('DEVE (sbonnet)', 'Importe dossiers_ok.csv : simulation puis import', 'Simulation « 1 importable » sans création ; import : dossier « Corrections demandées » avec date, lieu, mention, visible au tableau de bord', async (st) => {
      const p = await P.page(st, 'sbonnet');
      await importFile(p, T.url('import.php'), 'csvfile', F('dossiers_ok.csv'), true);
      await L.expectText(p, /Simulation : 1 dossier\(s\) importable\(s\), 0 ligne\(s\) en erreur/, 'body');
      if (T.dossierOf('e2eimp1')) throw new Error('Dossier créé par la simulation');
      await importFile(p, T.url('import.php'), 'csvfile', F('dossiers_ok.csv'), false);
      await L.expectText(p, /1 dossier\(s\) importé\(s\), 0 ligne\(s\) en erreur/, 'body');
      const id = T.dossierOf('e2eimp1');
      const r = L.sql(`SELECT status, devenumber, defenselocation, mention, to_char(to_timestamp(defensedate) AT TIME ZONE 'Europe/Paris','DD/MM/YYYY HH24:MI') FROM mdl_these_dossier WHERE id=${id}`)[0];
      if (Number(r[0]) !== T.STATUS.CORRECTIONS || r[4] !== '12/06/2025 10:30') throw new Error('Dossier importé : ' + r.join(' | '));
      await L.go(p, T.url('dashboard.php', { search: 'Import E2E' }));
      await L.expectText(p, 'Import E2E : soutenue avec corrections');
      return r.join(' | ');
    });
    await P.step('DEVE (sbonnet)', 'Importe dossiers_erreurs.csv (dossier existant, étudiant inconnu, titre manquant, date illisible, mention inconnue) : simulation puis import',
      'Chaque ligne signalée avec son motif ; aucun dossier créé', async (st) => {
        const p = await P.page(st, 'sbonnet');
        const before = L.sqlval('SELECT COUNT(*) FROM mdl_these_dossier');
        await importFile(p, T.url('import.php'), 'csvfile', F('dossiers_erreurs.csv'), true);
        const t = await mainText(p);
        for (const re of [/déjà un dossier/, /introuvable : personne|Utilisateur introuvable/, /Titre manquant/, /Date de soutenance manquante ou illisible/, /Mention inconnue : passable/]) {
          if (!re.test(t)) throw new Error(`Motif absent (${re}) : ${t.slice(0, 600)}`);
        }
        await importFile(p, T.url('import.php'), 'csvfile', F('dossiers_erreurs.csv'), false);
        await L.expectText(p, /0 dossier\(s\) importé\(s\), 5 ligne\(s\) en erreur/, 'body');
        if (L.sqlval('SELECT COUNT(*) FROM mdl_these_dossier') !== before) throw new Error('Dossier(s) créé(s)');
      });

    // ---------------------------------------------------------------- Validations des études
    await P.step('DEVE (sbonnet)', 'Importe a6_ok.csv (« Importer les validations des études ») : simulation puis import', '2 validations enregistrées ; dates affichées dans « Validation des études »', async (st) => {
      const p = await P.page(st, 'sbonnet');
      await importFile(p, T.url('a6import.php'), 'a6file', F('a6_ok.csv'), true);
      const sim = await notes(p);
      const zoe = L.sqlval("SELECT id FROM mdl_user WHERE username='zoe'");
      await importFile(p, T.url('a6import.php'), 'a6file', F('a6_ok.csv'), false);
      const n = await notes(p);
      if (!/2 validation\(s\) enregistrée\(s\), 0 ligne\(s\) en erreur/.test(n)) throw new Error(n);
      await L.go(p, T.url('a6.php'));
      const row = (await p.locator('tr', { hasText: 'Zoé Mercier' }).first().innerText()).replace(/\s+/g, ' ');
      if (!/3 juillet 2026|03\/07\/2026/.test(row)) throw new Error('Ligne : ' + row);
      return `simulation : ${sim} ; ${n} ; ${row}`;
    });
    await P.step('DEVE (sbonnet)', 'Importe a6_erreurs.csv (étudiant inconnu, date impossible, école inconnue)', 'Lignes en erreur signalées ; seule la ligne valide enregistrée', async (st) => {
      const p = await P.page(st, 'sbonnet');
      await importFile(p, T.url('a6import.php'), 'a6file', F('a6_erreurs.csv'), false);
      const t = await mainText(p);
      for (const re of [/personne/, /Date illisible : « 31\/02\/2026 »/, /École inconnue : « Paris »/]) if (!re.test(t)) throw new Error(`Non signalé (${re}) : ${t.slice(0, 500)}`);
      const n = await notes(p);
      if (!/1 validation\(s\) enregistrée\(s\), 3 ligne\(s\) en erreur/.test(n)) throw new Error(n);
      const hugo = L.sqlval("SELECT COUNT(*) FROM mdl_these_a6 a JOIN mdl_user u ON u.id=a.userid WHERE u.username IN ('hugo','nathan')");
      return `${n} ; enregistrements pour les lignes en erreur : ${hugo}`;
    }, { soft: true });

    // ---------------------------------------------------------------- Annuaire du jury
    await P.step('DEVE (sbonnet)', 'Importe jury_ok.csv dans l\'annuaire du jury (Suivi des thèses)', '« 1 enseignant(s) ajouté(s), 1 mis à jour » ; Pr MARTINEAU listée, Dr CURIE mise à jour', async (st) => {
      const p = await P.page(st, 'sbonnet');
      await importFile(p, `/mod/thesesynthesis/jurors.php?id=${T.SYNTH}`, 'csvfile', F('jury_ok.csv'), false);
      const n = await notes(p);
      if (!/1 enseignant\(s\) ajouté\(s\), 1 mis à jour/.test(n)) throw new Error(n);
      await L.go(p, `/mod/thesesynthesis/jurors.php?id=${T.SYNTH}`);
      await L.expectText(p, 'MARTINEAU');
      const curie = L.sql("SELECT status, COALESCE(discipline,'') FROM mdl_these_juror WHERE email='curie@example.org'")[0];
      if (curie[0] !== 'mcfhdr') throw new Error('Dr CURIE : ' + curie.join(' | '));
      return n;
    });
    await P.step('DEVE (sbonnet)', 'Importe jury_erreurs.csv (titre, statut, adresse incorrects)', 'Trois lignes ignorées et signalées ; la ligne valide ajoutée', async (st) => {
      const p = await P.page(st, 'sbonnet');
      await importFile(p, `/mod/thesesynthesis/jurors.php?id=${T.SYNTH}`, 'csvfile', F('jury_erreurs.csv'), false);
      const n = await notes(p);
      for (const l of [3, 4, 5]) if (!new RegExp(`Ligne ${l} ignorée`).test(n)) throw new Error(`Ligne ${l} non signalée : ${n}`);
      const bad = L.sqlval("SELECT COUNT(*) FROM mdl_these_juror WHERE lastname IN ('TITRE','STATUT','ADRESSE')");
      if (bad !== '0') throw new Error(`${bad} ligne(s) erronée(s) importée(s)`);
      if (L.sqlval("SELECT COUNT(*) FROM mdl_these_juror WHERE lastname='VALIDE'") !== '1') throw new Error('Ligne valide non importée');
      return n;
    }, { soft: true });

    // ---------------------------------------------------------------- Transfert des paramètres
    await P.step('DEVE (sbonnet)', 'Exporte les paramètres de l\'activité (« Transfert des paramètres > Télécharger le fichier de paramètres »)', 'Fichier JSON téléchargé', async (st) => {
      const p = await P.page(st, 'sbonnet');
      await L.go(p, T.url('settingstransfer.php'));
      for (const c of ['exportactivity', 'exportemails', 'exportgriditems', 'exportquestions', 'exportdoctemplates', 'exportdocimages']) {
        const b = p.locator(`#id_${c}`);
        if (await b.count()) await b.check();
      }
      const f = await L.download(p, p.locator('#id_exportbutton'));
      json = path.join(L.OUT, 'files', 'parametres_export.json');
      fs.copyFileSync(f.file, json);
      const data = JSON.parse(fs.readFileSync(json, 'utf8'));
      return `${f.name} (${f.size} o), clés : ${Object.keys(data).join(', ')}`;
    });

    await P.step('Administrateur (admin)', 'Ajoute une seconde activité « Gestion des thèses » au cours THESES', 'Activité créée', async (st) => {
      const p = await P.page(st, 'admin');
      const course = L.sqlval("SELECT id FROM mdl_course WHERE shortname='THESES'");
      await L.go(p, `/course/modedit.php?add=these&course=${course}&section=0&return=0`);
      await p.fill('#id_name', 'Thèses E2E – promotion 2027');
      await L.clickNav(p, '#id_submitbutton2');
      newcm = Number(L.sqlval("SELECT cm.id FROM mdl_course_modules cm JOIN mdl_modules m ON m.id=cm.module AND m.name='these' JOIN mdl_these t ON t.id=cm.instance WHERE t.name='Thèses E2E – promotion 2027'"));
      if (!newcm) throw new Error('Activité non créée : ' + (await notes(p)));
      return `cm ${newcm}`;
    });

    await P.step('DEVE (sbonnet)', 'Dans la nouvelle activité, importe un fichier de paramètres invalide', 'Fichier refusé, aucun paramètre remplacé', async (st) => {
      const p = await P.page(st, 'sbonnet');
      await L.go(p, `/mod/these/settingstransfer.php?id=${newcm}`);
      await p.selectOption('#id_source', 'file');
      await L.uploadFile(p, 'settingsfile', F('parametres_invalide.json'));
      for (const c of ['activity', 'emails', 'griditems', 'questions']) await p.check(`#id_${c}`);
      await p.check('#id_confirmreplace');
      await L.clickNav(p, '#id_submitbutton');
      const t = (await notes(p)) + ' ' + (await p.locator('.invalid-feedback:visible').allInnerTexts()).join(' ');
      if (!/invalide|illisible|non reconnu|incorrect|format|n'est pas un fichier/i.test(t)) throw new Error('Message : ' + t);
      return t.trim();
    }, { soft: true });

    await P.step('DEVE (sbonnet)', 'Dans la nouvelle activité, importe le fichier exporté (tous les groupes, confirmation du remplacement)', 'Bilan du transfert ; paramètres de l\'établissement repris (nom, signataire)', async (st) => {
      const p = await P.page(st, 'sbonnet');
      await L.go(p, `/mod/these/settingstransfer.php?id=${newcm}`);
      await p.selectOption('#id_source', 'file');
      await L.uploadFile(p, 'settingsfile', json);
      for (const c of ['activity', 'emails', 'griditems', 'questions', 'doctemplates', 'docimages']) await p.check(`#id_${c}`);
      await p.check('#id_confirmreplace');
      await L.clickNav(p, '#id_submitbutton');
      const n = await notes(p);
      const inst = L.sql(`SELECT establishmentname, signatoryname FROM mdl_these WHERE id=(SELECT instance FROM mdl_course_modules WHERE id=${newcm})`)[0];
      if (inst[0] !== 'VetAgro Sup' || inst[1] !== 'Pr Emmanuelle Soubeyran') throw new Error(`Activité : ${inst.join(' | ')} ; ${n}`);
      return n;
    });
  },
};
