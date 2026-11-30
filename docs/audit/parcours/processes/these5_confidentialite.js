// Thèses 5 : thèse confidentielle et embargo.
const fs = require('fs');
const L = require('../lib');
const T = require('../theselib');

const SECRET = 'Nouvelle molécule antiparasitaire';

module.exports = {
  id: 'these5_confidentialite',
  title: 'Thèses 5 — Thèse confidentielle et embargo : le sujet reste caché aux personnes sans droit',
  notes: "Thèse confidentielle : Clara Morel (directeur Marc Leroy). Personnel sans droit : « scolarite » (rôle « Scolarité " +
    "(thèses) » : voit tous les dossiers sans être DEVE ni bibliothèque). Embargo : Chloé Lambert (embargo de 12 mois demandé).",
  async run(P) {
    const clara = T.IDS.clara;

    await P.step('Personnel scolarité (scolarite)', 'Ouvre le tableau de bord', 'Ligne de Clara Morel avec « Thèse confidentielle », sans le titre', async (st) => {
      const p = await P.page(st, 'scolarite');
      await L.go(p, T.url('view.php'));
      const row = (await p.locator('tr', { hasText: 'Clara Morel' }).first().innerText()).replace(/\s+/g, ' ');
      if (!row.includes('Thèse confidentielle') || row.includes(SECRET)) throw new Error('Ligne : ' + row);
      await L.expectNoText(p, SECRET);
    });

    await P.step('Personnel scolarité (scolarite)', 'Ouvre le dossier de Clara Morel et le PDF du dépôt de sujet', 'Titre, résumé et mots-clés absents ; PDF refusé', async (st) => {
      const p = await P.page(st, 'scolarite');
      await L.go(p, T.url('dossier.php', { dossierid: clara }));
      await L.expectNoText(p, SECRET);
      await L.expectNoText(p, 'partenaire industriel');
      await L.expectText(p, 'Thèse confidentielle');
      st.expectError = true;
      const f = await L.fetchAs(p, T.url('document.php', { dossierid: clara, type: 'subject' }));
      if (f.head.startsWith('%PDF')) throw new Error('PDF du sujet servi au personnel sans droit');
      return `document.php : HTTP ${f.status} ${f.type}`;
    });

    await P.step('Personnel scolarité (scolarite)', 'Télécharge l\'export du registre (CSV)', 'Clara Morel présente, titre remplacé par « Thèse confidentielle »', async (st) => {
      const p = await P.page(st, 'scolarite');
      await L.go(p, T.url('export.php'));
      await p.selectOption('select[name=dataformat]', 'csv');
      const f = await L.download(p, p.locator('#region-main button[type=submit]').first());
      const txt = f.buf.toString('utf8');
      if (!txt.includes('Clara')) throw new Error('Clara Morel absente de l\'export');
      if (txt.includes(SECRET)) throw new Error("Le titre confidentiel figure dans l'export");
      return `${f.name} (${f.size} o)`;
    });

    await P.step('Personnel scolarité (scolarite)', 'Ouvre le planning des soutenances (mois de la soutenance de Clara Morel)', 'Titre confidentiel absent', async (st) => {
      const p = await P.page(st, 'scolarite');
      const t = Number(L.sqlval(`SELECT GREATEST(defensedate, proposeddate) FROM mdl_these_dossier WHERE id=${clara}`));
      await L.go(p, T.url('planning.php', { view: 'month', date: t }));
      await L.expectNoText(p, SECRET);
      return (await L.text(p, '#region-main')).includes('Clara Morel') ? 'Clara Morel listée, sans titre' : 'Clara Morel non listée ce mois-ci';
    });

    await P.step('Directeur (mleroy)', 'Ouvre le dossier de Clara Morel', 'Titre visible pour le directeur', async (st) => {
      const p = await P.page(st, 'mleroy');
      await L.go(p, T.url('dossier.php', { dossierid: clara }));
      await L.expectText(p, SECRET);
    });

    await P.step('DEVE (sbonnet)', 'Ouvre le dossier de Clara Morel', 'Titre visible pour la DEVE', async (st) => {
      const p = await P.page(st, 'sbonnet');
      await L.go(p, T.url('dossier.php', { dossierid: clara }));
      await L.expectText(p, SECRET);
    });

    await P.step('Enseignant non concerné (ncolin)', 'Ouvre le dossier de Clara Morel par son URL', 'Accès refusé ou titre caché', async (st) => {
      const p = await P.page(st, 'ncolin');
      st.expectError = true;
      await L.go(p, T.url('dossier.php', { dossierid: clara }));
      await L.expectNoText(p, SECRET);
    });

    await P.step('DEVE (sbonnet)', 'Consulte la rubrique « Diffusion » du dossier de Chloé Lambert', 'Embargo demandé, durée, date de fin et motif affichés', async (st) => {
      const p = await P.page(st, 'sbonnet');
      await L.go(p, T.url('dossier.php', { dossierid: T.IDS.chloe }));
      await L.expectText(p, /Embargo de diffusion\s+Demandé : 12 mois/);
      await L.expectText(p, 'Brevet en cours de dépôt');
    });

    await P.step('Étudiant (lucas)', 'Ouvre le dossier de Chloé Lambert (embargo) par son URL', 'Accès refusé', async (st) => {
      const p = await P.page(st, 'lucas');
      return await L.expectDenied(p, T.url('dossier.php', { dossierid: T.IDS.chloe }));
    });
  },
};
