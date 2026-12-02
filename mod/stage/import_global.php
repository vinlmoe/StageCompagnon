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
 * Restauration des stages depuis l'export Excel global du module.
 *
 * @package   mod_stage
 * @copyright 2026 Sébastien Lefebvre
 * @license   http://www.gnu.org/copyleft/gpl.html GNU GPL v3 or later
 */

use mod_stage\local\global_export_importer;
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

$url = new moodle_url('/mod/stage/import_global.php', ['id' => $cm->id]);
$backurl = new moodle_url('/mod/stage/register.php', ['id' => $cm->id]);
$PAGE->set_url($url);
$PAGE->set_context($context);
$PAGE->set_title(get_string('globalimport', 'mod_stage'));
$PAGE->set_heading(format_string($course->fullname));

$error = null;
$warnings = [];
$preview = null;

$normal = function ($value) {
    return global_export_importer::normalize((string) $value);
};
$yes = function ($value) use ($normal) {
    return in_array($normal($value), ['1', 'yes', 'oui', 'true'], true);
};

if (optional_param('confirmimport', 0, PARAM_INT) && confirm_sesskey()) {
    core_php_time_limit::raise();
    raise_memory_limit(MEMORY_HUGE);
    $pending = import_preview::get('global', $stage->id);
    if ($pending && !import_preview::matches($pending, optional_param('previewid', '', PARAM_ALPHANUM))) {
        // Autre fichier analysé depuis (autre onglet) : celui-là reste à confirmer sur sa propre page,
        // rien n'est restauré ici.
        $pending = null;
    } else {
        import_preview::delete('global', $stage->id);
    }
    if (!$pending || empty($pending['records'])) {
        $error = get_string('globalimportexpired', 'mod_stage');
    } else {
        // Doublon probable d'un stage déjà enregistré : restauré seulement si la DEVE l'a coché.
        $forced = optional_param_array('forceimport', [], PARAM_INT);
        $records = [];
        $skipped = 0;
        foreach ($pending['records'] as $index => $record) {
            if (!empty($record['probableduplicates']) && empty($forced[$index])) {
                $skipped++;
                continue;
            }
            $records[] = $record;
        }
        $sincepreview = 0;
        $restoredcount = $records ? global_export_importer::restore($stage->id, $records, $sincepreview) : 0;
        $message = get_string('globalimportdone', 'mod_stage', $restoredcount);
        if ($skipped) {
            $message .= ' ' . get_string('historicalimportduplicatesskipped', 'mod_stage', $skipped);
        }
        if ($sincepreview) {
            $message .= ' ' . get_string('importduplicatessincepreview', 'mod_stage', $sincepreview);
        }
        redirect($backurl, $message, null, \core\output\notification::NOTIFY_SUCCESS);
    }
}

