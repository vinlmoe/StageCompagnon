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
 * Évaluation du stage par le maître de stage (encadrant en entreprise, sans compte Moodle),
 * accessible uniquement via le jeton unique envoyé par courriel le jour du début du stage (voir
 * \mod_stage\task\send_tutor_evaluation_requests et stage_maybe_request_tutor_evaluation()).
 * Aucune authentification Moodle : la validité du jeton, à lui seul, fait foi.
 *
 * La page propose aussi, au téléchargement, les documents d'objectifs de la thématique du stage :
 * c'est le seul endroit où le maître de stage peut y accéder, n'ayant pas de compte Moodle.
 *
 * @package   mod_stage
 * @copyright 2026 Sébastien Lefebvre
 * @license   http://www.gnu.org/copyleft/gpl.html GNU GPL v3 or later
 */

// Pas de require_login() ici, et c'est volontaire : cette page est justement celle que le maître
// de stage, qui n'a pas de compte Moodle, ouvre depuis le lien à jeton reçu par courriel. Le
// contrôle d'accès est assuré par le jeton lui-même (64 caractères aléatoires tirés au hasard,
// sous index unique, désignant une saisie et une seule), vérifié juste en dessous.
// phpcs:ignore moodle.Files.RequireLogin.Missing
require(__DIR__ . '/../../config.php');
require_once($CFG->dirroot . '/mod/stage/lib.php');
require_once($CFG->dirroot . '/mod/stage/locallib.php');

$token = required_param('token', PARAM_ALPHANUM);

$entry = stage_get_entry_by_tutor_token($token);
if (!$entry) {
    $PAGE->set_context(context_system::instance());
    $PAGE->set_url(new moodle_url('/mod/stage/tutor_eval.php', ['token' => $token]));
    $PAGE->set_pagelayout('embedded');
    $PAGE->set_title(get_string('tutorevalpagetitle', 'mod_stage'));
    echo $OUTPUT->header();
    echo $OUTPUT->notification(get_string('tutorevalinvalidtoken', 'mod_stage'), 'error');
    echo $OUTPUT->footer();
    exit;
}

$stage = $DB->get_record('stage', ['id' => $entry->stageid], '*', MUST_EXIST);
$cm = get_coursemodule_from_instance('stage', $stage->id, 0, false, MUST_EXIST);
$course = get_course($cm->course);
$context = context_module::instance($cm->id);
$student = $DB->get_record('user', ['id' => $entry->userid], '*', MUST_EXIST);
$theme = $DB->get_record('stage_theme', ['id' => $entry->themeid]);

// La convention (FR ou EN selon le gabarit choisi par l'étudiant) fixe la langue dans laquelle le
// maître de stage, qui n'a pas de compte Moodle et donc pas de langue personnelle, est adressé.
$lang = stage_get_entry_convention_lang($entry);

$PAGE->set_context($context);
$PAGE->set_url(new moodle_url('/mod/stage/tutor_eval.php', ['token' => $token]));
$PAGE->set_pagelayout('embedded');
$PAGE->set_title(get_string_manager()->get_string('tutorevalpagetitle', 'mod_stage', null, $lang));
$PAGE->set_heading(format_string($stage->name));

$questions = stage_get_questions($entry->themeid, 'tutor');

// Réponses soumises, conservées pour être réaffichées si elles sont refusées.
$submitted = [];
$submittedcomment = '';
$submiterror = null;
if (empty($entry->tutortime) && !stage_tutor_eval_closed($entry) && data_submitted() && confirm_sesskey()) {
    $submitted = stage_read_submitted_answers($questions);
    $submittedcomment = optional_param('tutoreval', '', PARAM_TEXT);
    $submiterror = stage_submit_tutor_eval($entry, $questions, $submitted, $submittedcomment, $lang);
    if ($submiterror === null) {
        redirect(new moodle_url('/mod/stage/tutor_eval.php', ['token' => $token]));
    }
}

echo $OUTPUT->header();

// En-tête « habillé » (logos de la convention, nom de l'étudiant, dates du stage), pour que la
// page se présente comme un document officiel plutôt qu'un simple formulaire nu.
$logoleft = stage_get_convention_logo_file($context, 'left');
$logoright = stage_get_convention_logo_file($context, 'right');
if ($logoleft || $logoright) {
    echo html_writer::start_div('d-flex justify-content-between align-items-center mb-3');
    echo $logoleft
        ? html_writer::empty_tag('img', [
            'src' => 'data:' . $logoleft->get_mimetype() . ';base64,' . base64_encode($logoleft->get_content()),
            'alt' => '', 'style' => 'max-height:60px;max-width:200px;',
        ])
        : html_writer::div('');
    echo $logoright
        ? html_writer::empty_tag('img', [
            'src' => 'data:' . $logoright->get_mimetype() . ';base64,' . base64_encode($logoright->get_content()),
            'alt' => '', 'style' => 'max-height:60px;max-width:200px;',
        ])
        : html_writer::div('');
    echo html_writer::end_div();
}

