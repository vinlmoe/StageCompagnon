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

namespace mod_stage\local;

/**
 * Courriels des thématiques à organismes proposés : résultat de l'appariement, et relance des
 * étudiants sans vœux complets avant la clôture. Les textes sont personnalisables par la DEVE
 * (stage_get_email_definitions(), clés placementresult et placementreminder), et écrits dans la
 * langue de chaque étudiant.
 *
 * @package   mod_stage
 * @copyright 2026 Sébastien Lefebvre
 * @license   http://www.gnu.org/copyleft/gpl.html GNU GPL v3 or later
 */
class placement_notifier {
    /**
     * @var int Étudiants par tâche d'envoi. Une tâche interrompue est reprise en entier par le cron :
     *          le paquet borne le nombre de courriels envoyés deux fois.
     */
    const BATCH = 50;

    /** @var int Nombre de reprises des courriels refusés par le serveur d'envoi. */
    const RETRIES = 4;

    /** @var int Délai entre deux reprises, en secondes. */
    const RETRY_DELAY = HOURSECS;

    /**
     * Annonce à chaque étudiant le résultat d'un tour d'appariement : l'organisme auquel il est
     * affecté, ou l'absence d'affectation.
     *
     * @param \stdClass $stage
     * @param \stdClass $cm Course module.
     * @param \stdClass $theme
     * @param \stdClass $result Retour de stage_placement_run_matching().
     * @param int[] $failed Rempli des étudiants dont le courriel n'est pas parti, à reprendre.
     * @return int Nombre de courriels partis.
     */
    public static function results(
        \stdClass $stage,
        \stdClass $cm,
        \stdClass $theme,
        \stdClass $result,
        array &$failed = []
    ): int {
        $failed = [];
        $userids = array_merge(array_keys($result->assigned), $result->unassigned);
        if (!$userids) {
            return 0;
        }
        $offers = stage_placement_get_offers($theme->id);
        $url = new \moodle_url('/mod/stage/placement.php', ['id' => $cm->id, 'themeid' => $theme->id]);
        $sent = 0;
        foreach (self::students($userids) as $student) {
            $lang = $student->lang ?: null;
            $offerid = $result->assigned[$student->id] ?? 0;
            $outcome = $offerid && isset($offers[$offerid])
                ? get_string_manager()->get_string(
                    'placementresultassigned',
                    'mod_stage',
                    stage_plain_string($offers[$offerid]->name),
                    $lang
                )
                : get_string_manager()->get_string(
                    empty($theme->placementofflist) ? 'placementresultnone' : 'placementresultnoneofflist',
                    'mod_stage',
                    null,
                    $lang
                );
            try {
                $text = stage_resolve_email_text($stage->id, 'placementresult', [
                    'student' => fullname($student),
                    'stage' => stage_plain_string($stage->name),
                    'theme' => stage_plain_string($theme->name),
                    'result' => $outcome,
                    'url' => $url->out(false),
                ], $lang);
                if (email_to_user($student, \core_user::get_noreply_user(), $text->subject, $text->body)) {
                    $sent++;
                } else {
                    $failed[] = (int) $student->id;
                }
            } catch (\Throwable $e) {
                $failed[] = (int) $student->id;
                // Un envoi en échec ne prive pas les étudiants suivants de l'annonce.
                mtrace("mod_stage : annonce du résultat à l'étudiant {$student->id} en échec : " . $e->getMessage());
            }
        }
        return $sent;
    }

    /**
     * Relance, avant la clôture, les étudiants inscrits qui n'ont pas de vœux ou dont les vœux sont
     * incomplets, et note la relance sur la thématique : elle n'est faite qu'une fois par campagne.
     * Les étudiants déjà affectés ou qui ont déjà un stage sur la thématique ne sont pas relancés.
     *
     * Les courriels ne partent pas d'ici : la relance est notée et les envois sont mis en file
     * (tâche ponctuelle send_placement_reminders, par paquets) dans une même transaction. Envoyés
     * dans la foulée, un passage interrompu au milieu de la promotion laissait la relance notée
     * comme faite, et les étudiants restants n'étaient jamais relancés.
     *
     * @param \stdClass $stage
     * @param \stdClass $cm Course module.
     * @param \stdClass $theme
     * @return int Nombre d'étudiants dont la relance est mise en file.
     */
    public static function reminders(\stdClass $stage, \stdClass $cm, \stdClass $theme): int {
        global $DB;

        $transaction = $DB->start_delegated_transaction();
        try {
            // Notée avec la mise en file : un échec d'envoi ne fait pas relancer toute la promotion à chaque heure.
            $DB->set_field('stage_theme', 'placementremindertime', time(), ['id' => $theme->id]);
            $targets = self::reminder_targets($cm, $theme);
            \mod_stage\task\send_placement_reminders::queue((int) $theme->id, $targets);
            $transaction->allow_commit();
        } catch (\Throwable $e) {
            // Sans annulation, la tâche qui attrape l'exception poursuivrait dans cette transaction,
            // que Moodle annule en fin de tâche avec tout ce qui y a été écrit depuis.
            $transaction->rollback($e);
        }
        return count($targets);
    }

