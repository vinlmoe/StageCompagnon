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
 * Library of interface functions and constants for mod_stage.
 *
 * @package   mod_stage
 * @copyright 2026 Sébastien Lefebvre
 * @license   http://www.gnu.org/copyleft/gpl.html GNU GPL v3 or later
 */

/** Stage saisi par l'étudiant, pas encore auto-évalué. */
define('STAGE_STATUS_ENREGISTRE', 0);
/** Auto-évalué par l'étudiant. */
define('STAGE_STATUS_EVAL_ETUDIANT', 1);
/** Évalué par l'enseignant référent. */
define('STAGE_STATUS_EVAL_ENSEIGNANT', 2);
/** Validé par la DEVE (validation finale). */
define('STAGE_STATUS_VALIDE_DEVE', 3);
/** Rejeté (par l'enseignant référent ou la DEVE) : nécessite une réinitialisation par la DEVE. */
define('STAGE_STATUS_NON_VALIDE', -1);
/** Annulé par la DEVE, à tout moment : état terminal, la saisie est conservée telle quelle. */
define('STAGE_STATUS_ANNULE', -2);
/** Nombre de lignes par page pour les listes paginées (DEVE / enseignant référent). */
define('STAGE_LIST_PERPAGE', 40);
/** Longueur maximale d'une réponse à une question de type « shorttext » (texte court). */
define('STAGE_QUESTION_SHORTTEXT_MAXLENGTH', 255);

/** Convention de stage : refusée par la DEVE avec commentaire, à corriger par l'étudiant. */
define('STAGE_CONVENTION_REJECTED', -1);
/** Convention de stage : pas encore demandée par l'étudiant. */
define('STAGE_CONVENTION_NONE', 0);
/** Convention de stage : demandée par l'étudiant (gabarit choisi), en attente de la DEVE. */
define('STAGE_CONVENTION_REQUESTED', 1);
/** Convention de stage : éditée par la DEVE (prête à être imprimée et signée). */
define('STAGE_CONVENTION_EDITED', 2);
/** Convention de stage : signée. Condition requise pour ouvrir l'auto-évaluation et l'évaluation. */
define('STAGE_CONVENTION_SIGNED', 3);
/**
 * Convention de stage : signée électroniquement sur StageVet, hors du circuit de gestion de
 * convention de ce plugin (pas de gabarit, de génération de PDF ni de PDF signé à téléverser).
 * Statut attribué automatiquement aux stages enregistrés en masse par la DEVE (voir
 * register.php, mode "bulk"), qui sont déjà signés sur StageVet au moment de leur enregistrement.
 * Ouvre le droit à l'auto-évaluation et à l'évaluation au même titre que STAGE_CONVENTION_SIGNED.
 */
define('STAGE_CONVENTION_STAGEVET', 4);
/**
 * Convention de stage : demande soumise par l'étudiant, en attente de validation par
 * l'enseignant.e référent.e AVANT d'être visible par la DEVE (voir
 * stage_convention_requires_teacher_validation()). N'existe que si l'option est activée dans les
 * paramètres généraux des conventions ; sinon la demande passe directement au statut
 * STAGE_CONVENTION_REQUESTED.
 */
define('STAGE_CONVENTION_TEACHERPENDING', 5);
/**
 * Convention de stage : dispensée par la DEVE lors de l'enregistrement du stage (stage ne
 * nécessitant pas de convention). Ouvre le droit à l'auto-évaluation et à l'évaluation au même
 * titre que STAGE_CONVENTION_SIGNED, sans qu'aucune convention ne soit jamais demandée ni signée.
 */
define('STAGE_CONVENTION_EXEMPT', 6);

/**
 * Validation de la demande de convention avant la DEVE (stage->conventionvalidator) : par
 * l'enseignant.e référent.e de l'étudiant.
 */
define('STAGE_CONVENTION_VALIDATOR_REFERENT', 'referent');
/**
 * Validation de la demande de convention avant la DEVE : par un enseignant responsable de la
 * thématique du stage (à défaut de responsable désigné, par le référent).
 */
define('STAGE_CONVENTION_VALIDATOR_THEMETEACHER', 'themeteacher');
/**
 * Validation de la demande de convention avant la DEVE : par le référent ET par un responsable de
 * la thématique, chacun pour ce qui le concerne.
 */
define('STAGE_CONVENTION_VALIDATOR_BOTH', 'both');

/**
 * Mode de signature des conventions d'une activité : convention imprimée, signée à la main, que la
 * DEVE marque signée (en joignant éventuellement le scan).
 */
