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

use mod_stage\local\signvet\manager;

defined('MOODLE_INTERNAL') || die();

global $CFG;
require_once($CFG->dirroot . '/mod/stage/locallib.php');

/**
 * Chargements groupés des listes : chacun doit rendre exactement ce que rendait la lecture stage
 * par stage qu'il remplace, en un nombre de requêtes qui ne dépend plus du nombre de lignes.
 *
 * @package    mod_stage
 * @copyright  2026 Sébastien Lefebvre
 * @license    http://www.gnu.org/copyleft/gpl.html GNU GPL v3 or later
 * @covers     ::stage_signed_convention_entryids
 * @covers     ::stage_entryids_with_files
 * @covers     ::stage_get_report_files_by_entry
 * @covers     ::stage_render_report_links
 * @covers     ::stage_get_request_questions_by_theme
 * @covers     ::stage_render_entry_management_actions
 * @covers     \mod_stage\local\signvet\manager::entries_with_requests
 */
final class batch_loading_test extends \advanced_testcase {
    /**
     * Une activité, sa thématique et six stages d'un même étudiant.
     *
     * @return array [stage, cm, contexte, thématique, stages]
     */
    private function prepare(): array {
        $this->resetAfterTest();
        $this->setAdminUser();
        $course = $this->getDataGenerator()->create_course();
        $stage = $this->getDataGenerator()->create_module('stage', ['course' => $course]);
        $cm = get_coursemodule_from_instance('stage', $stage->id);
        $context = \context_module::instance($cm->id);
        $generator = $this->getDataGenerator()->get_plugin_generator('mod_stage');
        $theme = $generator->create_theme($stage);
        $student = $this->getDataGenerator()->create_user();
        $entries = [];
        for ($i = 0; $i < 6; $i++) {
            $entries[] = $generator->create_entry($stage, $student->id, $theme, [
                'datestart' => make_timestamp(2026, 1 + $i, 1), 'dateend' => make_timestamp(2026, 1 + $i, 10),
            ]);
        }
        return [$stage, $cm, $context, $theme, $entries];
    }

    /**
     * Dépose un fichier dans une zone de fichiers d'un stage.
     *
     * @param \context $context
     * @param string $filearea
     * @param int $entryid
     * @param string $filename
     * @return \stored_file
     */
    private function add_file(\context $context, string $filearea, int $entryid, string $filename): \stored_file {
        return get_file_storage()->create_file_from_string([
            'contextid' => $context->id, 'component' => 'mod_stage', 'filearea' => $filearea,
            'itemid' => $entryid, 'filepath' => '/', 'filename' => $filename,
        ], 'contenu de ' . $filename);
    }

    /**
     * Les conventions signées trouvées d'un bloc sont celles que trouve la lecture stage par stage,
     * sans confusion avec les autres zones de fichiers ni avec une autre activité.
     */
    public function test_signed_convention_entryids_match_single_reads(): void {
        global $DB;
        [, , $context, , $entries] = $this->prepare();
        [, , $othercontext, , $otherentries] = $this->prepare();

        $this->add_file($context, 'signedconvention', $entries[1]->id, 'convention.pdf');
        $this->add_file($context, 'signedconvention', $entries[4]->id, 'convention.pdf');
        // Un rapport n'est pas une convention signée, pas plus que celle d'une autre activité.
        $this->add_file($context, STAGE_REPORT_FILEAREA, $entries[2]->id, 'rapport.pdf');
        $this->add_file($othercontext, 'signedconvention', $otherentries[0]->id, 'convention.pdf');

        $ids = array_column($entries, 'id');
        $expected = [];
        foreach ($ids as $id) {
            if (stage_get_signed_convention_file($context, $id)) {
                $expected[(int) $id] = true;
            }
        }
        $this->assertSame([(int) $entries[1]->id, (int) $entries[4]->id], array_keys($expected));

        $reads = $DB->perf_get_reads();
        $found = stage_signed_convention_entryids($context, $ids);
        $this->assertSame(1, $DB->perf_get_reads() - $reads);
        ksort($found);
        $this->assertSame($expected, $found);

        $this->assertSame([], stage_signed_convention_entryids($context, []));
        $this->assertSame([], stage_signed_convention_entryids($context, [$otherentries[0]->id]));
        $this->assertSame(
            [(int) $otherentries[0]->id => true],
            stage_signed_convention_entryids($othercontext, array_column($otherentries, 'id'))
        );
    }

