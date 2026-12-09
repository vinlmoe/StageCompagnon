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
// along with Moodle.  If not, see <https://www.gnu.org/licenses/>.

namespace mod_stage\local\signvet;

defined('MOODLE_INTERNAL') || die();

global $CFG;
require_once($CFG->dirroot . '/mod/stage/lib.php');
require_once($CFG->dirroot . '/mod/stage/locallib.php');

/**
 * Signature électronique des conventions par Sign.vet.
 *
 * Une convention éditée est envoyée en deux demandes successives, pour que l'établissement signe
 * en dernier quel que soit l'ordre dans lequel le service sollicite les signataires d'une même
 * demande :
 *  - étape 1 : le stagiaire, le maître de stage, le représentant de l'organisme d'accueil et
 *    l'enseignant référent signent le PDF produit par le module ;
 *  - étape 2 : une fois ce PDF signé par tous et rapatrié, il est envoyé au seul signataire de
 *    l'établissement (la DEVE, par délégation de la direction).
 * Le PDF rendu par l'étape 2 devient la convention signée de la saisie ; les fichiers de preuve des
 * deux étapes sont conservés à côté.
 *
 * Chaque demande est une ligne de stage_signvet_request. Sa création chez Sign.vet prend plusieurs
 * appels : l'avancement est enregistré après chacun, et advance() reprend là où le précédent
 * passage s'est arrêté (page, tâche planifiée ou notification du service). Aucun appel au service
 * n'est fait dans une transaction de la base.
 *
 * @package   mod_stage
 * @copyright 2026 Sébastien Lefebvre
 * @license   http://www.gnu.org/copyleft/gpl.html GNU GPL v3 or later
 */
class manager {
    /** @var string Création en cours chez Sign.vet. */
    public const STATE_PENDING = 'pending';
    /** @var string Envoyée aux signataires. */
    public const STATE_SENT = 'sent';
    /** @var string Signée par tous, fichiers rapatriés. */
    public const STATE_COMPLETED = 'completed';
    /** @var string Refusée par un signataire. */
    public const STATE_REFUSED = 'refused';
    /** @var string Expirée chez Sign.vet (30 jours sans signature). */
    public const STATE_EXPIRED = 'expired';
    /** @var string Annulation demandée, à transmettre à Sign.vet. */
    public const STATE_CANCELLING = 'cancelling';
    /** @var string Annulée. */
    public const STATE_CANCELLED = 'cancelled';
    /** @var string Abandonnée après une erreur que de nouvelles tentatives ne lèveraient pas. */
    public const STATE_FAILED = 'failed';

    /** @var int Étape 1 : toutes les parties sauf l'établissement. */
    public const PHASE_PARTIES = 1;
    /** @var int Étape 2 : l'établissement, en dernier. */
    public const PHASE_ESTABLISHMENT = 2;

    /** @var int Nombre de tentatives consécutives avant d'abandonner sur une panne du service. */
    public const MAX_ATTEMPTS = 12;
    /** @var int Délai minimal entre deux relances d'un même signataire (recommandation de Sign.vet). */
    public const RELAUNCH_DELAY = DAYSECS;
    /** @var int Délai entre deux interrogations d'une demande envoyée par la tâche planifiée : une par jour. */
    public const POLL_DELAY = DAYSECS;
    /** @var int Délai entre deux tentatives de la tâche planifiée pour une annulation ou une preuve en échec. */
    public const RETRY_DELAY = 2 * HOURSECS;
    /** @var int Délai minimal entre deux interrogations d'une demande déclenchées par l'affichage du suivi. */
    public const VIEW_DELAY = 10 * MINSECS;
    /** @var string Statut distant d'une demande restaurée en copie : sa référence Sign.vet est celle de l'original. */
    public const REMOTE_COPY = 'COPY';
    /** @var int Taille maximale du PDF acceptée par Sign.vet. */
    public const MAX_DOCUMENT_BYTES = 10 * 1024 * 1024;
    /** @var int Durée pendant laquelle une preuve manquante est redemandée (Sign.vet archive après 30 jours). */
    public const PROOF_RETRY_PERIOD = 30 * DAYSECS;
    /** @var int Nombre de demandes de preuve en échec au bout duquel la DEVE est prévenue (une par RETRY_DELAY). */
    public const PROOF_ALERT_ATTEMPTS = 12;
    /** @var string En-tête portant le secret des notifications envoyées par Sign.vet. */
    public const WEBHOOK_HEADER = 'X-Stage-Signvet-Secret';

    /** @var client|null Client imposé par les tests. */
    private static ?client $client = null;

    /**
     * Impose le client utilisé (tests), ou revient au client réel.
     *
     * @param client|null $client
     * @return void
     */
    public static function set_client(?client $client): void {
        self::$client = $client;
    }

    /**
     * L'option est-elle activée et paramétrée au niveau du site ?
     *
     * @return bool
     */
    public static function is_configured(): bool {
        $config = get_config('mod_stage');
        return !empty($config->signvetenabled)
            && trim((string) ($config->signvetshortcut ?? '')) !== ''
            && trim((string) ($config->signvettoken ?? '')) !== '';
    }

    /**
     * Le site a-t-il de quoi appeler Sign.vet (raccourci et jeton), que l'option soit encore activée
     * ou non ? Suffit pour suivre, rapatrier ou annuler les demandes déjà parties : désactiver
     * l'option arrête les nouveaux envois, pas le suivi des signatures en cours.
     *
     * @return bool
     */
    public static function has_credentials(): bool {
        $config = get_config('mod_stage');
        return trim((string) ($config->signvetshortcut ?? '')) !== '' && trim((string) ($config->signvettoken ?? '')) !== '';
    }

    /**
     * L'activité fait-elle signer ses conventions par Sign.vet ?
     *
     * @param \stdClass $stage Activité.
     * @return bool
     */
    public static function is_enabled_for(\stdClass $stage): bool {
        return self::is_configured() && (int) ($stage->conventionsignmode ?? 0) === STAGE_CONVENTION_SIGNMODE_SIGNVET;
    }

    /**
     * Le site sollicite-t-il l'établissement en même temps que les autres parties, dans une seule
     * demande, plutôt qu'en dernier ? Ne vaut que pour les nouveaux envois : une demande déjà partie
     * garde le circuit avec lequel elle a été créée (voir includes_establishment()).
     *
     * @return bool
     */
    public static function is_simultaneous(): bool {
        return !empty(get_config('mod_stage', 'signvetsimultaneous'));
    }

    /**
     * La demande sollicite-t-elle l'établissement ? Vrai pour une étape 2, et pour une demande
     * envoyée à toutes les parties à la fois : sa signature par tous vaut alors convention signée.
     *
     * @param \stdClass $request
     * @return bool
     */
    public static function includes_establishment(\stdClass $request): bool {
        if ((int) $request->phase === self::PHASE_ESTABLISHMENT) {
            return true;
        }
        foreach (self::recipients($request) as $recipient) {
            if (in_array('establishment', $recipient['roles'] ?? [], true)) {
                return true;
            }
        }
        return false;
    }

    /**
     * Signataires d'un nouvel envoi à toutes les parties : ceux de l'étape 1, auxquels s'ajoute
     * l'établissement si le site les sollicite tous en même temps. Une adresse qui porte déjà une
     * autre qualité ne donne qu'un signataire (voir parties()).
     *
     * @param \stdClass $stage Activité.
     * @param \stdClass $entry Saisie.
     * @return array ['signers' => signataires de la demande, 'establishment' => signataire de
     *         l'établissement s'il signe à part, en dernier, 'errors' => messages]
     */
    public static function signers(\stdClass $stage, \stdClass $entry): array {
        $parties = self::parties($stage, $entry);
        $establishment = self::establishment($stage);
        $signers = $parties['signers'];
        $last = $establishment['signers'];
        if (self::is_simultaneous()) {
            foreach ($establishment['signers'] as $signer) {
                foreach ($signers as $index => $existing) {
                    if (\core_text::strtolower($existing['email']) === \core_text::strtolower($signer['email'])) {
                        $signers[$index]['roles'][] = 'establishment';
                        continue 2;
                    }
                }
                $signers[] = $signer;
            }
            $last = [];
        }
        return [
            'signers' => $signers,
            'establishment' => $last,
            'errors' => array_merge($parties['errors'], $establishment['errors']),
        ];
    }

    /**
     * Modes de signature proposés pour un signataire sans application mobile.
     *
     * @return string[] Libellés, indexés par la valeur attendue par l'API.
     */
    public static function signature_types(): array {
        return [
            'REMOTE' => get_string('signvetsignaturetype_remote', 'mod_stage'),
            'REMOTE_AES' => get_string('signvetsignaturetype_remoteaes', 'mod_stage'),
        ];
    }

    /**
     * Adresse à laquelle Sign.vet notifie les changements d'une demande.
     *
     * @return string
     */
    public static function webhook_url(): string {
        return (new \moodle_url('/mod/stage/signvet_webhook.php'))->out(false);
    }

    /**
     * Client de l'API, paramétré par les réglages du site.
     *
     * @return client
     */
    public static function client(): client {
        if (self::$client !== null) {
            return self::$client;
        }
        $config = get_config('mod_stage');
        $baseurl = ($config->signvetenvironment ?? 'preprod') === 'prod' ? client::URL_PROD : client::URL_PREPROD;
        return new client($baseurl, trim((string) $config->signvetshortcut), trim((string) $config->signvettoken));
    }

