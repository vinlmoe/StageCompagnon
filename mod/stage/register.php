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
 * Enregistrement des stages par la DEVE : création unitaire ou en masse (pour plusieurs
 * étudiants à la fois sur une même thématique), et édition des saisies existantes.
 *
 * @package   mod_stage
 * @copyright 2026 Sébastien Lefebvre
 * @license   http://www.gnu.org/copyleft/gpl.html GNU GPL v3 or later
 */

require(__DIR__ . '/../../config.php');
require_once($CFG->dirroot . '/mod/stage/lib.php');
require_once($CFG->dirroot . '/mod/stage/locallib.php');
require_once($CFG->dirroot . '/mod/stage/classes/form/deve_entry_form.php');

use mod_stage\form\deve_entry_form;

$id = required_param('id', PARAM_INT);
$entryid = optional_param('entryid', 0, PARAM_INT);
$returnurlparam = optional_param('returnurl', '', PARAM_LOCALURL);
$mode = optional_param('mode', 'list', PARAM_ALPHA);
$search = optional_param('search', '', PARAM_TEXT);
$filterthemeid = optional_param('themeid', 0, PARAM_INT);
$filterstatus = stage_optional_status_param('status');
$tsort = optional_param('tsort', 'timecreated', PARAM_ALPHA);
$tdir = optional_param('tdir', 'DESC', PARAM_ALPHA);
$page = optional_param('page', 0, PARAM_INT);

$cm = get_coursemodule_from_id('stage', $id, 0, false, MUST_EXIST);
$course = get_course($cm->course);
$stage = $DB->get_record('stage', ['id' => $cm->instance], '*', MUST_EXIST);

require_login($course, true, $cm);
$context = context_module::instance($cm->id);
require_capability('mod/stage:registerstages', $context);

$baseurl = new moodle_url('/mod/stage/register.php', ['id' => $cm->id]);
$PAGE->set_url($baseurl);
$PAGE->set_title(format_string($stage->name) . ' - ' . get_string('registerstages', 'mod_stage'));
$PAGE->set_heading(format_string($course->fullname));
$PAGE->set_context($context);

// Écran de retour et de redirection finale pour les modes "single" (édition) et "reset" : la
// liste de cette page par défaut, ou la page d'où l'on vient (résumé de l'étudiant, tableau de
// pilotage...) si elle a été transmise (voir stage_render_entry_management_actions()).
$backurl = $returnurlparam !== '' ? new moodle_url($returnurlparam) : $baseurl;

$themes = stage_get_themes($stage->id, true);
$students = stage_get_enrolled_students($context);

if (empty($themes)) {
    echo $OUTPUT->header();
    echo $OUTPUT->notification(get_string('nothemesyet', 'mod_stage'), 'warning');
    echo $OUTPUT->footer();
    exit;
}
if (empty($students)) {
    echo $OUTPUT->header();
    echo $OUTPUT->notification(get_string('nostudents', 'mod_stage'), 'info');
    echo $OUTPUT->footer();
    exit;
}

// Réinitialisation d'une saisie : redonne la main à l'étudiant et à l'enseignant référent.
if ($mode === 'reset' && $entryid && confirm_sesskey()) {
    $entry = $DB->get_record('stage_entry', ['id' => $entryid, 'stageid' => $stage->id], '*', MUST_EXIST);
    stage_reset_entry($entry);
    redirect($backurl, get_string('entryreset', 'mod_stage'), null, \core\output\notification::NOTIFY_SUCCESS);
}

