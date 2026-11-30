// Stages 9 : comportements ajoutés par la branche corrigée (2026112900) : recoupements de périodes,
// stages annulés, imports, vœux forgés, double lancement de l'appariement, case A de la convention,
// validation groupée, lien du maître de stage sur un dossier clos.
const path = require('path');
const fs = require('fs');
const { execFileSync } = require('child_process');
const L = require('../lib');
const S = require('../stagelib');

const FIX = path.join(__dirname, '..', 'fixtures', 'stage');
const notes = async (p) => (await p.locator('.alert').allInnerTexts()).map((s) => s.replace(/\s+/g, ' ').replace(/×?\s*Dismiss this notification/, '').trim()).filter(Boolean).join(' / ');
const n = (where) => Number(L.sqlval(`SELECT COUNT(*) FROM mdl_stage_entry e JOIN mdl_user u ON u.id=e.userid WHERE ${where}`));
const formErrors = async (p) => (await p.locator('.invalid-feedback:visible, .error:visible, .form-control-feedback:visible').allInnerTexts()).map((s) => s.trim()).filter(Boolean).join(' / ');

module.exports = {
  id: 'stage9_corrections',
  title: 'Stages 9 — Branche corrigée : recoupements, stages annulés, imports, vœux forgés, double appariement, convention, validation groupée, maître de stage',
  notes: "Processus ajouté pour la version 2026112900 (commits bbf6c89, 9145f93, 2037951, 0b59ae5, 755533c, 741fc15, eb6c3a6 " +
    "et la validation des vœux). Il s'appuie sur l'état laissé par Stages 1 (stage annulé de Hugo Roux en février 2027), " +
    "Stages 2 (stage « Équine » de Thomas Petit en mars 2027), Stages 3 (stage « Clinique E2E des Dombes » de Louis Girard validé, 9 jours) et " +
    "Stages 8 (stage importé de Hugo Roux en avril 2027) : il se joue après eux, dans une exécution complète.",
  async run(P) {
    const cm = S.CM2030;
    // Stage de Louis Girard validé par la DEVE dans Stages 3 (identifiant variable selon l'ordre de jeu).
    const v = S.lastEntry('lgirard', 'Clinique E2E des Dombes');

    // ------------------------------------------------------------ Recoupements : étudiant
    await P.step('Étudiant (hroux)', "Demande une convention « Animaux de compagnie » du 6 au 16 avril 2027 (autre organisme), qui recoupe son stage importé du 5 au 9 avril",
      'Question « Ce stage recoupe … S\'agit-il d\'un autre stage ? » ; sans la case : refus, rien d\'enregistré ; avec la case : enregistré', async (st) => {
        const p = await P.page(st, 'hroux');
        await L.go(p, `/mod/stage/student_register.php?id=${cm}`);
        await S.fillRequest(p, { theme: S.THEMES.compagnie, year: 5, structure: 'Clinique E2E des Alpages', duration: 8,
          start: new Date(2027, 3, 6), end: new Date(2027, 3, 16) });
        await L.clickNav(p, '#id_submitbutton');
        await L.expectText(p, /S'agit-il d'un autre stage/);
        await L.expectText(p, 'Import E2E Refuge du Pilat');
        if (n("u.username='hroux' AND e.structure='Clinique E2E des Alpages'")) throw new Error('Enregistré sans confirmation');
        await L.clickNav(p, '#id_submitbutton');
        if (n("u.username='hroux' AND e.structure='Clinique E2E des Alpages'")) throw new Error('Enregistré au second envoi sans cocher');
        const err = await formErrors(p);
        await p.check('input[type=checkbox][name=overlapconfirm]');
        await L.clickNav(p, '#id_submitbutton');
        if (!n("u.username='hroux' AND e.structure='Clinique E2E des Alpages'")) throw new Error('Non enregistré après confirmation : ' + (await formErrors(p)));
        return 'refus sans case : ' + err;
      });

    let annuleid = 0;
    await P.step('Étudiant (hroux)', 'Demande une convention « Thème libre » aux dates exactes de son stage annulé (1er au 12 février 2027)', 'Enregistrée directement, sans question ni refus de doublon', async (st) => {
      const p = await P.page(st, 'hroux');
      await L.go(p, `/mod/stage/student_register.php?id=${cm}`);
      await S.fillRequest(p, { theme: S.THEMES.libre, year: 5, structure: 'Refuge E2E du Vercors', duration: 10,
        start: new Date(2027, 1, 1), end: new Date(2027, 1, 12) });
      await L.clickNav(p, '#id_submitbutton');
      await L.expectNoText(p, /S'agit-il d'un autre stage/);
      annuleid = S.lastEntry('hroux', 'Refuge E2E du Vercors');
      if (!annuleid) throw new Error('Non enregistré : ' + (await formErrors(p)));
      const cancelled = n("u.username='hroux' AND e.status=-2 AND e.themeid=1");
      return `stage ${annuleid} ; stage annulé aux mêmes dates toujours annulé (${cancelled})`;
    });

    // ------------------------------------------------------------ Convention : case A
    await P.step('Référent (pdurand) puis DEVE (cmartin)', 'Valide la demande « Thème libre » (5e année) puis la DEVE génère la convention ; texte du PDF extrait par pdftotext',
      'La case A porte l\'année d\'étude choisie (5e année), pas l\'année minimale de la thématique (1re année)', async (st) => {
        const t = await P.page(st, 'pdurand');
        await L.go(t, `/mod/stage/convention_teacher_validate.php?id=${cm}&entryid=${annuleid}`);
        await L.clickNav(t, '#id_validateconvention');
        const p = await P.page(st, 'cmartin');
        await L.go(p, `/mod/stage/convention_review.php?id=${cm}&entryid=${annuleid}`);
        await L.clickNav(p, '#id_validateconvention');
        if (S.entry(annuleid).conventionstatus !== 2) throw new Error('conventionstatus=' + S.entry(annuleid).conventionstatus);
        const f = await L.fetchAs(p, `/mod/stage/convention.php?id=${cm}&entryid=${annuleid}&confirmgenerate=1&withsignatures=0&download=1`);
        if (!f.head.startsWith('%PDF')) throw new Error('Pas de PDF : ' + f.type);
        const pdf = path.join(L.OUT, 'files', `convention-${annuleid}.pdf`);
        fs.writeFileSync(pdf, f.buf);
        const txt = execFileSync('pdftotext', ['-layout', pdf, '-']).toString();
        const around = (txt.match(/[^\n]*\bA[1-6]\b[^\n]*/g) || []).slice(0, 4).map((x) => x.replace(/\s+/g, ' ').trim());
        if (!/\bA5\b/.test(txt)) throw new Error('Année d\'étude A5 absente du PDF : ' + (around.join(' | ') || txt.slice(0, 300)));
        if (/\bA1\b/.test(txt)) throw new Error('« A1 » (année minimale de la thématique) présente dans le PDF : ' + around.join(' | '));
        return around.join(' | ');
      });

    // ------------------------------------------------------------ Recoupements : DEVE
    await P.step('DEVE (cmartin)', "Enregistre un stage « Thème libre » de Thomas Petit du 2 au 6 mars 2027 (recoupe son stage « Équine »)",
      'Question de recoupement ; sans la case : rien d\'enregistré ; avec : enregistré', async (st) => {
        const p = await P.page(st, 'cmartin');
        await L.go(p, `/mod/stage/register.php?id=${cm}&mode=single`);
        await p.selectOption('select[name=userid]', String(S.uid('tpetit')));
        await p.selectOption('select[name=themeid]', String(S.THEMES.libre));
        await p.selectOption('select[name=studyyear]', '5');
        await p.fill('input[name=structure]', 'Laboratoire E2E de mars');
        await p.fill('input[name=declaredduration]', '5');
        await S.selectDate(p, 'perioddatestart[0]', new Date(2027, 2, 2));
        await S.selectDate(p, 'perioddateend[0]', new Date(2027, 2, 6));
        await L.clickNav(p, '#id_submitbutton');
        await L.expectText(p, /S'agit-il d'un autre stage/);
        if (n("u.username='tpetit' AND e.structure='Laboratoire E2E de mars'")) throw new Error('Enregistré sans confirmation');
        await p.check('input[type=checkbox][name=overlapconfirm]');
        await L.clickNav(p, '#id_submitbutton');
        if (!n("u.username='tpetit' AND e.structure='Laboratoire E2E de mars'")) throw new Error('Non enregistré : ' + (await formErrors(p)));
      });

    await P.step('DEVE (cmartin)', 'Enregistrement en masse « Thème libre » du 8 au 10 mars 2027 pour Thomas Petit (recoupement) et Léa Moreau',
      'Léa Moreau enregistrée ; Thomas Petit présenté à part, enregistré seulement une fois coché', async (st) => {
        const p = await P.page(st, 'cmartin');
        await L.go(p, `/mod/stage/register.php?id=${cm}&mode=bulk`);
        await p.selectOption('select[name=themeid]', String(S.THEMES.libre));
        await p.selectOption('select[name=studyyear]', '5');
        await p.fill('input[name=structure]', 'Séminaire E2E en masse');
        await p.fill('input[name=datestart]', '2027-03-08');
        await p.fill('input[name=dateend]', '2027-03-10');
        await p.fill('input[name=declaredduration]', '3');
        for (const u of ['tpetit', 'lmoreau']) await p.check(`input[name="students[]"][value="${S.uid(u)}"]`);
        await L.clickNav(p, p.locator('button[name=bulkregister]'));
        const nt = await notes(p);
        if (!n("u.username='lmoreau' AND e.structure='Séminaire E2E en masse'")) throw new Error('Léa Moreau non enregistrée : ' + nt);
        if (n("u.username='tpetit' AND e.structure='Séminaire E2E en masse'")) throw new Error('Thomas Petit enregistré sans confirmation');
        await L.expectText(p, /recoupe/, 'body');
        await p.check(`#overlapstudent${S.uid('tpetit')}`);
        await L.clickNav(p, p.getByRole('button', { name: 'Enregistrer les étudiants cochés' }));
        if (!n("u.username='tpetit' AND e.structure='Séminaire E2E en masse'")) throw new Error('Thomas Petit non enregistré après confirmation');
        return nt;
      });

    // ------------------------------------------------------------ Imports et stages annulés
    await P.step('DEVE (cmartin)', 'Import StageVet d\'une ligne qui correspond au stage annulé de Manon Bonnet (GAEC des Trois Vallons, février 2026)',
      '« correspond à un stage annulé » ; non importée par défaut ; importée comme nouveau stage si la DEVE le choisit ; le stage annulé reste annulé', async (st) => {
        const p = await P.page(st, 'cmartin');
        const where = "u.username='mbonnet' AND e.structure='GAEC des Trois Vallons'";
        const before = n(where);
        await L.go(p, `/mod/stage/import_stagevet.php?id=${cm}`);
        await p.setInputFiles('input[name=csvfile]', path.join(FIX, 'stagevet_annule.csv'));
        await L.clickNav(p, p.getByRole('button', { name: 'Importer' }));
        await L.expectText(p, /correspond à un stage annulé/, 'body');
        const sel = p.locator('select[name^=duplicatedecision]').first();
        const def = await sel.inputValue();
        if (def !== 'skip') throw new Error('Décision par défaut : ' + def);
        await L.clickNav(p, p.getByRole('button', { name: 'Appliquer ces décisions' }));
        if (n(where) !== before) throw new Error('Importée par défaut');
        await L.go(p, `/mod/stage/import_stagevet.php?id=${cm}`);
        await p.setInputFiles('input[name=csvfile]', path.join(FIX, 'stagevet_annule.csv'));
        await L.clickNav(p, p.getByRole('button', { name: 'Importer' }));
        await p.locator('select[name^=duplicatedecision]').first().selectOption('new');
        await L.clickNav(p, p.getByRole('button', { name: 'Appliquer ces décisions' }));
        if (n(where) !== before + 1) throw new Error('Non importée après décision « Créer un nouveau stage »');
        if (S.entry(1).status !== -2) throw new Error('Le stage annulé a été rouvert');
        return await notes(p);
      });

    await P.step('DEVE (cmartin)', 'Enregistre puis annule un stage d\'Emma Fournier (« Ferme E2E annulée », 5 au 9 juillet 2027)', 'Stage « Annulé »', async (st) => {
      const p = await P.page(st, 'cmartin');
      await L.go(p, `/mod/stage/register.php?id=${cm}&mode=single`);
      await p.selectOption('select[name=userid]', String(S.uid('efournier')));
      await p.selectOption('select[name=themeid]', String(S.THEMES.libre));
      await p.selectOption('select[name=studyyear]', '5');
      await p.fill('input[name=structure]', 'Ferme E2E annulée');
      await p.fill('input[name=declaredduration]', '5');
      await S.selectDate(p, 'perioddatestart[0]', new Date(2027, 6, 5));
      await S.selectDate(p, 'perioddateend[0]', new Date(2027, 6, 9));
      await L.clickNav(p, '#id_submitbutton');
      const id = S.lastEntry('efournier', 'Ferme E2E annulée');
      await L.go(p, `/mod/stage/cancel_entry.php?id=${cm}&entryid=${id}`);
      await p.fill('textarea[name=cancelcomment]', 'Annulé pour le test de réimport.');
      await p.keyboard.press('Tab');
      await L.clickNav(p, '#id_submitbutton');
      if (S.entry(id).status !== -2) throw new Error('Statut ' + S.entry(id).status);
    });

    await P.step('DEVE (cmartin)', 'Import CSV d\'une ligne qui correspond à ce stage annulé', '« correspond à un stage annulé » ; non importée ; importée une fois cochée', async (st) => {
      const p = await P.page(st, 'cmartin');
      const where = "u.username='efournier' AND e.structure='Ferme E2E annulée'";
      await L.go(p, `/mod/stage/import.php?id=${cm}`);
      await p.setInputFiles('input[name=csvfile]', path.join(FIX, 'stages_annule.csv'));
      await L.clickNav(p, p.getByRole('button', { name: 'Importer' }));
      await L.expectText(p, /correspond à un stage annulé/, 'body');
      if (n(where) !== 1) throw new Error('Importée sans décision');
      await p.check('input[type=checkbox][name^=forceimport]');
      await L.clickNav(p, p.getByRole('button', { name: 'Importer les lignes cochées' }));
      if (n(where) !== 2 || n(where + ' AND e.status=-2') !== 1) throw new Error(`Stages : ${n(where)} dont annulés ${n(where + ' AND e.status=-2')}`);
      return await notes(p);
    });

    await P.step('DEVE (cmartin)', 'Import CSV de deux lignes qui se recoupent pour Nathan Lambert (juin 2027, deux organismes)', 'La seconde ligne est présentée à la DEVE (doublon probable), non importée sans case cochée', async (st) => {
      const p = await P.page(st, 'cmartin');
      await L.go(p, `/mod/stage/import.php?id=${cm}`);
      await p.setInputFiles('input[name=csvfile]', path.join(FIX, 'stages_recoupement.csv'));
      await L.clickNav(p, p.getByRole('button', { name: 'Importer' }));
      const t = (await L.text(p, 'body')).replace(/\s+/g, ' ');
      if (!/recoupent un stage existant ou une ligne précédente/.test(t)) throw new Error('Pas de liste des recoupements : ' + (await notes(p)));
      const a = n("u.username='nlambert' AND e.structure='Recoupement E2E Organisme A'");
      const b = n("u.username='nlambert' AND e.structure='Recoupement E2E Organisme B'");
      if (a + b > 1) throw new Error(`Les deux lignes importées (A=${a}, B=${b})`);
      return `importées : A=${a}, B=${b} ; ${await notes(p)}`;
    });

    // ------------------------------------------------------------ Vœux forgés
    await P.step('DEVE (cmartin)', "Rouvre les vœux de « Animaux de production » (case « Rouvrir les vœux », clôture dans un an)", 'Vœux ouverts', async (st) => {
      const p = await P.page(st, 'cmartin');
      await L.go(p, `/mod/stage/theme_edit.php?id=${cm}&themeid=${S.THEMES.production}`);
      const reopen = p.locator('#id_placementreopen');
      if (await reopen.count()) await reopen.check();
      await L.setDate(p, 'placementdeadline', new Date(2027, 10, 15, 12, 0), true);
      await L.clickNav(p, '#id_submitbutton');
      if (L.sqlval(`SELECT placementmatchedtime FROM mdl_stage_theme WHERE id=${S.THEMES.production}`) !== '0') throw new Error('Vœux non rouverts : ' + (await formErrors(p)));
    });

    await P.step('Étudiant (tpetit)', 'Soumission forgée des vœux « Animaux de production » : la requête POST est modifiée pour répéter le même organisme',
      'Refus ; aucun vœu enregistré', async (st) => {
        const p = await P.page(st, 'tpetit');
        await L.go(p, `/mod/stage/placement.php?id=${cm}&themeid=${S.THEMES.production}`);
        const opts = (await p.locator('select[name="wish[1]"] option').evaluateAll((os) => os.map((o) => o.value))).filter((v) => v !== '0');
        if (opts.length < 2) throw new Error('Moins de deux organismes proposés : ' + opts.join(','));
        await p.selectOption('select[name="wish[1]"]', opts[0]);
        await p.selectOption('select[name="wish[2]"]', opts[1]);
        let forged = '';
        await p.route('**/mod/stage/placement.php*', async (route) => {
          const req = route.request();
          if (req.method() === 'POST' && (req.postData() || '').includes('wish')) {
            forged = (req.postData() || '').replace(/(wish%5B2%5D|wish\[2\])=\d+/, `$1=${opts[0]}`);
            await route.continue({ postData: forged });
          } else await route.continue();
        });
        await L.clickNav(p, p.getByRole('button', { name: 'Enregistrer mes vœux' }));
        await p.unroute('**/mod/stage/placement.php*');
        if (!forged.includes(`=${opts[0]}`) || (forged.match(new RegExp(`=${opts[0]}(&|$)`, 'g')) || []).length < 2) throw new Error('Requête non forgée : ' + forged.slice(0, 200));
        const w = L.sqlval(`SELECT COUNT(*) FROM mdl_stage_placement_wish WHERE themeid=${S.THEMES.production} AND userid=${S.uid('tpetit')}`);
        if (w !== '0') throw new Error(`${w} vœu(x) enregistré(s)`);
        return await notes(p);
      });

    // ------------------------------------------------------------ Double lancement de l'appariement
    await P.step('Étudiant (tpetit) puis DEVE (cmartin)', "Vœux valides de Thomas Petit, puis « Lancer l'appariement maintenant » envoyé deux fois (deux onglets ouverts sur la même page)",
      'Un seul tour enregistré ; le second envoi est refusé avec un message', async (st) => {
        const s = await P.page(st, 'tpetit');
        await L.go(s, `/mod/stage/placement.php?id=${cm}&themeid=${S.THEMES.production}`);
        const opts = (await s.locator('select[name="wish[1]"] option').evaluateAll((os) => os.map((o) => o.value))).filter((v) => v !== '0');
        await s.selectOption('select[name="wish[1]"]', opts[0]);
        await s.selectOption('select[name="wish[2]"]', opts[1]);
        await L.clickNav(s, s.getByRole('button', { name: 'Enregistrer mes vœux' }));
        const p1 = await P.page(st, 'cmartin');
        const p2 = await p1.context().newPage();
        p2.on('dialog', (d) => d.accept().catch(() => {}));
        const url = `/mod/stage/placement_matching.php?id=${cm}&themeid=${S.THEMES.production}`;
        await L.go(p1, url);
        await L.go(p2, url);
        const before = Number(L.sqlval(`SELECT COUNT(*) FROM mdl_stage_placement_round WHERE themeid=${S.THEMES.production}`));
        const btn = (pg) => pg.getByRole('button', { name: /Lancer l'appariement maintenant|Lancer un tour complémentaire/ }).first();
        await L.clickNav(p1, btn(p1));
        await L.clickNav(p2, btn(p2));
        const msg = await notes(p2);
        await p2.close();
        const after = Number(L.sqlval(`SELECT COUNT(*) FROM mdl_stage_placement_round WHERE themeid=${S.THEMES.production}`));
        if (after !== before + 1) throw new Error(`${after - before} tour(s) enregistré(s) ; message : ${msg}`);
        if (!/n'a pas été lancé|autre tour/.test(msg)) throw new Error('Pas de message de refus : ' + msg);
        return msg;
      });

    // Un maître de stage qui a déjà répondu voit « évaluation enregistrée » (tutor_eval.php teste la
    // réponse avant la clôture) : le cas « dossier clos » se joue sur un stage validé sans réponse.
    let eq = 0;
    let tok = '';
    await P.step('DEVE (cmartin)', "Ouvre la validation du stage « Équine » de Thomas Petit (convention signée, maître de stage sans réponse) et le valide (10 jours)",
      'Lien du maître de stage disponible (jeton créé) ; stage « Validé DEVE »', async (st) => {
        const p = await P.page(st, 'cmartin');
        eq = S.lastEntry('tpetit', 'Clinique équine E2E du Beaujolais');
        await L.go(p, `/mod/stage/deve.php?id=${cm}&entryid=${eq}`);
        tok = S.entry(eq).token;
        let how = 'jeton créé par l\'affichage de la page de validation';
        if (!tok) {
          L.phpscript(`require_once($CFG->dirroot . '/mod/stage/locallib.php');
$e = $DB->get_record('stage_entry', ['id' => ${eq}]); $s = $DB->get_record('stage', ['id' => $e->stageid]);
stage_get_tutor_eval_url($s, $e);`);
          tok = S.entry(eq).token;
          how = 'jeton créé en CLI par stage_get_tutor_eval_url() (la page ne l\'a pas créé)';
        }
        await p.fill('input[name=retainedduration]', '10');
        await L.clickNav(p, p.locator('input[name=validatestage]').first());
        if (S.entry(eq).status !== 3) throw new Error('Statut ' + S.entry(eq).status);
        if (!tok) throw new Error('Pas de jeton');
        return how;
      });

    await P.step('Maître de stage (sans compte)', 'Ouvre son lien à jeton sur ce stage validé par la DEVE', 'Page « dossier clos », sans formulaire', async (st) => {
      const p = await P.page(st, null);
      await L.go(p, `/mod/stage/tutor_eval.php?token=${tok}`);
      if (await p.getByRole('button', { name: 'Envoyer mon évaluation' }).count()) throw new Error('Formulaire proposé');
      const t = (await L.text(p, 'body')).replace(/\s+/g, ' ');
      if (!/clos/i.test(t)) throw new Error('Pas de mention « clos » : ' + t.slice(0, 300));
      return t.slice(0, 200);
    });

    // ------------------------------------------------------------ Validation groupée et stage validé
    await P.step('DEVE (cmartin)', 'Validation groupée forgée incluant le stage de Louis Girard déjà validé (9 jours, commentaire) avec un stage en attente',
      'Le stage en attente est validé ; le stage déjà validé garde sa durée retenue (9) et son commentaire', async (st) => {
        const p = await P.page(st, 'cmartin');
        const before = L.sql(`SELECT retainedduration, devecomment, devetime FROM mdl_stage_entry WHERE id=${v}`)[0];
        await L.go(p, `/mod/stage/deve.php?id=${cm}`);
        const pending = await p.locator('input[name="selected[]"]').first().getAttribute('value');
        await p.check(`input[name="selected[]"][value="${pending}"]`);
        let forged = '';
        await p.route('**/mod/stage/deve.php*', async (route) => {
          const req = route.request();
          if (req.method() === 'POST' && (req.postData() || '').includes('bulkvalidate')) {
            forged = (req.postData() || '') + `&selected%5B%5D=${v}`;
            await route.continue({ postData: forged });
          } else await route.continue();
        });
        await L.clickNav(p, p.locator('button[name=bulkvalidate]'));
        await p.unroute('**/mod/stage/deve.php*');
        const after = L.sql(`SELECT retainedduration, devecomment, devetime FROM mdl_stage_entry WHERE id=${v}`)[0];
        if (!forged.includes(`selected%5B%5D=${v}`)) throw new Error('Requête non forgée');
        if (after.join('|') !== before.join('|')) throw new Error(`Stage ${v} modifié : ${before.join('|')} → ${after.join('|')}`);
        if (S.entry(Number(pending)).status !== 3) throw new Error(`Stage ${pending} non validé`);
        return `stage ${v} : ${after.slice(0, 2).join(' | ')} ; ${await notes(p)}`;
      });

  },
};