    /**
     * Signataires de l'étape 1 : stagiaire, maître de stage, représentant de l'organisme d'accueil
     * et enseignant référent. Sign.vet refuse deux signataires de même adresse dans une demande :
     * deux qualités portées par la même adresse (maître de stage qui représente aussi l'organisme)
     * donnent un seul signataire.
     *
     * @param \stdClass $stage Activité.
     * @param \stdClass $entry Saisie.
     * @return array ['signers' => signataires (voir new_signer()), 'errors' => messages]
     */
    public static function parties(\stdClass $stage, \stdClass $entry): array {
        global $DB;

        $detail = stage_get_convention_detail($entry->id) ?: new \stdClass();
        $candidates = [];

        $student = $DB->get_record('user', ['id' => $entry->userid], '*', MUST_EXIST);
        $candidates[] = self::new_signer(
            'student',
            $student->firstname,
            $student->lastname,
            $student->email,
            !empty($detail->studentphonemobile) ? (string) ($detail->studentphone ?? '') : ''
        );

        [$firstname, $lastname] = self::split_name((string) ($detail->tutorname ?? ''));
        $candidates[] = self::new_signer(
            'tutor',
            $firstname,
            $lastname,
            (string) ($detail->tutoremail ?? ''),
            !empty($detail->tutorphonemobile) ? (string) ($detail->tutorphone ?? '') : ''
        );

        // À défaut de représentant nommé, la demande est adressée à l'organisme lui-même.
        $hostname = trim((string) ($detail->hostrepresentative ?? '')) ?: (string) $entry->structure;
        [$firstname, $lastname] = self::split_name($hostname);
        $candidates[] = self::new_signer(
            'host',
            $firstname,
            $lastname,
            (string) ($detail->hostemail ?? ''),
            !empty($detail->hostphonemobile) ? (string) ($detail->hostphone ?? '') : ''
        );

        // Même choix que sur la convention : l'enseignant retenu à la demande, à défaut le premier
        // enseignant référent attribué. Sans enseignant référent, personne ne signe à ce titre.
        $teacher = !empty($detail->referentteacherid) ? $DB->get_record('user', ['id' => $detail->referentteacherid]) : null;
        if (!$teacher) {
            $teachers = stage_get_student_teachers($stage->id, $entry->userid);
            $teacher = $teachers ? reset($teachers) : null;
        }
        if ($teacher) {
            $candidates[] = self::new_signer('referent', $teacher->firstname, $teacher->lastname, $teacher->email, '');
        }

        $signers = [];
        $errors = [];
        foreach ($candidates as $candidate) {
            $role = get_string('signvetrole_' . $candidate['roles'][0], 'mod_stage');
            if ($candidate['email'] === '' || !validate_email($candidate['email'])) {
                $errors[] = get_string('signveterroremail', 'mod_stage', $role);
                continue;
            }
            if ($candidate['lastname'] === '') {
                $errors[] = get_string('signveterrorname', 'mod_stage', $role);
                continue;
            }
            $key = \core_text::strtolower($candidate['email']);
            if (isset($signers[$key])) {
                $signers[$key]['roles'][] = $candidate['roles'][0];
                continue;
            }
            $signers[$key] = $candidate;
        }
        return ['signers' => array_values($signers), 'errors' => $errors];
    }

    /**
     * Signataire de l'étape 2 : la personne qui signe pour l'établissement, par délégation.
     *
     * @param \stdClass $stage Activité.
     * @return array ['signers' => un signataire au plus, 'errors' => messages]
     */
    public static function establishment(\stdClass $stage): array {
        $role = get_string('signvetrole_establishment', 'mod_stage');
        [$firstname, $lastname] = self::split_name((string) ($stage->establishmentsignatory ?? ''));
        $signer = self::new_signer(
            'establishment',
            $firstname,
            $lastname,
            (string) ($stage->establishmentsignatoryemail ?? ''),
            ''
        );
        $errors = [];
        if ($signer['lastname'] === '') {
            $errors[] = get_string('signveterrorname', 'mod_stage', $role);
        }
        if ($signer['email'] === '' || !validate_email($signer['email'])) {
            $errors[] = get_string('signveterroremail', 'mod_stage', $role);
        }
        return ['signers' => $errors ? [] : [$signer], 'errors' => $errors];
    }

    /**
     * Demande en cours pour une saisie (en création, envoyée ou en cours d'annulation).
     *
     * @param int $entryid
     * @return \stdClass|null
     */
    public static function active_request(int $entryid): ?\stdClass {
        global $DB;

        [$insql, $params] = $DB->get_in_or_equal(
            [self::STATE_PENDING, self::STATE_SENT, self::STATE_CANCELLING],
            SQL_PARAMS_NAMED,
            'state'
        );
        $records = $DB->get_records_select(
            'stage_signvet_request',
            "entryid = :entryid AND state $insql",
            ['entryid' => $entryid] + $params,
            'id DESC',
            '*',
            0,
            1
        );
        return $records ? reset($records) : null;
    }

    /**
     * Parmi des saisies, celles dont la convention est en cours de signature électronique.
     *
     * @param int[] $entryids
     * @return true[] Indexé par identifiant de saisie.
     */
    public static function entries_in_signature(array $entryids): array {
        global $DB;

        $found = [];
        foreach (array_chunk($entryids, STAGE_SQL_CHUNK) as $chunk) {
            [$insql, $params] = $DB->get_in_or_equal($chunk, SQL_PARAMS_NAMED, 'entry');
            [$statesql, $stateparams] = $DB->get_in_or_equal(
                [self::STATE_PENDING, self::STATE_SENT, self::STATE_CANCELLING],
                SQL_PARAMS_NAMED,
                'state'
            );
            $rows = $DB->get_fieldset_select(
                'stage_signvet_request',
                'DISTINCT entryid',
                "entryid $insql AND state $statesql",
                $params + $stateparams
            );
            $found += array_fill_keys($rows, true);
        }
        return $found;
    }

    /**
     * Parmi des saisies, celles qui ont au moins une demande de signature électronique, quel que
     * soit son état.
     *
     * @param int[] $entryids
     * @return true[] Indexé par identifiant de saisie.
     */
    public static function entries_with_requests(array $entryids): array {
        global $DB;

        $found = [];
        foreach (array_chunk($entryids, STAGE_SQL_CHUNK) as $chunk) {
            [$insql, $params] = $DB->get_in_or_equal($chunk, SQL_PARAMS_NAMED, 'entry');
            $rows = $DB->get_fieldset_select('stage_signvet_request', 'DISTINCT entryid', "entryid $insql", $params);
            $found += array_fill_keys($rows, true);
        }
        return $found;
    }

    /**
     * Toutes les demandes d'une saisie, de la plus ancienne à la plus récente.
     *
     * @param int $entryid
     * @return \stdClass[]
     */
    public static function requests(int $entryid): array {
        global $DB;

        return $DB->get_records('stage_signvet_request', ['entryid' => $entryid], 'id ASC');
    }

    /**
     * Demandes à présenter pour une saisie : la dernière étape 1 et, si elle existe, la dernière
     * étape 2 qui en découle. Les demandes antérieures ne figurent qu'à l'historique.
     *
     * @param int $entryid
     * @return array Étape 1 et étape 2 (chacune stdClass ou null).
     */
    public static function current_requests(int $entryid): array {
        $parties = null;
        $establishment = null;
        foreach (self::requests($entryid) as $request) {
            if ((int) $request->phase === self::PHASE_PARTIES) {
                $parties = $request;
                $establishment = null;
            } else if ($parties && (int) $request->parentid === (int) $parties->id) {
                $establishment = $request;
            }
        }
        return [$parties, $establishment];
    }

    /**
     * Libellé de l'état d'un signataire : sollicité, a signé (avec la date), a refusé (avec le motif).
     *
     * @param array $recipient Signataire d'une demande.
     * @param bool $withrefusal Afficher le motif d'un refus.
     * @return string HTML.
     */
    public static function recipient_state_label(array $recipient, bool $withrefusal = true): string {
        $status = $recipient['status'] !== '' ? $recipient['status'] : 'NONE';
        $known = ['NONE', 'CREATED', 'REQUESTED', 'IN_PROGRESS', 'COMPLETED', 'REFUSED'];
        $label = in_array($status, $known, true)
            ? get_string('signvetrecipientstatus_' . strtolower($status), 'mod_stage') : s($status);
        if (in_array($status, ['COMPLETED', 'REFUSED'], true) && !empty($recipient['statustime'])) {
            $label .= ' (' . userdate($recipient['statustime'], get_string('strftimedatetimeshort', 'langconfig')) . ')';
        }
        if ($withrefusal && $status === 'REFUSED' && $recipient['refusal'] !== '') {
            $label .= ' : ' . s($recipient['refusal']);
        }
        return $label;
    }

    /**
     * Suivi des signatures en lecture seule, pour l'étudiant, l'enseignant référent et le maître de
     * stage : qui doit signer, à quel titre, et où chacun en est. Ni adresse, ni fichier, ni action.
     *
     * @param \stdClass $stage Activité.
     * @param \stdClass $entry Saisie.
     * @return string HTML.
     */
    public static function readonly_status(\stdClass $stage, \stdClass $entry): string {
        [$parties, $establishment] = self::current_requests((int) $entry->id);
        if (!$parties) {
            return \html_writer::div(get_string('signvetnorequest', 'mod_stage'), 'alert alert-info');
        }
        $table = new \html_table();
        $table->head = [get_string('signvetrole', 'mod_stage'), get_string('name'), get_string('status')];
        $table->attributes['class'] = 'generaltable';
        $rows = [];
        foreach ([$parties, $establishment] as $request) {
            foreach ($request ? self::recipients($request) : [] as $recipient) {
                $roles = array_map(fn($role) => get_string('signvetrole_' . $role, 'mod_stage'), $recipient['roles']);
                $rows[] = [
                    implode(', ', $roles),
                    s(trim($recipient['firstname'] . ' ' . $recipient['lastname'])),
                    self::recipient_state_label($recipient, false),
                ];
            }
        }
        $together = self::includes_establishment($parties);
        if (!$establishment && !$together) {
            foreach (self::establishment($stage)['signers'] as $signer) {
                $rows[] = [
                    get_string('signvetrole_establishment', 'mod_stage'),
                    s(trim($signer['firstname'] . ' ' . $signer['lastname'])),
                    get_string('signvetestablishmentwaiting', 'mod_stage'),
                ];
            }
        }
        $table->data = $rows;

        // État d'ensemble : celui de la demande la plus avancée.
        $last = $establishment ?: $parties;
        if ((int) $entry->conventionstatus === STAGE_CONVENTION_SIGNED) {
            $summary = \html_writer::div(get_string('signvetsummary_signed', 'mod_stage'), 'alert alert-success');
        } else if (
            in_array($last->state, [self::STATE_PENDING, self::STATE_SENT], true)
                || ($last === $parties && !$together && $last->state === self::STATE_COMPLETED)
        ) {
            $summary = \html_writer::div(get_string('signvetsummary_running', 'mod_stage'), 'alert alert-info');
        } else {
            $summary = \html_writer::div(
                get_string('signvetsummary_stopped', 'mod_stage', get_string('signvetstate_' . $last->state, 'mod_stage')),
                'alert alert-warning'
            );
        }
        $order = get_string($together ? 'signvetorderinfo_together' : 'signvetorderinfo', 'mod_stage');
        return $summary . \html_writer::tag('p', $order) . \html_writer::table($table);
    }

