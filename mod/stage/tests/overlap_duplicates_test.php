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

use mod_stage\form\deve_entry_form;
use mod_stage\form\student_register_form;
use mod_stage\local\csv_importer;
use mod_stage\local\global_export_importer;

defined('MOODLE_INTERNAL') || die();

global $CFG;
require_once($CFG->dirroot . '/mod/stage/locallib.php');
require_once($CFG->dirroot . '/mod/stage/classes/form/student_register_form.php');
require_once($CFG->dirroot . '/mod/stage/classes/form/deve_entry_form.php');

/**
 * Recoupement de périodes et stages annulés.
 *
 * Saisie de l'étudiant, enregistrement par la DEVE (unitaire et en masse) et import CSV : une
 * période qui recoupe un autre stage du même étudiant, quels que soient sa thématique et son
 * organisme, n'est enregistrée qu'après confirmation. Un stage annulé n'est jamais pris en compte
 * pour une nouvelle saisie. À l'import (CSV, StageVet, historique, export global), une ligne qui
 * correspond à un stage annulé est signalée, non importée par défaut, et importée comme nouveau
 * stage si la DEVE le demande ; le stage annulé n'est jamais rouvert.
 *
 * @package    mod_stage
 * @copyright  2026 Sébastien Lefebvre
 * @license    http://www.gnu.org/copyleft/gpl.html GNU GPL v3 or later
 * @covers     ::stage_entry_overlaps_dates
 * @covers     ::stage_find_overlapping_entries
 * @covers     ::stage_find_probable_duplicate_entries
 * @covers     ::stage_overlap_token
 * @covers     ::stage_overlap_confirmed
 * @covers     ::stage_bulk_register_entries
 * @covers     ::stage_import_duplicate_descriptions
 * @covers     ::stage_historical_identical_exists
 * @covers     ::stage_duplicate_candidate_description
 * @covers     \mod_stage\form\overlap_confirmation
 * @covers     \mod_stage\form\student_register_form
 * @covers     \mod_stage\form\deve_entry_form
 * @covers     \mod_stage\local\csv_importer
 * @covers     \mod_stage\local\global_export_importer
 */
final class overlap_duplicates_test extends \advanced_testcase {
    /** @var \stdClass Activité. */
    private $stage;
    /** @var \stdClass Étudiant inscrit. */
    private $student;
    /** @var \stdClass Thématique « Clinique ». */
    private $theme;
    /** @var \stdClass Thématique « Autre ». */
    private $other;

    /**
     * Activité, étudiante Camille (adresse du domaine example.test), deux thématiques.
     *
     * @return void
     */
    private function setup_activity(): void {
        $this->resetAfterTest();
        $this->setAdminUser();
        $gen = $this->getDataGenerator();
        $course = $gen->create_course();
        $this->stage = $gen->create_module('stage', ['course' => $course, 'currentstudyyear' => 3]);
        $this->student = $gen->create_user(['email' => 'camille@example.test']);
        $gen->enrol_user($this->student->id, $course->id, 'student');
        $sg = $gen->get_plugin_generator('mod_stage');
        $this->theme = $sg->create_theme($this->stage, ['name' => 'Clinique']);
        $this->other = $sg->create_theme($this->stage, ['name' => 'Autre']);
    }

    /**
     * Stage de l'étudiant.
     *
     * @param \stdClass $theme
     * @param int $start
     * @param int $end
     * @param string $structure
     * @return \stdClass
     */
    private function entry(\stdClass $theme, int $start, int $end, string $structure = 'Clinique du Lac'): \stdClass {
        $generator = $this->getDataGenerator()->get_plugin_generator('mod_stage');
        return $generator->create_entry($this->stage, $this->student->id, $theme, [
            'datestart' => $start, 'dateend' => $end, 'structure' => $structure, 'studyyear' => 3, 'declaredduration' => 5,
        ]);
    }

    /**
     * Annule un stage et le relit.
     *
     * @param \stdClass $entry
     * @return \stdClass
     */
    private function cancel(\stdClass $entry): \stdClass {
        global $DB;
        stage_cancel_entry($entry, get_admin()->id, 'Abandon');
        return $DB->get_record('stage_entry', ['id' => $entry->id], '*', MUST_EXIST);
    }