    /**
     * Étudiants à relancer avant la clôture des vœux d'une thématique (voir reminders()).
     *
     * @param \stdClass $cm Course module.
     * @param \stdClass $theme
     * @return int[] Identifiants des étudiants.
     */
    private static function reminder_targets(\stdClass $cm, \stdClass $theme): array {
        $wishable = stage_placement_wishable_offers($theme);
        if (!$wishable) {
            return [];
        }
        // Inscriptions actives seulement, comme l'appariement : un étudiant suspendu n'est pas relancé.
        $students = get_enrolled_users(\context_module::instance($cm->id), 'mod/stage:submit', 0, 'u.id', null, 0, 0, true);
        $wishes = stage_placement_get_all_wishes($theme->id);
        $skip = stage_placement_get_assignments($theme->id) + stage_placement_users_with_entry($theme);
        $targets = [];
        foreach (array_keys($students) as $userid) {
            $userwishes = $wishes[$userid] ?? [];
            // Vœux incomplets, ou portant sur des organismes qui ne sont plus proposables (complets
            // au tour précédent) : ils ne compteraient pas dans l'appariement.
            if (!isset($skip[$userid]) && (!$userwishes || stage_placement_missing_wishes($theme, $userwishes, $wishable))) {
                $targets[] = (int) $userid;
            }
        }
        return $targets;
    }

    /**
     * Envoie la relance avant la clôture des vœux à des étudiants (tâche send_placement_reminders).
     *
     * @param \stdClass $stage
     * @param \stdClass $cm Course module.
     * @param \stdClass $theme
     * @param int[] $userids Étudiants retenus par reminders().
     * @param int[] $failed Rempli des étudiants dont le courriel n'est pas parti, à reprendre.
     * @return int Nombre de courriels partis.
     */
    public static function send_reminders(
        \stdClass $stage,
        \stdClass $cm,
        \stdClass $theme,
        array $userids,
        array &$failed = []
    ): int {
        $failed = [];
        $url = new \moodle_url('/mod/stage/placement.php', ['id' => $cm->id, 'themeid' => $theme->id]);
        $sent = 0;
        foreach (self::students($userids) as $student) {
            $lang = $student->lang ?: null;
            try {
                $text = stage_resolve_email_text($stage->id, 'placementreminder', [
                    'student' => fullname($student),
                    'stage' => stage_plain_string($stage->name),
                    'theme' => stage_plain_string($theme->name),
                    'deadline' => userdate($theme->placementdeadline, get_string_manager()->get_string(
                        'strftimedaydatetime',
                        'langconfig',
                        null,
                        $lang
                    ), \core_date::get_user_timezone($student)),
                    'url' => $url->out(false),
                ], $lang);
                if (email_to_user($student, \core_user::get_noreply_user(), $text->subject, $text->body)) {
                    $sent++;
                } else {
                    $failed[] = (int) $student->id;
                }
            } catch (\Throwable $e) {
                $failed[] = (int) $student->id;
                // Un envoi en échec ne prive pas les étudiants suivants de la relance.
                mtrace("mod_stage : relance de l'étudiant {$student->id} en échec : " . $e->getMessage());
            }
        }
        return $sent;
    }

    /**
     * Comptes actifs des étudiants donnés, lus par paquets.
     *
     * @param int[] $userids
     * @return \stdClass[]
     */
    private static function students(array $userids): array {
        global $DB;

        $students = [];
        foreach (array_chunk($userids, STAGE_SQL_CHUNK) as $chunk) {
            [$insql, $inparams] = $DB->get_in_or_equal($chunk);
            $students += $DB->get_records_select('user', "id $insql AND deleted = 0", $inparams);
        }
        return $students;
    }
}
