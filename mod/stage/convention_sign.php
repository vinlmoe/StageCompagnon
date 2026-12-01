<?php
// This file is part of Moodle - http://moodle.org/
//
// This program is free software: you can redistribute it and/or modify
// it under the terms of the GNU General Public License as published by
// the Free Software Foundation, either version 3 of the License, or
// (at your option) any later version.
//
// This program is distributed in the hope that it will be useful,
// but WITHOUT ANY WARRANTY; without even the implied warranty of
// MERCHANTABILITY or FITNESS FOR A PARTICULAR PURPOSE.  See the
// GNU General Public License for more details.
//
// You should have received a copy of the GNU General Public License
// along with Moodle.  If not, see <http://www.gnu.org/licenses/>.

/**
 * Passage d'une convention de stage au statut "signée" (DEVE) : le PDF de la convention
 * effectivement signée (scan du document papier) peut être téléversé ici, facultativement. Cette
 * étape ouvre le droit à l'auto-évaluation de l'étudiant et à l'évaluation de l'enseignant
 * référent, que le PDF soit fourni ou non ; s'il est fourni, il devient téléchargeable par
 * l'étudiant, la DEVE et l'enseignant référent (convention_signed.php).
 *
 * @package   mod_stage
 * @copyright 2026 Sébastien Lefebvre
 * @license   http://www.gnu.org/copyleft/gpl.html GNU GPL v3 or later
 */

require(__DIR__ . '/../../config.php');
require_once($CFG->dirroot . '/mod/stage/lib.php');
require_once($CFG->dirroot . '/mod/stage/locallib.php');
require_once($CFG->dirroot . '/mod/stage/classes/form/convention_sign_form.php');

use mod_stage\form\convention_sign_form;

$id = required_param('id', PARAM_INT);
$entryid = required_param('entryid', PARAM_INT);
$returnurlparam = optional_param('returnurl', '', PARAM_LOCALURL);

$cm = get_coursemodule_from_id('stage', $id, 0, false, MUST_EXIST);
$course = get_course($cm->course);
$stage = $DB->get_record('stage', ['id' => $cm->instance], '*', MUST_EXIST);

require_login($course, true, $cm);
$context = context_module::instance($cm->id);
require_capability('mod/stage:registerstages', $context);

$entry = $DB->get_record('stage_entry', ['id' => $entryid, 'stageid' => $stage->id], '*', MUST_EXIST);
$student = $DB->get_record('user', ['id' => $entry->userid], '*', MUST_EXIST);

// Accessible depuis la liste des conventions mais aussi depuis register.php et
// stage_render_entry_management_actions() (résumé de l'étudiant, tableau de pilotage...) : le
// retour honore l'origine réelle si elle a été transmise, à défaut la liste des conventions.
$backurl = $returnurlparam !== ''
    ? new moodle_url($returnurlparam)
    : new moodle_url('/mod/stage/conventions.php', ['id' => $cm->id]);

if ((int) $entry->conventionstatus !== STAGE_CONVENTION_EDITED) {
    redirect($backurl);
}
// Un stage annulé ne poursuit pas le circuit de sa convention : il doit d'abord être réinitialisé.
if ((int) $entry->status === STAGE_STATUS_ANNULE) {
    redirect($backurl, get_string('conventionentrycancelled', 'mod_stage'), null, \core\output\notification::NOTIFY_WARNING);
}

// Activité qui signe ses conventions par Sign.vet : « Marquer signée » mène d'abord à la signature
// électronique, d'où la DEVE peut revenir ici (paper=1) pour une convention signée sur papier. Tant
// qu'une demande de signature électronique est en cours, la convention ne se marque pas signée à
// la main : il faut d'abord annuler la demande.
$paper = optional_param('paper', 0, PARAM_BOOL);
$signveturl = new moodle_url('/mod/stage/convention_signvet.php', [
    'id' => $cm->id, 'entryid' => $entryid, 'returnurl' => $returnurlparam,
]);
if (\mod_stage\local\signvet\manager::active_request((int) $entry->id)) {
    redirect($signveturl, get_string('signvetpaperblocked', 'mod_stage'), null, \core\output\notification::NOTIFY_WARNING);
}
if (!$paper && \mod_stage\local\signvet\manager::is_enabled_for($stage)) {
    redirect($signveturl);
}

$baseurl = new moodle_url('/mod/stage/convention_sign.php', [
    'id' => $cm->id, 'entryid' => $entryid, 'paper' => $paper, 'returnurl' => $returnurlparam,
]);
$PAGE->set_url($baseurl);
$PAGE->set_title(format_string($stage->name) . ' - ' . get_string('conventionmarksigned', 'mod_stage'));
$PAGE->set_heading(format_string($course->fullname));
$PAGE->set_context($context);

$filemanageroptions = [
    'subdirs' => 0, 'maxfiles' => 1, 'maxbytes' => stage_max_upload_bytes($context), 'accepted_types' => ['.pdf'],
];

$mform = new convention_sign_form($baseurl, [
    'studentname' => fullname($student), 'maxbytes' => $filemanageroptions['maxbytes'],
]);

$draftitemid = file_get_submitted_draft_itemid('signedfile');
file_prepare_draft_area($draftitemid, $context->id, 'mod_stage', 'signedconvention', $entryid, $filemanageroptions);

$mform->set_data((object) ['id' => $cm->id, 'entryid' => $entryid, 'signedfile' => $draftitemid]);

if ($mform->is_cancelled()) {
    redirect($backurl);
} else if ($data = $mform->get_data()) {
    // Exemplaire signé et statut ensemble, et seulement si la convention est toujours « éditée » et
    // le stage non annulé : un autre membre de la DEVE a pu la traiter entre-temps.
    $deveid = $USER->id;
    $applied = stage_run_entry_transition(function () use ($entry, $data, $context, $entryid, $filemanageroptions, $deveid) {
        // Relu dans la transaction : une convention envoyée en signature électronique entre
        // l'affichage du formulaire et son envoi ne se marque pas signée à la main.
        if (\mod_stage\local\signvet\manager::active_request((int) $entry->id)) {
            return false;
        }
        if (!stage_convention_mark_signed($entry, $deveid, [STAGE_CONVENTION_EDITED])) {
            return false;
        }
        file_save_draft_area_files(
            $data->signedfile,
            $context->id,
            'mod_stage',
            'signedconvention',
            $entryid,
            $filemanageroptions
        );
        return true;
    });
    if (!$applied) {
        redirect($backurl, get_string('errorentrychanged', 'mod_stage'), null, \core\output\notification::NOTIFY_WARNING);
    }
    redirect(
        $backurl,
        get_string('conventionmarkedsigned', 'mod_stage'),
        null,
        \core\output\notification::NOTIFY_SUCCESS
    );
}

echo $OUTPUT->header();
echo $OUTPUT->heading(get_string('conventionmarksigned', 'mod_stage'));
echo html_writer::link($backurl, get_string('back'));

echo $OUTPUT->box(get_string('conventionsignedfile_help', 'mod_stage'), 'generalbox mb-3');

$mform->display();

echo $OUTPUT->footer();