    /**
     * Date du formulaire, à $days jours d'aujourd'hui, et son horodatage à minuit.
     *
     * @param int $days
     * @return array [array $field, int $timestamp]
     */
    private function date(int $days): array {
        $time = time() + $days * DAYSECS;
        $field = [
            'day' => (int) userdate($time, '%d'), 'month' => (int) userdate($time, '%m'), 'year' => (int) userdate($time, '%Y'),
        ];
        return [$field, make_timestamp($field['year'], $field['month'], $field['day'])];
    }

    /**
     * Erreur d'un champ du formulaire.
     *
     * @param \moodleform $form
     * @param string $field
     * @return string|null
     */
    private function error(\moodleform $form, string $field): ?string {
        $property = new \ReflectionProperty(\moodleform::class, '_form');
        $property->setAccessible(true);
        return $property->getValue($form)->getElementError($field);
    }

    /**
     * Formulaire de l'étudiant envoyé avec ces valeurs (période de J+30 à J+40).
     *
     * @param array $extra Valeurs ajoutées ou remplacées.
     * @param int $excludeentryid Stage modifié.
     * @return student_register_form
     */
    private function student_form(array $extra = [], int $excludeentryid = 0): student_register_form {
        $gen = $this->getDataGenerator();
        $referent = $gen->create_user();
        $template = $gen->get_plugin_generator('mod_stage')->create_convention_template($this->stage, ['lang' => 'fr']);
        [$start] = $this->date(30);
        [$end] = $this->date(40);
        student_register_form::mock_submit($extra + [
            'id' => 0, 'themeid' => $this->theme->id, 'studyyear' => 3, 'structure' => 'Clinique du Parc', 'abroad' => 0,
            'country' => '', 'declaredduration' => 5, 'conventionlang' => 'fr', 'conventiontemplateid' => $template->id,
            'paperrequestedbystudent' => 0, 'referentteacherid' => $referent->id, 'yearsituation' => 'normal',
            'stagetype' => 'obligatoire', 'periodrepeats' => 1, 'perioddatestart' => [0 => $start],
            'perioddateend' => [0 => $end], 'studentbirthdate' => ['day' => 1, 'month' => 1, 'year' => 2000],
            'studentaddress' => '1 rue de la Gare', 'studentphone' => '0600000000', 'hostaddress' => '2 avenue des Champs',
            'hostrepresentative' => 'Dr Martin', 'hostrepresentativetitle' => 'Gérant', 'hostservice' => 'Rurale',
            'hostphone' => '0478000000', 'hostemail' => 'clinique@example.com', 'siret' => '', 'hostlocation' => '',
            'tutorname' => 'Dr Durand', 'tutorfunction' => 'Vétérinaire', 'tutorphone' => '0478000001',
            'tutoremail' => 'tuteur@example.com', 'nightpresence' => 0, 'sundaypresence' => 0, 'holidaypresence' => 0,
            'homebased' => 0, 'othermodality' => '', 'gratificationamount' => '0', 'hasleave' => 0, 'leavedays' => 0,
            'leavemodalities' => '',
        ]);
        return new student_register_form(null, [
            'themes' => [$this->theme->id => $this->theme, $this->other->id => $this->other],
            'templates' => [$template->id => $template],
            'referentteachers' => [$referent->id => $referent],
            'stageid' => $this->stage->id, 'userid' => $this->student->id, 'stage' => $this->stage,
            'editing' => (bool) $excludeentryid,
            'excludeentryid' => $excludeentryid, 'periods' => [], 'checklistsbytheme' => [], 'requestquestionsbytheme' => [],
            'assignment' => null, 'existingthemeid' => 0,
        ]);
    }

