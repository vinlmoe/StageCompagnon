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
 * Formulaire unique de paramétrage des conventions (DEVE) : paramètres généraux, informations de
 * l'établissement et logos, enregistrés en une fois (voir convention_templates.php). Les gabarits
 * sont listés sur la même page mais s'éditent un par un (convention_template.php).
 *
 * @package   mod_stage
 * @copyright 2026 Sébastien Lefebvre
 * @license   http://www.gnu.org/copyleft/gpl.html GNU GPL v3 or later
 */
class conventions_admin_form extends \moodleform {
    /**
     * Options du gestionnaire de fichiers d'un logo (un seul PNG).
     *
     * @return array
     */
    public static function logo_file_options(): array {
        return ['subdirs' => 0, 'maxfiles' => 1, 'maxbytes' => 2 * 1024 * 1024, 'accepted_types' => ['.png']];
    }

    /**
     * Defines the form fields.
     */
    public function definition() {
        $mform = $this->_form;

        $mform->addElement('hidden', 'id');
        $mform->setType('id', PARAM_INT);

        // Paramètres généraux.
        $mform->addElement('header', 'settingshdr', get_string('generalsettings', 'mod_stage'));
        $mform->setExpanded('settingshdr', true);
        $mform->addElement(
            'advcheckbox',
            'conventionrequireteachervalidation',
            get_string('conventionrequireteachervalidation', 'mod_stage')
        );
        $mform->addHelpButton('conventionrequireteachervalidation', 'conventionrequireteachervalidation', 'mod_stage');
        $mform->addElement(
            'select',
            'conventionvalidator',
            get_string('conventionvalidator', 'mod_stage'),
            stage_convention_validator_options()
        );
        $mform->addHelpButton('conventionvalidator', 'conventionvalidator', 'mod_stage');
        $mform->hideIf('conventionvalidator', 'conventionrequireteachervalidation', 'notchecked');
        // Signature électronique : proposée seulement si l'administrateur du site l'a paramétrée.
        if (\mod_stage\local\signvet\manager::is_configured()) {
            $mform->addElement('select', 'conventionsignmode', get_string('conventionsignmode', 'mod_stage'), [
                STAGE_CONVENTION_SIGNMODE_PAPER => get_string('conventionsignmode_paper', 'mod_stage'),
                STAGE_CONVENTION_SIGNMODE_SIGNVET => get_string('conventionsignmode_signvet', 'mod_stage'),
            ]);
            $mform->addHelpButton('conventionsignmode', 'conventionsignmode', 'mod_stage');
        }

        // Établissement d'enseignement.
        $mform->addElement('header', 'establishmenthdr', get_string('conventionestablishment', 'mod_stage'));
        $mform->setExpanded('establishmenthdr', true);
        $mform->addElement('static', 'establishmentintro', '', get_string('conventionestablishment_help', 'mod_stage'));
        foreach (
            ['name', 'address', 'representative', 'representativetitle', 'phone', 'email', 'signatory'] as $field
        ) {
            $mform->addElement(
                'text',
                'establishment' . $field,
                get_string('conventionestablishment' . $field, 'mod_stage'),
                ['size' => '64']
            );
            $mform->setType('establishment' . $field, PARAM_TEXT);
            // Longueur des colonnes (téléphone : 64 caractères) : au-delà, l'écriture échouait.
            $maxlength = $field === 'phone' ? 64 : 255;
            $mform->addRule(
                'establishment' . $field,
                get_string('maximumchars', '', $maxlength),
                'maxlength',
                $maxlength,
                'client'
            );
        }
        $mform->addHelpButton('establishmentsignatory', 'conventionestablishmentsignatory', 'mod_stage');
        $mform->addElement(
            'text',
            'establishmentsignatoryemail',
            get_string('conventionestablishmentsignatoryemail', 'mod_stage'),
            ['size' => '64']
        );
        $mform->setType('establishmentsignatoryemail', PARAM_RAW_TRIMMED);
        $mform->addRule('establishmentsignatoryemail', get_string('maximumchars', '', 255), 'maxlength', 255, 'client');
        $mform->addHelpButton('establishmentsignatoryemail', 'conventionestablishmentsignatoryemail', 'mod_stage');

        // Logos.
        $mform->addElement('header', 'logoshdr', get_string('conventionlogos', 'mod_stage'));
        $mform->setExpanded('logoshdr', true);
        $mform->addElement('static', 'logosintro', '', get_string('conventionlogos_help', 'mod_stage'));
        foreach (['logoleft', 'logoright'] as $logo) {
            $mform->addElement(
                'filemanager',
                $logo,
                get_string('convention' . $logo, 'mod_stage'),
                null,
                self::logo_file_options()
            );
        }

        $this->add_action_buttons(false, get_string('savechanges'));
    }

    /**
     * Le courriel du signataire de l'établissement doit être valide, et il est exigé, avec son nom,
     * dès que les conventions sont signées par Sign.vet.
     *
     * Les logos doivent être de vraies images PNG : le type n'est contrôlé à l'envoi que sur
     * l'extension, et une image d'un autre format renommée faisait échouer la génération des
     * conventions.
     *
     * @param array $data
     * @param array $files
     * @return array
     */
    public function validation($data, $files) {
        global $USER;

        $errors = parent::validation($data, $files);
        $signatoryemail = trim((string) ($data['establishmentsignatoryemail'] ?? ''));
        if ($signatoryemail !== '' && !validate_email($signatoryemail)) {
            $errors['establishmentsignatoryemail'] = get_string('invalidemail');
        }
        // La signature électronique sollicite le signataire de l'établissement par courriel.
        if (
            (int) ($data['conventionsignmode'] ?? STAGE_CONVENTION_SIGNMODE_PAPER) === STAGE_CONVENTION_SIGNMODE_SIGNVET
            && ($signatoryemail === '' || trim((string) ($data['establishmentsignatory'] ?? '')) === '')
        ) {
            $errors['conventionsignmode'] = get_string('conventionsignmodemissingsignatory', 'mod_stage');
        }
        $usercontext = \context_user::instance($USER->id);
        $fs = get_file_storage();
        foreach (['logoleft', 'logoright'] as $logo) {
            foreach ($fs->get_area_files($usercontext->id, 'user', 'draft', (int) ($data[$logo] ?? 0), 'id', false) as $file) {
                if (!stage_convention_logo_valid($file)) {
                    $errors[$logo] = get_string('conventionlogoinvalid', 'mod_stage');
                }
            }
        }
        return $errors;
    }
}
