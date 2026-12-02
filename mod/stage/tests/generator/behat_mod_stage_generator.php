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
// along with Moodle.  If not, see <http://www.gnu.org/licenses/>.

/**
 * Générateur Behat de mod_stage : thématiques, saisies et attributions de référent créées depuis
 * les tableaux « the following "mod_stage > ..." exist » des scénarios.
 *
 * @package    mod_stage
 * @copyright  2026 Sébastien Lefebvre
 * @license    http://www.gnu.org/copyleft/gpl.html GNU GPL v3 or later
 */

defined('MOODLE_INTERNAL') || die();

global $CFG;
require_once($CFG->dirroot . '/mod/stage/lib.php');
require_once($CFG->dirroot . '/mod/stage/locallib.php');

/**
 * Générateur Behat de mod_stage.
 *
 * @package    mod_stage
 * @copyright  2026 Sébastien Lefebvre
 * @license    http://www.gnu.org/copyleft/gpl.html GNU GPL v3 or later
 */
class behat_mod_stage_generator extends behat_generator_base {
    /**
     * Entités créables : « themes », « entries », « teacher assignments », listes d'évaluation,
     * gabarits, et pour les organismes proposés « placement offers », « placement wishes » et
     * « placement assignments ».
     *
     * L'activité est désignée par son nom ou son idnumber, les utilisateurs par leur username et
     * la thématique d'une saisie par son nom.
     *
     * @return array
     */
    protected function get_creatable_entities(): array {
        return [
            'themes' => [
                'singular' => 'theme',
                'datagenerator' => 'theme',
                'required' => ['stage', 'name'],
                'switchids' => ['stage' => 'stageid'],
            ],
            'entries' => [
                'singular' => 'entry',
                'datagenerator' => 'entry',
                'required' => ['stage', 'user', 'theme'],
                'switchids' => ['stage' => 'stageid', 'user' => 'userid'],
            ],
            'teacher assignments' => [
                'singular' => 'teacher assignment',
                'datagenerator' => 'teacher_assignment',
                'required' => ['stage', 'student', 'teacher'],
                'switchids' => ['stage' => 'stageid', 'student' => 'studentid', 'teacher' => 'teacherid'],
            ],
            'evaluation questions' => [
                'singular' => 'evaluation question',
                'datagenerator' => 'evaluation_question',
                'required' => ['stage', 'list', 'evaltype', 'name'],
                'switchids' => ['stage' => 'stageid'],
            ],
            'theme teachers' => [
                'singular' => 'theme teacher',
                'datagenerator' => 'theme_teacher',
                'required' => ['stage', 'theme', 'teacher'],
                'switchids' => ['stage' => 'stageid', 'teacher' => 'teacherid'],
            ],
            'convention templates' => [
                'singular' => 'convention template',
                'datagenerator' => 'convention_template',
                'required' => ['stage', 'name'],
                'switchids' => ['stage' => 'stageid'],
            ],
            'placement offers' => [
                'singular' => 'placement offer',
                'datagenerator' => 'placement_offer',
                'required' => ['stage', 'theme', 'name'],
                'switchids' => ['stage' => 'stageid'],
            ],
            'placement wishes' => [
                'singular' => 'placement wish',
                'datagenerator' => 'placement_wish',
                'required' => ['stage', 'theme', 'user', 'offers'],
                'switchids' => ['stage' => 'stageid', 'user' => 'userid'],
            ],
            'placement assignments' => [
                'singular' => 'placement assignment',
                'datagenerator' => 'placement_assignment',
                'required' => ['stage', 'theme', 'user', 'offer'],
                'switchids' => ['stage' => 'stageid', 'user' => 'userid'],
            ],
        ];
    }

    /**
     * Identifiant d'instance d'une activité « Gestion des stages », par nom ou idnumber.
     *
     * @param string $identifier
     * @return int
     */
    protected function get_stage_id(string $identifier): int {
        return (int) $this->get_cm_by_activity_name('stage', $identifier)->instance;
    }

    /**
     * Identifiant d'un étudiant, par username.
     *
     * @param string $username
     * @return int
     */
    protected function get_student_id(string $username): int {
        return (int) $this->get_user_id($username);
    }

    /**
     * Identifiant d'un enseignant, par username.
     *
     * @param string $username
     * @return int
     */
    protected function get_teacher_id(string $username): int {
        return (int) $this->get_user_id($username);
    }

    /**
     * Crée une thématique.
     *
     * @param array $data
     * @return void
     */
    protected function process_theme(array $data): void {
        // Date de clôture des vœux (organismes proposés) : horodatage ou expression de strtotime.
        if (isset($data['placementdeadline']) && !is_numeric($data['placementdeadline'])) {
            $data['placementdeadline'] = strtotime($data['placementdeadline']);
        }
        $this->componentdatagenerator->create_theme($data['stageid'], $data);
    }

