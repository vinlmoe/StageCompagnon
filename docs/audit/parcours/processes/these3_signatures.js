// Thèses 3 : signatures en ligne (compte), signataire externe par lien à jeton, signature sur place,
// « Mes signatures » des agents DEVE.
const L = require('../lib');
const T = require('../theselib');

module.exports = {
  id: 'these3_signatures',
  title: 'Thèses 3 — Signatures : compte (Mes signatures), lien à jeton, sur place, plusieurs agents',
  notes: "Dossier de Manon Girard (validé par la DEVE, signatures en attente). Le jeton du lien de signature n'est " +
    "conservé que haché (SHA-256, colonne these_signature.token) et n'apparaît dans aucun journal : courriels désactivés " +
    "(noemailever), le lien n'est ni stocké ni consigné. Le test le régénère donc en CLI par la fonction du module " +
    "qu'appelle « Envoyer le lien » (\\mod_these\\local\\signaturetokens::request_signature, qui renvoie le jeton en clair " +
    "et en enregistre l'empreinte, remplaçant le lien précédent), puis l'utilise dans le navigateur sans compte.",
  async run(P) {
    const id = T.IDS.manon;
    let token = '';

    await P.step('Agent DEVE (proux)', 'Ouvre « Mes signatures »', 'Les documents DEVE du dossier de Manon Girard sont proposés (premier agent ou suppléant)', async (st) => {
      const p = await P.page(st, 'proux');
      await L.go(p, T.url('mysignatures.php'));
      await L.expectText(p, 'Manon Girard');
    });

    await P.step('Agent DEVE (agarnier)', 'Signe dans « Mes signatures » les documents de Manon Girard (signature enregistrée reprise, ou tracée la première fois)',
      'Documents signés à son nom ; signature enregistrée disponible ensuite', async (st) => {
        const p = await P.page(st, 'agarnier');
        const n = await T.signMine(p, id, ['deve', 'dgrep', 'dg']);
        const names = L.sql(`SELECT DISTINCT signername FROM mdl_these_signature WHERE dossierid=${id} AND slot IN ('deve','dgrep','dg') AND timesigned>0`).map((r) => r[0]);
        if (!names.length || names.some((x) => !/Anne Garnier/.test(x))) throw new Error('Signataires : ' + names.join(', '));
        await L.go(p, T.url('mysignatures.php'));
        await L.expectNoText(p, 'Aucune signature enregistrée');
        return `${n} document(s) signé(s) : ${names.join(', ')}`;
      });

    await P.step('Agent DEVE (proux)', 'Rouvre « Mes signatures »', 'Les documents de Manon Girard ont disparu (signés par l\'autre agent)', async (st) => {
      const p = await P.page(st, 'proux');
      await L.go(p, T.url('mysignatures.php'));
      await L.expectNoText(p, 'Manon Girard');
    });

    await P.step('CLI (fonction du module)', "Régénère le lien de signature du président du jury (équivalent de « Envoyer le lien »)",
      'Jeton en clair obtenu ; seule son empreinte est en base', async () => {
        const out = L.phpscript(`
require_once($CFG->dirroot . '/mod/these/locallib.php');
\\core\\session\\manager::set_user(get_admin());
$d = $DB->get_record('these_dossier', ['id' => ${id}], '*', MUST_EXIST);
$these = $DB->get_record('these', ['id' => $d->theseid], '*', MUST_EXIST);
$cm = get_coursemodule_from_instance('these', $these->id);
echo 'TOKEN=' . \\mod_these\\local\\signaturetokens::request_signature($these, $cm, $d, 'president') . "\\n";`);
        token = ((out.match(/TOKEN=(\w+)/) || [])[1]) || '';
        if (!token) throw new Error('Pas de jeton : ' + out.slice(-300));
        const crypto = require('crypto');
        const hash = crypto.createHash('sha256').update(token).digest('hex');
        const stored = L.sql(`SELECT DISTINCT token FROM mdl_these_signature WHERE dossierid=${id} AND slot='president'`).map((r) => r[0]);
        if (stored.includes(token)) throw new Error('Jeton stocké en clair');
        return `jeton de ${token.length} caractères ; empreinte SHA-256 ${stored.includes(hash) ? 'retrouvée' : 'non retrouvée (autre hachage)'} en base`;
      });

    await P.step('Président du jury (sans compte)', 'Ouvre le lien à jeton, consulte les documents et signe',
      'Page de signature sans connexion ; documents signés au nom du président', async (st) => {
        const p = await P.page(st, null);
        await L.go(p, `/mod/these/sign.php?token=${token}`);
        await L.expectText(p, 'Manon Girard');
        await T.sign(p);
        await L.clickNav(p, p.locator('input[type=submit]:not([name=cancel])').first());
        const left = L.sqlval(`SELECT COUNT(*) FROM mdl_these_signature WHERE dossierid=${id} AND slot='president' AND timesigned=0`);
        if (left !== '0') throw new Error(`${left} document(s) encore à signer par le président`);
        return (await L.text(p)).replace(/\s+/g, ' ').slice(0, 200);
      });

    await P.step('Président du jury (sans compte)', 'Rouvre le même lien après signature', 'Lien refusé (déjà utilisé)', async (st) => {
      const p = await P.page(st, null);
      return await L.expectDenied(p, `/mod/these/sign.php?token=${token}`);
    }, { soft: true });

    await P.step('DEVE (sbonnet)', 'Recueille sur place la signature du président du CCEM (identité vérifiée)',
      'Documents du CCEM signés ; le suivi indique la signature sur place', async (st) => {
        const p = await P.page(st, 'sbonnet');
        await T.signOnSite(p, id, 'ccem');
        const r = L.sql(`SELECT method, verifiedby FROM mdl_these_signature WHERE dossierid=${id} AND slot='ccem' AND timesigned>0`);
        if (!r.length) throw new Error('Aucune signature du CCEM');
        await L.go(p, T.url('signatures.php', { dossierid: id }));
        await L.expectText(p, /sur place/);
        return `méthodes : ${r.map((x) => x[0]).join(', ')}`;
      }, { soft: true });

    await P.step('DEVE (sbonnet)', 'Consulte le suivi des signatures du dossier', 'Président (lien) et agent DEVE signés (le CCEM est vérifié par l\'étape précédente)', async (st) => {
      const p = await P.page(st, 'sbonnet');
      await L.go(p, T.url('signatures.php', { dossierid: id }));
      await L.expectText(p, /Président du jury : Signé par/);
      await L.expectText(p, /DEVE : Signé par Anne Garnier/);
    });
  },
};