if (data_submitted() && optional_param('previewimport', 0, PARAM_INT) && confirm_sesskey()) {
    // Lecture du classeur entier : environ 11 ko par stage, soit plus de 256 Mo au-delà de
    // 20 000 stages. Comme pour l'export (export.php), la page dépasse les limites ordinaires.
    core_php_time_limit::raise();
    raise_memory_limit(MEMORY_HUGE);
    import_preview::delete('global', $stage->id);
    [$uploadpath, $error] = stage_get_uploaded_file('xlsxfile');
    if ($uploadpath) {
        try {
            $parsed = global_export_importer::read($uploadpath);
            $students = [];
            foreach (stage_get_enrolled_students($context) as $student) {
                $students[$normal($student->email)] = $student;
            }
            $allthemes = stage_get_themes($stage->id);
            // Toutes les thématiques, masquées comprises : l'export contient aussi leurs stages.
            $themes = [];
            foreach ($allthemes as $theme) {
                $themes[$normal($theme->name)] = $theme;
            }
            $people = [];
            foreach (get_enrolled_users($context) as $person) {
                $people[$normal(fullname($person))][$person->id] = $person;
            }
            $templates = [];
            foreach (stage_get_convention_templates($stage->id) as $template) {
                $templates[$normal($template->name)] = $template;
            }
            // Libellés des valeurs dans toutes les langues installées : l'export a pu être fait
            // dans une autre langue que celle de la restauration.
            $statusoptions = global_export_importer::option_labels(function () {
                $options = [];
                foreach (
                    [STAGE_STATUS_ANNULE, STAGE_STATUS_NON_VALIDE, STAGE_STATUS_ENREGISTRE,
                        STAGE_STATUS_EVAL_ETUDIANT, STAGE_STATUS_EVAL_ENSEIGNANT, STAGE_STATUS_VALIDE_DEVE] as $value
                ) {
                    $options[$value] = stage_status_label($value);
                }
                return $options;
            });
            $conventionoptions = global_export_importer::option_labels(function () {
                $options = [];
                foreach (
                    [STAGE_CONVENTION_REJECTED, STAGE_CONVENTION_NONE, STAGE_CONVENTION_REQUESTED,
                        STAGE_CONVENTION_EDITED, STAGE_CONVENTION_SIGNED, STAGE_CONVENTION_STAGEVET,
                        STAGE_CONVENTION_TEACHERPENDING, STAGE_CONVENTION_EXEMPT] as $value
                ) {
                    $options[$value] = stage_convention_status_label($value);
                }
                return $options;
            });
            $studyyearoptions = global_export_importer::option_labels(function () {
                $options = [];
                for ($year = 1; $year <= 6; $year++) {
                    $options[$year] = stage_studyyear_label($year);
                }
                return $options;
            });
            $stagetypeoptions = global_export_importer::option_labels(fn() => stage_convention_stagetype_options());
            $yearsituationoptions = global_export_importer::option_labels(fn() => stage_convention_yearsituation_options());
            // Valeur d'une liste ; une valeur non reconnue est signalée, et la valeur par défaut
            // retenue, plutôt que remplacée en silence.
            $choose = function ($raw, string $field, string $column, array $options, $default) use (&$warnings) {
                $text = trim((string) ($raw->$field ?? ''));
                $value = global_export_importer::match_option($text, $options);
                if ($value === null && $text !== '') {
                    $warnings[] = get_string('globalimportunknownvalue', 'mod_stage', (object) [
                        'line' => $raw->line, 'value' => $text, 'column' => get_string($column, 'mod_stage'),
                    ]);
                }
                return $value ?? $default;
            };
            $records = [];
            $peoplecache = [];
            foreach ($parsed['records'] as $raw) {
                $student = $students[$normal($raw->email)] ?? null;
                $theme = $themes[$normal($raw->theme)] ?? null;
                if (!$student || !$theme) {
                    $warnings[] = get_string(
                        !$student ? 'globalimportunknownstudent' : 'globalimportunknowntheme',
                        'mod_stage',
                        (object) ['line' => $raw->line, 'value' => !$student ? $raw->email : $raw->theme]
                    );
                    continue;
                }
                $duplicate = $DB->record_exists('stage_entry', ['stageid' => $stage->id, 'userid' => $student->id,
                    'themeid' => $theme->id, 'datestart' => $raw->datestart, 'dateend' => $raw->dateend]);
                if ($duplicate) {
                    $warnings[] = get_string('globalimportduplicate', 'mod_stage', $raw->line);
                    continue;
                }
                // Intervenant (validateur, évaluateur, signataire...) : inscrit au cours ou, à
                // défaut, compte unique du site portant ce nom ; sinon signalé et laissé vide.
                $personid = function ($field, $column) use ($raw, $people, &$warnings, &$peoplecache) {
                    $name = trim((string) ($raw->$field ?? ''));
                    if ($name === '') {
                        return null;
                    }
                    if (!array_key_exists($name, $peoplecache)) {
                        $peoplecache[$name] = global_export_importer::find_user($name, $people);
                    }
                    if ($peoplecache[$name] === null) {
                        $warnings[] = get_string('globalimportunknownperson', 'mod_stage', (object) [
                            'line' => $raw->line, 'value' => $name, 'column' => get_string($column, 'mod_stage'),
                        ]);
                    }
                    return $peoplecache[$name];
                };
                $studyyear = $choose($raw, 'studyyear', 'studyyear', $studyyearoptions, 0);
                // Invitation du maître de stage et relance de convention : reprises de l'export.
                // Un export antérieur à ces colonnes ne les donne pas ; elles sont alors tenues pour
                // déjà envoyées dès que leur moment est passé, pour que la tâche planifiée ne les
                // envoie pas une seconde fois.
                $hasmessagecolumns = property_exists($raw, 'tutorrequesttime');
                $tutorrequesttime = $hasmessagecolumns ? (int) $raw->tutorrequesttime
                    : (!empty($raw->datestart) && $raw->datestart <= time() ? time() : 0);
                $conventionremindertime = $hasmessagecolumns ? ($raw->conventionremindertime ?: null)
                    : (!empty($raw->datestart) && $raw->datestart <= time() + (STAGE_CONVENTION_REMINDER_DAYS + 1) * DAYSECS
                        ? time() : null);
                $template = !empty($raw->conventiontemplatename)
                    ? ($templates[$normal($raw->conventiontemplatename)] ?? null) : null;
                $entry = [
                    'themeid' => $theme->id, 'userid' => $student->id, 'studyyear' => $studyyear,
                    'structure' => $raw->structure ?? '', 'abroad' => $yes($raw->abroad ?? ''),
                    'country' => $raw->country ?? '', 'datestart' => $raw->datestart,
                    'dateend' => $raw->dateend, 'declaredduration' => (int) ($raw->declaredduration ?? 0),
                    'retainedduration' => (int) ($raw->retainedduration ?? 0),
                    'status' => $choose($raw, 'status', 'status', $statusoptions, STAGE_STATUS_ENREGISTRE),
                    'studentselfeval' => $raw->studentselfeval ?? '', 'teacherid' => $personid('evaluatedby', 'evaluatedby'),
                    'teachereval' => $raw->teachereval ?? '', 'teachertime' => $raw->teachertime ?? null,
                    'tutoreval' => $raw->tutoreval ?? '', 'tutortime' => $raw->tutortime ?? null,
                    'tutorbypassed' => $yes($raw->tutorbypassed ?? ''),
                    'deveuserid' => $personid('devevalidatedby', 'devevalidatedby'),
                    'devecomment' => $raw->devecomment ?? '', 'devetime' => $raw->devetime ?? null,
                    'conventiontemplateid' => $template ? $template->id : null,
                    'conventionstatus' => $choose(
                        $raw,
                        'conventionstatus',
                        'conventionstatus',
                        $conventionoptions,
                        STAGE_CONVENTION_NONE
                    ),
                    'tutorrequesttime' => $tutorrequesttime, 'conventionremindertime' => $conventionremindertime,
                    'conventionrejectedby' => $personid('conventionrejectedby', 'conventionrejectedby'),
                    'conventionrejecttime' => $raw->conventionrejecttime ?? null,
                    'conventionrejectcomment' => $raw->conventionrejectcomment ?? '',
                    'conventionrequesttime' => $raw->conventionrequesttime ?? null,
                    'conventionteachervalidatedby' => $personid('conventionteachervalidatedby', 'conventionteachervalidatedby'),
                    'conventionteachervalidatetime' => $raw->conventionteachervalidatetime ?? null,
                    'conventionthemevalidatedby' => $personid('conventionthemevalidatedby', 'conventionthemevalidatedby'),
                    'conventionthemevalidatetime' => $raw->conventionthemevalidatetime ?? null,
                    'conventioneditedby' => $personid('conventioneditedby', 'conventioneditedby'),
                    'conventionedittime' => $raw->conventionedittime ?? null,
                    'conventionsignedby' => $personid('conventionsignedby', 'conventionsignedby'),
                    'conventionsigntime' => $raw->conventionsigntime ?? null,
                    'cancelledby' => $personid('cancelledby', 'cancelledby'), 'canceltime' => $raw->canceltime ?? null,
                    'cancelcomment' => $raw->cancelcomment ?? '', 'timecreated' => $raw->timecreated ?? time(),
                    'timemodified' => $raw->timemodified ?? time(),
                ];
                $detailfields = ['studentaddress', 'studentphone', 'hostaddress', 'hostrepresentative',
                    'hostrepresentativetitle', 'hostservice', 'hostphone', 'hostemail', 'hostlocation', 'tutorname',
                    'tutorfunction', 'tutorphone', 'tutoremail', 'othermodality', 'gratificationamount', 'leavemodalities',
                    'siret'];
                $detail = ['stagetype' => $choose($raw, 'stagetype', 'conventionstagetype', $stagetypeoptions, 'obligatoire'),
                    'yearsituation' => $choose($raw, 'yearsituation', 'conventionyearsituation', $yearsituationoptions, 'normal'),
                    'studentbirthdate' => $raw->studentbirthdate ?? null,
                    'referentteacherid' => $personid('referentteacher', 'conventionreferentteacher'),
                    'nightpresence' => $yes($raw->nightpresence ?? ''), 'sundaypresence' => $yes($raw->sundaypresence ?? ''),
                    'holidaypresence' => $yes($raw->holidaypresence ?? ''), 'homebased' => $yes($raw->homebased ?? ''),
                    'hasleave' => $yes($raw->hasleave ?? ''), 'leavedays' => (int) ($raw->leavedays ?? 0)];
                foreach ($detailfields as $field) {
                    $detail[$field] = $raw->$field ?? '';
                }
                // SIRET tel qu'il est stocké : sans espaces, et seulement s'il est plausible.
                $detail['siret'] = stage_normalize_siret($detail['siret']);
                if ($detail['siret'] !== '' && !stage_siret_valid($detail['siret'])) {
                    $detail['siret'] = '';
                }
                // Stage déjà enregistré qui pourrait être le même sous une autre forme (autre
                // thématique aux mêmes dates, stage sans dates d'un suivi historique, stage annulé) :
                // signalé, et restauré seulement sur demande expresse.
                $records[] = ['entry' => $entry, 'detail' => $detail, 'periods' => $raw->periods ?? [],
                    'student' => fullname($student),
                    'theme' => format_string($theme->name),
                    'probableduplicates' => stage_import_duplicate_descriptions(
                        $stage->id,
                        $student->id,
                        $theme->id,
                        $raw->datestart ?: null,
                        $raw->dateend ?: null,
                        $studyyear,
                        $allthemes
                    )];
            }
            $preview = $records;
            // La prévisualisation est gardée dans un fichier temporaire (voir import_preview), comme
            // celle de l'import historique, et non dans la session : celle d'un export de 30 000
            // stages pesait 57 Mo, que chaque page suivante de l'utilisateur rechargeait jusqu'à
            // épuiser sa mémoire.
            import_preview::set('global', $stage->id, ['records' => $records]);
        } catch (Throwable $exception) {
            $error = $exception instanceof moodle_exception ? $exception->getMessage()
                : get_string('globalimportinvalid', 'mod_stage');
        }
    }
}

