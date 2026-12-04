<?php
// Commandes du banc d'essai de la signature électronique (voir README.md). Réponse en JSON.
//
//   php ctl.php <config.php> <commande> [arguments]
//
// - setup : active Sign.vet sur le site et dans la promotion 2030 du jeu de démonstration ;
// - reset <0|1> [courriel] : efface les demandes de la convention d'essai, la remet « éditée », vide
//   le faux service ; fixe le réglage « tous les signataires en même temps » et, s'il est donné, le
//   courriel du signataire de l'établissement ;
// - simultaneous <0|1> : change le seul réglage ;
// - sign <courriel|all>, refuse <courriel> <motif> : ce que font les signataires chez Sign.vet ;
// - fail <code HTTP> : le prochain appel au service échoue ;
// - age <secondes> : date la dernière lecture de la demande en cours d'autant de secondes ;
// - sync : passage de la tâche planifiée ;
// - reminder : ce que le rappel d'avant stage dit à l'étudiant ;
// - state : appels reçus par le service, demandes, état de la convention.
define('CLI_SCRIPT', true);
require($argv[1]);
require_once($CFG->dirroot . '/mod/stage/locallib.php');

use mod_stage\local\signvet\manager;

$command = $argv[2] ?? 'state';
$cm = $DB->get_record_sql("SELECT cm.* FROM {course_modules} cm JOIN {modules} m ON m.id = cm.module AND m.name = 'stage'
    ORDER BY cm.id ASC", [], IGNORE_MULTIPLE);
$context = context_module::instance($cm->id);
$student = $DB->get_record('user', ['username' => 'cleroy'], '*', MUST_EXIST);
$entry = $DB->get_record('stage_entry', [
    'stageid' => $cm->instance, 'userid' => $student->id, 'structure' => 'Clinique vétérinaire du Parc',
], '*', MUST_EXIST);
$service = new bench_signvet_client();
$service->load();
$active = manager::active_request((int) $entry->id);

switch ($command) {
    case 'setup':
        set_config('signvetenabled', 1, 'mod_stage');
        set_config('signvetenvironment', 'preprod', 'mod_stage');
        set_config('signvetshortcut', 'essai', 'mod_stage');
        set_config('signvettoken', 'jeton-du-banc', 'mod_stage');
        $DB->update_record('stage', (object) [
            'id' => $cm->instance, 'conventionsignmode' => STAGE_CONVENTION_SIGNMODE_SIGNVET,
            'establishmentsignatory' => 'Claire Martin',
            'establishmentsignatoryemail' => 'claire.martin@env-demo.example.com',
        ]);
        $DB->set_field('stage_convention_detail', 'hostrepresentative', 'Dr Paul Renaud', ['entryid' => $entry->id]);
        $DB->set_field('stage_convention_detail', 'studentphonemobile', 1, ['entryid' => $entry->id]);
        break;
    case 'reset':
        set_config('signvetsimultaneous', (int) ($argv[3] ?? 0), 'mod_stage');
        $DB->set_field(
            'stage',
            'establishmentsignatoryemail',
            $argv[4] ?? 'claire.martin@env-demo.example.com',
            ['id' => $cm->instance]
        );
        manager::delete_for_entries([(int) $entry->id]);
        $fs = get_file_storage();
        $fs->delete_area_files($context->id, 'mod_stage', STAGE_SIGNVET_DOCUMENT_FILEAREA, $entry->id);
        $fs->delete_area_files($context->id, 'mod_stage', STAGE_SIGNVET_PROOF_FILEAREA, $entry->id);
        $fs->delete_area_files($context->id, 'mod_stage', 'signedconvention', $entry->id);
        $DB->set_field('stage_entry', 'conventionstatus', STAGE_CONVENTION_EDITED, ['id' => $entry->id]);
        $DB->delete_records('task_adhoc', ['component' => 'mod_stage']);
        @unlink(bench_signvet_client::file());
        $service = new bench_signvet_client();
        break;
    case 'simultaneous':
        set_config('signvetsimultaneous', (int) $argv[3], 'mod_stage');
        break;
    case 'sign':
        $service->sign($active->externalref, $argv[3] === 'all' ? null : $argv[3]);
        $service->save();
        break;
    case 'refuse':
        $service->refuse($active->externalref, $argv[3], $argv[4] ?? 'Refus');
        $service->save();
        break;
    case 'fail':
        $service->fail_next((int) ($argv[3] ?? 503));
        $service->save();
        break;
    case 'age':
        $DB->set_field('stage_signvet_request', 'timechecked', time() - (int) $argv[3], ['id' => $active->id]);
        break;
    case 'sync':
        (new \mod_stage\task\signvet_sync())->execute();
        break;
    case 'reminder':
        echo json_encode(['text' => stage_convention_reminder_situation($entry, 'fr')], JSON_UNESCAPED_UNICODE), "\n";
        exit(0);
}

$service->load();
$requests = [];
foreach (manager::requests((int) $entry->id) as $request) {
    $recipients = [];
    foreach (manager::recipients($request) as $recipient) {
        $recipients[] = [
            'email' => $recipient['email'], 'roles' => $recipient['roles'], 'status' => $recipient['status'] ?? '',
        ];
    }
    $requests[] = [
        'id' => (int) $request->id, 'phase' => (int) $request->phase, 'state' => $request->state,
        'token' => $request->viewtoken, 'lasterror' => $request->lasterror, 'recipients' => $recipients,
    ];
}
echo json_encode([
    'cm' => (int) $cm->id,
    'entry' => (int) $entry->id,
    'calls' => count($service->calls),
    'reads' => count(array_filter($service->calls, fn($call) => preg_match('#^GET .*/transactions/[^/]+$#', $call))),
    'transactions' => count($service->transactions),
    'signed' => (int) $DB->get_field('stage_entry', 'conventionstatus', ['id' => $entry->id]) === STAGE_CONVENTION_SIGNED,
    'requests' => $requests,
], JSON_UNESCAPED_UNICODE), "\n";
