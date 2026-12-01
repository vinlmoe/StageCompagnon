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
 * Import de l'ancien classeur Excel « Suivi des STAGES et EP ».
 *
 * @package   mod_stage
 * @copyright 2026 Sébastien Lefebvre
 * @license   http://www.gnu.org/copyleft/gpl.html GNU GPL v3 or later
 */

use mod_stage\local\historical_importer;
use mod_stage\local\import_preview;

require(__DIR__ . '/../../config.php');
require_once($CFG->dirroot . '/mod/stage/lib.php');
require_once($CFG->dirroot . '/mod/stage/locallib.php');

$id = required_param('id', PARAM_INT);
$cm = get_coursemodule_from_id('stage', $id, 0, false, MUST_EXIST);
$course = get_course($cm->course);
$stage = $DB->get_record('stage', ['id' => $cm->instance], '*', MUST_EXIST);

require_login($course, true, $cm);
$context = context_module::instance($cm->id);
require_capability('mod/stage:registerstages', $context);
require_capability('mod/stage:validatedeve', $context);

$baseurl = new moodle_url('/mod/stage/import_historical.php', ['id' => $cm->id]);
$backurl = new moodle_url('/mod/stage/register.php', ['id' => $cm->id]);
$PAGE->set_url($baseurl);
$PAGE->set_title(format_string($stage->name) . ' - ' . get_string('historicalimport', 'mod_stage'));
$PAGE->set_heading(format_string($course->fullname));
$PAGE->set_context($context);

$themes = stage_get_themes($stage->id, true);
$themeoptions = [];
foreach ($themes as $theme) {
    $themeoptions[$theme->id] = format_string($theme->name);
}
$warnings = [];
$preview = null;
$error = null;
$unmatchedthemes = [];

// Résout étudiants, enseignants et thématiques après lecture du classeur. Les thématiques non
// reconnues sont conservées pour demander une correspondance, et non plus écartées.
$resolvepreview = function (
    array $rawrecords,
    int $epthemeid,
    array $thememap = [],
    array $basewarnings = []
) use (
    $context,
    $themes,
    $stage,
    $DB
) {
    $allthemes = stage_get_themes($stage->id);
    $resolvedwarnings = $basewarnings;
    $studentsbyemail = [];
    foreach (stage_get_enrolled_students($context) as $student) {
        $studentsbyemail[core_text::strtolower(trim($student->email))] = $student;
    }
    // Homonymes (enseignants ou thématiques de même nom) : aucun rapprochement automatique, pour
    // ne pas rattacher la ligne au dernier lu. La thématique est alors laissée au choix de la DEVE.
    $teachersbyname = [];
    foreach (stage_get_potential_teachers($context) as $teacher) {
        $teachersbyname[stage_normalize_name(fullname($teacher))][$teacher->id] = $teacher;
    }
    $themesbyname = [];
    foreach ($themes as $theme) {
        $themesbyname[stage_normalize_name($theme->name)][$theme->id] = $theme;
    }
    $unique = fn(array $matches) => count($matches) === 1 ? reset($matches) : null;

    $resolved = [];
    $unmatched = [];
    $seen = [];
    foreach ($rawrecords as $rawrecord) {
        $record = (object) $rawrecord;
        $student = $studentsbyemail[core_text::strtolower(trim($record->email))] ?? null;
        if (!$student) {
            $resolvedwarnings[] = get_string('historicalimportunknownemail', 'mod_stage', (object) [
                'source' => $record->source, 'email' => $record->email,
            ]);
            continue;
        }

        if ($record->stagetype === 'complementaire') {
            $theme = $themes[$epthemeid] ?? null;
        } else {
            $themekey = sha1($record->themename);
            $mappedid = (int) ($thememap[$themekey] ?? 0);
            $theme = $unique($themesbyname[stage_normalize_name($record->themename)] ?? []);
            if (!$theme && $mappedid && isset($themes[$mappedid])) {
                $theme = $themes[$mappedid];
            }
            if (!$theme) {
                $unmatched[$themekey] = $record->themename;
                continue;
            }
        }

        $fingerprint = implode('|', [$student->id, $theme->id, $record->structure,
            $record->studyyear, $record->duration]);
        if (
            isset($seen[$fingerprint]) || stage_historical_identical_exists(
                $stage->id,
                $student->id,
                $theme->id,
                $record->structure,
                $record->studyyear,
                $record->duration
            )
        ) {
            $resolvedwarnings[] = get_string('historicalimportduplicate', 'mod_stage', $record->source);
            continue;
        }
        $seen[$fingerprint] = true;
        $record->userid = $student->id;
        $record->themeid = $theme->id;
        // Stage déjà enregistré qui pourrait être le même (importé de StageVet, saisi sous une
        // autre thématique aux mêmes dates, ou annulé) : la ligne est signalée et n'est importée que
        // si la DEVE le demande expressément.
        $record->probableduplicates = stage_import_duplicate_descriptions(
            $stage->id,
            $student->id,
            $theme->id,
            $record->datestart ?: null,
            $record->dateend ?: null,
            $record->studyyear,
            $allthemes
        );
        $teacher = $record->teachername !== ''
            ? $unique($teachersbyname[stage_normalize_name($record->teachername)] ?? []) : null;
        $record->teacherid = $teacher ? $teacher->id : 0;
        if ($record->teachername !== '' && !$teacher) {
            $resolvedwarnings[] = get_string('historicalimportunknownteacher', 'mod_stage', (object) [
                'source' => $record->source, 'teacher' => $record->teachername,
            ]);
        }
        $record->studentlabel = fullname($student);
        $record->themelabel = format_string($theme->name);
        $resolved[] = $record;
    }
    return [$resolved, $resolvedwarnings, $unmatched];
};

