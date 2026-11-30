// Thèses 10 : comportements ajoutés par la branche corrigée (2026112900).
const path = require('path');
const L = require('../lib');
const T = require('../theselib');

const FIX = path.join(__dirname, '..', 'fixtures', 'these');
const notes = async (p) => (await p.locator('.alert').allInnerTexts()).map((s) => s.replace(/\s+/g, ' ').replace(/×?\s*Dismiss this notification/, '').trim()).filter(Boolean).join(' / ');

async function addSynthesis(p, courseshort, name) {
  const existing = Number(L.sqlval(`SELECT cm.id FROM mdl_course_modules cm JOIN mdl_modules m ON m.id=cm.module AND m.name='thesesynthesis'
    JOIN mdl_thesesynthesis s ON s.id=cm.instance WHERE s.name='${name.replace(/'/g, "''")}'`));
  if (existing) return existing;
  const course = L.sqlval(`SELECT id FROM mdl_course WHERE shortname='${courseshort}'`);
  await L.go(p, `/course/modedit.php?add=thesesynthesis&course=${course}&section=0&return=0`);
  await p.fill('#id_name', name);
  await L.clickNav(p, '#id_submitbutton2');
  const cm = Number(L.sqlval(`SELECT cm.id FROM mdl_course_modules cm JOIN mdl_modules m ON m.id=cm.module AND m.name='thesesynthesis'
    JOIN mdl_thesesynthesis s ON s.id=cm.instance WHERE s.name='${name.replace(/'/g, "''")}'`));
  if (!cm) throw new Error('Suivi non créé : ' + (await notes(p)));
  return cm;
}

// Le jury du jeu de données n'a que deux membres votants (président et Dr CURIE ; Luc Petit est
// invité) alors que l'activité en exige trois : le formulaire de modification refuse tout
// enregistrement tant que le jury n'est pas corrigé. Le membre invité devient membre votant.
async function fixJury(p) {
  const edit = p.locator('#id_juryedit');
  if (!(await edit.count())) return;
  if (!(await edit.isChecked())) await edit.check();
  await p.selectOption('select[name="juryrole[3]"]', 'member');
}

