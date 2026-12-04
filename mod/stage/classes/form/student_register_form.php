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
 * Formulaire combiné permettant à l'étudiant d'enregistrer lui-même un stage et d'en demander la
 * convention en une seule saisie. Réunit les champs d'enregistrement d'un stage (thématique,
 * structure, dates, durée) et ceux de convention_request_form (langue, gabarit, enseignant
 * référent, coordonnées de l'étudiant, organisme d'accueil, tuteur, modalités, gratification,
 * congés).
 *
 * La check-list des prérequis définie pour chaque thématique y figure également : seuls les
 * éléments de la thématique sélectionnée restent visibles.
 *
 * Également réutilisé en mode édition par student_register.php (customdata 'editing' et
 * 'excludeentryid') pour une saisie déjà existante sans convention (enregistrée par la DEVE, ou
 * demande refusée à corriger) : mêmes champs, mais la saisie existante est mise à jour plutôt que
 * dupliquée.
 *
 * Une période qui recoupe un autre stage de l'étudiant, quels que soient sa thématique et son
 * organisme, n'est acceptée qu'après confirmation qu'il s'agit d'un autre stage (voir
 * overlap_confirmation).
 *
 * @package   mod_stage
 * @copyright 2026 Sébastien Lefebvre
 * @license   http://www.gnu.org/copyleft/gpl.html GNU GPL v3 or later
 */
class student_register_form extends \moodleform {
    use overlap_confirmation;

    /** @var string[] Listes déroulantes obligatoires, dont la valeur doit figurer parmi les options. */
    const SELECT_FIELDS = [
        'themeid', 'studyyear', 'conventionlang', 'conventiontemplateid', 'referentteacherid', 'yearsituation', 'stagetype',
    ];

    /**
     * Defines the form fields.
     */
    public function definition() {
        $mform = $this->_form;
        $themes = $this->_customdata['themes'];
        $templates = $this->_customdata['templates'];
        $referentteachers = $this->_customdata['referentteachers'];
        $stage = $this->_customdata['stage'];

        $mform->addElement('hidden', 'id');
        $mform->setType('id', PARAM_INT);

        // Enregistrement du stage.
        $mform->addElement('header', 'stageheader', get_string('registerstage', 'mod_stage'));
        $mform->setExpanded('stageheader');

        $themeoptions = [];
        foreach ($themes as $theme) {
            $themeoptions[$theme->id] = stage_theme_option_label($theme);
        }
        $mform->addElement('select', 'themeid', get_string('theme', 'mod_stage'), $themeoptions);
        $mform->addRule('themeid', null, 'required', null, 'client');

        // L'étudiant ne peut positionner son stage que sur l'année N (normale), N-1 (dette) ou
        // N+1 (anticipation), par rapport à l'année d'étude courante définie pour ce cours.
        $mform->addElement(
            'select',
            'studyyear',
            get_string('studyyear', 'mod_stage'),
            stage_studyyear_selectable_options($stage)
        );
        $mform->addRule('studyyear', null, 'required', null, 'client');
        $mform->setDefault('studyyear', $stage->currentstudyyear);

        $mform->addElement('text', 'structure', get_string('structure', 'mod_stage'), ['size' => '64']);
        $mform->setType('structure', PARAM_TEXT);
        $mform->addRule('structure', null, 'required', null, 'client');
        $mform->addRule('structure', get_string('maximumchars', '', 255), 'maxlength', 255, 'client');

        $mform->addElement('advcheckbox', 'abroad', get_string('abroad', 'mod_stage'));

        $mform->addElement('text', 'country', get_string('country', 'mod_stage'), ['size' => '32']);
        $mform->setType('country', PARAM_TEXT);
        $mform->addRule('country', get_string('maximumchars', '', 255), 'maxlength', 255, 'client');
        $mform->hideIf('country', 'abroad', 'notchecked');

        $mform->addElement('text', 'declaredduration', get_string('declaredduration', 'mod_stage'));
        $mform->setType('declaredduration', PARAM_INT);
        $mform->addRule('declaredduration', null, 'required', null, 'client');

        // Langue et gabarit de la convention.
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

        // Les plages de dates sont le seul endroit où se saisissent les dates du stage : ses dates
        // de début et de fin en sont déduites (première et dernière date couvertes, voir
        // stage_save_entry_periods()). Des champs de début/fin distincts n'auraient rien pu
        // apporter de plus, et auraient pu les contredire.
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

        // Check-list des prérequis : la thématique se choisissant dans ce même formulaire, les
        // éléments de toutes les thématiques proposées sont ajoutés, et seuls ceux de la
        // thématique sélectionnée restent visibles (voir stage_add_checklist_fields()).
        stage_add_checklist_fields($mform, $this->_customdata['checklistsbytheme'], 'themeid');
        // Questionnaire de demande de chaque thématique, affiché selon la thématique choisie.
        stage_add_request_question_fields($mform, $this->_customdata['requestquestionsbytheme'] ?? [], 'themeid');

        $submitlabel = !empty($this->_customdata['editing'])
            ? get_string('requestconvention', 'mod_stage') : get_string('registerstageandconvention', 'mod_stage');
        // Longueurs de la table : une valeur trop longue est signalée ici plutôt que de faire
        // échouer l'enregistrement de la demande (voir \mod_stage\local\convention_detail).
        \mod_stage\local\convention_detail::add_maxlength_rules($mform);

        $this->add_action_buttons(true, $submitlabel);
    }

