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
 * Étape de restauration de la structure d'une instance de mod_stage.
 *
 * @package   mod_stage
 * @category  backup
 * @copyright 2026 Sébastien Lefebvre
 * @license   http://www.gnu.org/copyleft/gpl.html GNU GPL v3 or later
 */

/**
 * Restaure l'arbre décrit par backup_stage_activity_structure_step.
 *
 * @package   mod_stage
 * @copyright 2026 Sébastien Lefebvre
 * @license   http://www.gnu.org/copyleft/gpl.html GNU GPL v3 or later
 */
class restore_stage_activity_structure_step extends restore_activity_structure_step {
    /** @var array Thématique restaurée => anciens identifiants de ses listes d'évaluation. */
    protected $themelists = [];

    /** @var array Affectation restaurée => ancien identifiant de la saisie de stage qui en découle. */
    protected $placemententries = [];

    /** @var array Ancien identifiant d'une demande de signature => {id, entryid, oldparentid} restaurés. */
    protected $signvetrequests = [];

    /**
     * Déclare les chemins à restaurer.
     *
     * @return array
     */
    protected function define_structure() {

        $paths = [];
        $userinfo = $this->get_setting_value('userinfo');

        $paths[] = new restore_path_element('stage', '/activity/stage');
        $paths[] = new restore_path_element('stage_theme', '/activity/stage/themes/theme');
        $paths[] = new restore_path_element(
            'stage_theme_teacher',
            '/activity/stage/themes/theme/themeteachers/themeteacher'
        );
        $paths[] = new restore_path_element(
            'stage_theme_checklist',
            '/activity/stage/themes/theme/themechecklists/themechecklist'
        );
        $paths[] = new restore_path_element(
            'stage_theme_duration',
            '/activity/stage/themes/theme/themedurations/themeduration'
        );
        $paths[] = new restore_path_element(
            'stage_placement_offer',
            '/activity/stage/themes/theme/placementoffers/placementoffer'
        );
        $paths[] = new restore_path_element(
            'stage_year_requirement',
            '/activity/stage/yearrequirements/yearrequirement'
        );
        $paths[] = new restore_path_element(
            'stage_convention_template',
            '/activity/stage/conventiontemplates/conventiontemplate'
        );
        $paths[] = new restore_path_element('stage_question', '/activity/stage/questions/question');
        // Sauvegardes antérieures aux listes d'évaluation : rattachements directs question ->
        // thématique, convertis en listes (voir process_stage_question_theme()).
        $paths[] = new restore_path_element(
            'stage_question_theme',
            '/activity/stage/questions/question/questionthemes/questiontheme'
        );
        $paths[] = new restore_path_element('stage_evallist', '/activity/stage/evallists/evallist');
        $paths[] = new restore_path_element(
            'stage_evallist_question',
            '/activity/stage/evallists/evallist/evallistquestions/evallistquestion'
        );
        $paths[] = new restore_path_element(
            'stage_email_template',
            '/activity/stage/emailtemplates/emailtemplate'
        );

        if ($userinfo) {
            $paths[] = new restore_path_element(
                'stage_placement_wish',
                '/activity/stage/themes/theme/placementoffers/placementoffer/placementwishes/placementwish'
            );
            $paths[] = new restore_path_element(
                'stage_placement_round',
                '/activity/stage/themes/theme/placementrounds/placementround'
            );
            $paths[] = new restore_path_element(
                'stage_placement_draw',
                '/activity/stage/themes/theme/placementrounds/placementround/placementdraws/placementdraw'
            );
            $paths[] = new restore_path_element(
                'stage_placement_assign',
                '/activity/stage/themes/theme/placementoffers/placementoffer/placementassigns/placementassign'
            );
            $paths[] = new restore_path_element(
                'stage_entry_teacher',
                '/activity/stage/entryteachers/entryteacher'
            );
            $paths[] = new restore_path_element(
                'stage_study_mobility',
                '/activity/stage/studymobilities/studymobility'
            );
            $paths[] = new restore_path_element('stage_entry', '/activity/stage/entries/entry');
            $paths[] = new restore_path_element(
                'stage_entry_period',
                '/activity/stage/entries/entry/periods/period'
            );
            $paths[] = new restore_path_element(
                'stage_entry_workday',
                '/activity/stage/entries/entry/workdays/workday'
            );
            $paths[] = new restore_path_element(
                'stage_convention_detail',
                '/activity/stage/entries/entry/conventiondetails/conventiondetail'
            );
            $paths[] = new restore_path_element(
                'stage_signvet_request',
                '/activity/stage/entries/entry/signvetrequests/signvetrequest'
            );
            $paths[] = new restore_path_element(
                'stage_answer',
                '/activity/stage/entries/entry/answers/answer'
            );
            $paths[] = new restore_path_element(
                'stage_entry_checklist',
                '/activity/stage/entries/entry/entrychecklists/entrychecklist'
            );
        }

        return $this->prepare_activity_structure($paths);
    }

