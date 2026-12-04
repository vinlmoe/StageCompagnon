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

/**
 * Question de recoupement des formulaires d'enregistrement d'un stage (étudiant et DEVE) : quand la
 * période saisie recoupe celle d'un autre stage non annulé de l'étudiant, quels que soient sa
 * thématique et son organisme, le formulaire demande s'il s'agit d'un autre stage et n'est accepté
 * qu'une fois la case de confirmation cochée.
 *
 * La question et sa case ne sont ajoutées qu'à l'envoi, et seulement s'il y a recoupement
 * (definition_after_data()). Un jeton caché désigne les stages recoupés présentés (voir
 * stage_overlap_token()) : la page recontrôle sous le verrou de l'activité, et repose la question
 * (reask_overlap()) si un stage recoupant est apparu entre-temps.
 *
 * Le formulaire qui l'utilise fournit overlap_context() (activité, étudiant, stage exclu).
 *
 * @package   mod_stage
 * @copyright 2026 Sébastien Lefebvre
 * @license   http://www.gnu.org/copyleft/gpl.html GNU GPL v3 or later
 */
trait overlap_confirmation {
    /** @var array|null Stages recoupés par la période envoyée (null : pas encore calculé). */
    protected $overlapentries = null;

    /** @var bool La question doit être (re)posée : jeton absent ou ne désignant plus les mêmes stages. */
    protected $overlapreask = false;

    /**
     * Activité, étudiant et stage à exclure (modification), d'après le formulaire envoyé.
     *
     * @param array $data Valeurs envoyées.
     * @return array [int $stageid, int $userid, int $excludeentryid]
     */
    abstract protected function overlap_context(array $data): array;

    /**
     * Stages recoupés par la période des plages envoyées.
     *
     * @param array $data Valeurs envoyées.
     * @return array id => stage_entry
     */
    protected function overlap_entries(array $data): array {
        [$stageid, $userid, $excludeentryid] = $this->overlap_context($data);
        $periods = stage_extract_submitted_periods((object) $data);
        if (!$userid || !$periods || stage_validate_periods($periods) !== null) {
            return [];
        }
        $datestart = min(array_column($periods, 'datestart'));
        $dateend = max(array_column($periods, 'dateend'));
        // Formulaires de convention : la question a déjà reçu sa réponse à l'enregistrement du
        // stage, elle n'est reposée que si la période change.
        $known = $this->_customdata['overlapknownperiod'] ?? null;
        if ($known && (int) $known[0] === (int) $datestart && (int) $known[1] === (int) $dateend) {
            return [];
        }
        return stage_find_overlapping_entries($stageid, $userid, $datestart, $dateend, $excludeentryid);
    }

    /**
     * À l'envoi, ajoute la question si la période recoupe un autre stage.
     *
     * @return void
     */
    public function definition_after_data() {
        parent::definition_after_data();
        if (!$this->is_submitted()) {
            return;
        }
        $this->overlapentries = $this->overlap_entries((array) $this->_form->exportValues());
        if ($this->overlapentries) {
            $this->show_overlap_question($this->overlapentries);
        }
    }

    /**
     * Ajoute (ou met à jour) la question, sa case et le jeton des stages présentés. Si le jeton
     * envoyé ne désigne pas ces stages, la case est décochée et la question doit être confirmée.
     *
     * @param array $entries Stages recoupés.
     * @return void
     */
    protected function show_overlap_question(array $entries): void {
        $mform = $this->_form;
        [$stageid] = $this->overlap_context((array) $mform->exportValues());
        $question = s(stage_overlap_question($entries, stage_get_themes($stageid)));
        $token = stage_overlap_token($entries);
        if (!$mform->elementExists('overlapconfirm')) {
            $before = $mform->elementExists('buttonar') ? 'buttonar' : null;
            // Une variable par élément : insertElementBefore() garde une référence à la variable
            // reçue, qu'une boucle réutiliserait pour l'élément suivant.
            $questionelement = $mform->createElement(
                'static',
                'overlapquestion',
                '',
                \html_writer::div($question, 'alert alert-warning mb-0')
            );
            $confirmelement = $mform->createElement('advcheckbox', 'overlapconfirm', '', get_string('overlapconfirm', 'mod_stage'));
            $tokenelement = $mform->createElement('hidden', 'overlaptoken', '');
            if ($before) {
                $mform->insertElementBefore($questionelement, $before);
                $mform->insertElementBefore($confirmelement, $before);
                $mform->insertElementBefore($tokenelement, $before);
            } else {
                $mform->addElement($questionelement);
                $mform->addElement($confirmelement);
                $mform->addElement($tokenelement);
            }
            $mform->setType('overlaptoken', PARAM_ALPHANUM);
        } else {
            $mform->getElement('overlapquestion')->setText(\html_writer::div($question, 'alert alert-warning mb-0'));
        }
        $submitted = (string) $mform->getSubmitValue('overlaptoken');
        // Question nouvelle ou changée : une case cochée avant ne la confirme pas. Sinon, la case
        // garde la valeur envoyée (l'élément, ajouté après la lecture de l'envoi, ne la reprend pas
        // de lui-même).
        $this->overlapreask = !hash_equals($token, $submitted);
        $mform->getElement('overlapconfirm')->setValue(
            !$this->overlapreask && !empty($mform->getSubmitValue('overlapconfirm')) ? 1 : 0
        );
        $mform->getElement('overlaptoken')->setValue($token);
    }

    /**
     * Erreur de validation si la période recoupe un autre stage sans confirmation.
     *
     * @param array $data Valeurs validées.
     * @return array Champ => message.
     */
    protected function validate_overlap(array $data): array {
        $entries = $this->overlapentries ?? $this->overlap_entries($data);
        if (!$entries || (!$this->overlapreask && !empty($data['overlapconfirm']))) {
            return [];
        }
        return ['overlapconfirm' => get_string('overlapconfirmrequired', 'mod_stage')];
    }

    /**
     * Vrai si l'enregistrement peut avoir lieu, d'après les stages recoupés relus sous le verrou de
     * l'activité, la case et le jeton envoyés.
     *
     * @param \stdClass $data Données du formulaire (get_data()).
     * @param array $entries Stages recoupés à cet instant.
     * @return bool
     */
    public function overlap_confirmed(\stdClass $data, array $entries): bool {
        return stage_overlap_confirmed($entries, !empty($data->overlapconfirm), $data->overlaptoken ?? '');
    }

    /**
     * Repose la question après un recontrôle sous le verrou : un stage recoupant est apparu depuis
     * la validation du formulaire. Le formulaire est ensuite réaffiché avec les valeurs saisies.
     *
     * @param array $entries Stages recoupés à cet instant.
     * @return void
     */
    public function reask_overlap(array $entries): void {
        $this->show_overlap_question($entries);
        $this->_form->getElement('overlapconfirm')->setValue(0);
        $this->_form->setElementError('overlapconfirm', get_string('overlapchanged', 'mod_stage'));
    }
}
