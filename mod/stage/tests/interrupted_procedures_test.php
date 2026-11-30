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

namespace mod_stage;

use mod_stage\fixtures\failing_database;
use mod_stage\local\placement_notifier;

defined('MOODLE_INTERNAL') || die();

global $CFG;
require_once($CFG->dirroot . '/mod/stage/locallib.php');
require_once($CFG->dirroot . '/mod/stage/tests/fixtures/failing_database.php');

/**
 * Procédures interrompues en cours de route (docs/audit/test-de-pannes.tex) : une panne d'écriture au
 * milieu d'une procédure ne laisse rien, et les envois en nombre se reprennent par paquets.
 *
 * @package    mod_stage
 * @copyright  2026 Sébastien Lefebvre
 * @license    http://www.gnu.org/copyleft/gpl.html GNU GPL v3 or later
 * @covers     ::stage_reset_entry
 * @covers     ::stage_delete_entries
 * @covers     \mod_stage\local\placement_notifier
 * @covers     \mod_stage\task\notify_placement_results
 * @covers     \mod_stage\task\send_placement_reminders
 * @covers     \mod_stage\task\send_convention_reminders
 */
final class interrupted_procedures_test extends \advanced_testcase {
    /**
     * Activité, thématique et étudiants inscrits.
     *
     * @param int $students
     * @return array [stage, thématique, étudiants]
     */
    private function fixture(int $students = 1): array {
        $this->resetAfterTest();
        $this->setAdminUser();
        $course = $this->getDataGenerator()->create_course();
        $stage = $this->getDataGenerator()->create_module('stage', ['course' => $course->id]);
        $theme = $this->getDataGenerator()->get_plugin_generator('mod_stage')->create_theme($stage);
        $users = [];
        for ($i = 0; $i < $students; $i++) {
            $users[] = $this->getDataGenerator()->create_and_enrol($course, 'student');
        }
        return [$stage, $theme, $users];
    }

    /**
     * Une réinitialisation qui échoue à sa seconde écriture ne remet pas le stage à « Enregistré » en
     * gardant les réponses de l'enseignant : elle ne change rien.
     */
    public function test_interrupted_reset_changes_nothing(): void {
        global $DB;
        // Le test vérifie l'annulation de la transaction de la procédure : il ne doit pas tourner
        // dans celle du cadre de test.
        $this->preventResetByRollback();
        [$stage, $theme, [$student]] = $this->fixture();
        $entry = $this->getDataGenerator()->get_plugin_generator('mod_stage')->create_entry($stage, $student->id, $theme);
        $DB->update_record('stage_entry', (object) ['id' => $entry->id, 'status' => STAGE_STATUS_VALIDE_DEVE,
            'teacherid' => 2, 'teachereval' => 'Avis du référent', 'teachertime' => time(), 'retainedduration' => 8]);

        $entry = $DB->get_record('stage_entry', ['id' => $entry->id], '*', MUST_EXIST);
        $this->assertTrue(failing_database::run(2, function () use ($entry) {
            stage_reset_entry(clone $entry);
        }));

        $after = $DB->get_record('stage_entry', ['id' => $entry->id], '*', MUST_EXIST);
        $this->assertSame((int) STAGE_STATUS_VALIDE_DEVE, (int) $after->status);
        $this->assertSame('Avis du référent', $after->teachereval);
        $this->assertSame(8, (int) $after->retainedduration);

        // Sans panne, la même réinitialisation aboutit.
        stage_reset_entry($entry);
        $after = $DB->get_record('stage_entry', ['id' => $entry->id], '*', MUST_EXIST);
        $this->assertSame((int) STAGE_STATUS_ENREGISTRE, (int) $after->status);
        $this->assertNull($after->teachereval);
    }

