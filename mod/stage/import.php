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
 * Import en masse des stages depuis un fichier CSV (export Excel), par la DEVE.
 *
 * Colonnes attendues (avec en-tête) : email;theme;structure;datestart;dateend;duration;studyyear
 * - email : adresse de l'étudiant (doit être inscrit au cours)
 * - theme : nom exact d'une thématique existante
 * - structure : structure d'accueil (facultatif)
 * - datestart, dateend : format AAAA-MM-JJ ou JJ/MM/AAAA (facultatif)
 * - duration : durée déclarée en jours
 * - studyyear : année d'étude de rattachement, de 1 à 6 (facultatif)
 *
 * @package   mod_stage
 * @copyright 2026 Sébastien Lefebvre
 * @license   http://www.gnu.org/copyleft/gpl.html GNU GPL v3 or later
 */

require(__DIR__ . '/../../config.php');
require_once($CFG->libdir . '/csvlib.class.php');
require_once($CFG->dirroot . '/mod/stage/lib.php');
require_once($CFG->dirroot . '/mod/stage/locallib.php');

$id = required_param('id', PARAM_INT);

$cm = get_coursemodule_from_id('stage', $id, 0, false, MUST_EXIST);
$course = get_course($cm->course);
$stage = $DB->get_record('stage', ['id' => $cm->instance], '*', MUST_EXIST);

require_login($course, true, $cm);
$context = context_module::instance($cm->id);
require_capability('mod/stage:registerstages', $context);

$baseurl = new moodle_url('/mod/stage/import.php', ['id' => $cm->id]);
$PAGE->set_url($baseurl);
$PAGE->set_title(format_string($stage->name) . ' - ' . get_string('importcsv', 'mod_stage'));
$PAGE->set_heading(format_string($course->fullname));
$PAGE->set_context($context);

$results = null;
$uploaderror = null;
$content = null;
$pending = null;

// Lignes qui recoupent un stage existant (annulé compris) ou une ligne précédente du fichier : elles
// sont présentées à la DEVE, et importées seulement si elle les coche. Le fichier et les recoupements
// présentés sont gardés côté serveur (voir \mod_stage\local\import_preview), comme pour les autres
// imports ; la confirmation recontrôle les recoupements sous le verrou (csv_importer::entries()).
if (optional_param('confirmimport', 0, PARAM_INT) && data_submitted() && confirm_sesskey()) {
    $pending = \mod_stage\local\import_preview::get('csv', $stage->id);
    if (
        $pending
            && !\mod_stage\local\import_preview::matches($pending, optional_param('previewid', '', PARAM_ALPHANUM))
    ) {
        // Autre fichier analysé depuis (autre onglet) : celui-là reste à confirmer sur sa propre page,
        // rien n'est importé ici.
        $pending = null;
    } else {
        \mod_stage\local\import_preview::delete('csv', $stage->id);
    }
    if (!$pending || empty($pending['lines'])) {
        $uploaderror = get_string('importcsvexpired', 'mod_stage');
        $pending = null;
    } else {
        $content = (string) $pending['content'];
        $import = \mod_stage\local\csv_importer::entries(
            $stage,
            $context,
            $content,
            array_map('intval', array_keys($pending['lines'])),
            optional_param_array('forceimport', [], PARAM_INT),
            $pending['lines'],
            $pending['createdlines'] ?? []
        );
        $results = $import['results'];
        $uploaderror = $import['error'];
    }
} else if (data_submitted() && confirm_sesskey()) {
    \mod_stage\local\import_preview::delete('csv', $stage->id);
    [$uploadpath, $uploaderror] = stage_get_uploaded_file('csvfile');
    if ($uploadpath) {
        // Contenu converti en UTF-8 dès la lecture : un fichier enregistré par Excel (Windows-1252)
        // ne survivrait pas, accents compris, à son stockage en JSON jusqu'à la confirmation.
        $content = \mod_stage\local\csv_importer::to_utf8(file_get_contents($uploadpath));
        $import = \mod_stage\local\csv_importer::entries($stage, $context, $content);
        $results = $import['results'];
        $uploaderror = $import['error'];
    }
}
if ($results && !empty($results->probableduplicates)) {
    \mod_stage\local\import_preview::set('csv', $stage->id, [
        'content' => $content,
        'lines' => array_map(fn($duplicate) => array_keys($duplicate->candidates), $results->probableduplicates),
        'createdlines' => $results->createdlines,
    ]);
}