define('STAGE_CONVENTION_SIGNMODE_PAPER', 0);
/**
 * Mode de signature des conventions d'une activité : signature électronique par Sign.vet, proposée
 * à la DEVE en plus du circuit papier (voir \mod_stage\local\signvet\manager). Sans rapport avec
 * STAGE_CONVENTION_STAGEVET, qui désigne les conventions signées hors du module et importées.
 */
define('STAGE_CONVENTION_SIGNMODE_SIGNVET', 1);
/**
 * Zone de fichiers des PDF échangés avec Sign.vet pour une saisie : convention envoyée, convention
 * signée rendue par chaque étape.
 */
define('STAGE_SIGNVET_DOCUMENT_FILEAREA', 'signvetdocument');
/**
 * Zone de fichiers des fichiers de preuve rendus par Sign.vet pour une saisie.
 */
define('STAGE_SIGNVET_PROOF_FILEAREA', 'signvetproof');

/**
 * Rapport de stage : aucun dépôt de document n'est demandé à l'étudiant sur cette thématique.
 */
define('STAGE_REPORT_NONE', 0);
/**
 * Rapport de stage : le dépôt de documents est proposé lors de l'auto-évaluation, mais
 * l'étudiant peut soumettre son auto-évaluation sans avoir rien déposé.
 */
define('STAGE_REPORT_OPTIONAL', 1);
/**
 * Rapport de stage : le dépôt d'au moins un document est exigé pour pouvoir soumettre
 * l'auto-évaluation.
 */
define('STAGE_REPORT_REQUIRED', 2);

/**
 * Zone de fichiers (file area) des rapports de stage déposés par les étudiants, l'itemid étant
 * l'identifiant de la saisie (stage_entry.id).
 */
define('STAGE_REPORT_FILEAREA', 'report');

/**
 * Zone de fichiers (file area) des documents d'objectifs de stage déposés par la DEVE pour une
 * thématique, l'itemid étant l'identifiant de la thématique (stage_theme.id). Ces documents sont
 * téléchargeables par l'étudiant et les enseignants depuis la page de synthèse, et par le maître
 * de stage depuis la page d'évaluation à jeton (tutor_eval.php).
 */
define('STAGE_THEME_OBJECTIVE_FILEAREA', 'themeobjective');

/**
 * Nombre de jours avant le début d'un stage à partir duquel l'étudiant est relancé si sa
 * convention n'est toujours pas signée (voir \mod_stage\task\send_convention_reminders).
 */
define('STAGE_CONVENTION_REMINDER_DAYS', 7);

/**
 * Nombre de jours avant le début d'un stage à partir duquel une convention non signée rend urgentes
 * ses actions à mener (actions DEVE, page de synthèse ; voir stage_entry_action_priority()).
 */
define('STAGE_CONVENTION_ALERT_DAYS', 7);

/**
 * Horizon, en jours, des stages « proches » : leurs actions passent devant celles des stages plus
 * lointains ou déjà terminés dans les listes d'actions à mener.
 */
define('STAGE_ACTION_SOON_DAYS', 30);

/** Priorité d'une action à mener : convention non signée à l'approche du stage. */
define('STAGE_ACTION_PRIORITY_URGENT', 1);
/** Priorité d'une action à mener : stage qui commence dans les STAGE_ACTION_SOON_DAYS jours. */
define('STAGE_ACTION_PRIORITY_SOON', 2);
/** Priorité d'une action à mener : tout le reste. */
define('STAGE_ACTION_PRIORITY_NORMAL', 3);

/**
 * Délai, en jours après la fin d'un stage, au-delà duquel le maître de stage n'est plus invité à
 * l'évaluer (voir \mod_stage\task\send_tutor_evaluation_requests). Sans ce plafond, activer
 * l'évaluation par le maître de stage sur une promotion qui a un historique invitait d'un coup les
 * maîtres de stage de tous les anciens stages encore éligibles, et un envoi en échec (adresse
 * invalide) était retenté chaque jour indéfiniment.
 */
define('STAGE_TUTOR_REQUEST_MAX_DAYS_AFTER_END', 60);

/**
 * Nombre maximal d'invitations de maîtres de stage envoyées par passage de la tâche planifiée :
 * le reliquat part aux passages suivants.
 */
define('STAGE_TUTOR_REQUEST_BATCH', 200);

/**
 * Taille des paquets d'identifiants passés dans une clause IN, sous les limites de paramètres de
 * toutes les bases prises en charge (Oracle : 1 000 éléments par liste, MSSQL : 2 100 paramètres).
 */
define('STAGE_SQL_CHUNK', 500);