    /**
     * Saisie désignée par le jeton de consultation remis au maître de stage.
     *
     * @param string $token
     * @return \stdClass|null Saisie, ou null si le jeton ne désigne pas la demande en vigueur : jeton
     *         inconnu, demande annulée ou remplacée par un nouvel envoi.
     */
    public static function entry_by_view_token(string $token): ?\stdClass {
        global $DB;

        if (strlen($token) !== 64) {
            return null;
        }
        $request = $DB->get_record('stage_signvet_request', ['viewtoken' => $token, 'phase' => self::PHASE_PARTIES]);
        if (!$request || $request->state === self::STATE_CANCELLED) {
            return null;
        }
        // Un nouvel envoi à toutes les parties remplace le lien : celui d'une demande antérieure,
        // parti par exemple à une mauvaise adresse, ne montre plus rien.
        [$parties] = self::current_requests((int) $request->entryid);
        if (!$parties || (int) $parties->id !== (int) $request->id) {
            return null;
        }
        $entry = $DB->get_record('stage_entry', ['id' => $request->entryid]);
        return $entry ?: null;
    }

    /**
     * Dernière étape 1 signée par tous dont l'étape 2 n'a pas abouti (refus, expiration, annulation,
     * erreur) : la convention peut être renvoyée à l'établissement seul, sans redemander les
     * signatures déjà obtenues. Aucune si le stage a été modifié depuis ces signatures : le PDF
     * signé ne le décrit plus.
     *
     * @param int $entryid
     * @return \stdClass|null
     */
    public static function resumable_parent(int $entryid): ?\stdClass {
        return self::parent_is_stale($entryid) ? null : self::unfinished_parent($entryid);
    }

    /**
     * Dernière étape 1 signée par tous dont l'étape 2 n'a pas abouti, que le stage ait changé depuis
     * ou non (voir resumable_parent() et parent_is_stale()).
     *
     * @param int $entryid
     * @return \stdClass|null
     */
    protected static function unfinished_parent(int $entryid): ?\stdClass {
        global $DB;

        $parents = $DB->get_records(
            'stage_signvet_request',
            ['entryid' => $entryid, 'phase' => self::PHASE_PARTIES, 'state' => self::STATE_COMPLETED],
            'id DESC',
            '*',
            0,
            1
        );
        if (!$parents || self::active_request($entryid)) {
            return null;
        }
        $parent = reset($parents);
        // Demande signée par tous, établissement compris : il n'y a pas d'étape 2 à attendre.
        if (self::includes_establishment($parent)) {
            return null;
        }
        // Une demande plus récente que cette étape 1 (nouvel envoi à tous) la rend caduque.
        if (
            $DB->record_exists_select(
                'stage_signvet_request',
                'entryid = :entryid AND phase = :phase AND id > :id',
                ['entryid' => $entryid, 'phase' => self::PHASE_PARTIES, 'id' => $parent->id]
            )
        ) {
            return null;
        }
        if (
            $DB->record_exists(
                'stage_signvet_request',
                ['parentid' => $parent->id, 'state' => self::STATE_COMPLETED]
            )
        ) {
            return null;
        }
        return self::stored_file($parent, 'signe') ? $parent : null;
    }

    /**
     * L'étape 1 signée par tous d'une saisie a-t-elle été signée sur des données que le stage ne
     * porte plus (dates, organisme, coordonnées corrigés depuis) ? Le PDF qu'elle a rendu ne peut
     * alors plus être soumis à l'établissement : la convention doit être renvoyée à toutes les
     * parties. Une étape 1 sans empreinte (demande antérieure à la version 2026120400) est tenue
     * pour périmée, faute de pouvoir être comparée.
     *
     * @param int $entryid
     * @return bool Faux aussi quand aucune étape 1 n'attend l'établissement.
     */
    public static function parent_is_stale(int $entryid): bool {
        global $DB;

        $parent = self::unfinished_parent($entryid);
        $entry = $parent ? $DB->get_record('stage_entry', ['id' => $entryid]) : null;
        return $parent && $entry && (string) $parent->datahash !== self::convention_fingerprint($entry);
    }

    /**
     * Empreinte de ce que la convention d'une saisie donne à signer : l'étudiant, la thématique,
     * l'organisme, les dates et leurs plages, le détail de la convention et le gabarit. Elle est
     * gardée avec l'étape 1 à l'envoi : tant qu'elle ne change pas, le PDF signé par les parties
     * décrit toujours le stage.
     *
     * @param \stdClass $entry Saisie.
     * @return string SHA-256.
     */
    public static function convention_fingerprint(\stdClass $entry): string {
        global $DB;

        $data = [];
        foreach (
            ['userid', 'themeid', 'studyyear', 'structure', 'abroad', 'country', 'datestart', 'dateend',
                'declaredduration', 'conventiontemplateid'] as $field
        ) {
            $data[$field] = (string) ($entry->$field ?? '');
        }
        $detail = stage_get_convention_detail($entry->id);
        foreach ($detail ? (array) $detail : [] as $field => $value) {
            // Ni les identifiants et dates d'enregistrement, ni ce qui ne figure pas sur la
            // convention : confirmations de mobile, demandes de convention papier.
            if (
                in_array($field, ['id', 'entryid', 'timecreated', 'timemodified', 'paperrequestedbystudent',
                    'paperrequestedbyteacher'], true) || substr($field, -11) === 'phonemobile'
            ) {
                continue;
            }
            $data['detail.' . $field] = (string) $value;
        }
        foreach (['stage_entry_period', 'stage_entry_workday'] as $table) {
            foreach ($DB->get_records($table, ['entryid' => $entry->id], 'id ASC') as $record) {
                unset($record->id, $record->entryid, $record->timecreated, $record->timemodified);
                $data[$table][] = array_map('strval', (array) $record);
            }
        }
        return hash('sha256', json_encode($data));
    }

    /**
     * Envoie en signature la convention éditée d'une saisie.
     *
     * @param \stdClass $stage Activité.
     * @param \stdClass $entry Saisie.
     * @param \context $context Contexte du module.
     * @param int $userid Membre de la DEVE qui envoie la convention.
     * @param bool $establishmentonly Ne renvoyer qu'à l'établissement le PDF déjà signé par les
     *        autres parties (voir resumable_parent()).
     * @return \stdClass Demande créée (sa création chez Sign.vet reste à faire : voir advance()).
     */
    public static function start(
        \stdClass $stage,
        \stdClass $entry,
        \context $context,
        int $userid,
        bool $establishmentonly = false
    ): \stdClass {
        global $DB;

        if (!self::is_enabled_for($stage)) {
            throw new \moodle_exception('signvetnotenabled', 'mod_stage');
        }
        // Un seul envoi à la fois par saisie : deux membres de la DEVE ne créent pas deux demandes.
        $lock = self::lock('entry' . $entry->id);
        if (!$lock) {
            throw new \moodle_exception('signvetbusy', 'mod_stage');
        }
        try {
            $entry = $DB->get_record('stage_entry', ['id' => $entry->id], '*', MUST_EXIST);
            if ((int) $entry->conventionstatus !== STAGE_CONVENTION_EDITED || (int) $entry->status === STAGE_STATUS_ANNULE) {
                throw new \moodle_exception('errorentrychanged', 'mod_stage');
            }
            if (self::active_request((int) $entry->id)) {
                throw new \moodle_exception('signvetalreadyactive', 'mod_stage');
            }

            $establishment = self::establishment($stage);
            if ($establishmentonly) {
                $parent = self::resumable_parent((int) $entry->id);
                if (!$parent) {
                    throw new \moodle_exception('signvetnothingtoresume', 'mod_stage');
                }
                if ($establishment['errors']) {
                    throw new \moodle_exception('signveterrorsigners', 'mod_stage', '', implode(' ', $establishment['errors']));
                }
                return self::create_request(
                    (int) $entry->id,
                    self::PHASE_ESTABLISHMENT,
                    (int) $parent->id,
                    $establishment['signers'],
                    (string) $parent->signedhash,
                    $userid
                );
            }

            // Selon le réglage du site, l'établissement est joint à cette demande ou sollicité
            // ensuite, dans une demande à part (voir retrieve()).
            $parties = self::signers($stage, $entry);
            if ($parties['errors']) {
                throw new \moodle_exception('signveterrorsigners', 'mod_stage', '', implode(' ', $parties['errors']));
            }

            // Le PDF envoyé est figé ici : c'est lui, et non une convention régénérée plus tard,
            // que les parties signent. Il ne porte pas le cadre des signatures, réservé à la
            // convention papier signée à la main.
            $result = stage_build_convention_pdf($stage, $entry, $context, false);
            if ($result['error']) {
                throw new \moodle_exception($result['error'], 'mod_stage');
            }
            $content = $result['pdf']->Output('', 'S');
            if (strlen($content) > self::MAX_DOCUMENT_BYTES) {
                throw new \moodle_exception('signveterrortoobig', 'mod_stage');
            }

            $transaction = $DB->start_delegated_transaction();
            $request = self::create_request(
                (int) $entry->id,
                self::PHASE_PARTIES,
                0,
                $parties['signers'],
                hash('sha256', $content),
                $userid,
                self::convention_fingerprint($entry)
            );
            self::store_file($context, $request, 'envoi', 'pdf', $content);
            $transaction->allow_commit();
            return $request;
        } finally {
            $lock->release();
        }
    }

    /**
     * Envoie la convention en signature, pour les pages de la DEVE. La demande est enregistrée et
     * la page rend la main aussitôt : sa création chez Sign.vet (une dizaine d'appels) est faite
     * hors de la requête, par la page de suivi qui la déclenche et en montre l'avancement, et à
     * défaut par une tâche. Un envoi refusé d'emblée (signataire sans adresse, option désactivée,
     * demande déjà en cours...) rend son message d'erreur.
     *
     * @param \stdClass $stage Activité.
     * @param \stdClass $entry Saisie.
     * @param \context $context Contexte du module.
     * @param int $userid Membre de la DEVE qui envoie la convention.
     * @param bool $establishmentonly Voir start().
     * @return array ['queued' => bool, 'requestid' => int, 'message' => message d'erreur, ou chaîne
     *         vide si la demande est enregistrée, 'type' => type de notification]
     */
    public static function send(
        \stdClass $stage,
        \stdClass $entry,
        \context $context,
        int $userid,
        bool $establishmentonly = false
    ): array {
        try {
            $request = self::start($stage, $entry, $context, $userid, $establishmentonly);
        } catch (\moodle_exception $e) {
            return [
                'queued' => false,
                'requestid' => 0,
                'message' => $e->getMessage(),
                'type' => \core\output\notification::NOTIFY_ERROR,
            ];
        }
        // Filet de sécurité : si personne ne reste sur la page de suivi, la tâche crée la demande.
        \mod_stage\task\signvet_advance::queue((int) $request->id);
        return [
            'queued' => true,
            'requestid' => (int) $request->id,
            'message' => '',
            'type' => \core\output\notification::NOTIFY_INFO,
        ];
    }

