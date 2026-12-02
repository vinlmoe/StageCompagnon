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

namespace mod_stage\form;

defined('MOODLE_INTERNAL') || die();

require_once($CFG->libdir . '/formslib.php');
require_once($CFG->dirroot . '/mod/stage/locallib.php');

/**
 * Formulaire d'enregistrement / édition unitaire d'un stage par la DEVE, pour un étudiant donné.
 *
 * @package   mod_stage
 * @copyright 2026 Sébastien Lefebvre
 * @license   http://www.gnu.org/copyleft/gpl.html GNU GPL v3 or later
 */
class deve_entry_form extends \moodleform {
    use overlap_confirmation;

    /**
     * Defines the form fields.
     */
    public function definition() {
        $mform = $this->_form;
        $themes = $this->_customdata['themes'];
        $students = $this->_customdata['students'];

        $mform->addElement('hidden', 'id');
        $mform->setType('id', PARAM_INT);
        $mform->addElement('hidden', 'entryid');
        $mform->setType('entryid', PARAM_INT);

        $studentoptions = [];
        foreach ($students as $student) {
            $studentoptions[$student->id] = fullname($student);
        }

        // Édition d'une saisie existante : l'étudiant n'est plus modifiable. Affichage statique
        // doublé d'un champ caché, et non d'un select gelé : freeze() retire l'élément du
        // formulaire sans lever sa règle "required", ce qui bloque la soumission.
        if (!empty($this->_customdata['lockstudent'])) {
            $mform->addElement(
                'static',
                'useridstatic',
                get_string('student', 'mod_stage'),
                $this->_customdata['studentname'] ?? ''
            );
            $mform->addElement('hidden', 'userid');
            $mform->setType('userid', PARAM_INT);
        } else {
            $mform->addElement('select', 'userid', get_string('student', 'mod_stage'), $studentoptions);
            $mform->addRule('userid', null, 'required', null, 'client');
        }

        $themeoptions = [];
        foreach ($themes as $theme) {
            $themeoptions[$theme->id] = stage_theme_option_label($theme);
        }
        $mform->addElement('select', 'themeid', get_string('theme', 'mod_stage'), $themeoptions);
        $mform->addRule('themeid', null, 'required', null, 'client');

        // La DEVE peut rattacher un stage à n'importe quelle année d'étude.
        $mform->addElement('select', 'studyyear', get_string('studyyear', 'mod_stage'), stage_studyyear_options());
        $mform->addRule('studyyear', null, 'required', null, 'client');

        $mform->addElement('text', 'structure', get_string('structure', 'mod_stage'), ['size' => '64']);
        $mform->setType('structure', PARAM_TEXT);
        $mform->addRule('structure', get_string('maximumchars', '', 255), 'maxlength', 255, 'client');

        // Un stage complémentaire (EP) ne compte pas dans le décompte des stages obligatoires de
        // l'année (voir stage_get_student_year_progress()), mais est affiché à part.
        $mform->addElement(
            'select',
            'stagetype',
            get_string('conventionstagetype', 'mod_stage'),
            stage_convention_stagetype_options()
        );
        $mform->setDefault('stagetype', 'obligatoire');

        $mform->addElement('advcheckbox', 'abroad', get_string('abroad', 'mod_stage'));

        $mform->addElement('text', 'country', get_string('country', 'mod_stage'), ['size' => '32']);
        $mform->setType('country', PARAM_TEXT);
        $mform->addRule('country', get_string('maximumchars', '', 255), 'maxlength', 255, 'client');
        $mform->hideIf('country', 'abroad', 'notchecked');

        $mform->addElement('text', 'declaredduration', get_string('declaredduration', 'mod_stage'));
        $mform->setType('declaredduration', PARAM_INT);
        $mform->addRule('declaredduration', null, 'required', null, 'client');

        // Une validation DEVE ne fige pas définitivement la durée retenue : une erreur de
        // décompte doit pouvoir être corrigée ensuite depuis l'action « Modifier », sans
        // réinitialiser les évaluations ni faire repasser le stage dans le circuit de validation.
        if (!empty($this->_customdata['editretainedduration'])) {
            $mform->addElement(
                'text',
                'retainedduration',
                get_string('retainedduration', 'mod_stage'),
                ['type' => 'number', 'min' => 0]
            );
            $mform->setType('retainedduration', PARAM_INT);
            $mform->addRule('retainedduration', null, 'required', null, 'client');
        }

        // Dispense de convention : ouvre directement le droit à l'auto-évaluation, sans passer
        // par le circuit de demande/signature de convention (voir STAGE_CONVENTION_EXEMPT).
        $mform->addElement('advcheckbox', 'exemptfromconvention', get_string('exemptfromconvention', 'mod_stage'));
        $mform->addHelpButton('exemptfromconvention', 'exemptfromconvention', 'mod_stage');

        // Les dates du stage se saisissent uniquement sous forme de plages : celles de la saisie
        // en sont déduites (première et dernière date couvertes, voir stage_save_entry_periods()).
        stage_add_period_fields($this, $mform, count($this->_customdata['periods'] ?? []));

        // Deux enregistrements possibles : revenir à la liste, ou enchaîner sur la demande de
        // convention de ce stage, que la DEVE dépose alors au nom de l'étudiant (voir register.php).
        $buttons = [
            $mform->createElement('submit', 'submitbutton', get_string('savechanges')),
            $mform->createElement('submit', 'saveandrequest', get_string('saveandrequestconvention', 'mod_stage')),
            $mform->createElement('cancel'),
        ];
        $mform->addGroup($buttons, 'buttonar', '', [' '], false);
        $mform->closeHeaderBefore('buttonar');
    }

