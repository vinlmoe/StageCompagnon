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
 * Revue par la DEVE d'une demande de convention soumise par l'étudiant : affiche le formulaire
 * rempli par l'étudiant, éditable, avec deux actions possibles : valider (enregistre les
 * éventuelles corrections, fait passer la convention au statut "éditée" et télécharge
 * immédiatement le PDF généré) ou refuser avec un commentaire obligatoire (envoyé par courriel à
 * l'étudiant, qui peut alors corriger et resoumettre sa demande depuis student_register.php, en
 * mode édition).
 *
 * @package   mod_stage
 * @copyright 2026 Sébastien Lefebvre
 * @license   http://www.gnu.org/copyleft/gpl.html GNU GPL v3 or later
 */

require(__DIR__ . '/../../config.php');
require_once($CFG->dirroot . '/mod/stage/lib.php');
require_once($CFG->dirroot . '/mod/stage/locallib.php');
require_once($CFG->dirroot . '/mod/stage/classes/form/convention_review_form.php');

use mod_stage\form\convention_review_form;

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

if ((int) $entry->conventionstatus !== STAGE_CONVENTION_REQUESTED) {
    redirect(
        $backurl,
        get_string('conventionnotrequested', 'mod_stage'),
        null,
        \core\output\notification::NOTIFY_INFO
    );
}
// Un stage annulé ne poursuit pas le circuit de sa convention : il doit d'abord être réinitialisé.
if ((int) $entry->status === STAGE_STATUS_ANNULE) {
    redirect($backurl, get_string('conventionentrycancelled', 'mod_stage'), null, \core\output\notification::NOTIFY_WARNING);
}

$referentteachers = stage_get_student_teachers($stage->id, $entry->userid);

// Le returnurl est intégré à l'URL d'action elle-même (et non ajouté en champ caché) : un
// moodleform ne reporte pas automatiquement les paramètres GET de la requête d'origine sur sa
// propre soumission, il serait donc perdu à la validation/au refus/à l'annulation sans cela.
$baseurl = new moodle_url(
    '/mod/stage/convention_review.php',
    ['id' => $cm->id, 'entryid' => $entryid, 'returnurl' => $returnurlparam]
);
$PAGE->set_url($baseurl);
$PAGE->set_title(format_string($stage->name) . ' - ' . get_string('conventionreview', 'mod_stage'));
$PAGE->set_heading(format_string($course->fullname));
$PAGE->set_context($context);

$detail = stage_get_convention_detail($entry->id);
$paperrequestedinfo = stage_convention_paper_requested_info($detail);

$periods = array_values(stage_get_or_seed_entry_periods($entry));
$mform = new convention_review_form($baseurl, [
    'referentteachers' => $referentteachers, 'periods' => $periods,
    // La validation DEVE télécharge immédiatement le PDF : le choix d'y inclure un cadre de
    // signatures se fait donc ici, et pas seulement lors d'une regénération ultérieure
    // (convention.php).
    'withsignatureoption' => true,
    // Activité qui signe par Sign.vet : deux boutons de validation remplacent la case, l'un envoie
    // la convention en signature électronique, l'autre en fait une convention papier.
    'signvet' => \mod_stage\local\signvet\manager::is_enabled_for($stage),
    'abroad' => !empty($entry->abroad),
    'stageid' => (int) $stage->id, 'entryuserid' => (int) $entry->userid, 'entryid' => (int) $entry->id,
    'overlapknownperiod' => [(int) $entry->datestart, (int) $entry->dateend],
    // Rappelle à la DEVE si l'étudiant et/ou l'enseignant référent a déjà demandé une convention
    // papier, pour expliquer pourquoi la case juste en dessous est précochée le cas échéant.
    'paperrequestedinfo' => $paperrequestedinfo !== null
        ? html_writer::div($paperrequestedinfo, 'alert alert-info') : null,
]);

