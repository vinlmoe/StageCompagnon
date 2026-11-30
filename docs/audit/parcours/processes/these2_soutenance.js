// Thèses 2 : demande de soutenance, renvoi, nouveau dépôt avec une autre date, validation DEVE
// (date, éligibilité du jury, numéro), signatures, conformité de la bibliothèque, programmation.
const L = require('../lib');
const T = require('../theselib');

const fillDefense = T.fillDefense;

async function formErrors(p) {
  return (await p.locator('.invalid-feedback:visible, .form-control-feedback:visible, .error:visible, .alert-danger:visible').allInnerTexts())
    .map((s) => s.trim()).filter(Boolean);
}

module.exports = {
  id: 'these2_soutenance',
  title: 'Thèses 2 — Soutenance : dépôt, renvoi, nouvelle date, validation DEVE (jury, numéro), bibliothèque, programmation',
  notes: "Dossier de Lucas Bernard (actif dans le jeu de données). Renvoi par la directrice avant son rapport. La DEVE " +
    "enregistre le DEFV de l'étudiant (exigé pour valider) sur « Validation des études ». Les signatures attendues avant " +
    "la conformité (président, CCEM, université, agents DEVE) sont recueillies sur place par la DEVE et depuis « Mes " +
    "signatures » ; les autres modes de signature sont couverts par Thèses 3.",
  async run(P) {
    const id = T.IDS.lucas;
    const first = new Date(2027, 1, 10, 14, 0);
    const second = new Date(2027, 1, 17, 10, 0);
    const fmt = (d) => d.toLocaleDateString('fr-FR', { day: 'numeric', month: 'long', year: 'numeric' });

    await P.step('Étudiant (lucas)', 'Dépose son dossier de soutenance (manuscrit, date du 10/02/2027 14:00, jury, bordereau, grille, questionnaire) et le soumet',
      '« Soutenance proposée au directeur » ; date proposée enregistrée', async (st) => {
        const p = await P.page(st, 'lucas');
        await L.go(p, T.url('view.php'));
        await L.clickNav(p, p.getByRole('link', { name: 'Déposer les documents de soutenance' }));
        await fillDefense(p, first, L.makePdf('manuscrit-lucas', 'Manuscrit de these de Lucas Bernard'));
        await L.clickNav(p, '#id_submitdefense');
        const d = T.dossier(id);
        if (d.status !== T.STATUS.DEFENSE_SUBMITTED) throw new Error(`Statut ${d.status} ; erreurs : ${(await formErrors(p)).join(' / ')}`);
        const pd = Number(L.sqlval(`SELECT proposeddate FROM mdl_these_dossier WHERE id=${id}`));
        if (pd * 1000 !== first.getTime()) throw new Error('Date proposée enregistrée : ' + new Date(pd * 1000).toString());
      });

    await P.step('Directeur (hdurand)', 'Renvoie le dossier de soutenance avec un motif (date indisponible)',
      '« Dossier de soutenance renvoyé à l\'étudiant » ; motif affiché à l\'étudiant', async (st) => {
        const p = await P.page(st, 'hdurand');
        await L.go(p, T.url('review.php', { dossierid: id }));
        await T.fillRemark(p, 'Le président est indisponible le 10 février : proposer le 17 février à 10 h.');
        await L.clickNav(p, '#id_returndossier');
        if (T.dossier(id).status !== T.STATUS.DEFENSE_RETURNED) throw new Error('Statut ' + T.dossier(id).status);
        const s = await P.page(st, 'lucas');
        await L.go(s, T.url('view.php'));
        await L.expectText(s, 'Le président est indisponible');
      });

    await P.step('Étudiant (lucas)', 'Dépose de nouveau avec une AUTRE date (17/02/2027 10:00) et soumet',
      '« Soutenance proposée au directeur » ; nouvelle date enregistrée', async (st) => {
        const p = await P.page(st, 'lucas');
        await L.go(p, T.url('defense.php', { dossierid: id }));
        await fillDefense(p, second, null);
        await L.clickNav(p, '#id_submitdefense');
        const d = T.dossier(id);
        if (d.status !== T.STATUS.DEFENSE_SUBMITTED) throw new Error(`Statut ${d.status} ; erreurs : ${(await formErrors(p)).join(' / ')}`);
        const pd = Number(L.sqlval(`SELECT proposeddate FROM mdl_these_dossier WHERE id=${id}`));
        if (pd * 1000 !== second.getTime()) throw new Error('Date proposée enregistrée : ' + new Date(pd * 1000).toString());
      });

    await P.step('Directeur (hdurand)', 'Dépose son rapport (PDF, avis favorable) puis valide la soutenance (grille, fonction, signature)',
      '« Soutenance validée par le directeur »', async (st) => {
        const p = await P.page(st, 'hdurand');
        await L.go(p, T.url('report.php', { dossierid: id }));
        const fm = await p.evaluate(() => [...document.querySelectorAll('input[type=hidden]')].map((i) => i.name).find((n) => /report/i.test(n) && !/_qf__/.test(n)));
        await L.uploadFile(p, fm, L.makePdf('rapport-directeur-lucas', 'Rapport favorable'));
        const fav = p.locator('input[type=checkbox][name*=favorable]');
        if (await fav.count()) await fav.check();
        await L.clickNav(p, p.locator('input[type=submit]').first());
        await L.go(p, T.url('review.php', { dossierid: id }));
        for (const cb of await p.locator('input[type=checkbox][name^=grid_]').all()) await cb.check();
        const title = p.locator('input[name=directorfunction]');
        if (await title.count()) await title.fill('Maître de conférences HDR');
        await T.sign(p);
        await L.clickNav(p, '#id_validatestep');
        const d = T.dossier(id);
        if (d.status !== T.STATUS.DEFENSE_APPROVED) throw new Error(`Statut ${d.status} ; erreurs : ${(await formErrors(p)).join(' / ')}`);
      });

    await P.step('DEVE (sbonnet)', "Enregistre le DEFV de l'étudiant (« Validation des études > Modifier »)",
      'DEFV saisi pour Lucas Bernard dans la liste', async (st) => {
        const p = await P.page(st, 'sbonnet');
        await L.go(p, T.url('a6.php'));
        await L.clickNav(p, p.locator('tr', { hasText: 'Lucas Bernard' }).getByRole('link', { name: 'Modifier' }));
        await L.setDate(p, 'defvdate', new Date(2026, 6, 3));
        await p.selectOption('select[name=defvschool]', 'lyon');
        await L.clickNav(p, '#id_submitbutton');
        await L.go(p, T.url('a6.php'));
        const t = (await p.locator('tr', { hasText: 'Lucas Bernard' }).first().innerText()).replace(/\s+/g, ' ');
        if (/non saisie/.test(t.split('Obtention')[0]) && !/2026/.test(t)) throw new Error('Ligne : ' + t);
        return t;
      });

    await P.step('DEVE (sbonnet)', 'Ouvre « Valider le dossier de soutenance (DEVE) » et lit la date de soutenance proposée',
      `Date reprise du dernier dépôt de l'étudiant : ${fmt(second)} 10:00 (en-tête et champ « Date de soutenance »)`, async (st) => {
        const p = await P.page(st, 'sbonnet');
        await L.go(p, T.url('review.php', { dossierid: id }));
        const v = async (k) => Number(await p.inputValue(`select[name="defensedate[${k}]"]`));
        const shown = new Date(await v('year'), (await v('month')) - 1, await v('day'), await v('hour'), await v('minute'));
        const header = ((await L.text(p, '#region-main')).match(/\nSoutenance\s+([^\n]+)/) || ['', '?'])[1].trim();
        const db = L.sql(`SELECT proposeddate, defensedate FROM mdl_these_dossier WHERE id=${id}`)[0];
        if (shown.getTime() !== second.getTime()) {
          throw new Error(`Date proposée à la DEVE : ${shown.toLocaleString('fr-FR')} (en-tête : « ${header} ») au lieu du ${second.toLocaleString('fr-FR')} ` +
            `déposé en dernier. En base : proposeddate=${new Date(db[0] * 1000).toLocaleString('fr-FR')}, defensedate=${new Date(db[1] * 1000).toLocaleString('fr-FR')} ` +
            '(defensedate garde la date du premier dépôt après le renvoi).');
        }
        return header;
      }, { soft: true });

    await P.step('DEVE (sbonnet)', "Valide le dossier : date du 17/02/2027 10:00 (ressaisie si besoin), salle, jury (éligibilité), numéro DEVE proposé",
      '« Dossier validé par la DEVE » ; numéro DEVE attribué ; date et lieu enregistrés', async (st) => {
        const p = await P.page(st, 'sbonnet');
        await L.go(p, T.url('review.php', { dossierid: id }));
        const num = await p.inputValue('input[name=devenumber]');
        await L.setDate(p, 'defensedate', second, true);
        await p.fill('input[name=defenselocation]', 'Amphithéâtre Bourgelat');
        for (const cb of await p.locator('input[type=checkbox][name^=juryeligible]:visible').all()) await cb.check();
        const sig = p.locator('input[type=checkbox][name=signatureconsent]');
        if (await sig.count() && await sig.isVisible()) await T.sign(p);
        await L.clickNav(p, '#id_validatestep');
        const d = T.dossier(id);
        if (d.status !== T.STATUS.DEFENSE_VALIDATED) throw new Error(`Statut ${d.status} ; erreurs : ${(await formErrors(p)).join(' / ')}`);
        if (d.defensedate * 1000 !== second.getTime()) throw new Error('Date enregistrée : ' + new Date(d.defensedate * 1000).toString());
        return `numéro proposé ${num}, enregistré ${d.devenumber}`;
      });

    await P.step('DEVE (sbonnet)', 'Ouvre le « Suivi des signatures » du dossier', 'Liste des signatures à recueillir avant la conformité', async (st) => {
      const p = await P.page(st, 'sbonnet');
      await L.go(p, T.url('signatures.php', { dossierid: id }));
      return (await L.text(p, '#region-main')).replace(/\s+/g, ' ').slice(0, 1500);
    });

    await P.step('DEVE (sbonnet)', 'Recueille sur place la signature du président du jury (vérification d\'identité puis signature)',
      'Fiche signalétique et conclusions signées par le président', async (st) => {
        const p = await P.page(st, 'sbonnet');
        await T.signOnSite(p, id, 'president');
        const left = L.sqlval(`SELECT COUNT(*) FROM mdl_these_signature WHERE dossierid=${id} AND slot='president' AND timesigned=0`);
        if (left !== '0') throw new Error(`${left} signature(s) du président encore attendue(s)`);
        await L.go(p, T.url('signatures.php', { dossierid: id }));
        await L.expectText(p, /Président du jury : Signé par[^\n]*sur place|Président du jury : Signé par/);
      }, { soft: true });

    await P.step('Président du jury (sans compte)', 'Repli si la signature sur place a échoué : signe par le lien à jeton (régénéré en CLI)',
      'Signatures du président enregistrées (étape sans objet si la signature sur place a réussi)', async (st) => {
        const left = L.sqlval(`SELECT COUNT(*) FROM mdl_these_signature WHERE dossierid=${id} AND slot='president' AND timesigned=0`);
        if (left === '0') return 'sans objet : signature sur place réussie';
        const p = await P.page(st, null);
        await T.signByToken(p, T.newSignatureToken(id, 'president'));
        const after = L.sqlval(`SELECT COUNT(*) FROM mdl_these_signature WHERE dossierid=${id} AND slot='president' AND timesigned=0`);
        if (after !== '0') throw new Error(`${after} signature(s) encore attendue(s)`);
        return 'signé par le lien (repli : la signature sur place a échoué)';
      });

    await P.step('Agent DEVE (agarnier)', 'Signe les documents DEVE et direction générale (par délégation) du dossier depuis « Mes signatures »',
      'Plus aucune signature DEVE ni direction générale attendue', async (st) => {
        const p = await P.page(st, 'agarnier');
        const n = await T.signMine(p, id, ['deve', 'dgrep', 'dg']);
        const left = L.sqlval(`SELECT COUNT(*) FROM mdl_these_signature WHERE dossierid=${id} AND slot IN ('deve','dgrep','dg') AND timesigned=0`);
        if (left !== '0') throw new Error(`${left} signature(s) encore attendue(s)`);
        return `${n} document(s) signé(s)`;
      });

    await P.step('Bibliothèque (blefort)', 'Atteste la conformité du manuscrit (« Contrôler la conformité du manuscrit »)',
      '« Manuscrit conforme »', async (st) => {
        const p = await P.page(st, 'blefort');
        await L.go(p, T.url('review.php', { dossierid: id }));
        await L.expectNoText(p, 'Étape bloquée');
        for (const cb of await p.locator('input[type=checkbox]:visible:not([name=usesavedsignature]):not([name=savesignature]):not([name=signatureconsent])').all()) await cb.check();
        await T.sign(p);
        await L.clickNav(p, '#id_validatestep');
        const d = T.dossier(id);
        if (d.status !== T.STATUS.CONFORM) throw new Error(`Statut ${d.status} ; erreurs : ${(await formErrors(p)).join(' / ')}`);
      });

    await P.step('DEVE (sbonnet)', 'Génère puis transmet les documents de soutenance (« Documents de soutenance »)',
      '« Soutenance programmée » ; convocations et procès-verbal en PDF ; soutenance au planning', async (st) => {
        const p = await P.page(st, 'sbonnet');
        await L.go(p, T.url('documents.php', { dossierid: id }));
        await L.clickNav(p, p.getByRole('button', { name: 'Générer les documents' }));
        const pdfs = await p.locator('#region-main a[href*="pluginfile.php"], #region-main a[href*="document.php"]').count();
        await L.clickNav(p, p.getByRole('button', { name: /Transmettre au jury et à l'université/ }));
        const d = T.dossier(id);
        if (d.status !== T.STATUS.SCHEDULED) throw new Error('Statut ' + d.status);
        await L.go(p, T.url('planning.php'));
        const t = await L.text(p, '#region-main');
        return `${pdfs} liens de documents ; planning : ${t.includes('Lucas Bernard') ? 'Lucas Bernard listé' : 'Lucas Bernard absent de la vue par défaut'}`;
      });
  },
};
