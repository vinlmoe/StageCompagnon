// Stages 7 : contrôles d'accès de l'étudiant.
const L = require('../lib');
const S = require('../stagelib');

module.exports = {
  id: 'stage7_acces',
  title: "Stages 7 — Contrôles d'accès : pages DEVE et stage d'un autre étudiant",
  async run(P) {
    const cm = S.CM2030;
    // Stage 5 : Camille Leroy (convention éditée) ; stage 13 : Camille Leroy (signé, à auto-évaluer).
    const pages = [
      ['Validation DEVE', `/mod/stage/deve.php?id=${cm}`],
      ['Validation DEVE d\'un stage', `/mod/stage/deve.php?id=${cm}&entryid=5`],
      ['Conventions de stage', `/mod/stage/conventions.php?id=${cm}`],
      ['Enregistrer des stages', `/mod/stage/register.php?id=${cm}`],
      ['Administration', `/mod/stage/administration.php?id=${cm}`],
      ['Export Excel', `/mod/stage/export.php?id=${cm}`],
      ['Validation enseignant', `/mod/stage/teacher.php?id=${cm}`],
    ];
    for (const [label, url] of pages) {
      await P.step('Étudiant (tpetit)', `Ouvre la page « ${label} » par son URL`, 'Accès refusé', async (st) => {
        const p = await P.page(st, 'tpetit');
        return await L.expectDenied(p, url);
      }, { soft: true });
    }
    const others = [
      ['Auto-évaluation du stage d\'une autre étudiante', `/mod/stage/entry.php?id=${cm}&entryid=13`],
      ['Convention d\'une autre étudiante', `/mod/stage/convention.php?id=${cm}&entryid=5`],
      ['Demande de convention d\'une autre étudiante', `/mod/stage/student_register.php?id=${cm}&entryid=4`],
      ['Détail du stage d\'une autre étudiante', `/mod/stage/entrydetail.php?id=${cm}&entryid=5`],
      ['Convention signée d\'une autre étudiante', `/mod/stage/convention_signed.php?id=${cm}&entryid=10`],
    ];
    for (const [label, url] of others) {
      await P.step('Étudiant (tpetit)', `Ouvre « ${label} » en changeant l'identifiant dans l'URL`, 'Accès refusé, rien de l\'autre étudiante affiché',
        async (st) => {
          const p = await P.page(st, 'tpetit');
          const t = await L.expectDenied(p, url);
          const body = await L.text(p);
          if (/Clinique vétérinaire du Parc|Cabinet vétérinaire des Monts du Lyonnais|Refuge SPA de Brignais|Camille Leroy|Léa Moreau|Clinique rurale du Pilat/.test(body)) {
            throw new Error("Des informations de Camille Leroy sont affichées");
          }
          return t;
        }, { soft: true });
    }
  },
};