// La prévisualisation enregistrée (voir \mod_stage\local\import_preview : un fichier temporaire
// plutôt que la session, qu'un gros classeur alourdissait) ne contient que des valeurs du classeur
// et des identifiants déjà résolus côté serveur. Elle est remplacée à chaque nouveau téléversement
// et supprimée après confirmation, afin qu'une actualisation ne puisse pas rejouer l'import.
if (optional_param('confirmimport', 0, PARAM_INT) && confirm_sesskey()) {
    $pending = import_preview::get('historical', $stage->id);
    if ($pending && !import_preview::matches($pending, optional_param('previewid', '', PARAM_ALPHANUM))) {
        // Autre classeur analysé depuis (autre onglet) : celui-là reste à confirmer sur sa propre page,
        // rien n'est importé ici.
        $pending = null;
    } else {
        import_preview::delete('historical', $stage->id);
    }
    if (!$pending || empty($pending['ready']) || empty($pending['records'])) {
        $error = get_string('historicalimportexpired', 'mod_stage');
    } else {
        // Sous le verrou de l'activité : création des stages et attribution des référents.
        $lock = stage_get_activity_lock($stage->id);
        try {
            $transaction = $DB->start_delegated_transaction();
            $created = 0;
            $skipped = 0;
            $sincepreview = 0;
            // Stages créés par cette confirmation : ils ne comptent pas comme doublons apparus depuis
            // la prévisualisation (deux stages du même étudiant aux dates proches dans le classeur).
            $createdids = [];
            $forced = optional_param_array('forceimport', [], PARAM_INT);
            foreach ($pending['records'] as $index => $candidate) {
                $candidate = (object) $candidate;
                // Doublon probable d'un stage déjà enregistré : importé seulement si la DEVE l'a coché.
                if (!empty($candidate->probableduplicates) && empty($forced[$index])) {
                    $skipped++;
                    continue;
                }
                // Les doublons sont relus sous le verrou : un autre import (une seconde
                // prévisualisation du même classeur confirmée par un collègue, un import CSV ou
                // StageVet) a pu enregistrer ces stages depuis la prévisualisation. Un stage
                // identique n'est jamais recréé ; un doublon probable apparu depuis n'est pas
                // importé, puisque la DEVE n'a pas pu l'arbitrer.
                $identical = stage_historical_identical_exists(
                    $stage->id,
                    $candidate->userid,
                    $candidate->themeid,
                    $candidate->structure,
                    $candidate->studyyear,
                    $candidate->duration
                );
                $newprobables = empty($candidate->probableduplicates) ? array_diff_key(stage_find_probable_duplicate_entries(
                    $stage->id,
                    $candidate->userid,
                    $candidate->themeid,
                    $candidate->datestart ?: null,
                    $candidate->dateend ?: null,
                    $candidate->studyyear,
                    null,
                    true
                ), $createdids) : [];
                if ($identical || $newprobables) {
                    $sincepreview++;
                    continue;
                }
                $entryid = stage_register_entry(
                    $stage->id,
                    $candidate->userid,
                    $candidate->themeid,
                    $candidate->structure,
                    $candidate->datestart ?: null,
                    $candidate->dateend ?: null,
                    $candidate->duration,
                    $candidate->studyyear,
                    STAGE_CONVENTION_NONE,
                    $candidate->abroad ?? 0,
                    $candidate->country ?? ''
                );
                $createdids[$entryid] = true;
                $entry = $DB->get_record('stage_entry', ['id' => $entryid], '*', MUST_EXIST);
                if (!empty($candidate->teacherid)) {
                    $entry->teacherid = $candidate->teacherid;
                    $entry->teachertime = time();
                    $entry->teachereval = get_string('historicalimportcomment', 'mod_stage');
                    $assigned = array_keys(stage_get_student_teachers($stage->id, $candidate->userid));
                    $assigned[] = $candidate->teacherid;
                    stage_set_student_teachers($stage->id, $candidate->userid, $assigned);
                }
                stage_apply_deve_validation(
                    $entry,
                    $USER->id,
                    $candidate->duration,
                    get_string('historicalimportcomment', 'mod_stage')
                );
                if (!empty($candidate->teacherid)) {
                    // La validation DEVE n'écrit que ses propres champs : l'évaluateur, posé plus haut
                    // sur l'objet, doit être enregistré à part, sans quoi il était perdu.
                    stage_update_entry_fields($entry, ['teacherid', 'teachertime', 'teachereval']);
                }
                stage_set_entry_stagetype($entryid, $candidate->stagetype);
                $created++;
            }
            $transaction->allow_commit();
        } finally {
            $lock->release();
        }
        $message = get_string('historicalimportdone', 'mod_stage', $created);
        if ($skipped) {
            $message .= ' ' . get_string('historicalimportduplicatesskipped', 'mod_stage', $skipped);
        }
        if ($sincepreview) {
            $message .= ' ' . get_string('importduplicatessincepreview', 'mod_stage', $sincepreview);
        }
        redirect($backurl, $message, null, \core\output\notification::NOTIFY_SUCCESS);
    }
}