    /**
     * Restaure l'instance elle-même.
     *
     * @param array $data
     */
    protected function process_stage($data) {
        global $DB;

        $data = (object) $data;
        $data->course = $this->get_courseid();

        $newitemid = $DB->insert_record('stage', $data);
        $this->apply_activity_instance($newitemid);
    }

    /**
     * Restaure une thématique.
     *
     * @param array $data
     */
    protected function process_stage_theme($data) {
        global $DB;

        $data = (object) $data;
        $oldid = $data->id;
        $data->stageid = $this->get_new_parentid('stage');

        // Les listes d'évaluation sont restaurées après les thématiques : leurs identifiants sont
        // mis de côté et remplacés une fois les listes recréées (voir after_execute()).
        $oldlists = [];
        foreach (['studentlistid', 'teacherlistid', 'tutorlistid', 'requestlistid'] as $field) {
            $oldlists[$field] = (int) ($data->$field ?? 0);
            $data->$field = 0;
        }

        // Organismes proposés : sans les étudiants (duplication, import de cours), la copie repart
        // d'une campagne de vœux vierge, dont la date de clôture reste à fixer.
        if (!$this->get_setting_value('userinfo')) {
            $data->placementdeadline = 0;
            $data->placementmatchedtime = 0;
            $data->placementremindertime = 0;
        }

        // La thématique porte désormais des fichiers (les documents d'objectifs) : la
        // correspondance doit le déclarer pour qu'after_execute() puisse les rattacher.
        $newitemid = $DB->insert_record('stage_theme', $data);
        $this->set_mapping('stage_theme', $oldid, $newitemid, true);
        if (array_filter($oldlists)) {
            $this->themelists[$newitemid] = $oldlists;
        }
    }

    /**
     * Restaure un enseignant responsable de thématique.
     *
     * Le responsable relève du paramétrage : il est sauvegardé même sans les utilisateurs
     * (duplication d'activité, import de cours). Le compte n'étant alors pas dans l'archive, il
     * est repris tel quel sur le même site s'il existe encore ; ailleurs, la ligne est écartée.
     *
     * @param array $data
     */
    protected function process_stage_theme_teacher($data) {
        global $DB;

        $data = (object) $data;
        unset($data->id);

        $teacherid = $this->get_mappingid('user', $data->teacherid);
        if (
            !$teacherid && $this->task->is_samesite()
            && $DB->record_exists('user', ['id' => $data->teacherid, 'deleted' => 0])
        ) {
            $teacherid = (int) $data->teacherid;
        }
        if (!$teacherid) {
            return;
        }

        $data->themeid = $this->get_new_parentid('stage_theme');
        $data->teacherid = $teacherid;

        // L'index (themeid, teacherid) est unique : deux comptes distincts de la sauvegarde
        // peuvent se retrouver fusionnés sur un même compte du site cible.
        if ($DB->record_exists('stage_theme_teacher', ['themeid' => $data->themeid, 'teacherid' => $teacherid])) {
            return;
        }

        $DB->insert_record('stage_theme_teacher', $data);
    }

