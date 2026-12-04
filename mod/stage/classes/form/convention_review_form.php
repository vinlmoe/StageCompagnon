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
 * Formulaire de revue d'une demande de convention soumise par l'étudiant, utilisé par la DEVE
 * (convention_review.php) et par l'enseignant référent (convention_teacher_validate.php) : reprend
 * les champs de convention_request_form, éditables, et propose deux actions : valider ou refuser
 * avec un commentaire obligatoire renvoyé à l'étudiant.
 *
 * Les champs obligatoires ne le sont qu'en cas de validation. Le contrôle est fait dans
 * validation(), formslib ne permettant pas de conditionner une règle client au bouton cliqué.
 *
 * @package   mod_stage
 * @copyright 2026 Sébastien Lefebvre
 * @license   http://www.gnu.org/copyleft/gpl.html GNU GPL v3 or later
 */
class convention_review_form extends \moodleform {
    use overlap_confirmation;

    /** Champs requis uniquement en cas de validation (voir validation()). */
    const REQUIRED_FIELDS = [
        'referentteacherid', 'studentbirthdate', 'studentaddress', 'studentphone',
        'hostaddress', 'hostrepresentative', 'hostrepresentativetitle', 'hostservice', 'hostphone',
        'hostemail', 'tutorname', 'tutorfunction', 'tutorphone', 'tutoremail',
        'gratificationamount',
    ];

