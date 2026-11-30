// Stages 4 : organismes proposés, vœux, appariement manuel, tour complémentaire, appariement par la
// tâche planifiée (avec relance), affectation visible par l'étudiant.
const L = require('../lib');
const S = require('../stagelib');

// Bouton à confirmation du navigateur (window.confirm, acceptée par lib.js).
async function clickConfirm(p, name) {
  await L.clickNav(p, p.getByRole('button', { name, exact: true }).first());
}

async function addOffer(p, cm, themeid, name, places) {
  await L.go(p, `/mod/stage/placement_offer.php?id=${cm}&themeid=${themeid}`);
  await p.fill('input[name=name]', name);
  await p.fill('input[name=places]', String(places));
  await L.clickNav(p, '#id_submitbutton');
}

async function enablePlacement(p, cm, themeid, choices, deadline) {
  await L.go(p, `/mod/stage/theme_edit.php?id=${cm}&themeid=${themeid}`);
  await p.check('#id_placementenabled');
  await p.fill('#id_placementchoices', String(choices));
  if (deadline) {
    await L.setDate(p, 'placementdeadline', deadline, true);
  } else if (await p.isChecked('#id_placementdeadline_enabled')) {
    await p.uncheck('#id_placementdeadline_enabled');
  }
  await L.clickNav(p, '#id_submitbutton');
  const err = await p.locator('.invalid-feedback:visible, .error:visible').allInnerTexts();
  if (err.filter((x) => x.trim()).length) throw new Error('Erreurs du formulaire : ' + err.join(' / '));
  if (L.sqlval(`SELECT placementenabled FROM mdl_stage_theme WHERE id=${themeid}`) !== '1') throw new Error('Option non enregistrée');
}

async function saveWishes(p, cm, themeid, names) {
  await L.go(p, `/mod/stage/placement.php?id=${cm}&themeid=${themeid}`);
  for (let i = 0; i < names.length; i++) {
    const sel = p.locator(`select[name="wish[${i + 1}]"]`);
    const value = await sel.locator('option', { hasText: names[i] }).first().getAttribute('value');
    await sel.selectOption(value);
  }
  await L.clickNav(p, p.getByRole('button', { name: 'Enregistrer mes vœux' }));
  await L.expectText(p, /Vos vœux sont enregistrés|vœu\(x\) enregistré/, 'body');
}

const assigned = (themeid, username) => L.sqlval(`SELECT o.name FROM mdl_stage_placement_assign a JOIN mdl_stage_placement_offer o ON o.id=a.offerid
  JOIN mdl_user u ON u.id=a.userid WHERE a.themeid=${themeid} AND u.username='${username}'`);