    /**
     * Restaure un élément de la check-list des prérequis d'une thématique.
     *
     * @param array $data
     */
    protected function process_stage_theme_checklist($data) {
        global $DB;

        $data = (object) $data;
        $oldid = $data->id;
        $data->themeid = $this->get_new_parentid('stage_theme');

        $newitemid = $DB->insert_record('stage_theme_checklist', $data);
        $this->set_mapping('stage_theme_checklist', $oldid, $newitemid);
    }

    /**
     * Restaure un organisme proposé d'une thématique.
     *
     * @param array $data
     */
    protected function process_stage_placement_offer($data) {
        global $DB;

        $data = (object) $data;
        $oldid = $data->id;
        $data->themeid = $this->get_new_parentid('stage_theme');

        $newitemid = $DB->insert_record('stage_placement_offer', $data);
        $this->set_mapping('stage_placement_offer', $oldid, $newitemid);
    }

    /**
     * Restaure un vœu d'étudiant. La ligne est écartée si l'étudiant n'est pas dans l'archive.
     *
     * @param array $data
     */
    protected function process_stage_placement_wish($data) {
        global $DB;

        $data = (object) $data;
        unset($data->id);

        $data->userid = $this->get_mappingid('user', $data->userid);
        $data->offerid = $this->get_new_parentid('stage_placement_offer');
        // L'index (userid, offerid) est unique : deux comptes de la sauvegarde peuvent se retrouver
        // fusionnés sur un même compte du site cible.
        $same = ['userid' => $data->userid, 'offerid' => $data->offerid];
        if (!$data->userid || $DB->record_exists('stage_placement_wish', $same)) {
            return;
        }
        $data->themeid = $this->get_new_parentid('stage_theme');

        $DB->insert_record('stage_placement_wish', $data);
    }

    /**
     * Restaure un tour d'appariement. Les places de départ sont indexées par organisme : les
     * identifiants sont remplacés par ceux de la copie.
     *
     * @param array $data
     */
    protected function process_stage_placement_round($data) {
        global $DB;

        $data = (object) $data;
        $oldid = $data->id;
        $data->themeid = $this->get_new_parentid('stage_theme');
        $data->runby = empty($data->runby) ? null : ($this->get_mappingid('user', $data->runby) ?: null);
        $places = [];
        foreach ((array) json_decode((string) $data->places, true) as $offerid => $count) {
            $newofferid = $this->get_mappingid('stage_placement_offer', $offerid);
            if ($newofferid) {
                $places[$newofferid] = (int) $count;
            }
        }
        $data->places = json_encode($places);
        $newitemid = $DB->insert_record('stage_placement_round', $data);
        $this->set_mapping('stage_placement_round', $oldid, $newitemid);
    }

    /**
     * Restaure la place d'un étudiant dans un tour d'appariement. Ses vœux, identifiants
     * d'organismes séparés par des virgules, sont remis sur les organismes de la copie.
     *
     * @param array $data
     */
    protected function process_stage_placement_draw($data) {
        global $DB;

        $data = (object) $data;
        unset($data->id);
        $data->userid = $this->get_mappingid('user', $data->userid);
        $data->roundid = $this->get_new_parentid('stage_placement_round');
        $same = ['roundid' => $data->roundid, 'userid' => $data->userid];
        if (!$data->userid || $DB->record_exists('stage_placement_draw', $same)) {
            return;
        }
        $wishes = $data->wishes === null || $data->wishes === '' ? [] : explode(',', $data->wishes);
        $data->wishes = implode(',', array_map(
            fn($offerid) => (int) $this->get_mappingid('stage_placement_offer', $offerid),
            $wishes
        ));
        $data->offerid = empty($data->offerid) ? null : ($this->get_mappingid('stage_placement_offer', $data->offerid) ?: null);
        $DB->insert_record('stage_placement_draw', $data);
    }