    /**
     * Saisie de l'étudiant : un stage d'une autre thématique et d'un autre organisme qui recoupe la
     * période est signalé ; sans confirmation la saisie est refusée, avec confirmation acceptée. Une
     * case cochée sans que la question ait été posée ne suffit pas.
     */
    public function test_student_overlap_requires_confirmation(): void {
        $this->setup_activity();
        [, $start] = $this->date(35);
        [, $end] = $this->date(45);
        $existing = $this->entry($this->other, $start, $end, 'Cabinet Martin');
        $this->setUser($this->student);

        $form = $this->student_form();
        $this->assertNull($form->get_data());
        $this->assertSame(get_string('overlapconfirmrequired', 'mod_stage'), $this->error($form, 'overlapconfirm'));

        // Case forgée, sans le jeton de la question.
        $this->assertNull($this->student_form(['overlapconfirm' => 1])->get_data());

        $token = stage_overlap_token([$existing->id => $existing]);
        $form = $this->student_form(['overlapconfirm' => 1, 'overlaptoken' => $token]);
        $data = $form->get_data();
        $this->assertNotNull($data);
        $this->assertTrue(stage_overlap_confirmed(
            stage_find_overlapping_entries($this->stage->id, $this->student->id, $start, $end),
            !empty($data->overlapconfirm),
            $data->overlaptoken
        ));

        // Un stage recoupant apparu après la question : la confirmation ne vaut plus.
        $newer = $this->entry($this->theme, $start, $start + DAYSECS, 'Autre clinique');
        $both = [$existing->id => $existing, $newer->id => $newer];
        $this->assertFalse(stage_overlap_confirmed($both, !empty($data->overlapconfirm), $data->overlaptoken));
        // La page repose alors la question sur le formulaire réaffiché.
        $form->reask_overlap($both);
        $this->assertSame(get_string('overlapchanged', 'mod_stage'), $this->error($form, 'overlapconfirm'));
        $this->assertStringContainsString('Autre clinique', $form->render());
    }

    /**
     * Saisie de l'étudiant : modifier le stage lui-même n'est pas signalé ; un stage annulé aux mêmes
     * dates et sur la même thématique n'empêche pas une nouvelle saisie, sans question.
     */
    public function test_student_edit_itself_and_cancelled_entry_are_not_flagged(): void {
        $this->setup_activity();
        [, $start] = $this->date(30);
        [, $end] = $this->date(40);
        $existing = $this->entry($this->theme, $start, $end);
        $this->setUser($this->student);
        $this->assertNotNull($this->student_form([], (int) $existing->id)->get_data());

        $this->cancel($existing);
        $form = $this->student_form();
        $this->assertNotNull($form->get_data(), (string) $this->error($form, 'themeid'));
    }

    /**
     * Formulaire de la DEVE envoyé (période du 1er au 10 mars 2026).
     *
     * @param array $extra
     * @param int $entryid Stage modifié.
     * @return deve_entry_form
     */
    private function deve_form(array $extra = [], int $entryid = 0): deve_entry_form {
        deve_entry_form::mock_submit($extra + [
            'id' => 0, 'entryid' => $entryid, 'userid' => $this->student->id, 'themeid' => $this->theme->id, 'studyyear' => 3,
            'structure' => 'Clinique du Parc', 'stagetype' => 'obligatoire', 'abroad' => 0, 'country' => '',
            'declaredduration' => 5, 'exemptfromconvention' => 0, 'periodrepeats' => 1,
            'perioddatestart' => [0 => ['day' => 1, 'month' => 3, 'year' => 2026]],
            'perioddateend' => [0 => ['day' => 10, 'month' => 3, 'year' => 2026]],
        ]);
        return new deve_entry_form(null, [
            'themes' => [$this->theme->id => $this->theme, $this->other->id => $this->other],
            'students' => [$this->student->id => $this->student], 'lockstudent' => (bool) $entryid,
            'studentname' => fullname($this->student), 'stageid' => $this->stage->id, 'periods' => [],
            'entryid' => $entryid, 'entryuserid' => $entryid ? (int) $this->student->id : 0,
        ]);
    }

