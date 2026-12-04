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
 * Demande de convention de stage par l'étudiant ou par la DEVE agissant en son nom : choix de la
 * langue et d'un gabarit, ainsi que toutes les informations de la page 1 de la convention
 * (coordonnées de l'étudiant, organisme d'accueil, tuteur, modalités particulières, gratification,
 * congés). Si l'option est activée pour ce stage (voir
 * stage_convention_requires_teacher_validation()), la demande doit d'abord être validée par un
 * enseignant.e référent.e (convention_teacher_validate.php) avant d'être visible par la DEVE, qui
 * la valide ensuite (passage au statut "éditée" puis "signée", ce qui ouvre le droit à
 * l'auto-évaluation et à l'évaluation) depuis conventions.php.
 *
 * @package   mod_stage
 * @copyright 2026 Sébastien Lefebvre
 * @license   http://www.gnu.org/copyleft/gpl.html GNU GPL v3 or later
 */

require(__DIR__ . '/../../config.php');
require_once($CFG->dirroot . '/mod/stage/lib.php');
require_once($CFG->dirroot . '/mod/stage/locallib.php');
require_once($CFG->dirroot . '/mod/stage/classes/form/convention_request_form.php');

use mod_stage\form\convention_request_form;

$id = required_param('id', PARAM_INT);
$entryid = required_param('entryid', PARAM_INT);
$returnurlparam = optional_param('returnurl', '', PARAM_LOCALURL);

$cm = get_coursemodule_from_id('stage', $id, 0, false, MUST_EXIST);
$course = get_course($cm->course);
$stage = $DB->get_record('stage', ['id' => $cm->instance], '*', MUST_EXIST);

require_login($course, true, $cm);
$context = context_module::instance($cm->id);
$cansubmit = has_capability('mod/stage:submit', $context);
$canregister = has_capability('mod/stage:registerstages', $context);
if (!$cansubmit && !$canregister) {
    require_capability('mod/stage:submit', $context);
}

$entry = $DB->get_record('stage_entry', ['id' => $entryid, 'stageid' => $stage->id], '*', MUST_EXIST);
if (!$canregister && $entry->userid != $USER->id) {
    throw new moodle_exception('nopermissions', 'error', '', get_string('requestconvention', 'mod_stage'));
}

if ((int) $entry->conventionstatus === STAGE_CONVENTION_EXEMPT) {
    throw new moodle_exception('conventionrequestexempt', 'mod_stage');
}

$urlparams = ['id' => $cm->id, 'entryid' => $entryid];
if ($returnurlparam !== '') {
    $urlparams['returnurl'] = $returnurlparam;
}
$baseurl = new moodle_url('/mod/stage/convention_request.php', $urlparams);
$PAGE->set_url($baseurl);
$PAGE->set_title(format_string($stage->name) . ' - ' . get_string('requestconvention', 'mod_stage'));
$PAGE->set_heading(format_string($course->fullname));
$PAGE->set_context($context);

$viewurl = $returnurlparam !== ''
    ? new moodle_url($returnurlparam)
    : new moodle_url('/mod/stage/view.php', ['id' => $cm->id]);

$requeststatus = (int) $entry->conventionstatus;
if (!stage_convention_request_allowed($entry, $canregister)) {
    redirect(
        $viewurl,
        get_string(stage_convention_can_be_requested($entry->conventionstatus)
            ? 'conventionrequestclosed' : 'conventionalreadyrequested', 'mod_stage'),
        null,
        \core\output\notification::NOTIFY_INFO
    );
}

$templates = stage_get_convention_templates($stage->id);
if (empty($templates)) {
    echo $OUTPUT->header();
    echo $OUTPUT->notification(get_string('noconventiontemplatesyet', 'mod_stage'), \core\output\notification::NOTIFY_ERROR);
    echo html_writer::link($viewurl, get_string('back'));
    echo $OUTPUT->footer();
    exit;
}