// Liste de toutes les saisies existantes, avec accès à l'édition.
if ($mode === 'list') {
    echo $OUTPUT->header();
    echo $OUTPUT->heading(get_string('registerstages', 'mod_stage'));
    echo html_writer::link(new moodle_url('/mod/stage/view.php', ['id' => $cm->id]), get_string('back'));

    echo html_writer::div(
        html_writer::link(
            new moodle_url('/mod/stage/register.php', ['id' => $cm->id, 'mode' => 'single']),
            get_string('registerstage', 'mod_stage'),
            ['class' => 'btn btn-primary mr-2']
        )
        . html_writer::link(
            new moodle_url('/mod/stage/register.php', ['id' => $cm->id, 'mode' => 'bulk']),
            get_string('bulkregisterstages', 'mod_stage'),
            ['class' => 'btn btn-secondary mr-2']
        )
        . html_writer::link(
            new moodle_url('/mod/stage/import.php', ['id' => $cm->id]),
            get_string('importcsv', 'mod_stage'),
            ['class' => 'btn btn-secondary mr-2']
        )
        . html_writer::link(
            new moodle_url('/mod/stage/import_stagevet.php', ['id' => $cm->id]),
            get_string('importstagevetcsv', 'mod_stage'),
            ['class' => 'btn btn-secondary mr-2']
        )
        . html_writer::link(
            new moodle_url('/mod/stage/import_historical.php', ['id' => $cm->id]),
            get_string('historicalimport', 'mod_stage'),
            ['class' => 'btn btn-secondary mr-2']
        )
        . html_writer::link(
            new moodle_url('/mod/stage/import_global.php', ['id' => $cm->id]),
            get_string('globalimport', 'mod_stage'),
            ['class' => 'btn btn-secondary mr-2']
        )
        . (has_capability('mod/stage:viewall', $context)
            ? html_writer::link(
                new moodle_url('/mod/stage/export.php', ['id' => $cm->id]),
                get_string('exportexcel', 'mod_stage'),
                ['class' => 'btn btn-secondary mr-2']
            )
            : '')
        // Destructrice : en rouge et en dernier, comme les actions de chaque ligne.
        . (has_capability('mod/stage:validatedeve', $context)
            ? html_writer::link(
                new moodle_url('/mod/stage/delete_entries.php', ['id' => $cm->id]),
                get_string('deleteentries', 'mod_stage'),
                ['class' => 'btn btn-outline-danger']
            )
            : ''),
        'my-3'
    );

    // Pour l'affichage, on résout aussi les thématiques masquées, sur lesquelles des
    // stages ont pu être enregistrés avant leur masquage.
    $allthemes = stage_get_themes($stage->id);

    $listurl = new moodle_url($baseurl, [
        'search' => $search, 'themeid' => $filterthemeid, 'status' => $filterstatus, 'tsort' => $tsort, 'tdir' => $tdir,
    ]);
    echo stage_render_list_filters($listurl, $allthemes, $search, $filterthemeid, $filterstatus);

    [$entries, $pagingbarhtml, $entrytotal] = stage_get_filtered_entries_page(
        $stage->id,
        ['search' => $search, 'themeid' => $filterthemeid, 'status' => $filterstatus],
        $tsort,
        $tdir,
        null,
        $page,
        $listurl
    );
    $students = stage_get_entry_users($entries);
    $stagetypes = stage_get_entry_stagetypes(array_keys($entries));
    // Conventions signées déposées, lues en une requête pour toute la page : les boutons de chaque
    // ligne en dépendent.
    $signedfiles = stage_signed_convention_entryids($context, array_keys($entries));

    $table = new html_table();
    $table->head = [
        stage_sort_header(get_string('student', 'mod_stage'), 'student', $listurl, $tsort, $tdir),
        stage_sort_header(get_string('theme', 'mod_stage'), 'theme', $listurl, $tsort, $tdir),
        stage_sort_header(get_string('declaredduration', 'mod_stage'), 'duration', $listurl, $tsort, $tdir),
        stage_sort_header(get_string('status', 'mod_stage'), 'status', $listurl, $tsort, $tdir),
        get_string('actions', 'mod_stage'),
    ];
    foreach ($entries as $entry) {
        $student = $students[$entry->userid] ?? null;
        $themename = isset($allthemes[$entry->themeid]) ? format_string($allthemes[$entry->themeid]->name) : '-';
        if (!empty($entry->abroad)) {
            $themename .= ' ' . html_writer::span(get_string('abroad', 'mod_stage'), 'badge badge-info');
        }
        if (($stagetypes[$entry->id] ?? 'obligatoire') === 'complementaire') {
            $themename .= ' ' . html_writer::span(
                get_string('conventionstagetype_complementaire', 'mod_stage'),
                'badge badge-secondary'
            );
        }
        $badge = html_writer::span(stage_status_label($entry->status), 'badge ' . stage_status_badgeclass($entry->status));
        // phpcs:ignore Squiz.PHP.CommentedOutCode.Found -- Prose, que l'heuristique prend pour du code.
        // Jusqu'à huit actions sont possibles sur une même saisie : présentées en liens séparés
        // par des barres verticales, elles formaient une ligne indistincte. Elles sont désormais
        // rendues en boutons et hiérarchisées en trois groupes — la saisie elle-même, sa
        // convention, puis les actions destructrices, visuellement mises à l'écart.
        $conventionstatus = (int) $entry->conventionstatus;
        // Le retour ramène sur cette liste, filtres et page compris (comme generateconvention
        // ci-dessous), pas sur la liste "vierge".
        $rowreturnurl = (new moodle_url($listurl, ['page' => $page]))->out_as_local_url(false);
        $actions = stage_render_actions([
            get_string('edit') => new moodle_url(
                '/mod/stage/register.php',
                ['id' => $cm->id, 'mode' => 'single', 'entryid' => $entry->id, 'returnurl' => $rowreturnurl]
            ),
        ], 'btn btn-sm btn-secondary mr-1 mb-1');

        $conventionactions = stage_render_actions([
            get_string('requestconvention', 'mod_stage') => stage_convention_request_allowed($entry, true)
                ? new moodle_url('/mod/stage/convention_request.php', ['id' => $cm->id, 'entryid' => $entry->id,
                    'returnurl' => $rowreturnurl]) : null,
            get_string('conventionreview', 'mod_stage') => $conventionstatus === STAGE_CONVENTION_REQUESTED
                ? new moodle_url('/mod/stage/convention_review.php', ['id' => $cm->id, 'entryid' => $entry->id,
                    'returnurl' => $rowreturnurl]) : null,
            // Le retour après téléchargement ramène sur cette liste, filtres et page compris.
            get_string('generateconvention', 'mod_stage') =>
                stage_convention_can_be_generated($conventionstatus)
                    ? new moodle_url('/mod/stage/convention.php', ['id' => $cm->id, 'entryid' => $entry->id,
                        'returnurl' => $rowreturnurl]) : null,
            stage_convention_sign_label($stage) => $conventionstatus === STAGE_CONVENTION_EDITED
                ? new moodle_url('/mod/stage/convention_sign.php', ['id' => $cm->id, 'entryid' => $entry->id,
                    'returnurl' => $rowreturnurl]) : null,
            get_string('downloadsignedconvention', 'mod_stage') =>
                $conventionstatus === STAGE_CONVENTION_SIGNED && isset($signedfiles[(int) $entry->id])
                    ? new moodle_url('/mod/stage/convention_signed.php', ['id' => $cm->id, 'entryid' => $entry->id])
                    : null,
            // Marquée signée sans son scan : il se dépose après coup.
            get_string('signvetdeposit', 'mod_stage') =>
                $conventionstatus === STAGE_CONVENTION_SIGNED && !isset($signedfiles[(int) $entry->id])
                    ? new moodle_url('/mod/stage/convention_sign.php', ['id' => $cm->id, 'entryid' => $entry->id,
                        'returnurl' => $rowreturnurl]) : null,
        ], 'btn btn-sm btn-outline-primary mr-1 mb-1');
        if ($conventionactions !== '-') {
            $actions .= $conventionactions;
        }

        // Réinitialiser et annuler défont un travail déjà fait : en rouge et en dernier, pour ne
        // pas être cliquées par inadvertance à la place de « Modifier ».
        if ((int) $entry->status !== STAGE_STATUS_ENREGISTRE) {
            $reseturl = new moodle_url('/mod/stage/register.php', ['id' => $cm->id, 'mode' => 'reset',
                'entryid' => $entry->id, 'sesskey' => sesskey(), 'returnurl' => $rowreturnurl]);
            $actions .= html_writer::link($reseturl, get_string('resetentry', 'mod_stage'), [
                'class' => 'btn btn-sm btn-outline-danger mr-1 mb-1',
                'onclick' => stage_confirm_onclick(get_string('confirmresetentry', 'mod_stage')),
            ]);
        }
        if ((int) $entry->status !== STAGE_STATUS_ANNULE) {
            $actions .= html_writer::link(
                new moodle_url(
                    '/mod/stage/cancel_entry.php',
                    ['id' => $cm->id, 'entryid' => $entry->id, 'returnurl' => $rowreturnurl]
                ),
                get_string('cancelentry', 'mod_stage'),
                ['class' => 'btn btn-sm btn-outline-danger mr-1 mb-1']
            );
        }
        $table->data[] = [
            $student ? fullname($student) : '-',
            $themename,
            $entry->declaredduration,
            $badge,
            $actions,
        ];
    }
    if ($entrytotal === 0) {
        echo $OUTPUT->notification(get_string('nostages', 'mod_stage'), 'info');
    } else {
        echo html_writer::table($table);
        echo $pagingbarhtml;
    }

    echo $OUTPUT->footer();
    exit;
}

