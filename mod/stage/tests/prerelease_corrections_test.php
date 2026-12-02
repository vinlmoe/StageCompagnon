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
     * M1 : la convention imprime l'année que l'étudiant a choisie pour son stage, et non la borne
     * basse de la thématique ; l'ancienne valeur ne sert que si l'année manque.
     */
    public function test_convention_prints_the_student_study_year(): void {
        global $DB;
        [$stage, $context, $student, , $theme, $generator] = $this->fixture(['minstudyyear' => 2, 'maxstudyyear' => 4]);
        $entry = $generator->create_entry($stage, $student->id, $theme, ['studyyear' => 4]);

        $this->assertSame(4, stage_convention_entry_year($entry, $theme));
        $this->assertSame(2, stage_convention_entry_year((object) ['studyyear' => 0], $theme));
        $this->assertSame(0, stage_convention_entry_year((object) ['studyyear' => 0], null));

        // Le PDF lui-même porte « A4 » en case A.
        $templateid = $DB->insert_record('stage_convention_template', (object) [
            'stageid' => $stage->id, 'name' => 'Gabarit', 'lang' => 'en', 'timecreated' => time(), 'timemodified' => time(),
        ]);
        $pdf = new \pdf();
        $pdf->AddPage();
        $pdf->Write(10, 'Articles');
        get_file_storage()->create_file_from_string([
            'contextid' => $context->id, 'component' => 'mod_stage', 'filearea' => 'conventiontemplate',
            'itemid' => $templateid, 'filepath' => '/', 'filename' => 'articles.pdf',
        ], $pdf->Output('', 'S'));
        $DB->set_field('stage_entry', 'conventiontemplateid', $templateid, ['id' => $entry->id]);
        $entry = $DB->get_record('stage_entry', ['id' => $entry->id], '*', MUST_EXIST);

        $result = stage_build_convention_pdf($stage, $entry, $context);
        $this->assertNull($result['error']);
        $text = $this->pdf_text($result['pdf']->Output('', 'S'));
        $this->assertStringContainsString('A4 - ', $text);
        $this->assertStringNotContainsString('A2 - ', $text);
    }

    /**
     * Texte d'un PDF produit par TCPDF (flux décompressés, chaînes UTF-16 ramenées en UTF-8).
     *
     * @param string $pdf
     * @return string
     */
    private function pdf_text(string $pdf): string {
        $text = '';
        preg_match_all('/stream\r?\n(.*?)\r?\nendstream/s', $pdf, $streams);
        foreach ($streams[1] as $stream) {
            $content = @zlib_decode($stream);
            $text .= ($content === false ? $stream : $content) . "\n";
        }
        $decoded = '';
        preg_match_all('/\((.*?)(?<!\\\\)\)\]?\s*T[jJ]/s', $text, $strings);
        foreach ($strings[1] as $string) {
            $decoded .= \core_text::convert(stripcslashes($string), 'UTF-16BE', 'UTF-8') . "\n";
        }
        return $decoded;
    }

    /**
     * M2 : la validation groupée laisse intact un stage déjà validé un par un (durée retenue,
     * commentaire, auteur, date) et ne le compte pas.
     */
    public function test_bulk_validation_skips_already_validated_entries(): void {
        global $DB;
        [$stage, , $student, $teacher, $theme, $generator] = $this->fixture();
        $validated = $generator->create_entry($stage, $student->id, $theme, ['declaredduration' => 10]);
        $open = $generator->create_entry($stage, $student->id, $theme, [
            'declaredduration' => 5, 'datestart' => make_timestamp(2026, 5, 1), 'dateend' => make_timestamp(2026, 5, 7),
        ]);
        stage_apply_deve_validation($validated, $teacher->id, 8, 'Deux jours non retenus');
        $DB->set_field('stage_entry', 'devetime', 1000, ['id' => $validated->id]);

        $count = stage_bulk_validate_entries($stage, [$validated->id, $open->id], get_admin()->id);

        $this->assertSame(1, $count);
        $kept = $DB->get_record('stage_entry', ['id' => $validated->id], '*', MUST_EXIST);
        $this->assertEquals(8, $kept->retainedduration);
        $this->assertEquals('Deux jours non retenus', $kept->devecomment);
        $this->assertEquals($teacher->id, $kept->deveuserid);
        $this->assertEquals(1000, $kept->devetime);
        $this->assertEquals(STAGE_STATUS_VALIDE_DEVE, $DB->get_field('stage_entry', 'status', ['id' => $open->id]));
    }

    /**
     * M3 : l'annonce d'un appariement est mise en file avec le tour, dans la même transaction ; un
     * tour annulé n'en laisse aucune.
     */
    public function test_matching_queues_its_announcement_in_the_same_transaction(): void {
        global $DB;
        // Une vraie annulation de transaction : sans cela, celle du test l'englobe et l'annulation
        // n'est que différée à la fin du test.
        $this->preventResetByRollback();
        [, $theme, [$a, $b], [$s1, $s2]] = $this->placement_fixture(2);
        stage_placement_save_wishes($theme, $s1->id, [$a->id, $b->id]);
        stage_placement_save_wishes($theme, $s2->id, [$a->id, $b->id]);
        $class = \mod_stage\task\notify_placement_results::class;

        // Transaction englobante annulée : ni tour, ni annonce.
        $transaction = $DB->start_delegated_transaction();
        stage_placement_run_matching($theme, [$s1->id, $s2->id], false, null, true);
        $this->assertCount(1, \core\task\manager::get_adhoc_tasks($class));
        try {
            $transaction->rollback(new \moodle_exception('test'));
        } catch (\moodle_exception $e) {
            $this->assertSame('test', $e->errorcode);
        }
        $this->assertSame(0, $DB->count_records('stage_placement_round', ['themeid' => $theme->id]));
        $this->assertCount(0, \core\task\manager::get_adhoc_tasks($class));

        // Tour validé : l'annonce part par le cron, à chacun.
        stage_placement_run_matching($theme, [$s1->id, $s2->id], false, null, true);
        $tasks = \core\task\manager::get_adhoc_tasks($class);
        $this->assertCount(1, $tasks);
        $sink = $this->redirectEmails();
        ob_start();
        reset($tasks)->execute();
        ob_end_clean();
        $this->assertSame(2, $sink->count());
    }

    /**
     * M4 : après la réouverture des vœux, un étudiant dont tous les vœux portent sur des organismes
     * complets est compté incomplet, relancé et averti sur sa page ; le second tour le place sur
     * l'organisme qu'il classe ensuite.
     */
    public function test_reopened_campaign_flags_wishes_on_full_offers(): void {
        global $DB, $PAGE;
        [$stage, $theme, [$a, $b, $c], [$s1, $s2, $s3]] = $this->placement_fixture(3);
        foreach ([$s1, $s2, $s3] as $student) {
            stage_placement_save_wishes($theme, $student->id, [$a->id, $b->id]);
        }
        stage_placement_run_matching($theme, [$s1->id, $s2->id, $s3->id]);
        $this->assertFalse(stage_placement_get_assignment($theme->id, $s3->id));

        // Réouverture (voir theme_edit.php) : C seul est encore proposable.
        $DB->set_field('stage_theme', 'placementmatchedtime', 0, ['id' => $theme->id]);
        $theme = $this->reload_theme($theme);
        $wishable = stage_placement_wishable_offers($theme);
        $this->assertSame([(int) $c->id], array_keys($wishable));
        $wishes = stage_placement_get_wishes($theme->id, $s3->id);
        $this->assertCount(2, $wishes, 'les vœux du premier tour sont toujours enregistrés');
        $this->assertSame(1, stage_placement_missing_wishes($theme, $wishes, $wishable));
        $this->assertSame(0, stage_placement_missing_wishes($theme, [(int) $c->id], $wishable));

        // Relance : l'étudiant est visé, les affectés non.
        $cm = get_coursemodule_from_instance('stage', $stage->id, 0, false, MUST_EXIST);
        $sink = $this->redirectEmails();
        $this->assertSame(1, placement_notifier::reminders($stage, $cm, $theme));
        ob_start();
        $this->runAdhocTasks(\mod_stage\task\send_placement_reminders::class);
        ob_end_clean();
        $this->assertSame([$s3->email], array_column($sink->get_messages(), 'to'));

        // Encart de sa page « Mes stages ».
        $PAGE->set_url('/mod/stage/view.php', ['id' => $cm->id]);
        $this->setUser($s3);
        $html = \mod_stage\output\placement_view::student_section($stage, $cm, $s3->id);
        $this->assertStringContainsString(get_string('placementwishesmissing', 'mod_stage', 1), $html);

        // Vœux refaits : le second tour le place sur C, au rang 1 de ses vœux.
        $this->assertNull(stage_placement_save_wishes($theme, $s3->id, [$c->id]));
        $result = stage_placement_run_matching($theme);
        $this->assertEquals([$s3->id => $c->id], $result->assigned);
        $this->assertEquals(1, stage_placement_get_assignment($theme->id, $s3->id)->wishrank);
    }

    /**
     * Point 6 : le lien du maître de stage n'enregistre plus rien une fois son évaluation
     * contournée par la DEVE, ou le stage validé par elle.
     */
    public function test_tutor_eval_refused_after_bypass_or_validation(): void {
        global $DB;
        [$stage, , $student, , $theme, $generator] = $this->fixture();
        $withstatus = function (array $record, int $status) use ($DB, $generator, $stage, $student, $theme) {
            $entry = $generator->create_entry($stage, $student->id, $theme, $record);
            $DB->set_field('stage_entry', 'status', $status, ['id' => $entry->id]);
            return $DB->get_record('stage_entry', ['id' => $entry->id], '*', MUST_EXIST);
        };
        $entry = $withstatus([], STAGE_STATUS_EVAL_ETUDIANT);

        $this->assertFalse(stage_tutor_eval_closed($entry));
        $this->assertTrue(stage_bypass_tutor_eval($entry));
        $entry = $DB->get_record('stage_entry', ['id' => $entry->id], '*', MUST_EXIST);
        $this->assertTrue(stage_tutor_eval_closed($entry));
        $this->assertFalse(stage_apply_tutor_eval($entry, 'Trop tard'));
        $this->assertNotNull(stage_submit_tutor_eval($entry, [], [], 'Trop tard'));
        $this->assertEmpty($DB->get_field('stage_entry', 'tutortime', ['id' => $entry->id]));

        $other = $withstatus(
            ['datestart' => make_timestamp(2026, 6, 1), 'dateend' => make_timestamp(2026, 6, 5)],
            STAGE_STATUS_VALIDE_DEVE
        );
        $this->assertTrue(stage_tutor_eval_closed($other));
        $this->assertFalse(stage_apply_tutor_eval($other, 'Trop tard'));

        // Le cas ordinaire n'a pas changé.
        $open = $withstatus(
            ['datestart' => make_timestamp(2026, 7, 1), 'dateend' => make_timestamp(2026, 7, 5)],
            STAGE_STATUS_EVAL_ETUDIANT
        );
        $this->assertTrue(stage_apply_tutor_eval($open, 'Très bien'));
    }

    /**
     * Point 7 : « Générer la convention » n'est proposé que pour une convention éditée, pas pour
     * une demande en attente de l'enseignant référent, une convention StageVet ou une dispense
     * (constantes non ordonnées), ni pour une convention dûment signée, qui ne se régénère plus.
     */
    public function test_generate_convention_only_for_edited(): void {
        global $PAGE;
        [$stage, $context, $student, , $theme, $generator] = $this->fixture();
        $cm = get_coursemodule_from_instance('stage', $stage->id, 0, false, MUST_EXIST);
        $PAGE->set_url(new \moodle_url('/mod/stage/view.php', ['id' => $cm->id]));
        $entry = $generator->create_entry($stage, $student->id, $theme);
        $rights = (object) ['register' => true, 'validatedeve' => false, 'assignedteacher' => false, 'viewdetail' => true];
        $label = get_string('generateconvention', 'mod_stage');

        $expected = [
            STAGE_CONVENTION_REJECTED => false, STAGE_CONVENTION_NONE => false, STAGE_CONVENTION_REQUESTED => false,
            STAGE_CONVENTION_EDITED => true, STAGE_CONVENTION_SIGNED => false, STAGE_CONVENTION_STAGEVET => false,
            STAGE_CONVENTION_TEACHERPENDING => false, STAGE_CONVENTION_EXEMPT => false,
        ];
        foreach ($expected as $status => $allowed) {
            $this->assertSame($allowed, stage_convention_can_be_generated($status), "statut $status");
            $entry->conventionstatus = $status;
            $html = stage_render_entry_management_actions($entry, $cm, $context, $rights);
            $this->assertSame($allowed, strpos($html, $label) !== false, "bouton, statut $status");
        }
    }

    /**
     * Point 8 : une partie du classeur plus grande que le plafond est refusée avant d'être lue.
     */
    public function test_xlsx_part_size_is_capped(): void {
        $this->resetAfterTest();
        $path = make_request_directory() . '/bomb.xlsx';
        $zip = new \ZipArchive();
        $zip->open($path, \ZipArchive::CREATE);
        $zip->addFromString('xl/sharedStrings.xml', str_repeat('0', 4096));
        $zip->close();

        $zip = new \ZipArchive();
        $zip->open($path);
        $method = new \ReflectionMethod(historical_importer::class, 'read_part');
        $method->setAccessible(true);
        $this->assertSame(4096, strlen($method->invoke(null, $zip, 'xl/sharedStrings.xml', 5000)));
        $this->assertFalse($method->invoke(null, $zip, 'xl/absent.xml', 5000));
        try {
            $method->invoke(null, $zip, 'xl/sharedStrings.xml', 1000);
            $this->fail('Une partie trop grande doit être refusée.');
        } catch (\moodle_exception $e) {
            $this->assertSame('historicalimporttoolarge', $e->errorcode);
        }
        $zip->close();
    }

    /**
     * Point 10 : l'échappement partagé des exports neutralise les formules des tableurs (sur les
     * versions de Moodle qui ne le font pas elles-mêmes) et échappe le HTML.
     */
    public function test_dataformat_escaper(): void {
        $csv = stage_dataformat_escaper('csv');
        $coreescapes = method_exists(\core\dataformat::class, 'escape_spreadsheet_formula');
        $this->assertSame($coreescapes ? '=SUM(A1)' : "'=SUM(A1)", $csv('=SUM(A1)'));
        $this->assertSame('Clinique', $csv('Clinique'));
        $this->assertSame(3, $csv(3));
        $this->assertSame('&lt;b&gt;', stage_dataformat_escaper('html')('<b>'));
    }

    /**
     * Point 11 : un étudiant à l'inscription suspendue ne prend pas de place à l'appariement et
     * n'est pas relancé ; les autres listes gardent toutes les inscriptions.
     */
    public function test_suspended_enrolment_is_left_out_of_matching_and_reminders(): void {
        global $DB;
        [$stage, $theme, [$a, $b], [$s1], $course] = $this->placement_fixture(1);
        $suspended = $this->getDataGenerator()->create_user();
        $this->getDataGenerator()->enrol_user($suspended->id, $course->id, 'student', 'manual', 0, 0, ENROL_USER_SUSPENDED);
        $lazy = $this->getDataGenerator()->create_user();
        $this->getDataGenerator()->enrol_user($lazy->id, $course->id, 'student', 'manual', 0, 0, ENROL_USER_SUSPENDED);
        stage_placement_save_wishes($theme, $suspended->id, [$a->id, $b->id]);
        stage_placement_save_wishes($theme, $s1->id, [$a->id, $b->id]);

        $cm = get_coursemodule_from_instance('stage', $stage->id, 0, false, MUST_EXIST);
        $context = \context_module::instance($cm->id);
        $this->assertArrayHasKey($suspended->id, stage_get_enrolled_students($context));
        $this->assertArrayNotHasKey($suspended->id, stage_get_enrolled_students($context, true));

        $sink = $this->redirectEmails();
        $this->assertSame(0, placement_notifier::reminders($stage, $cm, $theme), 'ni le suspendu sans vœux, ni les autres');
        $sink->close();

        $result = stage_placement_run_matching($theme, [$suspended->id, $s1->id]);
        $this->assertEquals([$s1->id => $a->id], $result->assigned);
        $this->assertSame([], $result->unassigned);
        $this->assertFalse($DB->record_exists('stage_placement_draw', ['userid' => $suspended->id]));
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

    /**
     * Point 13 : un second lancement soumis depuis un état périmé (double clic, autre onglet) est
     * refusé sous le verrou ; un tour complémentaire lancé en connaissant le dernier tour passe.
     */
    public function test_stale_matching_submission_is_refused(): void {
        global $DB;
        [, $theme, [$a, $b, $c], [$s1, $s2, $s3]] = $this->placement_fixture(3);
        stage_placement_save_wishes($theme, $s1->id, [$a->id, $b->id]);
        stage_placement_save_wishes($theme, $s2->id, [$a->id, $b->id]);
        $this->assertSame(0, stage_placement_last_round_id($theme->id));

        $first = stage_placement_run_matching($theme, null, false, get_admin()->id, true, 0);
        $this->assertFalse($first->stale);
        $this->assertSame($first->roundid, stage_placement_last_round_id($theme->id));

        // Même formulaire envoyé une seconde fois : refusé, sans tour ni courriel supplémentaires.
        $second = stage_placement_run_matching($theme, null, false, get_admin()->id, true, 0);
        $this->assertTrue($second->stale);
        $this->assertTrue($second->skipped);
        $this->assertSame(1, $DB->count_records('stage_placement_round', ['themeid' => $theme->id]));
        $this->assertCount(1, \core\task\manager::get_adhoc_tasks(\mod_stage\task\notify_placement_results::class));

        // Tour complémentaire voulu, depuis la page rechargée.
        stage_placement_save_wishes($this->reload_theme($theme), $s3->id, [$c->id, $a->id]);
        $third = stage_placement_run_matching($theme, null, false, get_admin()->id, false, $first->roundid);
        $this->assertFalse($third->stale);
        $this->assertSame(2, $DB->count_records('stage_placement_round', ['themeid' => $theme->id]));
    }

    /**
     * Point 14 : une activité masquée ne relance pas les conventions non signées.
     */
    public function test_convention_reminders_skip_hidden_activity(): void {
        [$stage, , $student, , $theme, $generator] = $this->fixture();
        $entry = $generator->create_entry($stage, $student->id, $theme, [
            'datestart' => time() + 3 * DAYSECS, 'dateend' => time() + 10 * DAYSECS,
            'conventionstatus' => STAGE_CONVENTION_REQUESTED,
        ]);
        $this->assertArrayHasKey($entry->id, stage_get_entries_needing_convention_reminder());

        set_coursemodule_visible($stage->cmid, 0);
        $this->assertArrayNotHasKey($entry->id, stage_get_entries_needing_convention_reminder());
    }

    /**
     * Point 16 : deux enregistrements du détail de convention d'une saisie n'en font qu'une ligne.
     */
    public function test_convention_detail_is_saved_once(): void {
        global $DB;
        [$stage, , $student, , $theme, $generator] = $this->fixture();
        $entry = $generator->create_entry($stage, $student->id, $theme);
        stage_save_convention_detail($entry->id, (object) ['studentaddress' => '1 rue A', 'yearsituation' => 'normal']);
        stage_save_convention_detail($entry->id, (object) ['studentaddress' => '2 rue B', 'yearsituation' => 'normal']);
        stage_set_entry_stagetype($entry->id, 'complementaire');
        $this->assertSame(1, $DB->count_records('stage_convention_detail', ['entryid' => $entry->id]));
        $detail = stage_get_convention_detail($entry->id);
        $this->assertSame('2 rue B', $detail->studentaddress);
        $this->assertSame('complementaire', $detail->stagetype);
    }

    /**
     * Point 17 : une adresse portée par plusieurs comptes ne désigne personne, à l'import des stages
     * comme à celui des référents ; la ligne est en erreur.
     */
    public function test_csv_imports_refuse_shared_addresses(): void {
        global $CFG;
        [$stage, $context, $student, $teacher, , , $course] = $this->fixture();
        $CFG->allowaccountssameemail = 1;
        $twin = $this->getDataGenerator()->create_user(['email' => 'student@example.com']);
        $this->getDataGenerator()->enrol_user($twin->id, $course->id, 'student');

        $result = csv_importer::entries($stage, $context, "email;theme;structure;datestart;dateend;duration\n"
            . "student@example.com;Clinique;Clinique du Lac;2026-03-01;2026-03-05;5\n");
        $this->assertSame(0, $result['results']->created);
        $this->assertSame(
            [get_string('importerrorsharedemail', 'mod_stage', (object) ['line' => 2, 'email' => 'student@example.com'])],
            $result['results']->errors
        );

        $other = $this->getDataGenerator()->create_user(['email' => 'other@example.com']);
        $this->getDataGenerator()->enrol_user($other->id, $course->id, 'student');
        $teachertwin = $this->getDataGenerator()->create_user(['email' => 'teacher@example.com']);
        $this->getDataGenerator()->enrol_user($teachertwin->id, $course->id, 'editingteacher');
        $result = csv_importer::teachers($stage, $context, "studentemail;teacher1email;teacher2email\n"
            . "student@example.com;;\n"
            . "other@example.com;teacher@example.com;\n");
        $this->assertSame(0, $result['results']->assigned);
        $this->assertCount(2, $result['results']->errors);
        $this->assertStringContainsString('student@example.com', $result['results']->errors[0]);
        $this->assertStringContainsString('teacher@example.com', $result['results']->errors[1]);
        $this->assertArrayHasKey($teacher->id, stage_get_student_teachers($stage->id, $student->id), 'attribution conservée');
        $this->assertEmpty(stage_get_student_teachers($stage->id, $other->id));
    }

    /**
     * M5 (décision de l'auteur) : effacer les données d'un membre de la DEVE le dissocie des stages
     * d'autrui sans rien retirer du dossier de l'étudiant (commentaire, date de validation, motif
     * d'annulation, date de signature).
     */
    public function test_privacy_staff_deletion_only_dissociates(): void {
        global $DB;
        [$stage, $context, $student, , $theme, $generator] = $this->fixture();
        $deve = $this->getDataGenerator()->create_user();
        $validated = $generator->create_entry($stage, $student->id, $theme);
        stage_apply_deve_validation($validated, $deve->id, 0, 'Validé après examen');
        $DB->update_record('stage_entry', (object) [
            'id' => $validated->id, 'conventionsignedby' => $deve->id, 'conventionsigntime' => 1234,
        ]);
        $cancelled = $generator->create_entry($stage, $student->id, $theme, [
            'datestart' => make_timestamp(2026, 9, 1), 'dateend' => make_timestamp(2026, 9, 5),
        ]);
        stage_cancel_entry($cancelled, $deve->id, 'Abandon');

        privacy\provider::delete_data_for_user(
            new \core_privacy\local\request\approved_contextlist($deve, 'mod_stage', [$context->id])
        );

        $entry = $DB->get_record('stage_entry', ['id' => $validated->id], '*', MUST_EXIST);
        $this->assertNull($entry->deveuserid);
        $this->assertNull($entry->conventionsignedby);
        $this->assertEquals(STAGE_STATUS_VALIDE_DEVE, $entry->status);
        $this->assertSame('Validé après examen', $entry->devecomment);
        $this->assertNotEmpty($entry->devetime);
        $this->assertEquals(1234, $entry->conventionsigntime);
        $entry = $DB->get_record('stage_entry', ['id' => $cancelled->id], '*', MUST_EXIST);
        $this->assertNull($entry->cancelledby);
        $this->assertSame('Abandon', $entry->cancelcomment);
        $this->assertNotEmpty($entry->canceltime);
    }

    /**
     * Point 19 : le registre déclare les organismes proposés et les champs complétés ; l'export de
     * l'étudiant contient les dates du circuit qui manquaient.
     */
    public function test_privacy_metadata_and_export_dates(): void {
        global $DB;
        [$stage, $context, $student, $teacher, $theme, $generator] = $this->fixture();
        $tables = [];
        $collection = privacy\provider::get_metadata(new \core_privacy\local\metadata\collection('mod_stage'));
        foreach ($collection->get_collection() as $item) {
            $tables[$item->get_name()] = $item->get_privacy_fields();
        }
        $this->assertArrayHasKey('stage_placement_offer', $tables);
        $this->assertArrayHasKey('tutoremail', $tables['stage_placement_offer']);
        $this->assertArrayHasKey('canceltime', $tables['stage_entry']);
        $this->assertArrayHasKey('yearsituation', $tables['stage_convention_detail']);

        $entry = $generator->create_entry($stage, $student->id, $theme);
        stage_cancel_entry($entry, $teacher->id, 'Abandon');
        $DB->set_field('stage_entry', 'conventionedittime', 5000, ['id' => $entry->id]);
        privacy\provider::export_user_data(
            new \core_privacy\local\request\approved_contextlist($student, 'mod_stage', [$context->id])
        );
        $data = \core_privacy\local\request\writer::with_context($context)
            ->get_data([get_string('mystages', 'mod_stage'), (string) $entry->id]);
        $this->assertNotEmpty($data->canceltime);
        $this->assertSame(\core_privacy\local\request\transform::datetime(5000), $data->conventionedittime);
    }
}