    /**
     * Enregistrement par la DEVE : même règle que pour l'étudiant ; le doublon exact reste refusé,
     * un stage annulé n'est ni un doublon ni un recoupement.
     */
    public function test_deve_form_overlap_duplicate_and_cancelled(): void {
        $this->setup_activity();
        $existing = $this->entry($this->other, make_timestamp(2026, 3, 5), make_timestamp(2026, 3, 20), 'Cabinet Martin');

        $form = $this->deve_form();
        $this->assertNull($form->get_data());
        $this->assertSame(get_string('overlapconfirmrequired', 'mod_stage'), $this->error($form, 'overlapconfirm'));
        $token = stage_overlap_token([$existing->id => $existing]);
        $this->assertNotNull($this->deve_form(['overlapconfirm' => 1, 'overlaptoken' => $token])->get_data());

        // Modification du stage lui-même, aux mêmes dates : rien n'est signalé.
        $this->assertNotNull($this->deve_form([
            'themeid' => $this->other->id,
            'perioddatestart' => [0 => ['day' => 5, 'month' => 3, 'year' => 2026]],
            'perioddateend' => [0 => ['day' => 20, 'month' => 3, 'year' => 2026]],
        ], (int) $existing->id)->get_data());

        // Doublon exact : refusé comme avant, sans question.
        $same = $this->entry($this->theme, make_timestamp(2026, 3, 1), make_timestamp(2026, 3, 10));
        $form = $this->deve_form(['overlapconfirm' => 1, 'overlaptoken' => $token]);
        $this->assertNull($form->get_data());
        $this->assertSame(get_string('errorduplicateentry', 'mod_stage'), $this->error($form, 'themeid'));

        // Les deux stages annulés : nouvelle saisie acceptée sans question.
        $this->cancel($existing);
        $this->cancel($same);
        $this->assertNotNull($this->deve_form()->get_data());
    }

    /**
     * Enregistrement en masse : un étudiant dont un autre stage recoupe la plage n'est enregistré
     * qu'après confirmation ; un stage annulé aux mêmes dates ne l'empêche pas.
     */
    public function test_bulk_registration_asks_for_overlaps(): void {
        global $DB;
        $this->setup_activity();
        $context = \context_module::instance($this->stage->cmid);
        $existing = $this->entry($this->other, make_timestamp(2026, 3, 5), make_timestamp(2026, 3, 20), 'Cabinet Martin');
        $fields = (object) [
            'themeid' => $this->theme->id, 'studyyear' => 3, 'abroad' => 0, 'country' => '', 'structure' => 'Clinique',
            'datestart' => make_timestamp(2026, 3, 1), 'dateend' => make_timestamp(2026, 3, 10), 'declaredduration' => 5,
        ];

        $results = stage_bulk_register_entries($this->stage, $context, [$this->student->id], $fields);
        $this->assertSame(0, $results->created);
        $this->assertArrayHasKey($this->student->id, $results->overlaps);
        $this->assertStringContainsString('Cabinet Martin', $results->overlaps[$this->student->id]->question);

        $forged = stage_bulk_register_entries($this->stage, $context, [$this->student->id], $fields, [$this->student->id => 'x']);
        $this->assertSame(0, $forged->created);

        $token = $results->overlaps[$this->student->id]->token;
        $confirmed = [$this->student->id => $token];
        $results = stage_bulk_register_entries($this->stage, $context, [$this->student->id], $fields, $confirmed);
        $this->assertSame(1, $results->created);

        // Après annulation des deux stages : même lot enregistré sans question ni doublon.
        foreach ($DB->get_records('stage_entry', ['userid' => $this->student->id]) as $entry) {
            $this->cancel($entry);
        }
        $results = stage_bulk_register_entries($this->stage, $context, [$this->student->id], $fields);
        $this->assertSame(1, $results->created);
        $this->assertSame([], $results->duplicates);
        $this->assertSame([], $results->overlaps);
        $this->assertEquals(STAGE_STATUS_ANNULE, $DB->get_field('stage_entry', 'status', ['id' => $existing->id]));
    }

