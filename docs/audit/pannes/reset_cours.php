<?php
// Réinitialisation du cours (stage_reset_userdata → stage_delete_entries) arrêtée en cours.
define('CLI_SCRIPT', true);
require(getenv('MOODLE_CONFIG'));
require_once($CFG->dirroot . '/mod/stage/lib.php');
require_once($CFG->dirroot . '/mod/stage/locallib.php');
\core\session\manager::set_user(get_admin());
$site = json_decode(file_get_contents($argv[1]), true);
$s = $site['stageid'];
$state = function () use ($DB, $s) {
    return sprintf('%d stages, %d sans plage, %d plages, %d réponses, %d détails de convention',
        $DB->count_records('stage_entry', ['stageid' => $s]),
        $DB->count_records_sql("SELECT COUNT(*) FROM {stage_entry} e WHERE stageid = ? AND NOT EXISTS (SELECT 1 FROM {stage_entry_period} p WHERE p.entryid = e.id)", [$s]),
        $DB->count_records_sql("SELECT COUNT(*) FROM {stage_entry_period} p JOIN {stage_entry} e ON e.id = p.entryid WHERE e.stageid = ?", [$s]),
        $DB->count_records_sql("SELECT COUNT(*) FROM {stage_answer} p JOIN {stage_entry} e ON e.id = p.entryid WHERE e.stageid = ?", [$s]),
        $DB->count_records_sql("SELECT COUNT(*) FROM {stage_convention_detail} p JOIN {stage_entry} e ON e.id = p.entryid WHERE e.stageid = ?", [$s]));
};
if (($argv[2] ?? '') === 'state') {
    echo $state(), "\n";
    exit(0);
}
faulty_native_moodle_database::arm((int) $argv[2], 'kill');
stage_reset_userdata((object) ['courseid' => $site['courseid'], 'reset_stage_entries' => 1]);
echo "réinitialisation complète : ", $state(), "\n";
