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

namespace mod_stage\task;

/**
 * Tâche planifiée : relance par courriel les étudiants dont le stage commence dans quelques jours
 * alors que leur convention n'est toujours pas signée (voir STAGE_CONVENTION_REMINDER_DAYS).
 *
 * Chaque saisie n'est relancée qu'une fois (stage_entry.conventionremindertime), et seulement si
 * le courriel part réellement : un échec ponctuel est ainsi retenté au passage suivant.
 *
 * @package   mod_stage
 * @copyright 2026 Sébastien Lefebvre
 * @license   http://www.gnu.org/copyleft/gpl.html GNU GPL v3 or later
 */
class send_convention_reminders extends \core\task\scheduled_task {
    /**
     * Nom de la tâche tel qu'affiché dans l'administration des tâches planifiées.
     *
     * @return string
     */
    public function get_name() {
        return get_string('taskconventionreminders', 'mod_stage');
    }

    /**
     * Parcourt les saisies à relancer et envoie un courriel à chaque étudiant concerné.
     *
     * @return void
     */
    public function execute() {
        global $CFG, $DB;

        require_once($CFG->dirroot . '/mod/stage/lib.php');
        require_once($CFG->dirroot . '/mod/stage/locallib.php');

        $entries = stage_get_entries_needing_convention_reminder();
        if (empty($entries)) {
            return;
        }

        // Les instances, modules et thématiques sont résolus au fil de l'eau et mémorisés : une
        // même promotion partage la même instance, inutile de la relire à chaque saisie.
        $stages = [];
        $cms = [];
        $themes = [];
        $students = [];
        $sent = 0;
        $relaunched = 0;

        foreach ($entries as $entry) {
            if (!array_key_exists($entry->stageid, $stages)) {
                $stages[$entry->stageid] = $DB->get_record('stage', ['id' => $entry->stageid]);
                $cms[$entry->stageid] = $stages[$entry->stageid]
                    ? get_coursemodule_from_instance('stage', $entry->stageid, 0, false, IGNORE_MISSING) : false;
            }
            $stage = $stages[$entry->stageid];
            $cm = $cms[$entry->stageid];
            // Activité masquée (entre la requête et ce passage) : rien ne part tant qu'elle n'est pas
            // rouverte, comme pour les invitations du maître de stage.
            if (!$stage || !$cm || empty($cm->visible)) {
                continue;
            }

            if (!array_key_exists($entry->userid, $students)) {
                $students[$entry->userid] = $DB->get_record('user', ['id' => $entry->userid]);
            }
            $student = $students[$entry->userid];
            // Un compte supprimé ou suspendu, ou un étudiant qui n'est plus inscrit au cours
            // (transfert, abandon), ne reçoit rien : la relance est marquée comme traitée, sans
            // quoi elle repartirait à chaque passage du cron.
            $context = \context_module::instance($cm->id);
            if (
                !$student || !empty($student->deleted) || !empty($student->suspended)
                    || !is_enrolled($context, $student, '', true)
            ) {
                $DB->set_field('stage_entry', 'conventionremindertime', time(), ['id' => $entry->id]);
                continue;
            }

            if (!array_key_exists($entry->themeid, $themes)) {
                $themes[$entry->themeid] = $DB->get_record('stage_theme', ['id' => $entry->themeid]) ?: null;
            }

            // Une saisie qui lève une exception n'arrête pas le passage pour les suivantes ; sa relance,
            // non notée, est retentée au passage suivant.
            try {
                if (stage_notify_student_convention_reminder($stage, $cm, $entry, $student, $themes[$entry->themeid])) {
                    $sent++;
                    // Convention en signature électronique : ce sont les signataires en retard qui
                    // peuvent débloquer la situation, pas l'étudiant seul. Ils sont relancés une
                    // fois, avec lui.
                    $relaunched += \mod_stage\local\signvet\manager::relaunch_pending((int) $entry->id);
                }
            } catch (\Throwable $e) {
                mtrace("mod_stage : relance de convention de la saisie {$entry->id} en échec : " . $e->getMessage());
            }
        }

        if ($sent > 0) {
            mtrace("mod_stage : $sent relance(s) de convention non signée envoyée(s).");
        }
        if ($relaunched > 0) {
            mtrace("mod_stage : $relaunched signataire(s) relancé(s) par Sign.vet.");
        }
    }
}