    /**
     * Ce qu'il est advenu de l'envoi d'une demande, à dire à la DEVE une fois le traitement passé :
     * partie chez les signataires, remise à plus tard (service injoignable) ou abandonnée.
     *
     * @param \stdClass $request
     * @return array ['message' => string, 'type' => type de notification], message vide s'il n'y a
     *         rien à dire (demande pas encore traitée, annulée...).
     */
    public static function outcome(\stdClass $request): array {
        if (in_array($request->state, [self::STATE_SENT, self::STATE_COMPLETED], true)) {
            return ['message' => get_string('signvetsent', 'mod_stage'), 'type' => \core\output\notification::NOTIFY_SUCCESS];
        }
        if ($request->state === self::STATE_FAILED) {
            return [
                'message' => get_string('signvetsendfailed', 'mod_stage', s($request->lasterror)),
                'type' => \core\output\notification::NOTIFY_ERROR,
            ];
        }
        if ($request->state === self::STATE_PENDING && (int) $request->attempts > 0) {
            // Sign.vet injoignable pour l'instant : la tâche planifiée reprendra l'envoi.
            return [
                'message' => get_string('signvetsendpending', 'mod_stage', s($request->lasterror)),
                'type' => \core\output\notification::NOTIFY_WARNING,
            ];
        }
        return ['message' => '', 'type' => \core\output\notification::NOTIFY_INFO];
    }

    /**
     * Avancement de la création d'une demande chez Sign.vet, pour le bandeau de la page de suivi.
     *
     * @param \stdClass $request
     * @return array ['running' => la création suit son cours (ni aboutie, ni en échec),
     *         'label' => ce qui est en train de se faire]
     */
    public static function progress(\stdClass $request): array {
        $running = $request->state === self::STATE_PENDING && (int) $request->attempts === 0;
        if ($request->state !== self::STATE_PENDING) {
            return ['running' => false, 'label' => get_string('signvetprogress_done', 'mod_stage')];
        }
        $step = min(3, max(0, (int) $request->step));
        $a = null;
        if ($step === 1) {
            $recipients = self::recipients($request);
            $added = count(array_filter($recipients, fn($recipient) => !empty($recipient['added'])));
            $a = (object) ['done' => min($added + 1, count($recipients)), 'total' => count($recipients)];
        }
        return ['running' => $running, 'label' => get_string('signvetprogress_step' . $step, 'mod_stage', $a)];
    }

    /**
     * Fait avancer une demande : poursuit sa création chez Sign.vet, lit son état, rapatrie les
     * fichiers signés, transmet son annulation, ou redemande une preuve qui n'a pas pu être
     * rapatriée. Sans effet si la demande est terminée ou si un autre passage la traite déjà. Les
     * pannes du service sont notées sur la demande, qui sera
     * reprise au passage suivant ; elles ne lèvent pas d'exception.
     *
     * @param int $requestid
     * @return void
     */
    public static function advance(int $requestid): void {
        global $DB;

        $lock = self::lock('request' . $requestid);
        if (!$lock) {
            return;
        }
        try {
            $request = $DB->get_record('stage_signvet_request', ['id' => $requestid]);
            if (!$request) {
                return;
            }
            try {
                if ($request->state === self::STATE_PENDING) {
                    self::create_remote($request);
                }
                if ($request->state === self::STATE_SENT) {
                    self::poll($request);
                } else if ($request->state === self::STATE_CANCELLING) {
                    self::cancel_remote($request);
                } else if (self::needs_proof($request)) {
                    self::fetch_proof($request);
                }
            } catch (api_exception $e) {
                self::record_failure($request, $e);
            }
        } finally {
            $lock->release();
        }

        // L'étape 1 vient d'aboutir : l'étape 2 qu'elle a créée part aussitôt.
        $child = $DB->get_record(
            'stage_signvet_request',
            ['parentid' => $requestid, 'state' => self::STATE_PENDING, 'step' => 0, 'attempts' => 0]
        );
        if ($child) {
            self::advance((int) $child->id);
        }
    }

    /**
     * Relance un signataire qui n'a pas encore signé, une fois par 24 heures au plus.
     *
     * @param \stdClass $request Demande envoyée.
     * @param string $recipientref Référence du signataire.
     * @return void
     */
    public static function relaunch(\stdClass $request, string $recipientref): void {
        global $DB;

        $lock = self::lock('request' . $request->id);
        if (!$lock) {
            throw new \moodle_exception('signvetbusy', 'mod_stage');
        }
        try {
            $request = $DB->get_record('stage_signvet_request', ['id' => $request->id], '*', MUST_EXIST);
            if ($request->state !== self::STATE_SENT) {
                throw new \moodle_exception('signvetnotsent', 'mod_stage');
            }
            $recipients = self::recipients($request);
            foreach ($recipients as $index => $recipient) {
                if ($recipient['ref'] !== $recipientref) {
                    continue;
                }
                if (in_array($recipient['status'], ['COMPLETED', 'REFUSED'], true)) {
                    throw new \moodle_exception('signvetalreadysigned', 'mod_stage');
                }
                if (time() - (int) $recipient['relaunched'] < self::RELAUNCH_DELAY) {
                    throw new \moodle_exception('signvetrelaunchtoosoon', 'mod_stage');
                }
                self::client()->relaunch_recipient($request->externalref, $recipientref);
                $recipients[$index]['relaunched'] = time();
                $request->recipients = json_encode($recipients);
                $request->timemodified = time();
                $DB->update_record('stage_signvet_request', $request);
                return;
            }
            throw new \moodle_exception('signvetunknownrecipient', 'mod_stage');
        } finally {
            $lock->release();
        }
    }

    /**
     * Signataires qui n'ont pas encore signé la demande en cours d'une saisie.
     *
     * @param int $entryid
     * @return array[] Demande envoyée (stdClass, ou null) et ses signataires en attente (voir new_signer()).
     */
    public static function pending_signers(int $entryid): array {
        $request = self::active_request($entryid);
        if (!$request || $request->state !== self::STATE_SENT) {
            return [null, []];
        }
        $pending = array_filter(
            self::recipients($request),
            fn($recipient) => !in_array($recipient['status'], ['COMPLETED', 'REFUSED'], true)
        );
        return [$request, array_values($pending)];
    }

    /**
     * Qualités des signataires qui n'ont pas encore signé, en clair (« Maître de stage, Représentant
     * de l'organisme d'accueil »), pour dire à l'étudiant qui il reste à faire signer.
     *
     * @param int $entryid
     * @param string|null $lang Langue des libellés, à défaut la langue courante.
     * @return string Vide si aucune signature n'est attendue.
     */
    public static function pending_signers_label(int $entryid, ?string $lang = null): string {
        [, $pending] = self::pending_signers($entryid);
        $labels = [];
        foreach ($pending as $recipient) {
            foreach ($recipient['roles'] as $role) {
                $labels[] = get_string_manager()->get_string('signvetrole_' . $role, 'mod_stage', null, $lang);
            }
        }
        return implode(', ', $labels);
    }

    /**
     * Relance tous les signataires qui n'ont pas encore signé la demande en cours d'une saisie, à
     * l'approche du stage (tâche des rappels de convention). Une demande envoyée depuis moins de
     * 24 heures n'est pas relancée, et chaque signataire reste limité à une relance par 24 heures
     * (voir relaunch()). Un signataire dont la relance échoue n'empêche pas celle des autres.
     *
     * @param int $entryid
     * @return int Nombre de signataires relancés.
     */
    public static function relaunch_pending(int $entryid): int {
        if (!self::is_configured()) {
            return 0;
        }
        [$request, $pending] = self::pending_signers($entryid);
        if (!$request || time() - (int) $request->timesent < self::RELAUNCH_DELAY) {
            return 0;
        }
        $count = 0;
        foreach ($pending as $recipient) {
            try {
                self::relaunch($request, $recipient['ref']);
                $count++;
            } catch (api_exception $e) {
                debugging('mod_stage : relance Sign.vet en échec : ' . $e->getMessage(), DEBUG_DEVELOPER);
            } catch (\moodle_exception $e) {
                // Déjà relancé dans les 24 heures, ou demande aboutie entre-temps : rien à faire.
                continue;
            }
        }
        return $count;
    }

    /**
     * Demande l'annulation d'une demande en cours. L'annulation est enregistrée tout de suite ; elle
     * est transmise à Sign.vet par advance().
     *
     * @param int $requestid
     * @return bool False si la demande n'était plus en cours, ou si un autre passage la traite en ce
     *         moment (voir is_active()).
     */
    public static function cancel(int $requestid): bool {
        global $DB;

        // Sous le verrou de la demande : un passage en cours (lecture de l'état, rapatriement) ne
        // réécrit pas par-dessus l'annulation.
        $lock = self::lock('request' . $requestid);
        if (!$lock) {
            return false;
        }
        try {
            [$insql, $params] = $DB->get_in_or_equal([self::STATE_PENDING, self::STATE_SENT], SQL_PARAMS_NAMED, 'state');
            $DB->set_field_select(
                'stage_signvet_request',
                'state',
                self::STATE_CANCELLING,
                "id = :id AND state $insql",
                ['id' => $requestid] + $params
            );
            return $DB->record_exists('stage_signvet_request', ['id' => $requestid, 'state' => self::STATE_CANCELLING]);
        } finally {
            $lock->release();
        }
    }

    /**
     * La demande est-elle encore en création ou envoyée, c'est-à-dire annulable ?
     *
     * @param int $requestid
     * @return bool
     */
    public static function is_active(int $requestid): bool {
        global $DB;

        $state = $DB->get_field('stage_signvet_request', 'state', ['id' => $requestid]);
        return in_array($state, [self::STATE_PENDING, self::STATE_SENT], true);
    }

    /**
     * Annule les demandes en cours de saisies qui ne poursuivent plus le circuit de leur convention
     * (stage annulé). N'écrit que dans la base : l'annulation chez Sign.vet est faite par une tâche.
     *
     * @param int[] $entryids
     * @return void
     */
    public static function cancel_for_entries(array $entryids): void {
        global $DB;

        if (!$entryids) {
            return;
        }
        foreach (array_chunk($entryids, STAGE_SQL_CHUNK) as $chunk) {
            [$insql, $params] = $DB->get_in_or_equal($chunk, SQL_PARAMS_NAMED, 'entry');
            [$statesql, $stateparams] = $DB->get_in_or_equal(
                [self::STATE_PENDING, self::STATE_SENT],
                SQL_PARAMS_NAMED,
                'state'
            );
            $requests = $DB->get_records_select(
                'stage_signvet_request',
                "entryid $insql AND state $statesql",
                $params + $stateparams,
                '',
                'id'
            );
            foreach ($requests as $request) {
                // Verrou pris par un passage en cours (lecture lente du service) : l'annulation
                // n'est pas abandonnée, la tâche la reprend.
                \mod_stage\task\signvet_advance::queue((int) $request->id, !self::cancel((int) $request->id));
            }
        }
    }