// Création unitaire ou édition d'une saisie existante.
if ($mode === 'single') {
    $entry = null;
    if ($entryid) {
        $entry = $DB->get_record('stage_entry', ['id' => $entryid, 'stageid' => $stage->id], '*', MUST_EXIST);
    }
    // Convention en cours de signature électronique : le stage ne se modifie pas sous les yeux des
    // signataires, qui signent le PDF figé à l'envoi. La DEVE annule d'abord la demande.
    if ($entry && \mod_stage\local\signvet\manager::active_request((int) $entry->id)) {
        redirect(
            new moodle_url('/mod/stage/convention_signvet.php', ['id' => $cm->id, 'entryid' => $entry->id]),
            get_string('signveteditblocked', 'mod_stage'),
            null,
            \core\output\notification::NOTIFY_WARNING
        );
    }
    $editretainedduration = $entry && (int) $entry->status === STAGE_STATUS_VALIDE_DEVE;

    $entrystudent = $entry ? $DB->get_record('user', ['id' => $entry->userid]) : null;
    $entryperiods = $entry ? array_values(stage_get_or_seed_entry_periods($entry)) : [];
    $formurl = new moodle_url(
        '/mod/stage/register.php',
        ['id' => $cm->id, 'mode' => 'single', 'entryid' => $entryid, 'returnurl' => $returnurlparam]
    );
    $mform = new deve_entry_form($formurl, [
        'themes' => $themes,
        'students' => $students,
        'lockstudent' => (bool) $entry,
        'studentname' => $entrystudent ? fullname($entrystudent) : '',
        'stageid' => $stage->id,
        'periods' => $entryperiods,
        'editretainedduration' => $editretainedduration,
        // Connu côté serveur dès l'URL, avant la construction du formulaire : c'est cette valeur,
        // et non le champ caché "entryid" soumis par le client, qui sert à exclure la saisie en
        // cours d'édition du contrôle de doublon (voir deve_entry_form::validation()).
        'entryid' => $entryid,
        // Étudiant de la saisie modifiée, pour le contrôle de recoupement (voir overlap_confirmation).
        'entryuserid' => $entry ? (int) $entry->userid : 0,
    ]);

    $toform = new stdClass();
    $toform->id = $cm->id;
    $toform->entryid = $entryid;
    if ($entry) {
        $toform->userid = $entry->userid;
        $toform->themeid = $entry->themeid;
        $toform->studyyear = $entry->studyyear;
        $toform->structure = $entry->structure;
        $existingdetail = stage_get_convention_detail($entry->id);
        $toform->stagetype = $existingdetail ? $existingdetail->stagetype : 'obligatoire';
        $toform->abroad = $entry->abroad;
        $toform->country = $entry->country;
        if ($editretainedduration) {
            $toform->retainedduration = $entry->retainedduration;
        }
        $toform->exemptfromconvention = (int) $entry->conventionstatus === STAGE_CONVENTION_EXEMPT ? 1 : 0;
        $toform->perioddatestart = array_map(function ($period) {
            return $period->datestart;
        }, $entryperiods);
        $toform->perioddateend = array_map(function ($period) {
            return $period->dateend;
        }, $entryperiods);
        // Le nombre de jours proposé par défaut est celui coché par l'étudiant lors de son
        // auto-évaluation (jours de stage effectifs), s'il en a déjà sélectionné ; sinon la durée
        // déclarée existante. Reste modifiable par la DEVE avant enregistrement.
        $workdaycount = count(stage_get_entry_workdays($entry->id));
        $toform->declaredduration = $workdaycount > 0 ? $workdaycount : $entry->declaredduration;
    }
    $mform->set_data($toform);

    if ($mform->is_cancelled()) {
        redirect($backurl);
    } else if ($data = $mform->get_data()) {
        // Les dates du stage sont déduites des plages, seul endroit où elles se saisissent : le
        // formulaire a déjà refusé une saisie sans plage ou avec des plages qui se recoupent.
        $periods = stage_extract_submitted_periods($data);
        $datestart = min(array_column($periods, 'datestart'));
        $dateend = max(array_column($periods, 'dateend'));
        $userid = $entry ? (int) $entry->userid : (int) $data->userid;
        // Sous le verrou de l'activité : le doublon exact (deux membres de la DEVE enregistrant le
        // même stage) et le recoupement avec un autre stage de l'étudiant sont relus juste avant
        // d'écrire. La confirmation donnée dans le formulaire doit porter sur les stages recoupés
        // à cet instant, sinon la question est reposée (voir overlap_confirmation).
        $lock = stage_get_activity_lock($stage->id);
        try {
            // Le doublon exact reste refusé, avant toute question de recoupement.
            // Un stage annulé n'en est pas un doublon : le même stage peut être saisi à nouveau.
            $duplicate = !$entry && stage_entry_is_duplicate($stage->id, $userid, $data->themeid, $datestart, $dateend, 0, true);
            $overlaps = stage_find_overlapping_entries($stage->id, $userid, $datestart, $dateend, $entry ? (int) $entry->id : 0);
            $reask = !$duplicate && !$mform->overlap_confirmed($data, $overlaps);
            // Le stage, ses plages, sa dispense de convention et son type sont écrits ensemble : une
            // requête interrompue (délai d'exécution, erreur de la base) ne laisse ni stage sans
            // plage, ni dates qui ne correspondent plus aux plages.
            $transaction = $DB->start_delegated_transaction();
            if (!$reask && $entry) {
                // Le droit et l'état sont contrôlés côté serveur : un champ forgé ne peut pas changer
                // la durée retenue d'une saisie qui n'a pas encore été validée par la DEVE.
                if ($editretainedduration) {
                    $entry->retainedduration = max(0, (int) $data->retainedduration);
                }
                stage_update_entry_details(
                    $entry,
                    $data->themeid,
                    $data->structure,
                    $datestart,
                    $dateend,
                    $data->declaredduration,
                    $data->studyyear,
                    $data->abroad,
                    $data->country ?? ''
                );
                // stage_update_entry_details() n'écrit que les champs du stage lui-même : la durée
                // retenue, propre à la décision de la DEVE, est enregistrée à part.
                if ($editretainedduration) {
                    stage_update_entry_fields($entry, ['retainedduration']);
                }
                stage_save_entry_periods($entry->id, $periods);
                stage_set_entry_convention_exempt($entry, !empty($data->exemptfromconvention));
                stage_set_entry_stagetype($entry->id, $data->stagetype);
            } else if (!$reask) {
                if (!$duplicate) {
                    $conventionstatus = !empty($data->exemptfromconvention) ? STAGE_CONVENTION_EXEMPT : STAGE_CONVENTION_NONE;
                    $newentryid = stage_register_entry(
                        $stage->id,
                        $data->userid,
                        $data->themeid,
                        $data->structure,
                        $datestart,
                        $dateend,
                        $data->declaredduration,
                        $data->studyyear,
                        $conventionstatus,
                        $data->abroad,
                        $data->country ?? ''
                    );
                    stage_save_entry_periods($newentryid, $periods);
                    stage_set_entry_stagetype($newentryid, $data->stagetype);
                }
            }
            $transaction->allow_commit();
        } finally {
            $lock->release();
        }
        if ($duplicate) {
            redirect(
                $backurl,
                get_string('errorduplicateentry', 'mod_stage'),
                null,
                \core\output\notification::NOTIFY_ERROR
            );
        }
        if (!$reask) {
            // « Enregistrer et demander la convention » : la DEVE enchaîne sur la demande de
            // convention du stage qu'elle vient d'enregistrer, si elle peut être demandée (stage
            // non dispensé, non annulé, convention pas déjà en cours). Le retour ramène à la liste.
            $savedid = $entry ? (int) $entry->id : (int) ($newentryid ?? 0);
            $saved = $savedid ? $DB->get_record('stage_entry', ['id' => $savedid]) : null;
            if (!empty($data->saveandrequest) && $saved && stage_convention_request_allowed($saved, true)) {
                redirect(
                    new moodle_url('/mod/stage/convention_request.php', [
                        'id' => $cm->id, 'entryid' => $saved->id, 'returnurl' => $backurl->out_as_local_url(false),
                    ]),
                    get_string('stagesaved', 'mod_stage'),
                    null,
                    \core\output\notification::NOTIFY_SUCCESS
                );
            }
            redirect($backurl, get_string('stagesaved', 'mod_stage'), null, \core\output\notification::NOTIFY_SUCCESS);
        }
        $mform->reask_overlap($overlaps);
    }

    echo $OUTPUT->header();
    echo $OUTPUT->heading($entry ? get_string('editstage', 'mod_stage') : get_string('registerstage', 'mod_stage'));
    echo html_writer::link($backurl, get_string('back'));
    echo stage_render_abroad_rules($stage);
    $mform->display();
    echo $OUTPUT->footer();
    exit;
}