/**
 * Durée maximale, en jours, d'une plage de dates de stage : au-delà, il s'agit d'une erreur de
 * saisie (année mal tapée), qui ferait afficher des milliers de jours dans le sélecteur des jours
 * effectifs.
 */
define('STAGE_PERIOD_MAX_DAYS', 366);

/** Organismes proposés (voir placementlib.php) : thématique qui n'en propose pas. */
define('STAGE_PLACEMENT_OFF', 'off');
/** Organismes proposés : les étudiants peuvent enregistrer et modifier leurs vœux. */
define('STAGE_PLACEMENT_OPEN', 'open');
/** Organismes proposés : les vœux sont clos, l'appariement n'a pas encore été fait. */
define('STAGE_PLACEMENT_CLOSED', 'closed');
/** Organismes proposés : l'appariement a été fait. */
define('STAGE_PLACEMENT_MATCHED', 'matched');
/** Règle d'appariement : tirage au sort, puis chacun reçoit son meilleur vœu encore libre. */
define('STAGE_PLACEMENT_MODE_DRAW', 'draw');
/** Règle d'appariement : placer le plus d'étudiants possible, puis les placer sur leurs meilleurs vœux. */
define('STAGE_PLACEMENT_MODE_MAXPLACED', 'maxplaced');
/** Organismes proposés : relance des étudiants sans vœux complets, ce nombre de jours avant la clôture. */
define('STAGE_PLACEMENT_REMINDER_DAYS', 3);

/**
 * Returns the list of features supported by this module.
 *
 * @param string $feature FEATURE_xx constant.
 * @return mixed True/false or null depending on the feature.
 */
function stage_supports($feature) {
    switch ($feature) {
        case FEATURE_MOD_INTRO:
            return true;
        case FEATURE_SHOW_DESCRIPTION:
            return true;
        case FEATURE_GRADE_HAS_GRADE:
            return false;
        case FEATURE_BACKUP_MOODLE2:
            return true;
        case FEATURE_COMPLETION_TRACKS_VIEWS:
            return true;
        case FEATURE_MOD_PURPOSE:
            return MOD_PURPOSE_COMMUNICATION;
        default:
            return null;
    }
}

/**
 * Saves a new instance of mod_stage into the database.
 *
 * @param stdClass $moduleinstance
 * @param mod_stage_mod_form|null $mform
 * @return int New instance id.
 */
function stage_add_instance($moduleinstance, $mform = null) {
    global $DB;

    $moduleinstance->timecreated = time();
    $moduleinstance->timemodified = $moduleinstance->timecreated;

    return $DB->insert_record('stage', $moduleinstance);
}

/**
 * Updates an instance of mod_stage in the database.
 *
 * @param stdClass $moduleinstance
 * @param mod_stage_mod_form|null $mform
 * @return bool True on success.
 */
function stage_update_instance($moduleinstance, $mform = null) {
    global $DB;

    $moduleinstance->timemodified = time();
    $moduleinstance->id = $moduleinstance->instance;

    return $DB->update_record('stage', $moduleinstance);
}

/**
 * Removes an instance of mod_stage from the database.
 *
 * @param int $id Id of the module instance.
 * @return bool True on success.
 */
function stage_delete_instance($id) {
    global $CFG, $DB;

    require_once($CFG->dirroot . '/mod/stage/locallib.php');

    if (!$DB->get_record('stage', ['id' => $id])) {
        return false;
    }

    // Saisies et tout ce qui leur est rattaché (périodes, jours ouvrés, détail de convention,
    // réponses). Les fichiers sont laissés à Moodle, qui supprime le contexte du module et ses
    // zones de fichiers juste après.
    stage_delete_entries($DB->get_fieldset_select('stage_entry', 'id', 'stageid = ?', [$id]));
    $DB->delete_records('stage_entry_teacher', ['stageid' => $id]);
    $DB->delete_records('stage_study_mobility', ['stageid' => $id]);
    $listids = $DB->get_fieldset_select('stage_evallist', 'id', 'stageid = ?', [$id]);
    if ($listids) {
        [$insql, $inparams] = $DB->get_in_or_equal($listids);
        $DB->delete_records_select('stage_evallist_question', "listid $insql", $inparams);
    }
    $DB->delete_records('stage_evallist', ['stageid' => $id]);
    $DB->delete_records('stage_question', ['stageid' => $id]);
    $themeids = $DB->get_fieldset_select('stage_theme', 'id', 'stageid = ?', [$id]);
    if ($themeids) {
        [$insql, $inparams] = $DB->get_in_or_equal($themeids);
        $DB->delete_records_select('stage_theme_teacher', "themeid $insql", $inparams);
        // Durées par année d'étude : rattachées à la thématique, elles doivent disparaître avec elle.
        $DB->delete_records_select('stage_theme_duration', "themeid $insql", $inparams);
        // Check-list des prérequis : idem. Les réponses des étudiants sont parties avec les saisies
        // ci-dessus (stage_delete_entries()), les éléments eux-mêmes restent à supprimer.
        $DB->delete_records_select('stage_theme_checklist', "themeid $insql", $inparams);
        // Organismes proposés, vœux et affectations des thématiques.
        stage_placement_delete_themes_data($themeids);
    }
    $DB->delete_records('stage_theme', ['stageid' => $id]);
    $DB->delete_records('stage_convention_template', ['stageid' => $id]);
    // Durées exigées par année et modèles de courriels sont rattachés à l'instance elle-même.
    $DB->delete_records('stage_year_requirement', ['stageid' => $id]);
    $DB->delete_records('stage_email_template', ['stageid' => $id]);
    $DB->delete_records('stage', ['id' => $id]);

    return true;
}

