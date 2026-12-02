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
 * Permet à l'étudiant d'enregistrer lui-même un stage et de demander sa convention en une seule
 * saisie : crée la saisie (comme register.php le fait pour la DEVE), puis enchaîne directement
 * sur la demande de convention (comme convention_request.php), plutôt que d'obliger l'étudiant à
 * attendre que la DEVE enregistre le stage avant de pouvoir demander sa convention.
 *
 * Avec un entryid transmis, la page passe en mode édition : la saisie existante (enregistrée par
 * la DEVE, ou sa propre demande refusée) est complétée/corrigée plutôt que dupliquée, en réutilisant
 * le même formulaire pour ne maintenir qu'un seul jeu de champs. C'est ce mode, plutôt que
 * convention_request.php, qu'utilise désormais le bouton « Demander la convention » (voir
 * locallib.php, stage_render_entry_management_actions()).
 *
 * @package   mod_stage
 * @copyright 2026 Sébastien Lefebvre
 * @license   http://www.gnu.org/copyleft/gpl.html GNU GPL v3 or later
 */

require(__DIR__ . '/../../config.php');
require_once($CFG->dirroot . '/mod/stage/lib.php');
require_once($CFG->dirroot . '/mod/stage/locallib.php');
require_once($CFG->dirroot . '/mod/stage/classes/form/student_register_form.php');

use mod_stage\form\student_register_form;

$id = required_param('id', PARAM_INT);
$entryid = optional_param('entryid', 0, PARAM_INT);
// Thématique à organismes proposés dont l'étudiant utilise l'affectation : la demande est alors
// préremplie avec les coordonnées de l'organisme attribué (voir placementlib.php).
$placementthemeid = optional_param('placement', 0, PARAM_INT);

$cm = get_coursemodule_from_id('stage', $id, 0, false, MUST_EXIST);
$course = get_course($cm->course);
$stage = $DB->get_record('stage', ['id' => $cm->instance], '*', MUST_EXIST);

require_login($course, true, $cm);
$context = context_module::instance($cm->id);
require_capability('mod/stage:submit', $context);

$viewurl = new moodle_url('/mod/stage/view.php', ['id' => $cm->id]);

// Mode édition : la saisie doit appartenir à l'étudiant connecté et ne pas déjà avoir de
// convention en cours (mêmes conditions que convention_request.php, qu'il remplace pour ce cas).
$existingentry = null;
if ($entryid) {
    $existingentry = $DB->get_record('stage_entry', ['id' => $entryid, 'stageid' => $stage->id], '*', MUST_EXIST);
    if ($existingentry->userid != $USER->id) {
        throw new moodle_exception('nopermissions', 'error', '', get_string('registerstageandconvention', 'mod_stage'));
    }
    // Seul un stage simplement enregistré peut être modifié et soumis par l'étudiant : un stage
    // validé (import historique, validation directe par la DEVE) ou annulé ne doit plus changer
    // de thématique, d'année ni de durée par cette voie.
    if (!stage_convention_request_allowed($existingentry)) {
        redirect(
            $viewurl,
            get_string(stage_convention_can_be_requested($existingentry->conventionstatus)
            ? 'conventionrequestclosed' : 'conventionalreadyrequested', 'mod_stage'),
            null,
            \core\output\notification::NOTIFY_INFO
        );
    }
}

// Affectation à un organisme proposé dont découle la demande : celle à laquelle la saisie existante
// est déjà rattachée (demande refusée à corriger), ou celle de la thématique passée en paramètre.
$assignment = null;
if ($existingentry) {
    // Affectation déjà rattachée à la saisie, ou affectation encore inutilisée de l'étudiant si la
    // DEVE a enregistré le stage chez l'organisme attribué : la demande en découle alors, et lui
    // sera rattachée à l'enregistrement.
    $assignment = stage_placement_assignment_for_entry($existingentry);
} else if ($placementthemeid) {
    $assignment = stage_placement_get_assignment($placementthemeid, $USER->id) ?: null;
    if (
        !$assignment || !stage_placement_assignment_usable($assignment)
            || !$DB->record_exists('stage_theme', ['id' => $placementthemeid, 'stageid' => $stage->id, 'placementenabled' => 1])
    ) {
        redirect($viewurl, get_string('placementnotusable', 'mod_stage'), null, \core\output\notification::NOTIFY_INFO);
    }
}
$assignedoffer = $assignment ? $DB->get_record('stage_placement_offer', ['id' => $assignment->offerid]) : null;

