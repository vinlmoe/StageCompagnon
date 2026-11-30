// Stages 5 : synthèse « Suivi de mes étudiants » (mod_stagesynthesis).
const L = require('../lib');
const S = require('../stagelib');

module.exports = {
  id: 'stage5_synthese',
  title: 'Stages 5 — Synthèse « Suivi des stages » : étudiants du référent et actions en attente',
  async run(P) {
    const sy = S.CMSYNTH;
    const mine = ['Arthur Dubois', 'Camille Leroy', 'Hugo Roux', 'Léa Moreau', 'Thomas Petit'];
    const others = ['Louis Girard', 'Manon Bonnet', 'Inès Lefèvre'];

    await P.step('Enseignant référent (pdurand)', 'Ouvre le tableau de pilotage de la synthèse',
      'Ses 5 étudiants des promotions 2030 et 2031 sont listés, pas ceux de Julie Bernard', async (st) => {
        const p = await P.page(st, 'pdurand');
        await L.go(p, `/mod/stagesynthesis/view.php?id=${sy}`);
        for (const n of mine) await L.expectText(p, n);
        for (const n of others) await L.expectNoText(p, n);
        await L.expectText(p, 'Stages – Promotion 2031');
      });

    await P.step('Enseignant référent (pdurand)', 'Ouvre « Validation enseignant » de la synthèse',
      'Demande de convention de Léa Moreau (Équine) à valider et stage de Léa Moreau (Animaux de production) à évaluer', async (st) => {
        const p = await P.page(st, 'pdurand');
        await L.go(p, `/mod/stagesynthesis/entries.php?id=${sy}`);
        const req = p.locator('tr', { hasText: 'Léa Moreau' }).filter({ hasText: 'Équine' });
        if (!(await req.getByRole('link', { name: 'Valider la demande' }).count())) throw new Error('Demande de Léa Moreau absente');
        const ev = p.locator('tr', { hasText: 'Léa Moreau' }).filter({ hasText: 'Animaux de production' });
        if (!(await ev.getByRole('link', { name: 'Évaluer' }).count())) throw new Error('Stage à évaluer absent');
        for (const n of others) await L.expectNoText(p, n);
      });

    await P.step('Enseignant référent (pdurand)', "Ouvre le détail d'une étudiante (« Voir le détail » de Léa Moreau)",
      'Bilan et stages de l\'étudiante affichés', async (st) => {
        const p = await P.page(st, 'pdurand');
        await L.go(p, `/mod/stagesynthesis/view.php?id=${sy}`);
        await L.clickNav(p, p.locator('tr', { hasText: 'Léa Moreau' }).getByRole('link', { name: 'Voir le détail' }));
        await L.expectText(p, 'Clinique vétérinaire des Tilleuls');
        await L.expectText(p, 'Clinique équine de Grosbois');
      });

    await P.step('Enseignant non référent (jbernard)', 'Ouvre le tableau de pilotage et « Validation enseignant » de la synthèse',
      "Ne voit que ses étudiants (Louis Girard, Manon Bonnet, Inès Lefèvre) ; aucun étudiant de Paul Durand", async (st) => {
        const p = await P.page(st, 'jbernard');
        await L.go(p, `/mod/stagesynthesis/view.php?id=${sy}`);
        for (const n of ['Louis Girard', 'Manon Bonnet']) await L.expectText(p, n);
        for (const n of mine) await L.expectNoText(p, n);
        await L.go(p, `/mod/stagesynthesis/entries.php?id=${sy}`);
        for (const n of mine) await L.expectNoText(p, n);
      });

    await P.step('Enseignant non référent (jbernard)', "Ouvre par l'URL le détail de Camille Leroy (étudiante de Paul Durand)",
      'Détail refusé ou vide (aucun stage de Camille Leroy affiché)', async (st) => {
        const p = await P.page(st, 'jbernard');
        const cl = S.uid('cleroy');
        st.expectError = true;
        await L.go(p, `/mod/stagesynthesis/dashboard.php?id=${sy}&studentid=${cl}&cmid=${S.CM2030}`);
        const t = await L.text(p);
        if (/Clinique vétérinaire du Parc|Refuge SPA de Brignais/.test(t)) throw new Error('Les stages de Camille Leroy sont affichés');
        return t.replace(/\s+/g, ' ').slice(0, 200);
      });
  },
};