/**
 * Ajoute au formulaire de réinitialisation du cours les options propres à l'activité : un cours
 * de promotion réutilisé d'une année sur l'autre doit pouvoir repartir sans les stages de la
 * promotion précédente.
 *
 * @param MoodleQuickForm $mform
 * @return void
 */
function stage_reset_course_form_definition(&$mform) {
    $mform->addElement('header', 'stageheader', get_string('modulenameplural', 'mod_stage'));
    $mform->addElement('advcheckbox', 'reset_stage_entries', get_string('resetstageentries', 'mod_stage'));
    $mform->addElement('advcheckbox', 'reset_stage_teachers', get_string('resetstageteachers', 'mod_stage'));
}

/**
 * Valeurs par défaut des options de réinitialisation : tout ce qui concerne les étudiants est
 * coché, comme pour les autres activités.
 *
 * @param stdClass $course
 * @return array
 */
function stage_reset_course_form_defaults($course) {
    return ['reset_stage_entries' => 1, 'reset_stage_teachers' => 1];
}

/**
 * Réinitialise les données des étudiants de toutes les activités du cours : stages (avec leurs
 * plages, jours, détails de convention, réponses, check-lists, conventions signées et rapports
 * déposés) et/ou attributions d'enseignants référents. La configuration (thématiques, listes
 * d'évaluation, gabarits, courriels) est conservée.
 *
 * @param stdClass $data Données du formulaire de réinitialisation.
 * @return array Statut par élément, au format attendu par reset_course_userdata().
 */
function stage_reset_userdata($data) {
    global $CFG, $DB;

    require_once($CFG->dirroot . '/mod/stage/locallib.php');

    $status = [];
    $componentstr = get_string('modulenameplural', 'mod_stage');
    $stages = $DB->get_records('stage', ['course' => $data->courseid]);
    if (!$stages) {
        return $status;
    }

    if (!empty($data->reset_stage_entries)) {
        foreach ($stages as $stage) {
            $cm = get_coursemodule_from_instance('stage', $stage->id, $data->courseid, false, IGNORE_MISSING);
            $context = $cm ? context_module::instance($cm->id) : null;
            stage_delete_entries($DB->get_fieldset_select('stage_entry', 'id', 'stageid = ?', [$stage->id]), $context);
            $DB->delete_records('stage_study_mobility', ['stageid' => $stage->id]);
            // Vœux et affectations de la promotion sortante : les organismes proposés restent, la
            // campagne de vœux repart de zéro.
            stage_placement_reset_userdata($stage->id);
        }
        $status[] = ['component' => $componentstr, 'item' => get_string('resetstageentries', 'mod_stage'), 'error' => false];
    }
    if (!empty($data->reset_stage_teachers)) {
        [$insql, $inparams] = $DB->get_in_or_equal(array_keys($stages));
        $DB->delete_records_select('stage_entry_teacher', "stageid $insql", $inparams);
        $status[] = ['component' => $componentstr, 'item' => get_string('resetstageteachers', 'mod_stage'), 'error' => false];
    }
    return $status;
}

/**
 * Returns a small object with summary information about what a user has done
 * with a given particular instance of this module.
 *
 * @param stdClass $course
 * @param stdClass $user
 * @param cm_info|stdClass $mod
 * @param stdClass $stage
 * @return stdClass|null
 */
function stage_user_outline($course, $user, $mod, $stage) {
    global $DB;

    $count = $DB->count_records('stage_entry', ['stageid' => $stage->id, 'userid' => $user->id]);
    if (!$count) {
        return null;
    }
    $result = new stdClass();
    $result->info = get_string('numstages', 'mod_stage', $count);
    $result->time = time();
    return $result;
}