    /**
     * Import CSV : une ligne qui recoupe un stage existant d'une autre thématique, une ligne qui
     * correspond à un stage annulé et une ligne qui recoupe une ligne précédente du fichier sont
     * signalées et non importées ; à la confirmation, seules les lignes cochées le sont ; une ligne
     * qui recoupe désormais autre chose que ce qui a été présenté est de nouveau signalée.
     */
    public function test_csv_import_reports_overlaps_and_cancelled_entries(): void {
        global $DB;
        $this->setup_activity();
        $context = \context_module::instance($this->stage->cmid);
        $this->entry($this->other, make_timestamp(2026, 2, 3), make_timestamp(2026, 2, 8), 'Cabinet Martin');
        $cancelled = $this->cancel($this->entry($this->theme, make_timestamp(2026, 4, 1), make_timestamp(2026, 4, 5)));
        $csv = "email;theme;structure;datestart;dateend;duration\n"
            . "camille@example.test;Clinique;Clinique du Lac;2026-02-01;2026-02-05;5\n"
            . "camille@example.test;Clinique;Clinique du Lac;2026-04-01;2026-04-05;5\n"
            . "camille@example.test;Clinique;Clinique Saint-Jean;2026-06-01;2026-06-05;5\n"
            . "camille@example.test;Autre;Clinique St Jean;2026-06-03;2026-06-10;5\n";

        $first = csv_importer::entries($this->stage, $context, $csv)['results'];
        $this->assertSame(1, $first->created, 'seule la ligne 4 (juin) est importée directement');
        $this->assertEquals([2, 3, 5], array_keys($first->probableduplicates));
        $cancelledtext = implode(' ', $first->probableduplicates[3]->candidates);
        $this->assertStringContainsString(get_string('importcancelledmatch', 'mod_stage', (object) [
            'date' => userdate($cancelled->canceltime, get_string('strftimedateshort', 'langconfig')),
            'entry' => stage_entry_short_description($cancelled, stage_get_themes($this->stage->id)),
        ]), $cancelledtext);
        $this->assertSame(
            [get_string('importcsvlinecandidate', 'mod_stage', 4)],
            array_values($first->probableduplicates[5]->candidates)
        );
        $this->assertEquals(3, $DB->count_records('stage_entry', ['userid' => $this->student->id]));

        // Confirmation : lignes 3 et 5 cochées, ligne 2 laissée.
        $presented = array_map(fn($line) => array_keys($line->candidates), $first->probableduplicates);
        $forced = [3 => 1, 5 => 1];
        $second = csv_importer::entries($this->stage, $context, $csv, [2, 3, 5], $forced, $presented, $first->createdlines);
        $second = $second['results'];
        $this->assertSame(2, $second->created);
        $this->assertSame(1, $second->skipped);
        $this->assertSame([], $second->probableduplicates);
        $this->assertEquals(5, $DB->count_records('stage_entry', ['userid' => $this->student->id]));
        $status = $DB->get_field('stage_entry', 'status', ['id' => $cancelled->id]);
        $this->assertEquals(STAGE_STATUS_ANNULE, $status, 'jamais rouvert');

        // Une ligne cochée qui recoupe un stage apparu depuis la prévisualisation est de nouveau signalée.
        $csv2 = "email;theme;structure;datestart;dateend;duration\n"
            . "camille@example.test;Autre;Clinique du Pont;2026-09-01;2026-09-05;5\n"
            . "camille@example.test;Clinique;Clinique du Pont;2026-09-03;2026-09-06;5\n";
        $preview = csv_importer::entries($this->stage, $context, $csv2)['results'];
        $this->assertEquals([3], array_keys($preview->probableduplicates));
        $this->entry($this->other, make_timestamp(2026, 9, 4), make_timestamp(2026, 9, 4), 'Cabinet');
        $presented = [3 => array_keys($preview->probableduplicates[3]->candidates)];
        $again = csv_importer::entries($this->stage, $context, $csv2, [3], [3 => 1], $presented, $preview->createdlines);
        $again = $again['results'];
        $this->assertSame(0, $again->created);
        $this->assertEquals([3], array_keys($again->probableduplicates));
    }

    /**
     * Import StageVet : une ligne qui correspond à un stage annulé (même thématique) ne reçoit plus
     * ses évaluations ; elle est signalée, non importée par défaut ni sur un rattachement forgé au
     * stage annulé, et importée comme nouveau stage sur demande.
     */
    public function test_stagevet_line_matching_cancelled_entry(): void {
        global $DB;
        $this->setup_activity();
        $context = \context_module::instance($this->stage->cmid);
        $cancelled = $this->cancel($this->entry($this->theme, make_timestamp(2026, 2, 1), make_timestamp(2026, 2, 5)));
        $csv = "\xEF\xBB\xBF\"Email étudiant\";\"Thème\";\"Début stage\";\"Fin stage\";\"Année d'étude\";"
            . "\"Évaluation par le maître de stage\";\"Évaluation par l’étudiant\"\r\n"
            . "\"camille@example.test\";\"Clinique\";\"01/02/2026\";\"05/02/2026\";\"3\";\"Avis 4/5\";\"Avis 5/5\"\r\n";

        $result = csv_importer::stagevet($this->stage, $context, $csv)['results'];
        $this->assertSame(0, $result->created);
        $this->assertSame(0, $result->updated);
        $this->assertSame([2], array_keys($result->probableduplicates));
        $this->assertSame([], $result->probableduplicates[2]->attachable);
        $this->assertArrayHasKey($cancelled->id, $result->probableduplicates[2]->candidates);
        $this->assertNull($DB->get_field('stage_entry', 'tutoreval', ['id' => $cancelled->id]));

        $forged = csv_importer::stagevet($this->stage, $context, $csv, [], [2 => (string) $cancelled->id])['results'];
        $this->assertSame(0, $forged->created + $forged->updated);
        $this->assertNull($DB->get_field('stage_entry', 'tutoreval', ['id' => $cancelled->id]));

        $new = csv_importer::stagevet($this->stage, $context, $csv, [], [2 => 'new'])['results'];
        $this->assertSame(1, $new->created);
        $this->assertEquals(2, $DB->count_records('stage_entry', ['userid' => $this->student->id]));
        $this->assertEquals(STAGE_STATUS_ANNULE, $DB->get_field('stage_entry', 'status', ['id' => $cancelled->id]));
    }