$referentteachers = stage_get_student_teachers($stage->id, $entry->userid);
if (empty($referentteachers)) {
    echo $OUTPUT->header();
    echo $OUTPUT->notification(get_string('noreferentteacheryet', 'mod_stage'), \core\output\notification::NOTIFY_ERROR);
    echo html_writer::link($viewurl, get_string('back'));
    echo $OUTPUT->footer();
    exit;
}

$periods = array_values(stage_get_or_seed_entry_periods($entry));
// Check-list des prérequis de la thématique du stage : la thématique est déjà fixée par la saisie,
// seuls ses éléments sont donc proposés.
$checklistitems = stage_get_theme_checklist($entry->themeid);
$requestquestions = stage_get_questions($entry->themeid, 'request');
// Affectation à un organisme proposé dont découle la demande (voir placementlib.php).
$placementassignment = stage_placement_assignment_for_entry($entry);
$mform = new convention_request_form($baseurl, [
    'signvet' => \mod_stage\local\signvet\manager::is_enabled_for($stage),
    'templates' => $templates, 'referentteachers' => $referentteachers, 'periods' => $periods,
    'themeid' => (int) $entry->themeid, 'checklistitems' => $checklistitems, 'requestquestions' => $requestquestions,
    // Organismes proposés : la règle du SIRET ne s'impose qu'à l'étudiant, pas à la DEVE qui dépose
    // la demande à sa place.
    // Une demande qui découle de l'affectation de l'étudiant n'y est pas soumise non plus : le nom
    // de l'organisme, fixé par la saisie, ne se modifie pas dans ce formulaire.
    'placementtheme' => ($canregister || $placementassignment)
        ? null : $DB->get_record('stage_theme', ['id' => $entry->themeid]),
    'abroad' => !empty($entry->abroad),
    'stageid' => (int) $stage->id, 'entryuserid' => (int) $entry->userid, 'entryid' => (int) $entry->id,
    'overlapknownperiod' => [(int) $entry->datestart, (int) $entry->dateend],
    'country' => (string) $entry->country,
]);

$formdata = (object) ['id' => $cm->id, 'entryid' => $entryid];
$existingdetail = stage_get_convention_detail($entry->id);
if ($existingdetail) {
    foreach ($existingdetail as $field => $value) {
        if (!in_array($field, ['id', 'entryid', 'timecreated', 'timemodified'], true)) {
            $formdata->$field = $value;
        }
    }
}
$formdata->perioddatestart = array_map(function ($period) {
    return $period->datestart;
}, $periods);
$formdata->perioddateend = array_map(function ($period) {
    return $period->dateend;
}, $periods);
// Réponses déjà données à la check-list (demande refusée à corriger) : inutile de les ressaisir.
foreach (stage_checklist_form_data($checklistitems, stage_get_entry_checklist($entry->id)) as $field => $value) {
    $formdata->$field = $value;
}
// Réponses déjà données au questionnaire de demande, pour la même raison.
foreach (stage_request_question_form_data($entry->themeid, $requestquestions, stage_get_answers($entry->id)) as $field => $value) {
    $formdata->$field = $value;
}
$mform->set_data($formdata);