// Demande refusée : la page dit qu'il s'agit de la corriger, et rappelle le motif plus bas.
$rejected = $existingentry && (int) $existingentry->conventionstatus === STAGE_CONVENTION_REJECTED;
if ($rejected) {
    $pagetitle = get_string('conventionfixrequest', 'mod_stage');
} else {
    $pagetitle = get_string($existingentry ? 'requestconvention' : 'registerstageandconvention', 'mod_stage');
}

$baseparams = ['id' => $cm->id];
if ($existingentry) {
    $baseparams['entryid'] = $entryid;
} else if ($assignment) {
    $baseparams['placement'] = $assignment->themeid;
}
$baseurl = new moodle_url('/mod/stage/student_register.php', $baseparams);
$PAGE->set_url($baseurl);
$PAGE->set_title(format_string($stage->name) . ' - ' . $pagetitle);
$PAGE->set_heading(format_string($course->fullname));
$PAGE->set_context($context);

$themes = stage_get_themes($stage->id, true);
// Une demande déposée à partir d'une affectation porte sur la thématique de cette affectation, et
// sur elle seule (même si elle a depuis été masquée aux étudiants).
if ($assignment) {
    $themes = $DB->get_records('stage_theme', ['id' => $assignment->themeid, 'stageid' => $stage->id]);
}
if (empty($themes)) {
    echo $OUTPUT->header();
    echo $OUTPUT->notification(get_string('nothemesyet', 'mod_stage'), \core\output\notification::NOTIFY_ERROR);
    echo html_writer::link($viewurl, get_string('back'));
    echo $OUTPUT->footer();
    exit;
}

$templates = stage_get_convention_templates($stage->id);
if (empty($templates)) {
    echo $OUTPUT->header();
    echo $OUTPUT->notification(get_string('noconventiontemplatesyet', 'mod_stage'), \core\output\notification::NOTIFY_ERROR);
    echo html_writer::link($viewurl, get_string('back'));
    echo $OUTPUT->footer();
    exit;
}

$referentteachers = stage_get_student_teachers($stage->id, $USER->id);
if (empty($referentteachers)) {
    echo $OUTPUT->header();
    echo $OUTPUT->notification(get_string('noreferentteacheryet', 'mod_stage'), \core\output\notification::NOTIFY_ERROR);
    echo html_writer::link($viewurl, get_string('back'));
    echo $OUTPUT->footer();
    exit;
}

$existingperiods = $existingentry ? array_values(stage_get_or_seed_entry_periods($existingentry)) : [];

// Check-list des prérequis de chaque thématique proposée : la thématique se choisissant dans ce
// formulaire, toutes sont chargées, et le formulaire ne montre que celle de la thématique
// sélectionnée (voir stage_add_checklist_fields()).
$checklistsbytheme = stage_get_theme_checklists(array_keys($themes));
$requestquestionsbytheme = stage_get_request_questions_by_theme(array_keys($themes));

$mform = new student_register_form($baseurl, [
    'signvet' => \mod_stage\local\signvet\manager::is_enabled_for($stage),
    'themes' => $themes,
    'templates' => $templates,
    'referentteachers' => $referentteachers,
    'stageid' => $stage->id,
    'userid' => $USER->id,
    'stage' => $stage,
    'editing' => $existingentry !== null,
    'excludeentryid' => $entryid,
    'periods' => $existingperiods,
    'checklistsbytheme' => $checklistsbytheme,
    'requestquestionsbytheme' => $requestquestionsbytheme,
    'assignment' => $assignment,
    'existingthemeid' => $existingentry ? (int) $existingentry->themeid : 0,
]);

