<?php
// This file is part of Moodle - http://moodle.org/
//
// Moodle is free software: you can redistribute it and/or modify
// it under the terms of the GNU General Public License as published by
// the Free Software Foundation, either version 3 of the License, or
// (at your option) any later version.
//
// Moodle is distributed in the hope that it will be useful,
// but WITHOUT ANY WARRANTY; without even the implied warranty of
// MERCHANTABILITY or FITNESS FOR A PARTICULAR PURPOSE.  See the
// GNU General Public License for more details.
//
// You should have received a copy of the GNU General Public License
// along with Moodle.  If not, see <https://www.gnu.org/licenses/>.

/**
 * Suivi des signatures d'une convention, pour le maître de stage.
 *
 * Page en lecture seule : qui doit signer, à quel titre, et où chacun en est. Le maître de stage
 * signe depuis l'invitation que Sign.vet lui adresse ; cette page ne permet aucune action.
 *
 * @package   mod_stage
 * @copyright 2026 Sébastien Lefebvre
 * @license   http://www.gnu.org/copyleft/gpl.html GNU GPL v3 or later
 */

// Pas de require_login() ici, et c'est volontaire : le maître de stage n'a pas de compte Moodle.
// Le contrôle d'accès est assuré par le jeton (64 caractères aléatoires, sous index unique), remis
// par courriel à l'envoi de la convention en signature et vérifié juste en dessous.
// phpcs:ignore moodle.Files.RequireLogin.Missing
require(__DIR__ . '/../../config.php');
require_once($CFG->dirroot . '/mod/stage/lib.php');
require_once($CFG->dirroot . '/mod/stage/locallib.php');

use mod_stage\local\signvet\manager;

$token = required_param('token', PARAM_ALPHANUM);

$PAGE->set_url(new moodle_url('/mod/stage/signvet_status.php', ['token' => $token]));
$PAGE->set_pagelayout('embedded');

$entry = manager::entry_by_view_token($token);
$stage = $entry ? $DB->get_record('stage', ['id' => $entry->stageid]) : null;
$cm = $stage ? get_coursemodule_from_instance('stage', $stage->id) : null;
$student = $entry ? $DB->get_record('user', ['id' => $entry->userid, 'deleted' => 0]) : null;
if (!$entry || !$stage || !$cm || !$student) {
    $PAGE->set_context(context_system::instance());
    $PAGE->set_title(get_string('signvetpagetitle', 'mod_stage'));
    echo $OUTPUT->header();
    echo $OUTPUT->notification(get_string('signvetinvalidtoken', 'mod_stage'), 'error');
    echo $OUTPUT->footer();
    exit;
}

// La convention (FR ou EN selon le gabarit) fixe la langue dans laquelle le maître de stage, qui
// n'a pas de langue personnelle, est adressé.
$lang = stage_get_entry_convention_lang($entry);
force_current_language($lang);

$PAGE->set_context(context_module::instance($cm->id));
$PAGE->set_title(get_string('signvetpagetitle', 'mod_stage'));
$PAGE->set_heading(format_string($stage->name));

echo $OUTPUT->header();
echo $OUTPUT->heading(get_string('signvetpagetitle', 'mod_stage'));
echo html_writer::tag('p', get_string('signvetstatusfor', 'mod_stage', (object) [
    'student' => fullname($student),
    'structure' => s($entry->structure),
]));
if ((int) $entry->status === STAGE_STATUS_ANNULE) {
    echo $OUTPUT->notification(get_string('conventionentrycancelled', 'mod_stage'), 'warning');
} else {
    // Relecture à la consultation, espacée par manager::VIEW_DELAY quel que soit le nombre de visites.
    manager::refresh_on_view((int) $entry->id);
    $entry = $DB->get_record('stage_entry', ['id' => $entry->id], '*', MUST_EXIST);
    echo manager::readonly_status($stage, $entry);
    echo html_writer::tag('p', get_string('signvetstatushelp', 'mod_stage'), ['class' => 'text-muted']);
}
echo $OUTPUT->footer();
