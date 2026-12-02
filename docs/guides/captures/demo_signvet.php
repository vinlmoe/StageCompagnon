<?php
// Complément du site de démonstration (à lancer après demo_data.php) : signature électronique des
// conventions par Sign.vet, pour les captures 98 à 107 (plan_signvet.json).
//
//   php docs/guides/captures/demo_signvet.php /chemin/vers/moodle/config.php <etape>
//
// Aucun appel n'est fait au service réel : le faux service des tests
// (mod/stage/tests/fixtures/fake_signvet_client.php) tient lieu de Sign.vet, et son état est gardé
// dans le dossier de données de Moodle entre deux étapes. Les étapes se jouent dans l'ordre, les
// captures entre chacune (voir README.md) :
// - parties : l'option est activée sur le site et dans la promotion 2030 (Claire Martin signe pour
//   l'établissement), la convention éditée de Camille Leroy est envoyée en signature, Camille
//   Leroy et son maître de stage ont signé ;
// - etablissement : les autres parties ont signé, la convention est partie à l'établissement ;
// - signee : l'établissement a signé, la convention est signée.
// L'étape « parties » est rejouable : elle efface d'abord les demandes de la convention.
define('CLI_SCRIPT', true);
require($argv[1]);
require_once($CFG->dirroot . '/mod/stage/locallib.php');
require_once($CFG->dirroot . '/mod/stage/tests/fixtures/fake_signvet_client.php');

use mod_stage\local\signvet\manager;

$step = $argv[2] ?? 'parties';
$cm = $DB->get_record_sql("SELECT cm.* FROM {course_modules} cm JOIN {modules} m ON m.id = cm.module AND m.name = 'stage'
    ORDER BY cm.id ASC", [], IGNORE_MULTIPLE);
$context = context_module::instance($cm->id);
$deve = $DB->get_record('user', ['username' => 'cmartin'], '*', MUST_EXIST);
\core\session\manager::set_user($deve);
$student = $DB->get_record('user', ['username' => 'cleroy'], '*', MUST_EXIST);
$entry = $DB->get_record('stage_entry', [
    'stageid' => $cm->instance, 'userid' => $student->id, 'structure' => 'Clinique vétérinaire du Parc',
], '*', MUST_EXIST);

$statefile = $CFG->dataroot . '/demo_signvet_service.ser';
$service = ($step !== 'parties' && file_exists($statefile))
    ? unserialize(file_get_contents($statefile)) : new \mod_stage\fake_signvet_client();
manager::set_client($service);

if ($step === 'parties') {
    set_config('signvetenabled', 1, 'mod_stage');
    set_config('signvetenvironment', 'preprod', 'mod_stage');
    set_config('signvetshortcut', 'env-demo', 'mod_stage');
    set_config('signvettoken', 'jeton-de-demonstration', 'mod_stage');
    $DB->update_record('stage', (object) [
        'id' => $cm->instance, 'conventionsignmode' => STAGE_CONVENTION_SIGNMODE_SIGNVET,
        'establishmentsignatory' => 'Claire Martin', 'establishmentsignatoryemail' => 'claire.martin@env-demo.example.com',
    ]);
    $stage = $DB->get_record('stage', ['id' => $cm->instance], '*', MUST_EXIST);

    // Le représentant de l'organisme n'est pas le maître de stage : deux signataires distincts.
    $DB->set_field('stage_convention_detail', 'hostrepresentative', 'Dr Paul Renaud', ['entryid' => $entry->id]);
    // Le mobile de l'étudiante est confirmé ; l'organisme et le maître de stage n'ont qu'une ligne
    // fixe, non confirmée : ils signent par courriel seul.
    $DB->set_field('stage_convention_detail', 'studentphonemobile', 1, ['entryid' => $entry->id]);
    manager::delete_for_entries([(int) $entry->id]);
    get_file_storage()->delete_area_files($context->id, 'mod_stage', STAGE_SIGNVET_DOCUMENT_FILEAREA, $entry->id);
    get_file_storage()->delete_area_files($context->id, 'mod_stage', STAGE_SIGNVET_PROOF_FILEAREA, $entry->id);
    $DB->set_field('stage_entry', 'conventionstatus', STAGE_CONVENTION_EDITED, ['id' => $entry->id]);
    $entry = $DB->get_record('stage_entry', ['id' => $entry->id], '*', MUST_EXIST);

    $request = manager::start($stage, $entry, $context, (int) $deve->id);
    // Jeton de consultation fixe, pour que l'adresse de la capture du maître de stage soit stable.
    $DB->set_field('stage_signvet_request', 'viewtoken', str_repeat('d', 64), ['id' => $request->id]);
    manager::advance((int) $request->id);
    $service->sign($request->externalref, $student->email);
    $service->sign($request->externalref, 's.garnier@clinique-demo.example.com');
    manager::advance((int) $request->id);
} else {
    $active = manager::active_request((int) $entry->id);
    if (!$active) {
        cli_error('Aucune demande en cours : rejouer l\'étape « parties ».');
    }
    $service->sign($active->externalref);
    manager::advance((int) $active->id);
}
file_put_contents($statefile, serialize($service));

foreach (manager::requests((int) $entry->id) as $request) {
    echo "Demande {$request->id}, étape {$request->phase} : {$request->state}\n";
}
echo "Module {$cm->id}, saisie {$entry->id}, convention au statut "
    . $DB->get_field('stage_entry', 'conventionstatus', ['id' => $entry->id]) . "\n";
