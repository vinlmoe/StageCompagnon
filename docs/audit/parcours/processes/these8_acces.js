// Thèses 8 : contrôles d'accès.
const L = require('../lib');
const T = require('../theselib');

module.exports = {
  id: 'these8_acces',
  title: "Thèses 8 — Contrôles d'accès : dossier d'un autre étudiant, dossiers d'un autre directeur, jeton invalide",
  async run(P) {
    const denied = [
      ['Étudiant (lucas)', "Ouvre le dossier de Hugo Petit par son URL", 'lucas', T.url('dossier.php', { dossierid: T.IDS.hugo })],
      ['Étudiant (lucas)', 'Ouvre le PDF du dépôt de sujet de Hugo Petit', 'lucas', T.url('document.php', { dossierid: T.IDS.hugo, type: 'subject' })],
      ['Étudiant (lucas)', "Ouvre la page de validation (review.php) d'un autre dossier", 'lucas', T.url('review.php', { dossierid: T.IDS.ines })],
      ['Étudiant (lucas)', "Ouvre le questionnaire d'un autre étudiant", 'lucas', T.url('questionnaire.php', { dossierid: T.IDS.hugo })],
      ['Directeur (mleroy)', "Ouvre le dossier de Hugo Petit (dirigé par Hélène Durand)", 'mleroy', T.url('dossier.php', { dossierid: T.IDS.hugo })],
      ['Directeur (mleroy)', "Ouvre la validation du sujet de Hugo Petit", 'mleroy', T.url('review.php', { dossierid: T.IDS.hugo })],
      ['Signataire sans compte', 'Ouvre la page de signature avec un jeton invalide', null, '/mod/these/sign.php?token=' + 'a'.repeat(64)],
      ['Signataire sans compte', 'Ouvre la page de signature avec un jeton vide', null, '/mod/these/sign.php?token='],
      ['Membre du jury sans compte', "Ouvre l'accès jury avec un jeton invalide", null, '/mod/these/jury.php?token=' + 'b'.repeat(40)],
    ];

    await P.step('Directeur (mleroy)', 'Ouvre son tableau de bord', 'Seul le dossier de Clara Morel (qu\'il dirige) est listé', async (st) => {
      const p = await P.page(st, 'mleroy');
      await L.go(p, T.url('view.php'));
      await L.expectText(p, 'Clara Morel');
      for (const n of ['Hugo Petit', 'Lucas Bernard', 'Zoé Mercier', 'Théo Lefèvre']) await L.expectNoText(p, n);
    });

    await P.step('Directrice (hdurand)', 'Ouvre son tableau de bord', "Le dossier de Clara Morel (dirigé par Marc Leroy) n'est pas listé", async (st) => {
      const p = await P.page(st, 'hdurand');
      await L.go(p, T.url('view.php'));
      await L.expectText(p, 'Hugo Petit');
      await L.expectNoText(p, 'Clara Morel');
    });

    await P.step('Étudiant (lucas)', "Ouvre l'activité", 'Seul son dossier est affiché', async (st) => {
      const p = await P.page(st, 'lucas');
      await L.go(p, T.url('view.php'));
      await L.expectText(p, 'Antibiorésistance');
      for (const n of ['Hugo Petit', 'Clara Morel', 'Prise en charge de la douleur']) await L.expectNoText(p, n);
    });

    await P.step('Étudiant (lucas)', 'Ouvre le tableau de bord de la DEVE par son URL', 'Renvoyé vers son propre dossier, aucun autre dossier listé', async (st) => {
      const p = await P.page(st, 'lucas');
      await L.go(p, T.url('dashboard.php'));
      await L.expectNoText(p, 'À traiter');
      for (const n of ['Hugo Petit', 'Clara Morel', 'Inès Moreau']) await L.expectNoText(p, n);
      return p.url();
    }, { soft: true });

    for (const [actor, action, user, url] of denied) {
      await P.step(actor, action, 'Accès refusé', async (st) => {
        const p = await P.page(st, user);
        if (url.includes('document.php')) {
          st.expectError = true;
          const f = await L.fetchAs(p, url);
          if (f.head.startsWith('%PDF')) throw new Error('PDF servi');
          return `HTTP ${f.status} ${f.type}`;
        }
        return await L.expectDenied(p, url);
      }, { soft: true });
    }
  },
};