echo $OUTPUT->header();
echo $OUTPUT->heading(get_string('importcsv', 'mod_stage'));
echo html_writer::link(new moodle_url('/mod/stage/register.php', ['id' => $cm->id]), get_string('back'));

if ($uploaderror !== null) {
    echo $OUTPUT->notification($uploaderror, \core\output\notification::NOTIFY_ERROR);
}

if ($results) {
    echo $OUTPUT->notification(
        get_string('importresult', 'mod_stage', $results->created)
            . ($results->skipped ? ' ' . get_string('historicalimportduplicatesskipped', 'mod_stage', $results->skipped) : ''),
        \core\output\notification::NOTIFY_SUCCESS
    );
    if (!empty($results->errors)) {
        // Les messages reprennent des valeurs du fichier (courriels, thématiques, dates) : échappés.
        echo $OUTPUT->notification(
            implode(html_writer::empty_tag('br'), array_map('s', $results->errors)),
            \core\output\notification::NOTIFY_WARNING
        );
    }
}

if ($results && !empty($results->probableduplicates)) {
    // Doublons probables : non importés tant que la DEVE ne les a pas cochés (aucun par défaut).
    echo $OUTPUT->heading(get_string('importcsvoverlaps', 'mod_stage', count($results->probableduplicates)), 4);
    echo $OUTPUT->box(get_string('importcsvoverlaps_help', 'mod_stage'), 'generalbox mb-3');
    echo html_writer::start_tag('form', ['method' => 'post', 'action' => $baseurl]);
    echo html_writer::empty_tag('input', ['type' => 'hidden', 'name' => 'sesskey', 'value' => sesskey()]);
    echo html_writer::empty_tag('input', ['type' => 'hidden', 'name' => 'confirmimport', 'value' => 1]);
    echo html_writer::empty_tag('input', ['type' => 'hidden', 'name' => 'previewid',
        'value' => \mod_stage\local\import_preview::id('csv', $stage->id)]);
    $table = new html_table();
    $table->head = [
        get_string('importstagevetresolvelines', 'mod_stage'),
        get_string('student', 'mod_stage'),
        get_string('theme', 'mod_stage'),
        get_string('historicalimportduplicatecolumn', 'mod_stage'),
    ];
    $dateformat = get_string('strftimedateshort', 'langconfig');
    foreach ($results->probableduplicates as $line => $duplicate) {
        $dates = $duplicate->start && $duplicate->end
            ? userdate($duplicate->start, $dateformat) . ' - ' . userdate($duplicate->end, $dateformat)
            : get_string('historicalimportnodates', 'mod_stage');
        $table->data[] = [
            (int) $line,
            s($duplicate->student),
            s($duplicate->theme) . html_writer::empty_tag('br') . html_writer::span($dates, 'text-muted'),
            html_writer::alist(array_map('s', array_values($duplicate->candidates)), ['class' => 'small mb-1'])
                . html_writer::checkbox(
                    'forceimport[' . (int) $line . ']',
                    1,
                    false,
                    ' ' . get_string('historicalimportforce', 'mod_stage')
                ),
        ];
    }
    echo html_writer::table($table);
    echo html_writer::tag('button', get_string('importcsvoverlapsconfirm', 'mod_stage'), [
        'type' => 'submit', 'class' => 'btn btn-primary',
    ]);
    echo html_writer::end_tag('form');
}

echo $OUTPUT->box(get_string('importcsv_help', 'mod_stage'), 'generalbox mb-3');

echo html_writer::start_tag('form', [
    'method' => 'post', 'action' => $baseurl, 'enctype' => 'multipart/form-data',
]);
echo html_writer::empty_tag('input', ['type' => 'hidden', 'name' => 'sesskey', 'value' => sesskey()]);
echo html_writer::empty_tag('input', ['type' => 'file', 'name' => 'csvfile', 'accept' => '.csv', 'required' => 'required']);
echo html_writer::tag(
    'button',
    get_string('import', 'mod_stage'),
    ['type' => 'submit', 'class' => 'btn btn-primary ml-2']
);
echo html_writer::end_tag('form');

echo $OUTPUT->footer();
