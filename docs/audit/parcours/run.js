// Lanceur des tests de bout en bout.
// Usage : node run.js [--reset] [processus ...]
//   --reset : remet le site à zéro (reset.sh) avant de jouer ; --state=main|branch choisit la
//   sauvegarde (défaut branch).
//   sans processus : tous, dans l'ordre des fichiers de processes/ ; sinon ceux dont l'identifiant
//   commence par l'un des arguments (ex. « stage », « these3 »).
// Rapport : out/results.json et out/results.md (captures d'échec dans out/shots/).
process.env.TZ = 'Europe/Paris'; // Dates du formulaire et horodatages de Moodle : fuseau du site.
const fs = require('fs');
const path = require('path');
const { execFileSync } = require('child_process');
const L = require('./lib');

(async () => {
  const args = process.argv.slice(2);
  const reset = args.includes('--reset');
  const state = ((args.find((a) => a.startsWith('--state=')) || '--state=branch').split('=')[1]);
  const wanted = args.filter((a) => !a.startsWith('--'));
  const t0 = Date.now();
  // Exécution complète : captures et rapport précédents écartés.
  if (!wanted.length) {
    const shots = path.join(L.OUT, 'shots');
    for (const f of fs.readdirSync(shots)) fs.unlinkSync(path.join(shots, f));
    const prev = path.join(L.OUT, 'results.json');
    if (fs.existsSync(prev)) fs.unlinkSync(prev);
  }
  // État du site (main ou branch) : celui de la dernière remise à zéro, mémorisé dans out/state.txt ;
  // les processus le lisent dans process.env.E2E_STATE.
  const stateFile = path.join(L.OUT, 'state.txt');
  if (reset) fs.writeFileSync(stateFile, state);
  process.env.E2E_STATE = fs.existsSync(stateFile) ? fs.readFileSync(stateFile, 'utf8').trim() : state;
  if (reset) {
    console.log('Remise à zéro du site…');
    execFileSync('sh', [path.join(__dirname, 'reset.sh'), state], { stdio: 'inherit' });
  }
  const dir = path.join(__dirname, 'processes');
  const procs = fs.readdirSync(dir).filter((f) => f.endsWith('.js')).sort().map((f) => require(path.join(dir, f)))
    .filter((p) => !wanted.length || wanted.some((w) => p.id.startsWith(w)));
  const results = [];
  for (const def of procs) {
    console.log(`\n== ${def.title}`);
    await L.start();
    const P = new L.Process(def);
    const p0 = Date.now();
    try {
      await def.run(P);
    } catch (e) {
      P.steps.push({ actor: '-', action: 'Exception du script de test', expected: '-', status: 'ÉCHEC', error: String(e.stack || e).slice(0, 1500), problems: [] });
      console.log('  Exception', e);
    }
    await L.stop();
    results.push({ id: def.id, title: def.title, notes: def.notes || '', ms: Date.now() - p0, steps: P.steps,
      status: P.steps.some((s) => s.status === 'ÉCHEC') ? 'ÉCHEC' : 'OK' });
  }
  const total = Date.now() - t0;
  const out = L.OUT;
  // Résultats partiels : fusion avec un rapport précédent si seuls quelques processus sont joués.
  let all = results;
  const jsonFile = path.join(out, 'results.json');
  if (wanted.length && fs.existsSync(jsonFile)) {
    const prev = JSON.parse(fs.readFileSync(jsonFile, 'utf8')).processes || [];
    all = prev.filter((p) => !results.some((r) => r.id === p.id)).concat(results).sort((a, b) => a.id.localeCompare(b.id));
  }
  fs.writeFileSync(jsonFile, JSON.stringify({ date: new Date().toISOString(), reset, state: process.env.E2E_STATE, durationms: total, processes: all }, null, 1));
  const md = [];
  md.push(`# Tests de bout en bout — ${new Date().toLocaleString('fr-FR', { timeZone: 'Europe/Paris' })}`, '');
  md.push(`Durée de cette exécution : ${(total / 1000).toFixed(0)} s${reset ? ` (remise à zéro comprise)` : ''} ; état du site : « ${process.env.E2E_STATE} ».`, '');
  md.push('| Processus | Étapes OK | Échecs | Non jouées | Statut |', '|---|---|---|---|---|');
  for (const r of all) {
    const c = (s) => r.steps.filter((x) => x.status === s).length;
    md.push(`| ${r.title} | ${c('OK')} | ${c('ÉCHEC')} | ${c('NON JOUÉ')} | ${r.status} |`);
  }
  for (const r of all) {
    md.push('', `## ${r.title}`, '');
    if (r.notes) md.push(r.notes, '');
    md.push('| # | Acteur | Action | Vérification attendue | Résultat |', '|---|---|---|---|---|');
    r.steps.forEach((s, i) => md.push(`| ${i + 1} | ${s.actor} | ${s.action.replace(/\|/g, '/')} | ${s.expected.replace(/\|/g, '/')} | ${s.status} |`));
    const bad = r.steps.filter((s) => s.status === 'ÉCHEC');
    for (const s of bad) {
      md.push('', `**Échec étape ${r.steps.indexOf(s) + 1}** (${s.actor} — ${s.action}) : ${s.error}`);
      if (s.url) md.push(`- page : \`${s.url}\``);
      for (const pb of s.problems || []) md.push(`- ${pb}`);
      if (s.screenshot) md.push(`- capture : \`${s.screenshot}\``);
    }
    const obs = r.steps.filter((s) => s.observed && s.status === 'OK');
    if (obs.length) {
      md.push('', 'Observations :');
      for (const s of obs) md.push(`- étape ${r.steps.indexOf(s) + 1} : ${s.observed.replace(/\n/g, ' ').slice(0, 400)}`);
    }
  }
  fs.writeFileSync(path.join(out, 'results.md'), md.join('\n') + '\n');
  console.log(`\nRapport : ${path.join(out, 'results.md')} (${(total / 1000).toFixed(0)} s)`);
})().catch((e) => { console.error(e); process.exit(1); });