    /**
     * Activité, étudiant et stage exclu du contrôle de recoupement. En modification, l'étudiant et le
     * stage viennent de la page (customdata), pas des champs envoyés.
     *
     * @param array $data
     * @return array [int $stageid, int $userid, int $excludeentryid]
     */
    protected function overlap_context(array $data): array {
        $userid = !empty($this->_customdata['entryuserid'])
            ? (int) $this->_customdata['entryuserid'] : (int) ($data['userid'] ?? 0);
        return [(int) $this->_customdata['stageid'], $userid, (int) ($this->_customdata['entryid'] ?? 0)];
    }

    /**
     * Server-side validation : vérifie la cohérence des plages de dates (au moins une, sans
     * chevauchement), empêche la création d'un doublon (même étudiant, même thématique, mêmes
     * dates) et demande confirmation si la période recoupe un autre stage de l'étudiant.
     *
     * @param array $data
     * @param array $files
     * @return array
     */
    public function validation($data, $files) {
        $errors = parent::validation($data, $files);

        // Les dates du stage étant déduites des plages, leur cohérence conditionne le contrôle de
        // doublon ci-dessous, qui s'appuie sur elles.
        $periods = stage_extract_submitted_periods((object) $data);
        // Une plage déjà enregistrée, inchangée, n'est pas refusée pour sa durée (voir
        // stage_validate_periods()).
        $perioderror = stage_validate_periods($periods, false, $this->_customdata['periods'] ?? []);
        if ($perioderror !== null) {
            $errors[stage_period_error_field($data)] = $perioderror;
            return $errors;
        }

        // L'entryid à exclure vient du customdata (connu côté serveur avant même la construction
        // du formulaire, voir register.php), pas du champ caché soumis par le client : pour une
        // édition, c'est ce qui garantit que la saisie ne se compare jamais à elle-même, quel que
        // soit l'aléa d'un champ caché mal réhydraté.
        $duplicate = stage_entry_is_duplicate(
            $this->_customdata['stageid'],
            $data['userid'],
            $data['themeid'],
            min(array_column($periods, 'datestart')),
            max(array_column($periods, 'dateend')),
            $this->_customdata['entryid'] ?? 0,
            // Un stage annulé n'empêche pas d'enregistrer à nouveau le même stage.
            true
        );
        if ($duplicate) {
            $errors['themeid'] = get_string('errorduplicateentry', 'mod_stage');
        } else {
            // Autre stage de l'étudiant sur une période qui recoupe celle-ci : la question est posée.
            $errors += $this->validate_overlap($data);
        }

        return $errors;
    }
}