// Deuxième étape éventuelle : la DEVE choisit une thématique Moodle pour chaque intitulé de
// colonne Excel inconnu. Le classeur n'a pas besoin d'être téléversé une seconde fois.
if (optional_param('mapthemes', 0, PARAM_INT) && confirm_sesskey()) {
    $pending = import_preview::get('historical', $stage->id);
    if ($pending && !import_preview::matches($pending, optional_param('previewid', '', PARAM_ALPHANUM))) {
        $pending = null;
    }
    if (!$pending || empty($pending['rawrecords'])) {
        $error = get_string('historicalimportexpired', 'mod_stage');
    } else {
        $thememap = optional_param_array('thememap', [], PARAM_INT);
        [$preview, $warnings, $unmatchedthemes] = $resolvepreview(
            $pending['rawrecords'],
            (int) $pending['epthemeid'],
            $thememap,
            $pending['basewarnings'] ?? []
        );
        if ($unmatchedthemes) {
            $error = get_string('historicalimportmapallthemes', 'mod_stage');
        }
        $pending['records'] = array_map(function ($record) {
            return (array) $record;
        }, $preview);
        $pending['ready'] = empty($unmatchedthemes);
        import_preview::set('historical', $stage->id, $pending);
    }
}

if (data_submitted() && optional_param('previewimport', 0, PARAM_INT) && confirm_sesskey()) {
    import_preview::delete('historical', $stage->id);
    $epthemeid = optional_param('epthemeid', 0, PARAM_INT);
    [$uploadpath, $error] = stage_get_uploaded_file('xlsxfile');
    if ($uploadpath && (!$epthemeid || !isset($themes[$epthemeid]))) {
        $error = get_string('historicalimportselecteptheme', 'mod_stage');
    } else if ($uploadpath) {
        try {
            $parsed = historical_importer::read($uploadpath);
            [$preview, $warnings, $unmatchedthemes] = $resolvepreview(
                $parsed['records'],
                $epthemeid,
                [],
                $parsed['warnings']
            );
            import_preview::set('historical', $stage->id, [
                'rawrecords' => array_map(function ($record) {
                    return (array) $record;
                }, $parsed['records']),
                'basewarnings' => $parsed['warnings'],
                'epthemeid' => $epthemeid,
                'records' => array_map(function ($record) {
                    return (array) $record;
                }, $preview),
                'ready' => empty($unmatchedthemes),
            ]);
        } catch (moodle_exception $exception) {
            $error = $exception->getMessage();
        } catch (Throwable $exception) {
            $error = get_string('historicalimportinvalidfile', 'mod_stage');
        }
    }
}