    /**
     * Activité, étudiant et stage exclu du contrôle de recoupement : ceux de la page, jamais ceux
     * envoyés par le navigateur.
     *
     * @param array $data
     * @return array [int $stageid, int $userid, int $excludeentryid]
     */
    protected function overlap_context(array $data): array {
        return [
            (int) $this->_customdata['stageid'],
            (int) $this->_customdata['userid'],
            (int) ($this->_customdata['excludeentryid'] ?? 0),
        ];
    }

    /**
     * Validation serveur : vérifie que chaque liste déroulante a une valeur parmi ses options et
     * la cohérence des plages de dates, refuse un doublon (même thématique et mêmes dates pour
     * l'étudiant connecté) et vérifie que le gabarit sélectionné est dans la langue choisie.
     *
     * @param array $data
     * @param array $files
     * @return array
     */
    public function validation($data, $files) {
        $errors = parent::validation($data, $files);
        // Un numéro confirmé comme mobile doit en avoir la forme (signature électronique).
        $errors += stage_validate_phone_mobile_flags($data, !empty($data['abroad']));

        // Une valeur hors liste (formulaire falsifié) disparaît des données exportées : elle est
        // signalée sur son champ plutôt que de faire échouer l'enregistrement. Sans thématique
        // valide, ni le contrôle de doublon ni la check-list n'ont d'objet.
        $errors += stage_validate_select_fields($this->_form, $data, self::SELECT_FIELDS);
        if (isset($errors['themeid'])) {
            return $errors;
        }

        // Les dates du stage étant déduites des plages, leur cohérence conditionne tout le reste :
        // le contrôle de doublon ci-dessous s'appuie sur elles.
        $periods = stage_extract_submitted_periods((object) $data);
        // L'étudiant enregistre ici son stage et demande sa convention dans la foulée : une
        // convention ne pouvant pas couvrir un stage déjà commencé, les dates passées sont
        // refusées (contrairement aux formulaires de la DEVE, voir stage_validate_periods()).
        $perioderror = stage_validate_periods($periods, true);
        if ($perioderror !== null) {
            $errors[stage_period_error_field($data)] = $perioderror;
            return $errors;
        }

        $duplicate = stage_entry_is_duplicate(
            $this->_customdata['stageid'],
            $this->_customdata['userid'],
            $data['themeid'],
            min(array_column($periods, 'datestart')),
            max(array_column($periods, 'dateend')),
            $this->_customdata['excludeentryid'] ?? 0,
            // Un stage annulé n'empêche pas de saisir à nouveau le même stage.
            true
        );
        if ($duplicate) {
            $errors['themeid'] = get_string('errorduplicateentry', 'mod_stage');
        } else {
            // Autre stage de l'étudiant sur une période qui recoupe celle-ci : la question est posée.
            $errors += $this->validate_overlap($data);
        }

        if (!isset($errors['conventionlang']) && !isset($errors['conventiontemplateid'])) {
            $templates = $this->_customdata['templates'];
            $template = $templates[$data['conventiontemplateid']] ?? null;
            if (!$template || $template->lang !== $data['conventionlang']) {
                $errors['conventiontemplateid'] = get_string('conventiontemplatelangmismatch', 'mod_stage');
            }
        }

        // Seule la check-list de la thématique retenue est contrôlée : les champs des autres
        // thématiques sont bien transmis par le navigateur, mais masqués et sans objet ici.
        $errors += stage_validate_checklist(
            $data,
            $this->_customdata['checklistsbytheme'][(int) $data['themeid']] ?? []
        );
        $errors += stage_validate_siret_field($data);
        // Thématique à organismes proposés : hors de l'affectation de l'étudiant, la demande n'est
        // admise que si la thématique l'autorise, et le SIRET y est obligatoire en France.
        $errors += stage_placement_request_errors(
            $this->_customdata['themes'][(int) $data['themeid']] ?? null,
            $data,
            $this->_customdata['assignment'] ?? null,
            (int) ($this->_customdata['existingthemeid'] ?? 0) === (int) $data['themeid'],
            (int) ($this->_customdata['userid'] ?? 0)
        );
        // Même chose pour le questionnaire de demande : seul celui de la thématique retenue compte.
        $errors += stage_validate_request_answers(
            $data,
            (int) $data['themeid'],
            $this->_customdata['requestquestionsbytheme'][(int) $data['themeid']] ?? []
        );

        return $errors;
    }
}