    /**
     * Thématique d'une activité, par son nom.
     *
     * @param int $stageid
     * @param string $name
     * @return stdClass
     */
    protected function get_theme(int $stageid, string $name): stdClass {
        global $DB;

        return $DB->get_record('stage_theme', ['stageid' => $stageid, 'name' => $name], '*', MUST_EXIST);
    }

    /**
     * Organisme proposé d'une thématique, par son nom.
     *
     * @param int $themeid
     * @param string $name
     * @return int
     */
    protected function get_offer_id(int $themeid, string $name): int {
        global $DB;

        return (int) $DB->get_field('stage_placement_offer', 'id', ['themeid' => $themeid, 'name' => trim($name)], MUST_EXIST);
    }

    /**
     * Crée un organisme proposé pour une thématique. Colonnes facultatives : places et les
     * coordonnées de l'organisme (address, siret, country, tutorname, tutoremail...).
     *
     * @param array $data
     * @return void
     */
    protected function process_placement_offer(array $data): void {
        $theme = $this->get_theme($data['stageid'], $data['theme']);
        unset($data['theme'], $data['stageid']);
        $this->componentdatagenerator->create_placement_offer($theme, $data);
    }

    /**
     * Enregistre les vœux d'un étudiant : colonne « offers », noms des organismes séparés par des
     * virgules, du premier au dernier vœu.
     *
     * @param array $data
     * @return void
     */
    protected function process_placement_wish(array $data): void {
        $theme = $this->get_theme($data['stageid'], $data['theme']);
        $offerids = array_map(fn($name) => $this->get_offer_id($theme->id, $name), explode(',', $data['offers']));
        $error = stage_placement_save_wishes($theme, $data['userid'], $offerids);
        if ($error !== null) {
            throw new Exception('Placement wishes refused: ' . $error);
        }
    }

    /**
     * Affecte un étudiant à un organisme proposé, comme le ferait la DEVE.
     *
     * @param array $data
     * @return void
     */
    protected function process_placement_assignment(array $data): void {
        $theme = $this->get_theme($data['stageid'], $data['theme']);
        $error = stage_placement_set_assignment(
            $theme,
            $data['userid'],
            $this->get_offer_id($theme->id, $data['offer']),
            get_admin()->id
        );
        if ($error !== null) {
            throw new Exception('Placement assignment refused: ' . $error);
        }
    }

    /**
     * Crée une saisie de stage.
     *
     * Colonnes facultatives : structure, datestart et dateend (horodatage ou expression comprise
     * par strtotime), declaredduration, studyyear, abroad, country, conventionstatus (code ou nom :
     * none, requested, edited, signed, signvet, teacherpending, exempt, rejected), status (code ou
     * nom : registered, selfassessed, teacherevaluated, validated, notvalidated, cancelled),
     * studentselfeval, teachereval, tutorname, tutoremail, et conventiondetail : « complete » remplit
     * la demande de convention avec des valeurs de test pour tous les champs exigés à la
     * validation (le référent étant le premier enseignant attribué à l'étudiant).
     *
     * @param array $data
     * @return void
     */
    protected function process_entry(array $data): void {
        global $DB;

        $theme = $DB->get_record('stage_theme', ['stageid' => $data['stageid'], 'name' => $data['theme']], '*', MUST_EXIST);
        unset($data['theme']);

        foreach (['datestart', 'dateend'] as $field) {
            if (isset($data[$field]) && !is_numeric($data[$field])) {
                $data[$field] = strtotime($data[$field]);
            }
        }
        if (isset($data['conventionstatus']) && !is_numeric($data['conventionstatus'])) {
            $codes = [
                'none' => STAGE_CONVENTION_NONE, 'requested' => STAGE_CONVENTION_REQUESTED,
                'edited' => STAGE_CONVENTION_EDITED, 'signed' => STAGE_CONVENTION_SIGNED,
                'signvet' => STAGE_CONVENTION_STAGEVET, 'teacherpending' => STAGE_CONVENTION_TEACHERPENDING,
                'exempt' => STAGE_CONVENTION_EXEMPT, 'rejected' => STAGE_CONVENTION_REJECTED,
            ];
            $data['conventionstatus'] = $codes[strtolower($data['conventionstatus'])];
        }

        $after = [];
        if (isset($data['status'])) {
            $codes = [
                'registered' => STAGE_STATUS_ENREGISTRE, 'selfassessed' => STAGE_STATUS_EVAL_ETUDIANT,
                'teacherevaluated' => STAGE_STATUS_EVAL_ENSEIGNANT, 'validated' => STAGE_STATUS_VALIDE_DEVE,
                'notvalidated' => STAGE_STATUS_NON_VALIDE, 'cancelled' => STAGE_STATUS_ANNULE,
            ];
            $after['status'] = is_numeric($data['status']) ? (int) $data['status'] : $codes[strtolower($data['status'])];
            unset($data['status']);
        }
        foreach (['studentselfeval', 'teachereval'] as $field) {
            if (isset($data[$field])) {
                $after[$field] = $data[$field];
                unset($data[$field]);
            }
        }
        $detail = [];
        if (($data['conventiondetail'] ?? '') === 'complete') {
            $detail = [
                'yearsituation' => 'normal', 'stagetype' => 'obligatoire',
                'studentbirthdate' => mktime(0, 0, 0, 6, 15, 2003), 'studentaddress' => '12 rue des Lilas, Lyon',
                'studentphone' => '0600000001', 'hostaddress' => '4 place du Marché, Lyon',
                'hostrepresentative' => 'Dr Paul Roux', 'hostrepresentativetitle' => 'Director',
                'hostservice' => 'Small animals', 'hostphone' => '0400000002', 'hostemail' => 'clinic@example.com',
                'hostlocation' => 'Lyon', 'tutorname' => 'Dr Marie Petit', 'tutorfunction' => 'Veterinarian',
                'tutorphone' => '0400000003', 'tutoremail' => 'tutor@example.com', 'gratificationamount' => '0',
            ];
        }
        unset($data['conventiondetail']);
        foreach (['tutorname', 'tutoremail'] as $field) {
            if (isset($data[$field])) {
                $detail[$field] = $data[$field];
                unset($data[$field]);
            }
        }

        $entry = $this->componentdatagenerator->create_entry($data['stageid'], $data['userid'], $theme, $data);

        if (!empty($after)) {
            $after['id'] = $entry->id;
            $DB->update_record('stage_entry', (object) $after);
        }
        if (!empty($detail)) {
            if (!isset($detail['referentteacherid'])) {
                $teachers = stage_get_student_teachers($data['stageid'], $data['userid']);
                $detail['referentteacherid'] = $teachers ? (int) reset($teachers)->id : 0;
            }
            stage_save_convention_detail($entry->id, (object) $detail);
        }
    }