    /**
     * Supprime les demandes de saisies supprimées. Celles qui étaient encore en cours chez Sign.vet
     * y sont annulées par une tâche, pour que personne ne soit invité à signer la convention d'un
     * stage qui n'existe plus.
     *
     * @param int[] $entryids
     * @return void
     */
    public static function delete_for_entries(array $entryids): void {
        global $DB;

        if (!$entryids) {
            return;
        }
        foreach (array_chunk($entryids, STAGE_SQL_CHUNK) as $chunk) {
            [$insql, $params] = $DB->get_in_or_equal($chunk, SQL_PARAMS_NAMED, 'entry');
            $requests = $DB->get_records_select(
                'stage_signvet_request',
                "entryid $insql",
                $params,
                '',
                'id, externalref, state, step, timesent'
            );
            foreach ($requests as $request) {
                // Envoyée, ou en création à l'étape de l'envoi : il a pu aboutir sans que sa réponse
                // nous parvienne.
                $maybesent = (int) $request->timesent > 0 || (int) $request->step >= 3;
                if (
                    $request->state === self::STATE_SENT
                        || (in_array($request->state, [self::STATE_PENDING, self::STATE_CANCELLING], true) && $maybesent)
                ) {
                    \mod_stage\task\signvet_cancel_remote::queue($request->externalref);
                }
            }
            $DB->delete_records_select('stage_signvet_request', "entryid $insql", $params);
        }
    }

    /**
     * Relit chez Sign.vet la demande envoyée d'une saisie dont quelqu'un ouvre le suivi, si elle
     * n'a pas été lue depuis VIEW_DELAY. La tâche planifiée ne lisant une demande qu'une fois par
     * jour, c'est ce qui tient le suivi à jour pour qui le consulte. Une panne du service
     * n'empêche pas l'affichage : l'état connu est montré.
     *
     * @param int $entryid
     * @return void
     */
    public static function refresh_on_view(int $entryid): void {
        global $DB;

        if (!self::has_credentials()) {
            return;
        }
        $request = self::active_request($entryid);
        if (!$request || $request->state !== self::STATE_SENT || time() - (int) $request->timechecked < self::VIEW_DELAY) {
            return;
        }
        try {
            self::advance((int) $request->id);
        } catch (\Throwable $e) {
            if ($DB->is_transaction_started()) {
                $DB->force_transaction_rollback();
            }
            debugging('Sign.vet : relecture à l\'affichage en échec (' . $e->getMessage() . ')', DEBUG_DEVELOPER);
        }
    }

    /**
     * Passage de la tâche planifiée : reprend les créations et les annulations inachevées,
     * interroge une fois par jour les demandes envoyées, et redemande les preuves qui manquent aux
     * demandes signées depuis moins de 30 jours.
     *
     * @return int Nombre de demandes traitées.
     */
    public static function sync(): int {
        global $DB;

        if (!self::has_credentials()) {
            return 0;
        }
        $before = time() - self::RETRY_DELAY;
        $requests = $DB->get_records_select(
            'stage_signvet_request',
            'state = :pending OR (state = :cancelling AND (attempts = 0 OR timemodified < :cancelbefore))
                OR (state = :sent AND timechecked < :sentbefore)
                OR (state = :completed AND timecompleted > :since AND timechecked < :proofbefore)',
            [
                'pending' => self::STATE_PENDING,
                'cancelling' => self::STATE_CANCELLING,
                'cancelbefore' => $before,
                'sent' => self::STATE_SENT,
                'sentbefore' => time() - self::POLL_DELAY,
                'completed' => self::STATE_COMPLETED,
                'since' => time() - self::PROOF_RETRY_PERIOD,
                'proofbefore' => $before,
            ],
            'id ASC',
            'id, state, signedhash, proofhash, remotestatus'
        );
        $count = 0;
        foreach ($requests as $request) {
            // Une demande signée n'est reprise que pour sa preuve, si elle manque.
            if ($request->state === self::STATE_COMPLETED && !self::needs_proof($request)) {
                continue;
            }
            $count++;
            // Une demande qui lève une exception (base, fichiers) n'arrête pas le passage pour les
            // suivantes ; elle est reprise au passage suivant.
            try {
                self::advance((int) $request->id);
                if ($request->state === self::STATE_SENT) {
                    self::relaunch_missed((int) $request->id);
                }
            } catch (\Throwable $e) {
                if ($DB->is_transaction_started()) {
                    $DB->force_transaction_rollback();
                }
                mtrace("Sign.vet : demande {$request->id} en échec : " . $e->getMessage());
            }
        }
        return $count;
    }

    /**
     * Relance que la tâche des rappels de convention n'a pas pu faire : elle ne passe qu'une fois
     * par stage, et laisse de côté une demande envoyée depuis moins de 24 heures (voir
     * relaunch_pending()), ou envoyée après son passage. Une telle demande est relancée ici, une
     * fois, dès qu'elle a 24 heures.
     *
     * @param int $requestid Demande envoyée.
     * @return void
     */
    protected static function relaunch_missed(int $requestid): void {
        global $DB;

        $request = $DB->get_record('stage_signvet_request', ['id' => $requestid, 'state' => self::STATE_SENT]);
        if (!$request || time() - (int) $request->timesent < self::RELAUNCH_DELAY) {
            return;
        }
        $reminded = (int) $DB->get_field('stage_entry', 'conventionremindertime', ['id' => $request->entryid]);
        // Le rappel est passé, et la demande était alors trop récente ou n'existait pas encore.
        if (!$reminded || (int) $request->timesent <= $reminded - self::RELAUNCH_DELAY) {
            return;
        }
        foreach (self::recipients($request) as $recipient) {
            if (!empty($recipient['relaunched'])) {
                return;
            }
        }
        self::relaunch_pending((int) $request->entryid);
    }

    /**
     * Signataires d'une demande, tels qu'enregistrés avec elle.
     *
     * @param \stdClass $request
     * @return array[] Voir new_signer().
     */
    public static function recipients(\stdClass $request): array {
        $recipients = json_decode((string) $request->recipients, true);
        return is_array($recipients) ? $recipients : [];
    }

    /**
     * Fichier conservé pour une demande : PDF envoyé (« envoi »), PDF signé (« signe ») ou fichier
     * de preuve (« preuve »).
     *
     * @param \stdClass $request
     * @param string $kind envoi, signe ou preuve.
     * @return \stored_file|null
     */
    public static function stored_file(\stdClass $request, string $kind): ?\stored_file {
        global $DB;

        $stageid = $DB->get_field('stage_entry', 'stageid', ['id' => $request->entryid]);
        $cm = $stageid ? get_coursemodule_from_instance('stage', $stageid) : null;
        if (!$cm) {
            return null;
        }
        $context = \context_module::instance($cm->id);
        $area = $kind === 'preuve' ? STAGE_SIGNVET_PROOF_FILEAREA : STAGE_SIGNVET_DOCUMENT_FILEAREA;
        $prefix = self::file_prefix($request, $kind);
        $files = get_file_storage()->get_area_files($context->id, 'mod_stage', $area, $request->entryid, 'id', false);
        foreach ($files as $file) {
            if (strpos($file->get_filename(), $prefix) === 0) {
                return $file;
            }
        }
        return null;
    }

    /**
     * Découpe un nom complet en prénom et nom, sur la première espace (convention du module pour
     * le maître de stage). Un nom d'un seul mot est pris comme nom de famille.
     *
     * @param string $fullname
     * @return string[] Prénom, nom.
     */
    public static function split_name(string $fullname): array {
        $fullname = trim(preg_replace('/\s+/u', ' ', $fullname));
        if ($fullname === '' || $fullname === '-') {
            return ['', ''];
        }
        $parts = explode(' ', $fullname, 2);
        return count($parts) === 2 ? [$parts[0], $parts[1]] : ['-', $parts[0]];
    }

    /**
     * Numéros mobiles reconnus, par indicatif de pays : expression que doit vérifier le numéro au
     * format international, sans le « + ». Un SMS n'arrive pas sur une ligne fixe : seul un numéro
     * reconnu ici est transmis à Sign.vet.
     *
     * Les formes sont celles des plans de numérotation nationaux, telles que les décrit la base
     * libphonenumber de Google (version 9.0.44, licence Apache 2.0), à laquelle elles ont été
     * confrontées. L'Amérique du Nord (+1) ne distingue pas ses mobiles de ses fixes par le
     * numéro : aucun numéro n'y est retenu, ses signataires signent par courriel seul. Aux Pays-Bas, les numéros 097 réservés
     * aux communications entre machines ne sont pas retenus.
     *
     * @return string[] Expressions régulières, indexées par indicatif.
     */
    public static function mobile_patterns(): array {
        return [
            // France métropolitaine.
            '33' => '/^33(?:6(?:[0-24-8]\d|3[0-8]|9[589])|7[3-9]\d)\d{6}$/',
            // La Réunion, Mayotte.
            '262' => '/^262(?:69(?:2\d\d|3(?:[06][0-6]|1[0-3]|2[0-2]|3[0-39]|4\d|5[0-5]|7[0-37]|8[0-8]|9[0-479]))|7092[0-3]'
                . '|639(?:0[0-79]|1[019]|[267]\d|3[09]|40|5[05-9]|9[04-79])|7093[5-7])\d{4}$/',
            // Guadeloupe, Saint-Martin, Saint-Barthélemy.
            '590' => '/^590(?:69(?:0\d\d|1(?:2[2-9]|3[0-5]))|7090[0-4])\d{4}$/',
            // Guyane.
            '594' => '/^594(?:694(?:[0-249]\d|3[0-8])|7093[0-3])\d{4}$/',
            // Martinique.
            '596' => '/^596(?:69[67]\d\d|7091[0-3])\d{4}$/',
            // Belgique.
            '32' => '/^324[5-9]\d{7}$/',
            // Suisse.
            '41' => '/^41(?:6[89]|7[235-9])\d{7}$/',
            // Luxembourg.
            '352' => '/^3526(?:[26][18]|5[1568]|7[189]|81|9[128])\d{6}$/',
            // Allemagne.
            '49' => '/^49(?:1(?:6[023]|7\d)\d{7,8}|15(?:[0-25-9]\d\d|3(?:10|33)|410)\d{6})$/',
            // Espagne.
            '34' => '/^34(?:9(?:6906(?:09|10)|7390\d\d)\d\d|(?:6\d|7[1-48])\d{7})$/',
            // Italie.
            '39' => '/^39(?:3[2-9]\d{7,8}|(?:31|43)\d{8})$/',
            // Royaume-Uni.
            '44' => '/^44(?:7(?:457[0-57-9]|700[01]|911[028])\d{5}|7(?:[1-3]\d\d|4(?:[0-46-9]\d|5[0-689])'
                . '|5(?:0[0-8]|[13-9]\d|2[0-35-9])|7(?:0[1-9]|[1-7]\d|8[02-9]|9[0-689])|8(?:[014-9]\d|[23][0-8])'
                . '|9(?:[024-9]\d|1[02-9]|3[0-689]))\d{6})$/',
            // Irlande.
            '353' => '/^3538(?:22|[35-9]\d)\d{6}$/',
            // Pays-Bas.
            '31' => '/^316[1-58]\d{7}$/',
            // Portugal.
            '351' => '/^351(?:6(?:[06]92(?:30|9\d)|[35]92(?:[049]\d|3[034]))\d{3}|(?:(?:16|6[0356])93|9(?:[1-36]\d\d|480))\d{5})$/',
            // Autriche.
            '43' => '/^436(?:485|(?:5[0-3579]|6[013-9]|[7-9]\d)\d)\d{3,9}$/',
        ];
    }