    /**
     * Les rapports lus d'un bloc sont, pour chaque stage, ceux de stage_get_report_files(), dans le
     * même ordre, et les liens rendus à partir d'eux sont identiques.
     */
    public function test_report_files_by_entry_match_single_reads(): void {
        global $DB;
        [, $cm, $context, , $entries] = $this->prepare();

        $this->add_file($context, STAGE_REPORT_FILEAREA, $entries[0]->id, 'rapport.pdf');
        $this->add_file($context, STAGE_REPORT_FILEAREA, $entries[0]->id, 'annexe.pdf');
        $this->add_file($context, STAGE_REPORT_FILEAREA, $entries[0]->id, 'Bilan.docx');
        $this->add_file($context, STAGE_REPORT_FILEAREA, $entries[3]->id, 'rapport.pdf');
        $this->add_file($context, 'signedconvention', $entries[5]->id, 'convention.pdf');

        $ids = array_column($entries, 'id');
        $reads = $DB->perf_get_reads();
        $byentry = stage_get_report_files_by_entry($context, $ids);
        $this->assertSame(1, $DB->perf_get_reads() - $reads);
        $this->assertEqualsCanonicalizing([(int) $entries[0]->id, (int) $entries[3]->id], array_keys($byentry));

        foreach ($entries as $entry) {
            $single = stage_get_report_files($context, $entry->id);
            $batched = $byentry[(int) $entry->id] ?? [];
            $this->assertSame(array_keys($single), array_keys($batched));
            foreach ($single as $hash => $file) {
                $this->assertSame($file->get_id(), $batched[$hash]->get_id());
                $this->assertSame($file->get_filename(), $batched[$hash]->get_filename());
                $this->assertSame($file->get_filesize(), $batched[$hash]->get_filesize());
            }
            $this->assertSame(
                stage_render_report_links($cm, $context, $entry),
                stage_render_report_links($cm, $context, $entry, $batched)
            );
        }
        $this->assertSame('', stage_render_report_links($cm, $context, $entries[1], []));
        $this->assertSame([], stage_get_report_files_by_entry($context, []));
    }

    /**
     * Les stages ayant une demande de signature électronique, tous états confondus, sont ceux pour
     * lesquels manager::requests() rend quelque chose.
     */
    public function test_entries_with_requests_match_single_reads(): void {
        global $DB, $USER;
        [, , , , $entries] = $this->prepare();

        $requests = [
            [$entries[0], manager::STATE_SENT],
            [$entries[2], manager::STATE_CANCELLED],
            [$entries[2], manager::STATE_COMPLETED],
        ];
        foreach ($requests as $index => [$entry, $state]) {
            $DB->insert_record('stage_signvet_request', (object) [
                'entryid' => $entry->id, 'externalref' => 'ref-' . $index, 'documentref' => 'doc-' . $index,
                'state' => $state, 'createdby' => $USER->id, 'timecreated' => time(), 'timemodified' => time(),
            ]);
        }

        $ids = array_map('intval', array_column($entries, 'id'));
        $expected = [];
        foreach ($ids as $id) {
            if (manager::requests($id)) {
                $expected[$id] = true;
            }
        }
        $this->assertSame([(int) $entries[0]->id, (int) $entries[2]->id], array_keys($expected));

        $reads = $DB->perf_get_reads();
        $found = manager::entries_with_requests($ids);
        $this->assertSame(1, $DB->perf_get_reads() - $reads);
        ksort($found);
        $this->assertSame($expected, $found);
        $this->assertSame([], manager::entries_with_requests([]));
    }