// Création en masse : mêmes thématique/structure/dates/durée pour plusieurs étudiants sélectionnés.
if ($mode === 'bulk') {
    $bulkresults = null;

    if (data_submitted() && confirm_sesskey() && optional_param('bulkregister', 0, PARAM_INT)) {
        $themeid = required_param('themeid', PARAM_INT);
        $studyyear = optional_param('studyyear', 0, PARAM_INT);
        $abroad = optional_param('abroad', 0, PARAM_INT);
        $country = optional_param('country', '', PARAM_TEXT);
        $structure = optional_param('structure', '', PARAM_TEXT);
        $datestartraw = optional_param('datestart', '', PARAM_TEXT);
        $dateendraw = optional_param('dateend', '', PARAM_TEXT);
        $declaredduration = required_param('declaredduration', PARAM_INT);
        $studentids = optional_param_array('students', [], PARAM_INT);
        // Étudiants dont la DEVE a confirmé la question de recoupement (voir plus bas).
        $confirmed = optional_param_array('overlaptoken', [], PARAM_ALPHANUM);

        // Champs de date HTML (AAAA-MM-JJ), lus à minuit dans le fuseau de l'utilisateur, comme
        // les sélecteurs de date des formulaires.
        $start = \mod_stage\local\csv_importer::parse_date($datestartraw);
        $end = \mod_stage\local\csv_importer::parse_date($dateendraw);

        $bulkresults = stage_bulk_register_entries($stage, $context, $studentids, (object) [
            'themeid' => $themeid, 'studyyear' => $studyyear, 'abroad' => $abroad, 'country' => $country,
            'structure' => $structure, 'datestart' => $start, 'dateend' => $end,
            'declaredduration' => $declaredduration,
        ], $confirmed);
    }

    echo $OUTPUT->header();
    echo $OUTPUT->heading(get_string('bulkregisterstages', 'mod_stage'));
    echo html_writer::link($baseurl, get_string('back'));
    echo $OUTPUT->notification(get_string('bulkregistersignvethelp', 'mod_stage'), 'info');

    if ($bulkresults && $bulkresults->error !== null) {
        // Plage incohérente : rien n'a été créé, le message doit le dire plutôt que d'annoncer
        // « 0 stage enregistré » sans expliquer pourquoi.
        echo $OUTPUT->notification($bulkresults->error, \core\output\notification::NOTIFY_ERROR);
    } else if ($bulkresults) {
        echo $OUTPUT->notification(
            get_string('bulkregistered', 'mod_stage', $bulkresults->created),
            \core\output\notification::NOTIFY_SUCCESS
        );
        if (!empty($bulkresults->duplicates)) {
            echo $OUTPUT->notification(
                get_string('bulkduplicatesskipped', 'mod_stage', implode(', ', $bulkresults->duplicates)),
                \core\output\notification::NOTIFY_WARNING
            );
        }
    }

    // Étudiants dont un autre stage recoupe la plage : ils ne sont pas enregistrés tant que la DEVE
    // n'a pas confirmé, étudiant par étudiant, qu'il s'agit d'un autre stage. Le même lot est
    // renvoyé pour eux seuls, avec le jeton de la question posée (recontrôlé sous le verrou).
    if ($bulkresults && !empty($bulkresults->overlaps)) {
        echo html_writer::start_tag('form', [
            'method' => 'post', 'action' => new moodle_url('/mod/stage/register.php', ['id' => $cm->id, 'mode' => 'bulk']),
            'class' => 'border rounded p-3 mb-3',
        ]);
        echo $OUTPUT->notification(get_string('bulkoverlapintro', 'mod_stage'), \core\output\notification::NOTIFY_WARNING);
        foreach (
            [
                'sesskey' => sesskey(), 'bulkregister' => 1, 'themeid' => $themeid, 'studyyear' => $studyyear,
                'abroad' => $abroad, 'country' => $country, 'structure' => $structure, 'datestart' => $datestartraw,
                'dateend' => $dateendraw, 'declaredduration' => $declaredduration,
            ] as $name => $value
        ) {
            echo html_writer::empty_tag('input', ['type' => 'hidden', 'name' => $name, 'value' => $value]);
        }
        foreach ($bulkresults->overlaps as $studentid => $overlap) {
            echo html_writer::start_tag('div', ['class' => 'form-check mb-2']);
            echo html_writer::empty_tag('input', [
                'type' => 'hidden', 'name' => 'overlaptoken[' . $studentid . ']', 'value' => $overlap->token,
            ]);
            echo html_writer::checkbox(
                'students[]',
                $studentid,
                false,
                ' ' . s($overlap->name) . ' : ' . s($overlap->question) . ' ' . get_string('overlapconfirm', 'mod_stage'),
                ['class' => 'form-check-input', 'id' => 'overlapstudent' . $studentid]
            );
            echo html_writer::end_tag('div');
        }
        echo html_writer::tag('button', get_string('bulkoverlapconfirm', 'mod_stage'), [
            'type' => 'submit', 'class' => 'btn btn-primary',
        ]);
        echo html_writer::end_tag('form');
    }

    $bulkactionurl = new moodle_url('/mod/stage/register.php', ['id' => $cm->id, 'mode' => 'bulk']);
    echo html_writer::start_tag('form', ['method' => 'post', 'action' => $bulkactionurl]);
    echo html_writer::empty_tag('input', ['type' => 'hidden', 'name' => 'sesskey', 'value' => sesskey()]);

    $themeoptions = [];
    foreach ($themes as $theme) {
        $themeoptions[$theme->id] = stage_theme_option_label($theme);
    }
    echo html_writer::tag('label', get_string('theme', 'mod_stage'), ['for' => 'themeid']);
    echo html_writer::select($themeoptions, 'themeid', '', false, ['id' => 'themeid', 'required' => 'required']);

    echo html_writer::tag('label', get_string('studyyear', 'mod_stage'), ['for' => 'studyyear']);
    echo html_writer::select(
        stage_studyyear_options(),
        'studyyear',
        '',
        false,
        ['id' => 'studyyear', 'required' => 'required']
    );

    echo html_writer::tag('label', get_string('structure', 'mod_stage'), ['for' => 'structure']);
    echo html_writer::empty_tag('input', ['type' => 'text', 'name' => 'structure', 'id' => 'structure', 'class' => 'form-control']);

    echo html_writer::start_tag('div', ['class' => 'form-check my-2']);
    echo html_writer::checkbox(
        'abroad',
        1,
        false,
        ' ' . get_string('abroad', 'mod_stage'),
        ['class' => 'form-check-input', 'id' => 'abroad']
    );
    echo html_writer::end_tag('div');

    echo html_writer::start_tag('div', ['id' => 'countryfieldwrapper', 'style' => 'display:none']);
    echo html_writer::tag('label', get_string('country', 'mod_stage'), ['for' => 'country']);
    echo html_writer::empty_tag('input', [
        'type' => 'text', 'name' => 'country', 'id' => 'country', 'class' => 'form-control',
    ]);
    echo html_writer::end_tag('div');
    echo html_writer::script("
        (function() {
            var abroad = document.getElementById('abroad');
            var wrapper = document.getElementById('countryfieldwrapper');
            function toggle() { wrapper.style.display = abroad.checked ? '' : 'none'; }
            abroad.addEventListener('change', toggle);
            toggle();
        })();
    ");

    // Création en masse : une seule plage de dates, commune à tous les étudiants sélectionnés.
    // Ce sont bien les bornes d'une plage, et non des dates saisies séparément : la plage est
    // créée avec la saisie et ses dates en sont déduites (voir stage_register_entry()).
    echo html_writer::tag('label', get_string('periods', 'mod_stage') . ' — ' . get_string('periodstart', 'mod_stage'));
    echo html_writer::empty_tag('input', [
        'type' => 'date', 'name' => 'datestart', 'class' => 'form-control', 'required' => 'required',
    ]);

    echo html_writer::tag('label', get_string('periods', 'mod_stage') . ' — ' . get_string('periodend', 'mod_stage'));
    echo html_writer::empty_tag('input', [
        'type' => 'date', 'name' => 'dateend', 'class' => 'form-control', 'required' => 'required',
    ]);

    echo html_writer::tag('label', get_string('declaredduration', 'mod_stage'), ['for' => 'declaredduration']);
    echo html_writer::empty_tag('input', [
        'type' => 'number', 'name' => 'declaredduration', 'id' => 'declaredduration', 'min' => 0, 'class' => 'form-control',
        'required' => 'required',
    ]);

    echo $OUTPUT->heading(get_string('selectstudents', 'mod_stage'), 4);
    foreach ($students as $student) {
        echo html_writer::start_tag('div', ['class' => 'form-check']);
        echo html_writer::checkbox('students[]', $student->id, false, fullname($student), ['class' => 'form-check-input']);
        echo html_writer::end_tag('div');
    }

    echo html_writer::tag(
        'button',
        get_string('bulkregisterselected', 'mod_stage'),
        ['type' => 'submit', 'name' => 'bulkregister', 'value' => 1, 'class' => 'btn btn-primary mt-3']
    );
    echo html_writer::end_tag('form');

    echo $OUTPUT->footer();
    exit;
}
