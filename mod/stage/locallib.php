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
 * Fonctions métier internes pour mod_stage.
 *
 * @package   mod_stage
 * @copyright 2026 Sébastien Lefebvre
 * @license   http://www.gnu.org/copyleft/gpl.html GNU GPL v3 or later
 */

defined('MOODLE_INTERNAL') || die();

require_once($CFG->dirroot . '/mod/stage/lib.php');
// Thématiques à organismes proposés (vœux des étudiants, appariement) : fonctions à part, pour ne
// pas alourdir encore ce fichier.
require_once($CFG->dirroot . '/mod/stage/placementlib.php');

/**
 * Retourne le libellé lisible d'un statut de stage.
 *
 * @param int $status
 * @param string|null $lang Langue de traduction, ou null pour la langue courante.
 * @return string
 */
function stage_status_label($status, $lang = null) {
    switch ((int) $status) {
        case STAGE_STATUS_ANNULE:
            return get_string_manager()->get_string('status_annule', 'mod_stage', null, $lang);
        case STAGE_STATUS_NON_VALIDE:
            return get_string_manager()->get_string('status_nonvalide', 'mod_stage', null, $lang);
        case STAGE_STATUS_ENREGISTRE:
            return get_string_manager()->get_string('status_enregistre', 'mod_stage', null, $lang);
        case STAGE_STATUS_EVAL_ETUDIANT:
            return get_string_manager()->get_string('status_evaletudiant', 'mod_stage', null, $lang);
        case STAGE_STATUS_EVAL_ENSEIGNANT:
            return get_string_manager()->get_string('status_evalenseignant', 'mod_stage', null, $lang);
        case STAGE_STATUS_VALIDE_DEVE:
            return get_string_manager()->get_string('status_validedeve', 'mod_stage', null, $lang);
        default:
            return '';
    }
}

/**
 * Retourne une classe CSS de badge selon le statut.
 *
 * @param int $status
 * @return string
 */
function stage_status_badgeclass($status) {
    switch ((int) $status) {
        case STAGE_STATUS_ANNULE:
            return 'badge-dark';
        case STAGE_STATUS_NON_VALIDE:
            return 'badge-danger';
        case STAGE_STATUS_ENREGISTRE:
            return 'badge-secondary';
        case STAGE_STATUS_EVAL_ETUDIANT:
            return 'badge-info';
        case STAGE_STATUS_EVAL_ENSEIGNANT:
            return 'badge-primary';
        case STAGE_STATUS_VALIDE_DEVE:
            return 'badge-success';
        default:
            return 'badge-secondary';
    }
}

/**
 * Retourne le libellé lisible d'un statut de convention de stage.
 *
 * @param int $status
 * @return string
 */
function stage_convention_status_label($status) {
    switch ((int) $status) {
        case STAGE_CONVENTION_REJECTED:
            return get_string('conventionstatus_rejected', 'mod_stage');
        case STAGE_CONVENTION_REQUESTED:
            return get_string('conventionstatus_requested', 'mod_stage');
        case STAGE_CONVENTION_EDITED:
            return get_string('conventionstatus_edited', 'mod_stage');
        case STAGE_CONVENTION_SIGNED:
            return get_string('conventionstatus_signed', 'mod_stage');
        case STAGE_CONVENTION_STAGEVET:
            return get_string('conventionstatus_signvet', 'mod_stage');
        case STAGE_CONVENTION_TEACHERPENDING:
            return get_string('conventionstatus_teacherpending', 'mod_stage');
        case STAGE_CONVENTION_EXEMPT:
            return get_string('conventionstatus_exempt', 'mod_stage');
        default:
            return get_string('conventionstatus_none', 'mod_stage');
    }
}

/**
 * Indique si un statut de convention équivaut à "signée" (ouvre le droit à l'auto-évaluation et
 * à l'évaluation) : signée via le circuit de gestion de convention de ce plugin, signée sur
 * StageVet (stages enregistrés en masse par la DEVE, hors de ce circuit), ou dispensée de
 * convention par la DEVE lors de l'enregistrement du stage.
 *
 * @param int $status
 * @return bool
 */
function stage_convention_is_signed($status) {
    return in_array((int) $status, [STAGE_CONVENTION_SIGNED, STAGE_CONVENTION_STAGEVET, STAGE_CONVENTION_EXEMPT], true);
}

/**
 * Indique si la DEVE peut générer le PDF de la convention (convention.php) : seulement une fois la
 * demande éditée et tant que la convention n'est pas signée. Pas avant (demande à relire, ou en
 * attente de l'enseignant référent), ni après : une convention dûment signée ne se régénère plus,
 * c'est la convention signée (convention_signed.php) qui fait foi. Pas non plus pour une
 * convention signée sur StageVet ou une dispense, qui n'ont pas de convention dans ce circuit.
 *
 * @param int $status
 * @return bool
 */
function stage_convention_can_be_generated($status) {
    return (int) $status === STAGE_CONVENTION_EDITED;
}

/**
 * Indique si une demande de convention peut être créée ou soumise à nouveau.
 *
 * Une dispense de convention est volontairement exclue : elle ouvre l'évaluation sans passer par
 * le circuit des conventions et ne doit pas pouvoir être contournée par une URL directe.
 *
 * @param int $status
 * @return bool
 */
function stage_convention_can_be_requested($status) {
    return in_array((int) $status, [STAGE_CONVENTION_NONE, STAGE_CONVENTION_REJECTED], true);
}

/**
 * Indique si une demande de convention peut être déposée pour une saisie, compte tenu aussi de
 * l'état du stage lui-même.
 *
 * Un stage annulé n'en reçoit jamais. L'étudiant, lui, ne peut demander (et donc modifier, voir
 * student_register.php) qu'un stage simplement enregistré : un stage déjà évalué, validé ou non
 * validé — comme ceux de l'import historique, validés sans convention — ne doit plus changer de
 * thématique, d'année ni de durée par cette voie. La DEVE garde la main sur les autres états.
 *
 * @param stdClass $entry Saisie (status et conventionstatus).
 * @param bool $asdeve Demande déposée par la DEVE (capacité registerstages).
 * @return bool
 */
function stage_convention_request_allowed(stdClass $entry, $asdeve = false) {
    if (!stage_convention_can_be_requested($entry->conventionstatus)) {
        return false;
    }
    $status = (int) $entry->status;
    if ($status === STAGE_STATUS_ANNULE) {
        return false;
    }
    return $asdeve || $status === STAGE_STATUS_ENREGISTRE;
}

/**
 * Taille maximale d'un fichier déposé dans l'activité : la plus petite des limites du site, du
 * cours et de l'utilisateur (get_user_max_upload_file_size()), et non la seule limite du site.
 *
 * @param context $context Contexte du module (ou d'un de ses parents).
 * @return int Octets.
 */
function stage_max_upload_bytes(context $context) {
    global $CFG;

    $coursecontext = $context->get_course_context(false);
    $coursebytes = $coursecontext ? (int) get_course($coursecontext->instanceid)->maxbytes : 0;
    return (int) get_user_max_upload_file_size($context, $CFG->maxbytes, $coursebytes);
}

/**
 * Attribut onclick demandant confirmation avant de suivre un lien. Le message est échappé pour
 * JavaScript : une apostrophe (« L'étudiant… ») rendrait sinon le gestionnaire invalide, et le
 * navigateur suivrait le lien sans rien demander.
 *
 * @param string $message Texte déjà traduit.
 * @return string
 */
function stage_confirm_onclick($message) {
    return "return confirm('" . addslashes_js($message) . "');";
}

/**
 * Formulaire POST d'une action (paramètres de l'URL et clé de session), avec une confirmation
 * facultative. Sans $button, il ne contient aucun bouton : il est alors placé hors de tout autre
 * formulaire et envoyé par un bouton qui le désigne (attribut form, voir stage_post_form_button()),
 * les formulaires HTML ne pouvant pas s'imbriquer.
 *
 * @param moodle_url $url Page et paramètres de l'action.
 * @param string|null $formid Identifiant du formulaire, ou null.
 * @param string|null $confirm Message de confirmation, ou null.
 * @param string $button HTML du bouton à placer dans le formulaire, ou chaîne vide.
 * @return string HTML
 */
function stage_post_form(moodle_url $url, $formid = null, $confirm = null, $button = '') {
    $attributes = ['method' => 'post', 'action' => $url->out_omit_querystring(), 'class' => 'd-inline'];
    if ($formid !== null) {
        $attributes['id'] = $formid;
    }
    if ($confirm !== null) {
        $attributes['onsubmit'] = stage_confirm_onclick($confirm);
    }
    $out = html_writer::start_tag('form', $attributes);
    foreach ($url->params() as $name => $value) {
        $out .= html_writer::empty_tag('input', ['type' => 'hidden', 'name' => $name, 'value' => $value]);
    }
    $out .= html_writer::empty_tag('input', ['type' => 'hidden', 'name' => 'sesskey', 'value' => sesskey()]);
    return $out . $button . html_writer::end_tag('form');
}

/**
 * Bouton qui envoie un formulaire placé ailleurs dans la page (voir stage_post_form()).
 *
 * @param string $formid
 * @param string $label
 * @param string $class
 * @return string HTML
 */
function stage_post_form_button($formid, $label, $class = 'btn btn-sm btn-outline-danger mr-1 mb-1') {
    return html_writer::tag('button', $label, ['type' => 'submit', 'class' => $class, 'form' => $formid]);
}

/**
 * Bouton qui envoie une action en POST, avec la clé de session, et une confirmation facultative.
 *
 * Les actions irréversibles (suppression, transfert) ne partent plus d'un lien : un lien rejoué
 * (historique, préchargement, outil de navigation) déclenchait l'action sans la confirmation.
 * Leur page de traitement n'accepte en retour qu'une requête POST (data_submitted()). À ne pas
 * placer dans un autre formulaire : voir alors stage_post_form() et stage_post_form_button().
 *
 * @param moodle_url $url Page et paramètres de l'action.
 * @param string $label
 * @param string $class Classes du bouton.
 * @param string|null $confirm Message de confirmation, ou null.
 * @return string HTML
 */
function stage_post_button(moodle_url $url, $label, $class = 'btn btn-sm btn-outline-danger mr-1 mb-1', $confirm = null) {
    return stage_post_form($url, null, $confirm, html_writer::tag('button', $label, ['type' => 'submit', 'class' => $class]));
}

/**
 * Message d'information à afficher à la DEVE (convention_review.php) quand une convention papier
 * (cadre de signatures) a été demandée par l'étudiant lors de sa demande (convention_request.php)
 * et/ou par l'enseignant référent lors de sa validation (convention_teacher_validate.php), pour
 * qu'elle sache pourquoi la case "withsignatures" est précochée sans avoir à rouvrir leurs
 * demandes respectives.
 *
 * @param stdClass|false $detail Retour de stage_get_convention_detail().
 * @return string|null Texte, ou null si personne n'a demandé de convention papier.
 */
function stage_convention_paper_requested_info($detail) {
    $bystudent = !empty($detail->paperrequestedbystudent);
    $byteacher = !empty($detail->paperrequestedbyteacher);
    if ($bystudent && $byteacher) {
        return get_string('conventionpaperrequestedbyboth', 'mod_stage');
    } else if ($bystudent) {
        return get_string('conventionpaperrequestedbystudentonly', 'mod_stage');
    } else if ($byteacher) {
        return get_string('conventionpaperrequestedbyteacheronly', 'mod_stage');
    }
    return null;
}

/**
 * Retourne une classe CSS de badge selon le statut de convention.
 *
 * @param int $status
 * @return string
 */
function stage_convention_status_badgeclass($status) {
    switch ((int) $status) {
        case STAGE_CONVENTION_REJECTED:
            return 'badge-danger';
        case STAGE_CONVENTION_REQUESTED:
            return 'badge-info';
        case STAGE_CONVENTION_EDITED:
            return 'badge-primary';
        case STAGE_CONVENTION_SIGNED:
            return 'badge-success';
        case STAGE_CONVENTION_STAGEVET:
            return 'badge-success';
        case STAGE_CONVENTION_TEACHERPENDING:
            return 'badge-warning';
        case STAGE_CONVENTION_EXEMPT:
            return 'badge-success';
        default:
            return 'badge-secondary';
    }
}

/**
 * Indique si les demandes de convention de ce stage doivent d'abord être validées par
 * l'enseignant.e référent.e de l'étudiant avant d'être visibles par la DEVE (paramètre général
 * réglé par la DEVE, voir convention_templates.php).
 *
 * @param stdClass $stage
 * @return bool
 */
function stage_convention_requires_teacher_validation(stdClass $stage) {
    return !empty($stage->conventionrequireteachervalidation);
}

/**
 * Enregistre le paramètre général "validation enseignant avant transmission à la DEVE".
 *
 * @param int $stageid
 * @param bool $require
 * @param string|null $validator Qui valide (STAGE_CONVENTION_VALIDATOR_*), null pour ne pas changer.
 * @return void
 */
function stage_save_convention_teacher_validation_setting($stageid, $require, $validator = null) {
    global $DB;

    $record = (object) [
        'id' => $stageid,
        'conventionrequireteachervalidation' => $require ? 1 : 0,
        'timemodified' => time(),
    ];
    if ($validator !== null) {
        $record->conventionvalidator = array_key_exists($validator, stage_convention_validator_options())
            ? $validator : STAGE_CONVENTION_VALIDATOR_REFERENT;
    }
    $DB->update_record('stage', $record);
    stage_release_pending_conventions($DB->get_record('stage', ['id' => $stageid], '*', MUST_EXIST));
}

/**
 * Choix proposés pour la validation de la demande de convention avant la DEVE.
 *
 * @return array code => libellé
 */
function stage_convention_validator_options() {
    return [
        STAGE_CONVENTION_VALIDATOR_REFERENT => get_string('conventionvalidator_referent', 'mod_stage'),
        STAGE_CONVENTION_VALIDATOR_THEMETEACHER => get_string('conventionvalidator_themeteacher', 'mod_stage'),
        STAGE_CONVENTION_VALIDATOR_BOTH => get_string('conventionvalidator_both', 'mod_stage'),
    ];
}

/**
 * Active ou désactive l'évaluation par le maître de stage pour l'activité.
 *
 * @param int $stageid
 * @param bool $enabled
 * @return void
 */
function stage_save_tutor_evaluation_setting($stageid, $enabled) {
    global $DB;

    $DB->update_record('stage', (object) [
        'id' => $stageid,
        'tutorevaluationenabled' => $enabled ? 1 : 0,
        'timemodified' => time(),
    ]);
}

/**
 * Liste les thématiques d'une activité stage, triées par année d'étude puis par ordre défini.
 *
 * @param int $stageid
 * @param bool $onlyvisible
 * @return array
 */
function stage_get_themes($stageid, $onlyvisible = false) {
    global $DB;

    if (\mod_stage\local\progress_cache::covers($stageid)) {
        return \mod_stage\local\progress_cache::themes($onlyvisible);
    }

    $params = ['stageid' => $stageid];
    $where = 'stageid = :stageid';
    if ($onlyvisible) {
        $where .= ' AND visible = 1';
    }
    return $DB->get_records_select('stage_theme', $where, $params, 'minstudyyear ASC, maxstudyyear ASC, sortorder ASC, name ASC');
}

/**
 * Options d'année d'étude proposées pour une thématique, afin d'organiser leur affichage pour
 * les étudiants (0 = non spécifiée, commune à toutes les années).
 *
 * @param string|null $lang Langue de traduction, ou null pour la langue courante.
 * @return array int => libellé
 */
function stage_studyyear_options($lang = null) {
    $options = [0 => get_string_manager()->get_string('studyyear_unspecified', 'mod_stage', null, $lang)];
    for ($year = 1; $year <= 6; $year++) {
        $options[$year] = get_string_manager()->get_string('studyyear_n', 'mod_stage', $year, $lang);
    }
    return $options;
}

/**
 * Libellé lisible d'une année d'étude de thématique.
 *
 * @param int $studyyear
 * @param string|null $lang Langue de traduction, ou null pour la langue courante.
 * @return string
 */
function stage_studyyear_label($studyyear, $lang = null) {
    $options = stage_studyyear_options($lang);
    return $options[(int) $studyyear] ?? $options[0];
}

/**
 * Libellé lisible de la plage d'années d'étude d'une thématique (année minimum - année maximum).
 * Si les deux bornes sont identiques ou que l'une d'elles n'est pas spécifiée, un libellé simple
 * est renvoyé plutôt qu'une plage.
 *
 * @param int $minstudyyear
 * @param int $maxstudyyear
 * @param string|null $lang
 * @return string
 */
function stage_studyyear_range_label($minstudyyear, $maxstudyyear, $lang = null) {
    $minstudyyear = (int) $minstudyyear;
    $maxstudyyear = (int) $maxstudyyear;
    if ($minstudyyear == $maxstudyyear || empty($minstudyyear) || empty($maxstudyyear)) {
        return stage_studyyear_label($minstudyyear ?: $maxstudyyear, $lang);
    }
    return stage_studyyear_label($minstudyyear, $lang) . ' - ' . stage_studyyear_label($maxstudyyear, $lang);
}

/**
 * Libellé d'une thématique pour une liste déroulante : nom, plage d'années d'étude (si précisée)
 * et mention "obligatoire" le cas échéant, pour aider la DEVE et les enseignants à s'y retrouver.
 *
 * @param stdClass $theme
 * @return string
 */
function stage_theme_option_label(stdClass $theme) {
    $label = format_string($theme->name);
    if (!empty($theme->minstudyyear) || !empty($theme->maxstudyyear)) {
        $label .= ' - ' . stage_studyyear_range_label($theme->minstudyyear, $theme->maxstudyyear);
    }
    if (!empty($theme->mandatory)) {
        $label .= ' (' . get_string('mandatory', 'mod_stage') . ')';
    }
    return $label;
}

/**
 * Affiche un encart rappelant la consigne de mobilité internationale de ce stage
 * (stage->abroadrule), pour que l'étudiant en prenne connaissance avant de déclarer un stage à
 * l'étranger. L'obligation n'est pas liée à une thématique : elle est commune à toutes.
 *
 * @param stdClass $stage
 * @return string HTML, chaîne vide si aucune consigne n'est définie.
 */
function stage_render_abroad_rules(stdClass $stage) {
    if (empty($stage->abroadrule)) {
        return '';
    }
    $text = format_text($stage->abroadrule, FORMAT_PLAIN);
    if (!empty($stage->requiredabroaddays)) {
        $text .= ' (' . get_string('abroaddaysrequired', 'mod_stage') . ' : ' . $stage->requiredabroaddays . ')';
    }
    return html_writer::tag(
        'div',
        html_writer::tag('p', html_writer::tag('strong', get_string('abroadrule', 'mod_stage'))) . html_writer::tag('p', $text),
        ['class' => 'alert alert-info']
    );
}

/**
 * Retourne la durée obligatoire requise pour une thématique, pour une année d'étude donnée
 * (utilisée à l'année finale de la thématique pour une thématique à plage, voir
 * stage_theme_final_year()). Une thématique définit soit une durée unique pour l'ensemble de la
 * thématique (stage_theme.requiredduration), soit une durée par année (stage_theme_duration) :
 * l'un ou l'autre. La durée unique, si définie (non nulle), est toujours prioritaire. À défaut,
 * se rabat sur la durée par année définie pour l'année 0 (non spécifiée) si aucune valeur
 * n'existe pour cette année précise, puis sur 0.
 *
 * @param int $themeid
 * @param int $studyyear
 * @return int
 */
function stage_get_theme_duration($themeid, $studyyear) {
    global $DB;

    if (\mod_stage\local\progress_cache::has_theme($themeid)) {
        return \mod_stage\local\progress_cache::theme_duration($themeid, $studyyear);
    }

    $flat = $DB->get_field('stage_theme', 'requiredduration', ['id' => $themeid]);
    if (!empty($flat)) {
        return (int) $flat;
    }

    $duration = $DB->get_field(
        'stage_theme_duration',
        'requiredduration',
        ['themeid' => $themeid, 'studyyear' => (int) $studyyear]
    );
    if ($duration === false && !empty($studyyear)) {
        $duration = $DB->get_field('stage_theme_duration', 'requiredduration', ['themeid' => $themeid, 'studyyear' => 0]);
    }
    return $duration !== false ? (int) $duration : 0;
}

/**
 * Retourne les durées obligatoires requises pour une thématique, indexées par année d'étude
 * (0 = non spécifiée), pour affichage/édition dans la page de gestion des durées.
 *
 * @param int $themeid
 * @return array int => int
 */
function stage_get_theme_durations($themeid) {
    global $DB;

    $durations = [];
    foreach ($DB->get_records('stage_theme_duration', ['themeid' => $themeid]) as $record) {
        $durations[(int) $record->studyyear] = (int) $record->requiredduration;
    }
    return $durations;
}

/**
 * Supprime la durée propre à une année d'étude d'une thématique : la durée requise pour cette
 * année reprend alors la valeur « toutes années » (année 0, voir stage_get_theme_duration()).
 *
 * @param int $themeid
 * @param int $studyyear
 * @return void
 */
function stage_delete_theme_duration($themeid, $studyyear) {
    global $DB;

    $DB->delete_records('stage_theme_duration', ['themeid' => $themeid, 'studyyear' => (int) $studyyear]);
}

/**
 * Durée requise d'une thématique pour un étudiant, selon les années d'étude où il y a des stages.
 *
 * Une durée unique prime. Sinon, la durée par année est celle exigée si le stage est fait cette
 * année-là : elle est comptée une fois par année où l'étudiant a un stage sur la thématique. Sans
 * stage, ou si ces années n'ont pas de durée propre, c'est la plus forte durée définie sur la
 * plage. Le tableau de bord de
 * l'étudiant et le bilan par année utilisent ce même calcul.
 *
 * @param stdClass $theme
 * @param int[] $years Années d'étude des stages de l'étudiant sur cette thématique (hors stages
 *        complémentaires, annulés ou non validés).
 * @return int
 */
function stage_get_theme_required_duration(stdClass $theme, array $years) {
    if (!empty($theme->requiredduration)) {
        return (int) $theme->requiredduration;
    }
    $required = 0;
    foreach (array_unique(array_map('intval', $years)) as $year) {
        $required += stage_get_theme_duration($theme->id, $year);
    }
    if ($required > 0) {
        return $required;
    }
    // Aucun stage, ou seulement sur des années sans durée propre : la plus forte durée définie
    // sur la plage s'applique. Ne rien exiger ferait passer pour atteinte une thématique jamais
    // faite (plage A2-A4 dont seule A4 a une durée, par exemple).
    foreach (stage_theme_duration_years($theme->minstudyyear, $theme->maxstudyyear) as $year) {
        $required = max($required, stage_get_theme_duration($theme->id, $year));
    }
    return $required;
}

/**
 * Années d'étude mises en avant pour les durées par année d'une thématique : la
 * plage minstudyyear - maxstudyyear, une seule année si l'une des bornes n'est pas spécifiée, ou
 * l'année 0 (non spécifiée) si aucune ne l'est.
 *
 * @param int $minstudyyear
 * @param int $maxstudyyear
 * @return int[]
 */
function stage_theme_duration_years($minstudyyear, $maxstudyyear) {
    $minyear = (int) $minstudyyear;
    $maxyear = (int) $maxstudyyear;
    if (empty($minyear) && empty($maxyear)) {
        return [0];
    }
    $minyear = $minyear ?: $maxyear;
    $maxyear = $maxyear ?: $minyear;
    return range(min($minyear, $maxyear), max($minyear, $maxyear));
}

/**
 * Retourne le nombre de jours de stage à l'étranger retenus pour un étudiant, tous stages
 * confondus (obligatoires ou complémentaires) et quelle que soit la thématique, pour vérifier
 * l'obligation de mobilité internationale de ce stage (stage->requiredabroaddays). Contrairement
 * au bilan des durées obligatoires, les stages complémentaires comptent ici.
 *
 * @param int $stageid
 * @param int $userid
 * @return int
 */
function stage_get_student_abroad_days($stageid, $userid) {
    global $DB;

    if (\mod_stage\local\progress_cache::covers($stageid, $userid)) {
        $days = 0;
        foreach (\mod_stage\local\progress_cache::entries($userid) as $entry) {
            if (!empty($entry->abroad) && (int) $entry->status === STAGE_STATUS_VALIDE_DEVE) {
                $days += (int) $entry->retainedduration;
            }
        }
        return $days;
    }

    return (int) $DB->get_field_sql(
        'SELECT COALESCE(SUM(retainedduration), 0)
           FROM {stage_entry}
          WHERE stageid = :stageid AND userid = :userid AND abroad = 1 AND status = :status',
        ['stageid' => $stageid, 'userid' => $userid, 'status' => STAGE_STATUS_VALIDE_DEVE]
    );
}

/**
 * Définit (crée ou met à jour) la durée obligatoire requise pour une thématique et une année
 * d'étude donnée.
 *
 * @param int $themeid
 * @param int $studyyear
 * @param int $requiredduration
 * @return void
 */
function stage_set_theme_duration($themeid, $studyyear, $requiredduration) {
    global $DB;

    $existing = $DB->get_record('stage_theme_duration', ['themeid' => $themeid, 'studyyear' => (int) $studyyear]);
    if ($existing) {
        $existing->requiredduration = $requiredduration;
        $existing->timemodified = time();
        $DB->update_record('stage_theme_duration', $existing);
    } else {
        $DB->insert_record('stage_theme_duration', (object) [
            'themeid' => $themeid,
            'studyyear' => (int) $studyyear,
            'requiredduration' => $requiredduration,
            'timecreated' => time(),
            'timemodified' => time(),
        ]);
    }
}

/**
 * Retourne la durée totale obligatoire requise pour une année d'étude, toutes thématiques
 * confondues (hors stages complémentaires).
 *
 * @param int $stageid
 * @param int $studyyear
 * @return int
 */
function stage_get_year_requirement($stageid, $studyyear) {
    global $DB;

    if (\mod_stage\local\progress_cache::covers($stageid)) {
        return \mod_stage\local\progress_cache::year_requirements()[(int) $studyyear] ?? 0;
    }

    $duration = $DB->get_field(
        'stage_year_requirement',
        'requiredduration',
        ['stageid' => $stageid, 'studyyear' => (int) $studyyear]
    );
    return $duration !== false ? (int) $duration : 0;
}

/**
 * Retourne les durées totales obligatoires requises par année d'étude pour ce stage, indexées par
 * année (0 = non spécifiée).
 *
 * @param int $stageid
 * @return array int => int
 */
function stage_get_year_requirements($stageid) {
    global $DB;

    if (\mod_stage\local\progress_cache::covers($stageid)) {
        return \mod_stage\local\progress_cache::year_requirements();
    }

    $requirements = [];
    foreach ($DB->get_records('stage_year_requirement', ['stageid' => $stageid]) as $record) {
        $requirements[(int) $record->studyyear] = (int) $record->requiredduration;
    }
    return $requirements;
}

/**
 * Définit (crée ou met à jour) la durée totale obligatoire requise pour une année d'étude donnée.
 *
 * @param int $stageid
 * @param int $studyyear
 * @param int $requiredduration
 * @return void
 */
function stage_set_year_requirement($stageid, $studyyear, $requiredduration) {
    global $DB;

    $existing = $DB->get_record('stage_year_requirement', ['stageid' => $stageid, 'studyyear' => (int) $studyyear]);
    if ($existing) {
        $existing->requiredduration = $requiredduration;
        $existing->timemodified = time();
        $DB->update_record('stage_year_requirement', $existing);
    } else {
        $DB->insert_record('stage_year_requirement', (object) [
            'stageid' => $stageid,
            'studyyear' => (int) $studyyear,
            'requiredduration' => $requiredduration,
            'timecreated' => time(),
            'timemodified' => time(),
        ]);
    }
}

/**
 * Retourne les années d'étude sur lesquelles un étudiant peut positionner un stage : l'année
 * courante des étudiants (N, voir stage->currentstudyyear), l'année précédente (N-1, en cas de
 * dette) et l'année suivante (N+1, pour anticiper). Si aucune année courante n'est définie pour ce
 * stage, toutes les années sont proposées (aucune restriction possible).
 *
 * @param stdClass $stage
 * @return array int => libellé, pour un select
 */
function stage_studyyear_selectable_options(stdClass $stage) {
    $currentyear = (int) $stage->currentstudyyear;
    if (empty($currentyear)) {
        return stage_studyyear_options();
    }
    $alloptions = stage_studyyear_options();
    $options = [];
    foreach ([$currentyear - 1, $currentyear, $currentyear + 1] as $year) {
        if (isset($alloptions[$year])) {
            $options[$year] = $alloptions[$year];
        }
    }
    return $options;
}

/**
 * Année d'étude "finale" d'une thématique obligatoire, à laquelle sa durée requise est vérifiée
 * (voir stage_get_student_year_progress()) : la dernière année de sa plage [minstudyyear,
 * maxstudyyear]. Par exemple une thématique de A2 à A4 n'est vérifiée qu'en A4, de façon
 * cumulative sur toute sa plage. Une thématique sans plage définie (minstudyyear = maxstudyyear =
 * 0) n'a pas d'année finale : elle est vérifiée chaque année, sur les seules saisies de cette
 * année (voir l'appelant).
 *
 * @param stdClass $theme
 * @return int|null
 */
function stage_theme_final_year(stdClass $theme) {
    $min = (int) $theme->minstudyyear;
    $max = (int) $theme->maxstudyyear;
    if (empty($min) && empty($max)) {
        return null;
    }
    return max($min ?: $max, $max ?: $min);
}

/**
 * Calcule, pour un étudiant et pour chaque année d'étude concernée, si les objectifs sont
 * atteints : la durée totale obligatoire requise pour l'année (toutes thématiques confondues) ET
 * la durée requise pour chaque thématique obligatoire due cette année-là (hors stages
 * complémentaires dans les deux cas). Une thématique bornée à une plage d'années (par exemple de
 * A2 à A4) n'est vérifiée qu'à sa dernière année (A4), de façon cumulative sur l'ensemble de sa
 * plage : les années intermédiaires (A2, A3) ne sont pas bloquées par elle. Une thématique sans
 * plage définie est vérifiée chaque année, sur les seules saisies de cette année. Une année n'est
 * retenue que si un objectif y est défini (durée totale ou durée d'au moins une thématique due
 * cette année-là) ou que l'étudiant y a des saisies.
 *
 * @param int $stageid
 * @param int $userid
 * @return array int => stdClass{studyyear, retained, required, totaldone, themes, abroad,
 *               complementary, done}
 *               'themes' est un tableau de stdClass{theme, required, retained, done}
 *               'abroad' est absent, sauf à l'année avant laquelle la mobilité internationale
 *               doit être satisfaite (stage->abroadbeforeyear) : stdClass{required, retained, done}
 *               (voir stage_get_student_abroad_progress()).
 *               'complementary' est la durée retenue des stages complémentaires (EP) de l'année,
 *               à titre informatif uniquement (voir stage_get_student_complementary_days()) : ne
 *               compte dans aucune des conditions ci-dessous.
 *               'done' est vrai seulement si la durée totale, toutes les thématiques obligatoires
 *               dues cette année-là (celles ayant une durée requise > 0) ET, à l'année concernée,
 *               l'obligation de mobilité internationale sont validées.
 */
function stage_get_student_year_progress($stageid, $userid) {
    global $DB;

    $entries = stage_get_student_entries($stageid, $userid);
    $stagetypes = stage_get_entry_stagetypes(array_keys($entries));
    $mandatorythemes = array_filter(stage_get_themes($stageid, true), function ($theme) {
        return !empty($theme->mandatory);
    });
    $abroadbeforeyear = \mod_stage\local\progress_cache::covers($stageid)
        ? (int) \mod_stage\local\progress_cache::stage()->abroadbeforeyear
        : (int) $DB->get_field('stage', 'abroadbeforeyear', ['id' => $stageid]);
    $abroadprogress = $abroadbeforeyear > 0 ? stage_get_student_abroad_progress($stageid, $userid) : null;

    // Années à considérer : celles où l'étudiant a des saisies, celles où une durée totale est
    // définie, l'année finale de chaque thématique obligatoire bornée à une plage, et l'année
    // avant laquelle la mobilité internationale doit être satisfaite, le cas échéant.
    $years = [];
    foreach ($entries as $entry) {
        // Un stage annulé ou non validé ne fait pas apparaître son année à lui seul.
        if (!in_array((int) $entry->status, [STAGE_STATUS_ANNULE, STAGE_STATUS_NON_VALIDE], true)) {
            $years[(int) $entry->studyyear] = true;
        }
    }
    foreach (stage_get_year_requirements($stageid) as $year => $required) {
        if ($required > 0) {
            $years[$year] = true;
        }
    }
    foreach ($mandatorythemes as $theme) {
        $finalyear = stage_theme_final_year($theme);
        if ($finalyear !== null) {
            $years[$finalyear] = true;
        }
    }
    if ($abroadprogress !== null && $abroadprogress->required > 0) {
        $years[$abroadbeforeyear] = true;
    }
    $complementary = stage_get_student_complementary_days($stageid, $userid);
    foreach ($complementary->byyear as $year => $days) {
        $years[$year] = true;
    }

    // Durées retenues (hors stages complémentaires), regroupées par année, par (thématique,
    // année) et cumulées par thématique (toutes années confondues, pour la vérification finale
    // des thématiques bornées à une plage).
    $retainedbyyear = [];
    $retainedbythemeyear = [];
    $retainedbytheme = [];
    $yearsbytheme = [];
    foreach ($entries as $entry) {
        if (($stagetypes[$entry->id] ?? 'obligatoire') === 'complementaire') {
            continue;
        }
        if (!in_array((int) $entry->status, [STAGE_STATUS_ANNULE, STAGE_STATUS_NON_VALIDE], true)) {
            $yearsbytheme[$entry->themeid][] = (int) $entry->studyyear;
        }
        if ($entry->status != STAGE_STATUS_VALIDE_DEVE) {
            continue;
        }
        $year = (int) $entry->studyyear;
        $retainedbyyear[$year] = ($retainedbyyear[$year] ?? 0) + $entry->retainedduration;
        $key = $entry->themeid . ':' . $year;
        $retainedbythemeyear[$key] = ($retainedbythemeyear[$key] ?? 0) + $entry->retainedduration;
        $retainedbytheme[$entry->themeid] = ($retainedbytheme[$entry->themeid] ?? 0) + $entry->retainedduration;
    }

    $byyear = [];
    foreach (array_keys($years) as $year) {
        $required = stage_get_year_requirement($stageid, $year);
        $retained = $retainedbyyear[$year] ?? 0;
        $totaldone = $required <= 0 || $retained >= $required;

        $themerows = [];
        $themesdone = true;
        foreach ($mandatorythemes as $theme) {
            $finalyear = stage_theme_final_year($theme);
            if ($finalyear !== null) {
                // Thématique bornée à une plage : vérifiée uniquement à sa dernière année, de
                // façon cumulative sur toute la plage (les années intermédiaires ne l'incluent pas).
                // La durée requise est celle des années où l'étudiant a fait ses stages, comme au
                // tableau de bord : la seule durée de la dernière année ignorait celles de A2, A3.
                if ($year != $finalyear) {
                    continue;
                }
                $themerequired = stage_get_theme_required_duration($theme, $yearsbytheme[$theme->id] ?? []);
                $themeretained = $retainedbytheme[$theme->id] ?? 0;
            } else {
                // Pas de plage définie : due chaque année, sur les seules saisies de cette année.
                $themerequired = stage_get_theme_duration($theme->id, $year);
                $themeretained = $retainedbythemeyear[$theme->id . ':' . $year] ?? 0;
            }
            $themedone = $themerequired <= 0 || $themeretained >= $themerequired;
            if ($themerequired > 0 && !$themedone) {
                $themesdone = false;
            }

            $themerows[] = (object) [
                'theme' => $theme,
                'required' => $themerequired,
                'retained' => $themeretained,
                'done' => $themedone,
            ];
        }

        // Obligation de mobilité internationale, vérifiée à l'année avant laquelle elle doit
        // être satisfaite (pas liée à une thématique, voir stage_get_student_abroad_progress()).
        $abroad = null;
        $abroaddone = true;
        if ($abroadprogress !== null && $abroadprogress->required > 0 && $year == $abroadbeforeyear) {
            $abroad = $abroadprogress;
            $abroaddone = $abroadprogress->done;
        }

        $byyear[$year] = (object) [
            'studyyear' => $year,
            'retained' => $retained,
            'required' => $required,
            'totaldone' => $totaldone,
            'themes' => $themerows,
            'abroad' => $abroad,
            // Stages complémentaires (EP) de cette année, à titre informatif uniquement : ne
            // comptent pas dans le décompte des stages obligatoires ni dans 'done'.
            'complementary' => $complementary->byyear[$year] ?? 0,
            'done' => $totaldone && $themesdone && $abroaddone,
        ];
    }

    ksort($byyear);
    return $byyear;
}

/**
 * Calcule, pour un étudiant, la durée retenue (validée DEVE) passée à l'étranger, tous stages
 * confondus (obligatoires ou complémentaires) et quelle que soit la thématique, au regard de
 * l'obligation de mobilité internationale définie pour ce stage (stage->requiredabroaddays,
 * gérée depuis la page « Durées de stage par année », voir year_requirements.php).
 *
 * Une mobilité d'études validée par la DEVE (voir stage_set_student_study_mobility()) satisfait à
 * elle seule l'obligation, quel que soit le nombre de jours de stage à l'étranger.
 *
 * @param int $stageid
 * @param int $userid
 * @return stdClass {required, retained, done, beforeyear, studymobility}
 *               'studymobility' est la mobilité d'études validée (stage_study_mobility), ou null.
 */
function stage_get_student_abroad_progress($stageid, $userid) {
    global $DB;

    $stage = \mod_stage\local\progress_cache::covers($stageid)
        ? \mod_stage\local\progress_cache::stage()
        : $DB->get_record('stage', ['id' => $stageid], 'requiredabroaddays, abroadbeforeyear', MUST_EXIST);
    $required = (int) $stage->requiredabroaddays;
    $retained = stage_get_student_abroad_days($stageid, $userid);
    $studymobility = stage_get_student_study_mobility($stageid, $userid);

    return (object) [
        'required' => $required,
        'retained' => $retained,
        'done' => $required <= 0 || $retained >= $required || $studymobility !== null,
        'beforeyear' => (int) $stage->abroadbeforeyear,
        'studymobility' => $studymobility,
    ];
}

/**
 * Mobilité d'études (semestre ou année d'études à l'étranger, hors stage) validée par la DEVE
 * pour un étudiant, le cas échéant.
 *
 * @param int $stageid
 * @param int $userid
 * @return stdClass|null Enregistrement stage_study_mobility, ou null si aucune n'est validée.
 */
function stage_get_student_study_mobility($stageid, $userid) {
    global $DB;

    if (\mod_stage\local\progress_cache::covers($stageid, $userid)) {
        return \mod_stage\local\progress_cache::study_mobility($userid);
    }

    $record = $DB->get_record('stage_study_mobility', ['stageid' => $stageid, 'userid' => $userid]);
    return $record ?: null;
}

/**
 * Valide (ou retire) la mobilité d'études d'un étudiant, à la main de la DEVE depuis son volet
 * (voir study_mobility.php). Une mobilité validée satisfait l'obligation de mobilité
 * internationale de l'activité (voir stage_get_student_abroad_progress()).
 *
 * @param int $stageid
 * @param int $userid Étudiant concerné.
 * @param bool $validated Vrai pour valider la mobilité, faux pour retirer la validation.
 * @param string $location Lieu de la mobilité, exigé pour la valider.
 * @param int $byuserid Membre de la DEVE à l'origine de la validation.
 * @return void
 */
function stage_set_student_study_mobility($stageid, $userid, $validated, $location, $byuserid) {
    global $DB;

    $existing = $DB->get_record('stage_study_mobility', ['stageid' => $stageid, 'userid' => $userid]);
    if (!$validated) {
        if ($existing) {
            $DB->delete_records('stage_study_mobility', ['id' => $existing->id]);
        }
        return;
    }

    $location = core_text::substr(trim($location), 0, 255);
    if ($location === '') {
        throw new coding_exception('Le lieu de la mobilité d\'études est obligatoire pour la valider.');
    }
    if ($existing) {
        $existing->location = $location;
        $existing->validatedby = $byuserid;
        $existing->timemodified = time();
        $DB->update_record('stage_study_mobility', $existing);
    } else {
        $DB->insert_record('stage_study_mobility', (object) [
            'stageid' => $stageid,
            'userid' => $userid,
            'location' => $location,
            'validatedby' => $byuserid,
            'timecreated' => time(),
            'timemodified' => time(),
        ]);
    }
}

/**
 * Rend le formulaire de validation de la mobilité d'études d'un étudiant (case à cocher et lieu),
 * proposé à la DEVE dans le volet de l'étudiant (voir stage_print_student_dashboard()).
 *
 * @param stdClass $cm Course module.
 * @param int $userid Étudiant concerné.
 * @param stdClass|null $studymobility Mobilité d'études déjà validée, le cas échéant.
 * @return string HTML
 */
function stage_render_study_mobility_form($cm, $userid, $studymobility) {
    global $PAGE;

    $out = html_writer::start_tag('form', [
        'method' => 'post',
        'action' => new moodle_url('/mod/stage/study_mobility.php'),
        'class' => 'mb-3',
    ]);
    foreach (
        [
            'id' => $cm->id,
            'studentid' => $userid,
            'sesskey' => sesskey(),
            'returnurl' => $PAGE->url->out_as_local_url(false),
        ] as $name => $value
    ) {
        $out .= html_writer::empty_tag('input', ['type' => 'hidden', 'name' => $name, 'value' => $value]);
    }
    $out .= html_writer::div(
        html_writer::checkbox(
            'studymobility',
            1,
            $studymobility !== null,
            get_string('studymobilityvalidated', 'mod_stage'),
            ['id' => 'studymobility-' . $userid, 'class' => 'mr-1']
        ),
        'form-check mb-2'
    );
    $out .= html_writer::tag(
        'label',
        get_string('studymobilitylocation', 'mod_stage'),
        ['for' => 'studymobilitylocation-' . $userid]
    );
    $out .= html_writer::empty_tag('input', [
        'type' => 'text', 'name' => 'location', 'id' => 'studymobilitylocation-' . $userid,
        'value' => $studymobility !== null ? $studymobility->location : '',
        'maxlength' => 255, 'class' => 'form-control mb-2',
    ]);
    $out .= html_writer::empty_tag('input', [
        'type' => 'submit', 'value' => get_string('savechanges'), 'class' => 'btn btn-secondary',
    ]);
    $out .= html_writer::end_tag('form');

    return $out;
}

/**
 * Récupère les stages d'un étudiant, indexés par thématique.
 *
 * @param int $stageid
 * @param int $userid
 * @return array
 */
function stage_get_student_entries($stageid, $userid) {
    global $DB;

    if (\mod_stage\local\progress_cache::covers($stageid, $userid)) {
        return \mod_stage\local\progress_cache::entries($userid);
    }

    return $DB->get_records('stage_entry', ['stageid' => $stageid, 'userid' => $userid], 'timecreated DESC');
}

/**
 * Calcule la durée totale retenue (validée DEVE) pour un étudiant, globale et par thématique.
 *
 * @param int $stageid
 * @param int $userid
 * @return stdClass
 */
function stage_get_student_progress($stageid, $userid) {
    $themes = stage_get_themes($stageid, true);
    $entries = stage_get_student_entries($stageid, $userid);
    $stagetypes = stage_get_entry_stagetypes(array_keys($entries));

    $progress = new stdClass();
    $progress->themes = [];
    $progress->totalretained = 0;
    $progress->totaldeclared = 0;

    foreach ($themes as $theme) {
        $t = new stdClass();
        $t->theme = $theme;
        $t->entries = [];
        $t->retained = 0;
        $t->declared = 0;
        $t->requiredduration = 0;
        $t->requiredyears = [];
        $t->done = false;
        $progress->themes[$theme->id] = $t;
    }

    // Les stages complémentaires (EP) ne comptent pas dans le bilan des durées obligatoires, pas
    // plus que les stages annulés ou non validés : ils ne doivent ni gonfler la durée déclarée, ni
    // ajouter à la thématique l'exigence de leur année d'étude (un stage annulé en 2e année
    // rendrait sinon la thématique impossible à valider par un stage de 3e année).
    foreach ($entries as $entry) {
        if (($stagetypes[$entry->id] ?? 'obligatoire') === 'complementaire') {
            continue;
        }
        if (in_array((int) $entry->status, [STAGE_STATUS_ANNULE, STAGE_STATUS_NON_VALIDE], true)) {
            continue;
        }
        $progress->totaldeclared += $entry->declaredduration;
        if ($entry->status == STAGE_STATUS_VALIDE_DEVE) {
            $progress->totalretained += $entry->retainedduration;
        }
        if (isset($progress->themes[$entry->themeid])) {
            $t = $progress->themes[$entry->themeid];
            $t->entries[] = $entry;
            $t->declared += $entry->declaredduration;
            if ($entry->status == STAGE_STATUS_VALIDE_DEVE) {
                $t->retained += $entry->retainedduration;
            }
            // Années d'étude sur lesquelles l'étudiant a des saisies : elles fixent la durée requise
            // (voir stage_get_theme_required_duration()).
            if (!in_array((int) $entry->studyyear, $t->requiredyears, true)) {
                $t->requiredyears[] = (int) $entry->studyyear;
            }
        }
    }

    foreach ($progress->themes as $themeid => $t) {
        if ($t->theme->mandatory) {
            $t->requiredduration = stage_get_theme_required_duration($t->theme, $t->requiredyears);
            $progress->themes[$themeid]->requiredduration = $t->requiredduration;
            $progress->themes[$themeid]->done = ($t->retained >= $t->requiredduration) && $t->requiredduration > 0;
        }
    }

    return $progress;
}

/**
 * Retourne les étudiants inscrits au cours (rôle student) dans le contexte du module.
 *
 * @param context $context
 * @param bool $onlyactive Ne retenir que les inscriptions actives (ni suspendues, ni hors de leurs
 *        dates) : l'appariement des organismes proposés, qui ne doit pas donner de place à un
 *        étudiant suspendu. Les listes de suivi gardent par défaut toutes les inscriptions.
 * @return array
 */
function stage_get_enrolled_students(context $context, $onlyactive = false) {
    return get_enrolled_users($context, 'mod/stage:submit', 0, 'u.*', 'u.lastname, u.firstname', 0, 0, $onlyactive);
}

/**
 * Normalise un nom pour un rapprochement tolérant aux accents/casse/espaces multiples (ex.
 * import StageVet, voir import_stagevet.php, qui ne fournit pas toujours d'adresse e-mail
 * exploitable pour identifier l'étudiant, ou transfert entre instances).
 *
 * Les chiffres sont conservés : « Clinique 1 » et « Clinique 2 » sont deux thématiques (ou
 * questions) distinctes et ne doivent jamais être confondues. La translittération passe par
 * core_text::specialtoascii(), qui ne dépend pas de la locale du serveur (iconv seul, sous une
 * locale « C », remplace les lettres accentuées par « ? »).
 *
 * @param string $name
 * @return string
 */
function stage_normalize_name($name) {
    $name = core_text::strtolower(trim((string) $name));
    $transliterated = core_text::specialtoascii($name);
    if (is_string($transliterated) && $transliterated !== '') {
        $name = $transliterated;
    }
    $name = preg_replace('/[^a-z0-9]+/', ' ', $name);
    return trim(preg_replace('/\s+/', ' ', $name));
}

/**
 * Retourne les enseignants pouvant être référents (capacité evaluateteacher).
 *
 * @param context $context
 * @return array
 */
function stage_get_potential_teachers(context $context) {
    return get_enrolled_users($context, 'mod/stage:evaluateteacher', 0, 'u.*', 'u.lastname, u.firstname');
}

/**
 * Répartit les enseignants entre les deux listes du formulaire d'attribution.
 *
 * @param array $teachers Enseignants potentiels.
 * @param array $currentids Identifiants des enseignants déjà attribués.
 * @return array{0: string, 1: string} Options HTML disponibles et sélectionnées.
 */
function stage_teacher_assignment_options(array $teachers, array $currentids) {
    $currentids = array_fill_keys(array_map('intval', $currentids), true);
    $availableoptions = '';
    $selectedoptions = '';

    foreach ($teachers as $teacher) {
        $isselected = isset($currentids[(int) $teacher->id]);
        $attributes = ['value' => $teacher->id];
        if ($isselected) {
            // Le marquage HTML conserve aussi les affectations si le JavaScript est indisponible.
            $attributes['selected'] = 'selected';
        }
        $option = html_writer::tag('option', s(fullname($teacher)), $attributes);
        if ($isselected) {
            $selectedoptions .= $option;
        } else {
            $availableoptions .= $option;
        }
    }

    return [$availableoptions, $selectedoptions];
}

/**
 * Retourne les identifiants des étudiants attribués à un enseignant référent, pour ce stage.
 *
 * @param int $stageid
 * @param int $teacherid
 * @return array userid => userid
 */
function stage_get_assigned_students($stageid, $teacherid) {
    global $DB;

    return $DB->get_records_menu(
        'stage_entry_teacher',
        ['stageid' => $stageid, 'teacherid' => $teacherid],
        '',
        'studentid, studentid'
    );
}

/**
 * Enregistre l'attribution d'un ou plusieurs enseignants référents à un étudiant.
 * Remplace les attributions existantes de l'étudiant pour ce stage.
 *
 * @param int $stageid
 * @param int $studentid
 * @param array $teacherids
 * @return void
 */
function stage_set_student_teachers($stageid, $studentid, array $teacherids) {
    global $DB;

    $teacherids = array_filter(array_unique(array_map('intval', $teacherids)));

    // Ne réécrit rien si l'attribution est inchangée : évite un delete + N inserts par
    // étudiant lorsque la DEVE enregistre le tableau complet sans avoir tout modifié.
    $existing = $DB->get_fieldset_select(
        'stage_entry_teacher',
        'teacherid',
        'stageid = :stageid AND studentid = :studentid',
        ['stageid' => $stageid, 'studentid' => $studentid]
    );
    $existing = array_map('intval', $existing);
    sort($existing);
    $wanted = $teacherids;
    sort($wanted);
    if ($existing === $wanted) {
        return;
    }

    // Seules les différences sont écrites : tout supprimer puis tout réinsérer faisait échouer sur
    // l'index unique (stageid, studentid, teacherid) deux enregistrements simultanés, le second
    // réinsérant les attributions que le premier venait de recréer. Les pages qui attribuent en lot
    // prennent en plus le verrou de l'activité (stage_get_activity_lock()) ; hors transaction, une
    // attribution insérée entre-temps par un autre enregistrement est simplement constatée.
    $removed = array_diff($existing, $wanted);
    if ($removed) {
        [$insql, $inparams] = $DB->get_in_or_equal($removed, SQL_PARAMS_NAMED, 'rt');
        $DB->delete_records_select(
            'stage_entry_teacher',
            "stageid = :stageid AND studentid = :studentid AND teacherid $insql",
            ['stageid' => $stageid, 'studentid' => $studentid] + $inparams
        );
    }
    foreach (array_diff($wanted, $existing) as $teacherid) {
        stage_insert_assignment('stage_entry_teacher', [
            'stageid' => $stageid,
            'studentid' => $studentid,
            'teacherid' => $teacherid,
        ]);
    }
}

/**
 * Insère une attribution d'enseignant (référent ou responsable de thématique), sauf si un
 * enregistrement concurrent vient de l'insérer : l'index unique refuse alors le doublon, ce qui
 * est le résultat voulu. Dans une transaction, l'erreur est remontée, la base ne permettant pas de
 * poursuivre une transaction après un échec : l'appelant doit prendre le verrou de l'activité.
 *
 * @param string $table stage_entry_teacher ou stage_theme_teacher.
 * @param array $record Champs de l'attribution (clé unique complète).
 * @return void
 */
function stage_insert_assignment($table, array $record) {
    global $DB;

    try {
        $DB->insert_record($table, (object) $record);
    } catch (dml_write_exception $e) {
        $unique = $record;
        unset($unique['timecreated']);
        if ($DB->is_transaction_started() || !$DB->record_exists($table, $unique)) {
            throw $e;
        }
    }
}

/**
 * Verrou des écritures en lot d'une activité : enregistrement de stages (formulaires, en masse,
 * imports CSV, StageVet et historique, restauration d'un export global, service web), attribution
 * des enseignants référents ou responsables, mobilités d'études (import et validation unitaire) et
 * import depuis une autre activité.
 *
 * Le contrôle de doublon se fait en PHP avant l'insertion, et l'attribution des enseignants lit
 * les attributions existantes avant d'écrire la différence : sans verrou, deux enregistrements
 * simultanés (deux membres de la DEVE, deux appels du service web) passent tous deux le contrôle
 * et créent deux fois le même stage, ou insèrent deux fois la même attribution, ce que l'index
 * unique refuse. Le verrou est à prendre avant le contrôle et à libérer après la validation de la
 * transaction qui écrit ; il ne s'imbrique pas.
 *
 * @param int $stageid
 * @return \core\lock\lock
 * @throws moodle_exception Si le verrou n'est pas obtenu dans le délai.
 */
function stage_get_activity_lock($stageid) {
    global $PAGE;

    $factory = \core\lock\lock_config::get_lock_factory('mod_stage_activity');
    $lock = $factory->get_lock('stage-' . (int) $stageid, 30);
    if (!$lock) {
        // La page d'erreur propose de revenir à la page en cours, pour réessayer.
        throw new moodle_exception('erroractivitybusy', 'mod_stage', $PAGE->has_set_url() ? $PAGE->url : '');
    }
    return $lock;
}

/**
 * Écrit des champs d'une saisie à condition qu'elle soit encore dans l'état attendu.
 *
 * Les pages lisent la saisie au début de la requête et en déduisent ce qui est permis (évaluer,
 * valider la convention...). Écrire ensuite sans condition laissait une décision prise entre-temps
 * par un autre intervenant (validation ou annulation par la DEVE, décision de l'autre enseignant
 * référent) être écrasée par un statut calculé sur une lecture périmée.
 *
 * La ligne de la saisie est d'abord verrouillée par une mise à jour sans effet, jusqu'à la fin de la
 * transaction : toute autre écriture de la saisie attend. La condition est ensuite vérifiée sur une
 * relecture, qui voit donc la dernière écriture validée, et les champs ne sont écrits que si elle
 * est remplie. Rien n'est écrit sinon : la transaction englobante, s'il y en a une, peut continuer.
 *
 * @param stdClass $entry Saisie, avec les nouvelles valeurs des champs à écrire.
 * @param string[] $fields Champs à écrire (un champ absent de l'objet n'est pas écrit).
 * @param string $where Condition SQL sur la ligne de stage_entry, paramètres nommés.
 * @param array $whereparams Paramètres de la condition.
 * @return bool False si la saisie n'était plus dans l'état attendu : rien n'a été écrit.
 */
function stage_update_entry_if(stdClass $entry, array $fields, $where, array $whereparams) {
    global $DB;

    $transaction = $DB->start_delegated_transaction();
    $DB->execute('UPDATE {stage_entry} SET timemodified = timemodified WHERE id = ?', [$entry->id]);
    $applied = $DB->record_exists_select('stage_entry', "id = :entryid AND ($where)", ['entryid' => $entry->id] + $whereparams);
    if ($applied) {
        stage_update_entry_fields($entry, $fields);
    }
    $transaction->allow_commit();
    return $applied;
}

/**
 * Écrit une étape de la convention d'une saisie à condition que la convention soit encore dans l'un
 * des statuts attendus et que le stage ne soit pas annulé (voir stage_update_entry_if()) : les deux
 * enseignants référents, ou deux membres de la DEVE, ne prennent pas chacun une décision sur la
 * même demande, et un stage annulé entre-temps n'avance plus dans le circuit de convention.
 *
 * @param stdClass $entry Saisie, avec les nouvelles valeurs.
 * @param string[] $fields Champs à écrire.
 * @param int[] $fromconventionstatuses Statuts de convention attendus.
 * @return bool False si la convention ou le stage avaient changé : rien n'a été écrit.
 */
function stage_update_entry_if_convention(stdClass $entry, array $fields, array $fromconventionstatuses) {
    global $DB;

    [$insql, $inparams] = $DB->get_in_or_equal($fromconventionstatuses, SQL_PARAMS_NAMED, 'fromconv');
    return stage_update_entry_if(
        $entry,
        $fields,
        "conventionstatus $insql AND status <> :cancelledstatus",
        $inparams + ['cancelledstatus' => STAGE_STATUS_ANNULE]
    );
}

/**
 * Exécute en une transaction une étape conditionnelle du circuit d'une saisie et ce qui
 * l'accompagne (réponses au questionnaire, détail de la convention, fichier signé...).
 *
 * $write commence par l'étape conditionnelle (stage_update_entry_if() et ses appelants) et n'écrit
 * rien d'autre si elle échoue : il n'y a alors rien à annuler. Si l'étape est appliquée, la ligne de
 * la saisie reste verrouillée jusqu'à la fin de la transaction, et ce qui suit est écrit avec elle.
 *
 * @param callable $write Écritures ; renvoie false si l'étape n'a pas été appliquée.
 * @return bool False si la saisie avait changé : la page prévient l'utilisateur (errorentrychanged).
 */
function stage_run_entry_transition(callable $write) {
    global $DB;

    $transaction = $DB->start_delegated_transaction();
    $applied = (bool) $write();
    $transaction->allow_commit();
    return $applied;
}

/**
 * Écrit des champs d'une saisie, statut compris, sauf si elle a été annulée entre-temps. La lecture
 * du statut puis l'écriture laissaient une annulation simultanée être écrasée par une validation :
 * la condition est désormais portée par la requête de mise à jour elle-même.
 *
 * À appeler dans une transaction (voir stage_apply_deve_validation()) : la ligne mise à jour reste
 * alors verrouillée jusqu'à sa validation, une annulation concurrente attend, et la relecture
 * ci-dessous voit donc soit l'écriture, soit l'annulation qui l'a précédée. Les champs texte sont
 * à écrire ensuite, dans la même transaction, par stage_update_entry_fields() : certaines bases ne
 * les acceptent pas dans une requête SQL écrite à la main.
 *
 * @param stdClass $entry Saisie, avec les nouvelles valeurs des champs à écrire (dont status).
 * @param string[] $fields Champs numériques à écrire.
 * @return bool False si la saisie était annulée : rien n'a été écrit.
 */
function stage_update_entry_unless_cancelled(stdClass $entry, array $fields) {
    global $DB;

    $sets = [];
    $params = ['id' => $entry->id, 'cancelled' => STAGE_STATUS_ANNULE];
    foreach ($fields as $field) {
        $sets[] = "$field = :new$field";
        $params['new' . $field] = $entry->$field;
    }
    $DB->execute(
        "UPDATE {stage_entry} SET " . implode(', ', $sets) . " WHERE id = :id AND status <> :cancelled",
        $params
    );

    // Le statut relu est celui qui vient d'être écrit, sauf si une annulation enregistrée avant
    // cette écriture l'a empêchée.
    return (int) $DB->get_field('stage_entry', 'status', ['id' => $entry->id], MUST_EXIST) === (int) $entry->status;
}

/**
 * Fichier envoyé par un formulaire d'import (CSV ou classeur), contrôlé et analysé.
 *
 * Les pages d'import reçoivent leur fichier par un champ de formulaire simple, pas par le
 * sélecteur de fichiers de Moodle : l'analyse antivirus que l'API fichiers ferait à l'envoi est
 * donc faite ici, avant toute lecture. Un fichier infecté est supprimé par l'antivirus.
 *
 * @param string $field Nom du champ de fichier.
 * @return array [chemin temporaire ou null, message d'erreur ou null]
 */
function stage_get_uploaded_file($field) {
    $upload = $_FILES[$field] ?? null;
    if (empty($upload) || $upload['error'] !== UPLOAD_ERR_OK || !is_uploaded_file($upload['tmp_name'])) {
        return [null, get_string('importerrorupload', 'mod_stage')];
    }
    try {
        \core\antivirus\manager::scan_file($upload['tmp_name'], clean_param($upload['name'], PARAM_FILE), true);
    } catch (moodle_exception $e) {
        return [null, $e->getMessage()];
    }
    return [$upload['tmp_name'], null];
}

/**
 * Échappement des cellules d'un export \core\dataformat::download_data().
 *
 * Formats HTML et PDF : les cellules y sont écrites sans échappement par Moodle. Tableurs (CSV,
 * ODS...) : une valeur commençant par « = », « + », « - » ou « @ » serait lue comme une formule ;
 * les versions récentes de Moodle la neutralisent, pas les plus anciennes (4.3), où elle est
 * préfixée d'une apostrophe.
 *
 * @param string $dataformat Format d'export (csv, excel, html, pdf...).
 * @return callable Fonction appliquée à chaque cellule ; les valeurs non textuelles sont rendues telles quelles.
 */
function stage_dataformat_escaper($dataformat) {
    $supportshtml = \core\dataformat::get_format_instance($dataformat)->supports_html();
    $coreescapes = method_exists(\core\dataformat::class, 'escape_spreadsheet_formula');
    return function ($value) use ($supportshtml, $coreescapes) {
        if (!is_string($value)) {
            return $value;
        }
        if ($supportshtml) {
            return s($value);
        }
        return !$coreescapes && preg_match('/^\s*[=+\-@]/', $value) ? "'" . $value : $value;
    };
}

/**
 * Nom (activité, thématique, gabarit...) prêt pour une sortie qui n'est pas du HTML : courriel en
 * texte brut, PDF, classeur, nom de fichier. format_string() y laisserait ses entités (&amp;,
 * &#039;) en toutes lettres.
 *
 * @param string $text
 * @return string
 */
function stage_plain_string($text) {
    return format_string((string) $text, true, ['escape' => false]);
}

/**
 * Nettoie un champ texte court d'une saisie (structure, pays) : balises retirées, espaces de bord
 * supprimés, longueur ramenée à celle de la colonne. Toute valeur venant d'un fichier importé ou
 * d'un formulaire passe par là avant d'être écrite.
 *
 * @param string|null $value
 * @param int $maxlength Longueur de la colonne, en caractères.
 * @return string
 */
function stage_clean_entry_text($value, $maxlength = 255) {
    return core_text::substr(trim(clean_param((string) $value, PARAM_TEXT)), 0, $maxlength);
}

/**
 * Enregistre un stage pour un étudiant, à l'initiative de la DEVE (ou de l'étudiant lui-même,
 * voir student_register.php).
 *
 * @param int $stageid
 * @param int $studentid
 * @param int $themeid
 * @param string $structure
 * @param int $datestart
 * @param int $dateend
 * @param int $declaredduration
 * @param int $studyyear Année d'étude à laquelle ce stage est rattaché (N, N-1 ou N+1).
 * @param int $conventionstatus Statut de convention initial : STAGE_CONVENTION_NONE par défaut,
 *                               ou STAGE_CONVENTION_STAGEVET pour un enregistrement en masse
 *                               (stages déjà signés sur StageVet, hors circuit de gestion de
 *                               convention de ce plugin).
 * @param int $abroad Stage effectué à l'étranger (0 ou 1).
 * @param string $country Pays du stage, si $abroad.
 * @return int Id de la saisie créée.
 */
function stage_register_entry(
    $stageid,
    $studentid,
    $themeid,
    $structure,
    $datestart,
    $dateend,
    $declaredduration,
    $studyyear = 0,
    $conventionstatus = STAGE_CONVENTION_NONE,
    $abroad = 0,
    $country = ''
) {
    global $DB;

    $record = new stdClass();
    $record->stageid = $stageid;
    $record->userid = $studentid;
    $record->themeid = $themeid;
    $record->studyyear = $studyyear;
    $record->structure = stage_clean_entry_text($structure);
    $record->abroad = $abroad ? 1 : 0;
    $record->country = $abroad ? stage_clean_entry_text($country) : '';
    $record->datestart = $datestart;
    $record->dateend = $dateend;
    $record->declaredduration = $declaredduration;
    $record->retainedduration = 0;
    $record->status = STAGE_STATUS_ENREGISTRE;
    $record->conventionstatus = $conventionstatus;
    $record->timecreated = time();
    $record->timemodified = time();

    $entryid = $DB->insert_record('stage_entry', $record);

    // Toute saisie a au moins une plage de dates : les plages sont la seule saisie possible des
    // dates d'un stage (voir stage_save_entry_periods()), et les pages qui les affichent ou les
    // rééditent doivent en trouver, quel que soit le chemin de création — formulaire, création en
    // masse, import CSV ou StageVet, service web. L'appelant qui dispose de plusieurs plages les
    // remplace ensuite par la liste complète.
    if (!empty($datestart) && !empty($dateend)) {
        $DB->insert_record('stage_entry_period', (object) [
            'entryid' => $entryid,
            'datestart' => $datestart,
            'dateend' => $dateend,
            'timecreated' => time(),
        ]);
    }

    stage_trigger_entry_event(\mod_stage\event\entry_created::class, $entryid);

    return $entryid;
}

/**
 * Enregistre en masse un même stage (thématique, structure, dates, durée) pour plusieurs
 * étudiants, à l'initiative de la DEVE (register.php, mode « bulk »). Ces stages sont déjà signés
 * sur StageVet : ils sont créés avec ce statut de convention.
 *
 * Tout est contrôlé côté serveur, les valeurs venant d'un formulaire HTML simple : la thématique
 * doit appartenir à l'activité et être active, les étudiants y être inscrits, la plage être
 * complète et cohérente. Un étudiant qui a déjà ce stage (mêmes thématique et dates) est écarté
 * et signalé. Un étudiant dont un autre stage recoupe la plage, quels que soient sa thématique et
 * son organisme, n'est enregistré que si la DEVE a confirmé la question qui lui a été posée sur
 * ces stages ($confirmed, voir stage_overlap_token()) ; sinon il est renvoyé dans overlaps.
 * Rien n'est créé si le lot est invalide, et la création se fait en une transaction.
 *
 * @param stdClass $stage
 * @param context $context Contexte du module.
 * @param int[] $studentids
 * @param stdClass $fields themeid, studyyear, abroad, country, structure, datestart, dateend,
 *                         declaredduration
 * @param string[] $confirmed userid => jeton de la question de recoupement confirmée.
 * @return stdClass {created, duplicates (noms), ignored (identifiants écartés), error (texte ou null),
 *                   overlaps (userid => {name, question, token}, à confirmer)}
 */
function stage_bulk_register_entries(
    stdClass $stage,
    context $context,
    array $studentids,
    stdClass $fields,
    array $confirmed = []
) {
    global $DB;

    $results = (object) ['created' => 0, 'duplicates' => [], 'ignored' => [], 'error' => null, 'overlaps' => []];

    $themes = stage_get_themes($stage->id, true);
    $start = $fields->datestart ?: null;
    $end = $fields->dateend ?: null;
    if (!isset($themes[(int) $fields->themeid])) {
        $results->error = get_string('bulkregisterinvalidtheme', 'mod_stage');
    } else if (
        (int) $fields->declaredduration < 0 || !in_array((int) $fields->abroad, [0, 1], true)
        || !array_key_exists((int) $fields->studyyear, stage_studyyear_options())
    ) {
        $results->error = get_string('bulkregisterinvalidvalues', 'mod_stage');
    } else {
        // Même contrôle bloquant que dans les formulaires : la plage commune doit être complète
        // et sa fin ne peut pas précéder son début.
        $results->error = stage_validate_periods($start && $end ? [['datestart' => $start, 'dateend' => $end]] : []);
    }
    if ($results->error !== null) {
        return $results;
    }

    $enrolled = stage_get_enrolled_students($context);
    // Les doublons sont relus sous le verrou : un second envoi du même lot (double clic) les voit.
    $lock = stage_get_activity_lock($stage->id);
    try {
        $results = stage_bulk_register_entries_locked($stage, $studentids, $fields, $enrolled, $start, $end, $results, $confirmed);
    } finally {
        $lock->release();
    }
    return $results;
}

/**
 * Création des stages d'un enregistrement en masse, sous le verrou d'enregistrement de l'activité
 * (voir stage_bulk_register_entries()).
 *
 * @param stdClass $stage
 * @param int[] $studentids
 * @param stdClass $fields
 * @param array $enrolled Étudiants inscrits, indexés par identifiant.
 * @param int|null $start
 * @param int|null $end
 * @param stdClass $results
 * @param string[] $confirmed userid => jeton de la question de recoupement confirmée.
 * @return stdClass $results complété.
 */
function stage_bulk_register_entries_locked(
    stdClass $stage,
    array $studentids,
    stdClass $fields,
    array $enrolled,
    $start,
    $end,
    stdClass $results,
    array $confirmed = []
) {
    global $DB;

    // Un stage annulé n'empêche pas d'enregistrer à nouveau le même stage.
    $existing = stage_get_existing_theme_pairs($stage->id, true);
    $themes = stage_get_themes($stage->id);
    $transaction = $DB->start_delegated_transaction();
    foreach (array_unique(array_map('intval', $studentids)) as $studentid) {
        if (!isset($enrolled[$studentid])) {
            $results->ignored[] = $studentid;
            continue;
        }
        $key = stage_duplicate_key($studentid, $fields->themeid, $start, $end);
        if (isset($existing[$key])) {
            $results->duplicates[] = fullname($enrolled[$studentid]);
            continue;
        }
        $overlaps = stage_find_overlapping_entries($stage->id, $studentid, $start, $end);
        if (!stage_overlap_confirmed($overlaps, isset($confirmed[$studentid]), $confirmed[$studentid] ?? '')) {
            $results->overlaps[$studentid] = (object) [
                'name' => fullname($enrolled[$studentid]),
                'question' => stage_overlap_question($overlaps, $themes),
                'token' => stage_overlap_token($overlaps),
            ];
            continue;
        }
        stage_register_entry(
            $stage->id,
            $studentid,
            (int) $fields->themeid,
            (string) $fields->structure,
            $start,
            $end,
            (int) $fields->declaredduration,
            (int) $fields->studyyear,
            STAGE_CONVENTION_STAGEVET,
            (int) $fields->abroad,
            (int) $fields->abroad ? (string) $fields->country : ''
        );
        $existing[$key] = true;
        $results->created++;
    }
    $transaction->allow_commit();
    return $results;
}

/**
 * Indique si une autre thématique de l'activité porte déjà ce nom (comparé sous forme normalisée,
 * voir stage_normalize_name()). Deux thématiques homonymes rendraient ambigus les rapprochements
 * par nom : imports CSV et StageVet, transfert d'étudiant, copie depuis un autre cours.
 *
 * @param int $stageid
 * @param string $name
 * @param int $excludethemeid Thématique en cours de modification, à ne pas compter.
 * @return bool
 */
function stage_theme_name_taken($stageid, $name, $excludethemeid = 0) {
    $key = stage_normalize_name($name);
    foreach (stage_get_themes($stageid) as $theme) {
        if ((int) $theme->id !== (int) $excludethemeid && stage_normalize_name($theme->name) === $key) {
            return true;
        }
    }
    return false;
}

/**
 * Enregistre les seuls champs donnés d'une saisie, à partir de l'objet passé.
 *
 * Les étapes du circuit (évaluations, conventions, annulation...) ne réécrivent ainsi que ce
 * qu'elles changent : réécrire l'objet entier, chargé en début de page, rétablirait les valeurs
 * qu'une autre étape vient de modifier entre-temps, comme les dates recalculées par
 * stage_save_entry_periods() juste avant la validation d'une convention.
 *
 * @param stdClass $entry Saisie (id et valeurs des champs à enregistrer).
 * @param string[] $fields
 * @return void
 */
function stage_update_entry_fields(stdClass $entry, array $fields) {
    global $DB;

    $record = (object) ['id' => $entry->id];
    foreach ($fields as $field) {
        // Un champ absent de l'objet (saisie partielle) n'est pas écrasé.
        if (property_exists($entry, $field)) {
            $record->$field = $entry->$field;
        }
    }
    $DB->update_record('stage_entry', $record);
}

/**
 * Déclenche un événement du circuit (classe de mod_stage\event) pour une saisie, une fois la base
 * mise à jour : les statuts du stage et de la convention sont relus pour refléter l'état réellement
 * enregistré, et sont toujours présents dans « other » avec les données propres à l'événement.
 *
 * Sans module de cours (activité en cours de suppression), il n'y a plus de contexte où rattacher
 * l'événement : rien n'est déclenché.
 *
 * @param string $eventclass Nom complet de la classe d'événement (sous-classe de entry_event_base).
 * @param int $entryid
 * @param array $other Données complémentaires propres à l'événement (scalaires).
 * @return void
 */
function stage_trigger_entry_event($eventclass, $entryid, array $other = []) {
    global $DB;

    // Saisie et module de cours en une requête : un import ou un enregistrement en masse déclenche
    // un événement par saisie, et relisait chaque fois le module de cours à part.
    $entry = $DB->get_record_sql(
        "SELECT e.id, e.stageid, e.userid, e.status, e.conventionstatus, cm.id AS cmid
           FROM {stage_entry} e
           JOIN {modules} m ON m.name = 'stage'
      LEFT JOIN {course_modules} cm ON cm.instance = e.stageid AND cm.module = m.id
          WHERE e.id = :entryid",
        ['entryid' => $entryid],
        MUST_EXIST
    );
    if (empty($entry->cmid)) {
        return;
    }
    $event = $eventclass::create([
        'objectid' => $entry->id,
        'context' => context_module::instance($entry->cmid),
        'relateduserid' => $entry->userid,
        'other' => $other + [
            'status' => (int) $entry->status,
            'conventionstatus' => (int) $entry->conventionstatus,
        ],
    ]);
    $event->trigger();
}

/**
 * Met à jour les données de fond (thématique, année d'étude, structure, mobilité, dates, durée)
 * d'une saisie de stage, à l'initiative de la DEVE.
 *
 * @param stdClass $entry
 * @param int $themeid
 * @param string $structure
 * @param int $datestart
 * @param int $dateend
 * @param int $declaredduration
 * @param int $studyyear
 * @param int $abroad
 * @param string $country
 * @return void
 */
function stage_update_entry_details(
    stdClass $entry,
    $themeid,
    $structure,
    $datestart,
    $dateend,
    $declaredduration,
    $studyyear = 0,
    $abroad = 0,
    $country = ''
) {
    global $DB;

    // Les réponses à la check-list des prérequis appartiennent à la thématique : en changer laisse
    // sinon des réponses à des objectifs d'une autre thématique, invisibles et qui bloqueraient un
    // transfert ultérieur (« objectifs sans correspondance »).
    if ((int) $entry->themeid !== (int) $themeid) {
        $itemids = array_keys(stage_get_theme_checklist($themeid));
        if ($itemids) {
            [$notinsql, $notinparams] = $DB->get_in_or_equal($itemids, SQL_PARAMS_QM, 'param', false);
            $DB->delete_records_select(
                'stage_entry_checklist',
                "entryid = ? AND itemid $notinsql",
                array_merge([$entry->id], $notinparams)
            );
        } else {
            $DB->delete_records('stage_entry_checklist', ['entryid' => $entry->id]);
        }
    }

    $entry->themeid = $themeid;
    $entry->abroad = $abroad ? 1 : 0;
    $entry->country = $abroad ? stage_clean_entry_text($country) : '';
    $entry->studyyear = $studyyear;
    $entry->structure = stage_clean_entry_text($structure);
    $entry->datestart = $datestart;
    $entry->dateend = $dateend;
    $entry->declaredduration = $declaredduration;
    $entry->timemodified = time();
    // Seuls les champs du formulaire sont écrits : l'objet a été lu en début de page, et une étape
    // du circuit enregistrée entre-temps (validation, annulation...) ne doit pas être effacée.
    stage_update_entry_fields($entry, [
        'themeid', 'abroad', 'country', 'studyyear', 'structure', 'datestart', 'dateend', 'declaredduration',
        'timemodified',
    ]);
    stage_trigger_entry_event(\mod_stage\event\entry_edited::class, $entry->id);
}

/**
 * Retourne les plages de dates définies pour une saisie de stage, triées chronologiquement.
 *
 * @param int $entryid
 * @return array
 */
function stage_get_entry_periods($entryid) {
    global $DB;

    return $DB->get_records('stage_entry_period', ['entryid' => $entryid], 'datestart ASC');
}

/**
 * Retourne les plages de dates d'une saisie, ou une plage unique reconstituée à partir de ses
 * dates de début/fin (compatibilité avec les saisies existantes, créées avant l'introduction des
 * plages multiples) si aucune plage n'a encore été définie explicitement.
 *
 * @param stdClass $entry
 * @param array|null $periods Plages déjà chargées pour cette saisie (traitement par lot, voir
 *                            export.php), ou null pour les lire en base.
 * @return array
 */
function stage_get_or_seed_entry_periods(stdClass $entry, ?array $periods = null) {
    if ($periods === null) {
        $periods = stage_get_entry_periods($entry->id);
    }
    if (!empty($periods)) {
        return $periods;
    }
    if (empty($entry->datestart) || empty($entry->dateend)) {
        return [];
    }
    return [(object) [
        'id' => 0,
        'entryid' => $entry->id,
        'datestart' => $entry->datestart,
        'dateend' => $entry->dateend,
    ]];
}

/**
 * Remplace les plages de dates d'une saisie de stage par la liste fournie, et aligne les dates de
 * début et de fin de la saisie sur la première et la dernière date couvertes.
 *
 * Les plages sont la source de vérité des dates du stage : les dates de la saisie, affichées
 * partout ailleurs (listes, convention, exports), en sont déduites plutôt que saisies séparément,
 * ce qui garantit qu'elles ne peuvent pas les contredire. Les plages invalides (dates manquantes
 * ou fin antérieure au début) sont ignorées ; une liste vide laisse les dates de la saisie
 * inchangées, faute de quoi elles seraient effacées sans que rien ne les remplace.
 *
 * La cohérence des plages entre elles (absence de chevauchement) relève des formulaires, qui
 * refusent la saisie plutôt que de la corriger en silence : voir stage_validate_periods().
 *
 * @param int $entryid
 * @param array $periods Liste de tableaux ['datestart' => int, 'dateend' => int]
 * @return void
 */
/**
 * Indique si le stage d'une saisie n'a pas encore commencé, c'est-à-dire si sa date de début
 * (celle de sa première plage, tenue à jour par stage_save_entry_periods()) est postérieure à
 * aujourd'hui. Le jour même du début compte comme commencé : la comparaison se fait à minuit.
 *
 * Une saisie sans date de début connue (enregistrement DEVE sans dates, import) n'est jamais
 * considérée comme « pas encore commencée » : rien ne permettrait de dire quand elle commence, et
 * la bloquer sur cette base l'empêcherait d'être auto-évaluée un jour.
 *
 * @param stdClass $entry
 * @return bool
 */
function stage_entry_not_started_yet(stdClass $entry) {
    return !empty($entry->datestart) && $entry->datestart > usergetmidnight(time());
}

/**
 * Remplace les plages de dates d'une saisie par celles fournies, et réaligne les dates du stage
 * sur elles : les plages sont la source de vérité des dates (voir tests/periods_test.php).
 *
 * @param int $entryid
 * @param array $periods Plages, chacune avec les clés datestart et dateend.
 * @return void
 */
function stage_save_entry_periods($entryid, array $periods) {
    global $DB;

    $records = [];
    foreach ($periods as $period) {
        $start = $period['datestart'] ?? 0;
        $end = $period['dateend'] ?? 0;
        if (empty($start) || empty($end) || $start > $end) {
            continue;
        }
        $records[] = (object) [
            'entryid' => $entryid,
            'datestart' => $start,
            'dateend' => $end,
            'timecreated' => time(),
        ];
    }
    if (!$records) {
        return;
    }

    $transaction = $DB->start_delegated_transaction();
    $DB->delete_records('stage_entry_period', ['entryid' => $entryid]);
    $DB->insert_records('stage_entry_period', $records);

    $starts = array_column($records, 'datestart');
    $ends = array_column($records, 'dateend');
    $previousstart = (int) $DB->get_field('stage_entry', 'datestart', ['id' => $entryid]);
    $update = (object) [
        'id' => $entryid,
        'datestart' => min($starts),
        'dateend' => max($ends),
        'timemodified' => time(),
    ];
    // Stage reporté : la relance de convention, liée à la date de début, doit pouvoir repartir.
    if ($previousstart !== (int) $update->datestart) {
        $update->conventionremindertime = null;
    }
    $DB->update_record('stage_entry', $update);
    // Une modification des plages ne doit pas laisser compter d'anciens jours hors période.
    $workdays = $DB->get_fieldset_select('stage_entry_workday', 'workdate', 'entryid = ?', [$entryid]);
    stage_set_entry_workdays($entryid, $workdays);
    $transaction->allow_commit();
}

/**
 * Vérifie la cohérence des plages de dates saisies pour un stage : au moins une plage, une fin
 * qui ne précède pas son début, et aucun chevauchement entre plages.
 *
 * Deux plages qui se recoupent feraient compter deux fois les mêmes journées dans le décompte des
 * jours de stage, et n'ont de toute façon pas de sens sur une convention : la saisie est refusée
 * plutôt que corrigée en silence. Utilisée par les formulaires de demande et de validation de
 * convention, seuls endroits où les plages se saisissent.
 *
 * @param array $periods Liste de tableaux ['datestart' => int, 'dateend' => int], telle que
 *                       produite par stage_extract_submitted_periods().
 * @param bool $nopast Refuse en plus une plage commençant avant aujourd'hui. Réservé aux
 *                     formulaires par lesquels l'étudiant demande une convention : une convention
 *                     ne peut pas couvrir un stage déjà commencé, alors que la DEVE enregistre au
 *                     contraire couramment des stages passés (reprise d'historique, saisie a
 *                     posteriori) et n'est donc pas soumise à cette règle.
 * @param array $existing Plages déjà enregistrées (objets ou tableaux datestart/dateend) : une
 *                        plage soumise identique à l'une d'elles, au jour près, échappe au contrôle
 *                        de durée maximale, pour qu'un stage antérieur à ce contrôle reste
 *                        modifiable sans devoir corriger d'abord ses dates.
 * @return string|null Message d'erreur à afficher, ou null si les plages sont cohérentes.
 */
function stage_validate_periods(array $periods, $nopast = false, array $existing = []) {
    if (empty($periods)) {
        return get_string('periodsrequired', 'mod_stage');
    }

    foreach ($periods as $period) {
        if ($period['dateend'] < $period['datestart']) {
            return get_string('periodendbeforestart', 'mod_stage');
        }
        // Une plage de plus d'un an est une erreur de saisie (année mal tapée) : elle ferait
        // proposer des milliers de jours au choix des jours de stage effectifs.
        if (stage_period_too_long($period['datestart'], $period['dateend']) && !stage_period_in($period, $existing)) {
            return get_string('periodtoolong', 'mod_stage', STAGE_PERIOD_MAX_DAYS);
        }
    }

    // Une plage commençant aujourd'hui reste acceptée : c'est le jour même, pas le passé. La
    // comparaison se fait donc à minuit et non à l'heure courante, sans quoi une convention
    // demandée pour le jour même serait refusée dès la première seconde de la journée écoulée.
    if ($nopast) {
        $today = usergetmidnight(time());
        foreach ($periods as $period) {
            if ($period['datestart'] < $today) {
                return get_string('periodstartinpast', 'mod_stage');
            }
        }
    }

    // Trié par date de début, deux plages se chevauchent si l'une commence avant la fin de la
    // précédente : une seule comparaison par plage suffit alors à toutes les détecter.
    usort($periods, function ($a, $b) {
        return $a['datestart'] <=> $b['datestart'];
    });
    $dateformat = get_string('strftimedate', 'langconfig');
    for ($i = 1; $i < count($periods); $i++) {
        if ($periods[$i]['datestart'] <= $periods[$i - 1]['dateend']) {
            return get_string('periodsoverlap', 'mod_stage', (object) [
                'first' => userdate($periods[$i - 1]['datestart'], $dateformat) . ' - '
                    . userdate($periods[$i - 1]['dateend'], $dateformat),
                'second' => userdate($periods[$i]['datestart'], $dateformat) . ' - '
                    . userdate($periods[$i]['dateend'], $dateformat),
            ]);
        }
    }

    return null;
}

/**
 * Indique si une plage figure, au jour près, parmi des plages données.
 *
 * @param array $period ['datestart' => int, 'dateend' => int]
 * @param array $periods Objets ou tableaux datestart/dateend.
 * @return bool
 */
function stage_period_in(array $period, array $periods) {
    foreach ($periods as $candidate) {
        $candidate = (array) $candidate;
        if (
            usergetmidnight((int) $candidate['datestart']) === usergetmidnight((int) $period['datestart'])
            && usergetmidnight((int) $candidate['dateend']) === usergetmidnight((int) $period['dateend'])
        ) {
            return true;
        }
    }
    return false;
}

/**
 * Indique si une plage de dates dépasse la durée maximale d'une plage de stage
 * (STAGE_PERIOD_MAX_DAYS) : contrôle commun aux formulaires, au service web et aux imports.
 *
 * @param int|null $datestart
 * @param int|null $dateend
 * @return bool False si l'une des dates manque.
 */
function stage_period_too_long($datestart, $dateend) {
    if (empty($datestart) || empty($dateend)) {
        return false;
    }
    return intdiv((int) $dateend - (int) $datestart, DAYSECS) >= STAGE_PERIOD_MAX_DAYS;
}

/**
 * Extrait les plages de dates soumises par un champ répété "perioddatestart"/"perioddateend"
 * (voir stage_add_period_fields()), en ignorant les lignes vides ou incomplètes (option
 * "optional" du date_selector : valeur 0 quand la ligne n'est pas activée).
 *
 * @param stdClass $data Données soumises d'un formulaire utilisant stage_add_period_fields()
 * @return array Liste de tableaux ['datestart' => int, 'dateend' => int], prête pour
 *               stage_save_entry_periods()
 */
function stage_extract_submitted_periods(stdClass $data) {
    $periods = [];
    if (empty($data->perioddatestart) || !is_array($data->perioddatestart)) {
        return $periods;
    }
    foreach ($data->perioddatestart as $i => $start) {
        $end = $data->perioddateend[$i] ?? 0;
        if (empty($start) || empty($end)) {
            continue;
        }
        $periods[] = ['datestart' => $start, 'dateend' => $end];
    }
    return $periods;
}

/**
 * Ajoute à un formulaire les champs répétés (avec bouton "Ajouter une plage") permettant de
 * saisir plusieurs plages de dates pour un stage, directement sur la même page que les autres
 * informations de convention (voir student_register_form, convention_request_form,
 * convention_review_form). Les valeurs soumises sont récupérées avec
 * stage_extract_submitted_periods() puis enregistrées avec stage_save_entry_periods().
 *
 * @param \moodleform $form Le formulaire, pour appeler sa méthode repeat_elements().
 * @param \MoodleQuickForm $mform Son $this->_form (propriété protégée, à passer depuis la classe
 *                                appelante : ce helper ne peut pas y accéder directement).
 * @param int $initialcount Nombre de lignes affichées initialement (au moins 1).
 * @return void
 */
function stage_add_period_fields(\moodleform $form, $mform, $initialcount = 1) {
    $mform->addElement('header', 'periodsheader', get_string('periods', 'mod_stage'));
    $mform->setExpanded('periodsheader');
    $mform->addElement('static', 'periodshelp', '', get_string('periods_help', 'mod_stage'));

    // Chaque plage affichée est une plage du stage : ses dates sont toujours saisies (pas de case
    // « Activer »), et une plage ajoutée par erreur se retire avec son bouton « Supprimer ». Aucune
    // valeur par défaut n'est posée : sous la forme « champ[i] », elle l'emporterait sur les dates
    // réelles passées par set_data() lors d'une édition. Un sélecteur de date sans valeur propose
    // de lui-même la date du jour.
    $repeatarray = [
        $mform->createElement('static', 'periodseparator', '', html_writer::tag('hr', '')),
        $mform->createElement('date_selector', 'perioddatestart', get_string('periodstart', 'mod_stage')),
        $mform->createElement('date_selector', 'perioddateend', get_string('periodend', 'mod_stage')),
        $mform->createElement('submit', 'perioddelete', get_string('periodremove', 'mod_stage'), [], false),
    ];
    $form->repeat_elements(
        $repeatarray,
        max((int) $initialcount, 1),
        [],
        'periodrepeats',
        'periodaddfields',
        1,
        get_string('addperiod', 'mod_stage'),
        true,
        'perioddelete'
    );

    // Un stage garde au moins une plage : la dernière restante n'a pas de bouton « Supprimer »,
    // sans quoi le formulaire serait refusé sans ligne où afficher l'erreur.
    $remaining = [];
    $repeats = (int) $form->optional_param('periodrepeats', max((int) $initialcount, 1), PARAM_INT);
    for ($i = 0; $i < $repeats + 1; $i++) {
        if ($mform->elementExists("perioddatestart[$i]")) {
            $remaining[] = $i;
        }
    }
    if (count($remaining) === 1 && $mform->elementExists('perioddelete[' . $remaining[0] . ']')) {
        $mform->removeElement('perioddelete[' . $remaining[0] . ']');
    }
}

/**
 * Champ auquel rattacher une erreur portant sur l'ensemble des plages : le début de la première
 * plage encore affichée (la ligne 0 a pu être supprimée par son bouton « Supprimer »).
 *
 * @param array $data Données soumises.
 * @return string
 */
function stage_period_error_field(array $data) {
    $indexes = array_keys((array) ($data['perioddatestart'] ?? []));
    return 'perioddatestart[' . ($indexes ? reset($indexes) : 0) . ']';
}

/**
 * Ramène un horodatage au minuit, dans le fuseau du site, du jour qu'il désigne.
 *
 * Les jours de stage effectifs sont stockés dans un fuseau unique, celui du site : calculés dans
 * le fuseau de chaque lecteur, ils changeaient de valeur d'un utilisateur à l'autre, et une
 * modification faite dans un autre fuseau que celui de l'étudiant effaçait tous ses jours. Les
 * dates saisies, elles, sont à minuit dans le fuseau de celui qui les a saisies : décalées d'une
 * demi-journée avant conversion, elles tombent sur le bon jour pour tout écart de fuseau inférieur
 * à douze heures.
 *
 * @param int $timestamp
 * @return int
 */
function stage_normalize_day($timestamp) {
    return (new DateTimeImmutable('@' . ((int) $timestamp + 12 * HOURSECS)))
        ->setTimezone(\core_date::get_server_timezone_object())
        ->setTime(0, 0)
        ->getTimestamp();
}

/**
 * Retourne la liste des jours (timestamps à minuit, fuseau du site, voir stage_normalize_day())
 * compris dans une plage de dates, bornes incluses.
 *
 * @param stdClass $period
 * @return array
 */
function stage_get_period_days(stdClass $period) {
    $days = [];
    $timezone = \core_date::get_server_timezone_object();
    $cursor = (new DateTimeImmutable('@' . stage_normalize_day($period->datestart)))->setTimezone($timezone);
    $end = (new DateTimeImmutable('@' . stage_normalize_day($period->dateend)))->setTimezone($timezone);
    while ($cursor <= $end) {
        $days[] = $cursor->getTimestamp();
        $cursor = $cursor->modify('+1 day');
    }
    return $days;
}

/**
 * Retourne les jours de stage effectifs sélectionnés pour une saisie (voir
 * stage_set_entry_workdays()), triés chronologiquement.
 *
 * @param int $entryid
 * @return array int[] Timestamps (minuit, heure du serveur)
 */
function stage_get_entry_workdays($entryid) {
    global $DB;

    $dates = $DB->get_fieldset_select('stage_entry_workday', 'workdate', 'entryid = :entryid', ['entryid' => $entryid]);
    // Les jours enregistrés avant le passage au fuseau du site sont ramenés à ce fuseau.
    $dates = array_values(array_unique(array_map('stage_normalize_day', $dates)));
    sort($dates);
    return $dates;
}

/**
 * Enregistre les jours de stage effectifs sélectionnés par l'étudiant parmi les plages de sa
 * saisie (voir stage_get_or_seed_entry_periods()), visibles et modifiables par l'enseignant
 * référent et la DEVE lors de la validation.
 *
 * @param int $entryid
 * @param array $dates Timestamps (minuit, heure du serveur)
 * @return void
 */
function stage_set_entry_workdays($entryid, array $dates) {
    global $DB;

    $allowed = [];
    foreach (stage_get_entry_periods($entryid) as $period) {
        foreach (stage_get_period_days($period) as $date) {
            $allowed[$date] = true;
        }
    }
    $records = [];
    $now = time();
    foreach (array_unique(array_map('stage_normalize_day', $dates)) as $date) {
        if (!isset($allowed[$date])) {
            continue;
        }
        $records[] = (object) ['entryid' => $entryid, 'workdate' => $date, 'timecreated' => $now];
    }

    // L'étudiant, l'enseignant référent et la DEVE peuvent enregistrer les jours au même moment :
    // supprimés puis réinsérés hors transaction, deux enregistrements simultanés insérant chacun
    // leur liste faisaient échouer le second sur l'index unique (entryid, workdate). La ligne de la
    // saisie est verrouillée d'abord (mise à jour sans effet) : le second enregistrement attend la
    // fin du premier, puis remplace sa liste.
    $transaction = $DB->start_delegated_transaction();
    $DB->execute('UPDATE {stage_entry} SET timemodified = timemodified WHERE id = ?', [$entryid]);
    $DB->delete_records('stage_entry_workday', ['entryid' => $entryid]);
    if ($records) {
        $DB->insert_records('stage_entry_workday', $records);
    }
    $transaction->allow_commit();
}

/**
 * Vérifie si un ensemble de jours de stage sélectionnés enfreint la règle d'au moins un jour de
 * repos par semaine : vrai si une fenêtre de 7 jours consécutifs est entièrement sélectionnée
 * (aucun jour de repos). Vérification indicative uniquement (non bloquante), affichée en
 * avertissement à l'étudiant, l'enseignant référent et la DEVE.
 *
 * @param array $dates Timestamps (minuit, heure du serveur)
 * @return bool
 */
function stage_workdays_violate_restday_rule(array $dates) {
    $dates = array_map('stage_normalize_day', $dates);
    $set = array_flip($dates);
    $timezone = \core_date::get_server_timezone_object();
    foreach ($dates as $date) {
        $fullweek = true;
        $cursor = (new DateTimeImmutable('@' . $date))->setTimezone($timezone);
        for ($i = 0; $i < 7; $i++) {
            if (!isset($set[$cursor->getTimestamp()])) {
                $fullweek = false;
                break;
            }
            $cursor = $cursor->modify('+1 day');
        }
        if ($fullweek) {
            return true;
        }
    }
    return false;
}

/**
 * Produit le HTML d'un sélecteur de jours de stage effectifs, groupé par plage de dates : cases à
 * cocher si $editable, simples badges en lecture seule sinon. Inclut le rappel de la règle d'un
 * jour de repos minimum par semaine. Utilisé par l'auto-évaluation de l'étudiant (entry.php) ainsi
 * que par les pages d'évaluation enseignant (teacher.php) et de validation DEVE (deve.php), qui
 * peuvent toutes deux consulter et modifier la sélection de l'étudiant.
 *
 * @param array $periods Liste de stage_entry_period (voir stage_get_or_seed_entry_periods())
 * @param array $selected Timestamps sélectionnés
 * @param bool $editable
 * @param string $fieldname Nom du champ de formulaire (sans les crochets []) si $editable
 * @return string
 */
function stage_render_workday_picker(array $periods, array $selected, $editable, $fieldname = 'workdays') {
    if (empty($periods)) {
        return html_writer::tag('p', get_string('noperiodsdefined', 'mod_stage'), ['class' => 'text-muted']);
    }

    $dateformat = get_string('strftimedateshort', 'langconfig');
    $selectedset = array_flip(array_map('stage_normalize_day', $selected));
    // Les jours sont à minuit dans le fuseau du site : affichés dans ce même fuseau, sans quoi un
    // lecteur à l'ouest du site les verrait la veille.
    $daytimezone = \core_date::get_server_timezone();

    $out = html_writer::tag('p', get_string('restdayrule', 'mod_stage'), ['class' => 'alert alert-info']);
    foreach ($periods as $period) {
        $out .= html_writer::tag('p', html_writer::tag(
            'strong',
            userdate($period->datestart, $dateformat) . ' - ' . userdate($period->dateend, $dateformat)
        ));
        $out .= html_writer::start_div('stage-workday-grid d-flex flex-wrap');
        foreach (stage_get_period_days($period) as $day) {
            $checked = isset($selectedset[$day]);
            if ($editable) {
                $out .= html_writer::tag(
                    'label',
                    html_writer::checkbox($fieldname . '[]', $day, $checked, ' ' . userdate($day, '%d/%m', $daytimezone)),
                    ['class' => 'mr-3 mb-1']
                );
            } else {
                $out .= html_writer::span(
                    userdate($day, '%d/%m', $daytimezone),
                    'badge mr-1 mb-1 ' . ($checked ? 'badge-success' : 'badge-light')
                );
            }
        }
        $out .= html_writer::end_div();
    }

    if (stage_workdays_violate_restday_rule($selected)) {
        $out .= html_writer::div(get_string('restdaywarning', 'mod_stage'), 'alert alert-warning mt-2');
    }

    return $out;
}

/**
 * Applique la validation étudiant (auto-évaluation) sur une saisie de stage.
 *
 * @param stdClass $entry
 * @param string|null $selfeval Commentaire libre, ou null pour conserver la valeur existante
 *                              (cas d'un formulaire de questions défini par la DEVE).
 * @param int[]|null $fromstatuses Statuts depuis lesquels l'étape est permise, relus au moment de
 *        l'écriture (voir stage_update_entry_if()) ; null pour écrire sans condition.
 * @return bool False si la saisie n'était plus dans l'un de ces statuts : rien n'a été écrit.
 */
function stage_apply_student_eval(stdClass $entry, $selfeval = null, ?array $fromstatuses = null) {
    global $DB;

    if ($selfeval !== null) {
        $entry->studentselfeval = $selfeval;
    }
    if ($entry->status < STAGE_STATUS_EVAL_ETUDIANT) {
        $entry->status = STAGE_STATUS_EVAL_ETUDIANT;
    }
    $entry->timemodified = time();
    if ($fromstatuses === null) {
        stage_update_entry_fields($entry, ['studentselfeval', 'status', 'timemodified']);
    } else {
        [$insql, $inparams] = $DB->get_in_or_equal($fromstatuses, SQL_PARAMS_NAMED, 'from');
        if (!stage_update_entry_if($entry, ['studentselfeval', 'status', 'timemodified'], "status $insql", $inparams)) {
            return false;
        }
    }
    stage_trigger_entry_event(\mod_stage\event\entry_student_evaluated::class, $entry->id);
    return true;
}

/**
 * Applique la validation enseignant sur une saisie de stage.
 *
 * @param stdClass $entry
 * @param int $teacherid
 * @param string|null $comment Commentaire libre, ou null pour conserver la valeur existante
 *                             (cas d'un formulaire de questions défini par la DEVE).
 * @param int[]|null $fromstatuses Statuts depuis lesquels l'étape est permise, relus au moment de
 *        l'écriture (voir stage_update_entry_if()) ; null pour écrire sans condition.
 * @return bool False si la saisie n'était plus dans l'un de ces statuts : rien n'a été écrit.
 */
function stage_apply_teacher_eval(stdClass $entry, $teacherid, $comment = null, ?array $fromstatuses = null) {
    global $DB;

    $entry->teacherid = $teacherid;
    if ($comment !== null) {
        $entry->teachereval = $comment;
    }
    $entry->teachertime = time();
    if ($entry->status < STAGE_STATUS_EVAL_ENSEIGNANT) {
        $entry->status = STAGE_STATUS_EVAL_ENSEIGNANT;
    }
    $entry->timemodified = time();
    if ($fromstatuses === null) {
        stage_update_entry_fields($entry, ['teacherid', 'teachereval', 'teachertime', 'status', 'timemodified']);
    } else {
        [$insql, $inparams] = $DB->get_in_or_equal($fromstatuses, SQL_PARAMS_NAMED, 'from');
        $fields = ['teacherid', 'teachereval', 'teachertime', 'status', 'timemodified'];
        if (!stage_update_entry_if($entry, $fields, "status $insql", $inparams)) {
            return false;
        }
    }
    stage_trigger_entry_event(\mod_stage\event\entry_teacher_evaluated::class, $entry->id);
    return true;
}

/**
 * Applique la validation finale DEVE sur une saisie de stage (unitaire ou en masse).
 *
 * @param stdClass $entry
 * @param int $deveuserid
 * @param int $retainedduration Durée retenue en jours (0 = reprendre la durée déclarée).
 * @param string $comment
 * @return void
 */
function stage_apply_deve_validation(stdClass $entry, $deveuserid, $retainedduration, $comment = '') {
    global $DB;

    // La DEVE peut déroger aux évaluations amont, mais doit rouvrir un stage annulé.
    $status = $DB->get_field('stage_entry', 'status', ['id' => $entry->id], MUST_EXIST);
    if ((int) $status === STAGE_STATUS_ANNULE) {
        throw new moodle_exception('errorvalidatecancelled', 'mod_stage');
    }
    if ($retainedduration < 0) {
        throw new moodle_exception('errornegativeduration', 'mod_stage');
    }

    $entry->deveuserid = $deveuserid;
    $entry->devecomment = $comment;
    $entry->devetime = time();
    $entry->retainedduration = $retainedduration > 0 ? $retainedduration : $entry->declaredduration;
    $entry->status = STAGE_STATUS_VALIDE_DEVE;
    $entry->timemodified = time();
    // Écriture conditionnelle, commentaire et événement ensemble : voir
    // stage_update_entry_unless_cancelled().
    $transaction = $DB->start_delegated_transaction();
    try {
        $fields = ['deveuserid', 'devetime', 'retainedduration', 'status', 'timemodified'];
        if (!stage_update_entry_unless_cancelled($entry, $fields)) {
            throw new moodle_exception('errorvalidatecancelled', 'mod_stage');
        }
        stage_update_entry_fields($entry, ['devecomment']);
        stage_trigger_entry_event(\mod_stage\event\entry_validated::class, $entry->id, [
            'retainedduration' => (int) $entry->retainedduration,
        ]);
        $transaction->allow_commit();
    } catch (Throwable $e) {
        $transaction->rollback($e);
    }
}

/**
 * Validation DEVE en masse (deve.php) : valide les saisies cochées de l'activité.
 *
 * Un stage annulé ou non validé (par l'enseignant ou la DEVE) n'est pas validable en masse : il
 * doit d'abord être réinitialisé, ou validé un par un après examen. Un stage déjà validé par la
 * DEVE est laissé tel quel : sa durée retenue, son commentaire, l'auteur et la date de sa
 * validation ne sont pas réécrits, même coché dans une liste restée ouverte dans un autre onglet.
 * Un stage annulé ou validé entre l'affichage de la liste et sa soumission est donc écarté plutôt
 * que de faire échouer toute la validation : chaque ligne est verrouillée avant d'en relire le
 * statut. Comme en validation unitaire, les jours effectivement cochés priment sur la durée
 * déclarée.
 *
 * @param stdClass $stage
 * @param int[] $entryids Saisies cochées ; celles d'une autre activité sont ignorées.
 * @param int $deveuserid
 * @return int Nombre de saisies validées par cet appel (les stages déjà validés n'y comptent pas).
 */
function stage_bulk_validate_entries(stdClass $stage, array $entryids, $deveuserid) {
    global $DB;

    $transaction = $DB->start_delegated_transaction();
    $validated = 0;
    foreach (array_unique(array_map('intval', $entryids)) as $entryid) {
        // Ligne verrouillée jusqu'à la fin de la transaction : une validation unitaire simultanée
        // ne peut pas passer entre la lecture du statut et l'écriture.
        $entry = $DB->get_record('stage_entry', ['id' => $entryid, 'stageid' => $stage->id]) ?: null;
        if ($entry) {
            stage_lock_entry_row($entry->id);
            $entry = $DB->get_record('stage_entry', ['id' => $entryid, 'stageid' => $stage->id]);
        }
        if (
            !$entry || (int) $entry->status < STAGE_STATUS_ENREGISTRE
                || (int) $entry->status === STAGE_STATUS_VALIDE_DEVE
        ) {
            continue;
        }
        $workdays = count(stage_get_entry_workdays($entry->id));
        stage_apply_deve_validation($entry, $deveuserid, $workdays ?: (int) $entry->declaredduration, '');
        $validated++;
    }
    $transaction->allow_commit();
    return $validated;
}

/**
 * Marque une saisie de stage comme non validée par l'enseignant référent, à la place de la
 * valider. Comme pour une évaluation normale, la saisie n'est alors plus modifiable par
 * l'étudiant ni par l'enseignant : seule la DEVE peut la réinitialiser (stage_reset_entry).
 *
 * @param stdClass $entry
 * @param int $teacherid
 * @param string $comment Motif de non-validation.
 * @param int[]|null $fromstatuses Statuts depuis lesquels l'étape est permise, relus au moment de
 *        l'écriture (voir stage_update_entry_if()) ; null pour écrire sans condition.
 * @return bool False si la saisie n'était plus dans l'un de ces statuts : rien n'a été écrit.
 */
function stage_reject_by_teacher(stdClass $entry, $teacherid, $comment, ?array $fromstatuses = null) {
    global $DB;

    if (trim((string) $comment) === '') {
        throw new moodle_exception('errorrejectreasonrequired', 'mod_stage');
    }
    $entry->teacherid = $teacherid;
    $entry->teachereval = $comment;
    $entry->teachertime = time();
    $entry->status = STAGE_STATUS_NON_VALIDE;
    $entry->timemodified = time();
    if ($fromstatuses === null) {
        stage_update_entry_fields($entry, ['teacherid', 'teachereval', 'teachertime', 'status', 'timemodified']);
    } else {
        [$insql, $inparams] = $DB->get_in_or_equal($fromstatuses, SQL_PARAMS_NAMED, 'from');
        $fields = ['teacherid', 'teachereval', 'teachertime', 'status', 'timemodified'];
        if (!stage_update_entry_if($entry, $fields, "status $insql", $inparams)) {
            return false;
        }
    }
    stage_trigger_entry_event(\mod_stage\event\entry_rejected::class, $entry->id, ['role' => 'teacher']);
    return true;
}

/**
 * Marque une saisie de stage comme non validée par la DEVE, à la place de la valider.
 *
 * @param stdClass $entry
 * @param int $deveuserid
 * @param string $comment Motif de non-validation.
 * @return void
 */
function stage_reject_by_deve(stdClass $entry, $deveuserid, $comment) {
    global $DB;

    if (trim((string) $comment) === '') {
        throw new moodle_exception('errorrejectreasonrequired', 'mod_stage');
    }
    // Comme pour la validation : un stage annulé doit d'abord être réinitialisé.
    $status = $DB->get_field('stage_entry', 'status', ['id' => $entry->id], MUST_EXIST);
    if ((int) $status === STAGE_STATUS_ANNULE) {
        throw new moodle_exception('errorvalidatecancelled', 'mod_stage');
    }
    $entry->deveuserid = $deveuserid;
    $entry->devecomment = $comment;
    $entry->devetime = time();
    $entry->status = STAGE_STATUS_NON_VALIDE;
    $entry->timemodified = time();
    // Écriture conditionnelle, commentaire et événement ensemble : voir
    // stage_update_entry_unless_cancelled().
    $transaction = $DB->start_delegated_transaction();
    try {
        if (!stage_update_entry_unless_cancelled($entry, ['deveuserid', 'devetime', 'status', 'timemodified'])) {
            throw new moodle_exception('errorvalidatecancelled', 'mod_stage');
        }
        stage_update_entry_fields($entry, ['devecomment']);
        stage_trigger_entry_event(\mod_stage\event\entry_rejected::class, $entry->id, ['role' => 'deve']);
        $transaction->allow_commit();
    } catch (Throwable $e) {
        $transaction->rollback($e);
    }
}

/**
 * Types d'action attendus de la DEVE sur un stage, dans l'ordre du circuit : relancer une
 * convention qui n'est pas encore entre ses mains alors que le stage approche, générer la
 * convention demandée, la marquer signée, débloquer l'évaluation du maître de stage dont
 * l'invitation automatique a échoué, puis valider le stage.
 *
 * @return array clé => libellé
 */
function stage_deve_action_types() {
    $types = [];
    foreach (['conventionchase', 'conventionreview', 'conventionsign', 'tutorrequestfailed', 'validate'] as $key) {
        $types[$key] = get_string('deveaction_' . $key, 'mod_stage');
    }
    return $types;
}

/**
 * Actions qu'un stage attend de la DEVE (voir stage_deve_action_types()).
 *
 * Mêmes règles que les boutons d'action principale de stage_render_entry_management_actions() et
 * de conventions.php : convention demandée (à générer) ou éditée (à marquer signée), stage évalué
 * par l'enseignant référent (à valider). S'y ajoute l'invitation du maître de stage en échec, que
 * seule la DEVE peut relancer à la main (voir stage_get_entries_needing_tutor_request()), et la
 * convention non signée d'un stage imminent (voir stage_entry_has_convention_alert()) qui attend
 * encore l'étudiant ou l'enseignant : la DEVE doit alors les relancer. Un stage annulé n'attend
 * plus rien.
 *
 * @param stdClass $stage
 * @param stdClass $entry
 * @param stdClass|null $theme Thématique du stage.
 * @return string[] Clés de stage_deve_action_types(), dans le même ordre.
 */
function stage_get_deve_entry_actions(stdClass $stage, stdClass $entry, ?stdClass $theme) {
    $status = (int) $entry->status;
    if ($status === STAGE_STATUS_ANNULE) {
        return [];
    }
    $conventionstatus = (int) $entry->conventionstatus;

    $actions = [];
    if ($conventionstatus === STAGE_CONVENTION_REQUESTED) {
        $actions[] = 'conventionreview';
    } else if ($conventionstatus === STAGE_CONVENTION_EDITED) {
        $actions[] = 'conventionsign';
    } else if (stage_entry_has_convention_alert($entry)) {
        $actions[] = 'conventionchase';
    }
    if (
        $status >= STAGE_STATUS_ENREGISTRE && $status < STAGE_STATUS_VALIDE_DEVE
        && !empty($entry->tutorrequestfailtime) && empty($entry->tutortime) && empty($entry->tutorbypassed)
        && stage_tutor_evaluation_enabled($stage, $theme)
    ) {
        $actions[] = 'tutorrequestfailed';
    }
    if ($status === STAGE_STATUS_EVAL_ENSEIGNANT) {
        $actions[] = 'validate';
    }
    return $actions;
}

/**
 * Stages de l'activité qui attendent une action de la DEVE (page deve_actions.php).
 *
 * Les candidats sont présélectionnés en SQL sur les statuts concernés, puis retenus d'après
 * stage_get_deve_entry_actions(), qui fait foi. Chaque saisie renvoyée porte ses actions dans
 * $entry->deveactions.
 *
 * @param stdClass $stage
 * @param string $search Recherche sur le nom de l'étudiant.
 * @param int $themeid Thématique, 0 pour toutes.
 * @param string $action Type d'action (clé de stage_deve_action_types()), vide pour tous.
 * @return array Saisies indexées par identifiant, triées de la plus ancienne mise à jour à la
 *               plus récente.
 */
function stage_get_deve_action_entries(stdClass $stage, $search = '', $themeid = 0, $action = '') {
    global $DB;

    $params = [
        'stageid' => $stage->id, 'cancelled' => STAGE_STATUS_ANNULE,
        'requested' => STAGE_CONVENTION_REQUESTED, 'edited' => STAGE_CONVENTION_EDITED,
        'evalteacher' => STAGE_STATUS_EVAL_ENSEIGNANT, 'registered' => STAGE_STATUS_ENREGISTRE,
        'validated' => STAGE_STATUS_VALIDE_DEVE, 'alertuntil' => stage_convention_alert_until(),
        'alertregistered' => STAGE_STATUS_ENREGISTRE, 'alertvalidated' => STAGE_STATUS_VALIDE_DEVE,
        'alerttoday' => usergetmidnight(time()), 'signed' => STAGE_CONVENTION_SIGNED,
        'signvet' => STAGE_CONVENTION_STAGEVET, 'exempt' => STAGE_CONVENTION_EXEMPT,
    ];
    $where = [
        'e.stageid = :stageid',
        'e.status <> :cancelled',
        '(e.conventionstatus IN (:requested, :edited) OR e.status = :evalteacher'
            . ' OR (e.tutorrequestfailtime > 0 AND (e.tutortime IS NULL OR e.tutortime = 0) AND e.tutorbypassed = 0'
            . ' AND e.status >= :registered AND e.status < :validated)'
            . ' OR (e.datestart > 0 AND e.datestart <= :alertuntil AND e.conventionstatus NOT IN (:signed, :signvet, :exempt)'
            . ' AND e.status >= :alertregistered AND e.status < :alertvalidated'
            . ' AND (e.dateend IS NULL OR e.dateend = 0 OR e.dateend >= :alerttoday)))',
    ];
    if ($themeid) {
        $where[] = 'e.themeid = :themeid';
        $params['themeid'] = (int) $themeid;
    }
    if ($search !== '') {
        $fullname = $DB->sql_concat('u.firstname', "' '", 'u.lastname');
        $where[] = $DB->sql_like($fullname, ':search', false, false);
        $params['search'] = '%' . $DB->sql_like_escape($search) . '%';
    }

    $entries = $DB->get_records_sql(
        "SELECT e.*
           FROM {stage_entry} e
           JOIN {user} u ON u.id = e.userid
          WHERE " . implode(' AND ', $where) . "
       ORDER BY e.timemodified ASC, e.id ASC",
        $params
    );

    $themes = stage_get_themes($stage->id);
    $result = [];
    foreach ($entries as $entry) {
        $actions = stage_get_deve_entry_actions($stage, $entry, $themes[$entry->themeid] ?? null);
        if (empty($actions) || ($action !== '' && !in_array($action, $actions, true))) {
            continue;
        }
        $entry->deveactions = $actions;
        $entry->conventionalert = stage_entry_has_convention_alert($entry);
        $entry->priority = stage_entry_action_priority($entry);
        $result[$entry->id] = $entry;
    }
    return $result;
}

/**
 * Dernier instant de la fenêtre d'alerte des conventions non signées : fin du jour situé
 * STAGE_CONVENTION_ALERT_DAYS jours plus tard, pour qu'un stage qui commence dans 7 jours soit
 * signalé quelle que soit l'heure de consultation (même règle que la relance par courriel, voir
 * stage_get_entries_needing_convention_reminder()).
 *
 * @param int|null $now Instant de référence, maintenant par défaut.
 * @return int
 */
function stage_convention_alert_until($now = null) {
    $now = $now ?? time();
    return usergetmidnight($now) + (STAGE_CONVENTION_ALERT_DAYS + 1) * DAYSECS - 1;
}

/**
 * Indique si un stage doit être signalé en alerte : il commence dans moins d'une semaine (voir
 * STAGE_CONVENTION_ALERT_DAYS), ou a déjà commencé sans être terminé (jamais un stage passé, ni un
 * stage commencé dont la date de fin est inconnue), alors que sa convention
 * n'est ni signée ni dispensée. Seuls les stages encore dans le circuit (ni annulés, ni non
 * validés, ni validés par la DEVE) sont concernés.
 *
 * @param stdClass $entry
 * @param int|null $now Instant de référence, maintenant par défaut.
 * @return bool
 */
function stage_entry_has_convention_alert(stdClass $entry, $now = null) {
    $now = $now ?? time();
    $status = (int) $entry->status;
    if ($status < STAGE_STATUS_ENREGISTRE || $status >= STAGE_STATUS_VALIDE_DEVE) {
        return false;
    }
    if (stage_convention_is_signed($entry->conventionstatus) || empty($entry->datestart)) {
        return false;
    }
    if ((int) $entry->datestart > stage_convention_alert_until($now)) {
        return false;
    }
    // Un stage terminé n'a plus de signature à attendre avant son début : l'alerte n'aurait plus
    // d'objet (la suite du circuit, bloquée sans convention, reste dans les actions à mener). Sans
    // date de fin (stages importés notamment), rien ne dit que le stage est encore en cours : il
    // n'est signalé que tant qu'il n'a pas commencé.
    $today = usergetmidnight($now);
    if (empty($entry->dateend)) {
        return (int) $entry->datestart >= $today;
    }
    return (int) $entry->dateend >= $today;
}

/**
 * Priorité d'un stage dans les listes d'actions à mener : urgent si sa convention n'est pas signée
 * à l'approche du stage (voir stage_entry_has_convention_alert()), proche s'il commence dans les
 * STAGE_ACTION_SOON_DAYS jours, normal sinon.
 *
 * @param stdClass $entry
 * @param int|null $now Instant de référence, maintenant par défaut.
 * @return int Une des constantes STAGE_ACTION_PRIORITY_*.
 */
function stage_entry_action_priority(stdClass $entry, $now = null) {
    $now = $now ?? time();
    if (stage_entry_has_convention_alert($entry, $now)) {
        return STAGE_ACTION_PRIORITY_URGENT;
    }
    $today = usergetmidnight($now);
    if (
        !empty($entry->datestart) && (int) $entry->datestart >= $today
            && (int) $entry->datestart < $today + (STAGE_ACTION_SOON_DAYS + 1) * DAYSECS
    ) {
        return STAGE_ACTION_PRIORITY_SOON;
    }
    return STAGE_ACTION_PRIORITY_NORMAL;
}

/**
 * Ordre des listes d'actions à mener : par priorité (voir stage_entry_action_priority()), puis
 * par date de début (le stage le plus proche, ou le plus ancien parmi ceux déjà commencés, en
 * premier ; sans date en dernier), puis du stage en attente depuis le plus longtemps au plus
 * récent.
 *
 * @param stdClass $a Saisie portant sa priorité dans ->priority.
 * @param stdClass $b Idem.
 * @return int
 */
function stage_compare_action_entries(stdClass $a, stdClass $b) {
    $startkey = fn($entry) => empty($entry->datestart) ? PHP_INT_MAX : (int) $entry->datestart;
    return ((int) $a->priority <=> (int) $b->priority)
        ?: ($startkey($a) <=> $startkey($b))
        ?: ((int) $a->timemodified <=> (int) $b->timemodified)
        ?: ((int) $a->id <=> (int) $b->id);
}

/**
 * Libellé d'une priorité d'action (voir stage_entry_action_priority()).
 *
 * @param int $priority
 * @return string
 */
function stage_action_priority_label($priority) {
    $keys = [
        STAGE_ACTION_PRIORITY_URGENT => 'actionpriority_urgent',
        STAGE_ACTION_PRIORITY_SOON => 'actionpriority_soon',
        STAGE_ACTION_PRIORITY_NORMAL => 'actionpriority_normal',
    ];
    return get_string($keys[(int) $priority] ?? $keys[STAGE_ACTION_PRIORITY_NORMAL], 'mod_stage');
}

/**
 * Badge d'une priorité d'action, complété du délai avant le début du stage quand il approche.
 *
 * @param stdClass $entry Saisie portant sa priorité dans ->priority.
 * @param int|null $now Instant de référence, maintenant par défaut.
 * @return string HTML
 */
function stage_render_action_priority(stdClass $entry, $now = null) {
    $classes = [
        STAGE_ACTION_PRIORITY_URGENT => 'badge-danger',
        STAGE_ACTION_PRIORITY_SOON => 'badge-warning',
        STAGE_ACTION_PRIORITY_NORMAL => 'badge-secondary',
    ];
    $priority = (int) $entry->priority;
    $html = html_writer::span(
        stage_action_priority_label($priority),
        'badge ' . ($classes[$priority] ?? $classes[STAGE_ACTION_PRIORITY_NORMAL])
    );
    if ($priority !== STAGE_ACTION_PRIORITY_NORMAL) {
        $html .= html_writer::div(stage_entry_start_delay_label($entry, $now), 'small text-muted');
    }
    return $html;
}

/**
 * Délai avant le début d'un stage, en clair : « déjà commencé », « aujourd'hui », « demain » ou
 * « dans N jours ».
 *
 * @param stdClass $entry
 * @param int|null $now Instant de référence, maintenant par défaut.
 * @return string Vide si le stage n'a pas de date de début.
 */
function stage_entry_start_delay_label(stdClass $entry, $now = null) {
    if (empty($entry->datestart)) {
        return '';
    }
    $now = $now ?? time();
    $days = (int) round((usergetmidnight((int) $entry->datestart) - usergetmidnight($now)) / DAYSECS);
    if ($days < 0) {
        return get_string('startdelay_started', 'mod_stage');
    }
    if ($days === 0) {
        return get_string('startdelay_today', 'mod_stage');
    }
    if ($days === 1) {
        return get_string('startdelay_tomorrow', 'mod_stage');
    }
    return get_string('startdelay_days', 'mod_stage', $days);
}

/**
 * Toutes les actions qu'un stage attend encore, quel qu'en soit l'acteur : l'étudiant (demande de
 * convention, auto-évaluation), l'enseignant (validation de la demande de convention, évaluation)
 * et la DEVE (voir stage_get_deve_entry_actions()). Sert à la page de synthèse des enseignants
 * référents, qui montre où en est chacun de leurs étudiants.
 *
 * @param stdClass $stage
 * @param stdClass $entry
 * @param stdClass|null $theme Thématique du stage.
 * @param int|null $now Instant de référence, maintenant par défaut.
 * @return array Liste de ['key' => string, 'actor' => 'student'|'teacher'|'deve'], dans l'ordre du circuit.
 */
function stage_get_entry_pending_actions(stdClass $stage, stdClass $entry, ?stdClass $theme, $now = null) {
    $now = $now ?? time();
    $status = (int) $entry->status;
    if ($status < STAGE_STATUS_ENREGISTRE || $status >= STAGE_STATUS_VALIDE_DEVE) {
        return [];
    }
    $conventionstatus = (int) $entry->conventionstatus;
    $ended = !empty($entry->dateend) && (int) $entry->dateend < usergetmidnight($now);

    $actions = [];
    // Une demande de convention n'a plus de sens pour un stage terminé : la DEVE régularise.
    if (in_array($conventionstatus, [STAGE_CONVENTION_NONE, STAGE_CONVENTION_REJECTED], true) && !$ended) {
        $actions[] = ['key' => 'conventionrequest', 'actor' => 'student'];
    }
    if ($conventionstatus === STAGE_CONVENTION_TEACHERPENDING) {
        $actions[] = ['key' => 'conventionvalidate', 'actor' => 'teacher'];
    }
    foreach (stage_get_deve_entry_actions($stage, $entry, $theme) as $key) {
        // La relance DEVE double la demande de l'étudiant ou la validation de l'enseignant déjà
        // listées : dans la vue de tous les acteurs, elle n'apporterait rien.
        if ($key === 'conventionchase' || $key === 'validate') {
            continue;
        }
        $actions[] = ['key' => $key, 'actor' => 'deve'];
    }
    if (
        $status === STAGE_STATUS_ENREGISTRE && stage_convention_is_signed($conventionstatus)
            && !stage_entry_not_started_yet($entry)
    ) {
        $actions[] = ['key' => 'selfeval', 'actor' => 'student'];
    }
    if ($status === STAGE_STATUS_EVAL_ETUDIANT) {
        $actions[] = ['key' => 'teachereval', 'actor' => 'teacher'];
    }
    if ($status === STAGE_STATUS_EVAL_ENSEIGNANT) {
        $actions[] = ['key' => 'validate', 'actor' => 'deve'];
    }
    return $actions;
}

/**
 * Libellé d'une action attendue (voir stage_get_entry_pending_actions()).
 *
 * @param string $key
 * @return string
 */
function stage_pending_action_label($key) {
    if (in_array($key, ['conventionrequest', 'conventionvalidate', 'selfeval', 'teachereval'], true)) {
        return get_string('pendingaction_' . $key, 'mod_stage');
    }
    return get_string('deveaction_' . $key, 'mod_stage');
}

/**
 * Réinitialise une saisie de stage à son état initial (à faire auto-évaluer), pour permettre à
 * l'étudiant et à l'enseignant référent de la modifier à nouveau. Action réservée à la DEVE :
 * l'auto-évaluation et l'évaluation enseignant ne sont pas modifiables une fois soumises, sauf
 * après ce type de réinitialisation.
 *
 * La décision de la DEVE (validation ou non-validation, son auteur, sa date, son commentaire et
 * la durée retenue) est annulée avec elle : la saisie ne doit plus apparaître comme validée, ni
 * dans la fiche du stage ni dans les exports.
 *
 * @param stdClass $entry
 * @return void
 */
function stage_reset_entry(stdClass $entry) {
    global $DB;

    if ((int) $entry->status === STAGE_STATUS_ANNULE) {
        // Un stage annulé puis rouvert repart d'un nouveau circuit : sa première invitation n'est
        // pas une relance, la tâche planifiée peut de nouveau la tenter une fois.
        $entry->tutortoken = null;
        $entry->tutorrequesttime = 0;
        $entry->tutorrequestfailtime = 0;
    }
    $entry->status = STAGE_STATUS_ENREGISTRE;
    $entry->tutorbypassed = 0;
    $entry->deveuserid = null;
    $entry->devecomment = null;
    $entry->devetime = null;
    $entry->retainedduration = 0;
    // L'avis de l'enseignant référent (évaluation ou motif de refus) appartient au circuit annulé :
    // conservé, il s'affichait comme une évaluation en cours sur un stage redevenu « Enregistré »,
    // puis devant la DEVE dès la nouvelle auto-évaluation.
    $entry->teacherid = null;
    $entry->teachereval = null;
    $entry->teachertime = null;
    $entry->timemodified = time();
    // L'avis effacé et ses réponses partent ensemble : une réinitialisation interrompue entre les
    // deux laissait les réponses de l'ancien circuit affichées sur un stage redevenu « Enregistré ».
    $transaction = $DB->start_delegated_transaction();
    stage_update_entry_fields($entry, [
        'tutortoken', 'tutorrequesttime', 'tutorrequestfailtime', 'status', 'tutorbypassed',
        'deveuserid', 'devecomment', 'devetime', 'retainedduration', 'teacherid', 'teachereval', 'teachertime',
        'timemodified',
    ]);
    // Les réponses de l'enseignant au questionnaire suivent son avis.
    $DB->delete_records_select(
        'stage_answer',
        "entryid = :entryid AND questionid IN (SELECT id FROM {stage_question} WHERE evaltype = :evaltype)",
        ['entryid' => $entry->id, 'evaltype' => 'teacher']
    );
    $transaction->allow_commit();
    stage_trigger_entry_event(\mod_stage\event\entry_reset::class, $entry->id);
}

/**
 * Annule un stage, à tout moment et quel que soit son statut actuel (la DEVE reste seule
 * décisionnaire). Les données de la saisie sont conservées et le lien d'accès du tuteur est
 * révoqué. Le statut passe à "Annulé", avec un commentaire obligatoire expliquant le motif.
 *
 * @param stdClass $entry
 * @param int $byuserid
 * @param string $comment
 * @return bool False si le stage était déjà annulé (par un autre membre de la DEVE, en même
 *         temps) : rien n'a été écrit.
 */
function stage_cancel_entry(stdClass $entry, $byuserid, $comment) {
    global $DB;

    $entry->status = STAGE_STATUS_ANNULE;
    $entry->tutortoken = null;
    $entry->tutorrequesttime = 0;
    $entry->tutorrequestfailtime = 0;
    $entry->cancelledby = $byuserid;
    $entry->canceltime = time();
    $entry->cancelcomment = $comment;
    $entry->timemodified = time();
    // Une seule annulation : une seconde, envoyée en même temps par un autre membre de la DEVE,
    // n'écrase ni l'auteur ni le motif de la première.
    $fields = [
        'status', 'tutortoken', 'tutorrequesttime', 'tutorrequestfailtime', 'cancelledby', 'canceltime', 'cancelcomment',
        'timemodified',
    ];
    if (!stage_update_entry_if($entry, $fields, 'status <> :cancelled', ['cancelled' => STAGE_STATUS_ANNULE])) {
        return false;
    }
    // Un stage annulé ne poursuit pas le circuit de sa convention : la demande de signature
    // électronique en cours est annulée avec lui.
    \mod_stage\local\signvet\manager::cancel_for_entries([(int) $entry->id]);
    stage_trigger_entry_event(\mod_stage\event\entry_cancelled::class, $entry->id);
    return true;
}

/**
 * Liste les enseignants référents attribués à un étudiant pour un stage donné.
 *
 * @param int $stageid
 * @param int $studentid
 * @return array Enregistrements user, indexés par id.
 */
function stage_get_student_teachers($stageid, $studentid) {
    global $DB;

    $sql = "SELECT u.*
              FROM {stage_entry_teacher} et
              JOIN {user} u ON u.id = et.teacherid
             WHERE et.stageid = :stageid AND et.studentid = :studentid";
    return $DB->get_records_sql($sql, ['stageid' => $stageid, 'studentid' => $studentid]);
}

/**
 * Enseignants référents de tous les étudiants d'une activité, en une requête : pour les
 * traitements de toute une promotion (export), où stage_get_student_teachers() coûterait une
 * requête par étudiant.
 *
 * @param int $stageid
 * @return array studentid => [teacherid => user (champs de nom)]
 */
function stage_get_stage_student_teachers($stageid) {
    global $DB;

    $userfields = 'u.' . implode(', u.', \core_user\fields::get_name_fields());
    $records = $DB->get_recordset_sql(
        "SELECT et.id AS assignmentid, et.studentid, u.id, $userfields
           FROM {stage_entry_teacher} et
           JOIN {user} u ON u.id = et.teacherid
          WHERE et.stageid = :stageid
       ORDER BY et.studentid ASC, u.lastname ASC, u.firstname ASC",
        ['stageid' => $stageid]
    );
    $teachers = [];
    foreach ($records as $record) {
        $studentid = (int) $record->studentid;
        unset($record->assignmentid, $record->studentid);
        $teachers[$studentid][(int) $record->id] = $record;
    }
    $records->close();

    return $teachers;
}

/**
 * Fragment SQL « IN (sous-requête) » désignant toutes les saisies d'une activité, à utiliser à la
 * place d'une liste IN de leurs identifiants : une promotion entière dépasse la limite de
 * paramètres de MSSQL (2 100) et de liste d'Oracle (1 000), voire celle de PostgreSQL (65 535).
 *
 * @param int $stageid
 * @param string $prefix Préfixe du paramètre nommé, unique dans la requête.
 * @return array [string $insql, array $params], comme $DB->get_in_or_equal() en SQL_PARAMS_NAMED.
 */
function stage_entry_ids_subquery($stageid, $prefix = 'sub') {
    $param = $prefix . 'stageid';
    return ["IN (SELECT id FROM {stage_entry} WHERE stageid = :$param)", [$param => (int) $stageid]];
}

/**
 * Décrit chaque e-mail envoyé par l'activité, personnalisable par la DEVE (voir
 * notifications.php, stage_email_template) : la clé sert d'identifiant stable en base, les
 * chaînes de langue portent le texte par défaut (dans le format {$a->xxx} habituel de Moodle), et
 * "vars" liste les variables disponibles pour la personnalisation, sous la forme {{xxx}} (une
 * syntaxe volontairement différente de celle des chaînes de langue : le texte personnalisé n'est
 * pas une chaîne de langue et ne bénéficie pas de son mécanisme de substitution).
 *
 * @return array emailkey => ['label' => string, 'subjectstring' => string, 'bodystring' => string,
 *               'vars' => string[]]
 */
function stage_get_email_definitions() {
    return [
        'selfeval' => [
            'label' => get_string('emailkeyselfeval', 'mod_stage'),
            'subjectstring' => 'selfevalnotifsubject',
            'bodystring' => 'selfevalnotifbody',
            'vars' => ['student', 'stage', 'url'],
        ],
        'teacherpending' => [
            'label' => get_string('emailkeyteacherpending', 'mod_stage'),
            'subjectstring' => 'conventionteacherpendingnotifsubject',
            'bodystring' => 'conventionteacherpendingnotifbody',
            'vars' => ['stage', 'url'],
        ],
        'studentrejected' => [
            'label' => get_string('emailkeystudentrejected', 'mod_stage'),
            'subjectstring' => 'conventionrejectednotifsubject',
            'bodystring' => 'conventionrejectednotifbody',
            'vars' => ['stage', 'comment', 'url'],
        ],
        'conventionready' => [
            'label' => get_string('emailkeyconventionready', 'mod_stage'),
            'subjectstring' => 'conventionreadynotifsubject',
            'bodystring' => 'conventionreadynotifbody',
            'vars' => ['student', 'stage', 'theme', 'url'],
        ],
        'signerrelaunched' => [
            'label' => get_string('emailkeysignerrelaunched', 'mod_stage'),
            'subjectstring' => 'signerrelaunchednotifsubject',
            'bodystring' => 'signerrelaunchednotifbody',
            'vars' => ['student', 'stage', 'theme', 'signer', 'url'],
        ],
        'tutorrequest' => [
            'label' => get_string('emailkeytutorrequest', 'mod_stage'),
            'subjectstring' => 'tutorevalnotifsubject',
            'bodystring' => 'tutorevalnotifbody',
            'vars' => ['student', 'stage', 'url'],
        ],
        'teacherevalrequest' => [
            'label' => get_string('emailkeyteacherevalrequest', 'mod_stage'),
            'subjectstring' => 'teacherevalrequestnotifsubject',
            'bodystring' => 'teacherevalrequestnotifbody',
            'vars' => ['student', 'stage', 'theme', 'url'],
        ],
        'conventionreminder' => [
            'label' => get_string('emailkeyconventionreminder', 'mod_stage'),
            'subjectstring' => 'conventionremindernotifsubject',
            'bodystring' => 'conventionremindernotifbody',
            'vars' => ['student', 'stage', 'theme', 'datestart', 'days', 'situation', 'url'],
        ],
        'placementresult' => [
            'label' => get_string('emailkeyplacementresult', 'mod_stage'),
            'subjectstring' => 'placementresultnotifsubject',
            'bodystring' => 'placementresultnotifbody',
            'vars' => ['student', 'stage', 'theme', 'result', 'url'],
        ],
        'placementreminder' => [
            'label' => get_string('emailkeyplacementreminder', 'mod_stage'),
            'subjectstring' => 'placementremindernotifsubject',
            'bodystring' => 'placementremindernotifbody',
            'vars' => ['student', 'stage', 'theme', 'deadline', 'url'],
        ],
    ];
}

/**
 * Retourne la personnalisation éventuelle (sujet/corps) d'un e-mail pour un stage donné, ou null
 * si la DEVE n'a rien personnalisé (ou a vidé les deux champs, ce qui revient à revenir au texte
 * par défaut).
 *
 * @param int $stageid
 * @param string $emailkey
 * @return stdClass|null {subject, body}, l'un ou l'autre pouvant être vide pour ne personnaliser
 *                       que l'autre.
 */
function stage_get_custom_email_template($stageid, $emailkey) {
    global $DB;

    return $DB->get_record('stage_email_template', ['stageid' => $stageid, 'emailkey' => $emailkey]) ?: null;
}

/**
 * Enregistre (ou efface, si les deux champs sont vides) la personnalisation d'un e-mail pour un
 * stage donné.
 *
 * @param int $stageid
 * @param string $emailkey
 * @param string $subject
 * @param string $body
 * @return void
 */
function stage_save_email_template($stageid, $emailkey, $subject, $body) {
    global $DB;

    $existing = $DB->get_record('stage_email_template', ['stageid' => $stageid, 'emailkey' => $emailkey]);
    if (trim($subject) === '' && trim($body) === '') {
        if ($existing) {
            $DB->delete_records('stage_email_template', ['id' => $existing->id]);
        }
        return;
    }

    if ($existing) {
        $existing->subject = $subject;
        $existing->body = $body;
        $existing->timemodified = time();
        $DB->update_record('stage_email_template', $existing);
    } else {
        $DB->insert_record('stage_email_template', (object) [
            'stageid' => $stageid,
            'emailkey' => $emailkey,
            'subject' => $subject,
            'body' => $body,
            'timemodified' => time(),
        ]);
    }
}

/**
 * Remplace dans un texte personnalisé les jetons {{cle}} par les valeurs fournies. Utilisée
 * uniquement pour un texte personnalisé par la DEVE (notifications.php) : le texte par défaut,
 * lui, est une chaîne de langue et passe par le mécanisme habituel de get_string().
 *
 * @param string $text
 * @param array $vars cle => valeur
 * @return string
 */
function stage_render_email_placeholders($text, array $vars) {
    $search = [];
    $replace = [];
    foreach ($vars as $key => $value) {
        $search[] = '{{' . $key . '}}';
        $replace[] = (string) $value;
    }
    return str_replace($search, $replace, $text);
}

/**
 * Résout le sujet et le corps d'un e-mail de l'activité : le texte personnalisé par la DEVE s'il
 * existe (voir stage_get_custom_email_template()), sinon le texte par défaut (chaîne de langue).
 *
 * @param int $stageid
 * @param string $emailkey Voir stage_get_email_definitions().
 * @param array $vars Valeurs des variables listées dans la définition de cet e-mail (voir
 *                    stage_get_email_definitions()['vars']), utilisées à la fois pour le texte
 *                    par défaut ({$a->xxx}) et pour un texte personnalisé ({{xxx}}).
 * @param string|null $lang Langue à utiliser pour le texte par défaut ('fr', 'en', ...), en
 *                    priorité sur la langue courante de la session. N'a d'effet que sur le texte
 *                    par défaut : un texte personnalisé par la DEVE reste tel quel, quelle que
 *                    soit la langue.
 * @return stdClass {subject, body}
 */
function stage_resolve_email_text($stageid, $emailkey, array $vars, $lang = null) {
    $definitions = stage_get_email_definitions();
    $definition = $definitions[$emailkey];
    $custom = stage_get_custom_email_template($stageid, $emailkey);

    if ($custom && trim((string) $custom->subject) !== '') {
        $subject = stage_render_email_placeholders($custom->subject, $vars);
    } else {
        // Les sujets par défaut existants n'utilisent qu'une seule variable (le nom du stage),
        // passée directement plutôt qu'en objet : on respecte ce format pour ne pas retoucher
        // ces chaînes de langue.
        $subject = get_string_manager()->get_string($definition['subjectstring'], 'mod_stage', $vars['stage'] ?? null, $lang);
    }

    if ($custom && trim((string) $custom->body) !== '') {
        $body = stage_render_email_placeholders($custom->body, $vars);
    } else {
        $body = get_string_manager()->get_string($definition['bodystring'], 'mod_stage', (object) $vars, $lang);
    }

    return (object) ['subject' => $subject, 'body' => $body];
}

/**
 * Envoie un e-mail aux enseignants référents d'un étudiant lorsque celui-ci vient de
 * s'auto-évaluer, pour qu'ils sachent qu'une saisie attend leur évaluation.
 *
 * @param stdClass $stage
 * @param stdClass $cm Course module.
 * @param stdClass $entry
 * @param stdClass $student
 * @return void
 */
function stage_notify_teachers_selfeval(stdClass $stage, stdClass $cm, stdClass $entry, stdClass $student) {
    $teachers = stage_get_student_teachers($stage->id, $entry->userid);
    if (empty($teachers)) {
        return;
    }

    $url = new moodle_url('/mod/stage/teacher.php', ['id' => $cm->id, 'entryid' => $entry->id]);
    $vars = [
        'student' => fullname($student),
        'stage' => stage_plain_string($stage->name),
        'url' => $url->out(false),
    ];
    $noreply = core_user::get_noreply_user();

    // Chaque destinataire reçoit le texte par défaut dans sa propre langue, pas dans celle de
    // l'utilisateur ou du cron qui déclenche l'envoi.
    foreach ($teachers as $teacher) {
        $text = stage_resolve_email_text($stage->id, 'selfeval', $vars, $teacher->lang ?: null);
        email_to_user($teacher, $noreply, $text->subject, $text->body);
    }
}

/**
 * Demande aux enseignants référents d'un étudiant d'évaluer un stage dont l'évaluation par
 * l'étudiant et celle du maître de stage sont toutes deux disponibles (cas d'un stage importé de
 * StageVet, dont les deux évaluations arrivent par le fichier d'import plutôt que par les
 * formulaires de l'activité).
 *
 * @param stdClass $stage
 * @param stdClass $cm Course module.
 * @param stdClass $entry
 * @param stdClass $student
 * @return int Nombre d'enseignants sollicités (0 si l'étudiant n'a aucun référent).
 */
function stage_notify_teachers_eval_request(stdClass $stage, stdClass $cm, stdClass $entry, stdClass $student) {
    global $DB;

    $teachers = stage_get_student_teachers($stage->id, $entry->userid);
    if (empty($teachers)) {
        return 0;
    }

    $themename = (string) $DB->get_field('stage_theme', 'name', ['id' => $entry->themeid]);
    $url = new moodle_url('/mod/stage/teacher.php', ['id' => $cm->id, 'entryid' => $entry->id]);
    $vars = [
        'student' => fullname($student),
        'stage' => stage_plain_string($stage->name),
        'theme' => stage_plain_string($themename),
        'url' => $url->out(false),
    ];
    $noreply = core_user::get_noreply_user();

    // Chaque destinataire reçoit le texte par défaut dans sa propre langue, pas dans celle de
    // l'utilisateur ou du cron qui déclenche l'envoi.
    foreach ($teachers as $teacher) {
        $text = stage_resolve_email_text($stage->id, 'teacherevalrequest', $vars, $teacher->lang ?: null);
        email_to_user($teacher, $noreply, $text->subject, $text->body);
    }
    return count($teachers);
}

/**
 * Découpe un texte d'évaluation libre (tel que l'exporte StageVet, une information par ligne) en
 * blocs exploitables pour l'affichage : rubriques, notes sur 5, champs « libellé : valeur »,
 * commentaires et texte libre. L'analyse est volontairement tolérante (espaces, virgule
 * décimale, « 4 / 5 », deux-points précédé ou non d'une espace) et ne devine rien : une note
 * « Non renseigné » reste une absence de note, jamais un zéro.
 *
 * @param string $text
 * @return array Liste de blocs ['type' => heading|rating|field|comment|text, ...] :
 *               heading {text} ; rating {label, score (float|null), overall (bool)} ;
 *               field {label, value} ; comment {label, text} ; text {text}.
 */
function stage_parse_evaluation_text($text) {
    $lines = preg_split('/\R/u', trim((string) $text));
    $blocks = [];
    $rating = '/^(.+?)\s*:\s*(\d+(?:[.,]\d+)?)\s*\/\s*5\s*\.?$/u';
    $missing = '/^(.+?)\s*:\s*(non\s+renseign\S*|not\s+(?:provided|filled\S*)|n\/?a)\s*\.?$/iu';
    $commentlabel = '/^(commentaires?|comments?)\s*:?$/iu';

    $isscoreline = function ($line) use ($rating, $missing) {
        return preg_match($rating, $line) || preg_match($missing, $line);
    };
    // Une ligne courte, sans deux-points ni ponctuation finale, suivie d'une note : c'est un
    // intitulé de rubrique (« Savoir-être », « Accueil »).
    $isheading = function ($index) use ($lines, $isscoreline) {
        $line = trim($lines[$index]);
        if ($line === '' || core_text::strlen($line) > 80 || strpos($line, ':') !== false || preg_match('/[.!?]$/u', $line)) {
            return false;
        }
        for ($next = $index + 1; $next < count($lines); $next++) {
            $candidate = trim($lines[$next]);
            if ($candidate !== '') {
                return (bool) $isscoreline($candidate);
            }
        }
        return false;
    };

    $comment = null;
    foreach ($lines as $index => $rawline) {
        $line = trim($rawline);
        $structural = $line !== '' && ($isscoreline($line) || $isheading($index) || preg_match($commentlabel, $line));
        if ($comment !== null && !$structural) {
            if ($line !== '' || $comment['text'] !== '') {
                $comment['text'] .= ($comment['text'] === '' ? '' : "\n") . $line;
            }
            continue;
        }
        if ($comment !== null) {
            $comment['text'] = trim($comment['text']);
            $blocks[] = $comment;
            $comment = null;
        }
        if ($line === '') {
            continue;
        }

        if (preg_match($rating, $line, $m)) {
            $score = (float) str_replace(',', '.', $m[2]);
            $blocks[] = [
                'type' => 'rating',
                'label' => $m[1],
                'score' => ($score >= 0 && $score <= 5) ? $score : null,
                'overall' => (bool) preg_match('/^(avis\s+global|recommandation|overall)/iu', $m[1]),
            ];
        } else if (preg_match($missing, $line, $m)) {
            $blocks[] = [
                'type' => 'rating',
                'label' => $m[1],
                'score' => null,
                'overall' => (bool) preg_match('/^(avis\s+global|recommandation|overall)/iu', $m[1]),
            ];
        } else if (preg_match($commentlabel, $line, $m)) {
            $comment = ['type' => 'comment', 'label' => $m[1], 'text' => ''];
        } else if ($isheading($index)) {
            $blocks[] = ['type' => 'heading', 'text' => $line];
        } else if (preg_match('/^([^:]{1,120}?)\s*:\s+(.+)$/u', $line, $m)) {
            $blocks[] = ['type' => 'field', 'label' => $m[1], 'value' => $m[2]];
        } else {
            $blocks[] = ['type' => 'text', 'text' => $line];
        }
    }
    if ($comment !== null) {
        $comment['text'] = trim($comment['text']);
        $blocks[] = $comment;
    }
    return $blocks;
}

/**
 * Stages déjà enregistrés qui pourraient désigner le même stage qu'une saisie importée, afin
 * qu'un import (StageVet, suivi historique) ne crée pas en silence un second exemplaire d'un stage
 * déjà présent sous une autre forme. Pour le même étudiant :
 * - un stage dont les dates recoupent celles de la saisie, quelle que soit sa thématique (les deux
 *   sources ne nomment pas les thématiques de la même façon) ;
 * - si l'un des deux n'a pas de dates : un stage de la même thématique, de la même année d'étude
 *   lorsque les deux la connaissent.
 * Les stages annulés ne sont retenus que si $includecancelled : un réimport signale alors la ligne
 * qui correspond à un stage annulé (voir stage_duplicate_candidate_description()), que la DEVE
 * choisit de ne pas importer (par défaut) ou d'importer comme nouveau stage. Un stage annulé n'est
 * jamais rouvert par un import.
 *
 * @param int $stageid
 * @param int $userid
 * @param int $themeid
 * @param int|null $start
 * @param int|null $end
 * @param int $studyyear 0 si inconnue.
 * @param array|null $entries Stages de l'étudiant dans l'activité, déjà chargés (import : un
 *                            seul chargement pour tout le fichier), ou null pour les lire en base.
 *                            Champs utiles : id, themeid, studyyear, datestart, dateend, status.
 * @param bool $includecancelled Retenir aussi les stages annulés (imports).
 * @return array id => stage_entry
 */
function stage_find_probable_duplicate_entries(
    $stageid,
    $userid,
    $themeid,
    $start,
    $end,
    $studyyear = 0,
    ?array $entries = null,
    $includecancelled = false
) {
    global $DB;

    $found = [];
    if ($entries === null) {
        $entries = $DB->get_records('stage_entry', ['stageid' => $stageid, 'userid' => $userid], 'datestart, id');
    } else {
        // Même ordre que la lecture en base (datestart, id), les stages sans date en dernier.
        uasort($entries, fn($a, $b) => [empty($a->datestart), (int) $a->datestart, (int) $a->id]
            <=> [empty($b->datestart), (int) $b->datestart, (int) $b->id]);
    }
    foreach ($entries as $entry) {
        if (!$includecancelled && (int) $entry->status === STAGE_STATUS_ANNULE) {
            continue;
        }
        $dated = !empty($entry->datestart) && !empty($entry->dateend);
        if ($dated && !empty($start) && !empty($end)) {
            if (stage_entry_overlaps_dates($entry, $start, $end)) {
                $found[$entry->id] = $entry;
            }
        } else if ((int) $entry->themeid === (int) $themeid) {
            if (empty($studyyear) || empty($entry->studyyear) || (int) $entry->studyyear === (int) $studyyear) {
                $found[$entry->id] = $entry;
            }
        }
    }
    return $found;
}

/**
 * Seule définition du recoupement de période entre un stage existant et une période saisie (voir
 * stage_find_probable_duplicate_entries() et stage_find_overlapping_entries()) : les deux sont
 * datés, et la première date de l'un ne dépasse pas la dernière de l'autre. La période d'un stage
 * est celle de sa saisie (stage_entry.datestart, dateend), de la première à la dernière date de
 * ses plages.
 *
 * @param stdClass $entry Stage existant (datestart, dateend).
 * @param int|null $start Première date de la période saisie.
 * @param int|null $end Dernière date de la période saisie.
 * @return bool
 */
function stage_entry_overlaps_dates(stdClass $entry, $start, $end) {
    if (empty($entry->datestart) || empty($entry->dateend) || empty($start) || empty($end)) {
        return false;
    }
    return (int) $entry->datestart <= (int) $end && (int) $entry->dateend >= (int) $start;
}

/**
 * Autres stages non annulés du même étudiant dans l'activité dont la période recoupe la période
 * saisie, quels que soient leur thématique et leur organisme (un même organisme peut être écrit
 * de deux façons). Sert à demander, avant d'enregistrer, s'il s'agit bien d'un autre stage : saisie
 * de l'étudiant, enregistrement par la DEVE, import CSV.
 *
 * @param int $stageid
 * @param int $userid
 * @param int|null $start Première date de la période saisie.
 * @param int|null $end Dernière date de la période saisie.
 * @param int $excludeentryid Stage à ignorer (modification de ce stage lui-même).
 * @param array|null $entries Stages de l'étudiant déjà chargés, ou null pour les lire en base.
 * @param bool $includecancelled Retenir aussi les stages annulés : un import les signale (une ligne
 *        qui correspond à un stage annulé n'est ni recréée ni écartée en silence), une nouvelle
 *        saisie les ignore.
 * @return array id => stage_entry, par date de début.
 */
function stage_find_overlapping_entries(
    $stageid,
    $userid,
    $start,
    $end,
    $excludeentryid = 0,
    ?array $entries = null,
    $includecancelled = false
) {
    global $DB;

    if (empty($start) || empty($end)) {
        return [];
    }
    if ($entries === null) {
        $entries = $DB->get_records('stage_entry', ['stageid' => $stageid, 'userid' => $userid], 'datestart, id');
    }
    $found = [];
    foreach ($entries as $entry) {
        if ((int) $entry->id === (int) $excludeentryid || (!$includecancelled && (int) $entry->status === STAGE_STATUS_ANNULE)) {
            continue;
        }
        if (stage_entry_overlaps_dates($entry, $start, $end)) {
            $found[$entry->id] = $entry;
        }
    }
    return $found;
}

/**
 * Jeton de la question de recoupement présentée à l'utilisateur : il désigne les stages recoupés
 * qui lui ont été montrés, dans sa session. À l'envoi, la confirmation ne vaut que si le jeton
 * correspond aux stages recoupés à ce moment (relus sous le verrou) : une case cochée sans que la
 * question ait été posée, ou un stage recoupant apparu entre-temps, fait reposer la question.
 *
 * @param array $entries Stages recoupés (id => stage_entry) ; seules les clés comptent.
 * @return string Chaîne vide s'il n'y en a aucun.
 */
function stage_overlap_token(array $entries) {
    if (!$entries) {
        return '';
    }
    $ids = array_map('intval', array_keys($entries));
    sort($ids);
    return sha1('mod_stage-overlap|' . sesskey() . '|' . implode(',', $ids));
}

/**
 * Vrai si l'enregistrement d'une période peut se faire : aucun stage ne la recoupe, ou
 * l'utilisateur a confirmé la question portant sur exactement ces stages (voir
 * stage_overlap_token()).
 *
 * @param array $entries Stages recoupés à l'instant de l'enregistrement.
 * @param bool $confirmed Case de confirmation cochée.
 * @param string $token Jeton de la question présentée.
 * @return bool
 */
function stage_overlap_confirmed(array $entries, $confirmed, $token) {
    return !$entries || ($confirmed && hash_equals(stage_overlap_token($entries), (string) $token));
}

/**
 * Question posée quand une période recoupe d'autres stages de l'étudiant.
 *
 * @param array $entries Stages recoupés.
 * @param array $themes id => stage_theme (thématiques de l'activité).
 * @return string Texte brut, à échapper à l'affichage.
 */
function stage_overlap_question(array $entries, array $themes) {
    $descriptions = array_map(fn($entry) => stage_entry_short_description($entry, $themes), array_values($entries));
    return get_string('overlapquestion', 'mod_stage', implode(' ; ', $descriptions));
}

/**
 * Indique si l'étudiant d'un stage en a déjà un autre, validé par la DEVE, qui désigne
 * probablement le même stage (voir stage_find_probable_duplicate_entries()) : il n'y a alors pas
 * lieu de demander à l'enseignant référent d'évaluer celui-ci.
 *
 * @param stdClass $entry
 * @return bool
 */
function stage_has_validated_probable_duplicate(stdClass $entry) {
    $others = stage_find_probable_duplicate_entries(
        $entry->stageid,
        $entry->userid,
        $entry->themeid,
        $entry->datestart ?? null,
        $entry->dateend ?? null,
        $entry->studyyear ?? 0
    );
    unset($others[$entry->id]);
    foreach ($others as $other) {
        if ((int) $other->status === STAGE_STATUS_VALIDE_DEVE) {
            return true;
        }
    }
    return false;
}

/**
 * Description d'un stage existant proposé comme doublon probable d'une ligne importée : celle de
 * stage_entry_short_description(), précédée, pour un stage annulé, de sa date d'annulation.
 *
 * @param stdClass $entry
 * @param array $themes id => stage_theme (thématiques de l'activité)
 * @return string Texte brut, à échapper à l'affichage.
 */
function stage_duplicate_candidate_description(stdClass $entry, array $themes) {
    $description = stage_entry_short_description($entry, $themes);
    if ((int) $entry->status !== STAGE_STATUS_ANNULE) {
        return $description;
    }
    return get_string('importcancelledmatch', 'mod_stage', (object) [
        'date' => !empty($entry->canceltime) ? userdate($entry->canceltime, get_string('strftimedateshort', 'langconfig')) : '-',
        'entry' => $description,
    ]);
}

/**
 * Doublons probables d'une ligne importée (imports historique et global), décrits pour la
 * prévisualisation : stages existants du même étudiant, annulés compris (voir
 * stage_find_probable_duplicate_entries()). Une ligne qui en a n'est importée que si la DEVE la
 * coche ; elle crée alors un nouveau stage, un stage annulé n'étant jamais rouvert.
 *
 * @param int $stageid
 * @param int $userid
 * @param int $themeid
 * @param int|null $start
 * @param int|null $end
 * @param int $studyyear
 * @param array $themes id => stage_theme (thématiques de l'activité)
 * @return string[] Descriptions, texte brut.
 */
function stage_import_duplicate_descriptions($stageid, $userid, $themeid, $start, $end, $studyyear, array $themes) {
    $entries = stage_find_probable_duplicate_entries($stageid, $userid, $themeid, $start, $end, $studyyear, null, true);
    return array_values(array_map(fn($entry) => stage_duplicate_candidate_description($entry, $themes), $entries));
}

/**
 * Import historique : stage identique déjà enregistré (même étudiant, thématique, structure, année
 * et durée), qui n'est jamais recréé. Un stage annulé n'en est pas un : la ligne qui lui correspond
 * est signalée comme doublon probable (stage_import_duplicate_descriptions()), et la DEVE décide.
 *
 * @param int $stageid
 * @param int $userid
 * @param int $themeid
 * @param string $structure
 * @param int $studyyear
 * @param int $duration Durée déclarée.
 * @return bool
 */
function stage_historical_identical_exists($stageid, $userid, $themeid, $structure, $studyyear, $duration) {
    global $DB;

    return $DB->record_exists_select(
        'stage_entry',
        'stageid = :stageid AND userid = :userid AND themeid = :themeid AND structure = :structure
         AND studyyear = :studyyear AND declaredduration = :duration AND status <> :cancelled',
        [
            'stageid' => $stageid, 'userid' => $userid, 'themeid' => $themeid, 'structure' => (string) $structure,
            'studyyear' => (int) $studyyear, 'duration' => (int) $duration, 'cancelled' => STAGE_STATUS_ANNULE,
        ]
    );
}

/**
 * Description courte d'un stage existant, pour le désigner dans un rapport d'import : thématique,
 * dates (ou leur absence), structure et statut.
 *
 * @param stdClass $entry
 * @param array $themes id => stage_theme (thématiques de l'activité)
 * @return string Texte brut, à échapper à l'affichage.
 */
function stage_entry_short_description(stdClass $entry, array $themes) {
    $dateformat = get_string('strftimedateshort', 'langconfig');
    $dates = (!empty($entry->datestart) && !empty($entry->dateend))
        ? userdate($entry->datestart, $dateformat) . ' - ' . userdate($entry->dateend, $dateformat)
        : get_string('historicalimportnodates', 'mod_stage');
    $parts = [
        // Texte brut (échappé par l'appelant) : format_string() y laisserait ses entités.
        isset($themes[$entry->themeid]) ? stage_plain_string($themes[$entry->themeid]->name) : '?',
        $dates,
    ];
    if (trim((string) $entry->structure) !== '') {
        $parts[] = $entry->structure;
    }
    $parts[] = stage_status_label($entry->status);
    return implode(' - ', $parts);
}

/**
 * Rend une note sur 5 en étoiles (pleines, demi, vides), suivie de la note chiffrée : la valeur
 * exacte reste lisible et les lecteurs d'écran annoncent « 4 sur 5 » plutôt que cinq symboles.
 *
 * @param float $score Entre 0 et 5.
 * @return string HTML
 */
function stage_render_stars($score) {
    $score = max(0, min(5, (float) $score));
    $rounded = round($score * 2) / 2;
    $stars = '';
    for ($i = 1; $i <= 5; $i++) {
        if ($rounded >= $i) {
            $class = 'stage-star stage-star-full';
        } else if ($rounded >= $i - 0.5) {
            $class = 'stage-star stage-star-half';
        } else {
            $class = 'stage-star stage-star-empty';
        }
        $stars .= html_writer::span('★', $class);
    }
    $label = format_float($score, (floor($score) == $score) ? 0 : 1, true, true) . '/5';
    return html_writer::span(
        html_writer::span($stars, '', ['aria-hidden' => 'true'])
            . html_writer::span($label, 'stage-stars-value ml-2'),
        'stage-stars',
        ['title' => $label, 'aria-label' => get_string('ratingoutoffive', 'mod_stage', $label)]
    );
}

/**
 * Affiche un texte d'évaluation : les notes sur 5 sous forme d'un tableau à étoiles, regroupées
 * par rubrique, les commentaires et le texte libre en clair (échappé, retours à la ligne
 * conservés). Un texte qui ne contient aucune note, ou qui contient du HTML (commentaire saisi
 * dans l'éditeur de l'activité), est affiché comme auparavant.
 *
 * @param string|null $text
 * @param int $format Format du texte lorsqu'il n'est pas analysé (FORMAT_HTML ou FORMAT_PLAIN).
 * @return string HTML
 */
function stage_render_evaluation_text($text, $format = FORMAT_PLAIN) {
    $text = (string) $text;
    if (trim($text) === '') {
        return '';
    }
    // Seul un texte saisi dans l'éditeur (FORMAT_HTML) peut contenir du balisage voulu ; dans un
    // texte brut, un « <...> » n'est que du texte, échappé à l'affichage.
    $hashtml = (int) $format === FORMAT_HTML && $text !== strip_tags($text);
    $blocks = $hashtml ? [] : stage_parse_evaluation_text($text);
    $hasrating = false;
    foreach ($blocks as $block) {
        if ($block['type'] === 'rating') {
            $hasrating = true;
            break;
        }
    }
    if (!$hasrating) {
        return html_writer::div(format_text($text, $hashtml ? $format : FORMAT_PLAIN), 'stage-evaluation-text');
    }

    $out = '';
    $rows = [];
    $flush = function () use (&$rows, &$out) {
        if ($rows) {
            $out .= html_writer::tag('table', html_writer::tag('tbody', implode('', $rows)), [
                'class' => 'table table-sm stage-evaluation-table mb-3',
            ]);
            $rows = [];
        }
    };
    foreach ($blocks as $block) {
        switch ($block['type']) {
            case 'heading':
                $rows[] = html_writer::tag('tr', html_writer::tag('th', s($block['text']), [
                    'colspan' => 2, 'scope' => 'colgroup', 'class' => 'stage-evaluation-section',
                ]));
                break;
            case 'rating':
                $value = $block['score'] === null
                    ? html_writer::span(get_string('ratingnotprovided', 'mod_stage'), 'text-muted font-italic')
                    : stage_render_stars($block['score']);
                $rows[] = html_writer::tag(
                    'tr',
                    html_writer::tag('td', s($block['label'])) . html_writer::tag('td', $value, ['class' => 'text-nowrap']),
                    ['class' => $block['overall'] ? 'stage-evaluation-overall' : '']
                );
                break;
            case 'field':
                $rows[] = html_writer::tag(
                    'tr',
                    html_writer::tag('td', s($block['label'])) . html_writer::tag('td', s($block['value']))
                );
                break;
            case 'comment':
                $flush();
                if ($block['text'] !== '') {
                    $out .= html_writer::div(
                        html_writer::div(s($block['label']), 'font-weight-bold mb-1')
                            . html_writer::div(nl2br(s($block['text'])), 'stage-evaluation-comment-text'),
                        'stage-evaluation-comment mb-3'
                    );
                }
                break;
            default:
                $flush();
                $out .= html_writer::tag('p', s($block['text']));
        }
    }
    $flush();
    return html_writer::div($out, 'stage-evaluation');
}

/**
 * Types d'évaluation et champ de la thématique qui désigne la liste utilisée pour chacun.
 *
 * @return array evaltype => nom du champ de stage_theme
 */
function stage_evallist_fields() {
    return ['student' => 'studentlistid', 'teacher' => 'teacherlistid', 'tutor' => 'tutorlistid', 'request' => 'requestlistid'];
}

/**
 * Liste les questions d'évaluation d'une thématique pour un type d'évaluation : celles de la liste
 * d'évaluation choisie par la thématique pour ce type (aucune si elle n'en a pas choisi, le
 * formulaire se réduisant alors à un commentaire libre).
 *
 * @param int $themeid
 * @param string $evaltype 'student', 'teacher' ou 'tutor'
 * @return array id => stage_question
 */
function stage_get_questions($themeid, $evaltype) {
    global $DB;

    $field = stage_evallist_fields()[$evaltype] ?? null;
    if (!$field) {
        return [];
    }
    $listid = (int) $DB->get_field('stage_theme', $field, ['id' => $themeid]);
    return $listid ? stage_get_evallist_questions($listid) : [];
}

/**
 * Questions à afficher pour consulter l'évaluation d'une saisie : celles de la liste que la
 * thématique propose aujourd'hui, suivies de celles auxquelles la saisie a répondu et que cette
 * liste ne contient plus. Une thématique peut changer de liste après coup (theme_edit.php) : les
 * réponses déjà données ne doivent pas pour autant disparaître des pages de consultation.
 *
 * Pour un formulaire de saisie, c'est stage_get_questions() qui s'applique : on ne répond qu'aux
 * questions de la liste actuelle.
 *
 * @param stdClass $entry
 * @param string $evaltype 'student', 'teacher' ou 'tutor'
 * @return array id => stage_question
 */
function stage_get_entry_questions(stdClass $entry, $evaltype) {
    $questions = stage_get_questions($entry->themeid, $evaltype);
    foreach (stage_get_answered_questions([$entry->id], $evaltype) as $id => $question) {
        if (!isset($questions[$id])) {
            $questions[$id] = $question;
        }
    }
    return $questions;
}

/**
 * Questions d'un type d'évaluation auxquelles au moins une des saisies données a répondu.
 *
 * @param int[] $entryids
 * @param string $evaltype
 * @return array id => stage_question, dans l'ordre d'affichage
 */
function stage_get_answered_questions(array $entryids, $evaltype) {
    global $DB;

    $entryids = array_values(array_filter(array_map('intval', $entryids)));
    if (!$entryids) {
        return [];
    }
    [$insql, $params] = $DB->get_in_or_equal($entryids, SQL_PARAMS_NAMED, 'e');
    $params['evaltype'] = $evaltype;
    return $DB->get_records_sql(
        "SELECT q.*
           FROM {stage_question} q
          WHERE q.evaltype = :evaltype
            AND q.id IN (SELECT a.questionid FROM {stage_answer} a WHERE a.entryid $insql)
       ORDER BY q.sortorder ASC, q.id ASC",
        $params
    );
}

/**
 * Questions d'une liste d'évaluation, dans l'ordre d'affichage.
 *
 * @param int $listid
 * @return array id => stage_question
 */
function stage_get_evallist_questions($listid) {
    global $DB;

    return $DB->get_records_sql(
        "SELECT q.*
           FROM {stage_question} q
           JOIN {stage_evallist_question} lq ON lq.questionid = q.id
          WHERE lq.listid = :listid
       ORDER BY q.sortorder ASC, q.id ASC",
        ['listid' => $listid]
    );
}

/**
 * Listes d'évaluation d'une activité, éventuellement limitées à un type d'évaluation.
 *
 * @param int $stageid
 * @param string|null $evaltype
 * @return array id => stage_evallist
 */
function stage_get_evallists($stageid, $evaltype = null) {
    global $DB;

    $params = ['stageid' => $stageid];
    if ($evaltype !== null) {
        $params['evaltype'] = $evaltype;
    }
    return $DB->get_records('stage_evallist', $params, 'evaltype ASC, name ASC, id ASC');
}

/**
 * Thématiques qui utilisent une liste d'évaluation.
 *
 * @param stdClass $list
 * @return array id => stage_theme
 */
function stage_get_evallist_themes(stdClass $list) {
    global $DB;

    $field = stage_evallist_fields()[$list->evaltype] ?? null;
    if (!$field) {
        return [];
    }
    return $DB->get_records('stage_theme', ['stageid' => $list->stageid, $field => $list->id], 'sortorder, name');
}

/**
 * Ajoute une question à une liste d'évaluation (sans effet si elle y figure déjà).
 *
 * @param int $listid
 * @param int $questionid
 * @return void
 */
function stage_add_evallist_question($listid, $questionid) {
    global $DB;

    if (!$DB->record_exists('stage_evallist_question', ['listid' => $listid, 'questionid' => $questionid])) {
        $DB->insert_record('stage_evallist_question', (object) [
            'listid' => $listid,
            'questionid' => $questionid,
            'timecreated' => time(),
        ]);
    }
}

/**
 * Retire une question d'une liste d'évaluation. Une question qui ne figure plus dans aucune liste
 * est supprimée, ce qui n'est permis que si elle n'a pas de réponses, sauf suppression voulue de
 * toute la liste ($force).
 *
 * @param int $listid
 * @param int $questionid
 * @param bool $force Supprime aussi les réponses (suppression d'une liste déjà confirmée).
 * @return void
 * @throws moodle_exception Si la question porte seule des réponses et que $force est faux.
 */
function stage_remove_evallist_question($listid, $questionid, $force = false) {
    global $DB;

    // Les réponses déjà données (stages évalués, voire validés) ne disparaissent pas au détour de
    // la modification d'une liste : comme pour la suppression d'une liste entière (evallists.php),
    // la question est refusée tant qu'elle a des réponses qu'elle seule porte.
    if (!$force && stage_count_question_exclusive_answers($listid, $questionid)) {
        throw new moodle_exception('evallistquestionhasanswers', 'mod_stage');
    }
    $DB->delete_records('stage_evallist_question', ['listid' => $listid, 'questionid' => $questionid]);
    if (!$DB->record_exists('stage_evallist_question', ['questionid' => $questionid])) {
        $DB->delete_records('stage_answer', ['questionid' => $questionid]);
        $DB->delete_records('stage_question', ['id' => $questionid]);
    }
}

/**
 * Nombre de réponses que le retrait d'une question de cette liste ferait disparaître : celles de
 * la question si elle ne figure dans aucune autre liste, zéro sinon.
 *
 * @param int $listid
 * @param int $questionid
 * @return int
 */
function stage_count_question_exclusive_answers($listid, $questionid) {
    global $DB;

    if ($DB->record_exists_select('stage_evallist_question', 'questionid = ? AND listid <> ?', [$questionid, $listid])) {
        return 0;
    }
    return $DB->count_records('stage_answer', ['questionid' => $questionid]);
}

/**
 * Nombre de réponses déjà enregistrées pour les questions d'une liste qui n'appartiennent à
 * aucune autre liste : ce sont celles que la suppression de la liste ferait disparaître.
 *
 * @param int $listid
 * @return int
 */
function stage_count_evallist_exclusive_answers($listid) {
    global $DB;

    return (int) $DB->count_records_sql(
        "SELECT COUNT(a.id)
           FROM {stage_answer} a
           JOIN {stage_evallist_question} lq ON lq.questionid = a.questionid
          WHERE lq.listid = :listid
            AND NOT EXISTS (
                SELECT 1 FROM {stage_evallist_question} other
                 WHERE other.questionid = lq.questionid AND other.listid <> lq.listid
            )",
        ['listid' => $listid]
    );
}

/**
 * Supprime une liste d'évaluation : les thématiques qui l'utilisaient reviennent au commentaire
 * libre, et ses questions sont retirées (voir stage_remove_evallist_question()).
 *
 * @param stdClass $list
 * @return void
 */
function stage_delete_evallist(stdClass $list) {
    global $DB;

    $field = stage_evallist_fields()[$list->evaltype] ?? null;
    if ($field) {
        $DB->set_field('stage_theme', $field, 0, ['stageid' => $list->stageid, $field => $list->id]);
    }
    // La page appelante (evallists.php) refuse déjà de supprimer une liste dont des réponses
    // dépendent : arrivée ici, la suppression est voulue.
    foreach ($DB->get_fieldset_select('stage_evallist_question', 'questionid', 'listid = ?', [$list->id]) as $questionid) {
        stage_remove_evallist_question($list->id, $questionid, true);
    }
    $DB->delete_records('stage_evallist', ['id' => $list->id]);
}

/**
 * Autres listes d'évaluation qui contiennent une question (pour signaler qu'une modification de
 * la question les concerne aussi).
 *
 * @param int $questionid
 * @param int $exceptlistid
 * @return array id => nom de la liste
 */
function stage_get_question_other_evallists($questionid, $exceptlistid) {
    global $DB;

    return $DB->get_records_sql_menu(
        "SELECT l.id, l.name
           FROM {stage_evallist} l
           JOIN {stage_evallist_question} lq ON lq.listid = l.id
          WHERE lq.questionid = :questionid AND l.id <> :listid
       ORDER BY l.name",
        ['questionid' => $questionid, 'listid' => $exceptlistid]
    );
}

/**
 * Questions d'autres listes du même type d'évaluation, pouvant être ajoutées à une liste sans
 * être recréées.
 *
 * @param stdClass $list
 * @return array id => stage_question
 */
function stage_get_reusable_evallist_questions(stdClass $list) {
    global $DB;

    return $DB->get_records_sql(
        "SELECT DISTINCT q.*
           FROM {stage_question} q
           JOIN {stage_evallist_question} lq ON lq.questionid = q.id
           JOIN {stage_evallist} l ON l.id = lq.listid
          WHERE l.stageid = :stageid AND l.evaltype = :evaltype
            AND q.id NOT IN (SELECT questionid FROM {stage_evallist_question} WHERE listid = :listid)
       ORDER BY q.name ASC",
        ['stageid' => $list->stageid, 'evaltype' => $list->evaltype, 'listid' => $list->id]
    );
}

/**
 * Types de question des listes d'évaluation, avec leur libellé : choix multiples à une seule
 * réponse, cases à cocher (plusieurs réponses), oui/non, note de 1 à 5 (affichée en étoiles, voir
 * stage_render_stars()), nombre, date, texte court et commentaire libre.
 *
 * Forme enregistrée de la réponse (stage_answer.answertext), voir stage_normalize_answer() :
 * - choice : l'option choisie ; checkbox : les options cochées, une par ligne ;
 * - yesno : « yes » ou « no » ; rating : la note, de « 1 » à « 5 » ;
 * - number : le nombre, point décimal ; date : la date au format AAAA-MM-JJ ;
 * - shorttext, text : le texte saisi.
 *
 * Le code du type tient dans stage_question.qtype (10 caractères).
 *
 * @return string[] Type => libellé.
 */
function stage_question_types() {
    return [
        'choice' => get_string('qtype_choice', 'mod_stage'),
        'checkbox' => get_string('qtype_checkbox', 'mod_stage'),
        'yesno' => get_string('qtype_yesno', 'mod_stage'),
        'rating' => get_string('qtype_rating', 'mod_stage'),
        'number' => get_string('qtype_number', 'mod_stage'),
        'date' => get_string('qtype_date', 'mod_stage'),
        'shorttext' => get_string('qtype_shorttext', 'mod_stage'),
        'text' => get_string('qtype_text', 'mod_stage'),
    ];
}

/**
 * Type de paramètre Moodle sous lequel lire une réponse soumise. Les réponses comparées ensuite à
 * une liste fermée ou à un format strict (stage_answer_is_valid()) sont lues telles quelles :
 * PARAM_TEXT retirerait les balises d'une option comme « <b>Urgences</b> », qui ne correspondrait
 * plus à aucune option et serait refusée. Les textes libres restent nettoyés par PARAM_TEXT.
 *
 * @param string $qtype
 * @return string PARAM_RAW ou PARAM_TEXT
 */
function stage_question_param_type($qtype) {
    return in_array($qtype, ['text', 'shorttext'], true) || !array_key_exists($qtype, stage_question_types())
        ? PARAM_TEXT : PARAM_RAW;
}

/**
 * Indique si une question déjà répondue peut passer d'un type à un autre : seulement si toute
 * réponse valide de l'ancien type l'est encore pour le nouveau (choix unique vers cases à cocher,
 * texte court vers commentaire libre, note vers nombre).
 *
 * @param string $from
 * @param string $to
 * @return bool
 */
function stage_question_type_change_allowed($from, $to) {
    return $from === $to || in_array("$from>$to", ['choice>checkbox', 'shorttext>text', 'rating>number'], true);
}

/**
 * Indique si un type de question propose des options saisies par la DEVE (champ « options »).
 *
 * @param string $qtype
 * @return bool
 */
function stage_question_type_has_options($qtype) {
    return in_array($qtype, ['choice', 'checkbox'], true);
}

/**
 * Notes proposées par une question de type « rating ».
 *
 * @return string[]
 */
function stage_question_rating_values() {
    return ['1', '2', '3', '4', '5'];
}

/**
 * Réponses d'une question de type « yesno », avec leur libellé. Comme pour les intitulés (voir
 * stage_question_name()), 'fr' désigne la version principale, affichée dans la langue de
 * l'utilisateur ; 'en' force l'anglais (maître de stage dont la convention est en anglais).
 *
 * @param string $lang
 * @return string[] Valeur enregistrée => libellé.
 */
function stage_question_yesno_values($lang = 'fr') {
    if ($lang === 'en') {
        $strings = get_string_manager();
        return [
            'yes' => $strings->get_string('yes', 'moodle', null, 'en'),
            'no' => $strings->get_string('no', 'moodle', null, 'en'),
        ];
    }
    return ['yes' => get_string('yes'), 'no' => get_string('no')];
}

/**
 * Découpe une réponse enregistrée sur plusieurs lignes (cases cochées d'une question
 * « checkbox ») en ses valeurs, sans ligne vide.
 *
 * @param string|null $answertext
 * @return string[]
 */
function stage_answer_lines($answertext) {
    $values = [];
    foreach (preg_split('/\r\n|\r|\n/', (string) $answertext) as $line) {
        $line = trim($line);
        if ($line !== '') {
            $values[] = $line;
        }
    }
    return $values;
}

/**
 * Met une réponse soumise sous sa forme enregistrée (voir stage_question_types()) : cases cochées
 * une par ligne, nombre avec un point décimal, texte sans espaces superflus. Une valeur que la
 * normalisation ne sait pas interpréter est rendue telle quelle, pour que stage_validate_answers()
 * la refuse.
 *
 * @param stdClass $question
 * @param mixed $value Valeur soumise : chaîne, ou tableau pour une question « checkbox ».
 * @return string
 */
function stage_normalize_answer(stdClass $question, $value) {
    if (is_array($value)) {
        $value = implode("\n", array_map(fn($item) => is_scalar($item) ? (string) $item : '', $value));
    }
    $value = (string) $value;
    switch ($question->qtype) {
        case 'checkbox':
            return implode("\n", array_values(array_unique(stage_answer_lines($value))));
        case 'number':
            $number = str_replace([' ', "\u{00A0}", "\u{202F}", ','], ['', '', '', '.'], trim($value));
            return is_numeric($number) ? $number : trim($value);
        case 'text':
            return $value;
        default:
            return trim($value);
    }
}

/**
 * Horodatage (midi UTC) d'une réponse de type « date », ou null si elle n'est pas une date valide
 * au format AAAA-MM-JJ.
 *
 * @param string|null $value
 * @return int|null
 */
function stage_answer_date_timestamp($value) {
    if (!preg_match('/^(\d{4})-(\d{2})-(\d{2})$/', trim((string) $value), $m)) {
        return null;
    }
    if (!checkdate((int) $m[2], (int) $m[3], (int) $m[1])) {
        return null;
    }
    return gmmktime(12, 0, 0, (int) $m[2], (int) $m[3], (int) $m[1]);
}

/**
 * Date d'une réponse de type « date », mise en forme pour l'affichage, ou null si elle n'est pas
 * valide. Le jour est lu en UTC, comme il a été enregistré, quel que soit le fuseau du lecteur.
 *
 * @param string|null $value
 * @return string|null
 */
function stage_format_answer_date($value) {
    $timestamp = stage_answer_date_timestamp($value);
    return $timestamp === null ? null : userdate($timestamp, get_string('strftimedate', 'langconfig'), 'UTC');
}

/**
 * Réponse à une question, en texte brut lisible : libellé « Oui »/« Non », note « N/5 », date mise
 * en forme, cases cochées séparées par « ; ». Utilisé par l'export Excel et l'export des données
 * personnelles. Une réponse enregistrée hors de la forme attendue est rendue telle quelle.
 *
 * @param stdClass $question
 * @param string|null $answertext
 * @param string $lang Langue des libellés.
 * @return string
 */
function stage_format_answer(stdClass $question, $answertext, $lang = 'fr') {
    $answertext = (string) $answertext;
    $value = trim($answertext);
    if ($value === '') {
        return '';
    }
    switch ($question->qtype) {
        case 'checkbox':
            return implode('; ', stage_answer_lines($answertext));
        case 'yesno':
            return stage_question_yesno_values($lang)[$value] ?? $answertext;
        case 'rating':
            return in_array($value, stage_question_rating_values(), true) ? $value . '/5' : $answertext;
        case 'date':
            return stage_format_answer_date($value) ?? $answertext;
        default:
            return $answertext;
    }
}

/**
 * Valeurs d'une réponse pour l'export Excel des questionnaires (feuille « Réponses ») : le texte
 * lisible (voir stage_format_answer()), la note sur 5 d'une question « rating » et la valeur
 * numérique d'une question « number » (1 ou 0 pour une question « yesno »), à écrire dans des
 * colonnes numériques pour que les réponses se filtrent et se comptent.
 *
 * @param stdClass $question Doit porter au moins qtype.
 * @param string|null $answertext
 * @return array ['answer' => string, 'score' => float|null, 'number' => float|null]
 */
function stage_answer_export_values(stdClass $question, $answertext) {
    $value = trim((string) $answertext);
    $score = null;
    $number = null;
    if ($question->qtype === 'rating' && in_array($value, stage_question_rating_values(), true)) {
        $score = (float) $value;
    } else if ($question->qtype === 'number' && is_numeric($value) && is_finite((float) $value)) {
        $number = (float) $value;
    } else if ($question->qtype === 'yesno' && ($value === 'yes' || $value === 'no')) {
        $number = $value === 'yes' ? 1.0 : 0.0;
    }
    return [
        'answer' => stage_format_answer($question, $answertext),
        'score' => $score,
        'number' => $number,
    ];
}

/**
 * Découpe le champ "options" (une option par ligne) d'une question à choix multiples.
 *
 * @param stdClass $question
 * @param string $lang Langue des options demandées.
 * @return array
 */
function stage_question_options(stdClass $question, $lang = 'fr') {
    $raw = $lang === 'en' && trim((string) ($question->optionsen ?? '')) !== ''
        ? $question->optionsen : $question->options;
    $lines = preg_split('/\r\n|\r|\n/', (string) $raw);
    $options = [];
    foreach ($lines as $line) {
        $line = trim($line);
        if ($line !== '') {
            $options[] = $line;
        }
    }
    return $options;
}

/**
 * Intitulé d'une question dans la langue demandée : la version anglaise si elle a été saisie et
 * demandée (maître de stage dont la convention est en anglais), la version française sinon.
 *
 * @param stdClass $question
 * @param string $lang 'fr' ou 'en'
 * @return string
 */
function stage_question_name(stdClass $question, $lang = 'fr') {
    if ($lang === 'en' && trim((string) ($question->nameen ?? '')) !== '') {
        return $question->nameen;
    }
    return $question->name;
}

/**
 * Détermine la langue à utiliser pour s'adresser au maître de stage (courriel d'invitation,
 * page d'évaluation, intitulés des questions) : celle du gabarit de convention utilisé pour la
 * saisie, ou le français par défaut si la saisie n'a pas de convention ou de gabarit connu.
 *
 * @param stdClass $entry
 * @return string 'fr' ou 'en'
 */
function stage_get_entry_convention_lang(stdClass $entry) {
    global $DB;

    if (empty($entry->conventiontemplateid)) {
        return 'fr';
    }
    $lang = $DB->get_field('stage_convention_template', 'lang', ['id' => $entry->conventiontemplateid]);
    return $lang === 'en' ? 'en' : 'fr';
}

/**
 * Récupère les réponses déjà enregistrées pour une saisie de stage, indexées par question.
 *
 * @param int $entryid
 * @return array questionid => stdClass
 */
function stage_get_answers($entryid) {
    global $DB;

    return $DB->get_records('stage_answer', ['entryid' => $entryid], '', 'questionid, id, answertext');
}

/**
 * Enregistre les réponses soumises pour un jeu de questions et une saisie de stage.
 *
 * @param int $entryid
 * @param array $questions Liste de stage_question
 * @param array $submitted Tableau questionid => valeur soumise
 * @return void
 */
function stage_save_answers($entryid, array $questions, array $submitted) {
    global $DB;

    $existing = stage_get_answers($entryid);
    foreach ($questions as $question) {
        $value = $submitted[$question->id] ?? '';
        $value = is_array($value) ? stage_normalize_answer($question, $value) : (string) $value;

        if (isset($existing[$question->id])) {
            $answer = $existing[$question->id];
            $answer->answertext = $value;
            $answer->timemodified = time();
            $DB->update_record('stage_answer', $answer);
        } else {
            $DB->insert_record('stage_answer', (object) [
                'entryid' => $entryid,
                'questionid' => $question->id,
                'answertext' => $value,
                'timecreated' => time(),
                'timemodified' => time(),
            ]);
        }
    }
}

/**
 * Lit les réponses soumises pour un jeu de questions, depuis les paramètres de la requête.
 *
 * @param array $questions Liste de stage_question
 * @param string $lang Langue des choix affichés.
 * @return array questionid => valeur soumise
 */
function stage_get_submitted_answers(array $questions, $lang = 'fr') {
    $submitted = stage_read_submitted_answers($questions);
    stage_validate_answers($questions, $submitted, $lang);
    return $submitted;
}

/**
 * Lit, sans les valider, les réponses soumises par un formulaire produit par
 * stage_render_question_fields(), mises sous leur forme enregistrée (stage_normalize_answer()) :
 * une question « checkbox » envoie un tableau de cases cochées, les autres une seule valeur.
 *
 * @param array $questions Liste de stage_question
 * @return array questionid => réponse
 */
function stage_read_submitted_answers(array $questions) {
    $submitted = [];
    foreach ($questions as $question) {
        $param = 'q_' . $question->id;
        $type = stage_question_param_type($question->qtype);
        try {
            $value = $question->qtype === 'checkbox'
                ? optional_param_array($param, [], $type)
                : optional_param($param, '', $type);
        } catch (coding_exception $e) {
            // Tableau envoyé à la place d'une valeur (ou tableau imbriqué) : formulaire falsifié.
            // La réponse est marquée invalide, refusée ensuite par stage_validate_answers().
            $submitted[$question->id] = null;
            continue;
        }
        if (is_array($value) && $question->qtype !== 'checkbox') {
            $submitted[$question->id] = null;
            continue;
        }
        $submitted[$question->id] = stage_normalize_answer($question, $value);
    }
    return $submitted;
}

/**
 * Valide toutes les réponses avant toute écriture ou changement de statut.
 *
 * @param array $questions Questions proposées dans le formulaire.
 * @param array $submitted Réponses indexées par question.
 * @param string $lang Langue des choix affichés.
 * @return void
 */
function stage_validate_answers(array $questions, array $submitted, $lang = 'fr') {
    foreach ($questions as $question) {
        $value = array_key_exists($question->id, $submitted) ? $submitted[$question->id] : '';
        if (!is_string($value)) {
            throw new moodle_exception('errorinvalidanswer', 'mod_stage', '', stage_question_name($question, $lang));
        }
        if (!empty($question->required) && trim($value) === '') {
            throw new moodle_exception('errorrequiredanswer', 'mod_stage', '', stage_question_name($question, $lang));
        }
        if ($value !== '' && !stage_answer_is_valid($question, $value, $lang)) {
            throw new moodle_exception('errorinvalidanswer', 'mod_stage', '', stage_question_name($question, $lang));
        }
    }
}

/**
 * Indique si une réponse non vide, sous sa forme enregistrée, est permise par sa question : une
 * option proposée (ou plusieurs pour des cases à cocher), oui ou non, une note de 1 à 5, un
 * nombre, une date AAAA-MM-JJ existante, un texte court d'au plus 255 caractères.
 *
 * @param stdClass $question
 * @param string $value
 * @param string $lang Langue des options affichées.
 * @return bool
 */
function stage_answer_is_valid(stdClass $question, $value, $lang = 'fr') {
    switch ($question->qtype) {
        case 'choice':
            return in_array($value, stage_question_options($question, $lang), true);
        case 'checkbox':
            $options = stage_question_options($question, $lang);
            $values = stage_answer_lines($value);
            return $values && !array_diff($values, $options);
        case 'yesno':
            return $value === 'yes' || $value === 'no';
        case 'rating':
            return in_array($value, stage_question_rating_values(), true);
        case 'number':
            return is_numeric($value) && is_finite((float) $value);
        case 'date':
            return stage_answer_date_timestamp($value) !== null;
        case 'shorttext':
            return core_text::strlen($value) <= STAGE_QUESTION_SHORTTEXT_MAXLENGTH && !preg_match('/[\r\n]/', $value);
        default:
            return true;
    }
}

/**
 * Produit le HTML des champs de formulaire correspondant à un jeu de questions
 * d'évaluation, pré-remplis avec les réponses déjà enregistrées.
 *
 * Partagé par le formulaire d'auto-évaluation de l'étudiant et celui de l'enseignant.
 *
 * @param array $questions Liste de stage_question
 * @param array $answers Réponses existantes, indexées par questionid
 * @param string $lang Langue d'affichage des questions.
 * @return string
 */
function stage_render_question_fields(array $questions, array $answers, $lang = 'fr') {
    $out = '';

    foreach ($questions as $question) {
        $current = isset($answers[$question->id]) ? $answers[$question->id]->answertext : '';
        $fieldname = 'q_' . $question->id;
        $required = $question->required ? ['required' => 'required'] : [];

        $out .= html_writer::start_tag('div', ['class' => 'form-group mb-3']);
        $out .= html_writer::tag(
            'label',
            format_string(stage_question_name($question, $lang)) . ($question->required ? ' *' : ''),
            ['for' => $fieldname]
        );

        if ($question->qtype === 'rating') {
            // Note de 1 à 5 : boutons radio sur une ligne, sous l'intitulé, sans valeur par défaut.
            $out .= html_writer::start_div('stage-rating');
            foreach (stage_question_rating_values() as $value) {
                $optionid = $fieldname . '_' . $value;
                $out .= html_writer::start_tag('div', ['class' => 'form-check form-check-inline']);
                $out .= html_writer::empty_tag('input', array_merge([
                    'type' => 'radio',
                    'name' => $fieldname,
                    'value' => $value,
                    'id' => $optionid,
                    'class' => 'form-check-input',
                    'checked' => ($current === $value) ? 'checked' : null,
                ], $required));
                $out .= html_writer::tag('label', $value, ['for' => $optionid, 'class' => 'form-check-label']);
                $out .= html_writer::end_tag('div');
            }
            $out .= html_writer::end_div();
            $out .= html_writer::span(
                get_string_manager()->get_string('qtype_rating_scale', 'mod_stage', null, $lang),
                'form-text text-muted d-block'
            );
        } else if ($question->qtype === 'choice') {
            foreach (stage_question_options($question, $lang) as $index => $option) {
                $optionid = $fieldname . '_' . $index;
                $out .= html_writer::start_tag('div', ['class' => 'form-check']);
                $out .= html_writer::empty_tag('input', array_merge([
                    'type' => 'radio',
                    'name' => $fieldname,
                    'value' => $option,
                    'id' => $optionid,
                    'class' => 'form-check-input',
                    'checked' => ($current === $option) ? 'checked' : null,
                ], $required));
                $out .= html_writer::tag('label', s($option), ['for' => $optionid, 'class' => 'form-check-label']);
                $out .= html_writer::end_tag('div');
            }
        } else if ($question->qtype === 'checkbox') {
            // Plusieurs réponses : pas d'attribut « required », qui exigerait chaque case ; une
            // réponse obligatoire (au moins une case) est contrôlée côté serveur.
            $checked = stage_answer_lines($current);
            foreach (stage_question_options($question, $lang) as $index => $option) {
                $optionid = $fieldname . '_' . $index;
                $out .= html_writer::start_tag('div', ['class' => 'form-check']);
                $out .= html_writer::empty_tag('input', [
                    'type' => 'checkbox',
                    'name' => $fieldname . '[]',
                    'value' => $option,
                    'id' => $optionid,
                    'class' => 'form-check-input',
                    'checked' => in_array($option, $checked, true) ? 'checked' : null,
                ]);
                $out .= html_writer::tag('label', s($option), ['for' => $optionid, 'class' => 'form-check-label']);
                $out .= html_writer::end_tag('div');
            }
        } else if ($question->qtype === 'yesno') {
            // Sur sa propre ligne, sous l'intitulé, comme les notes.
            $out .= html_writer::start_div('stage-yesno');
            foreach (stage_question_yesno_values($lang) as $value => $label) {
                $optionid = $fieldname . '_' . $value;
                $out .= html_writer::start_tag('div', ['class' => 'form-check form-check-inline']);
                $out .= html_writer::empty_tag('input', array_merge([
                    'type' => 'radio',
                    'name' => $fieldname,
                    'value' => $value,
                    'id' => $optionid,
                    'class' => 'form-check-input',
                    'checked' => ($current === $value) ? 'checked' : null,
                ], $required));
                $out .= html_writer::tag('label', s($label), ['for' => $optionid, 'class' => 'form-check-label']);
                $out .= html_writer::end_tag('div');
            }
            $out .= html_writer::end_div();
        } else if ($question->qtype === 'number') {
            $out .= html_writer::empty_tag('input', array_merge([
                'type' => 'number',
                'step' => 'any',
                'name' => $fieldname,
                'id' => $fieldname,
                'value' => $current,
                'class' => 'form-control',
            ], $required));
        } else if ($question->qtype === 'date') {
            $out .= html_writer::empty_tag('input', array_merge([
                'type' => 'date',
                'name' => $fieldname,
                'id' => $fieldname,
                'value' => $current,
                'class' => 'form-control',
            ], $required));
        } else if ($question->qtype === 'shorttext') {
            $out .= html_writer::empty_tag('input', array_merge([
                'type' => 'text',
                'name' => $fieldname,
                'id' => $fieldname,
                'value' => $current,
                'maxlength' => STAGE_QUESTION_SHORTTEXT_MAXLENGTH,
                'class' => 'form-control',
            ], $required));
        } else {
            $out .= html_writer::tag('textarea', s($current), array_merge([
                'name' => $fieldname,
                'id' => $fieldname,
                'rows' => 3,
                'class' => 'form-control',
            ], $required));
        }

        $out .= html_writer::end_tag('div');
    }

    return $out;
}

/**
 * Charge en une seule requête les utilisateurs référencés par un ensemble de saisies,
 * avec les champs nécessaires à fullname().
 *
 * @param array $entries Liste de stage_entry
 * @return array userid => stdClass
 */
function stage_get_entry_users(array $entries) {
    global $DB;

    $userids = [];
    foreach ($entries as $entry) {
        $userids[$entry->userid] = $entry->userid;
    }
    if (empty($userids)) {
        return [];
    }

    // Le courriel accompagne le nom : l'export global l'écrit, et sa restauration (voir
    // import_global.php) retrouve les étudiants par ce seul courriel.
    $fields = 'id, email, ' . implode(', ', \core_user\fields::get_name_fields());
    return $DB->get_records_list('user', 'id', $userids, '', $fields);
}

/**
 * Affiche une paire libellé/valeur, ou rien si la valeur est vide. Utilisé par la page de détail
 * d'une saisie (entrydetail.php) pour lister ses informations sans surcharger le HTML de tests.
 *
 * @param string $label
 * @param string|null $value
 * @return void
 */
function stage_detail_row($label, $value) {
    if ($value === null || $value === '') {
        return;
    }
    echo html_writer::tag('p', html_writer::tag('strong', $label . ' : ') . $value);
}

/**
 * Rend une section d'informations en lecture seule sous forme de tableau libellé/valeur, plutôt
 * qu'en suite de paragraphes (voir stage_detail_row()) : sur les pages qui en enchaînent des
 * dizaines, l'alignement des valeurs en colonne les rend nettement plus faciles à parcourir.
 *
 * Les lignes dont la valeur est vide sont omises, et la section entière disparaît s'il ne reste
 * aucune ligne à afficher : inutile d'afficher un titre au-dessus d'un tableau vide.
 *
 * @param string $heading Titre de la section.
 * @param array $rows Paires [libellé => valeur]. Une valeur null ou vide fait sauter la ligne.
 * @return string HTML, ou '' si toutes les valeurs sont vides.
 */
function stage_render_detail_section($heading, array $rows) {
    global $OUTPUT;

    $table = new html_table();
    $table->attributes['class'] = 'generaltable stage-detailtable';
    foreach ($rows as $label => $value) {
        if ($value === null || $value === '' || $value === false) {
            continue;
        }
        $table->data[] = [html_writer::tag('strong', $label), $value];
    }
    if (empty($table->data)) {
        return '';
    }

    return $OUTPUT->heading($heading, 4) . html_writer::table($table);
}

/**
 * Rend une liste d'actions en petits boutons plutôt qu'en liens séparés par des barres
 * verticales : dans une colonne « Actions » d'un tableau, les boutons restent lisibles quand il y
 * en a plusieurs, et se distinguent des liens de contenu.
 *
 * @param array $links Paires [libellé => moodle_url]. Une URL nulle fait sauter l'entrée.
 * @param string $class Classe du bouton (par défaut secondaire, discret dans un tableau).
 * @param string $empty Valeur renvoyée si aucune action n'est proposée : '-' pour remplir une
 *                      cellule de tableau, '' quand l'appelant enchaîne plusieurs groupes et
 *                      compose lui-même le rendu de l'ensemble vide.
 * @return string HTML, ou $empty si aucune action n'est proposée.
 */
function stage_render_actions(array $links, $class = 'btn btn-sm btn-secondary mr-1 mb-1', $empty = '-') {
    global $OUTPUT;

    $actions = [];
    foreach ($links as $label => $url) {
        if ($url === null) {
            continue;
        }
        $actions[] = ['label' => $label, 'url' => $url instanceof moodle_url ? $url->out(false) : $url, 'class' => $class];
    }

    return $OUTPUT->render_from_template('mod_stage/actions', ['actions' => $actions, 'empty' => $empty]);
}

/**
 * Rend le rappel d'identité d'une saisie de stage : de quel stage il s'agit (étudiant, thématique,
 * année, structure, mobilité, dates et durées) et où il en est (statut de la saisie et de sa
 * convention.)
 *
 * Affiché en tête des pages qui portent sur une saisie précise (auto-évaluation, évaluation
 * enseignant, détail, gestion des plages), pour que l'utilisateur sache toujours sur quel stage il
 * travaille sans avoir à revenir à la liste.
 *
 * @param stdClass $entry
 * @param stdClass|null $theme Thématique de la saisie, si connue.
 * @param stdClass|null $student Étudiant concerné : à ne fournir que sur les pages où l'utilisateur
 *                               n'est pas lui-même l'étudiant (DEVE, enseignant référent).
 * @return string HTML
 */
function stage_render_entry_summary(stdClass $entry, $theme = null, $student = null) {
    $dateformat = get_string('strftimedate', 'langconfig');

    // Les plages de dates priment sur les dates de début/fin de la saisie : quand un stage est
    // découpé en plusieurs périodes non contiguës, ce sont elles l'information utile.
    $periods = stage_get_or_seed_entry_periods($entry);
    $periodlabels = array_map(function ($period) use ($dateformat) {
        return userdate($period->datestart, $dateformat) . ' - ' . userdate($period->dateend, $dateformat);
    }, $periods);

    $rows = [];
    if ($student !== null) {
        $rows[get_string('student', 'mod_stage')] = fullname($student);
    }
    $rows[get_string('theme', 'mod_stage')] = $theme ? format_string($theme->name) : '-';
    $rows[get_string('studyyear', 'mod_stage')] = stage_studyyear_label($entry->studyyear);
    $rows[get_string('structure', 'mod_stage')] = s($entry->structure);
    if (!empty($entry->abroad)) {
        $rows[get_string('abroad', 'mod_stage')] = html_writer::span(
            '🌍 ' . (!empty($entry->country) ? s($entry->country) : get_string('abroad', 'mod_stage')),
            'badge badge-info'
        );
    }
    $rows[count($periodlabels) > 1 ? get_string('periods', 'mod_stage') : get_string('dates', 'mod_stage')] =
        !empty($periodlabels) ? implode(html_writer::empty_tag('br'), $periodlabels) : null;
    $rows[get_string('declaredduration', 'mod_stage')] = $entry->declaredduration;
    $rows[get_string('retainedduration', 'mod_stage')] = $entry->retainedduration ?: null;
    $rows[get_string('status', 'mod_stage')] = html_writer::span(
        stage_status_label($entry->status),
        'badge ' . stage_status_badgeclass($entry->status)
    );
    $rows[get_string('conventionstatus', 'mod_stage')] = html_writer::span(
        stage_convention_status_label($entry->conventionstatus),
        'badge ' . stage_convention_status_badgeclass($entry->conventionstatus)
    );

    return stage_render_detail_section(get_string('stagesummary', 'mod_stage'), $rows);
}

/**
 * Rend une évaluation (étudiant, enseignant ou maître de stage) en lecture seule : les réponses
 * au questionnaire de la thématique, puis le texte libre éventuel (notes sur 5 en étoiles, voir
 * stage_render_evaluation_text()). Une évaluation importée de StageVet n'arrive que sous forme de
 * texte : un questionnaire resté sans aucune réponse n'est alors pas affiché, pour ne pas
 * présenter une série de questions vides au-dessus de l'évaluation réelle.
 *
 * @param array $questions Questions de la thématique pour ce type d'évaluation.
 * @param array $answers Réponses de la saisie, indexées par questionid.
 * @param string|null $text Texte libre de l'évaluation.
 * @param int $format Format du texte libre lorsqu'il ne contient aucune note.
 * @param string $lang Langue d'affichage des questions.
 * @return string HTML, vide si l'évaluation ne contient rien.
 */
function stage_render_evaluation(array $questions, array $answers, $text, $format = FORMAT_PLAIN, $lang = 'fr') {
    $hastext = trim((string) $text) !== '';
    // Questions et réponses sont toutes deux indexées par identifiant de question.
    $hasanswers = (bool) array_intersect_key($answers, $questions);
    $out = '';
    if (!empty($questions) && ($hasanswers || !$hastext)) {
        $out .= stage_render_answers_readonly($questions, $answers, $lang);
    }
    if ($hastext) {
        $out .= stage_render_evaluation_text($text, $format);
    }
    return $out;
}

/**
 * Produit le HTML, en lecture seule, des questions d'un formulaire et des réponses
 * qui y ont été apportées. Utilisé pour montrer l'auto-évaluation de l'étudiant à
 * l'enseignant référent et à la DEVE.
 *
 * @param array $questions Liste de stage_question
 * @param array $answers Réponses existantes, indexées par questionid
 * @param string $lang Langue d'affichage des questions.
 * @return string
 */
function stage_render_answers_readonly(array $questions, array $answers, $lang = 'fr') {
    if (empty($questions)) {
        return '';
    }

    $out = html_writer::start_tag('dl', ['class' => 'stage-answers']);
    foreach ($questions as $question) {
        $current = isset($answers[$question->id]) ? trim((string) $answers[$question->id]->answertext) : '';
        $out .= html_writer::tag('dt', format_string(stage_question_name($question, $lang)));
        if ($current === '') {
            $value = html_writer::tag('em', get_string('noanswer', 'mod_stage'));
        } else if ($question->qtype === 'rating' && in_array($current, stage_question_rating_values(), true)) {
            $value = stage_render_stars((int) $current);
        } else if ($question->qtype === 'checkbox') {
            $value = html_writer::alist(array_map('s', stage_answer_lines($current)), ['class' => 'mb-0']);
        } else if ($question->qtype === 'yesno' || $question->qtype === 'date') {
            $value = s(stage_format_answer($question, $current, $lang));
        } else {
            $value = nl2br(s($current));
        }
        $out .= html_writer::tag('dd', $value);
    }
    $out .= html_writer::end_tag('dl');

    return $out;
}

/**
 * Construit la clé identifiant un doublon : même étudiant, même thématique et mêmes dates
 * de stage (un étudiant peut légitimement refaire la même thématique à une autre période).
 *
 * @param int $userid
 * @param int $themeid
 * @param int|null $datestart
 * @param int|null $dateend
 * @return string
 */
function stage_duplicate_key($userid, $themeid, $datestart, $dateend) {
    return $userid . ':' . $themeid . ':' . (int) $datestart . ':' . (int) $dateend;
}

/**
 * Renvoie l'ensemble des stages déjà enregistrés pour une activité (étudiant, thématique et
 * dates), pour détecter les doublons lors d'un enregistrement en masse ou d'un import.
 *
 * @param int $stageid
 * @param bool $ignorecancelled Ne pas compter les stages annulés : une nouvelle saisie du même stage
 *        n'en est pas un doublon (enregistrement par la DEVE). Les imports les comptent à part,
 *        comme doublons probables à arbitrer (voir stage_find_probable_duplicate_entries()).
 * @return array clé stage_duplicate_key() => true
 */
function stage_get_existing_theme_pairs($stageid, $ignorecancelled = false) {
    global $DB;

    $pairs = [];
    $rows = $DB->get_records('stage_entry', ['stageid' => $stageid], '', 'id, userid, themeid, datestart, dateend, status');
    foreach ($rows as $row) {
        if ($ignorecancelled && (int) $row->status === STAGE_STATUS_ANNULE) {
            continue;
        }
        $pairs[stage_duplicate_key($row->userid, $row->themeid, $row->datestart, $row->dateend)] = true;
    }
    return $pairs;
}

/**
 * Indique si un étudiant a déjà un stage sur cette thématique avec ces mêmes dates, pour
 * empêcher la création d'un doublon depuis le formulaire d'enregistrement unitaire de la DEVE.
 *
 * @param int $stageid
 * @param int $userid
 * @param int $themeid
 * @param int|null $datestart
 * @param int|null $dateend
 * @param int $excludeentryid Saisie à ignorer (cas d'une édition sur elle-même).
 * @param bool $ignorecancelled Ne pas compter les stages annulés.
 * @return bool
 */
function stage_entry_is_duplicate(
    $stageid,
    $userid,
    $themeid,
    $datestart,
    $dateend,
    $excludeentryid = 0,
    $ignorecancelled = false
) {
    global $DB;

    $params = [
        'stageid' => $stageid,
        'userid' => $userid,
        'themeid' => $themeid,
        'datestart' => (int) $datestart,
        'dateend' => (int) $dateend,
    ];
    $sql = 'stageid = :stageid AND userid = :userid AND themeid = :themeid
            AND COALESCE(datestart, 0) = :datestart AND COALESCE(dateend, 0) = :dateend';
    if ($excludeentryid) {
        $sql .= ' AND id <> :excludeentryid';
        $params['excludeentryid'] = $excludeentryid;
    }
    if ($ignorecancelled) {
        $sql .= ' AND status <> :cancelled';
        $params['cancelled'] = STAGE_STATUS_ANNULE;
    }

    return $DB->record_exists_select('stage_entry', $sql, $params);
}

/**
 * Colonnes disponibles pour le tri des listes de saisies de stage (DEVE / enseignant).
 *
 * @return array clé de tri => libellé
 */
function stage_entry_sort_options() {
    return [
        'student' => get_string('student', 'mod_stage'),
        'theme' => get_string('theme', 'mod_stage'),
        'status' => get_string('status', 'mod_stage'),
        'duration' => get_string('declaredduration', 'mod_stage'),
        'timecreated' => get_string('registeredon', 'mod_stage'),
    ];
}

/**
 * Recherche/tri des saisies de stage, pour les listes de la DEVE et des enseignants référents.
 *
 * @param int $stageid
 * @param array $filters ['search' => nom étudiant, 'themeid' => int, 'status' => int,
 *        'createdfrom' => int, 'createdto' => int (bornes de timecreated, la seconde exclue)]
 * @param string $sort Une des clés de stage_entry_sort_options().
 * @param string $dir 'ASC' ou 'DESC'.
 * @param array|null $restrictuserids Si fourni, limite aux saisies de ces étudiants (enseignant référent).
 * @param int $limitfrom Première ligne renvoyée (pagination en SQL).
 * @param int $limitnum Nombre de lignes renvoyées (0 : toutes).
 * @return array
 */
function stage_get_filtered_entries(
    $stageid,
    array $filters = [],
    $sort = 'timecreated',
    $dir = 'DESC',
    ?array $restrictuserids = null,
    $limitfrom = 0,
    $limitnum = 0
) {
    global $DB;

    if ($restrictuserids !== null && empty($restrictuserids)) {
        return [];
    }
    [$wheresql, $params] = stage_filtered_entries_where($stageid, $filters, $restrictuserids);

    $sortmap = [
        'student' => 'u.lastname, u.firstname',
        'theme' => 't.name',
        'status' => 'e.status',
        'duration' => 'e.declaredduration',
        'timecreated' => 'e.timecreated',
    ];
    $dir = strtoupper($dir) === 'ASC' ? 'ASC' : 'DESC';
    // Chaque colonne du tri reçoit le sens demandé : « nom, prénom DESC » ne triait à rebours que
    // les prénoms.
    $orderby = stage_sql_order($sortmap[$sort] ?? $sortmap['timecreated'], $dir);

    $sql = "SELECT e.*
              FROM {stage_entry} e
              JOIN {user} u ON u.id = e.userid
         LEFT JOIN {stage_theme} t ON t.id = e.themeid
             WHERE $wheresql
          ORDER BY $orderby, e.id $dir";

    return $DB->get_records_sql($sql, $params, (int) $limitfrom, (int) $limitnum);
}

/**
 * Clause ORDER BY appliquant un même sens à chacune des colonnes d'une liste.
 *
 * @param string $columns Colonnes séparées par des virgules (« u.lastname, u.firstname »).
 * @param string $dir 'ASC' ou 'DESC'.
 * @return string
 */
function stage_sql_order($columns, $dir) {
    $dir = $dir === 'ASC' ? 'ASC' : 'DESC';
    return implode(', ', array_map(fn($column) => trim($column) . ' ' . $dir, explode(',', $columns)));
}

/**
 * Nombre de saisies répondant aux filtres de stage_get_filtered_entries().
 *
 * @param int $stageid
 * @param array $filters Voir stage_get_filtered_entries().
 * @param array|null $restrictuserids Voir stage_get_filtered_entries().
 * @return int
 */
function stage_count_filtered_entries($stageid, array $filters = [], ?array $restrictuserids = null) {
    global $DB;

    if ($restrictuserids !== null && empty($restrictuserids)) {
        return 0;
    }
    [$wheresql, $params] = stage_filtered_entries_where($stageid, $filters, $restrictuserids);

    return (int) $DB->count_records_sql(
        "SELECT COUNT(e.id)
           FROM {stage_entry} e
           JOIN {user} u ON u.id = e.userid
          WHERE $wheresql",
        $params
    );
}

/**
 * Une page de stage_get_filtered_entries(), lue en SQL, avec la barre de pagination : une liste
 * ne charge plus toute la promotion (plusieurs milliers de saisies, évaluations comprises) pour en
 * afficher quarante.
 *
 * @param int $stageid
 * @param array $filters Voir stage_get_filtered_entries().
 * @param string $sort
 * @param string $dir
 * @param array|null $restrictuserids
 * @param int $page Page courante (0-indexée).
 * @param moodle_url $baseurl URL de la liste, filtres compris.
 * @param int $perpage
 * @return array [saisies de la page, html de la barre de pagination, nombre total de saisies]
 */
function stage_get_filtered_entries_page(
    $stageid,
    array $filters,
    $sort,
    $dir,
    ?array $restrictuserids,
    $page,
    moodle_url $baseurl,
    $perpage = STAGE_LIST_PERPAGE
) {
    $total = stage_count_filtered_entries($stageid, $filters, $restrictuserids);
    $page = max(0, (int) $page);
    $entries = $total > 0
        ? stage_get_filtered_entries($stageid, $filters, $sort, $dir, $restrictuserids, $page * $perpage, $perpage)
        : [];

    return [$entries, stage_paging_bar($total, $page, $baseurl, $perpage), $total];
}

/**
 * Indique si au moins une des saisies répondant aux filtres de stage_get_filtered_entries() a un
 * rapport de stage déposé, en une requête plutôt qu'une lecture de zone de fichiers par saisie.
 *
 * @param context $context Contexte du module.
 * @param int $stageid
 * @param array $filters Voir stage_get_filtered_entries().
 * @return bool
 */
function stage_filtered_entries_have_reports(context $context, $stageid, array $filters = []) {
    global $DB;

    [$wheresql, $params] = stage_filtered_entries_where($stageid, $filters, null);
    $params += ['contextid' => $context->id, 'filearea' => STAGE_REPORT_FILEAREA];

    return $DB->record_exists_sql(
        "SELECT 1
           FROM {files} f
           JOIN {stage_entry} e ON e.id = f.itemid
           JOIN {user} u ON u.id = e.userid
          WHERE f.contextid = :contextid AND f.component = 'mod_stage' AND f.filearea = :filearea
                AND f.filename <> '.' AND $wheresql",
        $params
    );
}

/**
 * Clause WHERE et paramètres des filtres de stage_get_filtered_entries() (alias e : stage_entry,
 * u : user).
 *
 * @param int $stageid
 * @param array $filters
 * @param array|null $restrictuserids Non vide s'il est fourni.
 * @return array [string $wheresql, array $params]
 */
function stage_filtered_entries_where($stageid, array $filters, ?array $restrictuserids) {
    global $DB;

    $params = ['stageid' => $stageid];
    $where = ['e.stageid = :stageid'];

    if (!empty($filters['search'])) {
        $fullname = $DB->sql_concat('u.firstname', "' '", 'u.lastname');
        $where[] = $DB->sql_like($fullname, ':search', false, false);
        $params['search'] = '%' . $DB->sql_like_escape($filters['search']) . '%';
    }
    if (!empty($filters['themeid'])) {
        $where[] = 'e.themeid = :themeid';
        $params['themeid'] = (int) $filters['themeid'];
    }
    if (isset($filters['status']) && $filters['status'] !== '') {
        $where[] = 'e.status = :status';
        $params['status'] = (int) $filters['status'];
    }
    if (isset($filters['statuslt']) && $filters['statuslt'] !== '') {
        $where[] = 'e.status < :statuslt';
        $params['statuslt'] = (int) $filters['statuslt'];
    }
    if (!empty($filters['createdfrom'])) {
        $where[] = 'e.timecreated >= :createdfrom';
        $params['createdfrom'] = (int) $filters['createdfrom'];
    }
    if (!empty($filters['createdto'])) {
        $where[] = 'e.timecreated < :createdto';
        $params['createdto'] = (int) $filters['createdto'];
    }
    if ($restrictuserids !== null) {
        [$insql, $inparams] = $DB->get_in_or_equal($restrictuserids, SQL_PARAMS_NAMED, 'ru');
        $where[] = "e.userid $insql";
        $params += $inparams;
    }

    return [implode(' AND ', $where), $params];
}

/**
 * Construit l'URL de tri (nouvelle colonne ou inversion du sens) pour un en-tête de tableau.
 *
 * @param moodle_url $baseurl
 * @param string $key
 * @param string $currentsort
 * @param string $currentdir
 * @return moodle_url
 */
function stage_sort_url(moodle_url $baseurl, $key, $currentsort, $currentdir) {
    $newdir = ($currentsort === $key && strtoupper($currentdir) === 'ASC') ? 'DESC' : 'ASC';
    $url = new moodle_url($baseurl);
    $url->params(['tsort' => $key, 'tdir' => $newdir]);
    return $url;
}

/**
 * Rend un lien d'en-tête de colonne triable, avec indicateur de sens si c'est la colonne active.
 *
 * @param string $label
 * @param string $key
 * @param moodle_url $baseurl
 * @param string $currentsort
 * @param string $currentdir
 * @return string
 */
function stage_sort_header($label, $key, moodle_url $baseurl, $currentsort, $currentdir) {
    $indicator = '';
    if ($currentsort === $key) {
        $indicator = ' ' . (strtoupper($currentdir) === 'ASC' ? '▲' : '▼');
    }
    return html_writer::link(stage_sort_url($baseurl, $key, $currentsort, $currentdir), $label . $indicator);
}

/**
 * Lit un filtre de statut facultatif passé en paramètre de requête.
 *
 * La valeur vide signifie « tous les statuts » et doit le rester : lue en PARAM_INT, elle
 * deviendrait 0, c'est-à-dire STAGE_STATUS_ENREGISTRE. Les codes de statut peuvent être
 * négatifs (STAGE_STATUS_NON_VALIDE, STAGE_STATUS_ANNULE). Toute autre valeur est ignorée.
 *
 * @param string $name Nom du paramètre.
 * @return string Chaîne vide, ou le code de statut sous forme de chaîne d'entier.
 */
function stage_optional_status_param($name) {
    $value = optional_param($name, '', PARAM_ALPHANUMEXT);
    return preg_match('/^-?\d+$/', $value) ? (string) (int) $value : '';
}

/**
 * Rend le formulaire de recherche/filtre (nom étudiant, thématique, étape de validation)
 * au-dessus des listes de saisies de stage. Les autres paramètres présents dans $baseurl
 * (id, mode...) sont préservés en champs cachés.
 *
 * @param moodle_url $baseurl URL courante de la page, avec les valeurs de filtre déjà appliquées.
 * @param array $themes Thématiques proposées dans le filtre.
 * @param string $search
 * @param int $themeid
 * @param string $status
 * @param bool $showstatus Affiche ou non le filtre par étape de validation (inutile sur une
 *                          liste déjà restreinte à un sous-ensemble de statuts, ex. saisies en attente DEVE).
 * @param int|null $statusbelow Liste restreinte aux statuts inférieurs à celui-ci (page de validation
 *                              DEVE) : le filtre ne propose alors que ces statuts.
 * @return string
 */
function stage_render_list_filters(
    moodle_url $baseurl,
    array $themes,
    $search,
    $themeid,
    $status,
    $showstatus = true,
    $statusbelow = null
) {
    global $OUTPUT;

    $themeoptions = [0 => get_string('allthemes', 'mod_stage')];
    foreach ($themes as $theme) {
        $themeoptions[$theme->id] = format_string($theme->name);
    }
    $selects = ['themeid' => ['options' => $themeoptions, 'selected' => $themeid]];
    if ($showstatus) {
        $selects['status'] = ['options' => stage_status_filter_options($statusbelow), 'selected' => $status];
    }

    return $OUTPUT->render(new \mod_stage\output\list_filters(
        $baseurl,
        ['search', 'themeid', 'status', 'tsort', 'tdir'],
        $search,
        $selects
    ));
}

/**
 * Options du filtre de statut des listes de saisies : « tous les statuts » (valeur vide), puis les
 * statuts du moins au plus avancé.
 *
 * @param int|null $below Seulement les statuts inférieurs à celui-ci (liste déjà restreinte), ou tous.
 * @return array valeur => libellé
 */
function stage_status_filter_options($below = null) {
    $options = ['' => get_string('allstatuses', 'mod_stage')];
    foreach (
        [STAGE_STATUS_ANNULE, STAGE_STATUS_NON_VALIDE, STAGE_STATUS_ENREGISTRE, STAGE_STATUS_EVAL_ETUDIANT,
            STAGE_STATUS_EVAL_ENSEIGNANT, STAGE_STATUS_VALIDE_DEVE] as $statuscode
    ) {
        if ($below !== null && $statuscode >= (int) $below) {
            continue;
        }
        $options[$statuscode] = stage_status_label($statuscode);
    }
    return $options;
}

/**
 * Découpe un tableau pour l'affichage d'une page, et rend la barre de pagination correspondante.
 * Le tableau complet est supposé déjà filtré/trié : on ne pagine que l'affichage.
 *
 * @param array $items
 * @param int $page Page courante (0-indexée).
 * @param moodle_url $baseurl URL de la page, avec les filtres déjà appliqués (le paramètre
 *                            "page" y est ajouté par la barre de pagination elle-même).
 * @param int $perpage
 * @return array [page d'éléments à afficher, html de la barre de pagination]
 */
function stage_paginate(array $items, $page, moodle_url $baseurl, $perpage = STAGE_LIST_PERPAGE) {
    $items = array_values($items);
    $pageitems = array_slice($items, $page * $perpage, $perpage);

    return [$pageitems, stage_paging_bar(count($items), $page, $baseurl, $perpage)];
}

/**
 * Barre de pagination d'une liste de $total éléments, vide s'ils tiennent sur une page.
 *
 * @param int $total
 * @param int $page Page courante (0-indexée).
 * @param moodle_url $baseurl
 * @param int $perpage
 * @return string HTML
 */
function stage_paging_bar($total, $page, moodle_url $baseurl, $perpage = STAGE_LIST_PERPAGE) {
    global $OUTPUT;

    return $total > $perpage ? $OUTPUT->render(new paging_bar($total, $page, $perpage, $baseurl)) : '';
}

/**
 * Vue de pilotage DEVE : pour chaque étudiant inscrit, l'avancement des thématiques
 * obligatoires, la durée totale retenue et le nombre de saisies encore en attente.
 *
 * @param int $stageid
 * @param context $context
 * @param array|null $restrictuserids Si fourni, limite aux étudiants de cette liste (enseignant référent).
 * @return array Liste d'objets {user, progress, entrycount, pendingcount, mandatorytotal, mandatorydone, complete}
 */
function stage_get_pilotage_overview($stageid, context $context, ?array $restrictuserids = null) {
    $students = stage_get_enrolled_students($context);
    if ($restrictuserids !== null) {
        $restrict = array_flip(array_map('intval', $restrictuserids));
        $students = array_filter($students, fn($student) => isset($restrict[(int) $student->id]));
    }

    // Les données de toute la promotion sont chargées une fois pour toutes plutôt qu'étudiant par
    // étudiant (voir \mod_stage\local\progress_cache) : une dizaine de requêtes au lieu de plusieurs milliers.
    \mod_stage\local\progress_cache::prime($stageid, array_keys($students));
    try {
        return stage_build_pilotage_rows($stageid, $students);
    } finally {
        \mod_stage\local\progress_cache::clear();
    }
}

/**
 * Lignes du tableau de pilotage, une par étudiant (voir stage_get_pilotage_overview()).
 *
 * @param int $stageid
 * @param array $students Étudiants, indexés par identifiant.
 * @return array
 */
function stage_build_pilotage_rows($stageid, array $students) {
    $rows = [];
    foreach ($students as $student) {
        $progress = stage_get_student_progress($stageid, $student->id);
        $entries = stage_get_student_entries($stageid, $student->id);
        $yearprogress = stage_get_student_year_progress($stageid, $student->id);
        $abroadprogress = stage_get_student_abroad_progress($stageid, $student->id);

        // En cours : enregistrés ou en évaluation. Les statuts annulé et non validé sont
        // négatifs, ils ne doivent pas être comptés comme des stages en attente.
        $pending = 0;
        foreach ($entries as $entry) {
            if ($entry->status >= STAGE_STATUS_ENREGISTRE && $entry->status < STAGE_STATUS_VALIDE_DEVE) {
                $pending++;
            }
        }

        $mandatorytotal = 0;
        $mandatorydone = 0;
        foreach ($progress->themes as $t) {
            if ($t->theme->mandatory) {
                $mandatorytotal++;
                if ($t->done) {
                    $mandatorydone++;
                }
            }
        }

        // Les objectifs sont complétés si, pour chaque année d'étude ayant un objectif défini
        // (durée totale, durée par thématique et/ou mobilité internationale), tous les objectifs
        // de cette année sont validés (voir stage_get_student_year_progress(), qui intègre déjà
        // la mobilité internationale à l'année où elle est due).
        $yeartotal = count($yearprogress);
        $yeardone = count(array_filter($yearprogress, function ($row) {
            return $row->done;
        }));

        $rows[] = (object) [
            'user' => $student,
            'progress' => $progress,
            'yearprogress' => $yearprogress,
            'abroadprogress' => $abroadprogress,
            'entrycount' => count($entries),
            'pendingcount' => $pending,
            'mandatorytotal' => $mandatorytotal,
            'mandatorydone' => $mandatorydone,
            'complete' => $yeartotal > 0 && $yeardone === $yeartotal,
        ];
    }

    return $rows;
}

/**
 * Années d'étude à retenir pour le bilan de promotion : l'année d'étude courante du stage
 * (stage->currentstudyyear) et les précédentes, ignorées au-delà.
 *
 * Les objectifs des années à venir ne sont pas encore exigibles : les faire figurer dans un bilan
 * de promotion ferait apparaître en retard toute la promotion. Tant que l'année courante n'est pas
 * renseignée, toutes les années sur lesquelles la promotion a des objectifs sont retenues.
 *
 * @param stdClass $stage
 * @param array $rows Lignes de stage_get_pilotage_overview().
 * @return array Années d'étude concernées, triées par ordre croissant.
 */
function stage_get_promotion_years(stdClass $stage, array $rows) {
    $years = [];
    foreach ($rows as $row) {
        foreach ($row->yearprogress as $yearrow) {
            if (empty($stage->currentstudyyear) || $yearrow->studyyear <= $stage->currentstudyyear) {
                $years[(int) $yearrow->studyyear] = true;
            }
        }
    }
    $years = array_keys($years);
    sort($years);

    return $years;
}

/**
 * Construit le bilan de promotion : pour chaque étudiant, la validation de chacune des années
 * d'étude échues (année courante et précédentes, voir stage_get_promotion_years()), et le constat
 * global qui en découle.
 *
 * Les étudiants qui ne valident pas au moins une de ces années sont placés en tête, du plus en
 * retard au moins en retard : c'est sur eux que la DEVE a une action à mener, et un bilan de
 * promotion est d'abord une liste de relances. Les autres suivent, par ordre alphabétique.
 *
 * @param stdClass $stage
 * @param context $context Contexte du module stage.
 * @param array|null $restrictuserids Restreint à ces étudiants (enseignant référent), ou null.
 * @return stdClass {years (années retenues), rows (lignes triées), failedcount, total}
 *                  Chaque ligne ajoute aux champs de stage_get_pilotage_overview() :
 *                  'yearsdone' [année => bool], 'failedyears' [années non validées],
 *                  'uptodate' (bool : aucune année échue en défaut).
 */
function stage_get_promotion_report(stdClass $stage, context $context, ?array $restrictuserids = null) {
    $rows = stage_get_pilotage_overview($stage->id, $context, $restrictuserids);
    $years = stage_get_promotion_years($stage, $rows);

    foreach ($rows as $row) {
        $row->yearsdone = [];
        $row->failedyears = [];
        foreach ($years as $year) {
            // Une année sans objectif pour cet étudiant n'est ni validée ni en défaut : elle
            // reste absente de yearsdone, et se lit « sans objet » à l'affichage.
            if (!isset($row->yearprogress[$year])) {
                continue;
            }
            $done = (bool) $row->yearprogress[$year]->done;
            $row->yearsdone[$year] = $done;
            if (!$done) {
                $row->failedyears[] = $year;
            }
        }
        $row->uptodate = empty($row->failedyears);
    }

    usort($rows, function ($a, $b) {
        // Les étudiants en défaut d'abord ; parmi eux, ceux qui accumulent le plus d'années non
        // validées, puis ceux dont le retard est le plus ancien : c'est l'ordre d'urgence.
        if ($a->uptodate !== $b->uptodate) {
            return $a->uptodate <=> $b->uptodate;
        }
        if (!$a->uptodate) {
            $countcmp = count($b->failedyears) <=> count($a->failedyears);
            if ($countcmp !== 0) {
                return $countcmp;
            }
            $oldestcmp = reset($a->failedyears) <=> reset($b->failedyears);
            if ($oldestcmp !== 0) {
                return $oldestcmp;
            }
        }
        return core_text::strtolower(fullname($a->user)) <=> core_text::strtolower(fullname($b->user));
    });

    return (object) [
        'years' => $years,
        'rows' => $rows,
        'total' => count($rows),
        'failedcount' => count(array_filter($rows, function ($row) {
            return !$row->uptodate;
        })),
    ];
}

/**
 * Rend la barre de liens de navigation entre les pages de gestion de l'activité, affichée en
 * haut de view.php et de dashboard.php (page d'atterrissage de la DEVE et de l'enseignant
 * référent, voir view.php). Les pages d'administration (thématiques, gabarits de convention,
 * enseignants référents) sont regroupées sous un seul lien "Administration", en fin de liste.
 *
 * @param stdClass $cm Course module.
 * @param context $context Contexte du module stage.
 * @return string HTML, chaîne vide si l'utilisateur n'a accès à aucun lien.
 */
function stage_render_navlinks(stdClass $cm, context $context) {
    global $USER;

    // Les destinations sont rendues en boutons, dans l'ordre du travail quotidien (ce qui attend,
    // enregistrer, suivre les conventions, valider, piloter) puis les usages ponctuels (export,
    // administration) en fin de barre : en simples liens séparés par des barres verticales, elles se lisaient
    // comme une seule phrase et ne se distinguaient pas du contenu de la page. Pour la DEVE, la
    // barre s'ouvre sur ses actions en attente, classées par priorité : c'est son point de départ
    // et sa page d'arrivée (voir view.php).
    $links = [];
    if (has_capability('mod/stage:validatedeve', $context)) {
        $links[get_string('deveactions', 'mod_stage')] = new moodle_url('/mod/stage/deve_actions.php', ['id' => $cm->id]);
    }
    if (has_capability('mod/stage:registerstages', $context)) {
        $links[get_string('registerstages', 'mod_stage')] =
            new moodle_url('/mod/stage/register.php', ['id' => $cm->id]);
        $links[get_string('conventions', 'mod_stage')] =
            new moodle_url('/mod/stage/conventions.php', ['id' => $cm->id]);
    }
    if (has_capability('mod/stage:validatedeve', $context)) {
        $links[get_string('devevalidation', 'mod_stage')] = new moodle_url('/mod/stage/deve.php', ['id' => $cm->id]);
    }
    if (has_capability('mod/stage:evaluateteacher', $context)) {
        $links[get_string('teachervalidation', 'mod_stage')] =
            new moodle_url('/mod/stage/teacher.php', ['id' => $cm->id]);
    }
    if (has_capability('mod/stage:viewall', $context) || has_capability('mod/stage:evaluateteacher', $context)) {
        $links[get_string('pilotage', 'mod_stage')] = new moodle_url('/mod/stage/dashboard.php', ['id' => $cm->id]);
    }
    // Vue par thématique : ouverte à la DEVE et à tout enseignant responsable d'au moins une
    // thématique, y compris s'il n'est référent d'aucun étudiant. La requête n'est faite que pour
    // les enseignants (seuls affectables comme responsables), et pas à chaque page d'un étudiant.
    if (
        has_capability('mod/stage:viewall', $context)
            || (has_capability('mod/stage:evaluateteacher', $context)
                && stage_get_teacher_themes($cm->instance, $USER->id))
    ) {
        $links[get_string('mythemestages', 'mod_stage')] =
            new moodle_url('/mod/stage/theme_stages.php', ['id' => $cm->id]);
    }
    if (has_capability('mod/stage:viewall', $context)) {
        $links[get_string('exportexcel', 'mod_stage')] = new moodle_url('/mod/stage/export.php', ['id' => $cm->id]);
        $links[get_string('promotionreportpdf', 'mod_stage')] =
            new moodle_url('/mod/stage/export_pdf.php', ['id' => $cm->id]);
    }
    if (has_capability('mod/stage:managethemes', $context) || has_capability('mod/stage:manageteachers', $context)) {
        $links[get_string('administration', 'mod_stage')] =
            new moodle_url('/mod/stage/administration.php', ['id' => $cm->id]);
    }

    if (empty($links)) {
        return '';
    }
    return html_writer::div(stage_render_actions($links, 'btn btn-secondary mr-1 mb-1'), 'stage-navlinks mb-3');
}

/**
 * Badge de statut « Complété » / « À compléter », utilisé partout dans le résumé de l'étudiant.
 *
 * @param bool $done
 * @return string HTML
 */
function stage_render_status_badge($done) {
    global $OUTPUT;

    return $OUTPUT->render_from_template('mod_stage/status_badge', [
        'done' => (bool) $done,
        'label' => get_string($done ? 'themedone' : 'themetodo', 'mod_stage'),
    ]);
}

/**
 * Construit les cellules « requis / retenu / reste à faire / statut » communes à tous les bilans
 * du résumé de l'étudiant (par thématique, par année, mobilité internationale).
 *
 * Le reste à faire est la donnée la plus utile à l'étudiant : elle évite d'avoir à soustraire
 * mentalement le retenu du requis sur chaque ligne. Sans exigence chiffrée, les trois colonnes
 * chiffrées n'ont pas de sens : seule la durée retenue est affichée.
 *
 * @param int $retained Durée retenue (validée DEVE).
 * @param int $required Durée requise, 0 si aucune exigence.
 * @param bool $done
 * @return array Quatre cellules : requis, retenu, reste, statut.
 */
function stage_render_progress_cells($retained, $required, $done) {
    if ($required <= 0) {
        return ['-', $retained, '-', '-'];
    }

    return [
        $required,
        $retained,
        $done ? '-' : ($required - $retained),
        stage_render_status_badge($done),
    ];
}

/**
 * En-têtes de colonnes communs aux tableaux de bilan du résumé de l'étudiant, à faire suivre des
 * cellules construites par stage_render_progress_cells().
 *
 * @return array
 */
function stage_progress_table_head() {
    return [
        get_string('requiredduration', 'mod_stage'),
        get_string('retainedduration', 'mod_stage'),
        get_string('remainingduration', 'mod_stage'),
        get_string('status', 'mod_stage'),
    ];
}

/**
 * Rend les actions de gestion possibles sur une saisie donnée, pour la DEVE ou l'enseignant
 * référent, dans la liste des stages du résumé d'un étudiant.
 *
 * Chaque action n'est proposée que si l'utilisateur a le droit correspondant ET que la saisie est
 * dans un état où elle a un sens : la page cible refuserait de toute façon, et proposer un bouton
 * qui mène à un refus ou à une page sans objet est pire que de ne rien proposer. Les droits sont
 * calculés une fois par étudiant par l'appelant (voir stage_print_student_dashboard()) plutôt
 * qu'ici, pour ne pas rejouer les mêmes requêtes à chaque ligne du tableau.
 *
 * @param stdClass $entry Saisie à évaluer.
 * @param stdClass $cm Course module.
 * @param context $context Contexte du module stage.
 * @param stdClass $rights Droits de l'utilisateur courant sur cet étudiant, tels que calculés par
 *                          stage_print_student_dashboard() : {register, validatedeve,
 *                          assignedteacher, viewdetail} (booléens).
 * @param bool|null $signedfile La convention signée est-elle déposée, si l'appelant l'a déjà lu
 *                              pour toute sa liste (voir stage_signed_convention_entryids()).
 * @return string HTML des boutons d'action, chaîne vide s'il n'y en a aucun.
 */
function stage_render_entry_management_actions(
    stdClass $entry,
    stdClass $cm,
    context $context,
    stdClass $rights,
    ?bool $signedfile = null
) {
    global $DB, $PAGE, $USER;

    $status = (int) $entry->status;
    $conventionstatus = (int) $entry->conventionstatus;
    $out = '';
    // À défaut d'être fournie, la présence de la convention signée est lue ici, une seule fois, et
    // seulement si un bouton en dépend.
    $hassignedfile = function () use (&$signedfile, $context, $entry) {
        if ($signedfile === null) {
            $signedfile = (bool) stage_get_signed_convention_file($context, $entry->id);
        }
        return $signedfile;
    };

    // Ce qui attend une action de l'utilisateur : mis en avant, c'est ce pour quoi il ouvre cette
    // page. Chaque état n'en ouvre qu'une seule. Le retour ramène sur la page courante (tableau de
    // pilotage, résumé d'un étudiant...), et non sur la liste de teacher.php/deve.php dont on ne
    // venait pas forcément.
    $out .= stage_render_actions([
        get_string('evaluate', 'mod_stage') =>
            $rights->assignedteacher && $status === STAGE_STATUS_EVAL_ETUDIANT
                ? new moodle_url('/mod/stage/teacher.php', ['id' => $cm->id, 'entryid' => $entry->id,
                    'returnurl' => $PAGE->url->out_as_local_url(false)]) : null,
        get_string('conventionteachervalidate', 'mod_stage') =>
            $conventionstatus === STAGE_CONVENTION_TEACHERPENDING
                && stage_convention_user_validations(
                    $DB->get_record('stage', ['id' => $entry->stageid], '*', MUST_EXIST),
                    $entry,
                    $context,
                    $USER->id
                ) !== []
                ? new moodle_url('/mod/stage/convention_teacher_validate.php', ['id' => $cm->id, 'entryid' => $entry->id,
                    'returnurl' => $PAGE->url->out_as_local_url(false)]) : null,
        get_string('requestconvention', 'mod_stage') =>
            $rights->register && stage_convention_request_allowed($entry, true)
                ? new moodle_url('/mod/stage/convention_request.php', ['id' => $cm->id, 'entryid' => $entry->id,
                    'returnurl' => $PAGE->url->out_as_local_url(false)]) : null,
        get_string('validate', 'mod_stage') =>
            $rights->validatedeve && $status === STAGE_STATUS_EVAL_ENSEIGNANT
                ? new moodle_url('/mod/stage/deve.php', ['id' => $cm->id, 'entryid' => $entry->id,
                    'returnurl' => $PAGE->url->out_as_local_url(false)]) : null,
        get_string('conventionreview', 'mod_stage') =>
            $rights->register && $conventionstatus === STAGE_CONVENTION_REQUESTED
                ? new moodle_url('/mod/stage/convention_review.php', ['id' => $cm->id, 'entryid' => $entry->id,
                    'returnurl' => $PAGE->url->out_as_local_url(false)]) : null,
        stage_convention_sign_label((int) $entry->stageid) =>
            $rights->register && $conventionstatus === STAGE_CONVENTION_EDITED
                ? new moodle_url('/mod/stage/convention_sign.php', ['id' => $cm->id, 'entryid' => $entry->id,
                    'returnurl' => $PAGE->url->out_as_local_url(false)]) : null,
    ], 'btn btn-sm btn-primary mr-1 mb-1', '');

    // Actions disponibles en permanence : consultation et retouches. Le retour ramène sur la page
    // courante (tableau de pilotage, résumé d'un étudiant...), et non sur une liste fixe dont on
    // ne venait pas forcément (voir aussi generateconvention/viewconvention ci-dessous).
    $out .= stage_render_actions([
        get_string('viewdetails', 'mod_stage') => $rights->viewdetail
            ? new moodle_url('/mod/stage/entrydetail.php', ['id' => $cm->id, 'entryid' => $entry->id,
                'returnurl' => $PAGE->url->out_as_local_url(false)]) : null,
        get_string('edit') => $rights->register
            ? new moodle_url('/mod/stage/register.php', ['id' => $cm->id, 'mode' => 'single', 'entryid' => $entry->id,
                'returnurl' => $PAGE->url->out_as_local_url(false)]) : null,
        get_string('generateconvention', 'mod_stage') =>
            $rights->register && stage_convention_can_be_generated($conventionstatus)
                ? new moodle_url('/mod/stage/convention.php', ['id' => $cm->id, 'entryid' => $entry->id,
                    'returnurl' => $PAGE->url->out_as_local_url(false)]) : null,
        // L'enseignant référent (sans le droit d'enregistrement des stages) ne fait que consulter
        // la convention déjà éditée par la DEVE, tant qu'elle n'est pas encore signée : au-delà,
        // c'est la convention signée ci-dessous qui prend le relais (voir convention.php).
        get_string('viewconvention', 'mod_stage') =>
            !$rights->register && $rights->assignedteacher && $conventionstatus === STAGE_CONVENTION_EDITED
                ? new moodle_url('/mod/stage/convention.php', ['id' => $cm->id, 'entryid' => $entry->id,
                    'returnurl' => $PAGE->url->out_as_local_url(false)]) : null,
        // Convention envoyée en signature électronique : l'enseignant référent suit où en sont
        // les signatures, en lecture seule (la DEVE y accède par l'action mise en avant ci-dessus).
        get_string('signvetfollow', 'mod_stage') =>
            !$rights->register && $rights->assignedteacher && $conventionstatus === STAGE_CONVENTION_EDITED
                && \mod_stage\local\signvet\manager::active_request((int) $entry->id)
                ? new moodle_url('/mod/stage/convention_signvet.php', ['id' => $cm->id, 'entryid' => $entry->id,
                    'returnurl' => $PAGE->url->out_as_local_url(false)]) : null,
        // Comme convention_signed.php, la convention signée est ouverte à la DEVE et à
        // l'enseignant référent de l'étudiant, mais pas à un simple droit de lecture.
        get_string('downloadsignedconvention', 'mod_stage') =>
            ($rights->register || $rights->assignedteacher)
                && $conventionstatus === STAGE_CONVENTION_SIGNED
                && $hassignedfile()
                    ? new moodle_url('/mod/stage/convention_signed.php', ['id' => $cm->id, 'entryid' => $entry->id])
                    : null,
        // Marquée signée sans son scan : la DEVE le dépose après coup.
        get_string('signvetdeposit', 'mod_stage') =>
            $rights->register && $conventionstatus === STAGE_CONVENTION_SIGNED
                && !$hassignedfile()
                    ? new moodle_url('/mod/stage/convention_sign.php', ['id' => $cm->id, 'entryid' => $entry->id,
                        'returnurl' => $PAGE->url->out_as_local_url(false)]) : null,
    ], 'btn btn-sm btn-secondary mr-1 mb-1', '');

    // Réinitialiser et annuler défont un travail déjà fait : en rouge et en dernier, comme dans la
    // liste de register.php, pour ne pas être cliquées à la place de « Modifier ». Le retour ramène
    // sur la page courante, comme les autres actions ci-dessus.
    if ($rights->register && $status !== STAGE_STATUS_ENREGISTRE) {
        $out .= html_writer::link(
            new moodle_url('/mod/stage/register.php', ['id' => $cm->id, 'mode' => 'reset', 'entryid' => $entry->id,
                'sesskey' => sesskey(), 'returnurl' => $PAGE->url->out_as_local_url(false)]),
            get_string('resetentry', 'mod_stage'),
            [
                'class' => 'btn btn-sm btn-outline-danger mr-1 mb-1',
                'onclick' => stage_confirm_onclick(get_string('confirmresetentry', 'mod_stage')),
            ]
        );
    }
    if ($rights->register && $status !== STAGE_STATUS_ANNULE) {
        $out .= html_writer::link(
            new moodle_url('/mod/stage/cancel_entry.php', ['id' => $cm->id, 'entryid' => $entry->id,
                'returnurl' => $PAGE->url->out_as_local_url(false)]),
            get_string('cancelentry', 'mod_stage'),
            ['class' => 'btn btn-sm btn-outline-danger mr-1 mb-1']
        );
    }

    return $out;
}

/**
 * Affiche l'avancement d'un étudiant (thématiques obligatoires et liste de ses saisies).
 * Utilisé par la page de l'étudiant lui-même (avec lien de saisie de l'auto-évaluation, si
 * $cm est fourni) et par le tableau de pilotage de la DEVE et des enseignants référents.
 *
 * L'information est présentée du général au particulier, en six sections : la synthèse (chiffres
 * clés du dossier), le bilan par année d'étude, le bilan par thématique obligatoire, l'obligation
 * de mobilité internationale, les documents d'objectifs des thématiques, puis le détail de chaque
 * stage saisi. Les bilans par année et par thématique tiennent chacun dans un seul tableau
 * (l'année ou la plage d'années est une colonne, non un titre de section) et affichent le reste à
 * faire plutôt que d'obliger l'étudiant à le calculer lui-même.
 *
 * La colonne d'actions de la liste des stages est déduite des droits de l'utilisateur courant sur
 * l'étudiant affiché (voir stage_render_entry_management_actions()) : la DEVE et l'enseignant
 * référent peuvent agir directement sur chaque stage depuis cette page, sans repasser par les
 * listes de register.php, deve.php ou teacher.php.
 *
 * @param stdClass $stage
 * @param int $userid
 * @param stdClass|null $cm Course module, pour afficher les liens d'action.
 * @param bool $selfevallink Affiche les actions de l'étudiant sur ses propres stages (demande de
 *                            convention, auto-évaluation) : page de l'étudiant lui-même uniquement.
 * @param bool $detaillink Conservé pour la compatibilité des appels : l'accès au détail en lecture
 *                          seule de chaque saisie découle désormais des droits de l'utilisateur,
 *                          comme les autres actions de gestion.
 * @return void
 */
function stage_print_student_dashboard(stdClass $stage, $userid, $cm = null, $selfevallink = false, $detaillink = false) {
    // Les bilans de la page (par thématique, par année, mobilité, stages complémentaires) relisent
    // chacun les stages, thématiques et durées requises de l'étudiant : sans cache, plusieurs
    // centaines de requêtes par affichage. Les données sont chargées une fois, comme pour le bilan
    // de promotion (voir \mod_stage\local\progress_cache), sauf si l'appelant l'a déjà fait. Un
    // cache armé par l'appelant pour d'autres étudiants n'est pas remplacé : les bilans de cet
    // étudiant interrogent alors la base, plus lentement mais sans priver l'appelant du sien.
    if (
        \mod_stage\local\progress_cache::covers($stage->id, $userid)
        || \mod_stage\local\progress_cache::active()
    ) {
        stage_print_student_dashboard_content($stage, $userid, $cm, $selfevallink, $detaillink);
        return;
    }
    \mod_stage\local\progress_cache::prime($stage->id, [$userid]);
    try {
        stage_print_student_dashboard_content($stage, $userid, $cm, $selfevallink, $detaillink);
    } finally {
        \mod_stage\local\progress_cache::clear();
    }
}

/**
 * Contenu du volet de suivi d'un étudiant (voir stage_print_student_dashboard()).
 *
 * @param stdClass $stage
 * @param int $userid
 * @param stdClass|null $cm Course module, pour afficher les liens d'action.
 * @param bool $selfevallink Affiche les actions de l'étudiant sur ses propres stages.
 * @param bool $detaillink Voir stage_print_student_dashboard().
 * @return void
 */
function stage_print_student_dashboard_content(
    stdClass $stage,
    $userid,
    $cm = null,
    $selfevallink = false,
    $detaillink = false
) {
    global $OUTPUT, $PAGE, $USER;

    $progress = stage_get_student_progress($stage->id, $userid);
    $mandatorythemes = array_filter($progress->themes, function ($t) {
        return $t->theme->mandatory;
    });
    // Bilan des objectifs par année d'étude (hors stages complémentaires) : les objectifs d'une
    // année sont atteints si sa durée totale, la durée de chacune de ses thématiques obligatoires
    // ET, à l'année avant laquelle elle est due le cas échéant, l'obligation de mobilité
    // internationale sont validées (voir stage_get_student_year_progress()).
    $yearprogress = stage_get_student_year_progress($stage->id, $userid);
    // Seules l'année d'étude courante et les précédentes sont présentées : les objectifs des
    // années suivantes ne sont pas encore exigibles, les afficher comme « à compléter » ne ferait
    // qu'alarmer inutilement l'étudiant. Tant que l'année courante n'est pas renseignée pour ce
    // stage (voir mod_form.php), toutes les années restent affichées.
    if (!empty($stage->currentstudyyear)) {
        $yearprogress = array_filter($yearprogress, function ($row) use ($stage) {
            return $row->studyyear <= $stage->currentstudyyear;
        });
    }
    // Bilan de l'obligation de mobilité internationale, commune à tous les stages (pas liée à une
    // thématique), avec l'année avant laquelle elle doit être satisfaite le cas échéant.
    $abroadprogress = stage_get_student_abroad_progress($stage->id, $userid);
    // Total des stages complémentaires (EP), à part : ne compte pas dans le décompte obligatoire.
    $complementary = stage_get_student_complementary_days($stage->id, $userid);

    // 1. Synthèse : les chiffres clés du dossier en tête, pour situer l'avancement d'un coup
    // d'œil avant d'entrer dans le détail. Ils étaient auparavant dispersés en bas de page.
    $themesdonecount = count(array_filter($mandatorythemes, function ($t) {
        return $t->done;
    }));
    $yearsdonecount = count(array_filter($yearprogress, function ($row) {
        return $row->done;
    }));

    echo $OUTPUT->heading(get_string('summary', 'mod_stage'), 4);
    $summarytable = new html_table();
    $summarytable->head = [get_string('summaryitem', 'mod_stage'), get_string('summaryvalue', 'mod_stage')];
    $summarytable->data[] = [
        get_string('summarytotaldays', 'mod_stage'),
        get_string('retaineddaysonly', 'mod_stage', $progress->totalretained),
    ];
    if (!empty($yearprogress)) {
        $summarytable->data[] = [
            get_string('summaryyearsdone', 'mod_stage'),
            $yearsdonecount . ' / ' . count($yearprogress) . ' '
                . stage_render_status_badge($yearsdonecount === count($yearprogress)),
        ];
    }
    if (!empty($mandatorythemes)) {
        $summarytable->data[] = [
            get_string('summarythemesdone', 'mod_stage'),
            $themesdonecount . ' / ' . count($mandatorythemes) . ' '
                . stage_render_status_badge($themesdonecount === count($mandatorythemes)),
        ];
    }
    if ($abroadprogress->required > 0 || $abroadprogress->studymobility !== null) {
        // Une mobilité d'études validée par la DEVE satisfait l'obligation à elle seule : elle est
        // citée avec son lieu à la place du décompte des jours de stage à l'étranger.
        $abroadsummary = $abroadprogress->studymobility !== null
            ? get_string('studymobilitysummary', 'mod_stage', s($abroadprogress->studymobility->location))
            : get_string(
                'progressofdays',
                'mod_stage',
                (object) ['retained' => $abroadprogress->retained, 'required' => $abroadprogress->required]
            );
        $summarytable->data[] = [
            get_string('summaryabroaddays', 'mod_stage'),
            $abroadsummary . ' ' . stage_render_status_badge($abroadprogress->done),
        ];
    }
    if ($complementary->total > 0) {
        $summarytable->data[] = [
            get_string('summarycomplementarydays', 'mod_stage'),
            get_string('retaineddaysonly', 'mod_stage', $complementary->total),
        ];
    }
    echo html_writer::table($summarytable);

    // 2. Bilan par année d'étude, en un seul tableau plutôt qu'un tableau et un titre par année :
    // l'année n'est rappelée que sur la première ligne de son groupe, et la colonne « Reste à
    // faire » évite d'avoir à soustraire soi-même le retenu du requis.
    if (!empty($yearprogress)) {
        echo $OUTPUT->heading(get_string('yeartotals', 'mod_stage'), 4);
        $yeartable = new html_table();
        $yeartable->head = array_merge(
            [get_string('studyyear', 'mod_stage'), get_string('objective', 'mod_stage')],
            stage_progress_table_head()
        );
        foreach ($yearprogress as $row) {
            $yearcell = html_writer::tag('strong', stage_studyyear_label($row->studyyear))
                . ' ' . stage_render_status_badge($row->done);
            $yeartable->data[] = array_merge(
                [$yearcell, html_writer::tag('strong', get_string('yeartotalobjective', 'mod_stage'))],
                stage_render_progress_cells($row->retained, $row->required, $row->totaldone)
            );
            foreach ($row->themes as $themerow) {
                $yeartable->data[] = array_merge(
                    ['', format_string($themerow->theme->name)],
                    stage_render_progress_cells($themerow->retained, $themerow->required, $themerow->done)
                );
            }
            if ($row->abroad !== null) {
                $yeartable->data[] = array_merge(
                    ['', get_string('abroadtotal', 'mod_stage')],
                    stage_render_progress_cells($row->abroad->retained, $row->abroad->required, $row->abroad->done)
                );
            }
            // Stages complémentaires (EP) de l'année : ligne à part, purement informative, ne
            // comptant pas dans le décompte des stages obligatoires (voir
            // stage_get_student_complementary_days()).
            if ($row->complementary > 0) {
                $yeartable->data[] = array_merge(
                    ['', html_writer::tag('em', get_string('complementarystages', 'mod_stage'))],
                    stage_render_progress_cells($row->complementary, 0, true)
                );
            }
        }
        echo html_writer::table($yeartable);
    }

    // 3. Bilan par thématique obligatoire, toutes années confondues : complète le bilan par année
    // ci-dessus en montrant aussi les thématiques sur lesquelles rien n'a encore été saisi. Un
    // seul tableau, avec la plage d'années en colonne plutôt qu'un titre par plage, et surtout
    // l'année limite de validation : c'est l'échéance qui compte pour l'étudiant, une thématique
    // bornée à une plage n'étant vérifiée qu'à sa dernière année (voir stage_theme_final_year()).
    echo $OUTPUT->heading(get_string('mandatorythemes', 'mod_stage'), 4);
    if (empty($mandatorythemes)) {
        echo $OUTPUT->notification(get_string('nomandatorythemes', 'mod_stage'), 'info');
    } else {
        $themetable = new html_table();
        $themetable->head = array_merge(
            [
                get_string('theme', 'mod_stage'),
                get_string('studyyear', 'mod_stage'),
                get_string('completebyyear', 'mod_stage'),
            ],
            stage_progress_table_head(),
            $cm ? [get_string('themeobjectives', 'mod_stage')] : []
        );
        foreach ($mandatorythemes as $t) {
            $finalyear = stage_theme_final_year($t->theme);
            $themetable->data[] = array_merge(
                [
                    format_string($t->theme->name),
                    stage_studyyear_range_label($t->theme->minstudyyear, $t->theme->maxstudyyear),
                    $finalyear !== null ? stage_studyyear_label($finalyear) : '-',
                ],
                stage_render_progress_cells($t->retained, $t->requiredduration, $t->done),
                $cm ? [html_writer::link(
                    new moodle_url('/mod/stage/theme_objectives_view.php', [
                        'id' => $cm->id, 'themeid' => $t->theme->id,
                        'returnurl' => $PAGE->url->out_as_local_url(false),
                    ]),
                    get_string('viewthemeobjectives', 'mod_stage'),
                    ['class' => 'btn btn-sm btn-outline-primary',
                        'aria-label' => get_string('themeobjectives', 'mod_stage') . ' : ' . format_string($t->theme->name)]
                )] : []
            );
        }
        echo html_writer::table($themetable);
    }

    // 4. Obligation de mobilité internationale : rappelée à part, avec la consigne de la DEVE et
    // l'année avant laquelle elle doit être satisfaite (elle figure aussi dans le bilan de cette
    // année-là ci-dessus, comme condition de sa validation).
    // La DEVE peut y valider une mobilité d'études (case à cocher et lieu), qui satisfait
    // l'obligation sans stage à l'étranger (voir stage_set_student_study_mobility()).
    $candevestudymobility = $cm && $userid != $USER->id
        && has_capability('mod/stage:validatedeve', context_module::instance($cm->id));
    if ($abroadprogress->required > 0 || $abroadprogress->studymobility !== null || $candevestudymobility) {
        echo $OUTPUT->heading(get_string('abroadtotal', 'mod_stage'), 4);
        if (!empty($stage->abroadrule)) {
            echo html_writer::tag('p', format_text($stage->abroadrule, FORMAT_PLAIN), ['class' => 'text-muted']);
        }
        if ($abroadprogress->required > 0) {
            $abroadtable = new html_table();
            $abroadtable->head = array_merge(
                [get_string('abroadbeforeyear', 'mod_stage')],
                stage_progress_table_head()
            );
            $abroadtable->data[] = array_merge(
                [$abroadprogress->beforeyear > 0 ? stage_studyyear_label($abroadprogress->beforeyear) : '-'],
                stage_render_progress_cells($abroadprogress->retained, $abroadprogress->required, $abroadprogress->done)
            );
            echo html_writer::table($abroadtable);
        }
        if ($candevestudymobility) {
            echo stage_render_study_mobility_form($cm, $userid, $abroadprogress->studymobility);
        } else if ($abroadprogress->studymobility !== null) {
            echo $OUTPUT->notification(
                get_string('studymobilitysummary', 'mod_stage', s($abroadprogress->studymobility->location)),
                'success'
            );
        }
    }

    $themes = stage_get_themes($stage->id);

    // Les objectifs des thématiques obligatoires s'ouvrent depuis leur ligne ci-dessus.
    // Conserver l'accès aux documents des éventuelles thématiques complémentaires.
    if ($cm) {
        $optionalthemes = array_filter($themes, function ($theme) {
            return empty($theme->mandatory);
        });
        echo stage_render_theme_objectives_section(context_module::instance($cm->id), $cm, $optionalthemes);
    }

    // 6. Détail de chaque stage saisi.
    echo $OUTPUT->heading(get_string('allmystages', 'mod_stage'), 4);
    $entries = stage_get_student_entries($stage->id, $userid);

    // Droits de l'utilisateur courant sur les stages de cet étudiant, calculés une seule fois
    // ici : l'attribution d'un enseignant référent porte sur l'étudiant, pas sur chaque saisie,
    // et la rejouer à chaque ligne du tableau multiplierait les requêtes pour rien.
    $context = $cm ? context_module::instance($cm->id) : null;
    $rights = (object) [
        'register' => false, 'validatedeve' => false, 'assignedteacher' => false, 'viewdetail' => false,
    ];
    if ($context) {
        $rights->register = has_capability('mod/stage:registerstages', $context);
        $rights->validatedeve = has_capability('mod/stage:validatedeve', $context);
        $rights->assignedteacher = has_capability('mod/stage:evaluateteacher', $context)
            && array_key_exists($userid, stage_get_assigned_students($stage->id, $USER->id));
        // Même condition que entrydetail.php : ni la capacité d'enregistrer les stages ni celle
        // de les valider n'y donnent accès à elles seules.
        $rights->viewdetail = has_capability('mod/stage:viewall', $context) || $rights->assignedteacher;
    }
    $canmanage = $rights->register || $rights->validatedeve || $rights->assignedteacher || $rights->viewdetail;
    $showactions = $cm && ($selfevallink || $detaillink || $canmanage);

    $table = new html_table();
    $table->head = [
        get_string('theme', 'mod_stage'),
        get_string('studyyear', 'mod_stage'),
        get_string('structure', 'mod_stage'),
        get_string('abroad', 'mod_stage'),
        get_string('declaredduration', 'mod_stage'),
        get_string('retainedduration', 'mod_stage'),
        get_string('status', 'mod_stage'),
        get_string('conventionstatus', 'mod_stage'),
    ];
    if ($showactions) {
        $table->head[] = get_string('actions', 'mod_stage');
    }
    // Une ligne sur fond distinct pour chaque stage à l'étranger, pour les repérer d'un coup
    // d'œil dans la liste (voir aussi la colonne dédiée, avec le pays s'il est renseigné).
    $table->rowclasses = [];
    // Conventions en cours de signature électronique, lues en une requête pour tout le tableau :
    // sans cette étiquette, « Éditée » se lit comme une convention à imprimer et faire signer.
    $signing = \mod_stage\local\signvet\manager::entries_in_signature(array_column($entries, 'id'));
    // De même pour les conventions signées déposées et les demandes de signature électronique,
    // qui ne servent qu'aux boutons d'action : une requête chacune, au lieu d'une ou deux par stage.
    $signedfiles = [];
    $signaturerequested = [];
    if ($showactions && $context) {
        $signedfiles = stage_signed_convention_entryids($context, array_column($entries, 'id'));
        $signaturerequested = \mod_stage\local\signvet\manager::entries_with_requests(array_column($entries, 'id'));
    }
    foreach ($entries as $entry) {
        $theme = $themes[$entry->themeid] ?? null;
        $themename = $theme ? format_string($theme->name) : '-';
        $abroadcell = !empty($entry->abroad)
            ? html_writer::span(
                '🌍 ' . ($entry->country !== '' ? s($entry->country) : get_string('abroad', 'mod_stage')),
                'badge badge-info'
            )
            : '-';
        $table->rowclasses[] = !empty($entry->abroad) ? 'table-info' : '';
        $badge = html_writer::span(stage_status_label($entry->status), 'badge ' . stage_status_badgeclass($entry->status));
        $conventionbadge = html_writer::span(
            stage_convention_status_label($entry->conventionstatus),
            'badge ' . stage_convention_status_badgeclass($entry->conventionstatus)
        );
        if (isset($signing[$entry->id])) {
            $conventionbadge .= ' ' . html_writer::span(
                get_string('signvetbadge', 'mod_stage'),
                'badge badge-info bg-info text-white'
            );
        }
        // Demande refusée : le motif sous le statut, sans avoir à rouvrir la demande ni à
        // retrouver le courriel pour savoir quoi corriger.
        if (
            (int) $entry->conventionstatus === STAGE_CONVENTION_REJECTED
                && trim((string) $entry->conventionrejectcomment) !== ''
        ) {
            $conventionbadge .= html_writer::div(
                get_string('conventionrejectreason', 'mod_stage', s($entry->conventionrejectcomment)),
                'small text-danger mt-1'
            );
        }
        $row = [
            $themename,
            stage_studyyear_label($entry->studyyear),
            s($entry->structure),
            $abroadcell,
            $entry->declaredduration,
            $entry->retainedduration,
            $badge,
            $conventionbadge,
        ];
        if ($showactions) {
            // Les actions sont rendues en petits boutons plutôt qu'en liens séparés par des
            // barres verticales, pour rester lisibles quand il y en a plusieurs.
            $btn = ['class' => 'btn btn-sm btn-secondary mr-1 mb-1'];
            $actions = '';
            if ($selfevallink) {
                if (stage_convention_request_allowed($entry)) {
                    $actions .= html_writer::link(
                        new moodle_url('/mod/stage/student_register.php', ['id' => $cm->id, 'entryid' => $entry->id]),
                        get_string(
                            (int) $entry->conventionstatus === STAGE_CONVENTION_REJECTED
                                ? 'conventionfixrequest' : 'requestconvention',
                            'mod_stage'
                        ),
                        ['class' => 'btn btn-sm btn-primary mr-1 mb-1']
                    );
                } else if (stage_convention_is_signed($entry->conventionstatus)) {
                    // Avant le début du stage, l'auto-évaluation est refusée par entry.php : la
                    // date de début est annoncée à la place du bouton, un bouton qui mène à un
                    // refus étant pire que pas de bouton du tout.
                    $actions .= stage_entry_not_started_yet($entry)
                        ? html_writer::span(
                            get_string(
                                'selfevalfrom',
                                'mod_stage',
                                userdate($entry->datestart, get_string('strftimedate', 'langconfig'))
                            ),
                            'text-muted mr-1 mb-1 d-inline-block'
                        )
                        : html_writer::link(
                            new moodle_url('/mod/stage/entry.php', ['id' => $cm->id, 'entryid' => $entry->id]),
                            get_string('selfeval', 'mod_stage'),
                            $btn
                        );
                    // Le PDF de la convention signée n'existe que pour le circuit de gestion de
                    // convention de ce plugin (STAGE_CONVENTION_SIGNED), et seulement si la DEVE
                    // en a effectivement téléversé un (facultatif, voir convention_sign.php) : les
                    // stages enregistrés en masse (StageVet) n'en ont jamais.
                    if (
                        (int) $entry->conventionstatus === STAGE_CONVENTION_SIGNED
                            && isset($signedfiles[(int) $entry->id])
                    ) {
                        $actions .= html_writer::link(
                            new moodle_url('/mod/stage/convention_signed.php', ['id' => $cm->id, 'entryid' => $entry->id]),
                            get_string('downloadsignedconvention', 'mod_stage'),
                            $btn
                        );
                    }
                } else if ((int) $entry->conventionstatus === STAGE_CONVENTION_EDITED) {
                    // Convention éditée par la DEVE, prête à être imprimée et signée : l'étudiant
                    // peut déjà la consulter/télécharger, avant même sa signature.
                    $actions .= html_writer::link(
                        new moodle_url('/mod/stage/convention.php', ['id' => $cm->id, 'entryid' => $entry->id,
                            'returnurl' => $PAGE->url->out_as_local_url(false)]),
                        get_string('viewconvention', 'mod_stage'),
                        $btn
                    );
                }
                // Convention envoyée en signature électronique : l'étudiant suit où en sont les
                // signatures, sans pouvoir agir dessus.
                if (
                    in_array((int) $entry->conventionstatus, [STAGE_CONVENTION_EDITED, STAGE_CONVENTION_SIGNED], true)
                        && isset($signaturerequested[(int) $entry->id])
                ) {
                    $actions .= html_writer::link(
                        new moodle_url('/mod/stage/convention_signvet.php', ['id' => $cm->id, 'entryid' => $entry->id,
                            'returnurl' => $PAGE->url->out_as_local_url(false)]),
                        get_string('signvetfollow', 'mod_stage'),
                        $btn
                    );
                }
                // Convention seulement demandée (pas encore éditée par la DEVE) : rien à faire côté
                // étudiant pour l'instant, le badge de statut ci-dessus suffit à le renseigner.
            }
            // Actions de gestion de la DEVE et de l'enseignant référent : évaluer, valider,
            // relire la convention, modifier, annuler... selon leurs droits et l'état de la
            // saisie. Elles évitent d'avoir à repasser par les listes de register.php, deve.php
            // ou teacher.php pour agir sur le stage qu'on est justement en train de consulter.
            if ($canmanage) {
                $actions .= stage_render_entry_management_actions(
                    $entry,
                    $cm,
                    $context,
                    $rights,
                    isset($signedfiles[(int) $entry->id])
                );
            }
            $row[] = $actions !== '' ? $actions : '-';
        }
        $table->data[] = $row;
    }
    if (empty($table->data)) {
        echo $OUTPUT->notification(get_string('nostages', 'mod_stage'), 'info');
    } else {
        echo html_writer::table($table);
    }

    // Les totaux (durée retenue, stages complémentaires) sont désormais présentés dans la
    // synthèse en tête de page : inutile de les répéter ici.
}

/**
 * Retourne les informations de l'établissement d'enseignement (VetAgro Sup) affichées sur la
 * page 1 de la convention, éditables par la DEVE (voir convention_templates.php). Une valeur par
 * défaut ("VetAgro Sup", pas d'autre coordonnée) est utilisée tant que la DEVE n'a rien renseigné.
 *
 * @param stdClass $stage
 * @return stdClass {name, address, representative, representativetitle, phone, email, signatory,
 *                  signatoryemail}
 */
function stage_get_establishment_info(stdClass $stage) {
    return (object) [
        'name' => $stage->establishmentname ?: 'VetAgro Sup',
        'address' => $stage->establishmentaddress ?? '',
        'representative' => $stage->establishmentrepresentative ?? '',
        'representativetitle' => $stage->establishmentrepresentativetitle ?? '',
        'phone' => $stage->establishmentphone ?? '',
        'email' => $stage->establishmentemail ?? '',
        'signatory' => $stage->establishmentsignatory ?? '',
        'signatoryemail' => $stage->establishmentsignatoryemail ?? '',
    ];
}

/**
 * Enregistre les informations de l'établissement d'enseignement (VetAgro Sup) affichées sur la
 * page 1 de la convention.
 *
 * @param int $stageid
 * @param stdClass $data {establishmentname, establishmentaddress, establishmentrepresentative,
 *                        establishmentrepresentativetitle, establishmentphone, establishmentemail,
 *                        establishmentsignatory, establishmentsignatoryemail}
 * @return void
 */
function stage_save_establishment_info($stageid, stdClass $data) {
    global $DB;

    $DB->update_record('stage', (object) [
        'id' => $stageid,
        'establishmentname' => $data->establishmentname,
        'establishmentaddress' => $data->establishmentaddress,
        'establishmentrepresentative' => $data->establishmentrepresentative,
        'establishmentrepresentativetitle' => $data->establishmentrepresentativetitle,
        'establishmentphone' => $data->establishmentphone,
        'establishmentemail' => $data->establishmentemail,
        'establishmentsignatory' => $data->establishmentsignatory,
        'establishmentsignatoryemail' => trim((string) ($data->establishmentsignatoryemail ?? '')),
        'timemodified' => time(),
    ]);
}

/**
 * Liste les gabarits de convention disponibles pour un stage.
 *
 * @param int $stageid
 * @param string|null $lang Si fourni, ne retourne que les gabarits dans cette langue ('fr'/'en').
 * @return array
 */
function stage_get_convention_templates($stageid, $lang = null) {
    global $DB;

    $params = ['stageid' => $stageid];
    $where = 'stageid = :stageid';
    if ($lang !== null) {
        $where .= ' AND lang = :lang';
        $params['lang'] = $lang;
    }
    return $DB->get_records_select('stage_convention_template', $where, $params, 'name ASC');
}

/**
 * Liste les autres instances de mod_stage (généralement dans d'autres cours) depuis lesquelles
 * l'utilisateur courant peut importer thématiques, gabarits de convention, logos et informations
 * d'établissement (voir stage_import_from_stage()) : celles où il/elle a la capacité de gérer les
 * thématiques.
 *
 * @param int $excludestageid Instance courante, à exclure de la liste.
 * @return array int (stageid) => string (libellé "Cours - Activité")
 */
function stage_get_importable_stage_instances($excludestageid) {
    global $DB;

    $options = [];
    $stages = $DB->get_records_select('stage', 'id != :id', ['id' => $excludestageid], 'id ASC');
    foreach ($stages as $otherstage) {
        $cm = get_coursemodule_from_instance('stage', $otherstage->id, 0, false, IGNORE_MISSING);
        if (!$cm) {
            continue;
        }
        $context = context_module::instance($cm->id);
        if (!has_capability('mod/stage:managethemes', $context)) {
            continue;
        }
        $course = get_course($cm->course);
        $options[$otherstage->id] = format_string($course->fullname) . ' - ' . format_string($otherstage->name);
    }
    return $options;
}

/**
 * Liste les autres instances de mod_stage vers lesquelles l'utilisateur courant peut transférer
 * un étudiant et ses stages (voir transfer.php) : celles où il/elle a la capacité d'enregistrer
 * les stages, sans laquelle il ne pourrait de toute façon rien y gérer ensuite.
 *
 * @param int $excludestageid Instance courante, à exclure de la liste.
 * @return array int (stageid) => string (libellé "Cours - Activité")
 */
function stage_get_transfer_target_instances($excludestageid) {
    global $DB;

    $options = [];
    $stages = $DB->get_records_select('stage', 'id != :id', ['id' => $excludestageid], 'id ASC');
    foreach ($stages as $otherstage) {
        $cm = get_coursemodule_from_instance('stage', $otherstage->id, 0, false, IGNORE_MISSING);
        if (!$cm) {
            continue;
        }
        if (!has_capability('mod/stage:registerstages', context_module::instance($cm->id))) {
            continue;
        }
        $course = get_course($cm->course);
        $options[$otherstage->id] = format_string($course->fullname) . ' - ' . format_string($otherstage->name);
    }
    return $options;
}

/**
 * Étudiants proposés au transfert depuis une instance : les inscrits, mais aussi ceux qui n'y sont
 * plus inscrits et y ont encore des stages. Un redoublant est souvent désinscrit de son ancienne
 * promotion avant que ses stages ne soient transférés ; il doit rester transférable.
 *
 * @param int $stageid Instance source.
 * @param context $context Contexte du module source.
 * @return array int (userid) => string (libellé)
 */
function stage_get_transfer_students($stageid, context $context) {
    global $DB;

    $students = [];
    foreach (stage_get_enrolled_students($context) as $student) {
        $students[$student->id] = fullname($student);
    }
    $entryuserids = $DB->get_fieldset_select('stage_entry', 'DISTINCT userid', 'stageid = ?', [$stageid]);
    $missing = array_diff(array_map('intval', $entryuserids), array_keys($students));
    if ($missing) {
        [$insql, $inparams] = $DB->get_in_or_equal($missing);
        $formerstudents = $DB->get_records_select('user', "id $insql AND deleted = 0", $inparams, 'lastname, firstname');
        foreach ($formerstudents as $formerstudent) {
            $students[$formerstudent->id] = get_string('transferformerstudent', 'mod_stage', fullname($formerstudent));
        }
    }
    return $students;
}

/**
 * Prépare le transfert d'un étudiant et de ses stages vers une autre instance de l'activité
 * (généralement dans un autre cours) : établit la correspondance des références propres à
 * l'instance source, et relève ce qui empêche ou complique le transfert.
 *
 * Les stages sont déplacés, non copiés : leurs identifiants sont conservés, si bien que tout ce
 * qui y est rattaché (plages, jours de stage, détails de convention, réponses) suit sans être
 * recopié. Doivent en revanche être retraduites les références qui appartiennent à l'instance
 * source et n'ont pas le même identifiant dans la cible : thématique, gabarit de convention, et
 * questions auxquelles répondent les évaluations. Le rapprochement se fait sur le nom, normalisé
 * comme à l'import StageVet (voir stage_normalize_name()).
 *
 * Rien n'est modifié ici : la fonction ne fait que calculer le plan, que transfer.php montre à la
 * DEVE avant confirmation et que stage_execute_student_transfer() applique tel quel.
 *
 * @param stdClass $sourcestage
 * @param stdClass $targetstage
 * @param int $userid Étudiant à transférer.
 * @return stdClass {entries, thememap, templatemap, questionmap, checklistmap, unmatchedthemes,
 *                  unmatchedtemplates, droppedanswers, referentteachers, blockers, warnings}
 */
function stage_plan_student_transfer(stdClass $sourcestage, stdClass $targetstage, $userid) {
    global $DB;

    $plan = (object) [
        'entries' => stage_get_student_entries($sourcestage->id, $userid),
        'thememap' => [],
        'templatemap' => [],
        'questionmap' => [],
        'checklistmap' => [],
        'unmatchedthemes' => [],
        'unmatchedtemplates' => [],
        'droppedanswers' => 0,
        'reportfiles' => 0,
        'referentteachers' => [],
        'blockers' => [],
        'warnings' => [],
    ];

    if (empty($plan->entries)) {
        $plan->blockers[] = get_string('transfernoentries', 'mod_stage');
        return $plan;
    }

    // Une convention en cours de signature électronique se suit dans l'activité où elle a été
    // envoyée (liens des courriels, réglages Sign.vet de l'activité) : elle est menée à son terme
    // ou annulée avant le transfert.
    $signing = \mod_stage\local\signvet\manager::entries_in_signature(array_keys($plan->entries));
    if ($signing) {
        $plan->blockers[] = get_string('transfersignvetactive', 'mod_stage', count($signing));
    }

    // L'étudiant doit être inscrit au cours cible : les tableaux de bord et le bilan de promotion
    // parcourent les inscrits, des stages rattachés à un non-inscrit n'y apparaîtraient nulle part.
    $targetcm = get_coursemodule_from_instance('stage', $targetstage->id, 0, false, MUST_EXIST);
    $targetcontext = context_module::instance($targetcm->id);
    $targetcourse = get_course($targetcm->course);
    if (!is_enrolled($targetcontext, $userid)) {
        $plan->blockers[] = get_string('transfernotenrolled', 'mod_stage', format_string($targetcourse->fullname));
    }

    // Thématiques : rapprochées par nom. Sans correspondance, le stage perdrait son rattachement
    // et fausserait le bilan de l'étudiant dans la cible : le transfert est refusé plutôt que
    // d'être fait à moitié. Un nom porté par plusieurs thématiques de la cible n'est pas une
    // correspondance : le stage serait rattaché à l'une d'elles au hasard.
    $targetthemesbyname = [];
    foreach (stage_get_themes($targetstage->id) as $targettheme) {
        $targetthemesbyname[stage_normalize_name($targettheme->name)][] = $targettheme;
    }
    $sourcethemes = stage_get_themes($sourcestage->id);
    foreach ($plan->entries as $entry) {
        if (array_key_exists($entry->themeid, $plan->thememap)) {
            continue;
        }
        $sourcetheme = $sourcethemes[$entry->themeid] ?? null;
        $candidates = $sourcetheme ? ($targetthemesbyname[stage_normalize_name($sourcetheme->name)] ?? []) : [];
        $match = count($candidates) === 1 ? reset($candidates) : null;
        $plan->thememap[$entry->themeid] = $match ? $match->id : null;
        if (!$match) {
            $plan->unmatchedthemes[] = $sourcetheme ? format_string($sourcetheme->name) : (string) $entry->themeid;
        }
    }
    if (!empty($plan->unmatchedthemes)) {
        $plan->blockers[] = get_string(
            'transferunmatchedthemes',
            'mod_stage',
            implode(', ', $plan->unmatchedthemes)
        );
    }

    // Gabarits de convention : rapprochés par nom et langue. Sans correspondance, le gabarit est
    // simplement oublié — la convention déjà signée reste disponible, seule sa regénération en PDF
    // ne serait plus possible sans rechoisir un gabarit.
    $targettemplatesbyname = [];
    foreach (stage_get_convention_templates($targetstage->id) as $targettemplate) {
        $targettemplatesbyname[stage_normalize_name($targettemplate->name) . '|' . $targettemplate->lang][] =
            $targettemplate;
    }
    $sourcetemplates = stage_get_convention_templates($sourcestage->id);
    foreach ($plan->entries as $entry) {
        if (empty($entry->conventiontemplateid) || array_key_exists($entry->conventiontemplateid, $plan->templatemap)) {
            continue;
        }
        $sourcetemplate = $sourcetemplates[$entry->conventiontemplateid] ?? null;
        $key = $sourcetemplate
            ? stage_normalize_name($sourcetemplate->name) . '|' . $sourcetemplate->lang : null;
        $candidates = $key !== null ? ($targettemplatesbyname[$key] ?? []) : [];
        $match = count($candidates) === 1 ? reset($candidates) : null;
        $plan->templatemap[$entry->conventiontemplateid] = $match ? $match->id : null;
        if (!$match) {
            $plan->unmatchedtemplates[] = $sourcetemplate
                ? format_string($sourcetemplate->name) : (string) $entry->conventiontemplateid;
        }
    }
    if (!empty($plan->unmatchedtemplates)) {
        $plan->warnings[] = get_string(
            'transferunmatchedtemplates',
            'mod_stage',
            implode(', ', array_unique($plan->unmatchedtemplates))
        );
    }

    // Questions d'évaluation : les réponses déjà saisies pointent vers les questions de la
    // thématique source. Elles sont rapprochées, dans la thématique cible correspondante, sur le
    // type d'évaluation et le nom ; celles qui n'ont pas d'équivalent sont supprimées, faute de
    // quoi elles renverraient à des questions d'une autre instance.
    foreach ($plan->thememap as $sourcethemeid => $targetthemeid) {
        if (!$targetthemeid) {
            continue;
        }
        // Les trois types d'évaluation, le maître de stage compris : ses réponses sont des
        // réponses comme les autres et seraient sinon supprimées faute d'équivalent trouvé.
        // Comme pour les objectifs, seules les correspondances uniques des deux côtés sont
        // retenues, et une question cible ne reçoit jamais deux réponses d'un même stage (l'index
        // unique entryid-questionid ferait échouer le transfert). La question cible doit aussi
        // accepter les réponses de la question source (même type, ou type compatible, voir
        // stage_question_type_change_allowed()) : sinon ses réponses y deviendraient illisibles et
        // sont comptées parmi les réponses abandonnées.
        $usedtargets = [];
        foreach (array_keys(stage_evallist_fields()) as $evaltype) {
            $targetquestions = [];
            $targettypes = [];
            foreach (stage_get_questions($targetthemeid, $evaltype) as $targetquestion) {
                $targetquestions[stage_normalize_name($targetquestion->name)][] = $targetquestion->id;
                $targettypes[$targetquestion->id] = $targetquestion->qtype;
            }
            // Côté source, les questions auxquelles les stages transférés ont répondu comptent
            // aussi, même si la thématique a changé de liste depuis.
            $themeentryids = array_keys(array_filter($plan->entries, fn($entry) => (int) $entry->themeid === (int) $sourcethemeid));
            $sourcequestions = [];
            $candidates = stage_get_questions($sourcethemeid, $evaltype)
                + stage_get_answered_questions($themeentryids, $evaltype);
            foreach ($candidates as $sourcequestion) {
                $sourcequestions[stage_normalize_name($sourcequestion->name)][] = $sourcequestion->id;
            }
            foreach ($sourcequestions as $name => $questionids) {
                $targetids = $targetquestions[$name] ?? [];
                $unique = count($questionids) === 1 && count($targetids) === 1 && !isset($usedtargets[$targetids[0]])
                    && stage_question_type_change_allowed($candidates[$questionids[0]]->qtype, $targettypes[$targetids[0]]);
                foreach ($questionids as $questionid) {
                    if (array_key_exists($questionid, $plan->questionmap[$sourcethemeid] ?? [])) {
                        continue;
                    }
                    $plan->questionmap[$sourcethemeid][$questionid] = $unique ? $targetids[0] : null;
                }
                if ($unique) {
                    $usedtargets[$targetids[0]] = true;
                }
            }
        }

        // Les objectifs appartiennent eux aussi à une thématique. Seules les correspondances
        // uniques sont sûres : deux objectifs de même nom ne doivent pas fusionner leurs réponses.
        $sourceitems = [];
        $targetitems = [];
        foreach (stage_get_theme_checklist($sourcethemeid) as $item) {
            $sourceitems[stage_normalize_name($item->name)][] = $item->id;
        }
        foreach (stage_get_theme_checklist($targetthemeid) as $item) {
            $targetitems[stage_normalize_name($item->name)][] = $item->id;
        }
        foreach ($sourceitems as $name => $itemids) {
            if (count($itemids) === 1 && count($targetitems[$name] ?? []) === 1) {
                $plan->checklistmap[$itemids[0]] = $targetitems[$name][0];
            }
        }
    }
    $entryids = array_keys($plan->entries);
    if (!empty($entryids)) {
        [$insql, $inparams] = $DB->get_in_or_equal($entryids, SQL_PARAMS_NAMED);
        foreach ($DB->get_records_select('stage_answer', "entryid $insql", $inparams) as $answer) {
            $sourcethemeid = $plan->entries[$answer->entryid]->themeid;
            if (empty($plan->questionmap[$sourcethemeid][$answer->questionid])) {
                $plan->droppedanswers++;
            }
        }
        $unmatchedchecklist = 0;
        foreach ($DB->get_records_select('stage_entry_checklist', "entryid $insql", $inparams) as $answer) {
            if (empty($plan->checklistmap[$answer->itemid])) {
                $unmatchedchecklist++;
            }
        }
        if ($unmatchedchecklist > 0) {
            $plan->blockers[] = get_string('transferunmatchedchecklist', 'mod_stage', $unmatchedchecklist);
        }
    }
    if ($plan->droppedanswers > 0) {
        $plan->warnings[] = get_string('transferdroppedanswers', 'mod_stage', $plan->droppedanswers);
    }

    // Rapports de stage déposés : ils suivent la saisie (leur zone de fichiers est indexée sur
    // l'identifiant de la saisie) mais changent de contexte de module, ce que fait
    // stage_execute_student_transfer(). Leur nombre est annoncé au récapitulatif, le transfert
    // n'étant pas réversible.
    $sourcecm = get_coursemodule_from_instance('stage', $sourcestage->id, 0, false, MUST_EXIST);
    $sourcecontext = context_module::instance($sourcecm->id);
    foreach ($plan->entries as $entry) {
        $plan->reportfiles += count(stage_get_report_files($sourcecontext, $entry->id));
    }

    // L'attribution des enseignants référents est propre au cours : elle n'est pas transférée,
    // les enseignants de la source n'étant en général pas inscrits au cours cible.
    $plan->referentteachers = array_map('fullname', stage_get_student_teachers($sourcestage->id, $userid));
    if (!empty($plan->referentteachers)) {
        $plan->warnings[] = get_string(
            'transferreferentteachers',
            'mod_stage',
            implode(', ', $plan->referentteachers)
        );
    }

    return $plan;
}

/**
 * Exécute le transfert préparé par stage_plan_student_transfer() : rattache les stages de
 * l'étudiant à l'instance cible, retraduit les références propres à l'instance et déplace les
 * conventions signées vers le contexte du module cible.
 *
 * Le tout dans une transaction : un transfert à moitié appliqué laisserait des stages rattachés à
 * une instance mais pointant vers les thématiques d'une autre.
 *
 * @param stdClass $sourcestage
 * @param context $sourcecontext Contexte du module source.
 * @param stdClass $targetstage
 * @param context $targetcontext Contexte du module cible.
 * @param int $userid
 * @param stdClass $plan Plan calculé par stage_plan_student_transfer(), sans bloquant.
 * @return int Nombre de stages transférés.
 */
function stage_execute_student_transfer(
    stdClass $sourcestage,
    context $sourcecontext,
    stdClass $targetstage,
    context $targetcontext,
    $userid,
    stdClass $plan
) {
    global $DB;

    if (!empty($plan->blockers)) {
        throw new moodle_exception('transferblocked', 'mod_stage');
    }
    $transaction = $DB->start_delegated_transaction();
    $fs = get_file_storage();
    $now = time();

    foreach ($plan->entries as $entry) {
        $update = (object) [
            'id' => $entry->id,
            'stageid' => $targetstage->id,
            'themeid' => $plan->thememap[$entry->themeid],
            'timemodified' => $now,
        ];
        if (!empty($entry->conventiontemplateid)) {
            $update->conventiontemplateid = $plan->templatemap[$entry->conventiontemplateid] ?: null;
        }
        $DB->update_record('stage_entry', $update);

        // Les réponses suivent le stage (même entryid) mais doivent désigner les questions de
        // l'instance cible ; celles sans équivalent sont supprimées.
        foreach ($DB->get_records('stage_answer', ['entryid' => $entry->id]) as $answer) {
            $targetquestionid = $plan->questionmap[$entry->themeid][$answer->questionid] ?? null;
            if ($targetquestionid) {
                $DB->update_record('stage_answer', (object) [
                    'id' => $answer->id, 'questionid' => $targetquestionid, 'timemodified' => $now,
                ]);
            } else {
                $DB->delete_records('stage_answer', ['id' => $answer->id]);
            }
        }

        foreach ($DB->get_records('stage_entry_checklist', ['entryid' => $entry->id]) as $answer) {
            $targetitemid = $plan->checklistmap[$answer->itemid] ?? null;
            if (!$targetitemid) {
                throw new moodle_exception('transferunmatchedchecklist', 'mod_stage', '', 1);
            }
            $DB->update_record('stage_entry_checklist', (object) [
                'id' => $answer->id, 'itemid' => $targetitemid, 'timemodified' => $now,
            ]);
        }

        // La convention signée et le rapport de stage sont stockés dans le contexte du module :
        // ils deviendraient inaccessibles depuis la cible s'ils restaient dans celui de la source.
        $entryareas = ['signedconvention', STAGE_REPORT_FILEAREA, STAGE_SIGNVET_DOCUMENT_FILEAREA,
            STAGE_SIGNVET_PROOF_FILEAREA];
        foreach ($entryareas as $filearea) {
            $areafiles = $fs->get_area_files($sourcecontext->id, 'mod_stage', $filearea, $entry->id, 'itemid', false);
            foreach ($areafiles as $file) {
                $fs->create_file_from_storedfile(['contextid' => $targetcontext->id], $file);
                $file->delete();
            }
        }
    }

    // L'attribution des enseignants référents est propre au cours : elle reste dans la source,
    // où elle continue de décrire l'année passée, et n'est pas recréée dans la cible.
    $DB->delete_records('stage_entry_teacher', ['stageid' => $sourcestage->id, 'studentid' => $userid]);

    // Vœux et affectations à un organisme proposé : ils appartiennent à la campagne de la promotion
    // quittée, où la place de l'étudiant est ainsi libérée.
    stage_placement_delete_users_data($sourcestage->id, [$userid]);

    // La mobilité d'études compte dans les jours à l'étranger de l'étudiant : elle le suit, sans
    // quoi il apparaissait en défaut dans la cible et la ligne restait orpheline dans la source.
    // Une mobilité déjà saisie dans la cible (index unique stageid, userid) est la plus récente :
    // elle est gardée.
    $mobility = $DB->get_record('stage_study_mobility', ['stageid' => $sourcestage->id, 'userid' => $userid]);
    if ($mobility) {
        if ($DB->record_exists('stage_study_mobility', ['stageid' => $targetstage->id, 'userid' => $userid])) {
            $DB->delete_records('stage_study_mobility', ['id' => $mobility->id]);
        } else {
            $DB->update_record('stage_study_mobility', (object) [
                'id' => $mobility->id, 'stageid' => $targetstage->id, 'timemodified' => $now,
            ]);
        }
    }

    $transaction->allow_commit();

    return count($plan->entries);
}

/**
 * Copie les thématiques d'une instance source vers une instance cible (nouvelles thématiques,
 * les originales ne sont pas modifiées). Les listes d'évaluation choisies par ces thématiques sont
 * copiées avec elles (voir stage_copy_evallist()), une seule fois chacune, et la copie de chaque
 * thématique choisit la copie de ses listes.
 *
 * Les objectifs de stage (documents à télécharger et check-list) font en revanche partie de la
 * définition de la thématique et suivent la copie : les documents seulement si les deux contextes
 * sont fournis, la check-list dans tous les cas.
 *
 * Une thématique dont la cible a déjà une homonyme (nom normalisé, voir stage_normalize_name())
 * n'est pas recopiée : relancer l'import ne doit pas dédoubler les thématiques, ce qui rendrait
 * ensuite ambigus les rapprochements par nom (imports, transfert d'étudiant).
 *
 * @param int $sourcestageid
 * @param int $targetstageid
 * @param context|null $sourcecontext Contexte du module source, pour copier les documents d'objectifs.
 * @param context|null $targetcontext Contexte du module cible, pour copier les documents d'objectifs.
 * @return int Nombre de thématiques copiées.
 */
function stage_import_themes($sourcestageid, $targetstageid, ?context $sourcecontext = null, ?context $targetcontext = null) {
    global $DB;

    $themes = stage_get_themes($sourcestageid);
    $existingnames = [];
    foreach (stage_get_themes($targetstageid) as $existing) {
        $existingnames[stage_normalize_name($existing->name)] = true;
    }
    $listmap = [];
    $questionmap = [];
    $copied = 0;
    foreach ($themes as $theme) {
        $namekey = stage_normalize_name($theme->name);
        if (isset($existingnames[$namekey])) {
            continue;
        }
        $existingnames[$namekey] = true;
        $copied++;
        $listfields = [];
        foreach (stage_evallist_fields() as $field) {
            $sourcelistid = (int) $theme->$field;
            if ($sourcelistid && !isset($listmap[$sourcelistid])) {
                $sourcelist = $DB->get_record('stage_evallist', ['id' => $sourcelistid, 'stageid' => $sourcestageid]);
                $listmap[$sourcelistid] = $sourcelist ? stage_copy_evallist($sourcelist, $targetstageid, $questionmap) : 0;
            }
            $listfields[$field] = $sourcelistid ? $listmap[$sourcelistid] : 0;
        }
        $newthemeid = $DB->insert_record('stage_theme', (object) array_merge($listfields, [
            'stageid' => $targetstageid,
            'name' => $theme->name,
            'description' => $theme->description,
            'mandatory' => $theme->mandatory,
            'requiredduration' => $theme->requiredduration,
            'minstudyyear' => $theme->minstudyyear,
            'maxstudyyear' => $theme->maxstudyyear,
            'sortorder' => $theme->sortorder,
            'visible' => $theme->visible,
            // Les réglages d'évaluation par le maître de stage et de dépôt du rapport font partie
            // de la définition de la thématique : sans eux, la copie repartirait des valeurs par
            // défaut (évaluation réactivée, rapport plus demandé) sans que rien ne le signale.
            // Les enseignants responsables, eux, ne sont pas copiés : comme les enseignants
            // référents, ils sont propres au cours (voir stage_execute_student_transfer()).
            'tutorevaluationenabled' => $theme->tutorevaluationenabled,
            'reportmode' => $theme->reportmode,
            // Organismes proposés : le réglage et la liste des organismes suivent la thématique. La
            // date de clôture des vœux, propre à la campagne de la promotion source, est à refixer.
            'placementenabled' => $theme->placementenabled,
            'placementchoices' => $theme->placementchoices,
            'placementofflist' => $theme->placementofflist,
            'placementmode' => $theme->placementmode,
            'timecreated' => time(),
            'timemodified' => time(),
        ]));
        stage_placement_copy_offers($theme->id, $newthemeid);
        foreach (stage_get_theme_durations($theme->id) as $studyyear => $requiredduration) {
            stage_set_theme_duration($newthemeid, $studyyear, $requiredduration);
        }
        foreach (stage_get_theme_checklist($theme->id) as $item) {
            $DB->insert_record('stage_theme_checklist', (object) [
                'themeid' => $newthemeid,
                'name' => $item->name,
                'description' => $item->description,
                'sortorder' => $item->sortorder,
                'timecreated' => time(),
                'timemodified' => time(),
            ]);
        }
        if ($sourcecontext && $targetcontext) {
            $fs = get_file_storage();
            foreach (stage_get_theme_objective_files($sourcecontext, $theme->id) as $sourcefile) {
                $fs->create_file_from_storedfile([
                    'contextid' => $targetcontext->id,
                    'itemid' => $newthemeid,
                ], $sourcefile);
            }
        }
    }
    return $copied;
}

/**
 * Copie une liste d'évaluation, et ses questions, dans une autre instance. Une question figurant
 * dans plusieurs listes copiées n'est copiée qu'une fois (voir $questionmap), et reste ainsi
 * partagée entre les copies comme elle l'était entre les originaux.
 *
 * @param stdClass $sourcelist
 * @param int $targetstageid
 * @param array $questionmap Question source => question copiée, complété au fil des copies.
 * @return int Identifiant de la liste copiée.
 */
function stage_copy_evallist(stdClass $sourcelist, $targetstageid, array &$questionmap) {
    global $DB;

    $now = time();
    $newlistid = $DB->insert_record('stage_evallist', (object) [
        'stageid' => $targetstageid,
        'evaltype' => $sourcelist->evaltype,
        'name' => $sourcelist->name,
        'timecreated' => $now,
        'timemodified' => $now,
    ]);
    foreach (stage_get_evallist_questions($sourcelist->id) as $question) {
        if (!isset($questionmap[$question->id])) {
            $copy = clone $question;
            unset($copy->id);
            $copy->stageid = $targetstageid;
            $copy->themeid = 0;
            $copy->timecreated = $now;
            $copy->timemodified = $now;
            $questionmap[$question->id] = $DB->insert_record('stage_question', $copy);
        }
        stage_add_evallist_question($newlistid, $questionmap[$question->id]);
    }
    return $newlistid;
}

/**
 * Copie les gabarits de convention (nom, langue, et le fichier PDF associé) d'une instance
 * source vers une instance cible. Un gabarit de même nom et de même langue déjà présent dans la
 * cible n'est pas recopié.
 *
 * @param context $sourcecontext Contexte du module source.
 * @param int $sourcestageid
 * @param context $targetcontext Contexte du module cible.
 * @param int $targetstageid
 * @return int Nombre de gabarits copiés.
 */
function stage_import_convention_templates(
    context $sourcecontext,
    $sourcestageid,
    context $targetcontext,
    $targetstageid
) {
    global $DB;

    $fs = get_file_storage();
    $templates = stage_get_convention_templates($sourcestageid);
    $existingkeys = [];
    foreach (stage_get_convention_templates($targetstageid) as $existing) {
        $existingkeys[stage_normalize_name($existing->name) . '|' . $existing->lang] = true;
    }
    $copied = 0;
    foreach ($templates as $template) {
        $key = stage_normalize_name($template->name) . '|' . $template->lang;
        if (isset($existingkeys[$key])) {
            continue;
        }
        $existingkeys[$key] = true;
        $copied++;
        $newtemplateid = $DB->insert_record('stage_convention_template', (object) [
            'stageid' => $targetstageid,
            'name' => $template->name,
            'lang' => $template->lang,
            'timecreated' => time(),
            'timemodified' => time(),
        ]);
        $sourcefile = stage_get_convention_template_file($sourcecontext, $template->id);
        if ($sourcefile) {
            $fs->create_file_from_storedfile([
                'contextid' => $targetcontext->id,
                'itemid' => $newtemplateid,
            ], $sourcefile);
        }
    }
    return $copied;
}

/**
 * Copie les deux logos (fichiers PNG) d'une instance source vers une instance cible, en
 * remplaçant ceux déjà présents sur l'instance cible s'il y en a.
 *
 * @param context $sourcecontext Contexte du module source.
 * @param context $targetcontext Contexte du module cible.
 * @return int Nombre de logos copiés (0 à 2).
 */
function stage_import_convention_logos(context $sourcecontext, context $targetcontext) {
    $fs = get_file_storage();
    $copied = 0;
    foreach (['left', 'right'] as $side) {
        $sourcefile = stage_get_convention_logo_file($sourcecontext, $side);
        if (!$sourcefile) {
            continue;
        }
        $filearea = $side === 'right' ? 'conventionlogoright' : 'conventionlogoleft';
        $fs->delete_area_files($targetcontext->id, 'mod_stage', $filearea, 0);
        $fs->create_file_from_storedfile([
            'contextid' => $targetcontext->id,
        ], $sourcefile);
        $copied++;
    }
    return $copied;
}

/**
 * Copie les informations de l'établissement d'enseignement d'une instance source vers une
 * instance cible (écrase celles déjà renseignées sur l'instance cible).
 *
 * @param int $sourcestageid
 * @param int $targetstageid
 * @return void
 */
function stage_import_establishment_info($sourcestageid, $targetstageid) {
    global $DB;

    $sourcestage = $DB->get_record('stage', ['id' => $sourcestageid], '*', MUST_EXIST);
    $info = stage_get_establishment_info($sourcestage);
    stage_save_establishment_info($targetstageid, (object) [
        'establishmentname' => $info->name,
        'establishmentaddress' => $info->address,
        'establishmentrepresentative' => $info->representative,
        'establishmentrepresentativetitle' => $info->representativetitle,
        'establishmentphone' => $info->phone,
        'establishmentemail' => $info->email,
        'establishmentsignatory' => $info->signatory,
        'establishmentsignatoryemail' => $info->signatoryemail,
    ]);
}

/**
 * Copie les textes personnalisés des courriels (voir stage_get_email_definitions()) d'une
 * instance source vers une instance cible.
 *
 * Contrairement aux thématiques et aux gabarits, ces textes ne s'ajoutent pas : il n'existe qu'un
 * texte par courriel et par instance. Chaque courriel personnalisé dans la source remplace donc
 * celui de la cible ; ceux que la source n'a pas personnalisés sont laissés tels quels dans la
 * cible plutôt que d'y effacer une personnalisation existante.
 *
 * @param int $sourcestageid
 * @param int $targetstageid
 * @return int Nombre de courriels personnalisés copiés.
 */
function stage_import_email_templates($sourcestageid, $targetstageid) {
    global $DB;

    $definitions = stage_get_email_definitions();
    $copied = 0;
    foreach ($DB->get_records('stage_email_template', ['stageid' => $sourcestageid]) as $template) {
        // Une clé inconnue est ignorée : elle proviendrait d'une version du plugin définissant un
        // courriel que celle-ci ne connaît pas, et n'aurait aucun effet dans la cible.
        if (!isset($definitions[$template->emailkey])) {
            continue;
        }
        // Une ligne source vide des deux côtés ne personnalise rien : la recopier effacerait la
        // personnalisation de la cible (stage_save_email_template() supprime alors la ligne),
        // c'est-à-dire l'inverse de ce que l'import annonce.
        if (trim((string) $template->subject) === '' && trim((string) $template->body) === '') {
            continue;
        }
        stage_save_email_template(
            $targetstageid,
            $template->emailkey,
            (string) $template->subject,
            (string) $template->body
        );
        $copied++;
    }

    return $copied;
}

/**
 * Importe, selon les options choisies, les thématiques, gabarits de convention, logos, textes
 * de courriels et/ou informations d'établissement d'une autre instance de mod_stage vers
 * l'instance courante (voir administration_import.php). L'appelant est responsable de vérifier au
 * préalable que l'utilisateur a la capacité de gérer les thématiques sur les deux instances.
 *
 * @param stdClass $sourcestage
 * @param context $sourcecontext
 * @param stdClass $targetstage
 * @param context $targetcontext
 * @param array $options ['themes' => bool, 'templates' => bool, 'logos' => bool, 'emails' => bool,
 *                        'establishment' => bool]
 * @return stdClass Résumé : {themes: int, templates: int, logos: int, emails: int,
 *                  establishment: bool}
 */
function stage_import_from_stage(
    stdClass $sourcestage,
    context $sourcecontext,
    stdClass $targetstage,
    context $targetcontext,
    array $options
) {
    global $DB;

    $result = (object) ['themes' => 0, 'templates' => 0, 'logos' => 0, 'emails' => 0, 'establishment' => false];
    // Sous le verrou de l'activité cible : les thématiques déjà présentes sont écartées d'après une
    // lecture faite avant la copie, et deux imports simultanés (deux membres de la DEVE) copiaient
    // sinon chacun toutes les thématiques. Tout ou rien : une erreur en cours de copie ne doit pas
    // laisser une moitié de thématiques.
    $lock = stage_get_activity_lock($targetstage->id);
    try {
        $result = stage_import_from_stage_locked($sourcestage, $sourcecontext, $targetstage, $targetcontext, $options, $result);
    } finally {
        $lock->release();
    }
    return $result;
}

/**
 * Copie d'un import depuis une autre activité, sous le verrou de l'activité cible (voir
 * stage_import_from_stage()).
 *
 * @param stdClass $sourcestage
 * @param context $sourcecontext
 * @param stdClass $targetstage
 * @param context $targetcontext
 * @param array $options Éléments à copier (themes, templates, logos, emails, establishment).
 * @param stdClass $result Compte rendu, complété.
 * @return stdClass
 */
function stage_import_from_stage_locked(
    stdClass $sourcestage,
    context $sourcecontext,
    stdClass $targetstage,
    context $targetcontext,
    array $options,
    stdClass $result
) {
    global $DB;

    $transaction = $DB->start_delegated_transaction();

    if (!empty($options['themes'])) {
        $result->themes = stage_import_themes($sourcestage->id, $targetstage->id, $sourcecontext, $targetcontext);
    }
    if (!empty($options['templates'])) {
        $result->templates = stage_import_convention_templates(
            $sourcecontext,
            $sourcestage->id,
            $targetcontext,
            $targetstage->id
        );
    }
    if (!empty($options['logos'])) {
        $result->logos = stage_import_convention_logos($sourcecontext, $targetcontext);
    }
    if (!empty($options['emails'])) {
        $result->emails = stage_import_email_templates($sourcestage->id, $targetstage->id);
    }
    if (!empty($options['establishment'])) {
        stage_import_establishment_info($sourcestage->id, $targetstage->id);
        $result->establishment = true;
    }
    $transaction->allow_commit();

    return $result;
}

/**
 * Liste les saisies suivies dans le circuit de gestion de convention de ce plugin, visibles par
 * la DEVE (exclut les stages sans convention, signées sur StageVet, et en attente de validation
 * par l'enseignant référent, hors de ce circuit ou pas encore transmises à la DEVE), avec
 * recherche par nom d'étudiant et tri, pour la page conventions.php (DEVE).
 *
 * @param int $stageid
 * @param string $search Nom d'étudiant recherché.
 * @param string $sort Une des clés : 'student', 'theme', 'status', 'requested'.
 * @param string $dir 'ASC' ou 'DESC'.
 * @param int $limitfrom Première ligne renvoyée (pagination en SQL).
 * @param int $limitnum Nombre de lignes renvoyées (0 : toutes).
 * @return array
 */
function stage_get_convention_entries(
    $stageid,
    $search = '',
    $sort = 'requested',
    $dir = 'DESC',
    $limitfrom = 0,
    $limitnum = 0
) {
    global $DB;

    [$wheresql, $params] = stage_convention_entries_where($stageid, $search);

    $sortmap = [
        'student' => 'u.lastname, u.firstname',
        'theme' => 't.name',
        'status' => 'e.conventionstatus',
        'requested' => 'e.conventionrequesttime',
    ];
    $dir = strtoupper($dir) === 'ASC' ? 'ASC' : 'DESC';
    $orderby = stage_sql_order($sortmap[$sort] ?? $sortmap['requested'], $dir);

    $sql = "SELECT e.*
              FROM {stage_entry} e
              JOIN {user} u ON u.id = e.userid
         LEFT JOIN {stage_theme} t ON t.id = e.themeid
             WHERE $wheresql
          ORDER BY $orderby, e.id DESC";

    return $DB->get_records_sql($sql, $params, (int) $limitfrom, (int) $limitnum);
}

/**
 * Nombre de saisies listées par stage_get_convention_entries().
 *
 * @param int $stageid
 * @param string $search
 * @return int
 */
function stage_count_convention_entries($stageid, $search = '') {
    global $DB;

    [$wheresql, $params] = stage_convention_entries_where($stageid, $search);
    return (int) $DB->count_records_sql(
        "SELECT COUNT(e.id)
           FROM {stage_entry} e
           JOIN {user} u ON u.id = e.userid
          WHERE $wheresql",
        $params
    );
}

/**
 * Clause WHERE et paramètres de stage_get_convention_entries() (alias e : stage_entry, u : user).
 *
 * @param int $stageid
 * @param string $search
 * @return array [string $wheresql, array $params]
 */
function stage_convention_entries_where($stageid, $search) {
    global $DB;

    $params = [
        'stageid' => $stageid, 'none' => STAGE_CONVENTION_NONE, 'signvet' => STAGE_CONVENTION_STAGEVET,
        'pending' => STAGE_CONVENTION_TEACHERPENDING,
    ];
    // "!= none" plutôt que "> none" : une convention refusée (statut -1) doit rester visible ici
    // (avec son motif) pour que la DEVE garde trace de la demande tant que l'étudiant ne l'a pas
    // corrigée et resoumise.
    $where = [
        'e.stageid = :stageid', 'e.conventionstatus != :none', 'e.conventionstatus != :signvet',
        'e.conventionstatus != :pending',
        // Une demande encore à traiter (demandée, éditée) d'un stage annulé n'attend plus rien de la
        // DEVE ; une convention signée ou refusée reste visible, pour mémoire.
        'NOT (e.status = :cancelled AND e.conventionstatus IN (:requested, :edited))',
    ];
    $params += [
        'cancelled' => STAGE_STATUS_ANNULE, 'requested' => STAGE_CONVENTION_REQUESTED, 'edited' => STAGE_CONVENTION_EDITED,
    ];

    if ($search !== '') {
        $fullname = $DB->sql_concat('u.firstname', "' '", 'u.lastname');
        $where[] = $DB->sql_like($fullname, ':search', false, false);
        $params['search'] = '%' . $DB->sql_like_escape($search) . '%';
    }

    return [implode(' AND ', $where), $params];
}

/**
 * Liste les demandes de convention qui attendent la validation d'un enseignant donné : comme
 * référent de ses étudiants attribués, ou comme responsable de la thématique du stage, selon ce que
 * l'activité exige (voir stage_convention_required_validators()). Une demande qu'il a déjà validée
 * à ce titre, et qui attend seulement l'autre validation, n'y figure plus.
 *
 * @param int $stageid
 * @param int $teacherid
 * @return array
 */
function stage_get_teacher_pending_convention_entries($stageid, $teacherid) {
    global $DB;

    $cm = get_coursemodule_from_instance('stage', $stageid, 0, false, IGNORE_MISSING);
    if (!$cm) {
        return [];
    }
    $context = context_module::instance($cm->id);
    $stage = $DB->get_record('stage', ['id' => $stageid], '*', MUST_EXIST);
    $assignedids = array_keys(stage_get_assigned_students($stageid, $teacherid));
    $themeids = array_keys(stage_get_teacher_themes($stageid, $teacherid));
    if (empty($assignedids) && empty($themeids)) {
        return [];
    }

    $params = ['stageid' => $stageid, 'pending' => STAGE_CONVENTION_TEACHERPENDING, 'cancelled' => STAGE_STATUS_ANNULE];
    $scope = [];
    if ($assignedids) {
        [$insql, $inparams] = $DB->get_in_or_equal($assignedids, SQL_PARAMS_NAMED, 'stud');
        $scope[] = "userid $insql";
        $params += $inparams;
    }
    if ($themeids) {
        [$insql, $inparams] = $DB->get_in_or_equal($themeids, SQL_PARAMS_NAMED, 'theme');
        $scope[] = "themeid $insql";
        $params += $inparams;
    }

    // Un stage annulé n'attend plus la validation de sa demande de convention.
    $entries = $DB->get_records_select(
        'stage_entry',
        'stageid = :stageid AND conventionstatus = :pending AND status <> :cancelled AND (' . implode(' OR ', $scope) . ')',
        $params,
        'conventionrequesttime ASC'
    );
    return array_filter(
        $entries,
        fn($entry) => stage_convention_user_validations($stage, $entry, $context, $teacherid) !== []
    );
}

/**
 * Langues proposées pour un gabarit de convention (et pour la demande de l'étudiant, qui en
 * hérite selon le gabarit choisi).
 *
 * @return array 'fr'/'en' => libellé
 */
function stage_convention_lang_options() {
    return [
        'fr' => get_string('conventionlang_fr', 'mod_stage'),
        'en' => get_string('conventionlang_en', 'mod_stage'),
    ];
}

/**
 * Libellé lisible d'une langue de convention.
 *
 * @param string $lang
 * @return string
 */
function stage_convention_lang_label($lang) {
    $options = stage_convention_lang_options();
    return $options[$lang] ?? $lang;
}

/**
 * Situations d'année d'étude proposées pour la case A1..A5 de la convention (année normale,
 * redoublant.e, ou dette d'UE).
 *
 * @param string|null $lang
 * @return array 'normal'/'redoublant'/'detteue' => libellé
 */
function stage_convention_yearsituation_options($lang = null) {
    return [
        'normal' => get_string_manager()->get_string('conventionyearsituation_normal', 'mod_stage', null, $lang),
        'redoublant' => get_string_manager()->get_string('conventionyearsituation_redoublant', 'mod_stage', null, $lang),
        'detteue' => get_string_manager()->get_string('conventionyearsituation_detteue', 'mod_stage', null, $lang),
    ];
}

/**
 * Libellé combinant une année d'étude (A1..A5) et la situation de l'étudiant (normale,
 * redoublant.e, dette d'UE), tel qu'affiché dans la case A de la convention. Voir
 * stage_convention_entry_year() pour l'année retenue.
 *
 * @param int $studyyear
 * @param string $yearsituation
 * @param string|null $lang
 * @return string
 */
function stage_convention_year_label($studyyear, $yearsituation, $lang = null) {
    $studyyear = (int) $studyyear;
    $base = $studyyear >= 1 && $studyyear <= 5 ? 'A' . $studyyear : stage_studyyear_label($studyyear, $lang);
    $situations = stage_convention_yearsituation_options($lang);
    if ($yearsituation === 'normal' || empty($yearsituation)) {
        return $base;
    }
    return $base . ' ' . ($situations[$yearsituation] ?? '');
}

/**
 * Année d'étude imprimée sur la convention d'un stage : celle que l'étudiant a choisie en déclarant
 * son stage (stage_entry.studyyear : N, N-1 pour une dette, N+1 par anticipation). À défaut (stage
 * ancien ou créé sans année), l'année minimale de la thématique, comme avant.
 *
 * @param stdClass $entry
 * @param stdClass|null $theme Thématique du stage, si elle existe encore.
 * @return int 0 si aucune année n'est connue.
 */
function stage_convention_entry_year(stdClass $entry, ?stdClass $theme) {
    if (!empty($entry->studyyear)) {
        return (int) $entry->studyyear;
    }
    return $theme ? (int) $theme->minstudyyear : 0;
}

/**
 * Types de stage proposés (obligatoire ou complémentaire / EP).
 *
 * @param string|null $lang
 * @return array 'obligatoire'/'complementaire' => libellé
 */
function stage_convention_stagetype_options($lang = null) {
    return [
        'obligatoire' => get_string_manager()->get_string('conventionstagetype_obligatoire', 'mod_stage', null, $lang),
        'complementaire' => get_string_manager()->get_string('conventionstagetype_complementaire', 'mod_stage', null, $lang),
    ];
}

/**
 * Définit le type (obligatoire ou complémentaire) d'une saisie de stage, à l'initiative de la
 * DEVE lors de son enregistrement ou de son édition (voir register.php). Crée un enregistrement
 * minimal dans stage_convention_detail si la saisie n'en a pas encore (cas courant d'un stage créé
 * directement par la DEVE, sans demande de convention par l'étudiant), sans toucher aux autres
 * champs s'il en existe déjà un.
 *
 * @param int $entryid
 * @param string $stagetype 'obligatoire' ou 'complementaire'
 * @return void
 */
function stage_set_entry_stagetype($entryid, $stagetype) {
    global $DB;

    // Même précaution que stage_save_convention_detail() : pas de seconde ligne de détail.
    $transaction = $DB->start_delegated_transaction();
    stage_lock_entry_row($entryid);
    $existing = stage_get_convention_detail($entryid);
    if ($existing) {
        if ($existing->stagetype !== $stagetype) {
            $existing->stagetype = $stagetype;
            $existing->timemodified = time();
            $DB->update_record('stage_convention_detail', $existing);
        }
    } else {
        $DB->insert_record('stage_convention_detail', (object) [
            'entryid' => $entryid,
            'stagetype' => $stagetype,
            'yearsituation' => 'normal',
            'timecreated' => time(),
            'timemodified' => time(),
        ]);
    }
    $transaction->allow_commit();
}

/**
 * Récupère les informations complémentaires de convention d'une saisie (coordonnées,
 * organisme d'accueil, tuteur, modalités, gratification, congés).
 *
 * @param int $entryid
 * @return stdClass|false
 */
function stage_get_convention_detail($entryid) {
    global $DB;

    return $DB->get_record('stage_convention_detail', ['entryid' => $entryid]);
}

/**
 * Retourne le type (obligatoire ou complementaire) de chaque saisie, indexé par id de saisie.
 * Une saisie sans information de convention (par exemple enregistrée directement par la DEVE) est
 * considérée obligatoire par défaut. Les stages complémentaires ne comptent pas dans le bilan des
 * durées obligatoires (par thématique et par année).
 *
 * @param array $entryids
 * @return array int => 'obligatoire'|'complementaire'
 */
function stage_get_entry_stagetypes(array $entryids) {
    global $DB;

    $cached = \mod_stage\local\progress_cache::stagetypes($entryids);
    if ($cached !== null) {
        return $cached;
    }

    $stagetypes = [];
    foreach ($entryids as $entryid) {
        $stagetypes[$entryid] = 'obligatoire';
    }
    if (empty($entryids)) {
        return $stagetypes;
    }
    // Par paquets, pour rester sous la limite de paramètres des bases de données.
    foreach (array_chunk(array_values($entryids), STAGE_SQL_CHUNK) as $chunk) {
        [$insql, $inparams] = $DB->get_in_or_equal($chunk);
        $details = $DB->get_records_select('stage_convention_detail', "entryid $insql", $inparams, '', 'entryid, stagetype');
        foreach ($details as $detail) {
            $stagetypes[$detail->entryid] = $detail->stagetype;
        }
    }
    return $stagetypes;
}

/**
 * Calcule, pour un étudiant, la durée retenue (validée DEVE) des stages complémentaires (EP),
 * globale et par année d'étude. Les stages complémentaires ne comptent pas dans le bilan des
 * durées obligatoires (voir stage_get_student_year_progress()), mais sont affichés à part, à
 * titre informatif, dans le bilan par année et le total final de l'étudiant.
 *
 * @param int $stageid
 * @param int $userid
 * @return stdClass {total, byyear} 'byyear' est un tableau année => jours
 */
function stage_get_student_complementary_days($stageid, $userid) {
    $entries = stage_get_student_entries($stageid, $userid);
    $stagetypes = stage_get_entry_stagetypes(array_keys($entries));

    $total = 0;
    $byyear = [];
    foreach ($entries as $entry) {
        if (($stagetypes[$entry->id] ?? 'obligatoire') !== 'complementaire') {
            continue;
        }
        if ($entry->status != STAGE_STATUS_VALIDE_DEVE) {
            continue;
        }
        $year = (int) $entry->studyyear;
        $byyear[$year] = ($byyear[$year] ?? 0) + $entry->retainedduration;
        $total += $entry->retainedduration;
    }

    return (object) ['total' => $total, 'byyear' => $byyear];
}

/**
 * Numéro SIRET débarrassé de ses espaces et séparateurs (points, tirets), tel qu'il est stocké.
 *
 * @param string|null $raw
 * @return string Chaîne vide si rien n'a été saisi.
 */
function stage_normalize_siret($raw) {
    return preg_replace('/[\s.\-]+/u', '', trim((string) $raw));
}

/**
 * Vrai si un numéro SIRET (normalisé) est plausible : 14 chiffres dont la clé de Luhn est juste.
 * Les établissements de La Poste (SIREN 356000000) peuvent faire exception : la somme de leurs
 * chiffres est alors un multiple de 5 (le siège, lui, suit la clé de Luhn).
 *
 * @param string $siret
 * @return bool
 */
function stage_siret_valid($siret) {
    if (!preg_match('/^\d{14}$/', $siret)) {
        return false;
    }
    $sum = 0;
    foreach (str_split(strrev($siret)) as $index => $digit) {
        $value = (int) $digit * ($index % 2 === 1 ? 2 : 1);
        $sum += $value > 9 ? $value - 9 : $value;
    }
    if ($sum % 10 === 0) {
        return true;
    }
    return strpos($siret, '356000000') === 0 && array_sum(str_split($siret)) % 5 === 0;
}

/**
 * Ajoute le champ SIRET (facultatif) de l'organisme d'accueil à un formulaire de convention.
 *
 * @param \MoodleQuickForm $mform
 * @return void
 */
function stage_add_siret_field(\MoodleQuickForm $mform) {
    $mform->addElement('text', 'siret', get_string('conventionsiret', 'mod_stage'), ['size' => '20']);
    $mform->setType('siret', PARAM_TEXT);
    $mform->addHelpButton('siret', 'conventionsiret', 'mod_stage');
}

/**
 * Contrôle serveur du champ SIRET d'un formulaire : vide, ou numéro plausible.
 *
 * @param array $data Données soumises.
 * @return array champ => message d'erreur
 */
function stage_validate_siret_field(array $data) {
    $siret = stage_normalize_siret($data['siret'] ?? '');
    if ($siret !== '' && !stage_siret_valid($siret)) {
        return ['siret' => get_string('conventionsiretinvalid', 'mod_stage')];
    }
    return [];
}

/**
 * Contrôle serveur des listes déroulantes obligatoires d'un formulaire.
 *
 * Une valeur absente des options (formulaire falsifié) passe la règle « required » de QuickForm,
 * qui ne regarde que la valeur brute, mais elle est retirée des données exportées : le champ
 * manquerait alors à l'enregistrement, qui échouerait sur une contrainte NOT NULL au lieu d'un
 * message sur le champ. Chaque liste nommée doit donc avoir une valeur parmi ses options.
 *
 * @param \MoodleQuickForm $mform Formulaire portant les listes.
 * @param array $data Données soumises, telles que reçues par validation().
 * @param string[] $fieldnames Noms des listes à contrôler ; une liste absente du formulaire est ignorée.
 * @return array champ => message d'erreur
 */
function stage_validate_select_fields(\MoodleQuickForm $mform, array $data, array $fieldnames) {
    $errors = [];
    foreach ($fieldnames as $name) {
        if (!$mform->elementExists($name)) {
            continue;
        }
        $element = $mform->getElement($name);
        if (!$element instanceof \HTML_QuickForm_select) {
            continue;
        }
        $allowed = [];
        foreach ($element->_options as $option) {
            $allowed[] = (string) $option['attr']['value'];
        }
        $value = $data[$name] ?? null;
        if (!is_scalar($value) || !in_array((string) $value, $allowed, true)) {
            $errors[$name] = get_string('required');
        }
    }
    return $errors;
}

/**
 * Enregistre (création ou mise à jour) les informations complémentaires de convention d'une
 * saisie, saisies par l'étudiant lors de sa demande.
 *
 * La table n'a pas d'index unique sur entryid (des sites peuvent déjà contenir des doublons) : la
 * ligne de la saisie est verrouillée avant de chercher le détail existant (voir
 * stage_lock_entry_row()), pour qu'une double soumission du formulaire ne crée pas deux lignes.
 *
 * @param int $entryid
 * @param stdClass $data Champs de stage_convention_detail (sans id/entryid/timecreated/timemodified).
 * @return void
 */
function stage_save_convention_detail($entryid, stdClass $data) {
    global $DB;

    \mod_stage\local\convention_detail::fit($data);
    $data->entryid = $entryid;
    $data->timemodified = time();

    $transaction = $DB->start_delegated_transaction();
    stage_lock_entry_row($entryid);
    $existing = stage_get_convention_detail($entryid);
    if ($existing) {
        $data->id = $existing->id;
        $DB->update_record('stage_convention_detail', $data);
    } else {
        $data->timecreated = time();
        $DB->insert_record('stage_convention_detail', $data);
    }
    $transaction->allow_commit();
}

/**
 * Verrouille la ligne d'une saisie jusqu'à la fin de la transaction en cours, par une mise à jour
 * sans effet (comme stage_update_entry_if()) : deux requêtes qui écrivent ce qui dépend de la
 * saisie (détail de la convention) passent l'une après l'autre, la seconde voyant ce que la
 * première a écrit. À appeler dans une transaction.
 *
 * @param int $entryid
 * @return void
 */
function stage_lock_entry_row($entryid) {
    global $DB;

    $DB->execute('UPDATE {stage_entry} SET timemodified = timemodified WHERE id = ?', [$entryid]);
}

/**
 * Applique ou retire la dispense de convention d'une saisie de stage, à l'initiative de la DEVE
 * lors de son enregistrement ou de son édition (voir register.php, case à cocher "Dispenser de
 * convention"). N'a d'effet que si aucune demande de convention réelle n'est en cours ou aboutie
 * (statut "aucune", "dispensée" ou "refusée") : ne touche pas au statut d'un stage dont la
 * convention a déjà été demandée, éditée, signée ou signée sur StageVet, pour ne pas écraser
 * silencieusement un circuit de convention en cours.
 *
 * @param stdClass $entry Saisie à évaluer.
 * @param bool $exempt
 * @return void
 */
function stage_set_entry_convention_exempt(stdClass $entry, $exempt) {
    global $DB;

    $status = (int) $entry->conventionstatus;
    if (!in_array($status, [STAGE_CONVENTION_NONE, STAGE_CONVENTION_EXEMPT, STAGE_CONVENTION_REJECTED], true)) {
        return;
    }

    $newstatus = $exempt ? STAGE_CONVENTION_EXEMPT : STAGE_CONVENTION_NONE;
    if ($status === $newstatus) {
        return;
    }
    // Lever la dispense d'un stage déjà évalué le laisserait « convention non demandée » alors que
    // son évaluation est faite, et l'étudiant ne peut plus demander de convention à ce stade.
    if (!$exempt && (int) $entry->status !== STAGE_STATUS_ENREGISTRE) {
        return;
    }

    $entry->conventionstatus = $newstatus;
    $entry->timemodified = time();
    stage_update_entry_fields($entry, ['conventionstatus', 'timemodified']);
    stage_trigger_entry_event(\mod_stage\event\convention_exemption_changed::class, $entry->id, [
        'exempt' => $exempt ? 1 : 0,
    ]);
}

/**
 * Enregistre la demande de convention d'un étudiant : choix du gabarit, passage au statut
 * "demandée" (ou "en attente de validation enseignant" si l'option est activée pour ce stage,
 * voir stage_convention_requires_teacher_validation()). Réservé à l'étudiant propriétaire de la
 * saisie (voir convention_request.php, student_register.php).
 *
 * @param stdClass $entry
 * @param int $templateid
 * @param bool $requireteachervalidation
 * @return void
 */
function stage_request_convention(stdClass $entry, $templateid, $requireteachervalidation = false) {
    global $DB;

    $entry->conventiontemplateid = $templateid;
    $entry->conventionstatus = $requireteachervalidation
        ? STAGE_CONVENTION_TEACHERPENDING : STAGE_CONVENTION_REQUESTED;
    $entry->conventionrequesttime = time();
    // Une nouvelle demande (après un refus) repart de zéro : les décisions de la précédente ne
    // doivent pas s'afficher comme si elles portaient sur celle-ci.
    $entry->conventionteachervalidatedby = null;
    $entry->conventionteachervalidatetime = null;
    $entry->conventionthemevalidatedby = null;
    $entry->conventionthemevalidatetime = null;
    $entry->conventionrejectedby = null;
    $entry->conventionrejectcomment = null;
    $entry->conventionrejecttime = null;
    $entry->timemodified = time();
    stage_update_entry_fields($entry, [
        'conventiontemplateid', 'conventionstatus', 'conventionrequesttime', 'conventionteachervalidatedby',
        'conventionteachervalidatetime', 'conventionthemevalidatedby', 'conventionthemevalidatetime',
        'conventionrejectedby', 'conventionrejectcomment', 'conventionrejecttime', 'timemodified',
    ]);
    stage_trigger_entry_event(\mod_stage\event\convention_requested::class, $entry->id, [
        'teacherpending' => $requireteachervalidation ? 1 : 0,
    ]);
}

/**
 * Fait passer une demande de convention validée par l'enseignant référent au statut "demandée",
 * la rendant visible par la DEVE.
 *
 * @param stdClass $entry
 * @param int $byuserid
 * @param int[]|null $fromconventionstatuses Statuts de convention depuis lesquels l'étape est
 *        permise, relus au moment de l'écriture, stage non annulé (voir
 *        stage_update_entry_if_convention()) ; null pour écrire sans condition.
 * @return bool False si la convention ou le stage avaient changé : rien n'a été écrit.
 */
function stage_teacher_validate_convention(stdClass $entry, $byuserid, ?array $fromconventionstatuses = null) {
    global $DB;

    $entry->conventionstatus = STAGE_CONVENTION_REQUESTED;
    $entry->conventionteachervalidatedby = $byuserid;
    $entry->conventionteachervalidatetime = time();
    $entry->timemodified = time();
    $fields = ['conventionstatus', 'conventionteachervalidatedby', 'conventionteachervalidatetime', 'timemodified'];
    if ($fromconventionstatuses === null) {
        stage_update_entry_fields($entry, $fields);
    } else if (!stage_update_entry_if_convention($entry, $fields, $fromconventionstatuses)) {
        return false;
    }
    stage_trigger_entry_event(\mod_stage\event\convention_teacher_validated::class, $entry->id);
    return true;
}

/**
 * Responsables d'une thématique qui peuvent encore agir dans l'activité : compte actif et capacité
 * mod/stage:evaluateteacher (voir stage_is_theme_teacher()). Un responsable désinscrit reste dans
 * stage_theme_teacher, mais ne doit ni être attendu pour une validation ni recevoir de courriel.
 *
 * @param stdClass $stage
 * @param int $themeid
 * @return array userid => utilisateur (champs de nom)
 */
function stage_get_active_theme_teachers(stdClass $stage, $themeid) {
    $cm = get_coursemodule_from_instance('stage', $stage->id, 0, false, IGNORE_MISSING);
    if (!$cm) {
        return [];
    }
    $context = context_module::instance($cm->id);
    return array_filter(
        stage_get_theme_teachers($themeid),
        fn($teacher) => has_capability('mod/stage:evaluateteacher', $context, $teacher->id)
    );
}

/**
 * Transmet à la DEVE les demandes de convention de l'activité qui n'attendent plus aucune
 * validation : après un changement du paramètre « Qui valide la demande » ou des responsables
 * d'une thématique, une demande déjà validée par le seul enseignant encore exigé resterait sinon en
 * attente, sans que personne ne puisse plus agir.
 *
 * @param stdClass $stage
 * @return int Nombre de demandes transmises.
 */
function stage_release_pending_conventions(stdClass $stage) {
    global $DB;

    $released = 0;
    $pending = $DB->get_records_select(
        'stage_entry',
        'stageid = :stageid AND conventionstatus = :pending AND status <> :cancelled',
        ['stageid' => $stage->id, 'pending' => STAGE_CONVENTION_TEACHERPENDING, 'cancelled' => STAGE_STATUS_ANNULE]
    );
    foreach ($pending as $entry) {
        $hasvalidation = !empty($entry->conventionteachervalidatedby) || !empty($entry->conventionthemevalidatedby);
        if (!$hasvalidation || stage_convention_missing_validations($stage, $entry)) {
            continue;
        }
        $entry->conventionstatus = STAGE_CONVENTION_REQUESTED;
        $entry->timemodified = time();
        if (stage_update_entry_if_convention($entry, ['conventionstatus', 'timemodified'], [STAGE_CONVENTION_TEACHERPENDING])) {
            $released++;
        }
    }
    return $released;
}

/**
 * Rôles dont la validation est exigée pour une demande de convention en attente
 * (STAGE_CONVENTION_TEACHERPENDING), selon le paramètre de l'activité (stage->conventionvalidator).
 *
 * Une thématique sans responsable en mesure de valider (aucun désigné, ou plus aucun qui ait la
 * capacité dans l'activité, après une désinscription par exemple) ne peut pas être validée par
 * lui : c'est alors le référent qui valide, pour que la demande ne reste pas bloquée.
 *
 * @param stdClass $stage
 * @param stdClass $entry
 * @return string[] Parmi 'referent' et 'themeteacher'.
 */
function stage_convention_required_validators(stdClass $stage, stdClass $entry) {
    $validator = $stage->conventionvalidator ?? STAGE_CONVENTION_VALIDATOR_REFERENT;
    $roles = [];
    if ($validator === STAGE_CONVENTION_VALIDATOR_REFERENT || $validator === STAGE_CONVENTION_VALIDATOR_BOTH) {
        $roles[] = STAGE_CONVENTION_VALIDATOR_REFERENT;
    }
    if ($validator === STAGE_CONVENTION_VALIDATOR_THEMETEACHER || $validator === STAGE_CONVENTION_VALIDATOR_BOTH) {
        if (stage_get_active_theme_teachers($stage, $entry->themeid)) {
            $roles[] = STAGE_CONVENTION_VALIDATOR_THEMETEACHER;
        } else if (!in_array(STAGE_CONVENTION_VALIDATOR_REFERENT, $roles, true)) {
            $roles[] = STAGE_CONVENTION_VALIDATOR_REFERENT;
        }
    }
    return $roles;
}

/**
 * Validations encore attendues pour une demande de convention en attente : celles qui sont exigées
 * et pas encore données.
 *
 * @param stdClass $stage
 * @param stdClass $entry
 * @return string[] Parmi 'referent' et 'themeteacher'.
 */
function stage_convention_missing_validations(stdClass $stage, stdClass $entry) {
    $done = [
        STAGE_CONVENTION_VALIDATOR_REFERENT => !empty($entry->conventionteachervalidatedby),
        STAGE_CONVENTION_VALIDATOR_THEMETEACHER => !empty($entry->conventionthemevalidatedby),
    ];
    return array_values(array_filter(
        stage_convention_required_validators($stage, $entry),
        fn($role) => !$done[$role]
    ));
}

/**
 * Validations qu'un utilisateur peut donner sur une demande de convention en attente : comme
 * référent (enseignant référent attribué à l'étudiant), comme responsable de la thématique, ou les
 * deux, parmi celles qui sont encore attendues.
 *
 * @param stdClass $stage
 * @param stdClass $entry
 * @param context $context Contexte du module.
 * @param int $userid
 * @return string[] Parmi 'referent' et 'themeteacher' ; vide si l'utilisateur n'a rien à valider.
 */
function stage_convention_user_validations(stdClass $stage, stdClass $entry, context $context, $userid) {
    if ((int) $entry->conventionstatus !== STAGE_CONVENTION_TEACHERPENDING || (int) $entry->status === STAGE_STATUS_ANNULE) {
        return [];
    }
    $roles = [];
    foreach (stage_convention_missing_validations($stage, $entry) as $role) {
        if ($role === STAGE_CONVENTION_VALIDATOR_REFERENT) {
            if (
                has_capability('mod/stage:evaluateteacher', $context, $userid)
                && array_key_exists((int) $entry->userid, stage_get_assigned_students($stage->id, $userid))
            ) {
                $roles[] = $role;
            }
        } else if (stage_is_theme_teacher($entry->themeid, $userid)) {
            $roles[] = $role;
        }
    }
    return $roles;
}

/**
 * État des validations d'une demande de convention quand plusieurs sont exigées : qui a déjà
 * validé, et à quel titre ; ce qui reste attendu. Chaîne vide si une seule validation est exigée.
 *
 * @param stdClass $stage
 * @param stdClass $entry
 * @return string HTML
 */
function stage_render_convention_validation_status(stdClass $stage, stdClass $entry) {
    $required = stage_convention_required_validators($stage, $entry);
    if (count($required) < 2) {
        return '';
    }
    $columns = [
        STAGE_CONVENTION_VALIDATOR_REFERENT => 'conventionteachervalidatedby',
        STAGE_CONVENTION_VALIDATOR_THEMETEACHER => 'conventionthemevalidatedby',
    ];
    $items = [];
    foreach ($required as $role) {
        $userid = (int) ($entry->{$columns[$role]} ?? 0);
        $user = $userid ? core_user::get_user($userid) : null;
        $items[] = s(get_string('conventionvalidationline', 'mod_stage', (object) [
            'role' => get_string('conventionvalidationby_' . $role, 'mod_stage'),
            'state' => $user ? get_string('conventionvalidationdone', 'mod_stage', fullname($user))
                : get_string('conventionvalidationwaiting', 'mod_stage'),
        ]));
    }
    return html_writer::alist($items);
}

/**
 * Valide une demande de convention en attente, au titre des rôles donnés (référent, responsable de
 * la thématique). La demande passe à la DEVE (STAGE_CONVENTION_REQUESTED) quand toutes les
 * validations exigées sont réunies ; sinon elle reste en attente de l'autre validation.
 *
 * Chaque validation n'est écrite que si la demande est toujours en attente, le stage non annulé et
 * cette validation pas encore donnée : deux enseignants ne valident pas deux fois au même titre,
 * et un refus enregistré entre-temps n'est pas effacé (voir stage_update_entry_if()).
 *
 * @param stdClass $stage
 * @param stdClass $entry
 * @param int $byuserid
 * @param string[] $roles Rôles au titre desquels l'utilisateur valide.
 * @return string|false 'requested' si la demande est transmise à la DEVE, 'pending' si une autre
 *         validation est encore attendue, false si rien n'a été écrit.
 */
function stage_validate_convention_request(stdClass $stage, stdClass $entry, $byuserid, array $roles) {
    global $DB;

    $columns = [
        STAGE_CONVENTION_VALIDATOR_REFERENT => ['conventionteachervalidatedby', 'conventionteachervalidatetime'],
        STAGE_CONVENTION_VALIDATOR_THEMETEACHER => ['conventionthemevalidatedby', 'conventionthemevalidatetime'],
    ];
    $roles = array_values(array_intersect(array_keys($columns), $roles));
    if (!$roles) {
        return false;
    }

    $transaction = $DB->start_delegated_transaction();
    $fields = ['timemodified'];
    $where = ['conventionstatus = :pending', 'status <> :cancelled'];
    $entry->timemodified = time();
    foreach ($roles as $role) {
        [$byfield, $timefield] = $columns[$role];
        $entry->$byfield = $byuserid;
        $entry->$timefield = time();
        $fields[] = $byfield;
        $fields[] = $timefield;
        $where[] = "$byfield IS NULL";
    }
    $applied = stage_update_entry_if($entry, $fields, implode(' AND ', $where), [
        'pending' => STAGE_CONVENTION_TEACHERPENDING, 'cancelled' => STAGE_STATUS_ANNULE,
    ]);
    if (!$applied) {
        $transaction->allow_commit();
        return false;
    }

    $fresh = $DB->get_record('stage_entry', ['id' => $entry->id], '*', MUST_EXIST);
    $outcome = 'pending';
    if (!stage_convention_missing_validations($stage, $fresh)) {
        $fresh->conventionstatus = STAGE_CONVENTION_REQUESTED;
        $fresh->timemodified = time();
        stage_update_entry_fields($fresh, ['conventionstatus', 'timemodified']);
        $entry->conventionstatus = STAGE_CONVENTION_REQUESTED;
        $outcome = 'requested';
    }
    stage_trigger_entry_event(\mod_stage\event\convention_teacher_validated::class, $entry->id, [
        'roles' => implode(',', $roles),
    ]);
    $transaction->allow_commit();
    return $outcome;
}

/**
 * Envoie un e-mail aux enseignants dont la validation est exigée lorsqu'une demande de convention
 * attend avant transmission à la DEVE : les référents de l'étudiant, les responsables de la
 * thématique, ou les deux (voir stage_convention_required_validators()).
 *
 * @param stdClass $stage
 * @param stdClass $cm Course module.
 * @param stdClass $entry
 * @return void
 */
function stage_notify_teacher_convention_pending(stdClass $stage, stdClass $cm, stdClass $entry) {
    $roles = stage_convention_required_validators($stage, $entry);
    $teachers = [];
    if (in_array(STAGE_CONVENTION_VALIDATOR_REFERENT, $roles, true)) {
        $teachers += stage_get_student_teachers($stage->id, $entry->userid);
    }
    if (in_array(STAGE_CONVENTION_VALIDATOR_THEMETEACHER, $roles, true)) {
        foreach (array_keys(stage_get_active_theme_teachers($stage, $entry->themeid)) as $teacherid) {
            if (!isset($teachers[$teacherid]) && ($teacher = core_user::get_user($teacherid))) {
                $teachers[$teacherid] = $teacher;
            }
        }
    }
    if (empty($teachers)) {
        return;
    }

    $url = new moodle_url('/mod/stage/teacher.php', ['id' => $cm->id]);
    $vars = [
        'stage' => stage_plain_string($stage->name),
        'url' => $url->out(false),
    ];
    $noreply = core_user::get_noreply_user();

    // Chaque destinataire reçoit le texte par défaut dans sa propre langue, pas dans celle de
    // l'utilisateur ou du cron qui déclenche l'envoi.
    foreach ($teachers as $teacher) {
        $text = stage_resolve_email_text($stage->id, 'teacherpending', $vars, $teacher->lang ?: null);
        email_to_user($teacher, $noreply, $text->subject, $text->body);
    }
}

/**
 * Fait passer une convention demandée au statut "éditée" (DEVE).
 *
 * @param stdClass $entry
 * @param int $byuserid
 * @param int[]|null $fromconventionstatuses Statuts de convention depuis lesquels l'étape est
 *        permise, relus au moment de l'écriture, stage non annulé (voir
 *        stage_update_entry_if_convention()) ; null pour écrire sans condition.
 * @return bool False si la convention ou le stage avaient changé : rien n'a été écrit.
 */
function stage_convention_mark_edited(stdClass $entry, $byuserid, ?array $fromconventionstatuses = null) {
    global $DB;

    $entry->conventionstatus = STAGE_CONVENTION_EDITED;
    $entry->conventioneditedby = $byuserid;
    $entry->conventionedittime = time();
    $entry->timemodified = time();
    $fields = ['conventionstatus', 'conventioneditedby', 'conventionedittime', 'timemodified'];
    if ($fromconventionstatuses === null) {
        stage_update_entry_fields($entry, $fields);
    } else if (!stage_update_entry_if_convention($entry, $fields, $fromconventionstatuses)) {
        return false;
    }
    stage_trigger_entry_event(\mod_stage\event\convention_edited::class, $entry->id);
    return true;
}

/**
 * Validation d'une demande de convention par la DEVE depuis sa revue (convention_review.php) :
 * la convention passe au statut « éditée », puis, si le PDF peut être produit et que la DEVE a
 * demandé l'exemplaire à signer (cadre de signatures), l'étudiant est prévenu qu'elle est prête.
 *
 * Le courriel part ici, à la soumission du formulaire de revue, et non plus dans la page de
 * téléchargement qui suit (convention.php) : celle-ci n'envoie plus rien sur une simple requête
 * GET, afin qu'un rechargement ou un lien ne renvoie pas le courriel.
 *
 * @param stdClass $stage
 * @param stdClass $cm Course module.
 * @param context $context Contexte du module.
 * @param stdClass $entry Saisie, mise à jour en place.
 * @param int $byuserid DEVE qui valide.
 * @param bool $withsignatures Exemplaire à faire signer demandé.
 * @return array ['error' => identifiant de chaîne ou null, 'notified' => bool ou null si sans objet]
 */
function stage_convention_validate_from_review(
    stdClass $stage,
    stdClass $cm,
    context $context,
    stdClass $entry,
    $byuserid,
    $withsignatures
) {
    stage_convention_mark_edited($entry, $byuserid);
    return stage_convention_after_review_validation($stage, $cm, $context, $entry, $withsignatures);
}

/**
 * Suite de la validation d'une convention par la DEVE, une fois son statut « éditée » écrit (voir
 * stage_convention_validate_from_review()) : contrôle des prérequis du PDF et, si l'exemplaire à
 * signer est demandé, courriel à l'étudiant. La page de revue écrit d'abord le statut, sous
 * condition (stage_convention_mark_edited() avec le statut attendu), puis appelle cette fonction :
 * l'étudiant n'est pas prévenu d'une convention qu'un autre membre de la DEVE vient de refuser.
 *
 * @param stdClass $stage
 * @param stdClass $cm Course module.
 * @param context $context Contexte du module.
 * @param stdClass $entry Saisie, au statut « éditée ».
 * @param bool $withsignatures Exemplaire à faire signer demandé.
 * @return array ['error' => identifiant de chaîne ou null, 'notified' => bool ou null si sans objet]
 */
function stage_convention_after_review_validation(
    stdClass $stage,
    stdClass $cm,
    context $context,
    stdClass $entry,
    $withsignatures
) {
    $error = stage_check_convention_pdf_prerequisites($entry, $context);
    $notified = null;
    if ($error === null && $withsignatures) {
        $notified = stage_notify_student_convention_ready($stage, $cm, $entry);
    }
    return ['error' => $error, 'notified' => $notified];
}

/**
 * Fait passer une convention éditée au statut "signée" (DEVE). Ouvre le droit à
 * l'auto-évaluation de l'étudiant et à l'évaluation de l'enseignant référent.
 *
 * @param stdClass $entry
 * @param int $byuserid
 * @param int[]|null $fromconventionstatuses Statuts de convention depuis lesquels l'étape est
 *        permise, relus au moment de l'écriture, stage non annulé (voir
 *        stage_update_entry_if_convention()) ; null pour écrire sans condition.
 * @return bool False si la convention ou le stage avaient changé : rien n'a été écrit.
 */
function stage_convention_mark_signed(stdClass $entry, $byuserid, ?array $fromconventionstatuses = null) {
    global $DB;

    $entry->conventionstatus = STAGE_CONVENTION_SIGNED;
    $entry->conventionsignedby = $byuserid;
    $entry->conventionsigntime = time();
    $entry->timemodified = time();
    $fields = ['conventionstatus', 'conventionsignedby', 'conventionsigntime', 'timemodified'];
    if ($fromconventionstatuses === null) {
        stage_update_entry_fields($entry, $fields);
    } else if (!stage_update_entry_if_convention($entry, $fields, $fromconventionstatuses)) {
        return false;
    }
    stage_trigger_entry_event(\mod_stage\event\convention_signed::class, $entry->id);
    return true;
}

/**
 * Refuse une demande de convention (DEVE), avec un commentaire obligatoire expliquant le motif.
 * Le statut repasse à "refusée" : l'étudiant peut alors modifier et resoumettre sa demande
 * depuis convention_request.php, qui la fait repasser à "demandée".
 *
 * @param stdClass $entry
 * @param int $byuserid
 * @param string $comment
 * @param int[]|null $fromconventionstatuses Statuts de convention depuis lesquels l'étape est
 *        permise, relus au moment de l'écriture, stage non annulé (voir
 *        stage_update_entry_if_convention()) ; null pour écrire sans condition.
 * @return bool False si la convention ou le stage avaient changé : rien n'a été écrit.
 */
function stage_reject_convention(stdClass $entry, $byuserid, $comment, ?array $fromconventionstatuses = null) {
    global $DB;

    $entry->conventionstatus = STAGE_CONVENTION_REJECTED;
    $entry->conventionrejectedby = $byuserid;
    $entry->conventionrejecttime = time();
    $entry->conventionrejectcomment = $comment;
    $entry->timemodified = time();
    $fields = ['conventionstatus', 'conventionrejectedby', 'conventionrejecttime', 'conventionrejectcomment', 'timemodified'];
    if ($fromconventionstatuses === null) {
        stage_update_entry_fields($entry, $fields);
    } else if (!stage_update_entry_if_convention($entry, $fields, $fromconventionstatuses)) {
        return false;
    }
    stage_trigger_entry_event(\mod_stage\event\convention_rejected::class, $entry->id);
    return true;
}

/**
 * Envoie un e-mail à l'étudiant lorsque la DEVE refuse sa demande de convention, pour qu'il
 * sache qu'une correction est attendue et pourquoi.
 *
 * @param stdClass $stage
 * @param stdClass $cm Course module.
 * @param stdClass $entry
 * @param string $comment
 * @return void
 */
function stage_notify_student_convention_rejected(stdClass $stage, stdClass $cm, stdClass $entry, $comment) {
    global $DB;

    $student = $DB->get_record('user', ['id' => $entry->userid, 'deleted' => 0]);
    if (!$student) {
        return;
    }

    $url = new moodle_url('/mod/stage/student_register.php', ['id' => $cm->id, 'entryid' => $entry->id]);
    $text = stage_resolve_email_text($stage->id, 'studentrejected', [
        'stage' => stage_plain_string($stage->name),
        'comment' => $comment,
        'url' => $url->out(false),
    ], $student->lang ?: null);
    email_to_user($student, core_user::get_noreply_user(), $text->subject, $text->body);
}

/**
 * Envoie un e-mail à l'étudiant lorsque la DEVE génère sa convention avec le cadre de signatures,
 * c'est-à-dire l'exemplaire destiné à être imprimé et signé : c'est à ce moment que la convention
 * est prête et que l'étudiant a quelque chose à télécharger (voir convention.php, seul appelant).
 *
 * Le lien mène au tableau de bord de l'étudiant plutôt qu'au fichier lui-même : la page de
 * téléchargement de la convention éditée (convention.php) se ferme à l'étudiant dès que la
 * convention passe au statut « signée », alors que son tableau de bord propose toujours le bon
 * bouton, quel que soit l'état atteint entre-temps.
 *
 * @param stdClass $stage
 * @param stdClass $cm Course module.
 * @param stdClass $entry
 * @return bool True si le courriel est parti.
 */
function stage_notify_student_convention_ready(stdClass $stage, stdClass $cm, stdClass $entry) {
    global $DB;

    $student = $DB->get_record('user', ['id' => $entry->userid, 'deleted' => 0]);
    if (!$student) {
        return false;
    }

    $theme = $DB->get_record('stage_theme', ['id' => $entry->themeid]);
    $url = new moodle_url('/mod/stage/view.php', ['id' => $cm->id]);
    $text = stage_resolve_email_text($stage->id, 'conventionready', [
        'student' => fullname($student),
        'stage' => stage_plain_string($stage->name),
        'theme' => $theme ? stage_plain_string($theme->name) : '',
        'url' => $url->out(false),
    ], $student->lang ?: null);

    return (bool) email_to_user($student, core_user::get_noreply_user(), $text->subject, $text->body);
}

/**
 * Prévient l'étudiant que la scolarité vient de relancer un signataire de sa convention, en
 * signature électronique : responsable de sa convention, il sait ainsi qui la retient et peut
 * appuyer la relance. Rien n'est envoyé quand c'est lui-même qui est relancé : Sign.vet lui écrit.
 *
 * @param stdClass $stage
 * @param stdClass $cm Course module.
 * @param stdClass $entry
 * @param array $recipient Signataire relancé (voir \mod_stage\local\signvet\manager::recipients()).
 * @return bool True si le courriel est parti.
 */
function stage_notify_student_signer_relaunched(stdClass $stage, stdClass $cm, stdClass $entry, array $recipient) {
    global $DB;

    if (in_array('student', $recipient['roles'], true)) {
        return false;
    }
    $student = $DB->get_record('user', ['id' => $entry->userid, 'deleted' => 0, 'suspended' => 0]);
    if (!$student) {
        return false;
    }
    $lang = $student->lang ?: null;
    $roles = array_map(
        fn($role) => get_string_manager()->get_string('signvetrole_' . $role, 'mod_stage', null, $lang),
        $recipient['roles']
    );
    $theme = $DB->get_record('stage_theme', ['id' => $entry->themeid]);
    $url = new moodle_url('/mod/stage/convention_signvet.php', ['id' => $cm->id, 'entryid' => $entry->id]);
    $text = stage_resolve_email_text($stage->id, 'signerrelaunched', [
        'student' => fullname($student),
        'stage' => stage_plain_string($stage->name),
        'theme' => $theme ? stage_plain_string($theme->name) : '',
        'signer' => implode(', ', $roles),
        'url' => $url->out(false),
    ], $lang);

    return (bool) email_to_user($student, core_user::get_noreply_user(), $text->subject, $text->body);
}

/**
 * Saisies dont le stage commence dans les jours qui viennent alors que la convention n'est
 * toujours pas signée, et dont l'étudiant n'a pas encore été relancé.
 *
 * Les stages annulés ou déjà commencés sont exclus (relancer pour un stage commencé n'aiderait
 * plus), ainsi que les conventions signées ou dispensées (voir stage_convention_is_signed()).
 *
 * @param int $days Fenêtre en jours avant le début du stage.
 * @return array Saisies (stage_entry) indexées par id.
 */
function stage_get_entries_needing_convention_reminder($days = STAGE_CONVENTION_REMINDER_DAYS) {
    global $DB;

    // La fenêtre va de maintenant à la fin du jour situé $days plus tard : un stage commençant
    // dans 7 jours doit être relancé quelle que soit l'heure de passage du cron ce jour-là.
    $from = time();
    $until = usergetmidnight($from) + ($days + 1) * DAYSECS - 1;

    [$signedsql, $signedparams] = $DB->get_in_or_equal(
        [STAGE_CONVENTION_SIGNED, STAGE_CONVENTION_STAGEVET, STAGE_CONVENTION_EXEMPT],
        SQL_PARAMS_NAMED,
        'cs',
        false
    );

    $params = $signedparams + [
        'from' => $from, 'until' => $until, 'cancelled' => STAGE_STATUS_ANNULE,
    ];

    // Une activité en cours de suppression (corbeille) ne relance plus personne, une activité
    // masquée non plus, comme pour les invitations du maître de stage : ses stages restent à
    // relancer, et le seront si elle est rouverte avant leur début.
    return $DB->get_records_sql(
        "SELECT e.*
           FROM {stage_entry} e
           JOIN {modules} m ON m.name = 'stage'
           JOIN {course_modules} cm ON cm.instance = e.stageid AND cm.module = m.id AND cm.deletioninprogress = 0
                AND cm.visible = 1
          WHERE e.datestart > 0 AND e.datestart >= :from AND e.datestart <= :until
            AND e.conventionstatus $signedsql
            AND e.status <> :cancelled
            AND e.conventionremindertime IS NULL
       ORDER BY e.datestart ASC",
        $params
    );
}

/**
 * Ce que la convention attend, dit à l'étudiant dans le rappel d'avant stage : la demande est-elle
 * à déposer ou à corriger, attend-elle un enseignant ou la scolarité, ou est-elle à faire signer,
 * et par qui si elle est en signature électronique. Le rappel ne demande ainsi à l'étudiant que ce
 * qu'il peut faire lui-même.
 *
 * @param stdClass $entry
 * @param string|null $lang Langue du texte, à défaut la langue courante.
 * @return string
 */
function stage_convention_reminder_situation(stdClass $entry, $lang = null) {
    $strings = get_string_manager();
    switch ((int) $entry->conventionstatus) {
        case STAGE_CONVENTION_NONE:
            $key = 'none';
            break;
        case STAGE_CONVENTION_REJECTED:
            $key = 'rejected';
            break;
        case STAGE_CONVENTION_TEACHERPENDING:
            $key = 'teacherpending';
            break;
        case STAGE_CONVENTION_REQUESTED:
            $key = 'requested';
            break;
        default:
            $pending = \mod_stage\local\signvet\manager::pending_signers_label((int) $entry->id, $lang);
            if ($pending !== '') {
                // La mention « l'établissement signe en dernier » ne vaut pas pour une demande qui
                // le sollicite avec les autres parties.
                $request = \mod_stage\local\signvet\manager::active_request((int) $entry->id);
                $together = $request && (int) $request->phase === \mod_stage\local\signvet\manager::PHASE_PARTIES
                    && \mod_stage\local\signvet\manager::includes_establishment($request);
                $key = $together ? 'conventionremindersituation_signingtogether' : 'conventionremindersituation_signing';
                return $strings->get_string($key, 'mod_stage', $pending, $lang);
            }
            $key = \mod_stage\local\signvet\manager::active_request((int) $entry->id) ? 'sending' : 'edited';
    }
    return $strings->get_string('conventionremindersituation_' . $key, 'mod_stage', null, $lang);
}

/**
 * Envoie à l'étudiant le rappel que son stage commence bientôt alors que sa convention n'est
 * toujours pas signée. Appelée par la tâche planifiée
 * \mod_stage\task\send_convention_reminders ; l'envoi n'est marqué que si le courriel part, pour
 * qu'un échec ponctuel soit retenté au passage suivant.
 *
 * @param stdClass $stage
 * @param stdClass $cm Course module.
 * @param stdClass $entry
 * @param stdClass $student
 * @param stdClass|null $theme Thématique du stage, pour la variable {{theme}}.
 * @return bool True si le courriel est parti.
 */
function stage_notify_student_convention_reminder(
    stdClass $stage,
    stdClass $cm,
    stdClass $entry,
    stdClass $student,
    ?stdClass $theme
) {
    global $DB;

    // Le lien mène là où l'étudiant peut agir : sa demande de convention, à faire ou à corriger.
    // S'il en existe déjà une bien avancée (en cours de validation, signée...), la page redirige
    // simplement vers la vue d'ensemble : ce lien ne fait rien de plus que convention_request.php
    // ne le faisait déjà dans ce cas.
    $url = new moodle_url('/mod/stage/student_register.php', ['id' => $cm->id, 'entryid' => $entry->id]);
    $lang = $student->lang ?: null;
    $text = stage_resolve_email_text($stage->id, 'conventionreminder', [
        'student' => fullname($student),
        'stage' => stage_plain_string($stage->name),
        'theme' => $theme ? stage_plain_string($theme->name) : '',
        'datestart' => userdate($entry->datestart, get_string('strftimedate', 'langconfig')),
        'days' => STAGE_CONVENTION_REMINDER_DAYS,
        'situation' => stage_convention_reminder_situation($entry, $lang),
        'url' => $url->out(false),
    ], $lang);

    if (!email_to_user($student, core_user::get_noreply_user(), $text->subject, $text->body)) {
        return false;
    }

    $DB->set_field('stage_entry', 'conventionremindertime', time(), ['id' => $entry->id]);
    return true;
}

/**
 * Envoie au maître de stage (personne extérieure, sans compte Moodle) le lien à jeton lui
 * permettant de répondre au questionnaire d'évaluation de la thématique.
 *
 * @param stdClass $stage
 * @param stdClass $cm Course module.
 * @param stdClass $entry
 * @param string $tutorname
 * @param string $tutoremail
 * @return bool True si le courriel a été accepté pour envoi.
 */
function stage_notify_tutor_evaluation_request(
    stdClass $stage,
    stdClass $cm,
    stdClass $entry,
    $tutorname,
    $tutoremail
) {
    global $DB;

    $student = $DB->get_record('user', ['id' => $entry->userid, 'deleted' => 0]);
    if (!$student) {
        return false;
    }

    $lang = stage_get_entry_convention_lang($entry);
    $url = new moodle_url('/mod/stage/tutor_eval.php', ['token' => $entry->tutortoken]);
    $text = stage_resolve_email_text($stage->id, 'tutorrequest', [
        'student' => fullname($student),
        'stage' => stage_plain_string($stage->name),
        'url' => $url->out(false),
    ], $lang);

    $names = explode(' ', trim($tutorname), 2);
    $tutoruser = (object) [
        'id' => -1,
        // Même adresse que celle contrôlée par stage_tutor_email_valid() : sans les espaces
        // saisis par mégarde autour, qu'email_to_user() refuserait.
        'email' => trim((string) $tutoremail),
        'firstname' => $names[0] !== '' ? $names[0] : $tutorname,
        'lastname' => $names[1] ?? '',
        'firstnamephonetic' => '',
        'lastnamephonetic' => '',
        'middlename' => '',
        'alternatename' => '',
        'maildisplay' => true,
        'mailformat' => 1,
        'auth' => 'manual',
        'confirmed' => 1,
        'suspended' => 0,
        'deleted' => 0,
        'emailstop' => 0,
        'lang' => $lang,
    ];

    if (!email_to_user($tutoruser, core_user::get_noreply_user(), $text->subject, $text->body)) {
        return false;
    }
    // Un envoi réussi, automatique ou manuel, efface un échec antérieur.
    $entry->tutorrequesttime = time();
    $entry->tutorrequestfailtime = 0;
    $DB->update_record('stage_entry', (object) [
        'id' => $entry->id, 'tutorrequesttime' => $entry->tutorrequesttime, 'tutorrequestfailtime' => 0,
    ]);
    return true;
}

/**
 * Indique si l'évaluation par le maître de stage est active pour une thématique donnée :
 * l'option doit être activée à la fois globalement pour l'activité (notifications.php) et pour
 * cette thématique (themes.php), la seconde n'ayant de sens que si la première l'est aussi.
 *
 * @param stdClass $stage
 * @param stdClass|null $theme Thématique de la saisie concernée ; null (thématique supprimée
 *                              entretemps, par exemple) est traité comme désactivé.
 * @return bool
 */
function stage_tutor_evaluation_enabled(stdClass $stage, ?stdClass $theme) {
    return !empty($stage->tutorevaluationenabled) && $theme !== null && !empty($theme->tutorevaluationenabled);
}

/**
 * Liste les saisies dont le stage a commencé et dont le maître de stage n'a pas encore reçu son
 * invitation à évaluer, filtrée directement en SQL sur les mêmes conditions que
 * stage_maybe_request_tutor_evaluation() (évaluation activée, coordonnées connues) pour ne pas
 * représenter indéfiniment, à chaque passage du cron, les saisies qui n'y sont pas éligibles.
 *
 * Les stages terminés depuis plus de STAGE_TUTOR_REQUEST_MAX_DAYS_AFTER_END jours (à défaut de
 * date de fin : commencés depuis plus longtemps) sont écartés : activer l'évaluation par le maître
 * de stage sur une promotion qui a un historique ne doit pas inviter d'un coup les maîtres de
 * stage de stages anciens. Une invitation automatique qui a échoué (tutorrequestfailtime) n'est
 * pas retentée : seule la DEVE peut relancer, à la main.
 *
 * @return array stdClass[] Saisies (stage_entry), triées par date de début.
 */
function stage_get_entries_needing_tutor_request() {
    global $DB;

    [$statussql, $statusparams] = $DB->get_in_or_equal(stage_tutor_invitation_statuses(), SQL_PARAMS_NAMED, 'st');
    [$conventionsql, $conventionparams] = $DB->get_in_or_equal(
        stage_tutor_invitation_convention_statuses(),
        SQL_PARAMS_NAMED,
        'cs'
    );
    $sql = "SELECT e.*
              FROM {stage_entry} e
              JOIN {stage} s ON s.id = e.stageid
              JOIN {modules} m ON m.name = 'stage'
              JOIN {course_modules} cm ON cm.instance = s.id AND cm.module = m.id AND cm.deletioninprogress = 0
              JOIN {stage_theme} t ON t.id = e.themeid
              JOIN {stage_convention_detail} d ON d.entryid = e.id
             WHERE e.datestart > 0 AND e.datestart <= :now
               AND ((e.dateend > 0 AND e.dateend >= :endfloor)
                    OR ((e.dateend IS NULL OR e.dateend = 0) AND e.datestart >= :startfloor))
               AND e.status $statussql
               AND e.conventionstatus $conventionsql
               AND e.tutorbypassed = 0
               AND e.tutorrequesttime = 0
               AND e.tutorrequestfailtime = 0
               AND (e.tutortime IS NULL OR e.tutortime = 0)
               AND s.tutorevaluationenabled = 1
               AND t.tutorevaluationenabled = 1
               AND d.tutoremail IS NOT NULL AND " . $DB->sql_compare_text('d.tutoremail') . " <> ''
          ORDER BY e.datestart ASC, e.id ASC";

    $now = time();
    $floor = $now - STAGE_TUTOR_REQUEST_MAX_DAYS_AFTER_END * DAYSECS;
    $params = array_merge(
        ['now' => $now, 'endfloor' => $floor, 'startfloor' => $floor],
        $statusparams,
        $conventionparams
    );
    return $DB->get_records_sql($sql, $params);
}

/**
 * Avertissement à afficher à la revue d'une convention quand l'adresse du maître de stage, saisie
 * par l'étudiant, n'est vraisemblablement pas la sienne : c'est celle de l'étudiant, ou celle d'un
 * autre compte inscrit au cours. L'invitation à évaluer le stage partirait sinon vers quelqu'un
 * qui n'est pas le maître de stage, par exemple l'étudiant lui-même.
 *
 * @param context $context Contexte du module.
 * @param stdClass $student
 * @param string|null $tutoremail
 * @return string|null Message, ou null si rien ne paraît anormal.
 */
function stage_tutor_email_warning(context $context, stdClass $student, $tutoremail) {
    global $DB;

    $email = core_text::strtolower(trim((string) $tutoremail));
    if ($email === '') {
        return null;
    }
    if ($email === core_text::strtolower(trim((string) $student->email))) {
        return get_string('tutoremailisstudent', 'mod_stage');
    }
    $users = $DB->get_records_select(
        'user',
        'deleted = 0 AND ' . $DB->sql_equal('email', ':email', false),
        ['email' => $email],
        '',
        'id'
    );
    foreach (array_keys($users) as $userid) {
        if (is_enrolled($context, $userid)) {
            return get_string('tutoremailiscourseuser', 'mod_stage', fullname(core_user::get_user($userid)));
        }
    }
    return null;
}

/**
 * Indique si une adresse de maître de stage permet l'envoi de l'invitation : même contrôle que
 * celui d'email_to_user(), sur l'adresse débarrassée des espaces saisis par mégarde autour,
 * telle que stage_notify_tutor_evaluation_request() l'utilise.
 *
 * @param string|null $email
 * @return bool
 */
function stage_tutor_email_valid($email) {
    $email = trim((string) $email);
    return $email !== '' && validate_email($email);
}

/**
 * Marque l'échec de l'invitation automatique d'un maître de stage : la tâche planifiée ne la
 * retente pas, la DEVE en est avertie sur le détail du stage et peut relancer à la main.
 *
 * @param stdClass $entry
 * @return void
 */
function stage_mark_tutor_request_failed(stdClass $entry) {
    global $DB;

    $entry->tutorrequestfailtime = time();
    $DB->set_field('stage_entry', 'tutorrequestfailtime', $entry->tutorrequestfailtime, ['id' => $entry->id]);
}

/**
 * Statuts de stage pour lesquels le maître de stage peut encore être invité à évaluer : avant
 * l'évaluation de l'enseignant référent. Un stage annulé, déjà évalué, validé ou non validé n'a
 * plus besoin de son avis.
 *
 * @return int[]
 */
function stage_tutor_invitation_statuses() {
    return [STAGE_STATUS_ENREGISTRE, STAGE_STATUS_EVAL_ETUDIANT];
}

/**
 * Statuts de convention pour lesquels le maître de stage peut être invité : convention signée
 * (ici ou sur StageVet) ou dispense. Une convention seulement demandée, refusée ou en attente du
 * référent ne fait pas encore du stage un stage engagé.
 *
 * @return int[]
 */
function stage_tutor_invitation_convention_statuses() {
    return [STAGE_CONVENTION_SIGNED, STAGE_CONVENTION_STAGEVET, STAGE_CONVENTION_EXEMPT];
}

/**
 * Si l'évaluation par le maître de stage est activée pour l'activité et le stage a commencé,
 * génère (si besoin) un jeton d'accès et envoie l'invitation par courriel au maître de stage.
 * Ne renvoie pas une invitation déjà acceptée pour envoi. Un jeton existant est réutilisé,
 * y compris après un échec d'envoi. Appelée par la tâche planifiée \mod_stage\task\send_tutor_evaluation_requests, qui
 * s'appuie sur stage_get_entries_needing_tutor_request() pour ne cibler que les saisies dont le
 * premier jour de stage est arrivé : envoyer l'invitation dès l'auto-évaluation de l'étudiant (qui
 * peut être saisie bien avant le début du stage) enverrait le questionnaire au maître de stage
 * avant même que le stage ait commencé.
 *
 * @param stdClass $stage
 * @param stdClass $cm Course module.
 * @param stdClass $entry
 * @return bool True si le courriel a été accepté pour envoi.
 */
function stage_maybe_request_tutor_evaluation(stdClass $stage, stdClass $cm, stdClass $entry) {
    global $DB;

    if (
        empty($entry->datestart) || $entry->datestart > time()
        || !in_array((int) $entry->status, stage_tutor_invitation_statuses(), true)
        || !in_array((int) $entry->conventionstatus, stage_tutor_invitation_convention_statuses(), true)
        || !empty($entry->tutorbypassed) || !empty($entry->tutortime)
    ) {
        return false;
    }

    $theme = $DB->get_record('stage_theme', ['id' => $entry->themeid]);
    if (!stage_tutor_evaluation_enabled($stage, $theme) || !empty($entry->tutorrequesttime)) {
        return false;
    }

    $detail = stage_get_convention_detail($entry->id);
    if (!$detail || empty($detail->tutoremail)) {
        return false;
    }

    if (!stage_get_tutor_eval_url($stage, $entry)) {
        return false;
    }

    return stage_notify_tutor_evaluation_request($stage, $cm, $entry, $detail->tutorname, $detail->tutoremail);
}

/**
 * Récupère une saisie de stage à partir du jeton d'accès du maître de stage.
 *
 * @param string $token
 * @return stdClass|false
 */
function stage_get_entry_by_tutor_token($token) {
    global $DB;
    if (empty($token)) {
        return false;
    }
    $entry = $DB->get_record('stage_entry', ['tutortoken' => $token]);
    // Couvre aussi les saisies annulées avant l'ajout de la révocation du jeton.
    return $entry && (int) $entry->status !== STAGE_STATUS_ANNULE ? $entry : false;
}

/**
 * URL à jeton permettant au maître de stage de répondre au questionnaire d'évaluation, à
 * l'usage de la DEVE (récupération du lien pour le transmettre par un autre moyen que le
 * courriel automatique, par exemple). Génère le jeton si besoin, comme
 * stage_maybe_request_tutor_evaluation() mais sans envoyer de courriel.
 *
 * @param stdClass $stage Activité à laquelle appartient la saisie.
 * @param stdClass $entry Saisie à évaluer.
 * @return moodle_url|null Null si l'évaluation par le maître de stage n'est pas activée ou si
 *                          les coordonnées du maître de stage sont inconnues.
 */
function stage_get_tutor_eval_url(stdClass $stage, stdClass $entry) {
    global $DB;

    if ((int) $DB->get_field('stage_entry', 'status', ['id' => $entry->id], MUST_EXIST) === STAGE_STATUS_ANNULE) {
        return null;
    }
    $theme = $DB->get_record('stage_theme', ['id' => $entry->themeid]);
    if (!stage_tutor_evaluation_enabled($stage, $theme)) {
        return null;
    }

    if (empty($entry->tutortoken)) {
        $detail = stage_get_convention_detail($entry->id);
        if (!$detail || empty($detail->tutoremail)) {
            return null;
        }
        // Écriture conditionnelle : l'affichage de deve.php et la tâche planifiée peuvent créer le
        // jeton au même moment, à partir d'une saisie lue avant l'autre. Le second ne doit pas
        // remplacer un jeton déjà créé, dont le lien a peut-être déjà été envoyé ou copié.
        $DB->execute(
            "UPDATE {stage_entry} SET tutortoken = :token WHERE id = :id AND tutortoken IS NULL",
            ['token' => bin2hex(random_bytes(32)), 'id' => $entry->id]
        );
        $entry->tutortoken = $DB->get_field('stage_entry', 'tutortoken', ['id' => $entry->id], MUST_EXIST);
        if (empty($entry->tutortoken)) {
            return null;
        }
    }

    return new moodle_url('/mod/stage/tutor_eval.php', ['token' => $entry->tutortoken]);
}

/**
 * Renvoie (relance) au maître de stage le courriel d'invitation à évaluer le stage, en
 * réutilisant le jeton déjà généré (ou en le générant si besoin). Contrairement à
 * stage_maybe_request_tutor_evaluation(), envoie systématiquement le courriel : à l'usage de la
 * DEVE, qui décide elle-même de relancer.
 *
 * @param stdClass $stage
 * @param stdClass $cm Course module.
 * @param stdClass $entry
 * @return bool True si le courriel a pu être envoyé.
 */
function stage_resend_tutor_evaluation_request(stdClass $stage, stdClass $cm, stdClass $entry) {
    $detail = stage_get_convention_detail($entry->id);
    if (!$detail || empty($detail->tutoremail)) {
        return false;
    }

    if (!stage_get_tutor_eval_url($stage, $entry)) {
        return false;
    }

    return stage_notify_tutor_evaluation_request($stage, $cm, $entry, $detail->tutorname, $detail->tutoremail);
}

/**
 * Ignore l'évaluation du maître de stage pour cette saisie (« shunt » DEVE) : marque la saisie
 * comme telle pour que son absence n'empêche plus la validation finale. Réversible en
 * réinitialisant la saisie (stage_reset_entry), qui remet tutorbypassed à 0.
 *
 * N'agit que sur un stage encore en cours de circuit (ni annulé, ni refusé, ni validé) : sur un
 * stage déjà décidé, le contournement n'a plus d'objet.
 *
 * @param stdClass $entry
 * @return bool False si le stage n'était plus dans un statut permettant le contournement.
 */
function stage_bypass_tutor_eval(stdClass $entry) {
    $entry->tutorbypassed = 1;
    $entry->timemodified = time();
    $applied = stage_update_entry_if($entry, ['tutorbypassed', 'timemodified'], 'status >= :registered AND status < :validated', [
        'registered' => STAGE_STATUS_ENREGISTRE, 'validated' => STAGE_STATUS_VALIDE_DEVE,
    ]);
    if ($applied) {
        stage_trigger_entry_event(\mod_stage\event\entry_tutor_bypassed::class, $entry->id);
    }
    return $applied;
}

/**
 * Enregistre l'évaluation en texte libre du maître de stage (utilisée quand la thématique ne
 * définit aucune question de type "tutor" : les réponses au questionnaire, elles, sont déjà
 * enregistrées via stage_save_answers()).
 *
 * Écrit à condition que le stage ne soit pas annulé et pas encore évalué par le maître de stage :
 * le formulaire, ouvert avant une annulation ou dans un second navigateur, ne doit pas enregistrer
 * une évaluation sur un lien révoqué, ni remplacer la première. Ni sur un stage dont l'évaluation
 * du maître de stage a été contournée par la DEVE, ou déjà validé par elle (voir
 * stage_tutor_eval_closed()) : le lien, sans expiration, ne rouvre pas un dossier clos.
 *
 * @param stdClass $entry
 * @param string|null $comment
 * @return bool False si l'évaluation n'a pas été enregistrée.
 */
function stage_apply_tutor_eval(stdClass $entry, $comment = null) {
    $update = (object) [
        'id' => $entry->id,
        'tutortime' => time(),
        'timemodified' => time(),
    ];
    if ($comment !== null) {
        $update->tutoreval = $comment;
    }
    $where = 'status <> :cancelled AND status <> :validated AND tutorbypassed = 0 AND (tutortime IS NULL OR tutortime = 0)';
    $params = ['cancelled' => STAGE_STATUS_ANNULE, 'validated' => STAGE_STATUS_VALIDE_DEVE];
    if (!stage_update_entry_if($update, ['tutortime', 'tutoreval', 'timemodified'], $where, $params)) {
        return false;
    }
    stage_trigger_entry_event(\mod_stage\event\entry_tutor_evaluated::class, $entry->id);
    return true;
}

/**
 * Vrai si le maître de stage ne peut plus évaluer le stage, sans l'avoir fait : la DEVE a
 * contourné son évaluation, ou a validé le stage.
 *
 * @param stdClass $entry
 * @return bool
 */
function stage_tutor_eval_closed(stdClass $entry) {
    return empty($entry->tutortime)
        && (!empty($entry->tutorbypassed) || (int) $entry->status === STAGE_STATUS_VALIDE_DEVE);
}

/**
 * Enregistre l'évaluation soumise par le maître de stage (tutor_eval.php) après l'avoir validée.
 * Une erreur (réponse obligatoire manquante, choix inconnu, commentaire vide) est renvoyée sous
 * forme de message plutôt que levée en exception : la page la réaffiche avec les réponses déjà
 * saisies, que le maître de stage, sans compte Moodle, ne doit pas avoir à retaper.
 *
 * @param stdClass $entry
 * @param array $questions Questionnaire « tutor » de la thématique (vide : commentaire libre).
 * @param array $submitted questionid => réponse soumise.
 * @param string|null $comment Commentaire libre, en l'absence de questionnaire.
 * @param string $lang Langue du formulaire.
 * @return string|null Message d'erreur, ou null si l'évaluation est enregistrée.
 */
function stage_submit_tutor_eval(stdClass $entry, array $questions, array $submitted, $comment, $lang = 'fr') {
    if (!empty($questions)) {
        try {
            stage_validate_answers($questions, $submitted, $lang);
        } catch (moodle_exception $e) {
            return $e->getMessage();
        }
        // Les réponses ne sont enregistrées qu'avec l'évaluation elle-même : rien n'est écrit sur un
        // stage annulé, ou déjà évalué, depuis l'ouverture du formulaire.
        $applied = stage_run_entry_transition(function () use ($entry, $questions, $submitted) {
            if (!stage_apply_tutor_eval($entry)) {
                return false;
            }
            stage_save_answers($entry->id, $questions, $submitted);
            return true;
        });
    } else {
        if (trim((string) $comment) === '') {
            return get_string_manager()->get_string('tutorevalcommentrequired', 'mod_stage', null, $lang);
        }
        $applied = stage_apply_tutor_eval($entry, $comment);
    }
    return $applied ? null : get_string_manager()->get_string('tutorevalinvalidtoken', 'mod_stage', null, $lang);
}

/**
 * Libellé lisible d'un type d'évaluation (student/teacher/tutor), pour l'affichage dans
 * questions.php.
 *
 * @param string $evaltype
 * @return string
 */
function stage_evaltype_label($evaltype) {
    switch ($evaltype) {
        case 'student':
            return get_string('evaltype_student', 'mod_stage');
        case 'teacher':
            return get_string('evaltype_teacher', 'mod_stage');
        case 'tutor':
            return get_string('evaltype_tutor', 'mod_stage');
        case 'request':
            return get_string('evaltype_request', 'mod_stage');
        default:
            return $evaltype;
    }
}

/**
 * Récupère le fichier PDF d'un gabarit de convention (stocké via l'API fichiers de Moodle,
 * itemid = id du gabarit).
 *
 * @param context $context Contexte du module stage.
 * @param int $templateid
 * @return \stored_file|null
 */
function stage_get_convention_template_file(context $context, $templateid) {
    $fs = get_file_storage();
    $files = $fs->get_area_files($context->id, 'mod_stage', 'conventiontemplate', $templateid, 'itemid', false);
    return $files ? reset($files) : null;
}

/**
 * Récupère le logo (gauche ou droit) affiché sur la page 1 de toutes les conventions du stage.
 *
 * @param context $context Contexte du module stage.
 * @param string $side 'left' ou 'right'.
 * @return \stored_file|null
 */
function stage_get_convention_logo_file(context $context, $side) {
    $fs = get_file_storage();
    $filearea = $side === 'right' ? 'conventionlogoright' : 'conventionlogoleft';
    $files = $fs->get_area_files($context->id, 'mod_stage', $filearea, 0, 'itemid', false);
    return $files ? reset($files) : null;
}

/**
 * Téléphones de la convention dont il faut savoir s'ils sont des mobiles : la signature
 * électronique envoie son code par SMS, qui n'arrive pas sur une ligne fixe.
 *
 * @return string[] Champs de stage_convention_detail.
 */
function stage_convention_phone_fields() {
    return ['studentphone', 'hostphone', 'tutorphone'];
}

/**
 * Ajoute sous un téléphone de la convention la case « Ce numéro est un mobile », pour une activité
 * qui signe par Sign.vet, précédée une fois par formulaire d'un avertissement qui en explique
 * l'effet. Sans cette confirmation, le numéro n'est pas transmis : la personne signe par courriel
 * seul. Ne fait rien pour une activité qui signe sur papier.
 *
 * @param MoodleQuickForm $mform
 * @param string $phonefield Champ du téléphone (voir stage_convention_phone_fields()).
 * @param bool $signvet L'activité signe ses conventions par Sign.vet.
 * @return void
 */
function stage_add_phone_mobile_field(MoodleQuickForm $mform, $phonefield, $signvet) {
    if (!$signvet) {
        return;
    }
    if (!$mform->elementExists('phonemobileinfo')) {
        $warning = $mform->createElement(
            'static',
            'phonemobileinfo',
            '',
            html_writer::div(get_string('phonemobileinfo', 'mod_stage'), 'alert alert-warning')
        );
        $mform->insertElementBefore($warning, $phonefield);
    }
    $mform->addElement(
        'select',
        $phonefield . 'country',
        get_string('phonecountry', 'mod_stage'),
        stage_phone_country_options()
    );
    $mform->setDefault($phonefield . 'country', '33');
    $mform->addElement('advcheckbox', $phonefield . 'mobile', '', get_string('phoneismobile', 'mod_stage'));
}

/**
 * Indicatifs de pays proposés à côté d'un téléphone de la convention : ceux dont le module sait
 * reconnaître les mobiles. La France, premier choix, vaut aussi pour un numéro saisi avec son
 * indicatif, qui l'emporte toujours sur le choix de la liste.
 *
 * @return string[] Libellés, indexés par indicatif.
 */
function stage_phone_country_options() {
    $countries = get_string_manager()->get_list_of_countries(true);
    $options = ['33' => get_string('phonecountryfrance', 'mod_stage')];
    $others = [];
    foreach (\mod_stage\local\signvet\manager::mobile_countries() as $prefix => $codes) {
        if ((string) $prefix === '33') {
            continue;
        }
        $names = array_map(fn($code) => $countries[$code] ?? $code, $codes);
        $others[(string) $prefix] = implode(', ', $names) . ' (+' . $prefix . ')'
            . ((string) $prefix === '1' ? get_string('phonecountryemailonly', 'mod_stage') : '');
    }
    \core_collator::asort($others);
    return $options + $others;
}

/**
 * Téléphone tel qu'il est enregistré : un numéro saisi sans indicatif, pour un pays autre que la
 * France choisi dans la liste, reçoit l'indicatif de ce pays (« 0470 12 34 56 » en Belgique
 * devient « +32 470 12 34 56 »). Un numéro saisi avec son indicatif (+..., 00...) est gardé tel
 * quel, comme un numéro français.
 *
 * @param string $phone Numéro saisi.
 * @param string $country Indicatif choisi (voir stage_phone_country_options()).
 * @return string
 */
function stage_phone_with_country($phone, $country) {
    $phone = trim((string) $phone);
    $country = (string) $country;
    $countries = \mod_stage\local\signvet\manager::mobile_countries();
    if (
        $phone === '' || $country === '33' || !isset($countries[$country])
            || $phone[0] === '+' || strncmp($phone, '00', 2) === 0
    ) {
        return $phone;
    }
    // Le zéro initial d'un numéro national tombe après l'indicatif, sauf en Italie et en Amérique
    // du Nord, où le numéro national se compose tel quel.
    if (!in_array($country, ['39', '1'], true)) {
        $phone = preg_replace('/^0/', '', $phone);
    }
    return '+' . $country . ' ' . $phone;
}

/**
 * Contrôle les confirmations « Ce numéro est un mobile » : un numéro confirmé doit être reconnu
 * comme un mobile de son pays (pays choisi dans la liste, ou indicatif saisi dans le numéro).
 *
 * Pour un stage à l'étranger, le numéro confirmé de l'organisme ou du maître de stage doit dire son
 * pays : laissé sur « France » et saisi sans indicatif, un mobile suisse (079...) ou néerlandais
 * (06...) a la forme d'un mobile français, et le code de signature partirait à un autre numéro.
 *
 * @param array $data Données du formulaire.
 * @param bool $abroad Le stage a lieu à l'étranger.
 * @return string[] Erreurs, indexées par champ.
 */
function stage_validate_phone_mobile_flags(array $data, $abroad = false) {
    $errors = [];
    foreach (stage_convention_phone_fields() as $field) {
        if (empty($data[$field . 'mobile'])) {
            continue;
        }
        $entered = trim((string) ($data[$field] ?? ''));
        if (
            $abroad && $field !== 'studentphone' && ($data[$field . 'country'] ?? '33') === '33'
                && $entered !== '' && $entered[0] !== '+' && strncmp($entered, '00', 2) !== 0
        ) {
            $errors[$field . 'mobile'] = get_string('phoneneedscountry', 'mod_stage');
            continue;
        }
        $phone = stage_phone_with_country($data[$field] ?? '', $data[$field . 'country'] ?? '33');
        // Un numéro d'Amérique du Nord est accepté tel quel : il n'est de toute façon pas transmis.
        if (
            \mod_stage\local\signvet\manager::normalise_mobile($phone) === ''
                && !\mod_stage\local\signvet\manager::is_north_american($phone)
        ) {
            $errors[$field . 'mobile'] = get_string('phonenotmobile', 'mod_stage');
        }
    }
    return $errors;
}

/**
 * Reporte sur le détail de la convention à enregistrer les confirmations « Ce numéro est un
 * mobile », et ajoute aux téléphones déjà reportés l'indicatif du pays choisi dans la liste (voir
 * stage_phone_with_country()). Une case absente du formulaire (activité qui signe sur papier, coordonnées de
 * l'étudiant masquées à un enseignant) garde sa valeur enregistrée.
 *
 * @param stdClass $target Détail à enregistrer.
 * @param stdClass $data Données du formulaire.
 * @param int $entryid Saisie, ou 0 pour une saisie en cours de création.
 * @return void
 */
function stage_copy_phone_mobile_flags(stdClass $target, stdClass $data, $entryid) {
    $existing = $entryid ? stage_get_convention_detail($entryid) : null;
    foreach (stage_convention_phone_fields() as $field) {
        $country = $field . 'country';
        if (isset($data->$country) && isset($data->$field) && isset($target->$field)) {
            $target->$field = stage_phone_with_country($target->$field, $data->$country);
        }
        $flag = $field . 'mobile';
        if (isset($data->$flag)) {
            $target->$flag = !empty($data->$flag) ? 1 : 0;
        } else {
            $target->$flag = $existing ? (int) ($existing->$flag ?? 0) : 0;
        }
    }
}

/**
 * Libellé de l'action de la DEVE sur une convention éditée : « Marquer signée » pour une activité
 * qui signe sur papier, « Suivre les signatures » pour une activité qui signe par Sign.vet, où la
 * convention passe à « signée » d'elle-même et où l'action ouvre le suivi des signataires.
 *
 * @param stdClass|int $stage Activité, ou son identifiant.
 * @return string
 */
function stage_convention_sign_label($stage) {
    global $DB;
    static $modes = [];

    if (!\mod_stage\local\signvet\manager::is_configured()) {
        return get_string('conventionmarksigned', 'mod_stage');
    }
    $stageid = is_object($stage) ? (int) $stage->id : (int) $stage;
    if (is_object($stage) && isset($stage->conventionsignmode)) {
        $modes[$stageid] = (int) $stage->conventionsignmode;
    } else if (!isset($modes[$stageid]) || PHPUNIT_TEST) {
        $modes[$stageid] = (int) $DB->get_field('stage', 'conventionsignmode', ['id' => $stageid]);
    }
    return $modes[$stageid] === STAGE_CONVENTION_SIGNMODE_SIGNVET
        ? get_string('signvetfollow', 'mod_stage')
        : get_string('conventionmarksigned', 'mod_stage');
}

/**
 * Récupère la convention de stage signée (PDF scanné), téléversée par la DEVE lors du passage au
 * statut "signée".
 *
 * @param context $context Contexte du module stage.
 * @param int $entryid
 * @return \stored_file|null
 */
function stage_get_signed_convention_file(context $context, $entryid) {
    $fs = get_file_storage();
    $files = $fs->get_area_files($context->id, 'mod_stage', 'signedconvention', $entryid, 'itemid', false);
    return $files ? reset($files) : null;
}

/**
 * Parmi des saisies, celles dont la convention signée a été déposée (voir
 * stage_get_signed_convention_file()) : une requête pour toute une liste, au lieu d'une lecture de
 * zone de fichiers par ligne.
 *
 * @param context $context Contexte du module stage.
 * @param int[] $entryids
 * @return true[] Indexé par identifiant de saisie.
 */
function stage_signed_convention_entryids(context $context, array $entryids) {
    return stage_entryids_with_files($context, 'signedconvention', $entryids);
}

/**
 * Parmi des saisies, celles qui ont au moins un fichier dans une zone de fichiers du module.
 *
 * @param context $context Contexte du module stage.
 * @param string $filearea
 * @param int[] $entryids
 * @return true[] Indexé par identifiant de saisie.
 */
function stage_entryids_with_files(context $context, $filearea, array $entryids) {
    global $DB;

    $found = [];
    $entryids = array_values(array_unique(array_map('intval', $entryids)));
    foreach (array_chunk($entryids, STAGE_SQL_CHUNK) as $chunk) {
        [$insql, $inparams] = $DB->get_in_or_equal($chunk, SQL_PARAMS_NAMED, 'entry');
        $itemids = $DB->get_fieldset_select(
            'files',
            'DISTINCT itemid',
            "contextid = :contextid AND component = 'mod_stage' AND filearea = :filearea
                AND filename <> '.' AND itemid $insql",
            ['contextid' => $context->id, 'filearea' => $filearea] + $inparams
        );
        foreach ($itemids as $itemid) {
            $found[(int) $itemid] = true;
        }
    }
    return $found;
}

/**
 * Types de fichier acceptés pour le rapport de stage et ses pièces jointes.
 *
 * @return string[] Extensions, avec leur point.
 */
function stage_report_accepted_types() {
    return [
        '.pdf', '.doc', '.docx', '.odt', '.rtf', '.txt',
        '.ppt', '.pptx', '.odp', '.xls', '.xlsx', '.ods', '.csv',
        '.jpg', '.jpeg', '.png', '.zip',
    ];
}

/**
 * Rapports de stage (documents déposés par l'étudiant lors de son auto-évaluation) pour une
 * saisie donnée.
 *
 * @param context $context Contexte du module stage.
 * @param int $entryid
 * @return \stored_file[] Indexés par pathnamehash, éventuellement vide.
 */
function stage_get_report_files(context $context, $entryid) {
    $fs = get_file_storage();
    return $fs->get_area_files($context->id, 'mod_stage', STAGE_REPORT_FILEAREA, $entryid, 'filename', false);
}

/**
 * Rapports de stage de plusieurs saisies, en une requête (voir stage_get_report_files()) : pour
 * les listes, où une lecture de zone de fichiers par ligne se payait même sans aucun rapport.
 *
 * @param context $context Contexte du module stage.
 * @param int[] $entryids
 * @return array entryid => \stored_file[] indexés par pathnamehash et triés par nom ; les saisies
 *               sans rapport sont absentes.
 */
function stage_get_report_files_by_entry(context $context, array $entryids) {
    global $DB;

    $fs = get_file_storage();
    $byentry = [];
    $entryids = array_values(array_unique(array_map('intval', $entryids)));
    foreach (array_chunk($entryids, STAGE_SQL_CHUNK) as $chunk) {
        [$insql, $inparams] = $DB->get_in_or_equal($chunk, SQL_PARAMS_NAMED, 'entry');
        $records = $DB->get_records_select(
            'files',
            "contextid = :contextid AND component = 'mod_stage' AND filearea = :filearea
                AND filename <> '.' AND itemid $insql",
            ['contextid' => $context->id, 'filearea' => STAGE_REPORT_FILEAREA] + $inparams,
            'itemid ASC, filename ASC'
        );
        foreach ($records as $record) {
            $byentry[(int) $record->itemid][$record->pathnamehash] = $fs->get_file_instance($record);
        }
    }
    return $byentry;
}

/**
 * Mode de dépôt du rapport de stage défini pour une thématique (aucun / facultatif / obligatoire).
 *
 * @param stdClass|null $theme
 * @return int Une des constantes STAGE_REPORT_*.
 */
function stage_theme_report_mode(?stdClass $theme) {
    return $theme === null ? STAGE_REPORT_NONE : (int) $theme->reportmode;
}

/**
 * Libellés des modes de dépôt du rapport de stage, pour les listes déroulantes de themes.php.
 *
 * @return array int => libellé
 */
function stage_report_mode_options() {
    return [
        STAGE_REPORT_NONE => get_string('reportmode_none', 'mod_stage'),
        STAGE_REPORT_OPTIONAL => get_string('reportmode_optional', 'mod_stage'),
        STAGE_REPORT_REQUIRED => get_string('reportmode_required', 'mod_stage'),
    ];
}

/**
 * Documents d'objectifs de stage déposés par la DEVE pour une thématique (voir
 * theme_objectives.php) : ils décrivent ce qui est attendu de l'étudiant sur cette thématique et
 * sont téléchargeables par l'étudiant, les enseignants et le maître de stage.
 *
 * @param context $context Contexte du module stage.
 * @param int $themeid
 * @return \stored_file[] Indexés par pathnamehash, éventuellement vide.
 */
function stage_get_theme_objective_files(context $context, $themeid) {
    $fs = get_file_storage();
    return $fs->get_area_files(
        $context->id,
        'mod_stage',
        STAGE_THEME_OBJECTIVE_FILEAREA,
        $themeid,
        'filename',
        false
    );
}

/**
 * Liens de téléchargement des documents d'objectifs d'une thématique.
 *
 * Les paramètres d'identification du demandeur sont laissés à l'appelant plutôt que déduits ici :
 * une page Moodle passe l'identifiant du module ('id' => cm->id), la page d'évaluation du maître
 * de stage passe son jeton ('token' => ...), seul justificatif dont il dispose (voir
 * theme_objective_file.php, qui accepte les deux).
 *
 * @param context $context Contexte du module stage.
 * @param int $themeid
 * @param array $urlparams Paramètres identifiant le demandeur : ['id' => cmid] ou ['token' => jeton].
 * @return string HTML, chaîne vide si aucun document n'a été déposé.
 */
function stage_render_theme_objective_links(context $context, $themeid, array $urlparams) {
    $files = stage_get_theme_objective_files($context, $themeid);
    if (empty($files)) {
        return '';
    }

    $items = [];
    foreach ($files as $file) {
        $url = new moodle_url(
            '/mod/stage/theme_objective_file.php',
            $urlparams + ['themeid' => $themeid, 'pathnamehash' => $file->get_pathnamehash()]
        );
        $items[] = html_writer::link($url, $file->get_filename())
            . html_writer::span(' (' . display_size($file->get_filesize()) . ')', 'text-muted');
    }

    return html_writer::alist($items);
}

/**
 * Documents et liste des objectifs à consulter avant de choisir un stage.
 *
 * @param context $context Contexte de l'activité.
 * @param stdClass $cm Module de cours.
 * @param stdClass $theme Thématique vérifiée dans l'activité par l'appelant.
 * @return string HTML.
 */
function stage_render_theme_objectives_content(context $context, stdClass $cm, stdClass $theme) {
    global $OUTPUT;

    $links = stage_render_theme_objective_links($context, $theme->id, ['id' => $cm->id]);
    $out = $OUTPUT->heading(get_string('themeobjectivefiles', 'mod_stage'), 3);
    $out .= $links !== '' ? $links : $OUTPUT->notification(get_string('nothemeobjectivefiles', 'mod_stage'), 'info');
    $out .= $OUTPUT->heading(get_string('themechecklist', 'mod_stage'), 3);
    $items = stage_get_theme_checklist($theme->id);
    if (empty($items)) {
        return $out . $OUTPUT->notification(get_string('nochecklistitemsyet', 'mod_stage'), 'info');
    }

    $out .= html_writer::tag('p', get_string('themeobjectivespreviewintro', 'mod_stage'));
    $table = new html_table();
    $table->head = [get_string('checklistitem', 'mod_stage'), get_string('checklistitemdescription', 'mod_stage')];
    foreach ($items as $item) {
        $table->data[] = [
            format_string($item->name),
            trim((string) $item->description) !== '' ? format_text($item->description, FORMAT_PLAIN) : '-',
        ];
    }
    return $out . html_writer::table($table);
}

/**
 * Section « Objectifs de stage » listant, thématique par thématique, les documents à télécharger.
 *
 * Affichée sur la page de synthèse de l'étudiant (donc aussi pour la DEVE et les enseignants qui
 * consultent cette synthèse, voir stage_print_student_dashboard()) : les objectifs sont attachés à
 * la thématique et non à un stage précis, ils n'ont donc pas leur place dans la liste des saisies.
 *
 * @param context $context Contexte du module stage.
 * @param stdClass $cm Course module.
 * @param array $themes Thématiques à présenter (objets stage_theme).
 * @return string HTML, chaîne vide si aucune thématique n'a de document.
 */
function stage_render_theme_objectives_section(context $context, stdClass $cm, array $themes) {
    global $DB, $OUTPUT;

    $table = new html_table();
    $table->head = [get_string('theme', 'mod_stage'), get_string('themeobjectivefiles', 'mod_stage')];
    // Une seule requête pour savoir quelles thématiques ont des documents, plutôt qu'une lecture
    // de zone de fichiers par thématique : la plupart n'en ont aucun.
    $withfiles = $DB->get_fieldset_sql(
        "SELECT DISTINCT itemid
           FROM {files}
          WHERE contextid = :contextid AND component = 'mod_stage' AND filearea = :filearea AND filename <> '.'",
        ['contextid' => $context->id, 'filearea' => STAGE_THEME_OBJECTIVE_FILEAREA]
    );
    $withfiles = array_flip(array_map('intval', $withfiles));
    foreach ($themes as $theme) {
        if (!isset($withfiles[(int) $theme->id])) {
            continue;
        }
        $links = stage_render_theme_objective_links($context, $theme->id, ['id' => $cm->id]);
        if ($links === '') {
            // Une thématique sans document n'a rien à montrer ici : la lister vide ne ferait
            // qu'allonger le tableau sans rien apprendre.
            continue;
        }
        $table->data[] = [format_string($theme->name), $links];
    }
    if (empty($table->data)) {
        return '';
    }

    return $OUTPUT->heading(get_string('themeobjectives', 'mod_stage'), 4)
        . html_writer::table($table);
}

/**
 * Éléments de la check-list des prérequis d'une thématique, dans l'ordre d'affichage.
 *
 * @param int $themeid
 * @return array id => enregistrement stage_theme_checklist.
 */
function stage_get_theme_checklist($themeid) {
    global $DB;

    return $DB->get_records('stage_theme_checklist', ['themeid' => $themeid], 'sortorder ASC, id ASC');
}

/**
 * Check-lists de plusieurs thématiques en une requête, pour les formulaires qui doivent présenter
 * les éléments de toutes les thématiques proposées (la thématique n'y étant choisie qu'au moment
 * de la saisie, voir student_register_form).
 *
 * @param array $themeids
 * @return array themeid => [éléments], une entrée par thématique demandée (éventuellement vide).
 */
function stage_get_theme_checklists(array $themeids) {
    global $DB;

    $themeids = array_values(array_filter(array_unique(array_map('intval', $themeids))));
    $result = array_fill_keys($themeids, []);
    if (empty($themeids)) {
        return $result;
    }

    [$insql, $inparams] = $DB->get_in_or_equal($themeids);
    $items = $DB->get_records_select(
        'stage_theme_checklist',
        "themeid $insql",
        $inparams,
        'sortorder ASC, id ASC'
    );
    foreach ($items as $item) {
        $result[(int) $item->themeid][$item->id] = $item;
    }

    return $result;
}

/**
 * Supprime un élément de check-list et, avec lui, les réponses déjà données par les étudiants :
 * sans cela, elles resteraient rattachées à un objectif disparu, impossible à afficher.
 *
 * @param int $itemid
 * @return void
 */
function stage_delete_theme_checklist_item($itemid) {
    global $DB;

    $DB->delete_records('stage_entry_checklist', ['itemid' => $itemid]);
    $DB->delete_records('stage_theme_checklist', ['id' => $itemid]);
}

/**
 * Supprime la check-list d'une thématique (ses éléments et les réponses associées), lorsque la
 * thématique elle-même disparaît.
 *
 * @param int $themeid
 * @return void
 */
function stage_delete_theme_checklist($themeid) {
    global $DB;

    foreach ($DB->get_fieldset_select('stage_theme_checklist', 'id', 'themeid = ?', [$themeid]) as $itemid) {
        stage_delete_theme_checklist_item($itemid);
    }
}

/**
 * Réponses données à la check-list des prérequis pour une saisie de stage.
 *
 * @param int $entryid
 * @return array itemid => enregistrement stage_entry_checklist.
 */
function stage_get_entry_checklist($entryid) {
    global $DB;

    $rows = $DB->get_records('stage_entry_checklist', ['entryid' => $entryid]);
    $result = [];
    foreach ($rows as $row) {
        $result[(int) $row->itemid] = $row;
    }

    return $result;
}

/**
 * Enregistre les réponses à la check-list des prérequis d'une saisie.
 *
 * Les réponses portant sur des éléments qui ne font plus partie de la check-list attendue sont
 * supprimées : c'est le cas lorsque l'étudiant change la thématique de son stage avant que sa
 * convention ne soit éditée, les objectifs de l'ancienne thématique n'ayant alors plus de sens.
 *
 * @param int $entryid
 * @param array $items Éléments attendus (voir stage_get_theme_checklist()).
 * @param array $submitted itemid => objet {checked, explanation}, tel que renvoyé par
 *                         stage_extract_submitted_checklist().
 * @return void
 */
function stage_save_entry_checklist($entryid, array $items, array $submitted) {
    global $DB;

    $now = time();
    $existing = stage_get_entry_checklist($entryid);

    $keptids = [];
    foreach ($items as $item) {
        $answer = $submitted[$item->id] ?? null;
        if ($answer === null) {
            continue;
        }
        $keptids[] = (int) $item->id;
        $checked = !empty($answer->checked) ? 1 : 0;
        // La justification n'a de sens que pour un objectif non coché : la conserver après coup
        // laisserait un commentaire orphelin s'afficher à côté d'un objectif finalement atteint.
        $explanation = $checked ? '' : (string) $answer->explanation;

        $record = $existing[(int) $item->id] ?? null;
        if ($record) {
            if ((int) $record->checked === $checked && (string) $record->explanation === $explanation) {
                continue;
            }
            $record->checked = $checked;
            $record->explanation = $explanation;
            $record->timemodified = $now;
            $DB->update_record('stage_entry_checklist', $record);
        } else {
            $DB->insert_record('stage_entry_checklist', (object) [
                'entryid' => $entryid,
                'itemid' => $item->id,
                'checked' => $checked,
                'explanation' => $explanation,
                'timecreated' => $now,
                'timemodified' => $now,
            ]);
        }
    }

    $obsolete = array_diff(array_keys($existing), $keptids);
    if (!empty($obsolete)) {
        [$insql, $inparams] = $DB->get_in_or_equal($obsolete);
        $DB->delete_records_select(
            'stage_entry_checklist',
            "entryid = ? AND itemid $insql",
            array_merge([$entryid], $inparams)
        );
    }
}

/**
 * Nom du champ de formulaire portant la case à cocher d'un élément de check-list.
 *
 * @param int $itemid
 * @return string
 */
function stage_checklist_check_field($itemid) {
    return 'checklistitem_' . $itemid;
}

/**
 * Nom du champ de formulaire portant la justification libre d'un élément de check-list.
 *
 * @param int $itemid
 * @return string
 */
function stage_checklist_comment_field($itemid) {
    return 'checklistcomment_' . $itemid;
}

/**
 * Nom du champ de formulaire d'une question du questionnaire de demande de stage. La thématique
 * fait partie du nom : une même question peut figurer dans les listes de plusieurs thématiques
 * proposées ensemble (student_register.php), seule celle de la thématique choisie compte.
 *
 * @param int $themeid
 * @param int $questionid
 * @return string
 */
function stage_request_question_field($themeid, $questionid) {
    return 'rq_' . (int) $themeid . '_' . (int) $questionid;
}

/**
 * Questionnaires de demande de stage des thématiques données (liste d'évaluation de type request
 * choisie par chacune).
 *
 * @param int[] $themeids
 * @return array themeid => [questionid => stage_question] ; thématiques sans questionnaire omises.
 */
function stage_get_request_questions_by_theme(array $themeids) {
    global $DB;

    if (!$themeids) {
        return [];
    }
    // La liste de chaque thématique en une requête, puis les questions d'une liste une seule fois,
    // même si plusieurs thématiques la partagent.
    $listids = $DB->get_records_list('stage_theme', 'id', $themeids, '', 'id, requestlistid');
    $bylist = [];
    $bytheme = [];
    foreach ($themeids as $themeid) {
        $listid = (int) ($listids[$themeid]->requestlistid ?? 0);
        if (!$listid) {
            continue;
        }
        $bylist[$listid] = $bylist[$listid] ?? stage_get_evallist_questions($listid);
        if ($bylist[$listid]) {
            $bytheme[(int) $themeid] = $bylist[$listid];
        }
    }
    return $bytheme;
}

/**
 * Ajoute à un formulaire Moodle les questions du questionnaire de demande de stage. Avec
 * $themefield, les questions d'une thématique ne s'affichent que si elle est choisie.
 *
 * Une note, un choix ou un oui/non se donnent par une liste déroulante, des cases à cocher par une
 * liste à sélection multiple, une date par un sélecteur de date, un nombre ou un texte court dans
 * un champ texte, une réponse libre dans une zone de texte. Les réponses obligatoires sont
 * contrôlées côté serveur (stage_validate_request_answers()).
 *
 * @param \MoodleQuickForm $mform
 * @param array $questionsbytheme themeid => questions (voir stage_get_request_questions_by_theme()).
 * @param string|null $themefield Champ du formulaire portant la thématique choisie.
 * @return void
 */
function stage_add_request_question_fields(\MoodleQuickForm $mform, array $questionsbytheme, $themefield = null) {
    if (!$questionsbytheme) {
        return;
    }
    $mform->addElement('header', 'requestquestionsheader', get_string('requestquestionnaire', 'mod_stage'));
    $mform->setExpanded('requestquestionsheader');
    $mform->addElement(
        'static',
        'requestquestionsintro',
        '',
        html_writer::div(get_string('requestquestionnaireintro', 'mod_stage'), 'text-muted')
    );
    foreach ($questionsbytheme as $themeid => $questions) {
        foreach ($questions as $question) {
            $field = stage_request_question_field($themeid, $question->id);
            $label = format_string($question->name) . (!empty($question->required) ? ' *' : '');
            if ($question->qtype === 'rating' || $question->qtype === 'choice') {
                // Libellés échappés : le gabarit des listes déroulantes les affiche tels quels, et une
                // option peut contenir une balise (« <b>Urgences</b> »).
                $values = $question->qtype === 'rating' ? stage_question_rating_values() : stage_question_options($question);
                $mform->addElement('select', $field, $label, ['' => get_string('choosedots')]
                    + array_combine($values, array_map('s', $values)));
            } else if ($question->qtype === 'checkbox') {
                $values = stage_question_options($question);
                $mform->addElement('select', $field, $label, array_combine($values, array_map('s', $values)))->setMultiple(true);
            } else if ($question->qtype === 'yesno') {
                $mform->addElement('select', $field, $label, ['' => get_string('choosedots')] + stage_question_yesno_values());
            } else if ($question->qtype === 'date') {
                // Date facultative dans le formulaire : une réponse obligatoire est contrôlée côté
                // serveur, comme les autres.
                $mform->addElement('date_selector', $field, $label, ['optional' => true]);
            } else if ($question->qtype === 'number') {
                $mform->addElement('text', $field, $label, ['size' => 12, 'inputmode' => 'decimal']);
            } else if ($question->qtype === 'shorttext') {
                $mform->addElement('text', $field, $label, ['size' => 60, 'maxlength' => STAGE_QUESTION_SHORTTEXT_MAXLENGTH]);
                $mform->addRule($field, null, 'maxlength', STAGE_QUESTION_SHORTTEXT_MAXLENGTH, 'client');
            } else {
                $mform->addElement('textarea', $field, $label, ['rows' => 3, 'cols' => 60]);
            }
            if ($question->qtype !== 'date') {
                $mform->setType($field, stage_question_param_type($question->qtype));
            }
            if ($themefield !== null) {
                $mform->hideIf($field, $themefield, 'neq', $themeid);
            }
        }
    }
}

/**
 * Valeurs initiales des questions du questionnaire de demande (demande refusée à corriger).
 *
 * @param int $themeid
 * @param array $questions
 * @param array $answers Réponses enregistrées, indexées par questionid (voir stage_get_answers()).
 * @return array champ => valeur
 */
function stage_request_question_form_data($themeid, array $questions, array $answers) {
    $data = [];
    foreach ($questions as $question) {
        if (!isset($answers[$question->id])) {
            continue;
        }
        $value = $answers[$question->id]->answertext;
        if ($question->qtype === 'checkbox') {
            $value = stage_answer_lines($value);
        } else if ($question->qtype === 'date') {
            // Le sélecteur de date travaille en horodatage, dans le fuseau de l'utilisateur.
            $timestamp = stage_answer_date_timestamp($value);
            $value = $timestamp === null ? 0 : make_timestamp(
                (int) gmdate('Y', $timestamp),
                (int) gmdate('n', $timestamp),
                (int) gmdate('j', $timestamp)
            );
        }
        $data[stage_request_question_field($themeid, $question->id)] = $value;
    }
    return $data;
}

/**
 * Réponses au questionnaire de demande d'une thématique, lues dans les données d'un formulaire.
 *
 * @param stdClass|array $data
 * @param int $themeid
 * @param array $questions
 * @return array questionid => réponse
 */
function stage_extract_request_answers($data, $themeid, array $questions) {
    $data = (array) $data;
    $answers = [];
    foreach ($questions as $question) {
        $value = $data[stage_request_question_field($themeid, $question->id)] ?? '';
        if ($question->qtype === 'date') {
            // Sélecteur de date : un horodatage, 0 si la date n'est pas renseignée (ou, avant
            // envoi du formulaire, le tableau des composantes de la date).
            if (is_array($value)) {
                $value = !empty($value['enabled']) && isset($value['year'], $value['month'], $value['day'])
                    ? sprintf('%04d-%02d-%02d', $value['year'], $value['month'], $value['day']) : '';
            } else if ((int) $value > 0) {
                // Jour grégorien dans le fuseau de l'utilisateur, celui de make_timestamp() : pas
                // userdate(), qui suivrait le calendrier choisi par l'utilisateur (hégirien...).
                $value = (new DateTime('@' . (int) $value))->setTimezone(core_date::get_user_timezone_object())->format('Y-m-d');
            } else {
                $value = '';
            }
        }
        $answer = stage_normalize_answer($question, $value);
        // Les commentaires libres des évaluations gardent leurs espaces ; ceux de la demande de
        // stage, comme avant l'arrivée des types de question, en sont débarrassés aux extrémités.
        $answers[$question->id] = $question->qtype === 'text' ? trim($answer) : $answer;
    }
    return $answers;
}

/**
 * Contrôle serveur des réponses au questionnaire de demande : réponses obligatoires présentes,
 * notes et choix parmi les valeurs proposées.
 *
 * @param stdClass|array $data
 * @param int $themeid
 * @param array $questions
 * @return array champ => message d'erreur
 */
function stage_validate_request_answers($data, $themeid, array $questions) {
    $errors = [];
    $answers = stage_extract_request_answers($data, $themeid, $questions);
    foreach ($questions as $question) {
        try {
            stage_validate_answers([$question->id => $question], [$question->id => $answers[$question->id]]);
        } catch (moodle_exception $e) {
            $errors[stage_request_question_field($themeid, $question->id)] = $e->getMessage();
        }
    }
    return $errors;
}

/**
 * Enregistre les réponses au questionnaire de demande d'une saisie. Les réponses à un autre
 * questionnaire de demande (thématique changée en corrigeant une demande refusée) sont retirées :
 * elles ne portent plus sur le stage demandé.
 *
 * @param int $entryid
 * @param array $questions Questions du questionnaire de la thématique de la saisie.
 * @param array $answers questionid => réponse (voir stage_extract_request_answers()).
 * @return void
 */
function stage_save_request_answers($entryid, array $questions, array $answers) {
    global $DB;

    $params = ['entryid' => $entryid, 'evaltype' => 'request'];
    $keep = '';
    if ($questions) {
        [$notinsql, $notinparams] = $DB->get_in_or_equal(array_keys($questions), SQL_PARAMS_NAMED, 'keep', false);
        $keep = " AND questionid $notinsql";
        $params += $notinparams;
    }
    $DB->delete_records_select(
        'stage_answer',
        "entryid = :entryid AND questionid IN (SELECT id FROM {stage_question} WHERE evaltype = :evaltype)$keep",
        $params
    );
    if ($questions) {
        stage_save_answers($entryid, $questions, $answers);
    }
}

/**
 * Réponses au questionnaire de demande d'une saisie, en lecture seule, pour ceux qui valident la
 * demande (référent, responsable de la thématique) et la DEVE. Chaîne vide sans questionnaire.
 *
 * @param stdClass $entry
 * @return string HTML
 */
function stage_render_request_answers(stdClass $entry) {
    $questions = stage_get_entry_questions($entry, 'request');
    if (!$questions) {
        return '';
    }
    return html_writer::tag('h4', get_string('requestquestionnaire', 'mod_stage'), ['class' => 'mt-3'])
        . stage_render_answers_readonly($questions, stage_get_answers($entry->id));
}

/**
 * Indique si l'export des réponses au questionnaire de demande d'une thématique a un objet : la
 * thématique propose un questionnaire de demande, ou des stages y ont déjà répondu (questionnaire
 * retiré depuis).
 *
 * @param stdClass $theme
 * @return bool
 */
function stage_theme_has_request_answers(stdClass $theme) {
    global $DB;

    if (stage_get_questions($theme->id, 'request')) {
        return true;
    }
    return $DB->record_exists_sql(
        "SELECT 1
           FROM {stage_answer} a
           JOIN {stage_question} q ON q.id = a.questionid
           JOIN {stage_entry} e ON e.id = a.entryid
          WHERE e.themeid = :themeid AND q.evaltype = :evaltype",
        ['themeid' => $theme->id, 'evaltype' => 'request']
    );
}

/**
 * Tableau des réponses au questionnaire de demande (pré-stage) d'une thématique, pour
 * request_answers_export.php : une ligne par stage ayant répondu au questionnaire, une colonne par
 * question, précédées de quoi identifier le stage (n°, étudiant, courriel, dates, statuts).
 *
 * Les questions sont celles de la liste que la thématique propose aujourd'hui, dans leur ordre,
 * suivies de celles auxquelles des stages ont répondu et que cette liste ne contient plus (voir
 * stage_get_entry_questions()). Une note sur 5 et un nombre sont écrits en valeur numérique, les
 * dates au format AAAA-MM-JJ (qui se trie), les autres réponses en clair (voir
 * stage_answer_export_values()).
 *
 * @param stdClass $theme
 * @param array $entries Stages de la thématique (voir stage_get_filtered_entries()), dans l'ordre voulu.
 * @param bool $includeemail Ajouter le courriel des étudiants (réservé à qui voit tous les stages).
 * @return array ['columns' => clé => libellé, 'rows' => liste de tableaux clé => valeur]
 */
function stage_get_request_answers_export(stdClass $theme, array $entries, $includeemail = true) {
    global $DB;

    $questions = stage_get_questions($theme->id, 'request');
    $answers = [];
    // Par paquets : une liste IN de tous les stages d'une thématique dépasserait les limites de
    // paramètres de certains SGBD (2 100 sous SQL Server, 1 000 éléments sous Oracle).
    foreach (array_chunk(array_keys($entries), 1000) as $chunk) {
        [$insql, $params] = $DB->get_in_or_equal($chunk, SQL_PARAMS_NAMED, 'entry');
        $params['evaltype'] = 'request';
        $records = $DB->get_recordset_sql(
            "SELECT a.id, a.entryid, a.questionid, a.answertext
               FROM {stage_answer} a
               JOIN {stage_question} q ON q.id = a.questionid
              WHERE a.entryid $insql AND q.evaltype = :evaltype",
            $params
        );
        foreach ($records as $record) {
            $answers[$record->entryid][$record->questionid] = $record->answertext;
        }
        $records->close();
    }
    if ($answers) {
        // Questions retirées de la liste depuis que des stages y ont répondu.
        $answered = [];
        foreach ($answers as $entryanswers) {
            $answered += array_fill_keys(array_keys($entryanswers), true);
        }
        $missing = array_diff_key($answered, $questions);
        if ($missing) {
            $questions += $DB->get_records_list('stage_question', 'id', array_keys($missing), 'sortorder ASC, id ASC');
        }
    }

    $columns = [
        'entryid' => get_string('exportentryid', 'mod_stage'),
        'student' => get_string('student', 'mod_stage'),
        'email' => get_string('email'),
        'datestart' => get_string('datestart', 'mod_stage'),
        'dateend' => get_string('dateend', 'mod_stage'),
        'status' => get_string('status', 'mod_stage'),
        'conventionstatus' => get_string('conventionstatus', 'mod_stage'),
    ];
    if (!$includeemail) {
        unset($columns['email']);
    }
    foreach ($questions as $question) {
        $columns['q' . $question->id] = stage_plain_string($question->name);
    }

    $students = stage_get_entry_users($entries);
    $timezone = core_date::get_user_timezone_object();
    $isodate = fn($time) => !empty($time) ? (new DateTime('@' . (int) $time))->setTimezone($timezone)->format('Y-m-d') : '';
    $rows = [];
    foreach ($entries as $entry) {
        if (empty($answers[$entry->id])) {
            continue;
        }
        $student = $students[$entry->userid] ?? null;
        $row = [
            'entryid' => (int) $entry->id,
            'student' => $student ? fullname($student) : '',
            'email' => $student ? (string) $student->email : '',
            'datestart' => $isodate($entry->datestart),
            'dateend' => $isodate($entry->dateend),
            'status' => stage_status_label($entry->status),
            'conventionstatus' => stage_convention_status_label($entry->conventionstatus ?? 0),
        ];
        foreach ($questions as $question) {
            $value = '';
            if (isset($answers[$entry->id][$question->id])) {
                $stored = $answers[$entry->id][$question->id];
                $values = stage_answer_export_values($question, $stored);
                if ($values['score'] !== null) {
                    $value = $values['score'];
                } else if ($question->qtype === 'number' && $values['number'] !== null) {
                    $value = $values['number'];
                } else if ($question->qtype === 'date' && stage_answer_date_timestamp($stored) !== null) {
                    $value = trim($stored);
                } else {
                    $value = $values['answer'];
                }
            }
            $row['q' . $question->id] = $value;
        }
        if (!$includeemail) {
            unset($row['email']);
        }
        $rows[] = $row;
    }

    return ['columns' => $columns, 'rows' => $rows];
}

/**
 * Questionnaires d'un stage, dans l'ordre du circuit, pour leur export (entry_questionnaires_export.php) :
 * questionnaire de demande, auto-évaluation de l'étudiant, évaluation de l'enseignant référent et
 * évaluation du maître de stage.
 *
 * Mêmes règles d'affichage que la page de détail du stage (entrydetail.php) : un questionnaire
 * figure dès que la thématique en propose un ou que le stage y a répondu (questions retirées de la
 * liste depuis comprises, voir stage_get_entry_questions()), ou qu'un commentaire libre a été
 * saisi. L'évaluation du maître de stage n'est retenue que si l'activité la sollicite, ou si elle a
 * été importée (StageVet).
 *
 * @param stdClass $stage
 * @param stdClass $entry
 * @param stdClass|null $theme Thématique du stage.
 * @return array Liste de sections ['type' => 'request'|'student'|'teacher'|'tutor', 'title' => string,
 *               'respondent' => string, 'time' => int|null, 'items' => liste de ['question' => string,
 *               'qtype' => string, 'answer' => string, 'score' => float|null, 'number' => float|null],
 *               'comment' => string (texte brut)].
 */
function stage_get_entry_questionnaires(stdClass $stage, stdClass $entry, ?stdClass $theme) {
    global $DB;

    $answers = stage_get_answers($entry->id);
    $plain = fn($text, $format) => trim(html_to_text(format_text((string) $text, $format), 0, false));

    $teachername = '';
    if (!empty($entry->teacherid) && ($teacher = $DB->get_record('user', ['id' => $entry->teacherid]))) {
        $teachername = fullname($teacher);
    }
    $student = $DB->get_record('user', ['id' => $entry->userid]);
    $tutorenabled = stage_tutor_evaluation_enabled($stage, $theme) || trim((string) $entry->tutoreval) !== '';

    $definitions = [
        'request' => [
            'title' => get_string('requestquestionnaire', 'mod_stage'), 'text' => '', 'format' => FORMAT_PLAIN,
            'respondent' => $student ? fullname($student) : '', 'time' => $entry->conventionrequesttime ?? null,
        ],
        'student' => [
            'title' => get_string('studentselfeval', 'mod_stage'), 'text' => $entry->studentselfeval,
            'format' => FORMAT_HTML, 'respondent' => $student ? fullname($student) : '', 'time' => null,
        ],
        'teacher' => [
            'title' => get_string('teachereval', 'mod_stage'), 'text' => $entry->teachereval, 'format' => FORMAT_PLAIN,
            'respondent' => $teachername, 'time' => $entry->teachertime ?? null,
        ],
        'tutor' => [
            'title' => get_string('tutorevalheading', 'mod_stage'), 'text' => $entry->tutoreval, 'format' => FORMAT_PLAIN,
            'respondent' => '', 'time' => $entry->tutortime ?? null,
        ],
    ];

    $sections = [];
    foreach ($definitions as $type => $definition) {
        if ($type === 'tutor' && !$tutorenabled) {
            continue;
        }
        $questions = stage_get_entry_questions($entry, $type);
        $comment = trim((string) $definition['text']) !== '' ? $plain($definition['text'], $definition['format']) : '';
        if (empty($questions) && $comment === '') {
            continue;
        }
        $items = [];
        foreach ($questions as $question) {
            $stored = isset($answers[$question->id]) ? (string) $answers[$question->id]->answertext : '';
            $values = stage_answer_export_values($question, $stored);
            $items[] = [
                'question' => stage_plain_string(stage_question_name($question)),
                'qtype' => $question->qtype,
                'answer' => $values['answer'],
                'score' => $values['score'],
                'number' => $values['number'],
            ];
        }
        $sections[] = [
            'type' => $type,
            'title' => $definition['title'],
            'respondent' => $definition['respondent'],
            'time' => !empty($definition['time']) ? (int) $definition['time'] : null,
            'items' => $items,
            'comment' => $comment,
        ];
    }
    return $sections;
}

/**
 * Identité d'un stage en tête de l'export de ses questionnaires : de quel stage il s'agit.
 *
 * @param stdClass $entry
 * @param stdClass|null $theme
 * @return array libellé => valeur (texte brut)
 */
function stage_get_entry_questionnaires_identity(stdClass $entry, ?stdClass $theme) {
    global $DB;

    $student = $DB->get_record('user', ['id' => $entry->userid]);
    $date = fn($time) => !empty($time) ? userdate($time, get_string('strftimedate', 'langconfig')) : '-';
    return [
        get_string('exportentryid', 'mod_stage') => (string) $entry->id,
        get_string('student', 'mod_stage') => $student ? fullname($student) : '-',
        get_string('theme', 'mod_stage') => $theme ? stage_plain_string($theme->name) : '-',
        get_string('structure', 'mod_stage') => trim((string) $entry->structure) !== '' ? (string) $entry->structure : '-',
        get_string('datestart', 'mod_stage') => $date($entry->datestart),
        get_string('dateend', 'mod_stage') => $date($entry->dateend),
        get_string('status', 'mod_stage') => stage_status_label($entry->status),
        get_string('conventionstatus', 'mod_stage') => stage_convention_status_label($entry->conventionstatus ?? 0),
    ];
}

/**
 * Tableau de l'export Excel des questionnaires d'un stage : une ligne par question, et une par
 * commentaire libre, précédée du questionnaire, du répondant et de la date. Une note sur 5 et un
 * nombre (1 ou 0 pour un oui/non) sont repris en colonnes numériques, comme dans l'export Excel
 * de la promotion.
 *
 * @param array $sections Voir stage_get_entry_questionnaires().
 * @return array ['columns' => libellés, 'rows' => liste de listes de valeurs]
 */
function stage_get_entry_questionnaires_table(array $sections) {
    $columns = [
        get_string('entryquestionnaire', 'mod_stage'),
        get_string('entryquestionnairerespondent', 'mod_stage'),
        get_string('date'),
        get_string('entryquestionnairequestion', 'mod_stage'),
        get_string('entryquestionnaireanswer', 'mod_stage'),
        get_string('exportratingoutoffive', 'mod_stage'),
        get_string('exportnumericvalue', 'mod_stage'),
        get_string('qtype', 'mod_stage'),
    ];
    $qtypes = stage_question_types();
    $rows = [];
    foreach ($sections as $section) {
        $time = !empty($section['time']) ? userdate($section['time'], get_string('strftimedatetimeshort', 'langconfig')) : '';
        foreach ($section['items'] as $item) {
            $rows[] = [
                $section['title'], $section['respondent'], $time, $item['question'], $item['answer'],
                $item['score'], $item['number'], $qtypes[$item['qtype']] ?? $item['qtype'],
            ];
        }
        if ($section['comment'] !== '') {
            $rows[] = [
                $section['title'], $section['respondent'], $time, get_string('entryquestionnairecomment', 'mod_stage'),
                $section['comment'], null, null, '',
            ];
        }
    }
    return ['columns' => $columns, 'rows' => $rows];
}

/**
 * Indique qui peut exporter les questionnaires d'un stage : la DEVE, l'enseignant référent de
 * l'étudiant et l'enseignant responsable de la thématique du stage, c'est-à-dire ceux qui
 * consultent déjà ces réponses sur la page de détail du stage (entrydetail.php).
 *
 * @param stdClass $stage
 * @param stdClass $entry
 * @param context $context Contexte du module.
 * @param int $userid
 * @return bool
 */
function stage_can_export_entry_questionnaires(stdClass $stage, stdClass $entry, context $context, $userid) {
    if (has_capability('mod/stage:viewall', $context, $userid)) {
        return true;
    }
    if (
        has_capability('mod/stage:evaluateteacher', $context, $userid)
        && array_key_exists($entry->userid, stage_get_assigned_students($stage->id, $userid))
    ) {
        return true;
    }
    return stage_is_theme_teacher($entry->themeid, $userid);
}

/**
 * Ajoute à un formulaire la section « Objectifs de stage » : une case à cocher par élément de
 * check-list, suivie du champ libre à remplir lorsque l'élément n'est pas coché.
 *
 * Lorsque la thématique est choisie dans le même formulaire (enregistrement d'un stage par
 * l'étudiant), les éléments de toutes les thématiques proposées sont ajoutés et masqués par
 * $themefield : seuls ceux de la thématique sélectionnée restent visibles. La validation et
 * l'enregistrement ne retiennent de toute façon que les éléments de la thématique retenue, les
 * champs masqués étant tout de même transmis par le navigateur.
 *
 * @param \MoodleQuickForm $mform
 * @param array $itemsbytheme themeid => [éléments], voir stage_get_theme_checklists().
 * @param string|null $themefield Nom du champ portant le choix de la thématique, si elle se
 *                                choisit dans ce formulaire ; null si elle est déjà fixée.
 * @return void
 */
function stage_add_checklist_fields(\MoodleQuickForm $mform, array $itemsbytheme, $themefield = null) {
    $total = 0;
    foreach ($itemsbytheme as $items) {
        $total += count($items);
    }
    if ($total === 0) {
        return;
    }

    $mform->addElement('header', 'checklistheader', get_string('themechecklist', 'mod_stage'));
    $mform->setExpanded('checklistheader');
    $mform->addElement(
        'static',
        'checklistintro',
        '',
        html_writer::div(get_string('themechecklistintro', 'mod_stage'), 'text-muted')
    );

    foreach ($itemsbytheme as $themeid => $items) {
        foreach ($items as $item) {
            $checkfield = stage_checklist_check_field($item->id);
            $commentfield = stage_checklist_comment_field($item->id);
            $descfield = 'checklistdesc_' . $item->id;

            $mform->addElement(
                'advcheckbox',
                $checkfield,
                format_string($item->name),
                get_string('checklistchecked', 'mod_stage')
            );
            $hasdescription = trim((string) $item->description) !== '';
            if ($hasdescription) {
                $mform->addElement(
                    'static',
                    $descfield,
                    '',
                    html_writer::div(format_text($item->description, FORMAT_PLAIN), 'text-muted')
                );
            }
            $mform->addElement(
                'textarea',
                $commentfield,
                get_string('checklistcomment', 'mod_stage'),
                ['rows' => 2, 'cols' => 60]
            );
            $mform->setType($commentfield, PARAM_TEXT);
            // La justification ne se demande que pour un objectif non atteint : c'est tout l'objet
            // du champ libre.
            $mform->hideIf($commentfield, $checkfield, 'checked');

            if ($themefield !== null) {
                foreach ([$checkfield, $commentfield] as $field) {
                    $mform->hideIf($field, $themefield, 'neq', $themeid);
                }
                if ($hasdescription) {
                    $mform->hideIf($descfield, $themefield, 'neq', $themeid);
                }
            }
        }
    }
}

/**
 * Valeurs de formulaire correspondant aux réponses déjà enregistrées pour une check-list, à
 * passer à set_data() lorsqu'une demande de convention est reprise ou corrigée.
 *
 * @param array $items Éléments de la check-list.
 * @param array $responses Réponses, voir stage_get_entry_checklist().
 * @return array Nom de champ => valeur.
 */
function stage_checklist_form_data(array $items, array $responses) {
    $data = [];
    foreach ($items as $item) {
        $response = $responses[(int) $item->id] ?? null;
        if ($response === null) {
            continue;
        }
        $data[stage_checklist_check_field($item->id)] = !empty($response->checked) ? 1 : 0;
        $data[stage_checklist_comment_field($item->id)] = (string) $response->explanation;
    }

    return $data;
}

/**
 * Extrait d'un formulaire soumis les réponses à la check-list des éléments donnés.
 *
 * @param stdClass|array $data Données du formulaire.
 * @param array $items Éléments de la check-list attendus.
 * @return array itemid => objet {checked, explanation}.
 */
function stage_extract_submitted_checklist($data, array $items) {
    $data = (array) $data;
    $result = [];
    foreach ($items as $item) {
        $result[(int) $item->id] = (object) [
            'checked' => !empty($data[stage_checklist_check_field($item->id)]) ? 1 : 0,
            'explanation' => trim((string) ($data[stage_checklist_comment_field($item->id)] ?? '')),
        ];
    }

    return $result;
}

/**
 * Validation serveur de la check-list : tout élément laissé décoché doit être justifié dans son
 * champ libre, faute de quoi la case décochée ne dirait rien de la situation réelle.
 *
 * @param array $data Données du formulaire.
 * @param array $items Éléments de la check-list attendus.
 * @return array Erreurs indexées par nom de champ, éventuellement vide.
 */
function stage_validate_checklist(array $data, array $items) {
    $errors = [];
    foreach (stage_extract_submitted_checklist($data, $items) as $itemid => $answer) {
        if (!$answer->checked && $answer->explanation === '') {
            $errors[stage_checklist_comment_field($itemid)] = get_string('checklistcommentrequired', 'mod_stage');
        }
    }

    return $errors;
}

/**
 * Rend la check-list des prérequis d'une saisie en lecture seule (détail d'une saisie).
 *
 * Un élément sans réponse enregistrée est présenté comme non renseigné plutôt que comme non
 * atteint : la DEVE peut avoir ajouté l'objectif après la demande de convention, ou avoir changé
 * la thématique de la saisie.
 *
 * @param array $items Éléments de la check-list de la thématique.
 * @param array $responses Réponses, voir stage_get_entry_checklist().
 * @return string HTML, chaîne vide si la thématique n'a pas de check-list.
 */
function stage_render_entry_checklist(array $items, array $responses) {
    if (empty($items)) {
        return '';
    }

    $table = new html_table();
    $table->attributes['class'] = 'generaltable stage-checklist';
    $table->head = [
        get_string('checklistitem', 'mod_stage'),
        get_string('checklistchecked', 'mod_stage'),
        get_string('checklistcomment', 'mod_stage'),
    ];
    foreach ($items as $item) {
        $response = $responses[(int) $item->id] ?? null;
        if ($response === null) {
            $status = html_writer::span(get_string('checklistnotanswered', 'mod_stage'), 'badge badge-secondary');
            $comment = '-';
        } else if (!empty($response->checked)) {
            $status = html_writer::span(get_string('yes'), 'badge badge-success');
            $comment = '-';
        } else {
            $status = html_writer::span(get_string('no'), 'badge badge-warning');
            $comment = trim((string) $response->explanation) !== ''
                ? format_text($response->explanation, FORMAT_PLAIN) : '-';
        }

        $label = format_string($item->name);
        if (trim((string) $item->description) !== '') {
            $label .= html_writer::div(format_text($item->description, FORMAT_PLAIN), 'text-muted small');
        }
        $table->data[] = [$label, $status, $comment];
    }

    return html_writer::table($table);
}

/**
 * Section « Check-list des prérequis » des pages qui portent sur une saisie précise (détail,
 * validation de la convention par l'enseignant référent, revue de la convention par la DEVE) :
 * les réponses de l'étudiant en lecture seule, suivies du bouton de correction pour ceux qui y
 * ont droit.
 *
 * @param stdClass $stage
 * @param stdClass $cm Course module.
 * @param context $context Contexte du module stage.
 * @param stdClass $entry
 * @param moodle_url|null $returnurl Page d'où l'on vient, pour y revenir après correction.
 * @return string HTML, chaîne vide si la thématique de la saisie n'a pas de check-list.
 */
function stage_render_entry_checklist_section(
    stdClass $stage,
    stdClass $cm,
    context $context,
    stdClass $entry,
    ?moodle_url $returnurl = null
) {
    global $OUTPUT;

    $items = stage_get_theme_checklist($entry->themeid);
    if (empty($items)) {
        return '';
    }

    $out = $OUTPUT->heading(get_string('themechecklist', 'mod_stage'), 4)
        . stage_render_entry_checklist($items, stage_get_entry_checklist($entry->id));

    if (stage_can_edit_entry_checklist($stage, $entry, $context)) {
        $params = ['id' => $cm->id, 'entryid' => $entry->id];
        if ($returnurl !== null) {
            $params['returnurl'] = $returnurl->out_as_local_url(false);
        }
        $out .= html_writer::link(
            new moodle_url('/mod/stage/entry_checklist.php', $params),
            get_string('editchecklist', 'mod_stage'),
            ['class' => 'btn btn-sm btn-secondary mb-2']
        );
    }

    return $out;
}

/**
 * Qui peut modifier la check-list des prérequis d'une saisie après coup : la DEVE et l'enseignant
 * référent de l'étudiant, et eux seuls. L'étudiant la renseigne lors de sa demande de convention
 * et ne la reprend plus ensuite ; l'enseignant responsable de la thématique, qui accède pourtant
 * au détail de la saisie, n'a pas à la corriger.
 *
 * @param stdClass $stage
 * @param stdClass $entry
 * @param context $context Contexte du module stage.
 * @param int|null $userid Utilisateur concerné, l'utilisateur courant par défaut.
 * @return bool
 */
function stage_can_edit_entry_checklist(stdClass $stage, stdClass $entry, context $context, $userid = null) {
    global $USER;

    $userid = $userid ?: $USER->id;

    // Modifier la check-list est une écriture : la capacité de consultation (viewall) ne suffit
    // pas, il faut celle de la DEVE qui gère les stages.
    if (has_capability('mod/stage:registerstages', $context, $userid)) {
        return true;
    }

    return has_capability('mod/stage:evaluateteacher', $context, $userid)
        && array_key_exists($entry->userid, stage_get_assigned_students($stage->id, $userid));
}

/**
 * Enseignants responsables d'une thématique (distincts des enseignants référents d'un étudiant) :
 * ils accèdent aux stages faits sur leur thématique et aux rapports qui y sont déposés.
 *
 * @param int $themeid
 * @return array userid => objet utilisateur, trié par nom.
 */
function stage_get_theme_teachers($themeid) {
    global $DB;

    $userfields = 'u.' . implode(', u.', \core_user\fields::get_name_fields());
    return $DB->get_records_sql(
        "SELECT u.id, $userfields
           FROM {stage_theme_teacher} tt
           JOIN {user} u ON u.id = tt.teacherid
          WHERE tt.themeid = :themeid
       ORDER BY u.lastname ASC, u.firstname ASC",
        ['themeid' => $themeid]
    );
}

/**
 * Enseignants responsables de toutes les thématiques d'une activité, en une requête (voir
 * stage_get_theme_teachers()).
 *
 * @param int $stageid
 * @return array themeid => [teacherid => user (champs de nom)], triés par nom.
 */
function stage_get_stage_theme_teachers($stageid) {
    global $DB;

    $userfields = 'u.' . implode(', u.', \core_user\fields::get_name_fields());
    $records = $DB->get_recordset_sql(
        "SELECT tt.id AS assignmentid, tt.themeid, u.id, $userfields
           FROM {stage_theme_teacher} tt
           JOIN {stage_theme} t ON t.id = tt.themeid
           JOIN {user} u ON u.id = tt.teacherid
          WHERE t.stageid = :stageid
       ORDER BY tt.themeid ASC, u.lastname ASC, u.firstname ASC",
        ['stageid' => $stageid]
    );
    $teachers = [];
    foreach ($records as $record) {
        $themeid = (int) $record->themeid;
        unset($record->assignmentid, $record->themeid);
        $teachers[$themeid][(int) $record->id] = $record;
    }
    $records->close();

    return $teachers;
}

/**
 * Enregistre la liste des enseignants responsables d'une thématique, en remplacement de la
 * précédente. Comme stage_set_student_teachers(), ne réécrit rien si la liste est inchangée.
 *
 * @param int $themeid
 * @param array $teacherids
 * @return void
 */
function stage_set_theme_teachers($themeid, array $teacherids) {
    global $DB;

    $teacherids = array_filter(array_unique(array_map('intval', $teacherids)));

    $existing = array_map(
        'intval',
        $DB->get_fieldset_select('stage_theme_teacher', 'teacherid', 'themeid = ?', [$themeid])
    );
    sort($existing);
    $wanted = array_values($teacherids);
    sort($wanted);
    if ($existing === $wanted) {
        return;
    }

    // Seules les différences sont écrites (voir stage_set_student_teachers()).
    $removed = array_diff($existing, $wanted);
    if ($removed) {
        [$insql, $inparams] = $DB->get_in_or_equal($removed, SQL_PARAMS_NAMED, 'rt');
        $DB->delete_records_select(
            'stage_theme_teacher',
            "themeid = :themeid AND teacherid $insql",
            ['themeid' => $themeid] + $inparams
        );
    }
    foreach (array_diff($wanted, $existing) as $teacherid) {
        stage_insert_assignment('stage_theme_teacher', [
            'themeid' => $themeid,
            'teacherid' => $teacherid,
            'timecreated' => time(),
        ]);
    }

    // Une demande qui n'attendait plus que la validation d'un responsable retiré passe à la DEVE.
    $stage = $DB->get_record_sql(
        'SELECT s.* FROM {stage} s JOIN {stage_theme} t ON t.stageid = s.id WHERE t.id = :themeid',
        ['themeid' => $themeid]
    );
    if ($stage) {
        stage_release_pending_conventions($stage);
    }
}

/**
 * Thématiques d'une activité dont un utilisateur est enseignant responsable.
 *
 * @param int $stageid
 * @param int $userid
 * @return array themeid => objet thématique, dans l'ordre d'affichage habituel.
 */
function stage_get_teacher_themes($stageid, $userid) {
    global $DB;

    $cm = get_coursemodule_from_instance('stage', $stageid, 0, false, IGNORE_MISSING);
    if (!$cm || !has_capability('mod/stage:evaluateteacher', context_module::instance($cm->id), $userid)) {
        return [];
    }
    return $DB->get_records_sql(
        "SELECT t.*
           FROM {stage_theme} t
           JOIN {stage_theme_teacher} tt ON tt.themeid = t.id
          WHERE t.stageid = :stageid AND tt.teacherid = :userid
       ORDER BY t.minstudyyear ASC, t.maxstudyyear ASC, t.sortorder ASC, t.name ASC",
        ['stageid' => $stageid, 'userid' => $userid]
    );
}

/**
 * Indique si un utilisateur est enseignant responsable d'une thématique donnée.
 *
 * @param int $themeid
 * @param int $userid
 * @return bool
 */
function stage_is_theme_teacher($themeid, $userid) {
    global $DB;

    $stageid = $DB->get_field('stage_theme', 'stageid', ['id' => $themeid]);
    return $stageid && isset(stage_get_teacher_themes($stageid, $userid)[$themeid]);
}

/**
 * Indique si un utilisateur a le droit de consulter les rapports de stage déposés pour une
 * saisie : l'étudiant qui les a déposés, la DEVE, l'enseignant référent de l'étudiant et les
 * enseignants responsables de la thématique du stage.
 *
 * @param stdClass $stage
 * @param stdClass $entry
 * @param context $context Contexte du module stage.
 * @param int|null $userid Utilisateur concerné, l'utilisateur courant par défaut.
 * @return bool
 */
function stage_can_access_reports(stdClass $stage, stdClass $entry, context $context, $userid = null) {
    global $USER;

    $userid = $userid ?: $USER->id;

    if ((int) $entry->userid === (int) $userid && has_capability('mod/stage:submit', $context, $userid)) {
        return true;
    }
    if (has_capability('mod/stage:viewall', $context, $userid)) {
        return true;
    }
    if (
        has_capability('mod/stage:evaluateteacher', $context, $userid)
            && array_key_exists($entry->userid, stage_get_assigned_students($stage->id, $userid))
    ) {
        return true;
    }

    return stage_is_theme_teacher($entry->themeid, $userid);
}

/**
 * Liens de téléchargement des rapports de stage d'une saisie, pour les pages de consultation
 * (détail d'une saisie, évaluation enseignant, validation DEVE). Chaîne vide si aucun document
 * n'a été déposé.
 *
 * @param stdClass $cm Course module.
 * @param context $context Contexte du module stage.
 * @param stdClass $entry
 * @param \stored_file[]|null $files Rapports de la saisie s'ils ont déjà été lus (voir
 *        stage_get_report_files_by_entry()), sinon ils le sont ici.
 * @return string HTML
 */
function stage_render_report_links(stdClass $cm, context $context, stdClass $entry, ?array $files = null) {
    if ($files === null) {
        $files = stage_get_report_files($context, $entry->id);
    }
    if (empty($files)) {
        return '';
    }

    $items = [];
    foreach ($files as $file) {
        $url = new moodle_url('/mod/stage/report_file.php', [
            'id' => $cm->id, 'entryid' => $entry->id, 'pathnamehash' => $file->get_pathnamehash(),
        ]);
        $items[] = html_writer::link($url, $file->get_filename())
            . html_writer::span(' (' . display_size($file->get_filesize()) . ')', 'text-muted');
    }

    return html_writer::alist($items);
}

/**
 * Section « Rapport de stage » des pages de consultation d'une saisie (détail, évaluation
 * enseignant, validation DEVE) : titre et liens de téléchargement, ou mention qu'aucun document
 * n'a été déposé.
 *
 * La section est affichée dès qu'un document existe, même si la thématique ne demande plus de
 * rapport : la DEVE peut avoir changé la thématique de la saisie (register.php) ou le mode de
 * dépôt de la thématique depuis le dépôt, et des documents déjà déposés ne doivent pas
 * disparaître de la vue pour autant.
 *
 * @param stdClass $cm Course module.
 * @param context $context Contexte du module stage.
 * @param stdClass $entry
 * @param stdClass|null $theme Thématique de la saisie.
 * @return string HTML, chaîne vide si la thématique ne demande aucun rapport et qu'aucun
 *                document n'a été déposé.
 */
function stage_render_report_section(stdClass $cm, context $context, stdClass $entry, ?stdClass $theme) {
    global $OUTPUT;

    $links = stage_render_report_links($cm, $context, $entry);
    if ($links === '' && stage_theme_report_mode($theme) == STAGE_REPORT_NONE) {
        return '';
    }

    return $OUTPUT->heading(get_string('reportfiles', 'mod_stage'), 4)
        . ($links !== '' ? $links : $OUTPUT->notification(get_string('noreportfiles', 'mod_stage'), 'info'));
}

/**
 * Construit et envoie au navigateur une archive ZIP des rapports de stage des saisies données,
 * un dossier par étudiant pour que les fichiers de même nom ne s'écrasent pas. Ne revient pas :
 * termine la requête en envoyant le fichier.
 *
 * @param context $context Contexte du module stage.
 * @param array $entries Saisies concernées (objets stage_entry).
 * @param array $students Étudiants indexés par id, tels que renvoyés par stage_get_entry_users().
 * @param string $zipname Nom de l'archive envoyée (sans extension).
 * @return void
 */
function stage_send_reports_zip(context $context, array $entries, array $students, $zipname) {
    global $DB;

    // Une thématique entière peut compter des centaines de rapports.
    core_php_time_limit::raise();
    raise_memory_limit(MEMORY_EXTRA);

    // Les fichiers sont lus par paquets de saisies dans la table des fichiers, plutôt qu'une zone
    // de fichiers (une requête) par saisie.
    $fs = get_file_storage();
    $filesbyentry = [];
    foreach (array_chunk(array_keys($entries), STAGE_SQL_CHUNK) as $chunk) {
        [$insql, $inparams] = $DB->get_in_or_equal($chunk, SQL_PARAMS_NAMED, 'entry');
        $records = $DB->get_records_select(
            'files',
            "contextid = :contextid AND component = 'mod_stage' AND filearea = :filearea
                AND filename <> '.' AND itemid $insql",
            ['contextid' => $context->id, 'filearea' => STAGE_REPORT_FILEAREA] + $inparams,
            'itemid ASC, filename ASC'
        );
        foreach ($records as $record) {
            $filesbyentry[(int) $record->itemid][] = $fs->get_file_instance($record);
        }
    }

    $filesforzipping = [];
    foreach ($entries as $entry) {
        $student = $students[$entry->userid] ?? null;
        $foldername = clean_filename(($student ? fullname($student) : 'etudiant-' . $entry->userid)
            . '-' . $entry->id);
        foreach ($filesbyentry[(int) $entry->id] ?? [] as $file) {
            $filesforzipping[$foldername . '/' . clean_filename($file->get_filename())] = $file;
        }
    }

    if (empty($filesforzipping)) {
        throw new moodle_exception('noreportstozip', 'mod_stage');
    }

    $tmpfile = tempnam(make_temp_directory('mod_stage'), 'stagereports_');
    $packer = get_file_packer('application/zip');
    if (!$packer->archive_to_pathname($filesforzipping, $tmpfile)) {
        @unlink($tmpfile);
        throw new moodle_exception('reportszipfailed', 'mod_stage');
    }

    send_temp_file($tmpfile, clean_filename($zipname) . '.zip');
}

/**
 * Copie un fichier stocké par l'API fichiers de Moodle vers un fichier temporaire sur disque,
 * pour les usages (TCPDF, FPDI) qui exigent un chemin de fichier réel plutôt qu'un contenu en
 * mémoire. L'appelant est responsable de supprimer le fichier retourné (unlink) une fois fini.
 *
 * @param \stored_file $file
 * @return string Chemin du fichier temporaire.
 */
function stage_stored_file_to_temp(\stored_file $file) {
    // Dans le répertoire temporaire de Moodle, que son nettoyage et sa configuration couvrent.
    $tmppath = tempnam(make_temp_directory('mod_stage'), 'stageconv_');
    $file->copy_content_to($tmppath);
    return $tmppath;
}

/**
 * Vérifie ce qui empêcherait de construire le PDF d'une convention (gabarit non choisi, fichier
 * de gabarit absent, bibliothèque FPDI non installée), sans rien construire.
 *
 * Ces contrôles sont ceux de stage_build_convention_pdf(), isolés pour pouvoir être faits avant
 * de lancer un téléchargement : une erreur survenant pendant le téléchargement lui-même
 * (convention.php, cadre invisible) ne serait jamais montrée à l'utilisateur.
 *
 * @param stdClass $entry
 * @param context $context Contexte du module stage.
 * @return string|null Clé de chaîne de langue mod_stage décrivant l'empêchement, ou null si le
 *                     PDF peut être construit.
 */
function stage_check_convention_pdf_prerequisites(stdClass $entry, context $context) {
    global $CFG;

    if (empty($entry->conventiontemplateid)) {
        return 'conventionnotemplatechosen';
    }
    if (!stage_get_convention_template_file($context, $entry->conventiontemplateid)) {
        return 'conventiontemplatemissing';
    }
    if (!is_readable($CFG->dirroot . '/mod/stage/thirdparty/vendor/autoload.php')) {
        return 'conventionfpdimissing';
    }
    // Le gabarit et les logos sont relus ici : une erreur de FPDI ou de TCPDF pendant la
    // génération, dans le cadre de téléchargement, ne serait jamais montrée.
    if (!stage_convention_template_readable(stage_get_convention_template_file($context, $entry->conventiontemplateid))) {
        return 'conventiontemplateunreadable';
    }
    foreach (['left', 'right'] as $side) {
        $logo = stage_get_convention_logo_file($context, $side);
        if ($logo && !stage_convention_logo_valid($logo)) {
            return 'conventionlogoinvalid';
        }
    }

    return null;
}

/**
 * Vrai si FPDI sait ouvrir ce PDF de gabarit. La version libre de son analyseur refuse les PDF à
 * table de références compressée (PDF 1.5 et suivants, souvent produits par Word ou Acrobat) et
 * les PDF chiffrés : le gabarit est alors à réenregistrer en PDF 1.4 ou à imprimer en PDF.
 *
 * @param \stored_file $file
 * @return bool
 */
function stage_convention_template_readable(\stored_file $file) {
    global $CFG;

    // FPDI étend TCPDF, que Moodle ne charge pas d'office : sans pdflib, l'analyse échouait sur
    // une classe introuvable et tout gabarit passait pour illisible.
    require_once($CFG->libdir . '/pdflib.php');
    require_once($CFG->dirroot . '/mod/stage/thirdparty/vendor/autoload.php');
    try {
        $fpdi = new \setasign\Fpdi\Tcpdf\Fpdi();
        return $fpdi->setSourceFile(\setasign\Fpdi\PdfParser\StreamReader::createByString($file->get_content())) > 0;
    } catch (Throwable $e) {
        return false;
    }
}

/**
 * Vrai si un logo de convention est bien une image PNG : seul ce format est accepté à l'envoi,
 * mais sur la seule extension, et un autre format renommé faisait échouer la génération.
 *
 * @param \stored_file $file
 * @return bool
 */
function stage_convention_logo_valid(\stored_file $file) {
    $info = @getimagesizefromstring($file->get_content());
    return $info !== false && $info[2] === IMAGETYPE_PNG;
}

/**
 * Page intermédiaire qui lance un téléchargement puis ramène l'utilisateur là d'où il venait.
 *
 * Un fichier envoyé en pièce jointe ne fait pas changer de page : sans cela, l'utilisateur reste
 * sur le formulaire qui a déclenché le téléchargement. Le téléchargement est donc lancé dans un
 * cadre invisible, ce qui laisse la page courante libre de naviguer ensuite vers l'écran de
 * retour. Les deux liens restent proposés en clair : ils servent de recours si le navigateur
 * bloque le cadre, si le script est désactivé, ou si le téléchargement tarde.
 *
 * @param moodle_url $downloadurl URL renvoyant le fichier en pièce jointe.
 * @param moodle_url $returnurl Écran sur lequel revenir une fois le téléchargement lancé.
 * @param int $delay Délai avant le retour, en secondes : le téléchargement doit avoir démarré,
 *                   un retour trop prompt interromprait une génération encore en cours.
 * @return string HTML
 */
function stage_render_download_and_return(moodle_url $downloadurl, moodle_url $returnurl, $delay = 5) {
    global $OUTPUT;

    $out = $OUTPUT->notification(
        get_string('downloadstarting', 'mod_stage'),
        \core\output\notification::NOTIFY_INFO
    );

    $out .= html_writer::tag('iframe', '', [
        'src' => $downloadurl->out(false), 'title' => get_string('downloadstarting', 'mod_stage'),
        'width' => '0', 'height' => '0', 'style' => 'border:0;position:absolute;visibility:hidden;',
    ]);

    $out .= html_writer::div(
        html_writer::link(
            $downloadurl,
            get_string('downloadrestart', 'mod_stage'),
            ['class' => 'btn btn-secondary mr-2']
        )
        . html_writer::link(
            $returnurl,
            get_string('backtolist', 'mod_stage'),
            ['class' => 'btn btn-primary']
        )
    );

    $out .= html_writer::script(
        'setTimeout(function() { window.location.href = ' . json_encode($returnurl->out(false)) . '; }, '
        . ((int) $delay * 1000) . ');'
    );

    return $out;
}

/**
 * Date écrite dans une langue donnée, au format date longue de cette langue (« 16 novembre
 * 2026 », « 16 November 2026 »), quelle que soit la langue de la session.
 *
 * userdate() prend les noms des mois dans la langue courante : celle-ci est basculée le temps de
 * l'appel, puis rétablie même en cas d'erreur. La convention est ainsi datée dans la langue de son
 * gabarit, et non dans celle de la DEVE qui la génère.
 *
 * @param int $time Horodatage.
 * @param string $lang Code de langue (fr, en).
 * @return string
 */
function stage_convention_date($time, $lang) {
    $format = get_string_manager()->get_string('strftimedate', 'langconfig', null, $lang);
    $previouslang = force_current_language($lang);
    try {
        return userdate($time, $format);
    } finally {
        force_current_language($previouslang);
    }
}

/**
 * Construit le PDF complet de la convention d'une saisie : une page 1 générée à partir des
 * données de la base (logos et informations d'établissement configurés par la DEVE), suivie des
 * pages du gabarit choisi par l'étudiant, réimportées via FPDI.
 *
 * Appelée par convention.php (téléchargement à la demande) et convention_review.php
 * (téléchargement immédiat après validation).
 *
 * @param stdClass $stage
 * @param stdClass $entry
 * @param context $context Contexte du module stage.
 * @param bool $withsignatures Ajoute un cadre de signatures (stagiaire, maître de stage,
 *                              responsable de l'organisme d'accueil, enseignant.e référent.e,
 *                              établissement) en bas de la page 1, pour une convention imprimée
 *                              destinée à être signée à la main.
 * @return array ['error' => string|null (clé de chaîne de langue mod_stage), 'pdf' => objet FPDI
 *               prêt pour Output(), ou null en cas d'erreur, 'filename' => string|null]
 */
function stage_build_convention_pdf(stdClass $stage, stdClass $entry, context $context, $withsignatures = false) {
    global $DB, $CFG;

    $error = stage_check_convention_pdf_prerequisites($entry, $context);
    if ($error !== null) {
        return ['error' => $error, 'pdf' => null, 'filename' => null];
    }

    $conventiontemplate = $DB->get_record('stage_convention_template', ['id' => $entry->conventiontemplateid]);
    $conventionlang = $conventiontemplate ? $conventiontemplate->lang : 'fr';
    $templatefile = stage_get_convention_template_file($context, $entry->conventiontemplateid);

    $fpdiautoload = $CFG->dirroot . '/mod/stage/thirdparty/vendor/autoload.php';
    require_once($fpdiautoload);
    require_once($CFG->dirroot . '/mod/stage/classes/pdf/convention_pdf.php');

    // Rassemble les données affichées sur la page 1.
    $student = $DB->get_record('user', ['id' => $entry->userid], '*', MUST_EXIST);
    $theme = $DB->get_record('stage_theme', ['id' => $entry->themeid]);
    $detail = stage_get_convention_detail($entry->id);
    if (!$detail) {
        // Valeurs neutres pour une demande créée directement en base, sans détail associé.
        $detail = (object) array_fill_keys([
            'yearsituation', 'stagetype', 'studentbirthdate', 'studentaddress', 'studentphone',
            'hostaddress', 'hostrepresentative', 'hostrepresentativetitle', 'hostservice', 'hostphone',
            'hostemail', 'hostlocation', 'tutorname', 'tutorfunction', 'tutorphone', 'tutoremail',
            'nightpresence', 'sundaypresence', 'holidaypresence', 'homebased', 'othermodality',
            'hasleave', 'leavedays', 'leavemodalities', 'gratificationamount', 'referentteacherid',
        ], null);
        $detail->yearsituation = 'normal';
        $detail->stagetype = 'obligatoire';
    }

    // Enseignant référent choisi lors de la demande ; son courriel est toujours lu sur son
    // compte. À défaut de choix enregistré, on retient le premier enseignant attribué.
    $referentteacher = null;
    if (!empty($detail->referentteacherid)) {
        $referentteacher = $DB->get_record('user', ['id' => $detail->referentteacherid]);
    }
    if (!$referentteacher) {
        $studentteachers = stage_get_student_teachers($stage->id, $entry->userid);
        $referentteacher = $studentteachers ? reset($studentteachers) : null;
    }

    // Les libellés (statut, année d'étude...) et les dates sont dans la langue du gabarit choisi
    // par l'étudiant, pas dans celle de la session de qui génère le PDF (généralement la DEVE) :
    // voir convention_pdf.php::str() et stage_convention_date().
    $formatdate = fn($time) => stage_convention_date($time, $conventionlang);
    $establishmentinfo = stage_get_establishment_info($stage);
    $stagedata = [
        'establishment' => [
            'name' => $establishmentinfo->name,
            'address' => $establishmentinfo->address,
            'representative' => $establishmentinfo->representative,
            'representativetitle' => $establishmentinfo->representativetitle,
            'phone' => $establishmentinfo->phone,
            'email' => $establishmentinfo->email,
            'signatory' => $establishmentinfo->signatory,
        ],
        'hoststructure' => (string) $entry->structure,
        // Année de l'étudiant pour ce stage, pas la borne basse de la thématique (A2 pour une
        // thématique ouverte de A2 à A4, quelle que soit l'année de l'étudiant).
        'yearlabel' => $theme || !empty($entry->studyyear)
            ? stage_convention_year_label(
                stage_convention_entry_year($entry, $theme ?: null),
                $detail->yearsituation,
                $conventionlang
            )
            : '-',
        'stagetypelabel' => stage_convention_stagetype_options($conventionlang)[$detail->stagetype] ?? $detail->stagetype,
        'host' => [
            'address' => (string) $detail->hostaddress,
            'representative' => (string) $detail->hostrepresentative,
            'representativetitle' => (string) $detail->hostrepresentativetitle,
            'service' => (string) $detail->hostservice,
            'phone' => (string) $detail->hostphone,
            'email' => (string) $detail->hostemail,
            'location' => (string) $detail->hostlocation,
            'siret' => (string) ($detail->siret ?? ''),
        ],
        'student' => [
            'fullname' => fullname($student),
            'email' => $student->email,
            'birthdate' => $detail->studentbirthdate ? $formatdate($detail->studentbirthdate) : '-',
            'address' => (string) $detail->studentaddress,
            'phone' => (string) $detail->studentphone,
        ],
        'theme' => [
            'name' => $theme ? stage_plain_string($theme->name) : '-',
        ],
        'dates' => [
            'start' => $entry->datestart ? $formatdate($entry->datestart) : '-',
            'end' => $entry->dateend ? $formatdate($entry->dateend) : '-',
        ],
        'periods' => array_map(function ($period) use ($formatdate) {
            return $formatdate($period->datestart) . ' - ' . $formatdate($period->dateend);
        }, stage_get_or_seed_entry_periods($entry)),
        // Ni la durée retenue ni le statut de la saisie ne figurent sur la convention : elle se
        // signe avant toute évaluation, l'une est donc encore à zéro et l'autre à son état
        // initial, deux informations qui n'ont pas leur place sur ce document.
        'duration' => [
            'declared' => $entry->declaredduration,
        ],
        'referentteacher' => [
            'name' => $referentteacher ? fullname($referentteacher) : '-',
            'email' => $referentteacher ? $referentteacher->email : '-',
        ],
        'tutor' => [
            'name' => (string) $detail->tutorname,
            'function' => (string) $detail->tutorfunction,
            'phone' => (string) $detail->tutorphone,
            'email' => (string) $detail->tutoremail,
        ],
        'modalities' => [
            'night' => (bool) $detail->nightpresence,
            'sunday' => (bool) $detail->sundaypresence,
            'holiday' => (bool) $detail->holidaypresence,
            'homebased' => (bool) $detail->homebased,
            'other' => (string) $detail->othermodality,
        ],
        'gratification' => (string) $detail->gratificationamount,
        'leave' => [
            'has' => (bool) $detail->hasleave,
            'days' => $detail->leavedays,
            'modalities' => (string) $detail->leavemodalities,
        ],
    ];

    // Les gabarits/logos sont stockés via l'API fichiers de Moodle : TCPDF/FPDI ont besoin d'un
    // chemin de fichier réel, on les copie donc vers des fichiers temporaires, nettoyés à la fin.
    $tempfiles = [];
    try {
        $templatepath = stage_stored_file_to_temp($templatefile);
        $tempfiles[] = $templatepath;

        $logoleftpath = null;
        $logofile = stage_get_convention_logo_file($context, 'left');
        if ($logofile) {
            $logoleftpath = stage_stored_file_to_temp($logofile);
            $tempfiles[] = $logoleftpath;
        }
        $logorightpath = null;
        $logofile = stage_get_convention_logo_file($context, 'right');
        if ($logofile) {
            $logorightpath = stage_stored_file_to_temp($logofile);
            $tempfiles[] = $logorightpath;
        }

        // Page 1 : générée dynamiquement avec la classe \pdf de Moodle (TCPDF), en PDF brut (chaîne),
        // pour être réimportée ci-dessous comme un PDF source parmi d'autres.
        $page1 = new \mod_stage\pdf\convention_pdf('P', 'mm', 'A4', true, 'UTF-8', false);
        $page1->generate_page1($stagedata, $logoleftpath, $logorightpath, $conventionlang, $withsignatures);
        $page1pdf = $page1->Output('', 'S');

        // Assemblage final : la page 1 générée ci-dessus, suivie des pages du gabarit choisi par
        // l'étudiant, toutes deux réimportées par FPDI comme sources PDF.
        $merger = new \setasign\Fpdi\Tcpdf\Fpdi('P', 'mm', 'A4', true, 'UTF-8', false);
        $merger->setPrintHeader(false);
        $merger->setPrintFooter(false);

        $streamreader = \setasign\Fpdi\PdfParser\StreamReader::createByString($page1pdf);
        $pagecount = $merger->setSourceFile($streamreader);
        for ($pageno = 1; $pageno <= $pagecount; $pageno++) {
            $tplidx = $merger->importPage($pageno);
            $size = $merger->getTemplateSize($tplidx);
            $merger->AddPage($size['orientation'], [$size['width'], $size['height']]);
            $merger->useTemplate($tplidx);
        }

        $articlespagecount = $merger->setSourceFile($templatepath);
        for ($pageno = 1; $pageno <= $articlespagecount; $pageno++) {
            $tplidx = $merger->importPage($pageno);
            $size = $merger->getTemplateSize($tplidx);
            $merger->AddPage($size['orientation'], [$size['width'], $size['height']]);
            $merger->useTemplate($tplidx);
        }
    } catch (\setasign\Fpdi\PdfParser\PdfParserException $e) {
        return ['error' => 'conventiontemplateunreadable', 'pdf' => null, 'filename' => null];
    } finally {
        // Supprimés dans tous les cas : une exception laissait sinon jusqu'à trois copies sur
        // disque à chaque tentative. FPDI garde ouvert le gabarit qu'il lit : sous Unix, son
        // contenu reste lisible jusqu'à la fermeture.
        foreach ($tempfiles as $tempfile) {
            @unlink($tempfile);
        }
    }

    $filename = clean_filename('convention_stage_' . fullname($student) . '_' . $entry->id . '.pdf');

    return ['error' => null, 'pdf' => $merger, 'filename' => $filename];
}

/**
 * Supprime définitivement des saisies de stage et tout ce qui leur est rattaché : périodes, jours
 * ouvrés, détail de convention, réponses aux questionnaires, et — si le contexte du module est
 * fourni — la convention signée et le rapport de stage stockés dans ses zones de fichiers.
 *
 * Factorisé ici pour que les deux appelants (suppression de l'instance dans stage_delete_instance()
 * et suppression des données personnelles d'un étudiant dans \mod_stage\privacy\provider) ne
 * puissent pas diverger : une table rattachée ajoutée plus tard n'a ainsi qu'un seul endroit à
 * mettre à jour pour être purgée dans les deux cas.
 *
 * @param int[] $entryids Identifiants de saisies. Un tableau vide ne fait rien.
 * @param context|null $context Contexte du module, pour purger aussi les fichiers. Peut être omis
 *        lorsque Moodle s'apprête de toute façon à supprimer le contexte et ses fichiers (cas de
 *        la suppression de l'instance).
 * @return void
 */
function stage_delete_entries(array $entryids, ?context $context = null) {
    global $DB;

    $entryids = array_values(array_filter(array_unique(array_map('intval', $entryids))));
    if (empty($entryids)) {
        return;
    }

    // Par paquets : une réinitialisation de cours ou une suppression d'activité passe toutes les
    // saisies de la promotion, au-delà de la limite de paramètres de MSSQL et d'Oracle.
    $fs = $context ? get_file_storage() : null;
    // Une seule transaction : une suppression interrompue (réinitialisation du cours, effacement de
    // données personnelles, suppression de l'activité) ne laisse pas des stages vidés de leurs
    // plages, de leurs réponses ou de leur demande de convention.
    $transaction = $DB->start_delegated_transaction();
    foreach (array_chunk($entryids, STAGE_SQL_CHUNK) as $chunk) {
        [$insql, $inparams] = $DB->get_in_or_equal($chunk, SQL_PARAMS_NAMED, 'entry');
        if ($fs) {
            // Les fichiers des saisies sont lus en une requête par paquet plutôt que par zone de
            // fichiers (deux requêtes par saisie, au moins).
            [$areasql, $areaparams] = $DB->get_in_or_equal(
                ['signedconvention', STAGE_REPORT_FILEAREA, STAGE_SIGNVET_DOCUMENT_FILEAREA, STAGE_SIGNVET_PROOF_FILEAREA],
                SQL_PARAMS_NAMED,
                'area'
            );
            $files = $DB->get_recordset_select(
                'files',
                "contextid = :contextid AND component = 'mod_stage' AND filearea $areasql AND itemid $insql",
                ['contextid' => $context->id] + $areaparams + $inparams
            );
            foreach ($files as $filerecord) {
                $fs->get_file_instance($filerecord)->delete();
            }
            $files->close();
        }
        // Demandes de signature électronique : celles encore en cours sont aussi annulées chez
        // Sign.vet, par une tâche.
        \mod_stage\local\signvet\manager::delete_for_entries($chunk);
        foreach (
            ['stage_answer', 'stage_convention_detail', 'stage_entry_period', 'stage_entry_workday',
                'stage_entry_checklist'] as $table
        ) {
            $DB->delete_records_select($table, "entryid $insql", $inparams);
        }
        // L'affectation de l'étudiant à un organisme proposé survit au stage qui en découlait : il
        // pourra déposer une nouvelle demande à partir d'elle.
        $DB->set_field_select('stage_placement_assign', 'entryid', null, "entryid $insql", $inparams);
        $DB->delete_records_select('stage_entry', "id $insql", $inparams);
    }
    $transaction->allow_commit();
}

/**
 * Jours où des stages de l'activité ont été enregistrés, avec leur nombre : un import crée tous
 * ses stages le même jour, ce filtre permet donc de retrouver les stages d'un import à défaire.
 *
 * @param int $stageid
 * @return array Minuit du jour (heure de l'utilisateur) => nombre de stages, du plus récent au plus ancien.
 */
function stage_get_entry_creation_days($stageid) {
    global $DB;

    // Regroupés d'abord par horodatage en SQL (un import crée ses stages à la même seconde, ou
    // presque), puis par jour dans le fuseau de l'utilisateur, que la base ne connaît pas.
    $counts = $DB->get_records_sql_menu(
        "SELECT timecreated, COUNT(1) FROM {stage_entry} WHERE stageid = ? GROUP BY timecreated",
        [$stageid]
    );
    $days = [];
    foreach ($counts as $timecreated => $count) {
        $day = usergetmidnight((int) $timecreated);
        $days[$day] = ($days[$day] ?? 0) + (int) $count;
    }
    krsort($days);
    return $days;
}

/**
 * Supprime en lot des stages d'une activité, à l'initiative de la DEVE (delete_entries.php).
 *
 * Seules les saisies de l'activité sont supprimées : un identifiant d'une autre activité, glissé
 * dans le formulaire, est ignoré. Chaque stage laisse un événement entry_deleted dans les
 * journaux, déclenché avant la suppression pour que la saisie puisse encore être lue. Les
 * données rattachées (plages, jours, convention, réponses, check-lists, fichiers) partent avec
 * elle, par stage_delete_entries().
 *
 * @param int $stageid
 * @param context_module $context Contexte du module, pour supprimer aussi les fichiers déposés.
 * @param int[] $entryids
 * @return int Nombre de stages supprimés.
 */
function stage_bulk_delete_entries($stageid, context_module $context, array $entryids) {
    global $DB;

    $entryids = array_values(array_filter(array_unique(array_map('intval', $entryids))));
    if (!$entryids) {
        return 0;
    }
    $entries = [];
    foreach (array_chunk($entryids, STAGE_SQL_CHUNK) as $chunk) {
        [$insql, $inparams] = $DB->get_in_or_equal($chunk, SQL_PARAMS_NAMED);
        $entries += $DB->get_records_select(
            'stage_entry',
            "stageid = :stageid AND id $insql",
            ['stageid' => $stageid] + $inparams,
            'id',
            'id, themeid, retainedduration'
        );
    }
    if (!$entries) {
        return 0;
    }

    $transaction = $DB->start_delegated_transaction();
    foreach ($entries as $entry) {
        stage_trigger_entry_event(\mod_stage\event\entry_deleted::class, $entry->id, [
            'themeid' => (int) $entry->themeid,
            'retainedduration' => (int) $entry->retainedduration,
        ]);
    }
    stage_delete_entries(array_keys($entries), $context);
    $transaction->allow_commit();
    return count($entries);
}

/**
 * Stages de l'activité parmi des identifiants transmis par un formulaire : ceux d'une autre
 * activité sont écartés.
 *
 * @param int $stageid
 * @param int[] $entryids
 * @return array id => stage_entry, dans l'ordre des étudiants puis des thématiques.
 */
function stage_load_entries_by_id($stageid, array $entryids) {
    global $DB;

    $entryids = array_values(array_filter(array_unique(array_map('intval', $entryids))));
    if (!$entryids) {
        return [];
    }
    // Par paquets (« tous les stages filtrés » peut désigner toute la promotion). L'ordre est
    // ensuite celui que donne la base pour toute l'activité, avec sa collation (noms accentués,
    // particules) : seuls des identifiants sont relus pour cela.
    $loaded = [];
    foreach (array_chunk($entryids, STAGE_SQL_CHUNK) as $chunk) {
        [$insql, $inparams] = $DB->get_in_or_equal($chunk, SQL_PARAMS_NAMED);
        $loaded += $DB->get_records_select('stage_entry', "stageid = :stageid AND id $insql", ['stageid' => $stageid] + $inparams);
    }
    if (!$loaded) {
        return [];
    }
    $order = $DB->get_fieldset_sql(
        "SELECT e.id
           FROM {stage_entry} e
           JOIN {user} u ON u.id = e.userid
          WHERE e.stageid = :stageid
       ORDER BY u.lastname, u.firstname, e.themeid, e.id",
        ['stageid' => $stageid]
    );
    $entries = [];
    foreach ($order as $id) {
        if (isset($loaded[$id])) {
            $entries[$id] = $loaded[$id];
        }
    }
    return $entries;
}

/**
 * Tableau des stages de la suppression en lot (delete_entries.php) : étudiant, thématique,
 * dates, année, statut et date d'enregistrement, avec une case à cocher par ligne si demandé.
 *
 * @param array $entries
 * @param array $themes
 * @param bool $checkboxes
 * @return string HTML
 */
function stage_render_deletion_table(array $entries, array $themes, $checkboxes) {
    $users = stage_get_entry_users($entries);
    $dateformat = get_string('strftimedateshort', 'langconfig');
    $table = new html_table();
    $table->head = array_merge(
        $checkboxes ? [get_string('select')] : [],
        [get_string('student', 'mod_stage'), get_string('theme', 'mod_stage'), get_string('dates', 'mod_stage'),
            get_string('studyyear', 'mod_stage'), get_string('status', 'mod_stage'),
            get_string('registeredon', 'mod_stage')]
    );
    foreach ($entries as $entry) {
        $user = $users[$entry->userid] ?? null;
        $dates = (!empty($entry->datestart) && !empty($entry->dateend))
            ? userdate($entry->datestart, $dateformat) . ' - ' . userdate($entry->dateend, $dateformat) : '-';
        $table->data[] = array_merge(
            $checkboxes ? [html_writer::checkbox('selected[]', $entry->id, false, '', [
                'aria-label' => get_string('select') . ' ' . ($user ? fullname($user) : $entry->id),
            ])] : [],
            [
                $user ? fullname($user) : '-',
                isset($themes[$entry->themeid]) ? format_string($themes[$entry->themeid]->name) : '-',
                $dates,
                $entry->studyyear ? stage_studyyear_label($entry->studyyear) : '-',
                html_writer::span(stage_status_label($entry->status), 'badge ' . stage_status_badgeclass($entry->status)),
                userdate($entry->timecreated, $dateformat),
            ]
        );
    }
    return html_writer::table($table);
}

/**
 * Formulaire de recherche par nom des tableaux de pilotage (mod_stage et mod_stagesynthesis).
 *
 * @param moodle_url $baseurl URL de la page sans filtre ; cible du formulaire et du lien « réinitialiser ».
 * @param int $cmid Identifiant du module, conservé en champ caché.
 * @param string $search Recherche courante.
 * @return string HTML.
 */
function stage_render_pilotage_search_form(moodle_url $baseurl, $cmid, $search) {
    global $OUTPUT;

    $listurl = new moodle_url($baseurl, ['id' => $cmid]);
    return $OUTPUT->render(new \mod_stage\output\list_filters($listurl, ['search', 'tsort', 'tdir', 'page'], $search));
}

/**
 * Filtre par nom d'étudiant puis trie les lignes d'un tableau de pilotage.
 *
 * Les clés de tri communes sont student, progress, pending et retained ; l'appelant peut en
 * ajouter (la synthèse trie aussi par cours). Une clé inconnue retombe sur student.
 *
 * @param stdClass[] $rows Lignes de stage_get_pilotage_overview() ou stagesynthesis_get_pilotage_rows().
 * @param string $search Texte cherché dans le nom complet, sans tenir compte de la casse ; vide = tout.
 * @param string $tsort Clé de tri demandée.
 * @param string $tdir ASC ou DESC.
 * @param callable[] $extrasortmap Clés de tri supplémentaires => fonction (ligne) => valeur de tri.
 * @return array [lignes filtrées et triées, clé de tri effective]
 */
function stage_sort_pilotage_rows(array $rows, $search, $tsort, $tdir, array $extrasortmap = []) {
    if ((string) $search !== '') {
        $needle = core_text::strtolower($search);
        $rows = array_filter($rows, function ($row) use ($needle) {
            return core_text::strpos(core_text::strtolower(fullname($row->user)), $needle) !== false;
        });
    }

    $sortmap = $extrasortmap + [
        'student' => function ($row) {
            return core_text::strtolower(fullname($row->user));
        },
        'progress' => function ($row) {
            return $row->mandatorytotal > 0 ? ($row->mandatorydone / $row->mandatorytotal) : -1;
        },
        'pending' => function ($row) {
            return $row->pendingcount;
        },
        'retained' => function ($row) {
            return $row->progress->totalretained;
        },
    ];
    $sortkey = array_key_exists($tsort, $sortmap) ? $tsort : 'student';
    $sortfn = $sortmap[$sortkey];
    usort($rows, function ($a, $b) use ($sortfn) {
        return $sortfn($a) <=> $sortfn($b);
    });
    if (strtoupper((string) $tdir) === 'DESC') {
        $rows = array_reverse($rows);
    }
    return [$rows, $sortkey];
}

/**
 * Cellule « statut global » d'une ligne de pilotage.
 *
 * Plutôt qu'un simple « à compléter », indique quelles années sont déjà validées (voir
 * stage_get_student_year_progress()), pour situer l'avancement en un coup d'œil. Le badge ne porte
 * que le statut ; la liste des années le suit en clair, un badge devenant illisible dès qu'il
 * contient une énumération.
 *
 * @param stdClass $row Ligne de pilotage (complete, yearprogress).
 * @return string HTML.
 */
function stage_render_pilotage_status(stdClass $row) {
    global $OUTPUT;

    $done = !empty($row->complete);
    $validatedyears = '';
    if (!$done) {
        $years = array_filter($row->yearprogress, function ($yearrow) {
            return !empty($yearrow->done);
        });
        if (!empty($years)) {
            $labels = array_map(function ($yearrow) {
                return stage_studyyear_label($yearrow->studyyear);
            }, $years);
            $validatedyears = get_string('validatedyears', 'mod_stage', implode(', ', $labels));
        }
    }
    return $OUTPUT->render_from_template('mod_stage/pilotage_status', [
        'done' => $done,
        'label' => get_string($done ? 'themedone' : 'themetodo', 'mod_stage'),
        'validatedyears' => $validatedyears,
    ]);
}

/**
 * Colonnes communes des tableaux de pilotage : étudiant, thématiques obligatoires, saisies en
 * attente, jours retenus, statut global et actions. La synthèse y intercale les siennes (cours,
 * année d'étude) en réordonnant le tableau renvoyé.
 *
 * @param moodle_url $listurl URL de la liste avec ses filtres, pour les en-têtes de tri.
 * @param string $sortkey Clé de tri effective.
 * @param string $tdir Sens de tri courant.
 * @param callable $detailurl Fonction (ligne) => moodle_url de la situation détaillée de l'étudiant.
 * @return array clé => ['head' => en-tête (HTML), 'cell' => fonction (ligne) => cellule (HTML)]
 */
function stage_pilotage_columns(moodle_url $listurl, $sortkey, $tdir, callable $detailurl) {
    return [
        'student' => [
            'head' => stage_sort_header(get_string('student', 'mod_stage'), 'student', $listurl, $sortkey, $tdir),
            'cell' => function ($row) {
                return fullname($row->user);
            },
        ],
        'progress' => [
            'head' => stage_sort_header(get_string('mandatorythemes', 'mod_stage'), 'progress', $listurl, $sortkey, $tdir),
            'cell' => function ($row) {
                return $row->mandatorytotal > 0
                    ? "{$row->mandatorydone} / {$row->mandatorytotal}"
                    : get_string('nomandatorythemes', 'mod_stage');
            },
        ],
        'pending' => [
            'head' => stage_sort_header(get_string('pendingstages', 'mod_stage'), 'pending', $listurl, $sortkey, $tdir),
            'cell' => function ($row) {
                // Une saisie en attente est ce sur quoi la DEVE a une action à faire : on la met en
                // avant plutôt que de la noyer dans une colonne de zéros.
                return $row->pendingcount > 0
                    ? html_writer::span($row->pendingcount, 'badge badge-info')
                    : html_writer::span('0', 'text-muted');
            },
        ],
        'retained' => [
            'head' => stage_sort_header(get_string('totalretainedshort', 'mod_stage'), 'retained', $listurl, $sortkey, $tdir),
            'cell' => function ($row) {
                return get_string('retaineddaysonly', 'mod_stage', $row->progress->totalretained);
            },
        ],
        'status' => [
            'head' => get_string('status', 'mod_stage'),
            'cell' => 'stage_render_pilotage_status',
        ],
        'actions' => [
            'head' => get_string('actions', 'mod_stage'),
            'cell' => function ($row) use ($detailurl) {
                return stage_render_actions([get_string('viewdetails', 'mod_stage') => $detailurl($row)]);
            },
        ],
    ];
}