$formdata = (object) ['id' => $cm->id, 'entryid' => $entryid];
if ($detail) {
    foreach ($detail as $field => $value) {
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
// Précoche la case d'impression si l'étudiant et/ou l'enseignant référent a demandé une convention
// papier : la DEVE peut toujours la décocher si elle juge que ce n'est finalement pas nécessaire.
$formdata->withsignatures = (!empty($detail->paperrequestedbystudent) || !empty($detail->paperrequestedbyteacher)) ? 1 : 0;
$mform->set_data($formdata);

if ($mform->is_cancelled()) {
    redirect($backurl);
} else if ($data = $mform->get_data()) {
    $newdetail = new stdClass();
    $newdetail->referentteacherid = $data->referentteacherid;
    $newdetail->yearsituation = $data->yearsituation;
    $newdetail->stagetype = $data->stagetype;
    $newdetail->studentbirthdate = $data->studentbirthdate ?: null;
    $newdetail->studentaddress = $data->studentaddress;
    $newdetail->studentphone = $data->studentphone;
    $newdetail->hostaddress = $data->hostaddress;
    $newdetail->hostrepresentative = $data->hostrepresentative;
    $newdetail->hostrepresentativetitle = $data->hostrepresentativetitle;
    $newdetail->hostservice = $data->hostservice;
    $newdetail->hostphone = $data->hostphone;
    $newdetail->hostemail = $data->hostemail;
    $newdetail->hostlocation = $data->hostlocation;
    $newdetail->tutorname = $data->tutorname;
    $newdetail->tutorfunction = $data->tutorfunction;
    $newdetail->tutorphone = $data->tutorphone;
    stage_copy_phone_mobile_flags($newdetail, $data, (int) $entry->id);
    $newdetail->tutoremail = $data->tutoremail;
    $newdetail->nightpresence = !empty($data->nightpresence) ? 1 : 0;
    $newdetail->sundaypresence = !empty($data->sundaypresence) ? 1 : 0;
    $newdetail->holidaypresence = !empty($data->holidaypresence) ? 1 : 0;
    $newdetail->homebased = !empty($data->homebased) ? 1 : 0;
    $newdetail->othermodality = $data->othermodality;
    $newdetail->hasleave = !empty($data->hasleave) ? 1 : 0;
    $newdetail->leavedays = $newdetail->hasleave ? $data->leavedays : null;
    $newdetail->leavemodalities = $newdetail->hasleave ? $data->leavemodalities : '';
    $newdetail->gratificationamount = $data->gratificationamount;
    $newdetail->siret = stage_normalize_siret($data->siret ?? '') ?: null;
    // Ni l'une ni l'autre de ces deux cases n'est éditable par la DEVE ici (voir
    // convention_review_form, 'withsignatures' ci-dessous étant la seule à sa disposition) :
    // reprises telles quelles depuis la demande initiale et sa validation par l'enseignant référent.
    $newdetail->paperrequestedbystudent = !empty($detail->paperrequestedbystudent) ? 1 : 0;
    $newdetail->paperrequestedbyteacher = !empty($detail->paperrequestedbyteacher) ? 1 : 0;
    // Activité qui signe par Sign.vet : le bouton de validation choisi décide du circuit (envoi en
    // signature électronique, ou convention papier avec son cadre de signatures). Ailleurs, la
    // case du cadre de signatures.
    $signvet = \mod_stage\local\signvet\manager::is_enabled_for($stage);
    $validated = !empty($data->validateconvention) || !empty($data->validateconventionpaper);
    $withsignatures = $signvet ? !empty($data->validateconventionpaper) : !empty($data->withsignatures);
    // Détail, plages et décision ensemble, et seulement si la demande attend toujours la DEVE :
    // un autre membre de la DEVE a pu la traiter, ou le stage être annulé, depuis l'ouverture du
    // formulaire (voir stage_update_entry_if_convention()).
    $deveid = $USER->id;
    $applied = stage_run_entry_transition(function () use ($entry, $newdetail, $data, $deveid, $validated) {
        $from = [STAGE_CONVENTION_REQUESTED];
        if ($validated) {
            $applied = stage_convention_mark_edited($entry, $deveid, $from);
        } else if (!empty($data->rejectconvention)) {
            $applied = stage_reject_convention($entry, $deveid, $data->rejectcomment, $from);
        } else {
            $applied = true;
        }
        if ($applied) {
            stage_save_convention_detail($entry->id, $newdetail);
            stage_save_entry_periods($entry->id, stage_extract_submitted_periods($data));
        }
        return $applied;
    });
    if (!$applied) {
        redirect($backurl, get_string('errorentrychanged', 'mod_stage'), null, \core\output\notification::NOTIFY_WARNING);
    }

    if ($validated) {
        $outcome = stage_convention_after_review_validation(
            $stage,
            $cm,
            $context,
            $entry,
            $withsignatures
        );
        if ($outcome['error'] !== null) {
            redirect(
                $backurl,
                get_string('conventionvalidatedpdferror', 'mod_stage', get_string($outcome['error'], 'mod_stage')),
                null,
                \core\output\notification::NOTIFY_WARNING
            );
        }
        // Activité qui signe par Sign.vet, validation « envoyer en signature » : la convention part
        // aussitôt en signature électronique et la DEVE arrive sur le suivi des signatures, qui
        // crée la demande chez Sign.vet et en montre l'avancement. Validation « papier » : rien
        // n'est envoyé, le PDF se télécharge avec son cadre de signatures.
        // La génération du PDF reste proposée dans les deux cas (liste des conventions).
        if ($signvet && !$withsignatures) {
            $entry = $DB->get_record('stage_entry', ['id' => $entry->id], '*', MUST_EXIST);
            $sending = \mod_stage\local\signvet\manager::send($stage, $entry, $context, (int) $USER->id);
            redirect(
                new moodle_url('/mod/stage/convention_signvet.php', [
                    'id' => $cm->id, 'entryid' => $entry->id, 'returnurl' => $backurl->out_as_local_url(false),
                ]),
                $sending['message'],
                null,
                $sending['type']
            );
        }
        $params = [
            'id' => $cm->id,
            'entryid' => $entry->id,
            'confirmgenerate' => 1,
            'withsignatures' => $withsignatures ? 1 : 0,
            'returnurl' => $backurl->out_as_local_url(false),
        ];
        if ($outcome['notified'] !== null) {
            $params['notified'] = $outcome['notified'] ? 1 : 0;
        }
        redirect(new moodle_url('/mod/stage/convention.php', $params));
    } else if (!empty($data->rejectconvention)) {
        stage_notify_student_convention_rejected($stage, $cm, $entry, $data->rejectcomment);
        redirect(
            $backurl,
            get_string('conventionrejected', 'mod_stage'),
            null,
            \core\output\notification::NOTIFY_SUCCESS
        );
    }

    redirect($backurl);
}

echo $OUTPUT->header();
echo $OUTPUT->heading(get_string('conventionreview', 'mod_stage'));
echo html_writer::link($backurl, get_string('back'));

echo $OUTPUT->box(get_string('conventionreviewfor', 'mod_stage', fullname($student)), 'generalbox mb-3');
$tutorwarning = stage_tutor_email_warning($context, $student, $detail->tutoremail ?? null);
if ($tutorwarning !== null) {
    echo $OUTPUT->notification($tutorwarning, \core\output\notification::NOTIFY_WARNING);
}

// Validations données avant la DEVE et questionnaire de demande, sur lesquels elle s'appuie aussi.
$validations = stage_render_convention_validation_status($stage, $entry);
if ($validations !== '') {
    echo $OUTPUT->box($validations, 'generalbox mb-3');
}
// Thématique à organismes proposés : la demande vient-elle d'une affectation ou est-elle hors liste ?
echo \mod_stage\output\placement_view::entry_origin($entry);
echo stage_render_request_answers($entry);

$mform->display();

// Check-list des prérequis renseignée par l'étudiant avec sa demande : elle ne fait pas partie de la
// convention, mais c'est ici qu'elle est utile, avant de la valider. La correction se fait sur sa
// propre page (entry_checklist.php), qui ramène ensuite ici.
echo stage_render_entry_checklist_section($stage, $cm, $context, $entry, $PAGE->url);

echo $OUTPUT->footer();
