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

use mod_stage\local\csv_importer;
use mod_stage\local\historical_importer;
use mod_stage\local\placement_notifier;

defined('MOODLE_INTERNAL') || die();

global $CFG;
require_once($CFG->dirroot . '/mod/stage/locallib.php');
require_once($CFG->libdir . '/pdflib.php');

/**
 * Corrections issues de la relecture avant mise en production
 * (docs/audit/relecture-avant-production.tex).
 *
 * @package    mod_stage
 * @copyright  2026 Sébastien Lefebvre
 * @license    http://www.gnu.org/copyleft/gpl.html GNU GPL v3 or later
 * @covers     ::stage_convention_entry_year
 * @covers     ::stage_build_convention_pdf
 * @covers     ::stage_bulk_validate_entries
 * @covers     ::stage_placement_run_matching
 * @covers     ::stage_placement_missing_wishes
 * @covers     ::stage_placement_replay_round
 * @covers     ::stage_apply_tutor_eval
 * @covers     ::stage_tutor_eval_closed
 * @covers     ::stage_convention_can_be_generated
 * @covers     ::stage_render_entry_management_actions
 * @covers     ::stage_get_enrolled_students
 * @covers     ::stage_get_entries_needing_convention_reminder
 * @covers     ::stage_save_convention_detail
 * @covers     ::stage_dataformat_escaper
 * @covers     \mod_stage\local\placement_notifier
 * @covers     \mod_stage\local\csv_importer
 * @covers     \mod_stage\local\historical_importer
 * @covers     \mod_stage\privacy\provider
 * @covers     \mod_stage\task\run_placement_matching
 */
final class prerelease_corrections_test extends \advanced_testcase {
    /**
     * Activité, étudiant inscrit, enseignant référent et thématique.
     *
     * @param array $themerecord Réglages de la thématique.
     * @return array [stdClass $stage, \context_module $context, stdClass $student, stdClass $teacher,
     *               stdClass $theme, \mod_stage_generator $generator, stdClass $course]
     */
    private function fixture(array $themerecord = []): array {
        $this->resetAfterTest();
        $this->setAdminUser();
        $gen = $this->getDataGenerator();
        $course = $gen->create_course();
        $stage = $gen->create_module('stage', ['course' => $course, 'currentstudyyear' => 3]);
        $context = \context_module::instance($stage->cmid);
        $student = $gen->create_user(['email' => 'student@example.com']);
        $teacher = $gen->create_user(['email' => 'teacher@example.com']);
        $gen->enrol_user($student->id, $course->id, 'student');
        $gen->enrol_user($teacher->id, $course->id, 'editingteacher');
        /** @var \mod_stage_generator $generator */
        $generator = $gen->get_plugin_generator('mod_stage');
        $theme = $generator->create_theme($stage, $themerecord + ['name' => 'Clinique']);
        $generator->assign_teacher($stage, $student->id, $teacher->id);
        return [$stage, $context, $student, $teacher, $theme, $generator, $course];
    }

    /**
     * Thématique à organismes proposés : A (1 place), B (1 place), C (2 places), et des étudiants.
     *
     * @param int $count Nombre d'étudiants inscrits.
     * @return array [$stage, $theme, [$a, $b, $c], $students, $course]
     */
    private function placement_fixture(int $count): array {
        $this->resetAfterTest();
        $gen = $this->getDataGenerator();
        $course = $gen->create_course();
        $stage = $gen->create_module('stage', ['course' => $course->id]);
        /** @var \mod_stage_generator $stagegen */
        $stagegen = $gen->get_plugin_generator('mod_stage');
        $theme = $stagegen->create_theme($stage, [
            'name' => 'Clinique rurale', 'placementenabled' => 1, 'placementchoices' => 2,
            'placementdeadline' => time() + DAYSECS,
        ]);
        $offers = [
            $stagegen->create_placement_offer($theme, ['name' => 'Clinique A', 'places' => 1]),
            $stagegen->create_placement_offer($theme, ['name' => 'Clinique B', 'places' => 1]),
            $stagegen->create_placement_offer($theme, ['name' => 'Clinique C', 'places' => 2]),
        ];
        $students = [];
        for ($i = 0; $i < $count; $i++) {
            $students[] = $gen->create_and_enrol($course, 'student');
        }
        return [$stage, $theme, $offers, $students, $course];
    }

    /**
     * Relit une thématique.
     *
     * @param \stdClass $theme
     * @return \stdClass
     */
    private function reload_theme(\stdClass $theme): \stdClass {
        global $DB;
        return $DB->get_record('stage_theme', ['id' => $theme->id], '*', MUST_EXIST);
    }

    /**
     * Point 12 : la trace d'un tour garde tous les vœux, même au-delà de 255 caractères, et la
     * vérification du tour le retrouve à l'identique.
     */
    public function test_draw_trace_keeps_long_wish_lists(): void {
        global $DB;
        [, $theme, $offers, [$s1, $s2]] = $this->placement_fixture(2);
        $stagegen = $this->getDataGenerator()->get_plugin_generator('mod_stage');
        for ($i = 0; $i < 120; $i++) {
            $offers[] = $stagegen->create_placement_offer($theme, ['name' => 'Organisme ' . $i, 'places' => 1]);
        }
        $DB->set_field('stage_theme', 'placementchoices', count($offers), ['id' => $theme->id]);
        $theme = $this->reload_theme($theme);
        $ids = array_map(fn($offer) => (int) $offer->id, $offers);
        // Le premier vœu des deux étudiants est le même : le second est placé sur son dernier vœu.
        $last = array_pop($ids);
        array_unshift($ids, $last);
        $this->assertNull(stage_placement_save_wishes($theme, $s1->id, $ids));
        $this->assertNull(stage_placement_save_wishes($theme, $s2->id, array_merge([$last], array_reverse(array_slice($ids, 1)))));

        $result = stage_placement_run_matching($theme, [$s1->id, $s2->id]);
        $draw = $DB->get_record('stage_placement_draw', ['roundid' => $result->roundid, 'userid' => $s1->id], '*', MUST_EXIST);
        $this->assertGreaterThan(255, strlen($draw->wishes));
        $this->assertSame(implode(',', $ids), $draw->wishes);
        $this->assertTrue(stage_placement_replay_round($result->roundid)->identical);
    }
}
