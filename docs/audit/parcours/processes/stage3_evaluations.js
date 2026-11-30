// Stages 3 : évaluations (étudiant, maître de stage par lien à jeton, enseignant référent),
// validation DEVE à l'unité avec durée retenue, puis validation groupée.
const L = require('../lib');
const S = require('../stagelib');

module.exports = {
  id: 'stage3_evaluations',
  title: 'Stages 3 — Évaluations (étudiant, maître de stage, référent) et validation DEVE (unité, groupée)',
  notes: "Le stage évalué doit avoir commencé et avoir une convention signée. Une convention ne peut pas être demandée " +
    "pour un stage déjà commencé (ni par l'étudiant ni par la DEVE) : le stage est enregistré par la DEVE en janvier 2027, " +
    "la DEVE dépose la demande, génère et marque signée la convention, puis corrige les dates (octobre 2026) — écart " +
    "par rapport à un circuit réel où l'on attendrait le début du stage. Le jeton du maître de stage est créé par la tâche planifiée send_tutor_evaluation_requests " +
    "(lancée en CLI) puis lu en base (stage_entry.tutortoken).",
  async run(P) {
    const cm = S.CM2030;
    const name = 'Clinique E2E des Dombes';
    let id = 0;
    let token = '';

    await P.step('DEVE (cmartin)', 'Enregistre un stage de Louis Girard (« Enregistrer un stage », janvier 2027)',
      'Le stage apparaît dans la liste « Enregistrer des stages »', async (st) => {
        const p = await P.page(st, 'cmartin');
        await L.go(p, `/mod/stage/register.php?id=${cm}&mode=single`);
        await p.selectOption('select[name=userid]', String(S.uid('lgirard')));
        await p.selectOption('select[name=themeid]', String(S.THEMES.compagnie));
        await p.selectOption('select[name=studyyear]', '5');
        await p.fill('input[name=structure]', name);
        await p.fill('input[name=declaredduration]', '10');
        await S.selectDate(p, 'perioddatestart[0]', new Date(2027, 0, 11));
        await S.selectDate(p, 'perioddateend[0]', new Date(2027, 0, 22));
        await L.clickNav(p, '#id_submitbutton');
        id = S.lastEntry('lgirard', name);
        if (!id) throw new Error('Stage non créé');
        await L.go(p, `/mod/stage/register.php?id=${cm}&search=Girard`);
        await L.expectText(p, 'Animaux de compagnie');
        return `stage ${id}`;
      });

    await P.step('DEVE (cmartin)', "Dépose la demande de convention au nom de l'étudiant, la génère puis la marque signée",
      'Statuts successifs « Demandée », « Éditée », « Signée »', async (st) => {
        const p = await P.page(st, 'cmartin');
        await L.go(p, `/mod/stage/convention_request.php?id=${cm}&entryid=${id}`);
        await S.fillRequest(p, { theme: S.THEMES.compagnie, tutoremail: 'maitre-dombes@example.com', tutorname: 'Dr Jeanne Dombes' });
        await L.clickNav(p, '#id_submitbutton');
        const after = S.entry(id).conventionstatus;
        if (after !== 1) throw new Error('Après la demande DEVE, conventionstatus=' + after + ' (attendu 1, Demandée)');
        await L.go(p, `/mod/stage/convention_review.php?id=${cm}&entryid=${id}`);
        await L.clickNav(p, '#id_validateconvention');
        if (S.entry(id).conventionstatus !== 2) throw new Error('Après génération, conventionstatus=' + S.entry(id).conventionstatus);
        await L.go(p, `/mod/stage/convention_sign.php?id=${cm}&entryid=${id}`);
        await L.clickNav(p, '#id_submitbutton');
        if (S.entry(id).conventionstatus !== 3) throw new Error('Après signature, conventionstatus=' + S.entry(id).conventionstatus);
        await L.go(p, `/mod/stage/conventions.php?id=${cm}&search=Girard`);
        await L.expectText(p, 'Signée');
      });

    await P.step('DEVE (cmartin)', 'Corrige les dates du stage, effectué plus tôt que prévu (12 au 23 octobre 2026) par « Modifier »',
      'Dates passées acceptées par le formulaire de la DEVE ; convention toujours « Signée »', async (st) => {
        const p = await P.page(st, 'cmartin');
        await L.go(p, `/mod/stage/register.php?id=${cm}&mode=single&entryid=${id}`);
        await S.selectDate(p, 'perioddatestart[0]', new Date(2026, 9, 12));
        await S.selectDate(p, 'perioddateend[0]', new Date(2026, 9, 23));
        await L.clickNav(p, '#id_submitbutton');
        const start = Number(L.sqlval(`SELECT datestart FROM mdl_stage_entry WHERE id=${id}`));
        if (new Date(start * 1000).getMonth() !== 9) throw new Error('Date de début non modifiée : ' + new Date(start * 1000).toISOString());
        if (S.entry(id).conventionstatus !== 3) throw new Error('conventionstatus=' + S.entry(id).conventionstatus);
      });

    await P.step('Tâche planifiée', 'Lance send_tutor_evaluation_requests en CLI, lit le jeton du maître de stage en base',
      'stage_entry.tutortoken renseigné pour le stage', async () => {
        const out = L.scheduled('\\mod_stage\\task\\send_tutor_evaluation_requests');
        token = S.entry(id).token;
        if (!token) throw new Error('Aucun jeton après la tâche : ' + out.slice(-500));
        return `jeton de ${token.length} caractères`;
      });

    await P.step('Étudiant (lgirard)', "Auto-évalue le stage : jours effectifs (jours ouvrés) puis questionnaire",
      'Stage « Évalué par l\'étudiant » sur « Mes stages »', async (st) => {
        const p = await P.page(st, 'lgirard');
        await L.go(p, `/mod/stage/view.php?id=${cm}`);
        const row = p.locator('tr', { hasText: name });
        await L.clickNav(p, row.getByRole('link', { name: 'Auto-évaluer mon stage' }));
        const days = p.locator('input[name="workdays[]"]');
        for (let i = 0; i < await days.count(); i++) {
          const v = Number(await days.nth(i).getAttribute('value'));
          const wd = new Date(v * 1000).getDay();
          if (wd >= 1 && wd <= 5) await days.nth(i).check(); else await days.nth(i).uncheck();
        }
        await L.clickNav(p, p.locator('form:has(input[name="workdays[]"]) input[type=submit]').first());
        const nb = Number(L.sqlval(`SELECT COUNT(*) FROM mdl_stage_entry_workday WHERE entryid=${id}`) || 0);
        await S.answerQuestions(p, 'form:has([name^="q_"])', "J'ai suivi les consultations et la chirurgie.");
        await L.clickNav(p, p.locator('form:has([name^="q_"]) input[type=submit]').first());
        if (S.entry(id).status !== 1) throw new Error('status=' + S.entry(id).status);
        await L.go(p, `/mod/stage/view.php?id=${cm}`);
        const t = (await p.locator('tr', { hasText: name }).first().innerText()).replace(/\s+/g, ' ');
        if (!/Évalué par l'étudiant/.test(t)) throw new Error('Ligne : ' + t);
        return `${nb} jours effectifs enregistrés ; ${t}`;
      });

    await P.step('Maître de stage (sans compte)', 'Ouvre le lien à jeton, répond au questionnaire et envoie',
      "Page d'évaluation sans connexion ; message de remerciement ; réponse enregistrée", async (st) => {
        const p = await P.page(st, null);
        await L.go(p, `/mod/stage/tutor_eval.php?token=${token}`);
        await L.expectText(p, 'Louis Girard');
        await S.answerQuestions(p, 'form:has([name^="q_"])', 'Stagiaire sérieux et impliqué (maître de stage e2e).');
        await L.clickNav(p, p.getByRole('button', { name: 'Envoyer mon évaluation' }));
        const msg = (await L.text(p)).replace(/\s+/g, ' ').slice(0, 300);
        const t = Number(L.sqlval(`SELECT tutortime FROM mdl_stage_entry WHERE id=${id}`) || 0);
        if (!t) throw new Error('Évaluation du maître de stage non enregistrée (tutortime vide). Page : ' + msg);
        return msg;
      });

    await P.step('Maître de stage (sans compte)', 'Rouvre le lien après réponse, puis un lien au jeton invalide',
      'Plus de questionnaire modifiable ; jeton invalide refusé', async (st) => {
        const p = await P.page(st, null);
        await L.go(p, `/mod/stage/tutor_eval.php?token=${token}`);
        if (await p.getByRole('button', { name: 'Envoyer mon évaluation' }).count()) throw new Error('Questionnaire encore modifiable');
        const again = (await L.text(p)).replace(/\s+/g, ' ').slice(0, 200);
        const denied = await L.expectDenied(p, `/mod/stage/tutor_eval.php?token=${'0'.repeat(64)}`);
        return `Après réponse : ${again} / ${denied}`;
      }, { soft: true });

    await P.step('Enseignant référent (jbernard)', 'Évalue le stage depuis « Validation enseignant > Évaluer » et valide',
      'Message « Évaluation enregistrée » ; stage « Évalué par l\'enseignant »', async (st) => {
        const p = await P.page(st, 'jbernard');
        await L.go(p, `/mod/stage/teacher.php?id=${cm}`);
        const row = p.locator('tr', { hasText: 'Louis Girard' }).filter({ hasText: 'Animaux de compagnie' });
        await L.clickNav(p, row.getByRole('link', { name: 'Évaluer' }));
        await L.expectText(p, "J'ai suivi les consultations");
        await S.answerQuestions(p, 'form:has(input[name=validatestage])', 'Bon stage, objectifs atteints.');
        const te = p.locator('textarea[name=teachereval]');
        if (await te.count()) await te.fill('Bon stage, objectifs atteints.');
        await L.clickNav(p, p.locator('input[name=validatestage]').first());
        await L.expectText(p, /évaluation a été enregistrée/i);
        if (S.entry(id).status !== 2) throw new Error('status=' + S.entry(id).status);
      });

    await P.step('DEVE (cmartin)', 'Valide le stage à l\'unité (« Validation DEVE > Valider ») avec une durée retenue de 9 jours',
      'Les trois évaluations sont visibles ; « Validé DEVE », durée retenue 9 ; l\'étudiant voit 9 jours retenus', async (st) => {
        const p = await P.page(st, 'cmartin');
        await L.go(p, `/mod/stage/deve.php?id=${cm}&entryid=${id}`);
        await L.expectText(p, 'Stagiaire sérieux et impliqué');
        await L.expectText(p, "J'ai suivi les consultations");
        await L.expectText(p, 'Bon stage, objectifs atteints');
        await p.fill('input[name=retainedduration]', '9');
        await p.fill('textarea[name=devecomment]', 'Un jour non effectué.');
        await L.clickNav(p, p.locator('input[name=validatestage]').first());
        await L.expectText(p, /évaluation a été enregistrée/i);
        const e = S.entry(id);
        if (e.status !== 3 || Number(e.retained) !== 9) throw new Error(`status=${e.status} retenue=${e.retained}`);
        const s = await P.page(st, 'lgirard');
        await L.go(s, `/mod/stage/view.php?id=${cm}`);
        const t = (await s.locator('tr', { hasText: name }).first().innerText()).replace(/\s+/g, ' ');
        if (!/Validé DEVE/.test(t) || !/\b9\b/.test(t)) throw new Error('Ligne étudiant : ' + t);
        return t;
      });

    await P.step('DEVE (cmartin)', 'Valide en groupe deux autres stages (Louis Girard santé publique, Thomas Petit animaux de compagnie) par « Valider la sélection »',
      'Les deux stages passent « Validé DEVE » avec leur durée déclarée retenue', async (st) => {
        const p = await P.page(st, 'cmartin');
        await L.go(p, `/mod/stage/deve.php?id=${cm}`);
        for (const v of [2, 7]) await p.check(`input[name="selected[]"][value="${v}"]`);
        await L.clickNav(p, p.locator('button[name=bulkvalidate]'));
        const confirm = p.getByRole('button', { name: /Valider|Confirmer|Continuer/ });
        if (S.entry(2).status !== 3 && await confirm.count()) await L.clickNav(p, confirm.first());
        const a = S.entry(2), b = S.entry(7);
        if (a.status !== 3 || b.status !== 3) throw new Error(`stage 2 status=${a.status}, stage 7 status=${b.status}`);
        await L.go(p, `/mod/stage/register.php?id=${cm}&search=Petit&status=3`);
        const t = await L.text(p, '#region-main');
        if (!/Thomas Petit[^\n]*Animaux de compagnie[^\n]*Validé DEVE/.test(t)) throw new Error('Thomas Petit absent de « Enregistrer des stages », filtre « Validé DEVE »');
        return `durées retenues : ${a.retained} et ${b.retained} jours`;
      });

    if (process.env.E2E_STATE === 'main') {
      await P.step('DEVE (cmartin)', 'Filtre « Validé DEVE » de la page « Validation DEVE »', 'Les stages validés sont listés (le filtre est proposé par la page)', async (st) => {
        const p = await P.page(st, 'cmartin');
        await L.go(p, `/mod/stage/deve.php?id=${cm}&status=3`);
        const t = await L.text(p, '#region-main');
        if (!t.includes('Thomas Petit')) {
          throw new Error("Aucun stage listé (« Aucun stage en attente de validation ») alors que le filtre « Validé DEVE » est proposé : " +
            'deve.php ne retient que les stages de statut inférieur à « Validé DEVE » (statuslt), le filtre ne peut rien afficher');
        }
      }, { soft: true });
    } else {
      // Branche : commit 58eb34b « Validation DEVE : filtre limité aux statuts de la liste ».
      await P.step('DEVE (cmartin)', 'Filtre de la page « Validation DEVE » (option « Validé DEVE », puis URL status=3)',
        "L'option « Validé DEVE » n'est plus proposée ; status=3 est ignoré : liste non filtrée, sans erreur", async (st) => {
          const p = await P.page(st, 'cmartin');
          await L.go(p, `/mod/stage/deve.php?id=${cm}`);
          const opts = await p.locator('#region-main select[name=status] option').allInnerTexts();
          if (opts.some((o) => /Validé DEVE/.test(o))) throw new Error('Option « Validé DEVE » encore proposée : ' + opts.join(' | '));
          const all = (await L.text(p, '#region-main')).replace(/\s+/g, ' ');
          const rows = await p.locator('#region-main input[name="selected[]"]').count();
          await L.go(p, `/mod/stage/deve.php?id=${cm}&status=3`);
          const rows3 = await p.locator('#region-main input[name="selected[]"]').count();
          if (rows3 !== rows) throw new Error(`status=3 : ${rows3} ligne(s) au lieu des ${rows} de la liste non filtrée`);
          return `options : ${opts.join(' | ')} ; ${rows} ligne(s) avec et sans status=3`;
        }, { soft: true });
    }
  },
};