if ($existingentry) {
    // Préremplit avec la saisie existante et sa convention déjà partiellement saisie, le cas
    // échéant (demande refusée à corriger) : mêmes champs que convention_request.php, plus ceux de
    // l'enregistrement du stage lui-même (thématique, dates, structure...), éditables ici aussi.
    $periods = $existingperiods;
    $formdata = (object) [
        'id' => $cm->id, 'entryid' => $entryid,
        'themeid' => $existingentry->themeid, 'studyyear' => $existingentry->studyyear,
        'structure' => $existingentry->structure, 'abroad' => $existingentry->abroad,
        'country' => $existingentry->country, 'declaredduration' => $existingentry->declaredduration,
        'perioddatestart' => array_map(fn($period) => $period->datestart, $periods),
        'perioddateend' => array_map(fn($period) => $period->dateend, $periods),
    ];
    $existingdetail = stage_get_convention_detail($existingentry->id);
    if ($existingdetail) {
        foreach ($existingdetail as $field => $value) {
            if (!in_array($field, ['id', 'entryid', 'timecreated', 'timemodified'], true)) {
                $formdata->$field = $value;
            }
        }
    }
    // Réponses déjà données à la check-list de la thématique actuelle de la saisie (demande
    // refusée à corriger) : inutile de les ressaisir.
    foreach (
        stage_checklist_form_data(
            $checklistsbytheme[(int) $existingentry->themeid] ?? [],
            stage_get_entry_checklist($existingentry->id)
        ) as $field => $value
    ) {
        $formdata->$field = $value;
    }
    $existingtheme = (int) $existingentry->themeid;
    foreach (
        stage_request_question_form_data(
            $existingtheme,
            $requestquestionsbytheme[$existingtheme] ?? [],
            stage_get_answers($existingentry->id)
        ) as $field => $value
    ) {
        $formdata->$field = $value;
    }
    $mform->set_data($formdata);
} else if ($assignedoffer) {
    // Coordonnées de l'organisme attribué : préremplies, et corrigeables si elles ont changé.
    $mform->set_data((object) (['id' => $cm->id, 'themeid' => $assignment->themeid] + stage_placement_prefill($assignedoffer)));
} else {
    $mform->set_data((object) ['id' => $cm->id]);
}