    /**
     * Restaure l'affectation d'un étudiant à un organisme proposé. La saisie de stage qui en
     * découle est restaurée plus tard : son rattachement est repris par after_execute().
     *
     * @param array $data
     */
    protected function process_stage_placement_assign($data) {
        global $DB;

        $data = (object) $data;
        unset($data->id);

        $data->userid = $this->get_mappingid('user', $data->userid);
        $data->themeid = $this->get_new_parentid('stage_theme');
        // L'index (themeid, userid) est unique, pour la même raison que celui des vœux.
        $same = ['themeid' => $data->themeid, 'userid' => $data->userid];
        if (!$data->userid || $DB->record_exists('stage_placement_assign', $same)) {
            return;
        }
        $data->offerid = $this->get_new_parentid('stage_placement_offer');
        $data->assignedby = empty($data->assignedby) ? null : ($this->get_mappingid('user', $data->assignedby) ?: null);
        $oldentryid = (int) ($data->entryid ?? 0);
        $data->entryid = null;

        $newitemid = $DB->insert_record('stage_placement_assign', $data);
        if ($oldentryid) {
            $this->placemententries[$newitemid] = $oldentryid;
        }
    }

    /**
     * Restaure une durée requise par année d'étude pour une thématique.
     *
     * @param array $data
     */
    protected function process_stage_theme_duration($data) {
        global $DB;

        $data = (object) $data;
        unset($data->id);
        $data->themeid = $this->get_new_parentid('stage_theme');

        $DB->insert_record('stage_theme_duration', $data);
    }

    /**
     * Restaure une durée totale requise pour une année d'étude.
     *
     * @param array $data
     */
    protected function process_stage_year_requirement($data) {
        global $DB;

        $data = (object) $data;
        unset($data->id);
        $data->stageid = $this->get_new_parentid('stage');

        $DB->insert_record('stage_year_requirement', $data);
    }

    /**
     * Restaure un gabarit de convention (les fichiers PDF suivent, par la correspondance).
     *
     * @param array $data
     */
    protected function process_stage_convention_template($data) {
        global $DB;

        $data = (object) $data;
        $oldid = $data->id;
        $data->stageid = $this->get_new_parentid('stage');

        $newitemid = $DB->insert_record('stage_convention_template', $data);
        $this->set_mapping('stage_convention_template', $oldid, $newitemid, true);
    }

    /**
     * Restaure une question d'évaluation.
     *
     * @param array $data
     */
    protected function process_stage_question($data) {
        global $DB;

        $data = (object) $data;
        $oldid = $data->id;
        $data->stageid = $this->get_new_parentid('stage');
        $data->themeid = $this->get_mappingid('stage_theme', $data->themeid) ?: 0;

        $newitemid = $DB->insert_record('stage_question', $data);
        $this->set_mapping('stage_question', $oldid, $newitemid);
    }

    /**
     * Convertit le rattachement direct d'une question à une thématique (sauvegarde antérieure aux
     * listes d'évaluation) : la question rejoint la liste de la thématique pour son type
     * d'évaluation, créée au besoin et nommée d'après la thématique.
     *
     * @param array $data
     */
    protected function process_stage_question_theme($data) {
        global $DB;

        $data = (object) $data;
        $themeid = $this->get_mappingid('stage_theme', $data->themeid);
        $questionid = $this->get_new_parentid('stage_question');
        if (!$themeid || !$questionid) {
            return;
        }
        $evaltype = $DB->get_field('stage_question', 'evaltype', ['id' => $questionid]);
        $field = stage_evallist_fields()[$evaltype] ?? null;
        if (!$field) {
            return;
        }
        $theme = $DB->get_record('stage_theme', ['id' => $themeid], 'id, stageid, name, ' . $field, MUST_EXIST);
        if (empty($theme->$field)) {
            $theme->$field = $DB->insert_record('stage_evallist', (object) [
                'stageid' => $theme->stageid,
                'evaltype' => $evaltype,
                'name' => core_text::substr($theme->name . ' - ' . stage_evaltype_label($evaltype), 0, 255),
                'timecreated' => time(),
                'timemodified' => time(),
            ]);
            $DB->set_field('stage_theme', $field, $theme->$field, ['id' => $themeid]);
        }
        stage_add_evallist_question($theme->$field, $questionid);
    }