    /**
     * Pays des indicatifs proposés à la saisie d'un téléphone (codes ISO) : ceux dont les mobiles
     * sont reconnus, et l'Amérique du Nord, dont le numéro est enregistré mais jamais transmis à
     * Sign.vet. Les départements d'outre-mer se saisissent comme un numéro français.
     *
     * @return string[][] Codes de pays, indexés par indicatif.
     */
    public static function mobile_countries(): array {
        return [
            '33' => ['FR'], '32' => ['BE'], '41' => ['CH'], '352' => ['LU'], '49' => ['DE'], '34' => ['ES'],
            '39' => ['IT'], '44' => ['GB'], '353' => ['IE'], '31' => ['NL'], '351' => ['PT'], '43' => ['AT'],
            '1' => ['US', 'CA'],
        ];
    }

    /**
     * Indique un numéro d'Amérique du Nord (+1) de forme valide. Mobiles et fixes ne s'y
     * distinguent pas : le numéro est gardé dans la convention, mais n'est jamais transmis à
     * Sign.vet, et son signataire signe par courriel seul.
     *
     * @param string $phone Numéro saisi avec son indicatif.
     * @return bool
     */
    public static function is_north_american(string $phone): bool {
        $phone = preg_replace('/[\s.\-()\/]/u', '', trim($phone));
        return (bool) preg_match('/^(\+|00)1[2-9]\d{2}[2-9]\d{6}$/', $phone);
    }

    /**
     * Numéro de mobile à transmettre à Sign.vet pour l'envoi du code de signature par SMS, au format
     * international (+33612345678), ou chaîne vide si le téléphone saisi n'est pas reconnu comme un
     * mobile : numéro absent, ligne fixe, format ou pays inconnu. Le signataire signe alors par
     * courriel seul.
     *
     * Un numéro saisi sans indicatif est lu comme un numéro français : 06 et 07 en métropole, et
     * les préfixes mobiles des départements d'outre-mer, qui ont leur propre indicatif. Un numéro
     * étranger doit être saisi avec son indicatif (+32..., 0032...).
     *
     * @param string $phone Numéro saisi librement.
     * @return string Numéro de mobile au format international, ou chaîne vide.
     */
    public static function normalise_mobile(string $phone): string {
        $phone = preg_replace('/[\s.\-()\/]/u', '', trim($phone));
        if (strncmp($phone, '00', 2) === 0) {
            $phone = '+' . substr($phone, 2);
        }
        // Indicatif suivi du zéro national, comme dans « +33 (0)6 12 34 56 78 ». Pas pour l'Italie,
        // où le zéro fait partie du numéro : « +39 035... » est un fixe de Bergame, que retirer le
        // zéro changerait en un mobile « 351... » (voir aussi stage_phone_with_country()).
        $phone = preg_replace('/^\+(33|262|590|594|596|32|41|352|49|44|353|31|351|43)0(\d)/', '+$1$2', $phone);
        if (preg_match('/^0[67]\d{8}$/', $phone)) {
            // Mobiles d'outre-mer : même forme nationale qu'en métropole, indicatif différent.
            $overseas = ['0692' => '262', '0693' => '262', '0639' => '262', '0690' => '590', '0691' => '590',
                '0694' => '594', '0696' => '596', '0697' => '596', '07090' => '590', '07091' => '596',
                '07092' => '262', '070930' => '594', '070931' => '594', '070932' => '594', '070933' => '594',
                '070935' => '262', '070936' => '262', '070937' => '262'];
            $prefix = '33';
            foreach ($overseas as $start => $code) {
                if (strncmp($phone, (string) $start, strlen((string) $start)) === 0) {
                    $prefix = $code;
                    break;
                }
            }
            $phone = '+' . $prefix . substr($phone, 1);
        }
        if (!preg_match('/^\+[1-9]\d{7,14}$/', $phone)) {
            return '';
        }
        $digits = substr($phone, 1);
        foreach (self::mobile_patterns() as $prefix => $pattern) {
            if (strncmp($digits, (string) $prefix, strlen((string) $prefix)) === 0 && preg_match($pattern, $digits)) {
                return $phone;
            }
        }
        return '';
    }

    /**
     * Signataire d'une demande, tel qu'il est enregistré avec elle.
     *
     * @param string $role student, tutor, host, referent ou establishment.
     * @param string $firstname
     * @param string $lastname
     * @param string $email
     * @param string $phone Téléphone saisi librement.
     * @return array
     */
    protected static function new_signer(string $role, string $firstname, string $lastname, string $email, string $phone): array {
        return [
            'ref' => \core\uuid::generate(),
            'roles' => [$role],
            'firstname' => \core_text::substr(trim($firstname), 0, 255),
            'lastname' => \core_text::substr(trim($lastname), 0, 255),
            'email' => trim($email),
            'mobile' => self::normalise_mobile($phone),
            'added' => false,
            'status' => '',
            'statustime' => 0,
            'refusal' => '',
            'relaunched' => 0,
        ];
    }

    /**
     * Enregistre une nouvelle demande, à créer chez Sign.vet.
     *
     * @param int $entryid
     * @param int $phase
     * @param int $parentid Étape 1 dont le PDF signé est envoyé (étape 2), 0 sinon.
     * @param array[] $signers
     * @param string $sourcehash Empreinte SHA-256 du PDF envoyé.
     * @param int $userid
     * @param string $datahash Empreinte des données de la convention (étape 1, voir convention_fingerprint()).
     * @return \stdClass
     */
    protected static function create_request(
        int $entryid,
        int $phase,
        int $parentid,
        array $signers,
        string $sourcehash,
        int $userid,
        string $datahash = ''
    ): \stdClass {
        global $DB;

        $now = time();
        $request = (object) [
            'entryid' => $entryid,
            'parentid' => $parentid,
            'phase' => $phase,
            'externalref' => \core\uuid::generate(),
            'documentref' => \core\uuid::generate(),
            // Jeton de consultation du suivi, pour le maître de stage qui n'a pas de compte. Seul
            // celui de l'étape 1 lui est remis (voir entry_by_view_token()) ; l'étape 2 en reçoit
            // un aussi, l'index unique du champ n'admettant qu'une valeur nulle sur SQL Server.
            'viewtoken' => bin2hex(random_bytes(32)),
            'state' => self::STATE_PENDING,
            'step' => 0,
            'attempts' => 0,
            'remotestatus' => '',
            'recipients' => json_encode($signers),
            'sourcehash' => $sourcehash,
            'signedhash' => '',
            'proofhash' => '',
            'datahash' => $datahash,
            'lasterror' => '',
            'createdby' => $userid,
            'timecreated' => $now,
            'timesent' => 0,
            'timecompleted' => 0,
            'timechecked' => 0,
            'timemodified' => $now,
        ];
        $request->id = $DB->insert_record('stage_signvet_request', $request);
        return $request;
    }

    /**
     * Crée la demande chez Sign.vet : la demande, ses signataires, son document, puis son envoi.
     * L'avancement est enregistré après chaque appel réussi. Un appel rejoué après une coupure est
     * reconnu au code « référence déjà utilisée » que le service lui oppose.
     *
     * @param \stdClass $request Demande, modifiée et enregistrée au fil des appels.
     * @return void
     */
    protected static function create_remote(\stdClass $request): void {
        global $DB;

        $entry = $DB->get_record('stage_entry', ['id' => $request->entryid]);
        $stage = $entry ? $DB->get_record('stage', ['id' => $entry->stageid]) : null;
        if (!$entry || !$stage) {
            self::finish($request, self::STATE_FAILED, get_string('signveterrorentrygone', 'mod_stage'));
            return;
        }
        $config = get_config('mod_stage');
        $client = self::client();
        $notification = self::notification();

        if ((int) $request->step === 0) {
            $student = $DB->get_record('user', ['id' => $entry->userid]);
            $template = $DB->get_record('stage_convention_template', ['id' => $entry->conventiontemplateid]);
            $data = [
                'name' => \core_text::substr(
                    get_string('signvettransactionname', 'mod_stage', $student ? fullname($student) : $entry->id),
                    0,
                    255
                ),
                'requesterExternalReference' => 'stage-' . $stage->id,
                'requesterName' => \core_text::substr(stage_get_establishment_info($stage)->name, 0, 255),
                'transactionType' => 'SIGNATURE',
                'useCase' => 'ANYONE_SIGNATURE',
                'responseFilename' => 'convention_signee_' . $entry->id . '.pdf',
                'lang' => $template && $template->lang === 'en' ? 'EN' : 'FR',
            ];
            if ($notification) {
                $data['notification'] = $notification;
            }
            try {
                $client->create_transaction($request->externalref, $data);
            } catch (api_exception $e) {
                if (!$e->has_service_code('07-01-903')) {
                    throw $e;
                }
            }
            self::save_progress($request, 1);
        }

        if ((int) $request->step === 1) {
            $signaturetype = array_key_exists($config->signvetsignaturetype ?? '', self::signature_types())
                ? $config->signvetsignaturetype : 'REMOTE';
            $recipients = self::recipients($request);
            foreach ($recipients as $index => $recipient) {
                if (!empty($recipient['added'])) {
                    continue;
                }
                $data = [
                    'firstName' => $recipient['firstname'],
                    'lastName' => $recipient['lastname'],
                    'email' => $recipient['email'],
                    'recipientType' => 'SIGNATORY',
                    'signatureType' => $signaturetype,
                ];
                if ($recipient['mobile'] !== '') {
                    $data['mobile'] = $recipient['mobile'];
                }
                if ($notification) {
                    $data['notification'] = $notification;
                }
                try {
                    $client->add_recipient($request->externalref, $recipient['ref'], $data);
                } catch (api_exception $e) {
                    if (!$e->has_service_code('08-01-903')) {
                        throw $e;
                    }
                }
                $recipients[$index]['added'] = true;
                $request->recipients = json_encode($recipients);
                self::save_progress($request, 1);
            }
            self::save_progress($request, 2);
        }

        if ((int) $request->step === 2) {
            // Étape 1 : le PDF produit par le module. Étape 2 : le PDF signé rendu par l'étape 1.
            $source = (int) $request->phase === self::PHASE_ESTABLISHMENT
                ? self::stored_file($DB->get_record('stage_signvet_request', ['id' => $request->parentid]) ?: $request, 'signe')
                : self::stored_file($request, 'envoi');
            if (!$source || hash('sha256', $source->get_content()) !== $request->sourcehash) {
                self::finish($request, self::STATE_FAILED, get_string('signveterrorsourcemissing', 'mod_stage'));
                return;
            }
            try {
                $client->add_document(
                    $request->externalref,
                    $request->documentref,
                    'convention_' . $entry->id . '.pdf',
                    $source->get_content()
                );
            } catch (api_exception $e) {
                if (!$e->has_service_code('10-01-903')) {
                    throw $e;
                }
            }
            self::save_progress($request, 3);
        }

        if ((int) $request->step === 3) {
            try {
                $client->start_transaction($request->externalref);
            } catch (api_exception $e) {
                // « La demande doit être au statut Créée » : un envoi précédent a abouti sans que
                // sa réponse nous parvienne. L'état lu chez Sign.vet tranche.
                if (!$e->has_service_code('07-05-001')) {
                    throw $e;
                }
                $status = (string) ($client->get_transaction($request->externalref)->status ?? '');
                if ($status === 'CREATED' || $status === '') {
                    throw $e;
                }
            }
            $request->state = self::STATE_SENT;
            $request->timesent = time();
            // La première lecture de l'état suit immédiatement : elle donne le statut des signataires.
            $request->timechecked = 0;
            self::save_progress($request, 4);
            if ((int) $request->phase === self::PHASE_PARTIES) {
                self::notify_tutor($request, $entry, $stage);
            }
        }
    }