    /**
     * Une suppression de stages qui échoue en cours de route ne laisse pas des stages vidés de leurs
     * plages : tout est annulé, y compris hors de toute transaction de l'appelant (réinitialisation
     * du cours, effacement de données personnelles, suppression de l'activité).
     */
    public function test_interrupted_deletion_changes_nothing(): void {
        global $DB;
        $this->preventResetByRollback();
        [$stage, $theme, [$s1, $s2]] = $this->fixture(2);
        $generator = $this->getDataGenerator()->get_plugin_generator('mod_stage');
        $ids = [$generator->create_entry($stage, $s1->id, $theme)->id, $generator->create_entry($stage, $s2->id, $theme)->id];
        [$insql, $params] = $DB->get_in_or_equal($ids);
        $entries = function () use ($DB, $insql, $params) {
            return $DB->count_records_select('stage_entry', "id $insql", $params);
        };
        $entryperiods = function () use ($DB, $insql, $params) {
            return $DB->count_records_select('stage_entry_period', "entryid $insql", $params);
        };
        $periods = $entryperiods();
        $this->assertGreaterThanOrEqual(2, $periods);

        foreach ([2, 4, 7] as $failat) {
            $this->assertTrue(failing_database::run($failat, function () use ($ids) {
                stage_delete_entries($ids);
            }), "panne à l'écriture $failat");
            $this->assertSame(2, $entries(), "panne à l'écriture $failat");
            $this->assertSame($periods, $entryperiods());
        }

        stage_delete_entries($ids);
        $this->assertSame(0, $entries());
        $this->assertSame(0, $entryperiods());
    }

    /**
     * L'annonce du résultat d'un appariement est répartie en tâches d'un paquet d'étudiants : une tâche
     * reprise par le cron ne renvoie l'annonce qu'à son paquet, et chaque étudiant est dans une seule.
     */
    public function test_result_announcement_is_queued_by_batches(): void {
        [, $theme] = $this->fixture(0);
        $class = \mod_stage\task\notify_placement_results::class;
        $assigned = [];
        for ($userid = 1001; $userid <= 1000 + placement_notifier::BATCH; $userid++) {
            $assigned[$userid] = 7;
        }
        $unassigned = [2001, 2002];
        \mod_stage\task\notify_placement_results::queue((int) $theme->id, (object) [
            'assigned' => $assigned, 'unassigned' => $unassigned,
        ]);

        $tasks = \core\task\manager::get_adhoc_tasks($class);
        $this->assertCount(2, $tasks);
        $seen = [];
        foreach ($tasks as $task) {
            $data = $task->get_custom_data();
            $users = array_merge(array_keys((array) $data->assigned), (array) $data->unassigned);
            $this->assertLessThanOrEqual(placement_notifier::BATCH, count($users));
            foreach ((array) $data->assigned as $offerid) {
                $this->assertSame(7, (int) $offerid);
            }
            $seen = array_merge($seen, array_map('intval', $users));
        }
        sort($seen);
        $this->assertSame(array_merge(array_keys($assigned), $unassigned), $seen);
    }

    /**
     * La relance avant la clôture des vœux est notée et mise en file dans une même transaction : si la
     * mise en file échoue, la relance n'est pas notée comme faite et sera retentée.
     */
    public function test_reminder_is_marked_only_with_its_queue(): void {
        global $DB;
        $this->preventResetByRollback();
        [$stage, $theme, [$student]] = $this->fixture(1);
        $generator = $this->getDataGenerator()->get_plugin_generator('mod_stage');
        $DB->update_record('stage_theme', (object) ['id' => $theme->id, 'placementenabled' => 1, 'placementchoices' => 1,
            'placementdeadline' => time() + DAYSECS, 'placementremindertime' => 0]);
        $generator->create_placement_offer($theme);
        $theme = $DB->get_record('stage_theme', ['id' => $theme->id], '*', MUST_EXIST);
        $cm = get_coursemodule_from_instance('stage', $stage->id, 0, false, MUST_EXIST);
        $class = \mod_stage\task\send_placement_reminders::class;

        // Panne à la seconde écriture : la relance est notée, la mise en file échoue.
        $this->assertTrue(failing_database::run(2, function () use ($stage, $cm, $theme) {
            placement_notifier::reminders($stage, $cm, $theme);
        }));
        $this->assertSame(0, (int) $DB->get_field('stage_theme', 'placementremindertime', ['id' => $theme->id]));
        $this->assertCount(0, \core\task\manager::get_adhoc_tasks($class));

        // Sans panne : notée, en file, et envoyée par la tâche.
        $this->assertSame(1, placement_notifier::reminders($stage, $cm, $theme));
        $this->assertGreaterThan(0, (int) $DB->get_field('stage_theme', 'placementremindertime', ['id' => $theme->id]));
        $this->assertCount(1, \core\task\manager::get_adhoc_tasks($class));
        $sink = $this->redirectEmails();
        ob_start();
        $this->runAdhocTasks($class);
        ob_end_clean();
        $this->assertSame([$student->email], array_column($sink->get_messages(), 'to'));
        $sink->close();
    }
}
