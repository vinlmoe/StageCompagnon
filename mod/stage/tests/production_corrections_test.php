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

defined('MOODLE_INTERNAL') || die();

global $CFG;
require_once($CFG->dirroot . '/mod/stage/locallib.php');

/**
 * Corrections de l'analyse avant mise en production, hors signature électronique (version
 * 2026120400) : import CSV en Windows-1252, question de recoupement des formulaires de convention,
 * homonymes de l'import StageVet, types de fichier du rapport.
 *
 * @package    mod_stage
 * @copyright  2026 Sébastien Lefebvre
 * @license    http://www.gnu.org/copyleft/gpl.html GNU GPL v3 or later
 * @covers     \mod_stage\local\csv_importer
 * @covers     \mod_stage\local\import_preview
 * @covers     \mod_stage\form\overlap_confirmation
 */
final class production_corrections_test extends \advanced_testcase {
    /**
     * Import CSV enregistré par Excel (Windows-1252) dont une ligne recoupe un stage existant : le
     * fichier gardé pour la confirmation est en UTF-8, la ligne confirmée garde ses accents.
     */
    public function test_confirmed_csv_line_keeps_accents(): void {
        global $DB;

        $this->resetAfterTest();
        $this->setAdminUser();
        $generator = $this->getDataGenerator();
        $course = $generator->create_course();
        $stage = $generator->create_module('stage', ['course' => $course, 'currentstudyyear' => 3]);
        $context = \context_module::instance($stage->cmid);
        $student = $generator->create_user(['email' => 'camille@example.test']);
        $generator->enrol_user($student->id, $course->id, 'student');
        $plugingenerator = $generator->get_plugin_generator('mod_stage');
        $plugingenerator->create_theme($stage, ['name' => 'Clinique']);
        $other = $plugingenerator->create_theme($stage, ['name' => 'Autre']);
        $plugingenerator->create_entry($stage, $student->id, $other, [
            'datestart' => make_timestamp(2026, 2, 3), 'dateend' => make_timestamp(2026, 2, 8), 'studyyear' => 3,
        ]);

        $raw = mb_convert_encoding(
            "email;theme;structure;datestart;dateend;duration\n"
            . "camille@example.test;Clinique;Clinique vétérinaire;2026-02-01;2026-02-05;5\n",
            'Windows-1252',
            'UTF-8'
        );
        $this->assertFalse(mb_check_encoding($raw, 'UTF-8'));
        // Ce que fait import.php : conversion à la lecture, puis rangement jusqu'à la confirmation.
        $csv = \mod_stage\local\csv_importer::to_utf8($raw);
        $this->assertStringContainsString('Clinique vétérinaire', $csv);
        $this->assertSame($csv, \mod_stage\local\csv_importer::to_utf8($csv));
        $first = \mod_stage\local\csv_importer::entries($stage, $context, $csv)['results'];
        $this->assertEquals([2], array_keys($first->probableduplicates));

        \mod_stage\local\import_preview::set('csv', (int) $stage->id, [
            'content' => $csv,
            'lines' => array_map(fn($duplicate) => array_keys($duplicate->candidates), $first->probableduplicates),
            'createdlines' => $first->createdlines,
        ]);
        $pending = \mod_stage\local\import_preview::get('csv', (int) $stage->id);
        $second = \mod_stage\local\csv_importer::entries(
            $stage,
            $context,
            (string) $pending['content'],
            [2],
            [2 => 1],
            $pending['lines'],
            $pending['createdlines']
        )['results'];
        \mod_stage\local\import_preview::delete('csv', (int) $stage->id);
        $this->assertSame(1, $second->created);
        $structures = $DB->get_fieldset_select('stage_entry', 'structure', 'userid = ?', [$student->id]);
        $this->assertContains('Clinique vétérinaire', $structures);
    }

    /**
     * Une prévisualisation ne se confirme qu'avec son identifiant : les choix faits sur la page
     * d'un fichier ne s'appliquent pas à un autre fichier analysé depuis (import StageVet compris).
     */
    public function test_preview_is_bound_to_its_page(): void {
        $this->resetAfterTest();
        $this->setAdminUser();
        \mod_stage\local\import_preview::set('stagevet', 1, ['content' => 'a']);
        $firstid = \mod_stage\local\import_preview::id('stagevet', 1);
        // Passe suivante du même fichier : l'identifiant est gardé.
        $pending = \mod_stage\local\import_preview::get('stagevet', 1);
        \mod_stage\local\import_preview::set('stagevet', 1, $pending);
        $this->assertSame($firstid, \mod_stage\local\import_preview::id('stagevet', 1));
        $this->assertTrue(\mod_stage\local\import_preview::matches($pending, $firstid));
        // Autre fichier, dans un autre onglet.
        \mod_stage\local\import_preview::set('stagevet', 1, ['content' => 'b']);
        $pending = \mod_stage\local\import_preview::get('stagevet', 1);
        $this->assertFalse(\mod_stage\local\import_preview::matches($pending, $firstid));
        $this->assertFalse(\mod_stage\local\import_preview::matches($pending, ''));
        \mod_stage\local\import_preview::delete('stagevet', 1);
    }

    /**
     * Le rapport de stage n'accepte que des documents, tableaux, présentations, images et archives.
     */
    public function test_report_accepts_documents_only(): void {
        $types = stage_report_accepted_types();
        $this->assertContains('.pdf', $types);
        $this->assertContains('.docx', $types);
        foreach (['.html', '.htm', '.svg', '.js', '.php', '.exe', '*'] as $refused) {
            $this->assertNotContains($refused, $types);
        }
    }
}
