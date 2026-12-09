<?php
// Complète le jeu de mesure : fichiers déposés, demandes de signature, responsables de
// thématique, questionnaire de demande, courriels personnalisés.
define('CLI_SCRIPT', true);
require(getenv('MOODLE_CONFIG'));
require_once($CFG->libdir . "/testing/generator/lib.php");
require_once($CFG->dirroot . '/mod/stage/locallib.php');
require_once($CFG->dirroot . '/mod/stage/tests/generator/lib.php');
\core\session\manager::set_user(get_admin());
$site = json_decode(file_get_contents(__DIR__ . '/site.json'));
$stage = $DB->get_record('stage', ['id' => $site->stageid]);
$context = context_module::instance($site->cmid);
$fs = get_file_storage();
$gen = new testing_data_generator();
$sg = $gen->get_plugin_generator('mod_stage');
$now = time();
$n = ['signed' => 0, 'report' => 0, 'signvet' => 0];
foreach ($DB->get_records('stage_entry', ['stageid' => $stage->id], 'id ASC') as $e) {
    $base = ['contextid' => $context->id, 'component' => 'mod_stage', 'itemid' => $e->id, 'filepath' => '/'];
    // Deux conventions signées sur trois ont leur scan.
    if ((int) $e->conventionstatus === STAGE_CONVENTION_SIGNED && $e->id % 3 != 0) {
        $fs->create_file_from_string($base + ['filearea' => 'signedconvention', 'filename' => 'convention.pdf'], "%PDF $e->id");
        $n['signed']++;
    }
    // Rapports : un ou trois fichiers pour un stage évalué sur deux.
    if ((int) $e->status >= STAGE_STATUS_EVAL_ETUDIANT && $e->id % 2 == 0) {
        foreach ($e->id % 4 == 0 ? ['rapport.pdf', 'Annexe 1.pdf', 'bilan.docx'] : ['rapport.pdf'] as $name) {
            $fs->create_file_from_string($base + ['filearea' => STAGE_REPORT_FILEAREA, 'filename' => $name], str_repeat('x', 100 + $e->id));
        }
        $n['report']++;
    }
    // Demandes de signature électronique : terminée pour une convention signée sur cinq.
    if ((int) $e->conventionstatus === STAGE_CONVENTION_SIGNED && $e->id % 5 == 0) {
        $DB->insert_record('stage_signvet_request', (object) ['entryid' => $e->id, 'externalref' => "ref-$e->id",
            'documentref' => "doc-$e->id", 'viewtoken' => hash('sha256', "v$e->id"), 'state' => 'completed',
            'createdby' => get_admin()->id, 'timecreated' => $now, 'timemodified' => $now, 'timecompleted' => $now]);
        $n['signvet']++;
    }
}
// Responsables de thématique.
$teachers = array_values($DB->get_records_select('user', $DB->sql_like('username', '?'), ["t{$site->tag}\\_%"], 'id ASC', 'id'));
foreach ($site->themes as $i => $themeid) {
    if ($i % 3 != 2) {
        stage_set_theme_teachers($themeid, array_map(fn($t) => $t->id, array_slice($teachers, $i, 1 + $i % 3)));
    }
}
// Questionnaires de demande : une liste commune à quatre thématiques, une propre à une autre.
$mk = function ($name, $order) use ($DB, $stage, $now) {
    return $DB->insert_record('stage_question', (object) ['stageid' => $stage->id, 'themeid' => 0, 'evaltype' => 'request',
        'qtype' => 'text', 'name' => $name, 'required' => 1, 'sortorder' => $order, 'timecreated' => $now, 'timemodified' => $now]);
};
$sg->create_evallist($stage, 'request', [$mk('Pourquoi ce stage ?', 2), $mk('Logement prévu ?', 1)], array_slice($site->themes, 0, 4), 'Demande commune');
$sg->create_evallist($stage, 'request', [$mk('Projet de recherche', 1)], [$site->themes[7]], 'Demande recherche');
// Courriels personnalisés.
$keys = array_keys(stage_get_email_definitions());
stage_save_email_template($stage->id, $keys[0], 'Sujet personnalisé', 'Corps personnalisé');
stage_save_email_template($stage->id, $keys[2], '', 'Corps seul');
echo json_encode($n), "\n";