echo $OUTPUT->header();
echo $OUTPUT->heading(get_string('historicalimport', 'mod_stage'));
echo html_writer::link($backurl, get_string('back'));
echo $OUTPUT->box(get_string('historicalimport_help', 'mod_stage'), 'generalbox my-3');

if ($error !== null) {
    echo $OUTPUT->notification($error, \core\output\notification::NOTIFY_ERROR);
}
if (!empty($warnings)) {
    echo $OUTPUT->heading(get_string('historicalimportwarnings', 'mod_stage', count($warnings)), 4);
    echo $OUTPUT->notification(
        implode(html_writer::empty_tag('br'), array_map('s', $warnings)),
        \core\output\notification::NOTIFY_WARNING
    );
}

if ($unmatchedthemes) {
    echo $OUTPUT->heading(get_string('historicalimportmapthemes', 'mod_stage'), 4);
    echo $OUTPUT->box(get_string('historicalimportmapthemes_help', 'mod_stage'), 'generalbox mb-3');
    echo html_writer::start_tag('form', ['method' => 'post', 'action' => $baseurl]);
    echo html_writer::empty_tag('input', ['type' => 'hidden', 'name' => 'sesskey', 'value' => sesskey()]);
    echo html_writer::empty_tag('input', ['type' => 'hidden', 'name' => 'mapthemes', 'value' => 1]);
    echo html_writer::empty_tag('input', ['type' => 'hidden', 'name' => 'previewid',
        'value' => import_preview::id('historical', $stage->id)]);
    $mappingtable = new html_table();
    $mappingtable->head = [get_string('historicalimportexceltheme', 'mod_stage'),
        get_string('historicalimportmoodletheme', 'mod_stage')];
    foreach ($unmatchedthemes as $themekey => $themename) {
        $mappingtable->data[] = [s($themename), html_writer::select(
            $themeoptions,
            'thememap[' . $themekey . ']',
            0,
            ['' => get_string('choosedots')],
            ['required' => 'required', 'class' => 'form-control']
        )];
    }
    echo html_writer::table($mappingtable);
    echo html_writer::tag(
        'button',
        get_string('historicalimportapplymapping', 'mod_stage'),
        ['type' => 'submit', 'class' => 'btn btn-primary']
    );
    echo html_writer::end_tag('form');
}