    /**
     * Defines the form fields.
     */
    public function definition() {
        $mform = $this->_form;
        $referentteachers = $this->_customdata['referentteachers'];

        $mform->addElement('hidden', 'id');
        $mform->setType('id', PARAM_INT);
        $mform->addElement('hidden', 'entryid');
        $mform->setType('entryid', PARAM_INT);

        // Le responsable de thématique qui valide sans être référent ne voit ni ne modifie les
        // coordonnées personnelles de l'étudiant, ni le choix du référent (voir entrydetail.php).
        $hidestudent = !empty($this->_customdata['hidestudentdetails']);
        if (!$hidestudent) {
            $referentoptions = [];
            foreach ($referentteachers as $teacher) {
                $referentoptions[$teacher->id] = fullname($teacher);
            }
            $mform->addElement(
                'select',
                'referentteacherid',
                get_string('conventionreferentteacher', 'mod_stage'),
                $referentoptions
            );
        }

        $mform->addElement(
            'select',
            'yearsituation',
            get_string('conventionyearsituation', 'mod_stage'),
            stage_convention_yearsituation_options()
        );
        $mform->addElement(
            'select',
            'stagetype',
            get_string('conventionstagetype', 'mod_stage'),
            stage_convention_stagetype_options()
        );

        // Plages de dates du stage (plusieurs plages non contiguës possibles), consultables et
        // modifiables ici par la DEVE et l'enseignant référent (voir stage_add_period_fields()).
        stage_add_period_fields($this, $mform, count($this->_customdata['periods'] ?? []));

        if (!$hidestudent) {
            $mform->addElement('header', 'studentheader', get_string('conventionstudent', 'mod_stage'));
            $mform->setExpanded('studentheader');
            $mform->addElement('date_selector', 'studentbirthdate', get_string('conventionbirthdate', 'mod_stage'));
            $mform->addElement(
                'text',
                'studentaddress',
                get_string('conventionstudentaddress', 'mod_stage'),
                ['size' => '64']
            );
            $mform->setType('studentaddress', PARAM_TEXT);
            $mform->addElement('text', 'studentphone', get_string('conventionstudentphone', 'mod_stage'));
            $mform->setType('studentphone', PARAM_TEXT);
            stage_add_phone_mobile_field($mform, 'studentphone', !empty($this->_customdata['signvet']));
        }

        $mform->addElement('header', 'hostheader', get_string('conventionhoststructure', 'mod_stage'));
        $mform->setExpanded('hostheader');
        $mform->addElement('text', 'hostaddress', get_string('conventionhostaddress', 'mod_stage'), ['size' => '64']);
        $mform->setType('hostaddress', PARAM_TEXT);
        $mform->addElement(
            'text',
            'hostrepresentative',
            get_string('conventionhostrepresentative', 'mod_stage'),
            ['size' => '64']
        );
        $mform->setType('hostrepresentative', PARAM_TEXT);
        $mform->addElement(
            'text',
            'hostrepresentativetitle',
            get_string('conventionhostrepresentativetitle', 'mod_stage'),
            ['size' => '64']
        );
        $mform->setType('hostrepresentativetitle', PARAM_TEXT);
        $mform->addElement('text', 'hostservice', get_string('conventionhostservice', 'mod_stage'), ['size' => '64']);
        $mform->setType('hostservice', PARAM_TEXT);
        $mform->addElement('text', 'hostphone', get_string('conventionhostphone', 'mod_stage'));
        $mform->setType('hostphone', PARAM_TEXT);
        stage_add_phone_mobile_field($mform, 'hostphone', !empty($this->_customdata['signvet']));
        $mform->addElement('text', 'hostemail', get_string('conventionhostemail', 'mod_stage'), ['size' => '64']);
        $mform->setType('hostemail', PARAM_TEXT);
        stage_add_siret_field($mform);
        $mform->addElement('text', 'hostlocation', get_string('conventionhostlocation', 'mod_stage'), ['size' => '64']);
        $mform->setType('hostlocation', PARAM_TEXT);
        $mform->addHelpButton('hostlocation', 'conventionhostlocation', 'mod_stage');

        $mform->addElement('header', 'tutorheader', get_string('conventiontutor', 'mod_stage'));
        $mform->setExpanded('tutorheader');
        $mform->addElement('text', 'tutorname', get_string('conventiontutorname', 'mod_stage'), ['size' => '64']);
        $mform->setType('tutorname', PARAM_TEXT);
        $mform->addElement('text', 'tutorfunction', get_string('conventiontutorfunction', 'mod_stage'), ['size' => '64']);
        $mform->setType('tutorfunction', PARAM_TEXT);
        $mform->addElement('text', 'tutorphone', get_string('conventiontutorphone', 'mod_stage'));
        $mform->setType('tutorphone', PARAM_TEXT);
        stage_add_phone_mobile_field($mform, 'tutorphone', !empty($this->_customdata['signvet']));
        $mform->addElement('text', 'tutoremail', get_string('conventiontutoremail', 'mod_stage'), ['size' => '64']);
        $mform->setType('tutoremail', PARAM_TEXT);
        // L'invitation à évaluer le stage part à cette adresse : une adresse invalide ne serait
        // découverte qu'à l'envoi, sans que personne n'en soit averti.
        $mform->addRule('tutoremail', get_string('invalidemail'), 'email', null, 'client');

        $mform->addElement('header', 'modalitiesheader', get_string('conventionmodalities', 'mod_stage'));
        $mform->setExpanded('modalitiesheader');
        $mform->addElement('advcheckbox', 'nightpresence', get_string('conventionnightpresence', 'mod_stage'));
        $mform->addElement('advcheckbox', 'sundaypresence', get_string('conventionsundaypresence', 'mod_stage'));
        $mform->addElement('advcheckbox', 'holidaypresence', get_string('conventionholidaypresence', 'mod_stage'));
        $mform->addElement('advcheckbox', 'homebased', get_string('conventionhomebased', 'mod_stage'));
        $mform->addElement('text', 'othermodality', get_string('conventionothermodality', 'mod_stage'), ['size' => '64']);
        $mform->setType('othermodality', PARAM_TEXT);

        $mform->addElement('text', 'gratificationamount', get_string('conventiongratification', 'mod_stage'));
        $mform->setType('gratificationamount', PARAM_TEXT);

        // Case propre à l'enseignant référent (convention_teacher_validate.php) : la DEVE, qui
        // réutilise ce même formulaire, ne la voit pas ici, mais voit son résultat combiné à celui
        // de l'étudiant plus bas (voir 'paperrequestedinfo' et le champ 'withsignatures').
        if (!empty($this->_customdata['showpaperrequest'])) {
            // Activité qui signe par Sign.vet : le libellé et l'aide disent que la signature en ligne est
            // la règle, et le papier l'exception à demander ici.
            $paperkey = !empty($this->_customdata['signvet']) ? 'conventionpaperrequestsignvet' : 'conventionpaperrequest';
            $mform->addElement('advcheckbox', 'paperrequestedbyteacher', get_string($paperkey, 'mod_stage'));
            $mform->addHelpButton('paperrequestedbyteacher', $paperkey, 'mod_stage');
        }

        $mform->addElement('header', 'leaveheader', get_string('conventionleave', 'mod_stage'));
        $mform->setExpanded('leaveheader');
        $mform->addElement('advcheckbox', 'hasleave', get_string('conventionhasleave', 'mod_stage'));
        $mform->addElement('text', 'leavedays', get_string('conventionleavedays', 'mod_stage'));
        $mform->setType('leavedays', PARAM_INT);
        $mform->hideIf('leavedays', 'hasleave', 'notchecked');
        $mform->addElement(
            'textarea',
            'leavemodalities',
            get_string('conventionleavemodalities', 'mod_stage'),
            ['rows' => 3, 'cols' => 60]
        );
        $mform->setType('leavemodalities', PARAM_TEXT);
        $mform->hideIf('leavemodalities', 'hasleave', 'notchecked');

        // Option de génération, proposée uniquement à la DEVE (convention_review.php), dont la
        // validation télécharge immédiatement le PDF : l'enseignant référent, lui, ne fait que
        // transmettre la demande, sans rien générer. La case est précochée si l'étudiant et/ou
        // l'enseignant référent a demandé une convention papier (voir 'paperrequestedinfo',
        // renseigné par le contrôleur à partir de leurs cases respectives), avec un rappel
        // au-dessus pour que la DEVE sache pourquoi sans avoir à rouvrir les demandes précédentes.
        if (!empty($this->_customdata['withsignatureoption'])) {
            $mform->addElement('header', 'generationheader', get_string('generateconvention', 'mod_stage'));
            $mform->setExpanded('generationheader');
            if (!empty($this->_customdata['paperrequestedinfo'])) {
                $mform->addElement('static', 'paperrequestedinfo', '', $this->_customdata['paperrequestedinfo']);
            }
            // Activité qui signe par Sign.vet : pas de case, le circuit se choisit par le bouton
            // de validation (voir plus bas), dont le libellé dit ce qui part et vers qui.
            if (!empty($this->_customdata['signvet'])) {
                $mform->addElement(
                    'static',
                    'signvetchoiceinfo',
                    '',
                    \html_writer::div(get_string('signvetchoiceinfo', 'mod_stage'), 'alert alert-info')
                );
            } else {
                $mform->addElement('advcheckbox', 'withsignatures', get_string('includesignatureblock', 'mod_stage'));
            }
        }

        $mform->addElement('header', 'rejectheader', get_string('conventionrejectcomment', 'mod_stage'));
        $mform->setExpanded('rejectheader');
        $mform->addElement(
            'textarea',
            'rejectcomment',
            get_string('conventionrejectcomment', 'mod_stage'),
            ['rows' => 3, 'cols' => 60]
        );
        $mform->setType('rejectcomment', PARAM_TEXT);

        // Longueurs de la table : une valeur trop longue est signalée ici plutôt que de faire
        // échouer l'enregistrement de la demande (voir \mod_stage\local\convention_detail).
        \mod_stage\local\convention_detail::add_maxlength_rules($mform);

        $buttonarray = [];
        if (!empty($this->_customdata['withsignatureoption']) && !empty($this->_customdata['signvet'])) {
            // Deux validations distinctes plutôt qu'une case à cocher : envoyer la convention aux
            // signataires est un acte tourné vers l'extérieur, qui ne doit pas dépendre d'une case
            // laissée décochée par défaut.
            $buttonarray[] = $mform->createElement(
                'submit',
                'validateconvention',
                get_string('signvetvalidatesend', 'mod_stage')
            );
            $buttonarray[] = $mform->createElement(
                'submit',
                'validateconventionpaper',
                get_string('signvetvalidatepaper', 'mod_stage')
            );
        } else {
            $buttonarray[] = $mform->createElement(
                'submit',
                'validateconvention',
                get_string('validateconvention', 'mod_stage')
            );
        }
        $buttonarray[] = $mform->createElement('submit', 'rejectconvention', get_string('rejectconvention', 'mod_stage'));
        $buttonarray[] = $mform->createElement('cancel');
        $mform->addGroup($buttonarray, 'buttonar', '', [' '], false);
        $mform->closeHeaderBefore('buttonar');
    }