if ($mform->is_cancelled()) {
    redirect($viewurl);
} else if ($data = $mform->get_data()) {
    // Les dates du stage sont déduites des plages saisies, seul endroit où elles se renseignent
    // (voir stage_save_entry_periods()). Le formulaire a déjà refusé une saisie sans plage ou avec
    // des plages qui se recoupent.
    $periods = stage_extract_submitted_periods($data);

    // Stage, demande de convention, informations complémentaires, plages et check-list sont
    // enregistrés ensemble : un échec en cours de route ne doit pas laisser un stage dont la
    // demande de convention n'a pas de contenu.
    // Le formulaire ne contrôle pas les doublons, et un double envoi ne doit pas créer deux fois le
    // même stage : le contrôle est fait ici, sous le verrou de l'activité (qui couvre aussi un
    // enregistrement simultané par la DEVE), sur une saisie relue en base.
    $lock = stage_get_activity_lock($stage->id);
    $refused = null;
    // Autres stages dont la période recoupe celle-ci, relus sous le verrou : la confirmation donnée
    // dans le formulaire doit porter sur eux (voir overlap_confirmation), sinon la question est
    // reposée au lieu d'enregistrer.
    $overlaps = [];
    $reask = false;
    try {
        if ($existingentry) {
            $existingentry = $DB->get_record('stage_entry', ['id' => $existingentry->id], '*', MUST_EXIST);
            if (!stage_convention_request_allowed($existingentry)) {
                $refused = 'conventionalreadyrequested';
            } else if (
                $assignment && (int) $assignment->entryid !== (int) $existingentry->id
                    && !stage_placement_assignment_usable_now($assignment->id)
            ) {
                // Affectation encore libre à l'affichage, utilisée depuis pour un autre stage (autre
                // onglet) : la rattacher ici donnerait deux demandes pour une seule affectation.
                $refused = 'placementnotusable';
            }
        } else if ($assignment && !stage_placement_assignment_usable_now($assignment->id)) {
            // Relue sous le verrou : affectation retirée par la DEVE, ou déjà utilisée par un double envoi.
            $refused = 'placementnotusable';
        } else if (
            stage_entry_is_duplicate(
                $stage->id,
                $USER->id,
                $data->themeid,
                min(array_column($periods, 'datestart')),
                max(array_column($periods, 'dateend')),
                0,
                true
            )
        ) {
            $refused = 'errorduplicateentryown';
        }
        if ($refused === null) {
            $overlaps = stage_find_overlapping_entries(
                $stage->id,
                $USER->id,
                min(array_column($periods, 'datestart')),
                max(array_column($periods, 'dateend')),
                $existingentry ? (int) $existingentry->id : 0
            );
            $reask = !$mform->overlap_confirmed($data, $overlaps);
        }
        if ($refused === null && !$reask) {
            $transaction = $DB->start_delegated_transaction();
            if ($existingentry) {
                // Mode édition : on complète/corrige la saisie existante plutôt que d'en créer une autre.
                $DB->update_record('stage_entry', (object) [
                    'id' => $existingentry->id,
                    'themeid' => $data->themeid,
                    'studyyear' => $data->studyyear,
                    'structure' => $data->structure,
                    'abroad' => !empty($data->abroad) ? 1 : 0,
                    'country' => !empty($data->abroad) ? $data->country : '',
                    'declaredduration' => $data->declaredduration,
                    'timemodified' => time(),
                ]);
                $entry = $DB->get_record('stage_entry', ['id' => $existingentry->id], '*', MUST_EXIST);
                if ($assignment && (int) $assignment->entryid !== (int) $entry->id) {
                    stage_placement_link_entry($assignment->id, $entry->id);
                }
            } else {
                $newentryid = stage_register_entry(
                    $stage->id,
                    $USER->id,
                    $data->themeid,
                    $data->structure,
                    min(array_column($periods, 'datestart')),
                    max(array_column($periods, 'dateend')),
                    $data->declaredduration,
                    $data->studyyear,
                    STAGE_CONVENTION_NONE,
                    $data->abroad,
                    $data->country ?? ''
                );
                $entry = $DB->get_record('stage_entry', ['id' => $newentryid], '*', MUST_EXIST);
                if ($assignment) {
                    stage_placement_link_entry($assignment->id, $entry->id);
                } else {
                    // Demande hors liste sur une thématique à organismes proposés : l'étudiant a
                    // trouvé son stage, ses vœux sont retirés et l'appariement ne le placera pas.
                    $DB->delete_records('stage_placement_wish', ['themeid' => $entry->themeid, 'userid' => $USER->id]);
                }
            }

            $requireteachervalidation = stage_convention_requires_teacher_validation($stage);
            stage_request_convention($entry, $data->conventiontemplateid, $requireteachervalidation);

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
            stage_copy_phone_mobile_flags($detail, $data, $entry ? (int) $entry->id : 0);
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
            stage_save_entry_periods($entry->id, $periods);

            $requestquestions = $requestquestionsbytheme[(int) $data->themeid] ?? [];
            stage_save_request_answers(
                $entry->id,
                $requestquestions,
                stage_extract_request_answers($data, (int) $data->themeid, $requestquestions)
            );

            // Check-list des prérequis de la thématique retenue : elle accompagne la demande sans figurer
            // dans la convention, et reste corrigeable ensuite par la DEVE et l'enseignant référent.
            $checklistitems = $checklistsbytheme[(int) $data->themeid] ?? [];
            stage_save_entry_checklist(
                $entry->id,
                $checklistitems,
                stage_extract_submitted_checklist($data, $checklistitems)
            );
            $transaction->allow_commit();
        }
    } finally {
        $lock->release();
    }
    if ($refused !== null) {
        redirect($viewurl, get_string($refused, 'mod_stage'), null, \core\output\notification::NOTIFY_ERROR);
    }

    if ($reask) {
        // Formulaire réaffiché avec les valeurs saisies et la question à jour.
        $mform->reask_overlap($overlaps);
    } else {
        if ($requireteachervalidation) {
            stage_notify_teacher_convention_pending($stage, $cm, $entry);
        }

        redirect(
            $viewurl,
            get_string($existingentry ? 'conventionrequested'
                : ($requireteachervalidation ? 'stageandconventionpending' : 'stageandconventionregistered'), 'mod_stage'),
            null,
            \core\output\notification::NOTIFY_SUCCESS
        );
    }
}

echo $OUTPUT->header();
echo $OUTPUT->heading($pagetitle);
echo html_writer::link($viewurl, get_string('back'));

if ($rejected && trim((string) $existingentry->conventionrejectcomment) !== '') {
    echo $OUTPUT->notification(
        get_string('conventionrejectreason', 'mod_stage', s($existingentry->conventionrejectcomment)),
        \core\output\notification::NOTIFY_WARNING
    );
}

if ($assignedoffer && !$existingentry) {
    echo $OUTPUT->notification(
        get_string('placementprefilled', 'mod_stage', format_string($assignedoffer->name)),
        \core\output\notification::NOTIFY_INFO,
        false
    );
}
if (!$existingentry) {
    echo $OUTPUT->box(get_string('registerstageandconvention_help', 'mod_stage'), 'generalbox mb-3');
    echo stage_render_abroad_rules($stage);
}

$mform->display();

echo $OUTPUT->footer();