    /**
     * Le questionnaire de demande de chaque thématique est celui de stage_get_questions(), que les
     * thématiques partagent une liste, en aient une à elles ou n'en aient pas.
     */
    public function test_request_questions_by_theme_match_single_reads(): void {
        global $DB;
        [$stage, , , $theme] = $this->prepare();
        $generator = $this->getDataGenerator()->get_plugin_generator('mod_stage');
        $shared = $generator->create_theme($stage);
        $own = $generator->create_theme($stage);
        $none = $generator->create_theme($stage);

        $question = function (string $name, int $sortorder) use ($DB, $stage) {
            return $DB->insert_record('stage_question', (object) [
                'stageid' => $stage->id, 'themeid' => 0, 'evaltype' => 'request', 'qtype' => 'text', 'name' => $name,
                'required' => 1, 'sortorder' => $sortorder, 'timecreated' => time(), 'timemodified' => time(),
            ]);
        };
        $q1 = $question('Pourquoi ce stage ?', 2);
        $q2 = $question('Logement prévu ?', 1);
        $q3 = $question('Autre question', 1);
        $generator->create_evallist($stage, 'request', [$q1, $q2], [$theme, $shared], 'Liste commune');
        $generator->create_evallist($stage, 'request', [$q3], [$own], 'Liste propre');
        // Une liste vide ne fait pas un questionnaire.
        $empty = $generator->create_theme($stage);
        $generator->create_evallist($stage, 'request', [], [$empty], 'Liste vide');

        $themeids = [$own->id, $none->id, $theme->id, $empty->id, $shared->id];
        $expected = [];
        foreach ($themeids as $themeid) {
            $questions = stage_get_questions($themeid, 'request');
            if ($questions) {
                $expected[(int) $themeid] = $questions;
            }
        }
        $this->assertSame([(int) $own->id, (int) $theme->id, (int) $shared->id], array_keys($expected));

        $reads = $DB->perf_get_reads();
        $found = stage_get_request_questions_by_theme($themeids);
        // Les listes des thématiques, puis les questions de chacune des trois listes.
        $this->assertSame(4, $DB->perf_get_reads() - $reads);
        $this->assertSame(array_keys($expected), array_keys($found));
        $this->assertEquals($expected, $found);
        $this->assertSame([$q2, $q1], array_map('intval', array_keys($found[(int) $shared->id])));

        $this->assertSame([], stage_get_request_questions_by_theme([]));
        $this->assertSame([], stage_get_request_questions_by_theme([$none->id]));
    }

    /**
     * Les boutons d'un stage sont les mêmes que la présence de la convention signée soit fournie
     * par l'appelant ou lue par la fonction, et cette lecture n'a lieu qu'une fois.
     */
    public function test_management_actions_same_with_preloaded_signed_file(): void {
        global $DB, $PAGE;
        [, $cm, $context, , $entries] = $this->prepare();
        $PAGE->set_url(new \moodle_url('/mod/stage/view.php', ['id' => $cm->id]));
        $rights = (object) ['register' => true, 'validatedeve' => true, 'assignedteacher' => true, 'viewdetail' => true];

        $withfile = $entries[0];
        $withoutfile = $entries[1];
        foreach ([$withfile, $withoutfile] as $entry) {
            $DB->set_field('stage_entry', 'conventionstatus', STAGE_CONVENTION_SIGNED, ['id' => $entry->id]);
            $entry->conventionstatus = STAGE_CONVENTION_SIGNED;
        }
        $this->add_file($context, 'signedconvention', $withfile->id, 'convention.pdf');
        $signedfiles = stage_signed_convention_entryids($context, [$withfile->id, $withoutfile->id]);

        foreach ([$withfile, $withoutfile] as $entry) {
            // Premier rendu à blanc : les lectures mises en cache ne faussent pas le décompte.
            stage_render_entry_management_actions($entry, $cm, $context, $rights);
            $reads = $DB->perf_get_reads();
            $read = stage_render_entry_management_actions($entry, $cm, $context, $rights);
            $unitreads = $DB->perf_get_reads() - $reads;

            $reads = $DB->perf_get_reads();
            $preloaded = stage_render_entry_management_actions(
                $entry,
                $cm,
                $context,
                $rights,
                isset($signedfiles[(int) $entry->id])
            );
            $this->assertSame($read, $preloaded);
            // La présence fournie épargne l'unique lecture de la zone de fichiers.
            $this->assertSame($unitreads - 1, $DB->perf_get_reads() - $reads);
        }

        $download = get_string('downloadsignedconvention', 'mod_stage');
        $deposit = get_string('signvetdeposit', 'mod_stage');
        $html = stage_render_entry_management_actions($withfile, $cm, $context, $rights, true);
        $this->assertStringContainsString($download, $html);
        $this->assertStringNotContainsString($deposit, $html);
        $html = stage_render_entry_management_actions($withoutfile, $cm, $context, $rights, false);
        $this->assertStringNotContainsString($download, $html);
        $this->assertStringContainsString($deposit, $html);
    }
}
