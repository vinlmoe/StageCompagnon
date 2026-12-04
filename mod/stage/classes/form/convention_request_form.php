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
 * Formulaire de demande de convention de stage par l'étudiant : langue et gabarit, ainsi que
 * toutes les informations de la page 1 de la convention que la DEVE ne connaît pas déjà
 * (coordonnées de l'étudiant, organisme d'accueil, tuteur, modalités particulières,
 * gratification, congés), et la check-list des prérequis définie pour la thématique du stage.
 *
 * @package   mod_stage
 * @copyright 2026 Sébastien Lefebvre
 * @license   http://www.gnu.org/copyleft/gpl.html GNU GPL v3 or later
 */
class convention_request_form extends \moodleform {
    use overlap_confirmation;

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

    /** @var string[] Listes déroulantes obligatoires, dont la valeur doit figurer parmi les options. */
    const SELECT_FIELDS = ['conventionlang', 'conventiontemplateid', 'referentteacherid', 'yearsituation', 'stagetype'];

    /**
     * Defines the form fields.
     */
    public function definition() {
        $mform = $this->_form;
        $templates = $this->_customdata['templates'];
        $referentteachers = $this->_customdata['referentteachers'];

        $mform->addElement('hidden', 'id');
        $mform->setType('id', PARAM_INT);
        $mform->addElement('hidden', 'entryid');
        $mform->setType('entryid', PARAM_INT);

        // Langue et gabarit.
        $mform->addElement(
            'select',
            'conventionlang',
            get_string('conventionlang', 'mod_stage'),
            stage_convention_lang_options(),
            ['id' => 'id_conventionlang']
        );
        $mform->setDefault('conventionlang', 'fr');

        $templateoptions = [];
        foreach ($templates as $template) {
            $templateoptions[$template->id] = format_string($template->name)
                . ' (' . stage_convention_lang_label($template->lang) . ')';
        }
        // Sélecteur unique, toutes langues confondues : la cohérence entre le gabarit et la
        // langue choisie est vérifiée par validation() plutôt que par un filtrage JS.
        $mform->addElement(
            'select',
            'conventiontemplateid',
            get_string('conventiontemplatename', 'mod_stage'),
            $templateoptions
        );
        $mform->addRule('conventiontemplateid', null, 'required', null, 'client');

        // Signalée dès la demande, cette case informe la DEVE qu'un exemplaire imprimé (avec cadre
        // de signatures) sera nécessaire, en plus (ou à la place) de la convention signée
        // électroniquement : voir stage_convention_paper_requested_info() pour son report jusqu'à
        // la revue DEVE.
        // Activité qui signe par Sign.vet : le libellé et l'aide disent que la signature en ligne est
        // la règle, et le papier l'exception à demander ici.
        $paperkey = !empty($this->_customdata['signvet']) ? 'conventionpaperrequestsignvet' : 'conventionpaperrequest';
        $mform->addElement('advcheckbox', 'paperrequestedbystudent', get_string($paperkey, 'mod_stage'));
        $mform->addHelpButton('paperrequestedbystudent', $paperkey, 'mod_stage');

        // Un seul enseignant référent par convention, choisi parmi ceux que la DEVE a attribués
        // à l'étudiant. Son courriel est lu sur son compte à la génération et la convention ne
        // demande pas de téléphone pour ce rôle : aucun des deux n'est saisi ici.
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
        $mform->addRule('referentteacherid', null, 'required', null, 'client');

        // Situation de l'étudiant, type de stage.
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

        // Plages de dates du stage (plusieurs plages non contiguës possibles), sur la même page
        // que le reste des informations de convention (voir stage_add_period_fields()).
        stage_add_period_fields($this, $mform, count($this->_customdata['periods'] ?? []));

        // Coordonnées de l'étudiant.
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
        $mform->addRule('studentaddress', null, 'required', null, 'client');
        $mform->addElement('text', 'studentphone', get_string('conventionstudentphone', 'mod_stage'));
        $mform->setType('studentphone', PARAM_TEXT);
        $mform->addRule('studentphone', null, 'required', null, 'client');
        stage_add_phone_mobile_field($mform, 'studentphone', !empty($this->_customdata['signvet']));

        // Organisme d'accueil.
        $mform->addElement('header', 'hostheader', get_string('conventionhoststructure', 'mod_stage'));
        $mform->setExpanded('hostheader');
        $mform->addElement('text', 'hostaddress', get_string('conventionhostaddress', 'mod_stage'), ['size' => '64']);
        $mform->setType('hostaddress', PARAM_TEXT);
        $mform->addRule('hostaddress', null, 'required', null, 'client');
        $mform->addElement(
            'text',
            'hostrepresentative',
            get_string('conventionhostrepresentative', 'mod_stage'),
            ['size' => '64']
        );
        $mform->setType('hostrepresentative', PARAM_TEXT);
        $mform->addRule('hostrepresentative', null, 'required', null, 'client');
        $mform->addElement(
            'text',
            'hostrepresentativetitle',
            get_string('conventionhostrepresentativetitle', 'mod_stage'),
            ['size' => '64']
        );
        $mform->setType('hostrepresentativetitle', PARAM_TEXT);
        $mform->addRule('hostrepresentativetitle', null, 'required', null, 'client');
        $mform->addElement('text', 'hostservice', get_string('conventionhostservice', 'mod_stage'), ['size' => '64']);
        $mform->setType('hostservice', PARAM_TEXT);
        $mform->addRule('hostservice', null, 'required', null, 'client');
        $mform->addElement('text', 'hostphone', get_string('conventionhostphone', 'mod_stage'));
        $mform->setType('hostphone', PARAM_TEXT);
        $mform->addRule('hostphone', null, 'required', null, 'client');
        stage_add_phone_mobile_field($mform, 'hostphone', !empty($this->_customdata['signvet']));
        $mform->addElement('text', 'hostemail', get_string('conventionhostemail', 'mod_stage'), ['size' => '64']);
        $mform->setType('hostemail', PARAM_TEXT);
        $mform->addRule('hostemail', null, 'required', null, 'client');
        stage_add_siret_field($mform);
        $mform->addElement('text', 'hostlocation', get_string('conventionhostlocation', 'mod_stage'), ['size' => '64']);
        $mform->setType('hostlocation', PARAM_TEXT);
        $mform->addHelpButton('hostlocation', 'conventionhostlocation', 'mod_stage');

        // Tuteur / tutrice de stage.
        $mform->addElement('header', 'tutorheader', get_string('conventiontutor', 'mod_stage'));
        $mform->setExpanded('tutorheader');
        $mform->addElement('text', 'tutorname', get_string('conventiontutorname', 'mod_stage'), ['size' => '64']);
        $mform->setType('tutorname', PARAM_TEXT);
        $mform->addRule('tutorname', null, 'required', null, 'client');
        $mform->addElement('text', 'tutorfunction', get_string('conventiontutorfunction', 'mod_stage'), ['size' => '64']);
        $mform->setType('tutorfunction', PARAM_TEXT);
        $mform->addRule('tutorfunction', null, 'required', null, 'client');
        $mform->addElement('text', 'tutorphone', get_string('conventiontutorphone', 'mod_stage'));
        $mform->setType('tutorphone', PARAM_TEXT);
        $mform->addRule('tutorphone', null, 'required', null, 'client');
        stage_add_phone_mobile_field($mform, 'tutorphone', !empty($this->_customdata['signvet']));
        $mform->addElement('text', 'tutoremail', get_string('conventiontutoremail', 'mod_stage'), ['size' => '64']);
        $mform->setType('tutoremail', PARAM_TEXT);
        // L'invitation à évaluer le stage part à cette adresse : une adresse invalide ne serait
        // découverte qu'à l'envoi, sans que personne n'en soit averti.
        $mform->addRule('tutoremail', get_string('invalidemail'), 'email', null, 'client');
        $mform->addRule('tutoremail', null, 'required', null, 'client');

        // Modalités particulières (art. 3.2) : cases à cocher, valeur par défaut (décochée)
        // toujours valide, donc pas de règle "required" ici. "Autre" reste libre : sans objet
        // si aucune modalité particulière ne s'applique.
        $mform->addElement('header', 'modalitiesheader', get_string('conventionmodalities', 'mod_stage'));
        $mform->setExpanded('modalitiesheader');
        $mform->addElement('advcheckbox', 'nightpresence', get_string('conventionnightpresence', 'mod_stage'));
        $mform->addElement('advcheckbox', 'sundaypresence', get_string('conventionsundaypresence', 'mod_stage'));
        $mform->addElement('advcheckbox', 'holidaypresence', get_string('conventionholidaypresence', 'mod_stage'));
        $mform->addElement('advcheckbox', 'homebased', get_string('conventionhomebased', 'mod_stage'));
        $mform->addElement('text', 'othermodality', get_string('conventionothermodality', 'mod_stage'), ['size' => '64']);
        $mform->setType('othermodality', PARAM_TEXT);

        // Gratification (art. 5.13).
        $mform->addElement('text', 'gratificationamount', get_string('conventiongratification', 'mod_stage'));
        $mform->setType('gratificationamount', PARAM_TEXT);
        $mform->addRule('gratificationamount', null, 'required', null, 'client');

        // Congés et autorisations d'absence (art. 10.1) : nombre de jours et modalités
        // obligatoires uniquement si la case "congés prévus" est cochée (voir validation()).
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

        // Check-list des prérequis de la thématique du stage : elle ne figure pas dans la convention
        // elle-même (voir stage_build_convention_pdf()), mais accompagne la demande et reste
        // consultable et corrigeable ensuite par la DEVE et l'enseignant référent.
        stage_add_checklist_fields($mform, [$this->_customdata['themeid'] => $this->_customdata['checklistitems']]);

        // Questionnaire de demande de la thématique : il accompagne la demande, et ceux qui la
        // valident avant la DEVE s'appuient sur lui (voir stage_render_request_answers()).
        $requestquestions = $this->_customdata['requestquestions'] ?? [];
        if ($requestquestions) {
            stage_add_request_question_fields($mform, [$this->_customdata['themeid'] => $requestquestions]);
        }

        // Longueurs de la table : une valeur trop longue est signalée ici plutôt que de faire
        // échouer l'enregistrement de la demande (voir \mod_stage\local\convention_detail).
        \mod_stage\local\convention_detail::add_maxlength_rules($mform);

        $this->add_action_buttons(true, get_string('requestconvention', 'mod_stage'));
    }