    /**
     * Attribue un enseignant référent à un étudiant.
     *
     * @param array $data
     * @return void
     */
    protected function process_teacher_assignment(array $data): void {
        $this->componentdatagenerator->assign_teacher($data['stageid'], $data['studentid'], $data['teacherid']);
    }

    /**
     * Désigne un enseignant responsable d'une thématique (par son nom).
     *
     * @param array $data
     * @return void
     */
    protected function process_theme_teacher(array $data): void {
        global $DB;

        $theme = $DB->get_record('stage_theme', ['stageid' => $data['stageid'], 'name' => $data['theme']], '*', MUST_EXIST);
        $existing = array_keys(stage_get_theme_teachers($theme->id));
        stage_set_theme_teachers($theme->id, array_merge($existing, [(int) $data['teacherid']]));
    }

    /**
     * Crée un gabarit de convention (colonne facultative : lang, fr par défaut).
     *
     * @param array $data
     * @return void
     */
    protected function process_convention_template(array $data): void {
        $this->componentdatagenerator->create_convention_template($data['stageid'], $data);
    }

    /**
     * Crée une question d'évaluation et la range dans une liste, créée à la première question
     * sous ce nom. Colonnes facultatives : qtype (text par défaut), options (une par ligne, « | »
     * pouvant les séparer), required (0 par défaut), theme (thématique qui choisit la liste).
     *
     * @param array $data
     * @return void
     */
    protected function process_evaluation_question(array $data): void {
        global $DB;

        $list = $DB->get_record('stage_evallist', ['stageid' => $data['stageid'], 'name' => $data['list']]);
        if (!$list) {
            $themes = [];
            if (!empty($data['theme'])) {
                $themes[] = $DB->get_record(
                    'stage_theme',
                    ['stageid' => $data['stageid'], 'name' => $data['theme']],
                    '*',
                    MUST_EXIST
                );
            }
            $list = $this->componentdatagenerator->create_evallist(
                $data['stageid'],
                $data['evaltype'],
                [],
                $themes,
                $data['list']
            );
        }
        $questionid = $DB->insert_record('stage_question', (object) [
            'stageid' => $data['stageid'], 'themeid' => 0, 'evaltype' => $data['evaltype'],
            'qtype' => $data['qtype'] ?? 'text', 'name' => $data['name'],
            'options' => isset($data['options']) ? str_replace('|', "\n", $data['options']) : null,
            'required' => (int) ($data['required'] ?? 0),
            'sortorder' => $DB->count_records('stage_evallist_question', ['listid' => $list->id]) + 1,
            'timecreated' => time(), 'timemodified' => time(),
        ]);
        stage_add_evallist_question($list->id, $questionid);
    }
}