if ($mform->is_cancelled()) {
    redirect($viewurl);
} else if ($data = $mform->get_data()) {
    // Une demande déposée par la DEVE est directement transmise à son propre circuit de
    // traitement, même si les demandes étudiantes exigent normalement l'accord du référent.
    $requireteachervalidation = !$canregister && stage_convention_requires_teacher_validation($stage);
    // Demande, informations complémentaires, plages et check-list sont enregistrées ensemble :
    // une demande ne doit pas rester sans contenu après un échec en cours de route.
    $transaction = $DB->start_delegated_transaction();
    stage_request_convention($entry, $data->conventiontemplateid, $requireteachervalidation);
    // L'affectation encore libre de l'étudiant est rattachée au stage : elle ne servira pas une
    // seconde fois. Si elle a été utilisée entre-temps (autre onglet), elle reste où elle est.
    if (
        $placementassignment && (int) $placementassignment->entryid !== (int) $entry->id
            && stage_placement_assignment_usable_now($placementassignment->id)
    ) {
        stage_placement_link_entry($placementassignment->id, $entry->id);
    }

    $detail = new stdClass();
    $detail->referentteacherid = $data->referentteacherid;
    $detail->yearsituation = $data->yearsituation;
    $detail->stagetype = $data->stagetype;
    $detail->studentbirthdate = $data->studentbirthdate ?: null;
    $detail->studentaddress = $data->studentaddress;
    $detail->studentphone = $data->studentphone;
    $detail->hostaddress = $data->hostaddress;
    $detail->hostrepresentative = $data->hostrepresentative;
    $detail->hostrepresentativetitle = $data->hostrepresentativetitle;
    $detail->hostservice = $data->hostservice;
    $detail->hostphone = $data->hostphone;
    $detail->hostemail = $data->hostemail;
    $detail->hostlocation = $data->hostlocation;
    $detail->tutorname = $data->tutorname;
    $detail->tutorfunction = $data->tutorfunction;
    $detail->tutorphone = $data->tutorphone;
    stage_copy_phone_mobile_flags($detail, $data, (int) $entry->id);
    $detail->tutoremail = $data->tutoremail;
    $detail->nightpresence = !empty($data->nightpresence) ? 1 : 0;
    $detail->sundaypresence = !empty($data->sundaypresence) ? 1 : 0;
    $detail->holidaypresence = !empty($data->holidaypresence) ? 1 : 0;
    $detail->homebased = !empty($data->homebased) ? 1 : 0;
    $detail->othermodality = $data->othermodality;
    $detail->hasleave = !empty($data->hasleave) ? 1 : 0;
    $detail->leavedays = $detail->hasleave ? $data->leavedays : null;
    $detail->leavemodalities = $detail->hasleave ? $data->leavemodalities : '';
    $detail->gratificationamount = $data->gratificationamount;
    $detail->siret = stage_normalize_siret($data->siret ?? '') ?: null;
    $detail->paperrequestedbystudent = !empty($data->paperrequestedbystudent) ? 1 : 0;
    stage_save_convention_detail($entry->id, $detail);
    stage_save_request_answers(
        $entry->id,
        $requestquestions,
        stage_extract_request_answers($data, $entry->themeid, $requestquestions)
    );
    stage_save_entry_periods($entry->id, stage_extract_submitted_periods($data));
    // La check-list accompagne la demande sans figurer dans la convention elle-même : elle reste
    // consultable et corrigeable ensuite par la DEVE et l'enseignant référent (entrydetail.php).
    stage_save_entry_checklist(
        $entry->id,
        $checklistitems,
        stage_extract_submitted_checklist($data, $checklistitems)
    );
    $transaction->allow_commit();

    if ($requireteachervalidation) {
        stage_notify_teacher_convention_pending($stage, $cm, $entry);
    }

    redirect($viewurl, get_string('conventionrequested', 'mod_stage'), null, \core\output\notification::NOTIFY_SUCCESS);
}

echo $OUTPUT->header();
echo $OUTPUT->heading(get_string('requestconvention', 'mod_stage'));
echo html_writer::link($viewurl, get_string('back'));
if ($canregister) {
    $student = $DB->get_record('user', ['id' => $entry->userid], '*', MUST_EXIST);
    echo $OUTPUT->box(get_string('requestconventionfor', 'mod_stage', fullname($student)), 'generalbox my-3');
}

if ($requeststatus === STAGE_CONVENTION_REJECTED && !empty($entry->conventionrejectcomment)) {
    echo $OUTPUT->notification(
        get_string('conventionrejectedexplain', 'mod_stage', s($entry->conventionrejectcomment)),
        \core\output\notification::NOTIFY_WARNING
    );
}

echo $OUTPUT->box(get_string('requestconvention_help', 'mod_stage'), 'generalbox mb-3');

$mform->display();

echo $OUTPUT->footer();