echo $OUTPUT->heading(get_string_manager()->get_string('tutorevalpagetitle', 'mod_stage', null, $lang));

// Évaluation déposée : le lien ne sert plus qu'à le confirmer. Ni le nom de l'étudiant, ni les
// dates, ni l'évaluation ne sont réaffichés : le lien reste valable sans limite de temps et peut
// avoir circulé (courriel transféré, boîte partagée).
if (!empty($entry->tutortime)) {
    echo $OUTPUT->notification(get_string_manager()->get_string('tutorevalalreadysubmitted', 'mod_stage', null, $lang), 'success');
    echo $OUTPUT->footer();
    exit;
}

// Évaluation contournée par la DEVE, ou stage déjà validé : le dossier est clos, le formulaire
// n'est plus proposé. Rien du stage n'est réaffiché, pour la même raison.
if (stage_tutor_eval_closed($entry)) {
    echo $OUTPUT->notification(get_string_manager()->get_string('tutorevalclosed', 'mod_stage', null, $lang), 'info');
    echo $OUTPUT->footer();
    exit;
}

$periods = stage_get_or_seed_entry_periods($entry);
$dateformat = get_string_manager()->get_string('strftimedate', 'langconfig', null, $lang);
$periodlabels = array_map(function ($period) use ($dateformat) {
    return userdate($period->datestart, $dateformat) . ' - ' . userdate($period->dateend, $dateformat);
}, $periods);

$infotable = new html_table();
$infotable->attributes['class'] = 'generaltable stage-detailtable mb-3';
$infotable->data[] = [
    html_writer::tag('strong', get_string_manager()->get_string('tutorevalstudentlabel', 'mod_stage', null, $lang)),
    fullname($student),
];
if (!empty($periodlabels)) {
    $infotable->data[] = [
        html_writer::tag('strong', get_string_manager()->get_string('tutorevaldateslabel', 'mod_stage', null, $lang)),
        implode(html_writer::empty_tag('br'), $periodlabels),
    ];
}
echo html_writer::table($infotable);

// Objectifs de la thématique : les mêmes documents que ceux proposés à l'étudiant et aux
// enseignants sur la page de synthèse. Ils disent au maître de stage ce qui était attendu du
// stage qu'il s'apprête à évaluer. Les liens portent son jeton, seul justificatif dont il
// dispose (voir theme_objective_file.php).
$objectivelinks = stage_render_theme_objective_links($context, $entry->themeid, ['token' => $token]);
if ($objectivelinks !== '') {
    echo $OUTPUT->heading(get_string_manager()->get_string('themeobjectives', 'mod_stage', null, $lang), 4);
    echo $objectivelinks;
}

echo html_writer::tag('p', get_string_manager()->get_string('tutorevalintro', 'mod_stage', (object) [
    'student' => fullname($student),
    'stage' => format_string($stage->name) . ($theme ? ' - ' . format_string($theme->name) : ''),
], $lang));

if ($submiterror !== null) {
    echo $OUTPUT->notification(s($submiterror), \core\output\notification::NOTIFY_ERROR);
}

$formurl = new moodle_url('/mod/stage/tutor_eval.php', ['token' => $token]);
echo html_writer::start_tag('form', ['method' => 'post', 'action' => $formurl]);
echo html_writer::empty_tag('input', ['type' => 'hidden', 'name' => 'sesskey', 'value' => sesskey()]);

if (!empty($questions)) {
    $previous = array_map(fn($value) => (object) ['answertext' => $value], $submitted);
    echo stage_render_question_fields($questions, $previous, $lang);
} else {
    echo html_writer::tag(
        'label',
        get_string_manager()->get_string('tutorevalheading', 'mod_stage', null, $lang),
        ['for' => 'tutoreval']
    );
    echo html_writer::tag(
        'textarea',
        s($submittedcomment),
        ['name' => 'tutoreval', 'id' => 'tutoreval', 'rows' => 6, 'class' => 'form-control', 'required' => 'required']
    );
}

echo html_writer::empty_tag('input', [
    'type' => 'submit', 'value' => get_string_manager()->get_string('tutorevalsubmit', 'mod_stage', null, $lang),
    'class' => 'btn btn-primary mt-2',
]);
echo html_writer::end_tag('form');

echo $OUTPUT->footer();
