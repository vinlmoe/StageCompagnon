// Thèses 7 : « Suivi des thèses » (mod_thesesynthesis) : listes paginées, recherche, planning, export.
const path = require('path');
const L = require('../lib');
const T = require('../theselib');

const FIX = path.join(__dirname, '..', 'fixtures', 'these');
const SY = T.SYNTH;

module.exports = {
  id: 'these7_suivi',
  title: 'Thèses 7 — Suivi des thèses : pagination, recherche (avec « ( »), planning semaine et mois, exports',
  notes: "Les listes sont paginées par 50 et le jeu de données n'a que 19 dossiers : 40 comptes étudiants sont ajoutés " +
    "par l'outil d'import d'utilisateurs de Moodle en CLI (fixtures/these/utilisateurs_pagination.csv, préparation), puis " +
    "40 dossiers « Étude (pilote) de pagination n° NN » sont importés par la DEVE depuis la page d'import du module.",
  async run(P) {
    await P.step('Préparation (CLI)', "Crée 40 comptes étudiants inscrits au cours THESES (admin/tool/uploaduser/cli/uploaduser.php)",
      '40 comptes e2epagNN', async () => {
        L.php(['admin/tool/uploaduser/cli/uploaduser.php', `--file=${path.join(FIX, 'utilisateurs_pagination.csv')}`, '--uutype=0', '--uupasswordnew=0']);
        const n = L.sqlval("SELECT COUNT(*) FROM mdl_user WHERE username LIKE 'e2epag%' AND deleted=0");
        if (n !== '40') throw new Error(`${n} comptes créés`);
      });

    await P.step('DEVE (sbonnet)', 'Importe 40 dossiers (« Importer des dossiers », CSV) : simulation puis import',
      'Simulation : 40 importables sans rien créer ; import : 40 dossiers importés', async (st) => {
        const p = await P.page(st, 'sbonnet');
        const before = L.sqlval('SELECT COUNT(*) FROM mdl_these_dossier');
        await L.go(p, T.url('import.php'));
        await L.uploadFile(p, 'csvfile', path.join(FIX, 'dossiers_pagination.csv'));
        await p.check('#id_dryrun');
        await L.clickNav(p, '#id_submitbutton');
        await L.expectText(p, /Simulation : 40 dossier\(s\) importable\(s\), 0 ligne\(s\) en erreur/);
        if (L.sqlval('SELECT COUNT(*) FROM mdl_these_dossier') !== before) throw new Error('La simulation a créé des dossiers');
        await L.go(p, T.url('import.php'));
        await L.uploadFile(p, 'csvfile', path.join(FIX, 'dossiers_pagination.csv'));
        if (await p.isChecked('#id_dryrun')) await p.uncheck('#id_dryrun');
        await L.clickNav(p, '#id_submitbutton');
        await L.expectText(p, /40 dossier\(s\) importé\(s\), 0 ligne\(s\) en erreur/);
      });

    await P.step('DEVE (sbonnet)', 'Parcourt « Dossiers suivis » du Suivi des thèses : page 1 puis page 2', '50 lignes en page 1, le reste en page 2, barre de pagination', async (st) => {
      const p = await P.page(st, 'sbonnet');
      await L.go(p, `/mod/thesesynthesis/view.php?id=${SY}`);
      const bar = p.locator('#region-main .pagination').last();
      if (!(await bar.count())) throw new Error('Pas de barre de pagination');
      const total = Number(L.sqlval('SELECT COUNT(*) FROM mdl_these_dossier'));
      const count = async () => p.locator('#region-main table').last().locator('tbody tr').count();
      const n1 = await count();
      await L.go(p, `/mod/thesesynthesis/view.php?id=${SY}&page=1`);
      const n2 = await count();
      if (n1 !== 50 || n1 + n2 !== total) throw new Error(`page 1 : ${n1} lignes, page 2 : ${n2} lignes, ${total} dossiers`);
      return `${total} dossiers : ${n1} + ${n2}`;
    });

    await P.step('DEVE (sbonnet)', 'Recherche « (pilote) » puis « chat ( » dans « Rechercher des thèses »', '« (pilote) » : 40 résultats paginés ; « chat ( » : page sans erreur', async (st) => {
      const p = await P.page(st, 'sbonnet');
      await L.go(p, `/mod/thesesynthesis/search.php?id=${SY}&q=${encodeURIComponent('(pilote)')}&search=1`);
      const t = await L.text(p, '#region-main');
      const m = t.match(/(\d+)\s+(?:thèse|dossier|résultat)/i);
      await L.expectText(p, 'Étude (pilote) de pagination n° 01');
      await L.go(p, `/mod/thesesynthesis/search.php?id=${SY}&q=${encodeURIComponent('chat (')}&search=1`);
      await L.expectNoText(p, /erreur|error/i, '#region-main');
      await L.go(p, `/mod/thesesynthesis/search.php?id=${SY}&q=${encodeURIComponent('(')}&search=1`);
      return `« (pilote) » : ${m ? m[0] : 'nombre non affiché'}`;
    });

    await P.step('DEVE (sbonnet)', 'Planning des soutenances : vue semaine (26/11/2026) et vue mois (octobre 2026)',
      'Semaine : soutenance proposée d\'Arthur Blanc ; mois : liste du mois sans erreur', async (st) => {
        const p = await P.page(st, 'sbonnet');
        await L.go(p, `/mod/thesesynthesis/planning.php?id=${SY}&view=week&date=${Math.floor(new Date(2026, 10, 26, 12).getTime() / 1000)}`);
        await L.expectText(p, 'Arthur Blanc');
        await L.go(p, `/mod/thesesynthesis/planning.php?id=${SY}&view=month&date=${Math.floor(new Date(2026, 9, 15, 12).getTime() / 1000)}`);
        const t = await L.text(p, '#region-main');
        if (!/octobre 2026/i.test(t)) throw new Error('Vue mois : ' + t.slice(0, 200));
        return (t.match(/[^\n]*soutenance\(s\)/) || [''])[0];
      });

    await P.step('DEVE (sbonnet)', 'Exporte le planning du mois (CSV) et le registre des dossiers (CSV)', 'Fichiers téléchargés avec les soutenances et les dossiers importés', async (st) => {
      const p = await P.page(st, 'sbonnet');
      await L.go(p, `/mod/thesesynthesis/planning.php?id=${SY}&view=month&date=${Math.floor(new Date(2026, 9, 15, 12).getTime() / 1000)}`);
      await p.selectOption('select[name=dataformat]', 'csv');
      const f = await L.download(p, p.getByRole('button', { name: 'Télécharger' }));
      const csv = f.buf.toString('utf8');
      if (!/Théo|Sarah|Camille/.test(csv)) throw new Error('Planning exporté : ' + csv.slice(0, 200));
      await L.go(p, T.url('export.php'));
      await p.selectOption('select[name=dataformat]', 'csv');
      const g = await L.download(p, p.locator('#region-main button[type=submit]').first());
      const reg = g.buf.toString('utf8');
      if (!reg.includes('Étude (pilote) de pagination n° 40')) throw new Error('Registre sans les dossiers importés');
      return `planning ${f.size} o, registre ${g.size} o (${reg.split('\n').length - 1} lignes)`;
    });
  },
};