    /**
     * Restaure une liste d'évaluation.
     *
     * @param array $data
     */
    protected function process_stage_evallist($data) {
        global $DB;

        $data = (object) $data;
        $oldid = $data->id;
        $data->stageid = $this->get_new_parentid('stage');
        $newitemid = $DB->insert_record('stage_evallist', $data);
        $this->set_mapping('stage_evallist', $oldid, $newitemid);
    }

    /**
     * Restaure l'appartenance d'une question à une liste d'évaluation.
     *
     * @param array $data
     */
    protected function process_stage_evallist_question($data) {
        global $DB;

        $data = (object) $data;
        $questionid = $this->get_mappingid('stage_question', $data->questionid);
        if (!$questionid) {
            return;
        }
        $DB->insert_record('stage_evallist_question', (object) [
            'listid' => $this->get_new_parentid('stage_evallist'),
            'questionid' => $questionid,
            'timecreated' => $data->timecreated ?? time(),
        ]);
    }

    /**
     * Restaure la personnalisation d'un courriel.
     *
     * @param array $data
     */
    protected function process_stage_email_template($data) {
        global $DB;

        $data = (object) $data;
        $oldid = $data->id;
        $data->stageid = $this->get_new_parentid('stage');

        $newitemid = $DB->insert_record('stage_email_template', $data);
        $this->set_mapping('stage_email_template', $oldid, $newitemid);
    }

    /**
     * Restaure l'attribution d'un enseignant référent à un étudiant.
     *
     * @param array $data
     */
    protected function process_stage_entry_teacher($data) {
        global $DB;

        $data = (object) $data;
        unset($data->id);

        $studentid = $this->get_mappingid('user', $data->studentid);
        $teacherid = $this->get_mappingid('user', $data->teacherid);
        if (!$studentid || !$teacherid) {
            return;
        }

        $data->stageid = $this->get_new_parentid('stage');
        $data->studentid = $studentid;
        $data->teacherid = $teacherid;

        if ($DB->record_exists('stage_entry_teacher', (array) $data)) {
            return;
        }

        $DB->insert_record('stage_entry_teacher', $data);
    }

    /**
     * Restaure la mobilité d'études validée d'un étudiant.
     *
     * @param array $data
     */
    protected function process_stage_study_mobility($data) {
        global $DB;

        $data = (object) $data;
        unset($data->id);

        $userid = $this->get_mappingid('user', $data->userid);
        if (!$userid) {
            return;
        }

        $data->stageid = $this->get_new_parentid('stage');
        $data->userid = $userid;
        $data->validatedby = $data->validatedby ? ($this->get_mappingid('user', $data->validatedby) ?: null) : null;

        if ($DB->record_exists('stage_study_mobility', ['stageid' => $data->stageid, 'userid' => $data->userid])) {
            return;
        }

        $DB->insert_record('stage_study_mobility', $data);
    }

    /**
     * Restaure un stage.
     *
     * Les dates de stage ne sont pas décalées par apply_date_offset() : elles constatent une
     * période réellement effectuée, et non une échéance du cours à replacer dans le calendrier.
     *
     * @param array $data
     * @return int|void SKIP_ALL_CHILDREN si la saisie est écartée.
     */
    protected function process_stage_entry($data) {
        global $DB;

        $data = (object) $data;
        $oldid = $data->id;

        $userid = $this->get_mappingid('user', $data->userid);
        if (!$userid) {
            // Sans étudiant, la saisie n'a plus de sens : elle est écartée, et avec elle ses
            // plages, jours, détail de convention et réponses, qui seraient sinon rattachés à la
            // saisie précédente (get_new_parentid() ne retient que la dernière correspondance).
            return self::SKIP_ALL_CHILDREN;
        }

        $data->stageid = $this->get_new_parentid('stage');
        $data->userid = $userid;
        $data->themeid = $this->get_mappingid('stage_theme', $data->themeid) ?: 0;
        $data->conventiontemplateid = empty($data->conventiontemplateid) ? null
            : ($this->get_mappingid('stage_convention_template', $data->conventiontemplateid) ?: null);

        foreach (
            ['teacherid', 'deveuserid', 'conventionrejectedby', 'conventionteachervalidatedby',
                'conventionthemevalidatedby', 'conventioneditedby', 'conventionsignedby', 'cancelledby'] as $field
        ) {
            $data->$field = empty($data->$field) ? null : ($this->get_mappingid('user', $data->$field) ?: null);
        }

        $newitemid = $DB->insert_record('stage_entry', $data);
        $this->set_mapping('stage_entry', $oldid, $newitemid, true);
    }