    /**
     * Donne au maître de stage, qui n'a pas de compte, le lien de consultation du suivi des
     * signatures. L'invitation à signer, elle, lui est adressée par Sign.vet.
     *
     * @param \stdClass $request Étape 1, envoyée.
     * @param \stdClass $entry Saisie.
     * @param \stdClass $stage Activité.
     * @return void
     */
    protected static function notify_tutor(\stdClass $request, \stdClass $entry, \stdClass $stage): void {
        global $DB;

        $student = $DB->get_record('user', ['id' => $entry->userid, 'deleted' => 0]);
        if (!$student || empty($request->viewtoken)) {
            return;
        }
        $lang = stage_get_entry_convention_lang($entry);
        $strings = get_string_manager();
        foreach (self::recipients($request) as $recipient) {
            if (!in_array('tutor', $recipient['roles'], true)) {
                continue;
            }
            $a = (object) [
                'student' => fullname($student),
                'stage' => stage_plain_string($stage->name),
                'url' => (new \moodle_url('/mod/stage/signvet_status.php', ['token' => $request->viewtoken]))->out(false),
            ];
            $tutor = (object) [
                'id' => -1,
                'email' => $recipient['email'],
                'firstname' => $recipient['firstname'] !== '-' ? $recipient['firstname'] : $recipient['lastname'],
                'lastname' => $recipient['firstname'] !== '-' ? $recipient['lastname'] : '',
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
            email_to_user(
                $tutor,
                \core_user::get_noreply_user(),
                $strings->get_string('signvettutorsubject', 'mod_stage', $a, $lang),
                $strings->get_string('signvettutorbody', 'mod_stage', $a, $lang)
            );
        }
    }

    /**
     * Lit l'état de la demande chez Sign.vet et en tire les conséquences.
     *
     * @param \stdClass $request Demande envoyée.
     * @return void
     */
    protected static function poll(\stdClass $request): void {
        global $DB;

        $remote = self::client()->get_transaction($request->externalref);
        $status = (string) ($remote->status ?? '');

        $recipients = self::recipients($request);
        $refusals = [];
        foreach ((array) ($remote->recipients ?? []) as $remoterecipient) {
            foreach ($recipients as $index => $recipient) {
                if ($recipient['ref'] !== ($remoterecipient->recipientExternalReference ?? null)) {
                    continue;
                }
                $recipients[$index]['status'] = (string) ($remoterecipient->status ?? '');
                $recipients[$index]['statustime'] = !empty($remoterecipient->date) ? (int) strtotime($remoterecipient->date) : 0;
                $recipients[$index]['refusal'] = \core_text::substr((string) ($remoterecipient->refusalMessage ?? ''), 0, 1000);
                if ($recipients[$index]['status'] === 'REFUSED') {
                    $refusals[] = trim($recipient['firstname'] . ' ' . $recipient['lastname'])
                        . ($recipients[$index]['refusal'] !== '' ? ' : ' . $recipients[$index]['refusal'] : '');
                }
            }
        }
        $request->recipients = json_encode($recipients);
        $request->remotestatus = \core_text::substr($status, 0, 30);
        $request->timechecked = time();
        $request->attempts = 0;
        $request->lasterror = '';
        $request->timemodified = time();
        $DB->update_record('stage_signvet_request', $request);

        switch ($status) {
            case 'COMPLETED':
                self::retrieve($request);
                break;
            case 'REFUSED':
                self::finish($request, self::STATE_REFUSED, implode(' ; ', $refusals), true);
                break;
            case 'EXPIRED':
                self::finish($request, self::STATE_EXPIRED, '', true);
                break;
            case 'CANCELLED':
                self::finish($request, self::STATE_CANCELLED, '');
                break;
            case 'ARCHIVED':
                // Signée, mais le délai de 30 jours est passé : Sign.vet a supprimé le document.
                self::finish($request, self::STATE_FAILED, get_string('signveterrorarchived', 'mod_stage'), true);
                break;
        }
    }

    /**
     * Rapatrie le PDF signé et le fichier de preuve d'une demande signée par tous, les enregistre,
     * puis, selon l'étape, crée l'étape 2 ou marque la convention signée.
     *
     * @param \stdClass $request Demande signée chez Sign.vet.
     * @return void
     */
    protected static function retrieve(\stdClass $request): void {
        global $DB;

        $client = self::client();
        $entry = $DB->get_record('stage_entry', ['id' => $request->entryid]);
        $cm = $entry ? get_coursemodule_from_instance('stage', $entry->stageid) : null;
        if (!$entry || !$cm) {
            self::finish($request, self::STATE_FAILED, get_string('signveterrorentrygone', 'mod_stage'));
            return;
        }
        $context = \context_module::instance($cm->id);

        $signed = $client->get_response_file($request->externalref);
        if (client::file_extension($signed) !== 'pdf') {
            // Ni un PDF ni un PDF encodé : rien n'est enregistré, la demande reste à relire.
            throw new api_exception(0, get_string('signveterrornotpdf', 'mod_stage'));
        }
        $proof = null;
        $prooferror = '';
        try {
            $proof = $client->get_proof_file($request->externalref);
        } catch (api_exception $e) {
            if ($e->is_transient()) {
                throw $e;
            }
            // Preuve refusée par le service : la convention signée n'est pas retenue pour autant.
            $prooferror = get_string('signveterrorproof', 'mod_stage', $e->summary());
        }

        $stage = $DB->get_record('stage', ['id' => $entry->stageid], '*', MUST_EXIST);
        // Demande qui sollicite l'établissement (étape 2, ou toutes les parties à la fois) : sa
        // signature par tous clôt le circuit. Sinon l'étape 2 reste à créer.
        $final = self::includes_establishment($request);
        $establishment = $final ? null : self::establishment($stage);

        $transaction = $DB->start_delegated_transaction();
        try {
            self::store_file($context, $request, 'signe', 'pdf', $signed);
            if ($proof !== null) {
                self::store_file($context, $request, 'preuve', client::file_extension($proof), $proof);
            }
            $request->signedhash = hash('sha256', $signed);
            $request->proofhash = $proof !== null ? hash('sha256', $proof) : '';
            $request->state = self::STATE_COMPLETED;
            $request->timecompleted = time();
            // La preuve qui manque sera redemandée (voir fetch_proof()) : le compteur repart de zéro.
            $request->attempts = 0;
            $request->timechecked = time();
            $request->lasterror = $prooferror;
            $request->timemodified = time();

            if (!$final) {
                if ($establishment['errors']) {
                    // Le signataire de l'établissement a été retiré du paramétrage entre-temps : les
                    // signatures obtenues sont gardées, l'envoi à l'établissement reste à faire à la main.
                    $request->lasterror = trim(implode(' ', $establishment['errors']) . ' ' . $prooferror);
                } else {
                    self::create_request(
                        (int) $entry->id,
                        self::PHASE_ESTABLISHMENT,
                        (int) $request->id,
                        $establishment['signers'],
                        $request->signedhash,
                        (int) $request->createdby
                    );
                }
            } else {
                // Toutes les parties ont signé, établissement compris : la convention est signée,
                // si elle est toujours « éditée » et le stage non annulé.
                $fs = get_file_storage();
                if (stage_convention_mark_signed($entry, (int) $request->createdby, [STAGE_CONVENTION_EDITED])) {
                    $fs->delete_area_files($context->id, 'mod_stage', 'signedconvention', $entry->id);
                    $fs->create_file_from_string([
                        'contextid' => $context->id, 'component' => 'mod_stage', 'filearea' => 'signedconvention',
                        'itemid' => $entry->id, 'filepath' => '/', 'filename' => 'convention_signee_' . $entry->id . '.pdf',
                    ], $signed);
                } else {
                    $request->lasterror = trim(get_string('signveterrorentrychanged', 'mod_stage') . ' ' . $prooferror);
                }
            }
            $DB->update_record('stage_signvet_request', $request);
            $transaction->allow_commit();
        } catch (\Throwable $e) {
            // Rien n'est gardé à moitié : la demande reste « envoyée » et sera relue.
            $transaction->rollback($e);
        }

        if (!empty(get_config('mod_stage', 'signvetpurge'))) {
            // Le document est en lieu sûr : il n'a plus à rester 30 jours chez le prestataire.
            try {
                $client->delete_response_file($request->externalref);
            } catch (api_exception $e) {
                debugging('Sign.vet : suppression du document signé refusée (' . $e->summary() . ')', DEBUG_DEVELOPER);
            }
        }
    }

    /**
     * Transmet à Sign.vet l'annulation d'une demande. Une demande qui n'y a pas encore été envoyée
     * n'a pas à être annulée : rien n'a été adressé aux signataires. La demande n'est notée annulée
     * que si elle l'est chez Sign.vet, ou n'a plus à l'être ; sinon l'appel est rejoué par sync().
     *
     * @param \stdClass $request Demande en cours d'annulation.
     * @return void
     */
    protected static function cancel_remote(\stdClass $request): void {
        // Une demande en création arrivée à l'étape de l'envoi est annulée aussi : l'envoi a pu
        // aboutir sans que sa réponse nous parvienne.
        if ((int) $request->timesent > 0 || (int) $request->step >= 3) {
            try {
                self::client()->cancel_transaction($request->externalref);
            } catch (api_exception $e) {
                // « La demande doit être au statut Envoyée » (déjà signée, refusée, expirée ou
                // annulée chez Sign.vet, ou jamais envoyée), ou demande inconnue du service : il n'y
                // a plus rien à annuler. Toute autre réponse (jeton refusé, accès interdit, panne)
                // laisse la demande « en cours d'annulation » : elle n'est pas annulée chez
                // Sign.vet, et ne doit pas passer pour telle ici.
                if (!$e->has_service_code('07-05-005') && $e->httpcode !== 404) {
                    throw $e;
                }
            }
        }
        self::finish($request, self::STATE_CANCELLED, '');
    }

    /**
     * Une demande signée dont le PDF est rapatrié mais pas le fichier de preuve.
     *
     * @param \stdClass $request
     * @return bool
     */
    public static function needs_proof(\stdClass $request): bool {
        return $request->state === self::STATE_COMPLETED && (string) $request->signedhash !== ''
            && (string) $request->proofhash === '' && ($request->remotestatus ?? '') !== self::REMOTE_COPY;
    }

    /**
     * Redemande à Sign.vet le fichier de preuve d'une demande signée qui n'a pas pu être rapatrié
     * avec le PDF (preuve pas encore produite, refus passager). Un nouvel échec est compté ; la
     * DEVE est prévenue une fois, après PROOF_ALERT_ATTEMPTS échecs.
     *
     * @param \stdClass $request Demande signée, sans preuve.
     * @return void
     */
    protected static function fetch_proof(\stdClass $request): void {
        global $DB;

        $entry = $DB->get_record('stage_entry', ['id' => $request->entryid]);
        $cm = $entry ? get_coursemodule_from_instance('stage', $entry->stageid) : null;
        if (!$entry || !$cm) {
            return;
        }
        try {
            $proof = self::client()->get_proof_file($request->externalref);
        } catch (api_exception $e) {
            $request->attempts = (int) $request->attempts + 1;
            $request->timechecked = time();
            $request->timemodified = time();
            $DB->update_record('stage_signvet_request', $request);
            if ((int) $request->attempts === self::PROOF_ALERT_ATTEMPTS) {
                self::notify($request);
            }
            return;
        }
        self::store_file(\context_module::instance($cm->id), $request, 'preuve', client::file_extension($proof), $proof);
        $request->proofhash = hash('sha256', $proof);
        $request->attempts = 0;
        $request->timechecked = time();
        // Le message « preuve non récupérée », noté en dernier, n'a plus lieu d'être.
        foreach (get_string_manager()->get_list_of_translations() as $lang => $unused) {
            $start = strstr(get_string_manager()->get_string('signveterrorproof', 'mod_stage', "\0", $lang), "\0", true);
            $position = $start !== false && $start !== '' ? strpos((string) $request->lasterror, $start) : false;
            if ($position !== false) {
                $request->lasterror = trim(substr($request->lasterror, 0, $position));
            }
        }
        $request->timemodified = time();
        $DB->update_record('stage_signvet_request', $request);
    }

    /**
     * Termine une demande.
     *
     * @param \stdClass $request
     * @param string $state État final.
     * @param string $message Motif (refus, erreur).
     * @param bool $notify Prévenir par courriel le membre de la DEVE qui a envoyé la convention.
     * @return void
     */
    protected static function finish(\stdClass $request, string $state, string $message, bool $notify = false): void {
        global $DB;

        $request->state = $state;
        $request->lasterror = \core_text::substr($message, 0, 2000);
        $request->timemodified = time();
        $DB->update_record('stage_signvet_request', $request);
        if ($notify) {
            self::notify($request);
        }
    }

    /**
     * Note l'échec d'un appel sur la demande. Une panne du service laisse la demande en l'état pour
     * une nouvelle tentative, jusqu'à MAX_ATTEMPTS ; une requête refusée l'arrête tout de suite,
     * sauf une annulation, rejouée tant qu'elle n'est pas prise.
     *
     * @param \stdClass $request
     * @param api_exception $e
     * @return void
     */
    protected static function record_failure(\stdClass $request, api_exception $e): void {
        global $DB;

        $request->attempts = (int) $request->attempts + 1;
        $request->lasterror = \core_text::substr($e->getMessage(), 0, 2000);
        $request->timemodified = time();
        // Une demande envoyée n'est jamais abandonnée sur une erreur de lecture : les signataires
        // ont été sollicités, il faut continuer à la suivre. Une annulation non plus : tant que
        // Sign.vet ne l'a pas prise, les signataires peuvent encore signer.
        $giveup = $request->state === self::STATE_PENDING
            && (!$e->is_transient() || $request->attempts >= self::MAX_ATTEMPTS);
        // Annulation refusée par le service (jeton révoqué, accès interdit) : la DEVE est prévenue
        // une fois, la demande restant ouverte aux signataires tant que le réglage n'est pas corrigé.
        $notify = $giveup || ($request->state === self::STATE_CANCELLING && !$e->is_transient() && $request->attempts === 1);
        if ($giveup) {
            // Abandon à l'étape de l'envoi : il a pu aboutir sans que sa réponse nous parvienne.
            // La demande est annulée chez Sign.vet plutôt que laissée là-bas sans suivi.
            $request->state = (int) $request->step >= 3 ? self::STATE_CANCELLING : self::STATE_FAILED;
        }
        if ($request->state === self::STATE_SENT) {
            $request->timechecked = time();
        }
        $DB->update_record('stage_signvet_request', $request);
        if ($notify) {
            self::notify($request);
        }
    }

    /**
     * Enregistre l'avancement de la création d'une demande.
     *
     * @param \stdClass $request
     * @param int $step Prochain appel à faire.
     * @return void
     */
    protected static function save_progress(\stdClass $request, int $step): void {
        global $DB;

        $request->step = $step;
        $request->attempts = 0;
        $request->lasterror = '';
        $request->timemodified = time();
        $DB->update_record('stage_signvet_request', $request);
    }

    /**
     * Point de notification propre à chaque demande et à chaque signataire, si un secret est
     * paramétré : Sign.vet y signale les changements d'état, avec le secret en en-tête.
     *
     * @return array|null
     */
    protected static function notification(): ?array {
        $secret = trim((string) get_config('mod_stage', 'signvetwebhooksecret'));
        if ($secret === '') {
            return null;
        }
        return [
            'url' => self::webhook_url(),
            'headers' => [['name' => self::WEBHOOK_HEADER, 'value' => $secret]],
        ];
    }

    /**
     * Enregistre un fichier d'une demande, à la place de celui du même type s'il existe (rapatriement
     * rejoué après une coupure).
     *
     * @param \context $context Contexte du module.
     * @param \stdClass $request
     * @param string $kind envoi, signe ou preuve.
     * @param string $extension
     * @param string $content
     * @return void
     */
    protected static function store_file(
        \context $context,
        \stdClass $request,
        string $kind,
        string $extension,
        string $content
    ): void {
        $fs = get_file_storage();
        $area = $kind === 'preuve' ? STAGE_SIGNVET_PROOF_FILEAREA : STAGE_SIGNVET_DOCUMENT_FILEAREA;
        $prefix = self::file_prefix($request, $kind);
        foreach ($fs->get_area_files($context->id, 'mod_stage', $area, $request->entryid, 'id', false) as $file) {
            if (strpos($file->get_filename(), $prefix) === 0) {
                $file->delete();
            }
        }
        $fs->create_file_from_string([
            'contextid' => $context->id, 'component' => 'mod_stage', 'filearea' => $area,
            'itemid' => $request->entryid, 'filepath' => '/', 'filename' => $prefix . $extension,
        ], $content);
    }

    /**
     * Début du nom d'un fichier d'une demande, extension non comprise.
     *
     * @param \stdClass $request
     * @param string $kind envoi, signe ou preuve.
     * @return string
     */
    protected static function file_prefix(\stdClass $request, string $kind): string {
        return 'demande-' . $request->id . '-etape' . $request->phase . '-' . $kind . '.';
    }

    /**
     * Prévient par courriel le membre de la DEVE qui a envoyé la convention qu'une demande s'est
     * arrêtée sans aboutir (refus, expiration, erreur).
     *
     * @param \stdClass $request
     * @return void
     */
    protected static function notify(\stdClass $request): void {
        global $DB;

        $user = $DB->get_record('user', ['id' => $request->createdby, 'deleted' => 0]);
        $entry = $DB->get_record('stage_entry', ['id' => $request->entryid]);
        $cm = $entry ? get_coursemodule_from_instance('stage', $entry->stageid) : null;
        $student = $entry ? $DB->get_record('user', ['id' => $entry->userid]) : null;
        if (!$user || !$cm || !$student) {
            return;
        }
        $a = (object) [
            'student' => fullname($student),
            'state' => get_string('signvetstate_' . $request->state, 'mod_stage'),
            'reason' => $request->lasterror !== '' ? $request->lasterror : '-',
            'url' => (new \moodle_url(
                '/mod/stage/convention_signvet.php',
                ['id' => $cm->id, 'entryid' => $entry->id]
            ))->out(false),
        ];
        email_to_user(
            $user,
            \core_user::get_noreply_user(),
            get_string('signvetnotifysubject', 'mod_stage', $a),
            get_string('signvetnotifybody', 'mod_stage', $a)
        );
    }

    /**
     * Verrou court sur une ressource du module, pour qu'une demande ne soit pas traitée par deux
     * passages à la fois (page, tâche planifiée, notification).
     *
     * @param string $resource
     * @return \core\lock\lock|null Null si la ressource est déjà prise.
     */
    protected static function lock(string $resource): ?\core\lock\lock {
        $lock = \core\lock\lock_config::get_lock_factory('mod_stage_signvet')->get_lock($resource, 5);
        return $lock ?: null;
    }
}