    /**
     * Activité, étudiant et stage exclu du contrôle de recoupement, donnés par la page.
     *
     * @param array $data
     * @return array [int $stageid, int $userid, int $excludeentryid]
     */
    protected function overlap_context(array $data): array {
        return [
            (int) ($this->_customdata['stageid'] ?? 0),
            (int) ($this->_customdata['entryuserid'] ?? 0),
            (int) ($this->_customdata['entryid'] ?? 0),
        ];
    }

    /**
     * Validation serveur : les champs de la convention ne sont exigés qu'à la validation, un
     * refus restant possible sur une saisie incomplète. Le refus exige en revanche un motif.
     *
     * @param array $data
     * @param array $files
     * @return array
     */
    public function validation($data, $files) {
        $errors = parent::validation($data, $files);
        // Un numéro confirmé comme mobile doit en avoir la forme (signature électronique).
        $errors += stage_validate_phone_mobile_flags($data, !empty($this->_customdata['abroad']));
        // Un SIRET invalide n'est enregistré par aucune action, refus compris.
        $errors += stage_validate_siret_field($data);

        if (!empty($data['validateconvention']) || !empty($data['validateconventionpaper'])) {
            // Dates corrigées à la relecture : la question de recoupement est posée comme à
            // l'enregistrement du stage. Un refus n'a pas à y répondre.
            $errors += $this->validate_overlap($data);
            // Les plages de dates conditionnent les dates du stage et sa convention : elles sont
            // vérifiées à la validation, au même titre que les champs obligatoires, mais pas au
            // refus, qui doit rester possible sur une saisie incohérente.
            $perioderror = stage_validate_periods(
                stage_extract_submitted_periods((object) $data),
                false,
                $this->_customdata['periods'] ?? []
            );
            if ($perioderror !== null) {
                $errors[stage_period_error_field($data)] = $perioderror;
            }
            foreach (self::REQUIRED_FIELDS as $field) {
                // Champ absent du formulaire (masqué au responsable de thématique) : il garde sa
                // valeur enregistrée, contrôlée par ceux qui le voient.
                if (!array_key_exists($field, $data)) {
                    continue;
                }
                if ($data[$field] === '' || $data[$field] === null) {
                    $errors[$field] = get_string('required');
                }
            }
        } else if (!empty($data['rejectconvention'])) {
            if (trim((string) $data['rejectcomment']) === '') {
                $errors['rejectcomment'] = get_string('required');
            }
        }

        return $errors;
    }
}