    /**
     * Restaure une plage de dates d'une saisie.
     *
     * @param array $data
     */
    protected function process_stage_entry_period($data) {
        global $DB;

        $data = (object) $data;
        unset($data->id);
        $data->entryid = $this->get_new_parentid('stage_entry');

        $DB->insert_record('stage_entry_period', $data);
    }

    /**
     * Restaure un jour de stage effectif.
     *
     * @param array $data
     */
    protected function process_stage_entry_workday($data) {
        global $DB;

        $data = (object) $data;
        unset($data->id);
        $data->entryid = $this->get_new_parentid('stage_entry');

        $DB->insert_record('stage_entry_workday', $data);
    }

    /**
     * Restaure le complément de convention d'une saisie.
     *
     * @param array $data
     */
    protected function process_stage_convention_detail($data) {
        global $DB;

        $data = (object) $data;
        unset($data->id);
        $data->entryid = $this->get_new_parentid('stage_entry');
        $data->referentteacherid = empty($data->referentteacherid) ? null
            : ($this->get_mappingid('user', $data->referentteacherid) ?: null);

        $DB->insert_record('stage_convention_detail', $data);
    }

    /**
     * Restaure une demande de signature électronique signée : elle donne accès au PDF signé et au
     * fichier de preuve, renommés ensuite d'après son nouvel identifiant (voir after_execute()).
     *
     * @param array $data
     */
    protected function process_stage_signvet_request($data) {
        global $DB;

        $data = (object) $data;
        $oldid = $data->id;
        unset($data->id);
        $data->entryid = $this->get_new_parentid('stage_entry');
        $data->createdby = (int) $this->get_mappingid('user', $data->createdby);
        // Chaque demande a son jeton de consultation ; celui d'origine ne vaut pas pour la copie.
        $data->viewtoken = bin2hex(random_bytes(32));
        $data->step = 4;
        $data->attempts = 0;
        $data->lasterror = '';
        $data->timechecked = time();
        if ($DB->record_exists('stage_signvet_request', ['externalref' => $data->externalref])) {
            // Activité dupliquée sur le site d'origine : la référence Sign.vet reste à l'original,
            // la copie n'interroge jamais le service.
            $data->externalref = \core\uuid::generate();
            $data->remotestatus = \mod_stage\local\signvet\manager::REMOTE_COPY;
        }
        $newid = $DB->insert_record('stage_signvet_request', $data);
        $this->signvetrequests[$oldid] = (object) [
            'id' => $newid, 'entryid' => $data->entryid, 'oldparentid' => (int) $data->parentid,
        ];
    }

    /**
     * Restaure une réponse à une question d'évaluation.
     *
     * @param array $data
     */
    protected function process_stage_answer($data) {
        global $DB;

        $data = (object) $data;
        $oldid = $data->id;

        $questionid = $this->get_mappingid('stage_question', $data->questionid);
        if (!$questionid) {
            return;
        }

        $data->entryid = $this->get_new_parentid('stage_entry');
        $data->questionid = $questionid;

        $newitemid = $DB->insert_record('stage_answer', $data);
        $this->set_mapping('stage_answer', $oldid, $newitemid);
    }

    /**
     * Restaure une réponse à un élément de la check-list des prérequis. La ligne est écartée si
     * l'objectif lui-même n'a pas été restauré (thématique absente de la sauvegarde).
     *
     * @param array $data
     */
    protected function process_stage_entry_checklist($data) {
        global $DB;

        $data = (object) $data;
        unset($data->id);

        $itemid = $this->get_mappingid('stage_theme_checklist', $data->itemid);
        if (!$itemid) {
            return;
        }

        $data->entryid = $this->get_new_parentid('stage_entry');
        $data->itemid = $itemid;

        $DB->insert_record('stage_entry_checklist', $data);
    }