module.exports = {
  id: 'these10_corrections',
  title: 'Thèses 10 — Branche corrigée : liaison du suivi, signatures invalidées, documents modifiés pendant la signature, jury de l\'étudiant, recherche tronquée',
  notes: "Processus ajouté pour la version 2026112900 (commits ea71589, d576d16, ddeae44, 202569b). L'agent de la bibliothèque " +
    "(blefort) devient enseignant éditeur du cours PROMO-2032 par l'outil d'import d'utilisateurs de Moodle en CLI " +
    "(fixtures/these/enseignant_editeur.csv). Dossier de Léa Fontaine (validé par la DEVE, tout signé) pour les signatures.",
  async run(P) {
    const lea = T.IDS.lea;

    await P.step('Préparation (CLI)', "Inscrit l'agent de la bibliothèque (blefort) comme enseignant éditeur du cours PROMO-2032", 'Rôle attribué', async () => {
      L.php(['admin/tool/uploaduser/cli/uploaduser.php', `--file=${path.join(FIX, 'enseignant_editeur.csv')}`, '--uutype=3', '--uupasswordnew=0']);
      const r = L.sqlval(`SELECT COUNT(*) FROM mdl_role_assignments ra JOIN mdl_context x ON x.id=ra.contextid AND x.contextlevel=50
        JOIN mdl_course c ON c.id=x.instanceid AND c.shortname='PROMO-2032' JOIN mdl_role r ON r.id=ra.roleid AND r.shortname='editingteacher'
        JOIN mdl_user u ON u.id=ra.userid AND u.username='blefort'`);
      if (r !== '1') throw new Error('Rôle non attribué');
    });

    await P.step('Bibliothèque (blefort)', 'Ajoute un « Suivi des thèses » au cours PROMO-2032 et ouvre « Promotions suivies »',
      "L'activité « Thèses d'exercice vétérinaire » n'est pas proposée à la liaison", async (st) => {
        const p = await P.page(st, 'blefort');
        const cm = await addSynthesis(p, 'PROMO-2032', 'Suivi E2E bibliothèque');
        await L.go(p, `/mod/thesesynthesis/administration.php?id=${cm}`);
        const t = (await L.text(p, '#region-main')).replace(/\s+/g, ' ');
        if (/Thèses d'exercice vétérinaire/.test(t) || await p.locator('input[name="thesecmid[]"]').count()) throw new Error('Activité proposée : ' + t.slice(0, 300));
        return t.slice(0, 200);
      });

    await P.step('DEVE (sbonnet)', 'Ajoute un « Suivi des thèses » au cours SUIVI et ouvre « Promotions suivies »', "L'activité « Thèses d'exercice vétérinaire » est proposée", async (st) => {
      const p = await P.page(st, 'sbonnet');
      const cm = await addSynthesis(p, 'SUIVI', 'Suivi E2E DEVE');
      await L.go(p, `/mod/thesesynthesis/administration.php?id=${cm}`);
      await L.expectText(p, "Thèses d'exercice vétérinaire");
    });

    await P.step('DEVE (sbonnet)', 'Modifie le titre du dossier de Léa Fontaine, dont les documents sont signés (« Modifier le dossier »)',
      'Avertissement listant les signatures annulées ; signatures à reprendre (jury complété au passage : le jeu de données n\'a que 2 votants)', async (st) => {
        const p = await P.page(st, 'sbonnet');
        const before = L.sqlval(`SELECT COUNT(*) FROM mdl_these_signature WHERE dossierid=${lea} AND timesigned>0`);
        await L.go(p, T.url('edit.php', { dossierid: lea }));
        await L.expandAll(p);
        await p.fill('#id_title', 'Teigne du chat en refuge : prévalence et facteurs de risque (titre corrigé E2E)');
        await fixJury(p);
        await L.clickNav(p, '#id_submitbutton');
        const n = await notes(p);
        if (!/signatures sont annulées/.test(n)) throw new Error('Pas d\'avertissement : ' + n);
        const after = L.sqlval(`SELECT COUNT(*) FROM mdl_these_signature WHERE dossierid=${lea} AND timesigned>0`);
        return `${n} (signatures en base : ${before} → ${after})`;
      });

    await P.step('Président du jury (sans compte) et DEVE (sbonnet)', 'Le président ouvre sa page de signature (lien régénéré en CLI) ; la DEVE modifie le titre ; le président signe',
      'Rien n\'est signé : message « Les documents à signer ont changé… », documents réaffichés ; nouvelle signature acceptée', async (st) => {
        const token = T.newSignatureToken(lea, 'president');
        const s = await P.page(st, null);
        await L.go(s, `/mod/these/sign.php?token=${token}`);
        await T.sign(s);
        const d = await P.page(st, 'sbonnet');
        await L.go(d, T.url('edit.php', { dossierid: lea }));
        await L.expandAll(d);
        await d.fill('#id_title', 'Teigne du chat en refuge : prévalence et facteurs de risque (seconde correction E2E)');
        await L.clickNav(d, '#id_submitbutton');
        st.page = s;
        await L.clickNav(s, s.locator('input[type=submit]:not([name=cancel])').first());
        const pending = () => L.sqlval(`SELECT COUNT(*) FROM mdl_these_signature WHERE dossierid=${lea} AND slot='president' AND timesigned=0`);
        if (pending() === '0') throw new Error('Signature acceptée malgré la modification');
        await L.expectText(s, /Les documents à signer ont changé/, 'body');
        await L.expectText(s, 'seconde correction E2E', 'body');
        await T.sign(s);
        await L.clickNav(s, s.locator('input[type=submit]:not([name=cancel])').first());
        if (pending() !== '0') throw new Error('Seconde signature non enregistrée');
        return 'refus puis signature';
      });

    await P.step('Étudiant (arthur)', 'Redépose son dossier de soutenance avec sa propre adresse comme membre du jury', 'Formulaire refusé (« L\'étudiant ne peut pas faire partie de son jury »)', async (st) => {
      const p = await P.page(st, 'arthur');
      await L.go(p, T.url('defense.php', { dossierid: T.IDS.arthur }));
      await L.expandAll(p);
      await p.selectOption('select[name="juryrole[3]"]', 'member');
      await p.selectOption('select[name="jurorid[3]"]', '0');
      await p.fill('input[name="juryname[3]"]', 'Arthur Blanc');
      await p.fill('input[name="jurytitle[3]"]', 'M.');
      await p.selectOption('select[name="jurystatus[3]"]', 'mcf');
      await p.fill('input[name="juryinstitution[3]"]', 'VetAgro Sup');
      await p.fill('input[name="juryemail[3]"]', 'arthur@example.org');
      await T.sign(p);
      await L.clickNav(p, '#id_submitdefense');
      if (T.dossier(T.IDS.arthur).status !== T.STATUS.DEFENSE_RETURNED) throw new Error('Dossier soumis : statut ' + T.dossier(T.IDS.arthur).status);
      await L.expectText(p, /ne peut pas faire partie de son jury/, 'body');
      const inJury = L.sqlval(`SELECT COUNT(*) FROM mdl_these_jury WHERE dossierid=${T.IDS.arthur} AND email='arthur@example.org'`);
      if (inJury !== '0') throw new Error("L'adresse de l'étudiant est enregistrée dans le jury");
    });

    await P.step('DEVE (sbonnet)', 'Recherche du Suivi des thèses avec 15 mots', 'Avertissement de troncature, pas d\'erreur', async (st) => {
      const p = await P.page(st, 'sbonnet');
      const q = 'chat chien cheval bovins lapin douleur gériatrie analgésie antibiorésistance leptospirose zoonoses refuge teigne obésité veau';
      await L.go(p, `/mod/thesesynthesis/search.php?id=${T.SYNTH}&q=${encodeURIComponent(q)}&search=1`);
      const t = (await L.text(p, 'body')).replace(/\s+/g, ' ');
      if (!/Recherche limitée aux 10 premiers mots/.test(t)) throw new Error('Pas d\'avertissement de troncature');
      return (t.match(/Recherche limitée[^.]*\./) || [''])[0];
    });
  },
};