    /**
     * Import historique et export global : une ligne qui correspond à un stage annulé n'est plus
     * écartée comme identique (historique) ni restaurée en silence (global) ; elle est signalée,
     * restaurée seulement si la DEVE l'a cochée, et le stage annulé n'est pas rouvert.
     */
    public function test_historical_and_global_lines_matching_cancelled_entry(): void {
        global $DB;
        $this->setup_activity();
        $cancelled = $this->cancel($this->entry($this->theme, make_timestamp(2026, 2, 1), make_timestamp(2026, 2, 5)));
        $themes = stage_get_themes($this->stage->id);
        $args = [$this->stage->id, $this->student->id];

        // Historique : plus « identique » (même structure, année et durée), mais signalée.
        $this->assertFalse(stage_historical_identical_exists(...array_merge($args, [$this->theme->id, 'Clinique du Lac', 3, 5])));
        $descriptions = stage_import_duplicate_descriptions(...array_merge($args, [$this->other->id,
            make_timestamp(2026, 2, 2), make_timestamp(2026, 2, 3), 3, $themes]));
        $this->assertCount(1, $descriptions);
        $this->assertStringContainsString(stage_entry_short_description($cancelled, $themes), $descriptions[0]);
        $this->assertSame($descriptions[0], stage_duplicate_candidate_description($cancelled, $themes));
        // Un stage actif identique reste écarté.
        $active = $this->entry($this->theme, make_timestamp(2026, 5, 1), make_timestamp(2026, 5, 5));
        $this->assertTrue(stage_historical_identical_exists(...array_merge($args, [$this->theme->id, 'Clinique du Lac', 3, 5])));
        $this->cancel($active);

        // Export global : la ligne d'un stage annulé, signalée à la prévisualisation et non cochée,
        // n'est pas restaurée (la page l'écarte) ; sans signalement (prévisualisation périmée), elle
        // est écartée à la restauration ; cochée, elle crée un nouveau stage.
        $entry = ['themeid' => $this->theme->id, 'userid' => $this->student->id, 'status' => STAGE_STATUS_ANNULE,
            'conventionstatus' => STAGE_CONVENTION_NONE, 'declaredduration' => 5, 'retainedduration' => 0, 'studyyear' => 3,
            'datestart' => make_timestamp(2026, 2, 1), 'dateend' => make_timestamp(2026, 2, 5), 'structure' => 'Clinique du Lac',
            'timecreated' => 0, 'timemodified' => 0];
        $skipped = 0;
        $unflagged = [['entry' => $entry, 'probableduplicates' => []]];
        $this->assertSame(0, global_export_importer::restore($this->stage->id, $unflagged, $skipped));
        $this->assertSame(1, $skipped);
        $forced = [['entry' => $entry, 'probableduplicates' => $descriptions]];
        $this->assertSame(1, global_export_importer::restore($this->stage->id, $forced, $skipped));
        $this->assertEquals(3, $DB->count_records('stage_entry', ['userid' => $this->student->id]));
        $this->assertEquals(STAGE_STATUS_ANNULE, $DB->get_field('stage_entry', 'status', ['id' => $cancelled->id]));
    }
}