if ($preview !== null) {
    echo $OUTPUT->heading(get_string('historicalimportpreview', 'mod_stage', count($preview)), 4);
    if ($preview) {
        $duplicatecount = count(array_filter($preview, fn($record) => !empty($record->probableduplicates)));
        if ($duplicatecount) {
            echo $OUTPUT->notification(
                get_string('historicalimportduplicateswarning', 'mod_stage', $duplicatecount),
                \core\output\notification::NOTIFY_WARNING
            );
        }
        if (!$unmatchedthemes) {
            echo html_writer::start_tag('form', ['method' => 'post', 'action' => $baseurl]);
            echo html_writer::empty_tag('input', ['type' => 'hidden', 'name' => 'sesskey', 'value' => sesskey()]);
            echo html_writer::empty_tag('input', ['type' => 'hidden', 'name' => 'confirmimport', 'value' => 1]);
            echo html_writer::empty_tag('input', ['type' => 'hidden', 'name' => 'previewid',
                'value' => import_preview::id('historical', $stage->id)]);
        }
        $table = new html_table();
        $table->head = [get_string('student', 'mod_stage'), get_string('theme', 'mod_stage'),
            get_string('studyyear', 'mod_stage'), get_string('structure', 'mod_stage'),
            get_string('retainedduration', 'mod_stage'), get_string('conventionstagetype', 'mod_stage'),
            get_string('historicalimportduplicatecolumn', 'mod_stage')];
        foreach ($preview as $index => $record) {
            $dates = ($record->datestart && $record->dateend)
                ? userdate($record->datestart, get_string('strftimedateshort')) . ' – '
                    . userdate($record->dateend, get_string('strftimedateshort'))
                : get_string('historicalimportnodates', 'mod_stage');
            $duplicatecell = '';
            if (!empty($record->probableduplicates)) {
                $duplicatecell = html_writer::span(
                    get_string('historicalimportprobableduplicate', 'mod_stage'),
                    'badge badge-warning'
                )
                    . html_writer::alist(array_map('s', $record->probableduplicates), ['class' => 'small mb-1'])
                    . ($unmatchedthemes ? '' : html_writer::checkbox(
                        'forceimport[' . $index . ']',
                        1,
                        false,
                        ' ' . get_string('historicalimportforce', 'mod_stage')
                    ));
            }
            $table->data[] = [s($record->studentlabel), s($record->themelabel),
                stage_studyyear_label($record->studyyear), s($record->structure) . html_writer::empty_tag('br')
                    . html_writer::span($dates, 'text-muted'), $record->duration,
                get_string('conventionstagetype_' . $record->stagetype, 'mod_stage'), $duplicatecell];
        }
        echo html_writer::table($table);
        if (!$unmatchedthemes) {
            echo html_writer::tag(
                'button',
                get_string('historicalimportconfirm', 'mod_stage'),
                ['type' => 'submit', 'class' => 'btn btn-primary']
            );
            echo html_writer::end_tag('form');
        }
    }
} else {
    echo html_writer::start_tag('form', [
        'method' => 'post', 'action' => $baseurl, 'enctype' => 'multipart/form-data',
    ]);
    echo html_writer::empty_tag('input', ['type' => 'hidden', 'name' => 'sesskey', 'value' => sesskey()]);
    echo html_writer::empty_tag('input', ['type' => 'hidden', 'name' => 'previewimport', 'value' => 1]);
    echo html_writer::tag('label', get_string('historicalimportfile', 'mod_stage'), ['for' => 'xlsxfile']);
    echo html_writer::empty_tag('input', [
        'type' => 'file', 'name' => 'xlsxfile', 'id' => 'xlsxfile', 'accept' => '.xlsx',
        'required' => 'required', 'class' => 'form-control mb-3',
    ]);
    echo html_writer::tag('label', get_string('historicalimporteptheme', 'mod_stage'), ['for' => 'epthemeid']);
    echo html_writer::select(
        $themeoptions,
        'epthemeid',
        0,
        ['' => get_string('choosedots')],
        ['id' => 'epthemeid', 'class' => 'form-control mb-3', 'required' => 'required']
    );
    echo html_writer::tag(
        'button',
        get_string('historicalimportpreviewbutton', 'mod_stage'),
        ['type' => 'submit', 'class' => 'btn btn-primary']
    );
    echo html_writer::end_tag('form');
}

echo $OUTPUT->footer();
