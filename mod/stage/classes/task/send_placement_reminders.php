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
 * Tâche ponctuelle : relance par courriel, avant la clôture des vœux d'une thématique à organismes
 * proposés, les étudiants sans vœux complets (voir placement_notifier::reminders(), qui la met en
 * file en notant la relance). Une promotion est répartie en plusieurs tâches
 * (placement_notifier::BATCH étudiants chacune) : une tâche interrompue est reprise par le cron, et
 * les étudiants des autres paquets ne perdent pas leur relance.
 *
 * Données : themeid, userids (userid[]).
 *
 * @package   mod_stage
 * @copyright 2026 Sébastien Lefebvre
 * @license   http://www.gnu.org/copyleft/gpl.html GNU GPL v3 or later
 */
class send_placement_reminders extends \core\task\adhoc_task {
    /**
     * Met en file la relance d'étudiants d'une thématique.
     *
     * @param int $themeid
     * @param int[] $userids
     * @return void
     */
    public static function queue(int $themeid, array $userids): void {
        foreach (array_chunk(array_values($userids), \mod_stage\local\placement_notifier::BATCH) as $chunk) {
            $task = new self();
            $task->set_component('mod_stage');
            $task->set_custom_data((object) ['themeid' => $themeid, 'userids' => $chunk]);
            \core\task\manager::queue_adhoc_task($task);
        }
    }

    /**
     * Envoie les relances de ce paquet.
     *
     * @return void
     */
    public function execute() {
        global $CFG, $DB;

        require_once($CFG->dirroot . '/mod/stage/lib.php');
        require_once($CFG->dirroot . '/mod/stage/locallib.php');

        $data = $this->get_custom_data();
        $theme = $DB->get_record('stage_theme', ['id' => $data->themeid]);
        $stage = $theme ? $DB->get_record('stage', ['id' => $theme->stageid]) : null;
        $cm = $stage ? get_coursemodule_from_instance('stage', $stage->id, 0, false, IGNORE_MISSING) : null;
        // Thématique ou activité supprimée, thématique masquée depuis la mise en file : rien à relancer.
        if (!$cm || empty($theme->visible)) {
            return;
        }
        $sent = \mod_stage\local\placement_notifier::send_reminders(
            $stage,
            $cm,
            $theme,
            array_map('intval', (array) $data->userids)
        );
        mtrace("mod_stage : thématique {$theme->id}, relance avant la clôture des vœux, $sent courriel(s).");
    }
}
