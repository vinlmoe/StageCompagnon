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

namespace mod_stagesynthesis;

defined('MOODLE_INTERNAL') || die();

global $CFG;
require_once($CFG->dirroot . '/mod/stagesynthesis/locallib.php');
require_once($CFG->dirroot . '/mod/stage/locallib.php');

/**
 * Actions à mener et alerte des conventions non signées sur la page de synthèse de l'enseignant
 * référent, reprises de la page des actions DEVE de mod_stage.
 *
 * @package    mod_stagesynthesis
 * @copyright  2026 Sébastien Lefebvre
 * @license    http://www.gnu.org/copyleft/gpl.html GNU GPL v3 or later
 * @covers     ::stagesynthesis_get_action_rows
 * @covers     ::stagesynthesis_render_convention_alerts
 * @covers     ::stagesynthesis_render_actions
 */
final class action_rows_test extends \advanced_testcase {
    /**
     * Seules les actions que l'enseignant peut réaliser lui-même, sur ses seuls étudiants, classées
     * par priorité ; l'alerte, elle, signale toute convention non signée de ses étudiants, quel que
     * soit celui qu'elle attend.
     */
    public function test_action_rows_and_alerts(): void {
        global $DB;
        $this->resetAfterTest();
        $gen = $this->getDataGenerator();
        $course = $gen->create_course();
        $stage = $gen->create_module('stage', ['course' => $course]);
        $synthesis = $gen->create_module('stagesynthesis', ['course' => $gen->create_course()]);
        $stagegen = $gen->get_plugin_generator('mod_stage');
        $theme = $stagegen->create_theme($stage);
        $teacher = $gen->create_user();
        $gen->enrol_user($teacher->id, $course->id, 'teacher');

        $today = usergetmidnight(time());
        $newentry = function (array $fields, bool $assigned = true) use ($gen, $course, $stage, $stagegen, $theme, $teacher) {
            global $DB;
            $student = $gen->create_user();
            $gen->enrol_user($student->id, $course->id, 'student');
            if ($assigned) {
                $stagegen->assign_teacher($stage, $student->id, $teacher->id);
            }
            $entry = $stagegen->create_entry($stage, $student->id, $theme);
            foreach ($fields as $field => $value) {
                $DB->set_field('stage_entry', $field, $value, ['id' => $entry->id]);
            }
            return $DB->get_record('stage_entry', ['id' => $entry->id], '*', MUST_EXIST);
        };

        $toevaluate = $newentry([
            'status' => STAGE_STATUS_EVAL_ETUDIANT, 'conventionstatus' => STAGE_CONVENTION_SIGNED,
            'datestart' => $today - 40 * DAYSECS, 'dateend' => $today - 30 * DAYSECS,
        ]);
        // Demande de convention à valider par le référent, stage dans deux jours : urgent.
        $tovalidate = $newentry([
            'conventionstatus' => STAGE_CONVENTION_TEACHERPENDING,
            'datestart' => $today + 2 * DAYSECS, 'dateend' => $today + 20 * DAYSECS,
        ]);
        // Convention à demander par l'étudiant : signalée en alerte, mais pas une action de l'enseignant.
        $imminent = $newentry(['datestart' => $today + 2 * DAYSECS, 'dateend' => $today + 20 * DAYSECS]);
        $validated = $newentry(['status' => STAGE_STATUS_VALIDE_DEVE, 'conventionstatus' => STAGE_CONVENTION_SIGNED]);
        $notmine = $newentry(['datestart' => $today + 2 * DAYSECS, 'dateend' => $today + 20 * DAYSECS], false);

        stagesynthesis_set_links($synthesis->id, [$stage->cmid]);
        $activelinks = stagesynthesis_get_active_links($synthesis->id, $teacher->id);

        $rows = stagesynthesis_get_action_rows($activelinks, $teacher->id);
        $this->assertSame([(int) $tovalidate->id, (int) $toevaluate->id], array_map(fn($row) => (int) $row->id, $rows));
        $this->assertSame(STAGE_ACTION_PRIORITY_URGENT, $rows[0]->priority);
        $this->assertSame(['conventionvalidate'], $rows[0]->pendingactions);
        $this->assertSame(['teachereval'], $rows[1]->pendingactions);

        $cm = get_coursemodule_from_instance('stagesynthesis', $synthesis->id);
        $alerts = stagesynthesis_render_convention_alerts($activelinks, $cm);
        $this->assertStringContainsString(fullname($DB->get_record('user', ['id' => $imminent->userid])), $alerts);
        $this->assertStringContainsString(fullname($DB->get_record('user', ['id' => $tovalidate->userid])), $alerts);
        $this->assertStringNotContainsString(fullname($DB->get_record('user', ['id' => $notmine->userid])), $alerts);

        // Chaque action a son bouton ; l'étudiant qui doit seul agir n'apparaît pas.
        $html = stagesynthesis_render_actions($rows, $cm, new \moodle_url('/mod/stagesynthesis/dashboard.php'), 0);
        $this->assertStringContainsString('/mod/stage/teacher.php', $html);
        $this->assertStringContainsString('/mod/stage/convention_teacher_validate.php', $html);
        $this->assertStringNotContainsString(fullname($DB->get_record('user', ['id' => $imminent->userid])), $html);
        $this->assertStringNotContainsString(fullname($DB->get_record('user', ['id' => $validated->userid])), $html);
    }
}