    /**
     * Validation serveur : chaque liste déroulante a une valeur parmi ses options, les plages de
     * dates doivent être cohérentes (au moins une, sans chevauchement), et le gabarit sélectionné
     * doit être dans la langue choisie.
     *
     * @param array $data
     * @param array $files
     * @return array
     */
    public function validation($data, $files) {
        $errors = parent::validation($data, $files);
        // Un numéro confirmé comme mobile doit en avoir la forme (signature électronique).
        $errors += stage_validate_phone_mobile_flags($data, !empty($this->_customdata['abroad']));
        // Dates modifiées ici : la question de recoupement est posée comme à l'enregistrement du stage.
        $errors += $this->validate_overlap($data);

        // Une convention ne se demande pas pour un stage déjà commencé : les dates passées sont
        // refusées ici, contrairement aux formulaires de la DEVE (voir stage_validate_periods()).
        $perioderror = stage_validate_periods(stage_extract_submitted_periods((object) $data), true);
        if ($perioderror !== null) {
            $errors[stage_period_error_field($data)] = $perioderror;
        }

        // Une valeur hors liste (formulaire falsifié) disparaît des données exportées : elle est
        // signalée sur son champ plutôt que de faire échouer l'enregistrement de la demande.
        $errors += stage_validate_select_fields($this->_form, $data, self::SELECT_FIELDS);

        if (!isset($errors['conventionlang']) && !isset($errors['conventiontemplateid'])) {
            $templates = $this->_customdata['templates'];
            $template = $templates[$data['conventiontemplateid']] ?? null;
            if (!$template || $template->lang !== $data['conventionlang']) {
                $errors['conventiontemplateid'] = get_string('conventiontemplatelangmismatch', 'mod_stage');
            }
        }

        // Un objectif laissé décoché doit être justifié : c'est la raison d'être du champ libre.
        $errors += stage_validate_checklist($data, $this->_customdata['checklistitems']);
        $errors += stage_validate_siret_field($data);
        // Demande hors des organismes proposés de la thématique : SIRET obligatoire en France (la
        // page ne transmet la thématique que pour une demande déposée par l'étudiant lui-même).
        $placementerrors = stage_placement_request_errors(
            $this->_customdata['placementtheme'] ?? null,
            $data + [
                'abroad' => !empty($this->_customdata['abroad']),
                'country' => (string) ($this->_customdata['country'] ?? ''),
            ],
            null,
            true
        );
        // Le pays du stage ne se saisit pas ici (il appartient à la saisie) : un stage « à l'étranger »
        // sans pays est traité comme un stage en France, et l'erreur est portée par le SIRET.
        if (isset($placementerrors['country'])) {
            $placementerrors = ['siret' => get_string('placementsiretrequired', 'mod_stage')];
        }
        $errors += $placementerrors;
        $errors += stage_validate_request_answers(
            $data,
            $this->_customdata['themeid'],
            $this->_customdata['requestquestions'] ?? []
        );

        return $errors;
    }
}