    /**
     * Rattache les fichiers une fois toutes les correspondances établies.
     */
    protected function after_execute() {
        global $DB;

        // Liste d'évaluation choisie par chaque thématique, une fois les listes recréées.
        foreach ($this->themelists as $themeid => $oldlists) {
            $update = ['id' => $themeid];
            foreach ($oldlists as $field => $oldlistid) {
                $update[$field] = $oldlistid ? ((int) $this->get_mappingid('stage_evallist', $oldlistid) ?: 0) : 0;
            }
            $DB->update_record('stage_theme', (object) $update);
        }

        // Saisie de stage découlant de chaque affectation à un organisme proposé, une fois les
        // saisies recréées.
        foreach ($this->placemententries as $assignmentid => $oldentryid) {
            $entryid = $this->get_mappingid('stage_entry', $oldentryid);
            if ($entryid) {
                $DB->set_field('stage_placement_assign', 'entryid', $entryid, ['id' => $assignmentid]);
            }
        }

        // Zones sans itemid, rattachées au contexte du module.
        $this->add_related_files('mod_stage', 'intro', null);
        $this->add_related_files('mod_stage', 'conventionlogoleft', null);
        $this->add_related_files('mod_stage', 'conventionlogoright', null);

        // Gabarits de convention : un PDF par gabarit.
        $this->add_related_files('mod_stage', 'conventiontemplate', 'stage_convention_template');

        // Documents d'objectifs : un ou plusieurs fichiers par thématique.
        $this->add_related_files('mod_stage', STAGE_THEME_OBJECTIVE_FILEAREA, 'stage_theme');

        if ($this->get_setting_value('userinfo')) {
            $this->add_related_files('mod_stage', 'signedconvention', 'stage_entry');
            $this->add_related_files('mod_stage', STAGE_SIGNVET_DOCUMENT_FILEAREA, 'stage_entry');
            $this->add_related_files('mod_stage', STAGE_SIGNVET_PROOF_FILEAREA, 'stage_entry');
            $this->relink_signvet_files();
            $this->add_related_files('mod_stage', STAGE_REPORT_FILEAREA, 'stage_entry');
        }
    }

    /**
     * Rattache les demandes de signature restaurées : étape 1 de chaque étape 2, puis fichiers,
     * dont le nom porte l'identifiant de la demande. Les fichiers des demandes non restaurées
     * (annulées, refusées) ne seraient plus atteignables : ils sont supprimés de la copie.
     *
     * @return void
     */
    protected function relink_signvet_files() {
        global $DB;

        foreach ($this->signvetrequests as $request) {
            $parent = $request->oldparentid ? ($this->signvetrequests[$request->oldparentid] ?? null) : null;
            $DB->set_field('stage_signvet_request', 'parentid', $parent ? $parent->id : 0, ['id' => $request->id]);
        }
        $contextid = $this->task->get_contextid();
        $fs = get_file_storage();
        foreach ([STAGE_SIGNVET_DOCUMENT_FILEAREA, STAGE_SIGNVET_PROOF_FILEAREA] as $area) {
            // Deux passes : un nom d'arrivée peut être le nom de départ d'un autre fichier.
            $renames = [];
            foreach ($fs->get_area_files($contextid, 'mod_stage', $area, false, 'id', false) as $file) {
                $request = preg_match('/^demande-(\d+)-(.+)$/', $file->get_filename(), $match)
                    ? ($this->signvetrequests[(int) $match[1]] ?? null) : null;
                if (!$request || (int) $request->entryid !== (int) $file->get_itemid()) {
                    $file->delete();
                    continue;
                }
                $file->rename('/', 'restauration-' . $request->id . '-' . $match[2]);
                $renames[] = [$file, 'demande-' . $request->id . '-' . $match[2]];
            }
            foreach ($renames as [$file, $name]) {
                $file->rename('/', $name);
            }
        }
    }
}