echo $OUTPUT->header();
echo $OUTPUT->heading(get_string('globalimport', 'mod_stage'));
echo html_writer::link($backurl, get_string('back'));
echo $OUTPUT->box(get_string('globalimport_help', 'mod_stage'), 'generalbox my-3');
if ($error) {
    echo $OUTPUT->notification($error, \core\output\notification::NOTIFY_ERROR);
}
if ($warnings) {
    echo $OUTPUT->notification(
        implode(html_writer::empty_tag('br'), array_map('s', $warnings)),
        \core\output\notification::NOTIFY_WARNING
    );
}
if ($preview !== null) {
    echo $OUTPUT->heading(get_string('globalimportpreview', 'mod_stage', count($preview)), 4);
    if ($preview) {
        $duplicatecount = count(array_filter($preview, fn($item) => !empty($item['probableduplicates'])));
        if ($duplicatecount) {
            echo $OUTPUT->notification(
                get_string('historicalimportduplicateswarning', 'mod_stage', $duplicatecount),
                \core\output\notification::NOTIFY_WARNING
            );
        }
        echo html_writer::start_tag('form', ['method' => 'post', 'action' => $url]);
        echo html_writer::empty_tag('input', ['type' => 'hidden', 'name' => 'sesskey', 'value' => sesskey()]);
        echo html_writer::empty_tag('input', ['type' => 'hidden', 'name' => 'confirmimport', 'value' => 1]);
        echo html_writer::empty_tag('input', ['type' => 'hidden', 'name' => 'previewid',
            'value' => import_preview::id('global', $stage->id)]);
        $table = new html_table();
        $table->head = [get_string('student', 'mod_stage'), get_string('theme', 'mod_stage'),
            get_string('datestart', 'mod_stage'), get_string('status', 'mod_stage'),
            get_string('historicalimportduplicatecolumn', 'mod_stage')];
        foreach ($preview as $index => $item) {
            $entry = (object) $item['entry'];
            $duplicatecell = '';
            if (!empty($item['probableduplicates'])) {
                $duplicatecell = html_writer::span(
                    get_string('historicalimportprobableduplicate', 'mod_stage'),
                    'badge badge-warning'
                )
                    . html_writer::alist(array_map('s', $item['probableduplicates']), ['class' => 'small mb-1'])
                    . html_writer::checkbox(
                        'forceimport[' . $index . ']',
                        1,
                        false,
                        ' ' . get_string('historicalimportforce', 'mod_stage')
                    );
            }
            $table->data[] = [s($item['student']), s($item['theme']),
                $entry->datestart ? userdate($entry->datestart, get_string('strftimedateshort')) : '-',
                stage_status_label($entry->status), $duplicatecell];
        }
        echo html_writer::table($table);
        echo html_writer::tag(
            'button',
            get_string('globalimportconfirm', 'mod_stage'),
            ['type' => 'submit', 'class' => 'btn btn-primary']
        );
        echo html_writer::end_tag('form');
    }
} else {
    echo html_writer::start_tag('form', ['method' => 'post', 'action' => $url, 'enctype' => 'multipart/form-data']);
    echo html_writer::empty_tag('input', ['type' => 'hidden', 'name' => 'sesskey', 'value' => sesskey()]);
    echo html_writer::empty_tag('input', ['type' => 'hidden', 'name' => 'previewimport', 'value' => 1]);
    echo html_writer::empty_tag('input', ['type' => 'file', 'name' => 'xlsxfile', 'accept' => '.xlsx',
        'required' => 'required', 'class' => 'form-control mb-3']);
    echo html_writer::tag(
        'button',
        get_string('globalimportpreviewbutton', 'mod_stage'),
        ['type' => 'submit', 'class' => 'btn btn-primary']
    );
    echo html_writer::end_tag('form');
}
echo $OUTPUT->footer();