module.exports = {
  id: 'stage4_placement',
  title: 'Stages 4 — Organismes proposés : thématique, organismes, vœux, appariement manuel, tour complémentaire, tâche planifiée',
  notes: "Appariement manuel sur la thématique « Équine » (2030), tour complémentaire sur « Animaux de production » " +
    "(vœux rouverts par demo_placement.php), appariement par la tâche planifiée run_placement_matching sur " +
    "« Santé publique vétérinaire » : la clôture ne pouvant pas être saisie dans le passé, elle est fixée 2 minutes " +
    "après l'enregistrement et le test attend son passage avant de lancer la tâche.",
  async run(P) {
    const cm = S.CM2030;
    const T = S.THEMES;
    let deadline = null;

    await P.step('DEVE (cmartin)', "Active « Proposer des organismes aux étudiants » sur la thématique « Équine » (2 vœux, sans date de clôture)",
      'Fiche enregistrée ; lien « Gérer les organismes proposés (0) »', async (st) => {
        const p = await P.page(st, 'cmartin');
        await enablePlacement(p, cm, T.equine, 2, null);
        await L.go(p, `/mod/stage/theme_edit.php?id=${cm}&themeid=${T.equine}`);
        await L.expectText(p, 'Gérer les organismes proposés (0)');
      });

    await P.step('DEVE (cmartin)', 'Ajoute deux organismes (« Ajouter un organisme ») : Haras E2E (1 place), Pôle équin E2E (2 places)',
      'Liste : 2 organismes, 3 places au total', async (st) => {
        const p = await P.page(st, 'cmartin');
        await addOffer(p, cm, T.equine, 'Haras E2E de la Dombes', 1);
        await addOffer(p, cm, T.equine, 'Pôle équin E2E', 2);
        await L.go(p, `/mod/stage/placement_offers.php?id=${cm}&themeid=${T.equine}`);
        await L.expectText(p, /2 organisme\(s\) proposé\(s\), 3 place\(s\) au total/);
      });

    for (const [user, wishes] of [['cleroy', ['Haras E2E', 'Pôle équin E2E']], ['efournier', ['Haras E2E', 'Pôle équin E2E']],
      ['nlambert', ['Pôle équin E2E', 'Haras E2E']]]) {
      await P.step(`Étudiant (${user})`, `Classe ses vœux « Équine » (${wishes.join(' puis ')}) depuis l'encart « Organismes proposés »`,
        'Message « Vos vœux sont enregistrés »', async (st) => {
          const p = await P.page(st, user);
          await L.go(p, `/mod/stage/view.php?id=${cm}`);
          await L.expectText(p, 'Organismes proposés');
          await saveWishes(p, cm, T.equine, wishes);
        });
    }

    await P.step('DEVE (cmartin)', "Lance l'appariement manuellement (« Vœux et appariement > Lancer l'appariement maintenant »)",
      "Les trois étudiants sont affectés, le Haras à un seul d'entre eux ; nlambert obtient son premier vœu", async (st) => {
        const p = await P.page(st, 'cmartin');
        await L.go(p, `/mod/stage/placement_matching.php?id=${cm}&themeid=${T.equine}`);
        await clickConfirm(p, "Lancer l'appariement maintenant");
        const res = ['cleroy', 'efournier', 'nlambert'].map((u) => `${u} → ${assigned(T.equine, u)}`);
        if (res.some((r) => r.endsWith('null'))) throw new Error('Affectations : ' + res.join(', '));
        if (!/Pôle équin/.test(assigned(T.equine, 'nlambert'))) throw new Error('nlambert : ' + assigned(T.equine, 'nlambert'));
        await L.go(p, `/mod/stage/placement_matching.php?id=${cm}&themeid=${T.equine}`);
        await L.expectText(p, /3 affecté\(s\)/);
        return res.join(', ');
      });

    await P.step('Étudiant (cleroy)', 'Consulte « Mes stages » et la page des organismes proposés',
      "Affectation affichée, bouton « Compléter ma demande de convention » ouvrant le formulaire prérempli", async (st) => {
        const p = await P.page(st, 'cleroy');
        const org = assigned(T.equine, 'cleroy');
        await L.go(p, `/mod/stage/view.php?id=${cm}`);
        await L.expectText(p, org);
        const link = p.locator(`a[href*="student_register.php"][href*="placement=${T.equine}"]`);
        if (!(await link.count())) throw new Error('Pas de lien « Compléter ma demande de convention » pour Équine');
        await L.clickNav(p, link.first());
        const v = await p.inputValue('input[name=structure]');
        if (v !== org) throw new Error(`Structure préremplie « ${v} » au lieu de « ${org} »`);
        return `affectée à ${org}`;
      });

    // Tour complémentaire sur « Animaux de production » (vœux rouverts par le jeu de données).
    await P.step('Étudiant (nlambert)', "Classe ses vœux « Animaux de production » pendant le tour complémentaire",
      'Seuls les organismes avec une place libre sont proposés ; vœux enregistrés', async (st) => {
        const p = await P.page(st, 'nlambert');
        await L.go(p, `/mod/stage/placement.php?id=${cm}&themeid=${T.production}`);
        await L.expectText(p, 'Tour complémentaire');
        const opts = await p.locator('select[name="wish[1]"] option').allInnerTexts();
        if (opts.some((o) => o.includes('GAEC des Monts'))) throw new Error('Organisme complet proposé : ' + opts.join(' / '));
        await saveWishes(p, cm, T.production, ['Clinique équine de Grosbois', 'Cabinet vétérinaire']);
      });

    await P.step('DEVE (cmartin)', "Lance le tour complémentaire (vœux rouverts : bouton « Lancer l'appariement maintenant »)",
      'nlambert affecté ; les affectations précédentes (Emma Fournier au GAEC des Monts) inchangées', async (st) => {
        const p = await P.page(st, 'cmartin');
        const before = assigned(T.production, 'efournier');
        await L.go(p, `/mod/stage/placement_matching.php?id=${cm}&themeid=${T.production}`);
        // Vœux rouverts (placementmatchedtime remis à 0) : la page propose « Lancer l'appariement
        // maintenant », qui ne passe que les étudiants sans affectation.
        await L.clickNav(p, p.getByRole('button', { name: /Lancer un tour complémentaire|Lancer l'appariement maintenant/ }).first());
        const n = assigned(T.production, 'nlambert');
        if (!n) throw new Error('nlambert non affecté');
        if (assigned(T.production, 'efournier') !== before) throw new Error("L'affectation d'Emma Fournier a changé");
        const rounds = L.sqlval(`SELECT COUNT(*) FROM mdl_stage_placement_round WHERE themeid=${T.production}`);
        return `nlambert → ${n} ; ${rounds} tours consignés`;
      });

    // Appariement par la tâche planifiée sur « Santé publique vétérinaire ».
    await P.step('DEVE (cmartin)', "Active les organismes proposés sur « Santé publique vétérinaire » (1 vœu, clôture dans 2 minutes) et ajoute un organisme de 2 places",
      'Fiche et organisme enregistrés', async (st) => {
        const p = await P.page(st, 'cmartin');
        const d = new Date(Date.now() + 2.5 * 60000);
        d.setSeconds(0, 0);
        deadline = d;
        await enablePlacement(p, cm, T.sante, 1, d);
        await addOffer(p, cm, T.sante, 'Abattoir E2E de Corbas', 2);
        await L.go(p, `/mod/stage/placement_offers.php?id=${cm}&themeid=${T.sante}`);
        await L.expectText(p, 'Abattoir E2E de Corbas');
        return 'clôture ' + d.toLocaleString('fr-FR');
      });

    for (const user of ['mbonnet', 'cleroy']) {
      await P.step(`Étudiant (${user})`, 'Classe son vœu « Santé publique vétérinaire »', 'Message « Vos vœux sont enregistrés »', async (st) => {
        const p = await P.page(st, user);
        await saveWishes(p, cm, T.sante, ['Abattoir E2E']);
      });
    }

    await P.step('Tâche planifiée', 'Lance run_placement_matching avant la clôture', 'Relance envoyée (placementremindertime renseigné), pas encore d\'appariement', async () => {
      const out = L.scheduled('\\mod_stage\\task\\run_placement_matching');
      const r = L.sql(`SELECT placementremindertime, placementmatchedtime FROM mdl_stage_theme WHERE id=${T.sante}`)[0];
      if (r[0] === '0') throw new Error('Pas de relance : ' + out.slice(-400));
      if (r[1] !== '0') throw new Error('Appariement lancé avant la clôture');
      return (out.match(/mod_stage.*/g) || []).join(' ; ');
    });

    await P.step('Tâche planifiée', "Attend la clôture, relance run_placement_matching puis les tâches ad hoc (annonce)",
      'Thématique appariée ; mbonnet et cleroy affectés à l\'abattoir', async () => {
      const wait = deadline.getTime() + 5000 - Date.now();
      if (wait > 0) await new Promise((r) => setTimeout(r, wait));
      const out = L.scheduled('\\mod_stage\\task\\run_placement_matching');
      L.adhoc();
      const a = assigned(T.sante, 'mbonnet');
      const b = assigned(T.sante, 'cleroy');
      if (!a || !b) throw new Error(`Affectations : mbonnet=${a}, cleroy=${b} ; ${out.slice(-400)}`);
      const by = L.sqlval(`SELECT COALESCE(runby,0) FROM mdl_stage_placement_round WHERE themeid=${T.sante} ORDER BY id DESC LIMIT 1`);
      return (out.match(/mod_stage.*/g) || []).join(' ; ') + ` (tour lancé par : ${by === '0' ? 'la tâche' : by})`;
    });

    await P.step('Étudiant (mbonnet)', 'Consulte « Mes stages » et la page de la thématique', 'Affectation « Abattoir E2E de Corbas » affichée', async (st) => {
      const p = await P.page(st, 'mbonnet');
      await L.go(p, `/mod/stage/placement.php?id=${cm}&themeid=${T.sante}`);
      await L.expectText(p, /affecté\(e\) à.*Abattoir E2E de Corbas/s);
      await L.go(p, `/mod/stage/view.php?id=${cm}`);
      await L.expectText(p, 'Abattoir E2E de Corbas');
    });

    await P.step('DEVE (cmartin)', "Consulte l'historique des tours de « Santé publique vétérinaire » et vérifie le tour",
      'Tour « Tâche planifiée (clôture des vœux) » listé ; la vérification confirme le résultat', async (st) => {
        const p = await P.page(st, 'cmartin');
        await L.go(p, `/mod/stage/placement_matching.php?id=${cm}&themeid=${T.sante}`);
        await L.expectText(p, 'Tâche planifiée (clôture des vœux)');
        const v = p.getByRole('link', { name: 'Vérifier' }).or(p.getByRole('button', { name: 'Vérifier' }));
        if (await v.count()) {
          await L.clickNav(p, v.first());
          return (await L.text(p, '#region-main')).replace(/\s+/g, ' ').slice(0, 300);
        }
        return 'Pas de bouton « Vérifier » sur cette page';
      }, { soft: true });
  },
};
