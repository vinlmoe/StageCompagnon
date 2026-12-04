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

namespace mod_stage;

use mod_stage\form\student_register_form;
use mod_stage\local\placement_offer_importer;

defined('MOODLE_INTERNAL') || die();

global $CFG;
require_once($CFG->dirroot . '/mod/stage/locallib.php');
require_once($CFG->dirroot . '/mod/stage/classes/form/student_register_form.php');
require_once($CFG->dirroot . '/mod/stage/classes/form/convention_request_form.php');
require_once($CFG->dirroot . '/mod/stage/classes/form/theme_edit_form.php');
require_once($CFG->dirroot . '/mod/stage/classes/form/placement_offer_form.php');

/**
 * Tests des thématiques à organismes proposés : vœux des étudiants, appariement, affectation
 * décidée par la DEVE, demande de convention préremplie et règle du SIRET hors liste, import Excel
 * et reprise de stages précédents.
 *
 * @package    mod_stage
 * @copyright  2026 Sébastien Lefebvre
 * @license    http://www.gnu.org/copyleft/gpl.html GNU GPL v3 or later
 * @covers     ::stage_placement_state
 * @covers     ::stage_placement_save_wishes
 * @covers     ::stage_placement_run_matching
 * @covers     ::stage_placement_set_assignment
 * @covers     ::stage_placement_request_errors
 * @covers     ::stage_placement_prefill
 * @covers     ::stage_placement_get_past_organisations
 * @covers     ::stage_placement_add_offers
 * @covers     ::stage_placement_replay_round
 * @covers     ::stage_placement_renounce
 * @covers     ::stage_placement_get_themes_to_remind
 * @covers     ::stage_placement_wishable_offers
 * @covers     \mod_stage\local\placement_offer_importer
 * @covers     \mod_stage\local\placement_matcher
 * @covers     \mod_stage\local\placement_notifier
 * @covers     \mod_stage\task\run_placement_matching
 * @covers     \mod_stage\form\student_register_form
 * @covers     \mod_stage\form\convention_request_form
 * @covers     \mod_stage\form\theme_edit_form
 * @covers     \mod_stage\form\placement_offer_form
 * @covers     ::stage_placement_clean_offer
 * @covers     ::stage_placement_offer_key
 * @covers     ::stage_placement_remaining_places
 * @covers     \mod_stage\local\placement_export
 * @covers     \mod_stage\output\placement_view
 * @covers     ::stage_placement_get_themes_to_match
 * @covers     ::stage_placement_delete_users_data
 */
final class placement_test extends \advanced_testcase {
    /** @var string SIRET valide (clé de Luhn juste). */
    const SIRET = '73282932000074';

    /**
     * Exécute les tâches ponctuelles de relance avant la clôture des vœux mises en file.
     *
     * @return void
     */
    private function run_reminder_tasks(): void {
        ob_start();
        $this->runAdhocTasks(\mod_stage\task\send_placement_reminders::class);
        ob_end_clean();
    }

    /**
     * Activité avec une thématique à organismes proposés, trois organismes et des étudiants.
     *
     * @param int $students Nombre d'étudiants inscrits.
     * @param array $themerecord Réglages de la thématique à surcharger.
     * @return array [$stage, $theme, $offers (A, B, C), $students, $course]
     */
    private function fixture(int $students = 3, array $themerecord = []): array {
        $this->resetAfterTest();
        $gen = $this->getDataGenerator();
        $course = $gen->create_course();
        $stage = $gen->create_module('stage', ['course' => $course->id, 'currentstudyyear' => 3]);
        /** @var \mod_stage_generator $stagegen */
        $stagegen = $gen->get_plugin_generator('mod_stage');
        $theme = $stagegen->create_theme($stage, $themerecord + [
            'name' => 'Clinique rurale',
            'placementenabled' => 1,
            'placementchoices' => 2,
            'placementdeadline' => time() + WEEKSECS,
        ]);
        $offers = [
            $stagegen->create_placement_offer($theme, ['name' => 'Clinique A', 'places' => 1]),
            $stagegen->create_placement_offer($theme, ['name' => 'Clinique B', 'places' => 1]),
            $stagegen->create_placement_offer($theme, ['name' => 'Clinique C', 'places' => 2]),
        ];
        $users = [];
        for ($i = 0; $i < $students; $i++) {
            $users[] = $gen->create_and_enrol($course, 'student');
        }
        return [$stage, $theme, $offers, $users, $course];
    }

    /**
     * Relit une thématique.
     *
     * @param \stdClass $theme
     * @return \stdClass
     */
    private function reload(\stdClass $theme): \stdClass {
        global $DB;
        return $DB->get_record('stage_theme', ['id' => $theme->id], '*', MUST_EXIST);
    }

    /**
     * États successifs d'une campagne : vœux ouverts, clos à la date fixée, puis appariée.
     */
    public function test_state(): void {
        $theme = (object) ['placementenabled' => 0, 'placementdeadline' => 0, 'placementmatchedtime' => 0];
        $this->assertSame(STAGE_PLACEMENT_OFF, stage_placement_state($theme));

        $theme->placementenabled = 1;
        $this->assertSame(STAGE_PLACEMENT_OPEN, stage_placement_state($theme), 'sans date de clôture');

        $theme->placementdeadline = 1000;
        $this->assertSame(STAGE_PLACEMENT_OPEN, stage_placement_state($theme, 999));
        $this->assertSame(STAGE_PLACEMENT_CLOSED, stage_placement_state($theme, 1000));

        $theme->placementmatchedtime = 1200;
        $this->assertSame(STAGE_PLACEMENT_MATCHED, stage_placement_state($theme, 999));
    }

    /**
     * Les vœux doivent être distincts, proposés pour la thématique et au nombre demandé ; ils se
     * remplacent, se retirent, et sont refusés une fois clos.
     */
    public function test_save_wishes(): void {
        global $DB;
        [, $theme, [$a, $b, $c], [$student]] = $this->fixture(1);
        $other = $this->getDataGenerator()->get_plugin_generator('mod_stage')->create_placement_offer(
            $this->getDataGenerator()->get_plugin_generator('mod_stage')->create_theme($theme->stageid)
        );

        $this->assertSame('placementwishesduplicate', stage_placement_save_wishes($theme, $student->id, [$a->id, $a->id]));
        $this->assertSame('placementwishesunknown', stage_placement_save_wishes($theme, $student->id, [$a->id, $other->id]));
        $this->assertSame('placementwishesincomplete', stage_placement_save_wishes($theme, $student->id, [$a->id]));
        $this->assertSame([], stage_placement_get_wishes($theme->id, $student->id));

        $this->assertNull(stage_placement_save_wishes($theme, $student->id, [$b->id, $a->id]));
        $this->assertSame([(int) $b->id, (int) $a->id], stage_placement_get_wishes($theme->id, $student->id));

        // Un nouvel enregistrement remplace le précédent.
        $this->assertNull(stage_placement_save_wishes($theme, $student->id, [$c->id, $b->id]));
        $this->assertSame([(int) $c->id, (int) $b->id], stage_placement_get_wishes($theme->id, $student->id));

        // Retrait.
        $this->assertNull(stage_placement_save_wishes($theme, $student->id, []));
        $this->assertSame(0, $DB->count_records('stage_placement_wish', ['themeid' => $theme->id]));

        // Clôture passée : plus aucun changement.
        $DB->set_field('stage_theme', 'placementdeadline', time() - 10, ['id' => $theme->id]);
        $this->assertSame('placementwishesclosed', stage_placement_save_wishes($theme, $student->id, [$a->id, $b->id]));
    }

    /**
     * Avec moins d'organismes que de vœux demandés, l'étudiant les classe tous.
     */
    public function test_required_wishes_capped_by_offers(): void {
        $theme = (object) ['placementchoices' => 5];
        $this->assertSame(3, stage_placement_required_wishes($theme, 3));
        $this->assertSame(5, stage_placement_required_wishes($theme, 8));
        $this->assertSame(0, stage_placement_required_wishes($theme, 0));
    }

    /**
     * Dans l'ordre de passage, chacun reçoit le mieux classé de ses vœux où il reste une place ;
     * les places ne sont jamais dépassées et un étudiant dont tous les vœux sont complets reste
     * sans affectation.
     */
    public function test_matching_follows_order_and_capacity(): void {
        global $DB;
        [, $theme, [$a, $b], [$s1, $s2, $s3]] = $this->fixture(3);
        foreach ([$s1, $s2, $s3] as $student) {
            $this->assertNull(stage_placement_save_wishes($theme, $student->id, [$a->id, $b->id]));
        }

        $result = stage_placement_run_matching($theme, [$s2->id, $s3->id, $s1->id]);

        $this->assertEquals([$s2->id => $a->id, $s3->id => $b->id], $result->assigned);
        $this->assertEquals([$s1->id], $result->unassigned);
        $this->assertEquals(1, stage_placement_get_assignment($theme->id, $s2->id)->wishrank);
        $this->assertEquals(2, stage_placement_get_assignment($theme->id, $s3->id)->wishrank);
        $this->assertFalse(stage_placement_get_assignment($theme->id, $s1->id));
        $this->assertSame(STAGE_PLACEMENT_MATCHED, stage_placement_state($this->reload($theme)));

        // Les vœux sont clos une fois l'appariement fait.
        $this->assertSame('placementwishesclosed', stage_placement_save_wishes($theme, $s1->id, [$b->id, $a->id]));
        $this->assertSame(2, $DB->count_records('stage_placement_assign', ['themeid' => $theme->id]));
    }

    /**
     * Rejouer l'appariement ne défait rien : seuls les étudiants sans affectation y passent, sur
     * les places restantes (tour complémentaire après ajout de places).
     */
    public function test_matching_again_is_a_complementary_round(): void {
        global $DB;
        [, $theme, [$a, $b], [$s1, $s2, $s3]] = $this->fixture(3);
        foreach ([$s1, $s2, $s3] as $student) {
            stage_placement_save_wishes($theme, $student->id, [$a->id, $b->id]);
        }
        stage_placement_run_matching($theme, [$s1->id, $s2->id, $s3->id]);
        $matchedtime = $this->reload($theme)->placementmatchedtime;

        $again = stage_placement_run_matching($this->reload($theme));
        $this->assertSame([], $again->assigned);
        $this->assertEquals([$s3->id], $again->unassigned);

        $DB->set_field('stage_placement_offer', 'places', 2, ['id' => $b->id]);
        $again = stage_placement_run_matching($this->reload($theme));
        $this->assertEquals([$s3->id => $b->id], $again->assigned);
        $this->assertEquals($a->id, stage_placement_get_assignment($theme->id, $s1->id)->offerid);
        $this->assertEquals($matchedtime, $this->reload($theme)->placementmatchedtime);
    }

    /**
     * Le tirage au sort ne dépasse jamais les places et n'affecte qu'à un vœu de l'étudiant ; un
     * étudiant désinscrit du cours n'est pas apparié.
     */
    public function test_random_matching_respects_wishes_and_enrolment(): void {
        global $DB;
        [, $theme, [$a, $b, $c], $students, $course] = $this->fixture(6);
        $wishes = [];
        foreach ($students as $index => $student) {
            $wishes[$student->id] = $index % 2 ? [(int) $a->id, (int) $c->id] : [(int) $b->id, (int) $c->id];
            stage_placement_save_wishes($theme, $student->id, $wishes[$student->id]);
        }
        $gone = array_pop($students);
        $enrol = enrol_get_plugin('manual');
        $instance = $DB->get_record('enrol', ['courseid' => $course->id, 'enrol' => 'manual'], '*', MUST_EXIST);
        $enrol->unenrol_user($instance, $gone->id);

        $result = stage_placement_run_matching($theme);

        $this->assertArrayNotHasKey($gone->id, $result->assigned);
        $this->assertNotContains($gone->id, $result->unassigned);
        $this->assertCount(5, $result->assigned + array_flip($result->unassigned));
        // Quatre places pour cinq étudiants : toutes sont pourvues.
        $this->assertCount(4, $result->assigned);
        $peroffer = array_count_values($result->assigned);
        foreach ([$a, $b, $c] as $offer) {
            $this->assertLessThanOrEqual($offer->places, $peroffer[$offer->id] ?? 0);
        }
        foreach ($result->assigned as $userid => $offerid) {
            $this->assertContains((int) $offerid, $wishes[$userid]);
        }
    }

    /**
     * La DEVE affecte, déplace et retire à la main, dans la limite des places.
     */
    public function test_manual_assignment(): void {
        [, $theme, [$a, $b], [$s1, $s2]] = $this->fixture(2);
        $deve = $this->getDataGenerator()->create_user();
        stage_placement_save_wishes($theme, $s1->id, [$b->id, $a->id]);

        $this->assertNull(stage_placement_set_assignment($theme, $s1->id, $a->id, $deve->id));
        $assignment = stage_placement_get_assignment($theme->id, $s1->id);
        $this->assertEquals(2, $assignment->wishrank, 'second vœu de l\'étudiant');
        $this->assertEquals($deve->id, $assignment->assignedby);

        // Organisme complet.
        $this->assertSame('placementofferfull', stage_placement_set_assignment($theme, $s2->id, $a->id, $deve->id));
        $this->assertNull(stage_placement_set_assignment($theme, $s2->id, $b->id, $deve->id));
        $this->assertEquals(0, stage_placement_get_assignment($theme->id, $s2->id)->wishrank, 'hors vœux');

        // Un étudiant affecté ne modifie plus ses vœux, et l'appariement le laisse en place.
        $this->assertSame('placementalreadyassigned', stage_placement_save_wishes($theme, $s1->id, [$a->id, $b->id]));
        $this->assertSame([], stage_placement_run_matching($theme)->assigned);

        // Retrait : la place est libérée.
        $this->assertNull(stage_placement_set_assignment($theme, $s1->id, 0, $deve->id));
        $this->assertFalse(stage_placement_get_assignment($theme->id, $s1->id));
        $this->assertNull(stage_placement_set_assignment($theme, $s2->id, $a->id, $deve->id));
    }

    /**
     * Un organisme où des étudiants sont affectés ne se supprime pas ; sinon ses vœux partent avec lui.
     */
    public function test_delete_offer(): void {
        global $DB;
        [, $theme, [$a, $b], [$s1]] = $this->fixture(1);
        stage_placement_save_wishes($theme, $s1->id, [$a->id, $b->id]);
        stage_placement_set_assignment($theme, $s1->id, $a->id, 2);

        $this->assertFalse(stage_placement_delete_offer($theme->id, $a->id));
        $this->assertTrue($DB->record_exists('stage_placement_offer', ['id' => $a->id]));

        $this->assertTrue(stage_placement_delete_offer($theme->id, $b->id));
        $this->assertFalse($DB->record_exists('stage_placement_offer', ['id' => $b->id]));
        $this->assertSame([(int) $a->id], stage_placement_get_wishes($theme->id, $s1->id));
    }

    /**
     * Règle d'une demande de convention sur une thématique à organismes proposés.
     */
    public function test_request_errors(): void {
        global $DB;
        [, $theme, [$a], [$student]] = $this->fixture(1);
        $DB->set_field('stage_placement_offer', 'siret', self::SIRET, ['id' => $a->id]);
        stage_placement_set_assignment($theme, $student->id, $a->id, 2);
        $assignment = stage_placement_get_assignment($theme->id, $student->id);
        $france = ['structure' => 'Ferme du Haut', 'abroad' => 0, 'siret' => ''];
        $withsiret = ['siret' => self::SIRET] + $france;

        // Thématique ordinaire : aucune contrainte.
        $this->assertSame([], stage_placement_request_errors((object) ['id' => 5, 'placementenabled' => 0], $france, null));

        // À partir de l'affectation : la demande porte sur l'organisme attribué, SIRET facultatif.
        $assigned = ['structure' => ' clinique a ', 'abroad' => 0, 'siret' => ''];
        $this->assertSame([], stage_placement_request_errors($theme, $assigned, $assignment));
        $this->assertSame([], stage_placement_request_errors($theme, ['siret' => '732 829 320 00074'] + $assigned, $assignment));
        // Autre organisme, ou autre SIRET : refusé, l'affectation ne couvre que l'organisme attribué.
        $this->assertArrayHasKey('structure', stage_placement_request_errors($theme, $withsiret, $assignment));
        $this->assertArrayHasKey(
            'siret',
            stage_placement_request_errors($theme, ['siret' => '35600000000048'] + $assigned, $assignment)
        );
        // L'affectation d'une autre thématique ne vaut pas pour celle-ci.
        $other = (object) ['themeid' => $theme->id + 1, 'offerid' => $a->id];
        $this->assertArrayHasKey('themeid', stage_placement_request_errors($theme, $assigned, $other));

        // Hors liste non autorisé : refusé, sauf pour un stage déjà enregistré (par la DEVE).
        $this->assertArrayHasKey('themeid', stage_placement_request_errors($theme, $withsiret, null));
        $this->assertArrayHasKey('siret', stage_placement_request_errors($theme, $france, null, true));
        $this->assertSame([], stage_placement_request_errors($theme, $withsiret, null, true));

        // Hors liste autorisé : SIRET obligatoire en France.
        $theme->placementofflist = 1;
        $this->assertArrayHasKey('siret', stage_placement_request_errors($theme, $france, null));
        $this->assertArrayHasKey('siret', stage_placement_request_errors($theme, ['siret' => ' '] + $france, null));
        $this->assertSame([], stage_placement_request_errors($theme, $withsiret, null));

        // À l'étranger : dispensé de SIRET si le pays est indiqué et n'est pas la France.
        $abroad = ['abroad' => 1] + $france;
        $this->assertSame([], stage_placement_request_errors($theme, ['country' => 'Belgique'] + $abroad, null));
        $this->assertArrayHasKey('country', stage_placement_request_errors($theme, $abroad, null));
        $this->assertArrayHasKey('country', stage_placement_request_errors($theme, ['country' => '  '] + $abroad, null));
        $this->assertArrayHasKey('country', stage_placement_request_errors($theme, ['country' => 'FRANCE'] + $abroad, null));
        $frenchwithsiret = ['country' => 'France', 'siret' => self::SIRET] + $abroad;
        $this->assertSame([], stage_placement_request_errors($theme, $frenchwithsiret, null));
    }

    /**
     * Valeurs d'une demande complète, hors champs de l'organisme d'accueil et de la thématique.
     *
     * @param \stdClass $referent
     * @param \stdClass $template
     * @param \stdClass $theme
     * @return array
     */
    private function request(\stdClass $referent, \stdClass $template, \stdClass $theme): array {
        $date = function (int $days): array {
            $time = time() + $days * DAYSECS;
            return ['day' => (int) userdate($time, '%d'), 'month' => (int) userdate($time, '%m'),
                'year' => (int) userdate($time, '%Y')];
        };
        return [
            'id' => 0, 'themeid' => $theme->id, 'studyyear' => 3, 'structure' => 'Clinique du Parc', 'abroad' => 0,
            'country' => '', 'declaredduration' => 5, 'conventionlang' => 'fr', 'conventiontemplateid' => $template->id,
            'paperrequestedbystudent' => 0, 'referentteacherid' => $referent->id, 'yearsituation' => 'normal',
            'stagetype' => 'obligatoire', 'periodrepeats' => 1, 'perioddatestart' => [0 => $date(30)],
            'perioddateend' => [0 => $date(40)], 'studentbirthdate' => ['day' => 1, 'month' => 1, 'year' => 2000],
            'studentaddress' => '1 rue de la Gare', 'studentphone' => '0600000000', 'hostaddress' => '2 avenue des Champs',
            'hostrepresentative' => 'Dr Martin', 'hostrepresentativetitle' => 'Gérant', 'hostservice' => 'Rurale',
            'hostphone' => '0478000000', 'hostemail' => 'clinique@example.com', 'siret' => '', 'hostlocation' => '',
            'tutorname' => 'Dr Durand', 'tutorfunction' => 'Vétérinaire', 'tutorphone' => '0478000001',
            'tutoremail' => 'tuteur@example.com', 'nightpresence' => 0, 'sundaypresence' => 0, 'holidaypresence' => 0,
            'homebased' => 0, 'othermodality' => '', 'gratificationamount' => '0', 'hasleave' => 0, 'leavedays' => 0,
            'leavemodalities' => '',
        ];
    }

    /**
     * Le formulaire de l'étudiant applique la règle : demande refusée hors liste si la thématique
     * ne l'autorise pas, SIRET exigé en France si elle l'autorise, rien d'exigé à partir de
     * l'affectation de l'étudiant.
     */
    public function test_register_form_applies_placement_rule(): void {
        global $DB;
        [$stage, $theme, [$a], [$student]] = $this->fixture(1);
        $gen = $this->getDataGenerator();
        $stagegen = $gen->get_plugin_generator('mod_stage');
        $referent = $gen->create_user();
        $template = $stagegen->create_convention_template($stage, ['lang' => 'fr']);
        $this->setUser($student);
        $base = $this->request($referent, $template, $theme);

        $make = function (array $submitted, ?\stdClass $assignment = null) use ($stage, $student, $referent, $theme, $template) {
            student_register_form::mock_submit($submitted);
            return new student_register_form(null, [
                'themes' => [$theme->id => $this->reload($theme)],
                'templates' => [$template->id => $template],
                'referentteachers' => [$referent->id => $referent],
                'stageid' => $stage->id, 'userid' => $student->id, 'stage' => $stage, 'editing' => false,
                'excludeentryid' => 0, 'periods' => [], 'checklistsbytheme' => [], 'requestquestionsbytheme' => [],
                'assignment' => $assignment, 'existingthemeid' => 0,
            ]);
        };
        $error = function (\moodleform $form, string $field): ?string {
            $property = new \ReflectionProperty(\moodleform::class, '_form');
            $property->setAccessible(true);
            return $property->getValue($form)->getElementError($field);
        };

        // Hors liste non autorisé.
        $form = $make(['siret' => self::SIRET] + $base);
        $this->assertNull($form->get_data());
        $this->assertSame(get_string('placementrequired', 'mod_stage'), $error($form, 'themeid'));

        // À partir de l'affectation : accepté sans SIRET pour l'organisme attribué, refusé pour un autre.
        stage_placement_set_assignment($theme, $student->id, $a->id, 2);
        $assignment = stage_placement_get_assignment($theme->id, $student->id);
        $this->assertNotNull($make(['structure' => 'Clinique A'] + $base, $assignment)->get_data());
        $form = $make($base, $assignment);
        $this->assertNull($form->get_data());
        $this->assertNotEmpty($error($form, 'structure'));

        // Hors liste autorisé, mais l'étudiant garde une place : il doit d'abord y renoncer.
        $DB->set_field('stage_theme', 'placementofflist', 1, ['id' => $theme->id]);
        $form = $make(['siret' => self::SIRET] + $base);
        $this->assertNull($form->get_data());
        $this->assertSame(get_string('placementrenouncefirst', 'mod_stage', 'Clinique A'), $error($form, 'themeid'));
        $this->assertNull(stage_placement_renounce($this->reload($theme), $student->id));

        // Hors liste autorisé : SIRET obligatoire en France, facultatif à l'étranger.
        $form = $make($base);
        $this->assertNull($form->get_data());
        $this->assertSame(get_string('placementsiretrequired', 'mod_stage'), $error($form, 'siret'));
        $this->assertNotNull($make(['siret' => self::SIRET] + $base)->get_data());
        $this->assertNotNull($make(['abroad' => 1, 'country' => 'Belgique'] + $base)->get_data());
        // « À l'étranger » sans pays ne dispense pas du SIRET.
        $form = $make(['abroad' => 1, 'country' => ''] + $base);
        $this->assertNull($form->get_data());
        $this->assertSame(get_string('placementcountryrequired', 'mod_stage'), $error($form, 'country'));
    }

    /**
     * Les coordonnées de l'organisme attribué préremplissent la demande ; un pays en fait un stage
     * à l'étranger, et un champ vide n'est pas prérempli.
     */
    public function test_prefill(): void {
        [, $theme] = $this->fixture(0);
        $stagegen = $this->getDataGenerator()->get_plugin_generator('mod_stage');
        $offer = $stagegen->create_placement_offer($theme, [
            'name' => 'Clinique du Lac', 'address' => '3 quai du Lac, Annecy', 'siret' => '732 829 320 00074',
            'representative' => 'Dr Lac', 'tutoremail' => 'tuteur@example.com',
        ]);

        $data = stage_placement_prefill($offer);
        $this->assertSame('Clinique du Lac', $data['structure']);
        $this->assertSame('3 quai du Lac, Annecy', $data['hostaddress']);
        $this->assertSame(self::SIRET, $data['siret'], 'SIRET normalisé à l\'enregistrement');
        $this->assertSame('Dr Lac', $data['hostrepresentative']);
        $this->assertSame('tuteur@example.com', $data['tutoremail']);
        $this->assertSame(0, $data['abroad']);
        $this->assertArrayNotHasKey('hostphone', $data);

        $abroad = $stagegen->create_placement_offer($theme, ['name' => 'Clinique de Liège', 'country' => 'Belgique']);
        $data = stage_placement_prefill($abroad);
        $this->assertSame(1, $data['abroad']);
        $this->assertSame('Belgique', $data['country']);
    }

    /**
     * Une affectation sert une fois : elle redevient utilisable si le stage qui en découle est
     * annulé ou supprimé.
     */
    public function test_assignment_usable_until_entry_registered(): void {
        global $DB;
        [$stage, $theme, [$a], [$student]] = $this->fixture(1);
        $stagegen = $this->getDataGenerator()->get_plugin_generator('mod_stage');
        stage_placement_set_assignment($theme, $student->id, $a->id, 2);
        $assignment = stage_placement_get_assignment($theme->id, $student->id);
        $this->assertTrue(stage_placement_assignment_usable($assignment));

        $entry = $stagegen->create_entry($stage, $student->id, $theme);
        stage_placement_link_entry($assignment->id, $entry->id);
        $this->assertFalse(stage_placement_assignment_usable_now($assignment->id));
        $this->assertEquals($assignment->id, stage_placement_get_entry_assignment($entry->id)->id);

        $DB->set_field('stage_entry', 'status', STAGE_STATUS_ANNULE, ['id' => $entry->id]);
        $this->assertTrue(stage_placement_assignment_usable_now($assignment->id));

        $DB->set_field('stage_entry', 'status', STAGE_STATUS_ENREGISTRE, ['id' => $entry->id]);
        stage_delete_entries([$entry->id]);
        $assignment = stage_placement_get_assignment($theme->id, $student->id);
        $this->assertNull($assignment->entryid);
        $this->assertTrue(stage_placement_assignment_usable($assignment));
    }

    /**
     * Reprise de stages précédents : un organisme par SIRET (ou par nom), avec les coordonnées du
     * stage le plus récent, sans les stages annulés ; un organisme déjà proposé n'est pas rajouté.
     */
    public function test_past_organisations(): void {
        global $DB;
        [$stage, $theme, , [$s1, $s2]] = $this->fixture(2);
        $stagegen = $this->getDataGenerator()->get_plugin_generator('mod_stage');
        $other = $stagegen->create_theme($stage, ['name' => 'Équine']);
        $old = $stagegen->create_entry($stage, $s1->id, $other, [
            'structure' => 'Clinique du Parc', 'datestart' => make_timestamp(2025, 3, 1), 'dateend' => make_timestamp(2025, 3, 10),
        ]);
        $recent = $stagegen->create_entry($stage, $s2->id, $other, [
            'structure' => 'clinique du PARC', 'datestart' => make_timestamp(2026, 3, 1), 'dateend' => make_timestamp(2026, 3, 10),
        ]);
        stage_save_convention_detail($old->id, (object) ['hostaddress' => 'Ancienne adresse', 'referentteacherid' => null]);
        stage_save_convention_detail($recent->id, (object) ['hostaddress' => 'Nouvelle adresse', 'tutorname' => 'Dr Neuf']);
        $stagegen->create_entry($stage, $s1->id, $theme, [
            'structure' => 'Ferme de Liège', 'abroad' => 1, 'country' => 'Belgique',
            'datestart' => make_timestamp(2026, 5, 1), 'dateend' => make_timestamp(2026, 5, 10),
        ]);
        $cancelled = $stagegen->create_entry($stage, $s2->id, $theme, [
            'structure' => 'Stage annulé', 'datestart' => make_timestamp(2026, 6, 1), 'dateend' => make_timestamp(2026, 6, 10),
        ]);
        $DB->set_field('stage_entry', 'status', STAGE_STATUS_ANNULE, ['id' => $cancelled->id]);

        $organisations = array_values(stage_placement_get_past_organisations($stage->id));
        $this->assertSame(['clinique du PARC', 'Ferme de Liège'], array_column($organisations, 'name'));
        $this->assertSame(2, $organisations[0]->count);
        $this->assertSame('Nouvelle adresse', $organisations[0]->address);
        $this->assertSame('Dr Neuf', $organisations[0]->tutorname);
        $this->assertSame('Belgique', $organisations[1]->country);

        // Filtre par thématique source.
        $this->assertCount(1, stage_placement_get_past_organisations($stage->id, $other->id));

        $before = count(stage_placement_get_offers($theme->id));
        $this->assertSame(2, stage_placement_add_offers($theme->id, $organisations));
        $this->assertSame(0, stage_placement_add_offers($theme->id, $organisations), 'déjà proposés');
        $this->assertCount($before + 2, stage_placement_get_offers($theme->id));
    }

    /**
     * Import Excel : colonnes reconnues par leur intitulé dans n'importe quel ordre, organisme
     * existant mis à jour sans effacer ce que le classeur ne renseigne pas, lignes en erreur signalées.
     */
    public function test_import(): void {
        global $DB;
        [, $theme, [$a]] = $this->fixture(0);
        $DB->set_field('stage_placement_offer', 'address', 'Adresse connue', ['id' => $a->id]);

        $records = placement_offer_importer::parse_rows([
            0 => ['', '', '', '', ''],
            1 => ['Nombre de places', 'Organisme', 'N° SIRET', 'Pays', 'Courriel du tuteur'],
            2 => ['3', 'clinique a', '', '', ''],
            3 => ['', 'Clinique du Lac', '732 829 320 00074', '', 'tuteur@example.com'],
            4 => ['deux', 'Clinique illisible', '', '', ''],
            5 => ['1', 'Clinique sans clé', '12345678901234', '', ''],
            6 => ['1', '', '', '', ''],
            7 => ['2', 'Clinique de Liège', '', 'Belgique', 'pas-une-adresse'],
        ]);
        $this->assertCount(6, $records);
        $this->assertSame(3, $records[0]->line);

        $results = placement_offer_importer::import($theme, $records);
        $this->assertSame(1, $results->added);
        $this->assertSame(1, $results->updated);
        $this->assertCount(4, $results->errors);

        $updated = $DB->get_record('stage_placement_offer', ['id' => $a->id]);
        $this->assertEquals(3, $updated->places);
        $this->assertSame('clinique a', $updated->name, 'les cellules renseignées remplacent les valeurs connues');
        $this->assertSame('Adresse connue', $updated->address);
        $added = $DB->get_record('stage_placement_offer', ['themeid' => $theme->id, 'siret' => self::SIRET]);
        $this->assertSame('Clinique du Lac', $added->name);
        $this->assertEquals(1, $added->places);

        // Réimport du même classeur : rien n'est ajouté une seconde fois.
        $results = placement_offer_importer::import($theme, $records);
        $this->assertSame(0, $results->added);
        $this->assertSame(2, $results->updated);
    }

    /**
     * Sans colonne du nom de l'organisme, le classeur est refusé ; les intitulés du modèle sont
     * reconnus en français comme en anglais.
     */
    public function test_import_headers(): void {
        $this->resetAfterTest();
        foreach (['fr', 'en'] as $lang) {
            $headers = array_values(placement_offer_importer::template_headers($lang));
            $records = placement_offer_importer::parse_rows([0 => $headers, 1 => array_keys($headers)]);
            $this->assertCount(count($headers) + 1, get_object_vars($records[0]), $lang);
        }

        $this->expectException(\moodle_exception::class);
        placement_offer_importer::parse_rows([0 => ['Adresse', 'Places'], 1 => ['1 rue', '2']]);
    }

    /**
     * La tâche planifiée apparie les thématiques dont les vœux sont clos, une seule fois, et
     * annonce le résultat à chaque étudiant qui avait des vœux, par la tâche ponctuelle mise en
     * file avec le tour.
     */
    public function test_task_matches_closed_themes_and_notifies(): void {
        global $DB;
        [, $theme, [$a, $b], [$s1, $s2, $s3]] = $this->fixture(3);
        stage_placement_save_wishes($theme, $s1->id, [$a->id, $b->id]);
        stage_placement_save_wishes($theme, $s2->id, [$a->id, $b->id]);
        stage_placement_save_wishes($theme, $s3->id, [$a->id, $b->id]);
        $task = new \mod_stage\task\run_placement_matching();

        // Vœux encore ouverts : rien ne se passe.
        $sink = $this->redirectEmails();
        ob_start();
        $task->execute();
        $this->assertSame(0, $DB->count_records('stage_placement_assign', ['themeid' => $theme->id]));

        $DB->set_field('stage_theme', 'placementdeadline', time() - 60, ['id' => $theme->id]);
        $task->execute();
        $this->assertSame(2, $DB->count_records('stage_placement_assign', ['themeid' => $theme->id]));
        $this->assertSame(0, $sink->count(), 'les courriels partent par la tâche ponctuelle');
        $this->assertCount(1, \core\task\manager::get_adhoc_tasks(\mod_stage\task\notify_placement_results::class));
        $this->runAdhocTasks(\mod_stage\task\notify_placement_results::class);
        $this->assertSame(3, $sink->count());
        $bodies = implode("\n", array_map(fn($message) => quoted_printable_decode($message->body), $sink->get_messages()));
        $this->assertStringContainsString('Clinique A', $bodies);
        $this->assertStringContainsString('Clinique B', $bodies);

        // Second passage : la thématique est déjà appariée.
        $sink->clear();
        $task->execute();
        ob_end_clean();
        $this->assertSame(0, $sink->count());
        $this->assertSame(2, $DB->count_records('stage_placement_assign', ['themeid' => $theme->id]));
    }

    /**
     * Réinitialisation du cours et suppression de la thématique : vœux et affectations partent,
     * les organismes restent tant que la thématique existe, et les vœux sont rouverts.
     */
    public function test_reset_and_delete(): void {
        global $DB;
        [$stage, $theme, [$a, $b], [$s1]] = $this->fixture(1);
        stage_placement_save_wishes($theme, $s1->id, [$a->id, $b->id]);
        stage_placement_run_matching($theme);

        stage_placement_reset_userdata($stage->id);
        $this->assertSame(0, $DB->count_records('stage_placement_wish', ['themeid' => $theme->id]));
        $this->assertSame(0, $DB->count_records('stage_placement_assign', ['themeid' => $theme->id]));
        $this->assertSame(3, $DB->count_records('stage_placement_offer', ['themeid' => $theme->id]));
        $this->assertSame(STAGE_PLACEMENT_OPEN, stage_placement_state($this->reload($theme)));

        stage_placement_delete_themes_data([$theme->id]);
        $this->assertSame(0, $DB->count_records('stage_placement_offer', ['themeid' => $theme->id]));
    }

    /**
     * Erreur de validation portée par un champ d'un formulaire déjà soumis.
     *
     * @param \moodleform $form
     * @param string $field
     * @return string|null
     */
    private function field_error(\moodleform $form, string $field): ?string {
        $property = new \ReflectionProperty(\moodleform::class, '_form');
        $property->setAccessible(true);
        return $property->getValue($form)->getElementError($field);
    }

    /**
     * Un organisme est nettoyé avant enregistrement : espaces retirés, SIRET normalisé, valeurs
     * ramenées à la longueur de leur colonne, au moins une place, champs inconnus écartés.
     */
    public function test_clean_offer(): void {
        $this->resetAfterTest();
        $clean = stage_placement_clean_offer([
            'name' => '  Clinique du Lac  ',
            'siret' => '732.829.320-00074',
            'phone' => str_repeat('0', 45),
            'address' => str_repeat('é', 300),
            'places' => 0,
            'description' => "  Accueil en mars.\n",
            'themeid' => 99,
            'inconnu' => 'x',
        ]);
        $this->assertSame('Clinique du Lac', $clean->name);
        $this->assertSame(self::SIRET, $clean->siret);
        $this->assertSame(30, \core_text::strlen($clean->phone));
        $this->assertSame(255, \core_text::strlen($clean->address), 'tronqué en caractères, pas en octets');
        $this->assertSame(1, $clean->places);
        $this->assertSame('Accueil en mars.', $clean->description);
        $this->assertFalse(property_exists($clean, 'themeid'));
        $this->assertFalse(property_exists($clean, 'inconnu'));

        // Un champ absent reste absent : une mise à jour partielle n'efface rien.
        $partial = stage_placement_clean_offer(['places' => 4]);
        $this->assertSame(['places' => 4], get_object_vars($partial));
    }

    /**
     * Deux organismes se rapprochent par leur SIRET, à défaut par leur nom sans tenir compte de
     * la casse, des accents ni de la ponctuation.
     */
    public function test_offer_key(): void {
        $this->assertSame(stage_placement_offer_key('Clinique du Parc'), stage_placement_offer_key('  clinique  du PARC '));
        $this->assertSame(stage_placement_offer_key('Équine Sud-Est'), stage_placement_offer_key('equine sud est'));
        $this->assertNotSame(stage_placement_offer_key('Clinique 1'), stage_placement_offer_key('Clinique 2'));
        $this->assertSame(
            stage_placement_offer_key('Nom A', '732 829 320 00074'),
            stage_placement_offer_key('Nom B', self::SIRET)
        );
        $this->assertNotSame(stage_placement_offer_key('Nom A', self::SIRET), stage_placement_offer_key('Nom A'));
    }

    /**
     * Un organisme ne se modifie que dans sa thématique ; l'enregistrement met à jour sans
     * dupliquer.
     */
    public function test_save_offer_update(): void {
        global $DB;
        [$stage, $theme, [$a]] = $this->fixture(0);
        $other = $this->getDataGenerator()->get_plugin_generator('mod_stage')->create_theme($stage);

        $this->assertEquals($a->id, stage_placement_save_offer($theme->id, ['places' => 5, 'location' => 'Aveize'], $a->id));
        $updated = $DB->get_record('stage_placement_offer', ['id' => $a->id]);
        $this->assertEquals(5, $updated->places);
        $this->assertSame('Aveize', $updated->location);
        $this->assertSame('Clinique A', $updated->name);
        $this->assertSame(3, $DB->count_records('stage_placement_offer', ['themeid' => $theme->id]));

        $this->expectException(\dml_missing_record_exception::class);
        stage_placement_save_offer($other->id, ['places' => 9], $a->id);
    }

    /**
     * Places libres : jamais négatives, même si la DEVE a réduit les places d'un organisme déjà
     * pourvu, et les affectations à un organisme supprimé sont ignorées.
     */
    public function test_remaining_places(): void {
        $offers = [1 => (object) ['id' => 1, 'places' => 2], 2 => (object) ['id' => 2, 'places' => 1]];
        $assignments = [
            (object) ['offerid' => 1], (object) ['offerid' => 2], (object) ['offerid' => 2], (object) ['offerid' => 7],
        ];
        $this->assertSame([1 => 1, 2 => 0], stage_placement_remaining_places($offers, $assignments));
        $this->assertSame([1 => 2, 2 => 1], stage_placement_remaining_places($offers, []));
    }

    /**
     * L'appariement sans vœux, ou sans organisme, n'affecte personne mais clôt la campagne ; un
     * vœu dont l'organisme a été supprimé entre-temps est sauté.
     */
    public function test_matching_edge_cases(): void {
        global $DB;
        [, $theme, [$a, $b, $c], [$s1, $s2]] = $this->fixture(2);

        $result = stage_placement_run_matching($theme);
        $this->assertSame([], $result->assigned);
        $this->assertSame([], $result->unassigned);
        $this->assertSame(STAGE_PLACEMENT_MATCHED, stage_placement_state($this->reload($theme)));

        // Réouverture, vœux, puis suppression du premier vœu de s1 avant l'appariement.
        $DB->set_field('stage_theme', 'placementmatchedtime', 0, ['id' => $theme->id]);
        $theme = $this->reload($theme);
        stage_placement_save_wishes($theme, $s1->id, [$a->id, $b->id]);
        stage_placement_save_wishes($theme, $s2->id, [$a->id, $c->id]);
        $DB->delete_records('stage_placement_offer', ['id' => $a->id]);

        $result = stage_placement_run_matching($theme, [$s1->id, $s2->id]);
        $this->assertEquals([$s1->id => $b->id, $s2->id => $c->id], $result->assigned);
        $this->assertEquals(2, stage_placement_get_assignment($theme->id, $s1->id)->wishrank);
    }

    /**
     * Sur un grand nombre de tirages, chaque étudiant en concurrence pour une seule place l'obtient
     * à peu près aussi souvent que les autres : le tirage au sort n'avantage personne.
     */
    public function test_matching_draw_is_fair(): void {
        global $DB;
        [, $theme, [$a, $b], $students] = $this->fixture(4);
        foreach ($students as $student) {
            stage_placement_save_wishes($theme, $student->id, [$a->id, $b->id]);
        }
        $wins = array_fill_keys(array_column($students, 'id'), 0);
        $rounds = 400;
        for ($round = 0; $round < $rounds; $round++) {
            $DB->delete_records('stage_placement_assign', ['themeid' => $theme->id]);
            $result = stage_placement_run_matching($theme);
            $wins[array_search($a->id, $result->assigned)]++;
        }
        // Attendu : 100 par étudiant ; écart-type d'environ 8,7. La borne laisse plus de 5 écarts-types.
        foreach ($wins as $userid => $count) {
            $this->assertGreaterThan(50, $count, "étudiant $userid");
            $this->assertLessThan(150, $count, "étudiant $userid");
        }
        $this->assertSame($rounds, array_sum($wins));
    }

    /**
     * Promotion entière : 300 étudiants, 60 organismes, vœux concentrés sur les mêmes organismes.
     * Aucune place n'est dépassée, chacun reçoit un de ses vœux au bon rang, un étudiant sans
     * affectation n'avait que des vœux complets, et un premier vœu resté libre a toujours été servi.
     */
    public function test_matching_whole_cohort(): void {
        global $DB;
        $this->resetAfterTest();
        $gen = $this->getDataGenerator();
        $stagegen = $gen->get_plugin_generator('mod_stage');
        $course = $gen->create_course();
        $stage = $gen->create_module('stage', ['course' => $course->id]);
        $theme = $stagegen->create_theme($stage, ['placementenabled' => 1, 'placementchoices' => 4]);
        $places = [];
        for ($i = 0; $i < 60; $i++) {
            $offer = $stagegen->create_placement_offer($theme, ['places' => 1 + $i % 5]);
            $places[(int) $offer->id] = (int) $offer->places;
        }
        $offerids = array_keys($places);
        mt_srand(2026);
        $wishes = [];
        $now = time();
        $rows = [];
        for ($i = 0; $i < 300; $i++) {
            $student = $gen->create_and_enrol($course, 'student');
            // Popularité inégale : le carré d'un tirage uniforme favorise les premiers organismes.
            $chosen = [];
            while (count($chosen) < 4) {
                $pick = $offerids[(int) floor((mt_rand() / mt_getrandmax()) ** 2 * 59.999)];
                $chosen[$pick] = $pick;
            }
            $wishes[$student->id] = array_values($chosen);
            foreach ($wishes[$student->id] as $rank => $offerid) {
                $rows[] = (object) ['themeid' => $theme->id, 'userid' => $student->id, 'offerid' => $offerid,
                    'wishrank' => $rank + 1, 'timecreated' => $now];
            }
        }
        $DB->insert_records('stage_placement_wish', $rows);

        $result = stage_placement_run_matching($theme);

        $this->assertCount(300, $result->assigned + array_flip($result->unassigned));
        $used = array_count_values($result->assigned);
        foreach ($used as $offerid => $count) {
            $this->assertLessThanOrEqual($places[$offerid], $count, "organisme $offerid");
        }
        $assignments = stage_placement_get_assignments($theme->id);
        $this->assertCount(count($result->assigned), $assignments);
        foreach ($assignments as $userid => $assignment) {
            $rank = array_search((int) $assignment->offerid, $wishes[$userid], true);
            $this->assertNotFalse($rank, "étudiant $userid affecté hors de ses vœux");
            $this->assertEquals($rank + 1, $assignment->wishrank);
        }
        // Personne ne reste sans affectation alors qu'un de ses vœux a encore une place.
        foreach ($result->unassigned as $userid) {
            foreach ($wishes[$userid] as $offerid) {
                $this->assertSame($places[$offerid], $used[$offerid] ?? 0, "étudiant $userid, organisme $offerid");
            }
        }
        $this->assertNotEmpty($result->unassigned, 'les vœux concentrés laissent des étudiants sans affectation');
    }

    /**
     * La tâche planifiée ne retient que les thématiques activées, à date de clôture passée et pas
     * encore appariées.
     */
    public function test_themes_to_match(): void {
        [$stage, $due] = $this->fixture(0, ['placementdeadline' => 1000]);
        $stagegen = $this->getDataGenerator()->get_plugin_generator('mod_stage');
        $stagegen->create_theme($stage, ['name' => 'À venir', 'placementenabled' => 1, 'placementdeadline' => 3000]);
        $stagegen->create_theme($stage, ['name' => 'Sans date', 'placementenabled' => 1, 'placementdeadline' => 0]);
        $stagegen->create_theme($stage, ['name' => 'Désactivée', 'placementenabled' => 0, 'placementdeadline' => 1000]);
        $stagegen->create_theme($stage, [
            'name' => 'Déjà appariée', 'placementenabled' => 1, 'placementdeadline' => 1000, 'placementmatchedtime' => 1500,
        ]);

        $this->assertSame([], stage_placement_get_themes_to_match(999));
        $this->assertEquals([$due->id], array_keys(stage_placement_get_themes_to_match(2000)));
        $this->assertCount(2, stage_placement_get_themes_to_match(3000));
    }

    /**
     * Rouvrir les vœux après l'appariement : les affectations restent, les étudiants sans
     * affectation refont leurs vœux et passent seuls au tour suivant.
     */
    public function test_reopen_after_matching(): void {
        global $DB;
        [, $theme, [$a, $b, $c], [$s1, $s2]] = $this->fixture(2);
        stage_placement_save_wishes($theme, $s1->id, [$a->id, $b->id]);
        stage_placement_save_wishes($theme, $s2->id, [$a->id, $b->id]);
        $DB->set_field('stage_placement_offer', 'places', 0, ['id' => $b->id]);
        stage_placement_run_matching($theme, [$s1->id, $s2->id]);
        $this->assertFalse(stage_placement_get_assignment($theme->id, $s2->id));

        $DB->set_field('stage_theme', 'placementmatchedtime', 0, ['id' => $theme->id]);
        $theme = $this->reload($theme);
        $this->assertSame(STAGE_PLACEMENT_OPEN, stage_placement_state($theme));
        $this->assertSame('placementalreadyassigned', stage_placement_save_wishes($theme, $s1->id, [$c->id, $b->id]));
        // Tour complémentaire : seuls les organismes qui ont une place libre se classent (ici C seul).
        $this->assertSame([(int) $c->id], array_keys(stage_placement_wishable_offers($theme)));
        $this->assertSame('placementwishesunknown', stage_placement_save_wishes($theme, $s2->id, [$c->id, $a->id]));
        $this->assertNull(stage_placement_save_wishes($theme, $s2->id, [$c->id]));

        $result = stage_placement_run_matching($theme);
        $this->assertEquals([$s2->id => $c->id], $result->assigned);
        $this->assertEquals($a->id, stage_placement_get_assignment($theme->id, $s1->id)->offerid);
    }

    /**
     * L'export liste chaque étudiant avec ses vœux dans l'ordre, l'organisme attribué et le rang
     * du vœu satisfait.
     */
    public function test_export(): void {
        [, $theme, [$a, $b, $c], [$s1, $s2, $s3]] = $this->fixture(3);
        stage_placement_save_wishes($theme, $s1->id, [$b->id, $a->id]);
        stage_placement_save_wishes($theme, $s2->id, [$b->id, $c->id]);
        stage_placement_run_matching($theme, [$s1->id, $s2->id]);
        stage_placement_set_assignment($theme, $s3->id, $a->id, 2);

        $export = \mod_stage\local\placement_export::offers($theme, [$s1->id => $s1, $s2->id => $s2, $s3->id => $s3]);
        $this->assertCount(7, $export['columns']);
        $this->assertSame(
            [$s1->lastname, $s1->firstname, $s1->email, 'Clinique B', 'Clinique A', 'Clinique B',
                get_string('placementwishrank', 'mod_stage', 1)],
            $export['rows'][0]
        );
        $this->assertSame(
            ['Clinique B', 'Clinique C', 'Clinique C', get_string('placementwishrank', 'mod_stage', 2)],
            array_slice($export['rows'][1], 3)
        );
        $this->assertSame(
            ['', '', 'Clinique A', get_string('placementoutsidewishes', 'mod_stage')],
            array_slice($export['rows'][2], 3)
        );
    }

    /**
     * L'encart de l'étudiant suit la campagne : vœux à classer, vœux enregistrés, attente, puis
     * affectation avec l'accès à la demande, et enfin demande déposée. Une thématique masquée ou
     * sans organismes proposés n'y figure pas.
     */
    public function test_student_section(): void {
        global $DB, $PAGE;
        [$stage, $theme, [$a, $b], [$s1, $s2]] = $this->fixture(2);
        $stagegen = $this->getDataGenerator()->get_plugin_generator('mod_stage');
        $stagegen->create_theme($stage, ['name' => 'Thématique ordinaire']);
        $stagegen->create_theme($stage, ['name' => 'Thématique masquée', 'placementenabled' => 1, 'visible' => 0]);
        $cm = get_coursemodule_from_instance('stage', $stage->id, 0, false, MUST_EXIST);
        $PAGE->set_url('/mod/stage/view.php', ['id' => $cm->id]);
        $this->setUser($s1);
        $render = fn($user) => \mod_stage\output\placement_view::student_section($stage, $cm, $user->id);

        $html = $render($s1);
        $this->assertStringContainsString('Clinique rurale', $html);
        $this->assertStringNotContainsString('ordinaire', $html);
        $this->assertStringNotContainsString('masquée', $html);
        $this->assertStringContainsString(get_string('placementmakewishes', 'mod_stage'), $html);
        $this->assertStringNotContainsString(get_string('placementofflistinfo', 'mod_stage'), $html);

        stage_placement_save_wishes($theme, $s1->id, [$a->id, $b->id]);
        $html = $render($s1);
        $this->assertStringContainsString(get_string('placementeditwishes', 'mod_stage'), $html);
        $this->assertStringContainsString(get_string('placementwishessaved', 'mod_stage', 2), $html);

        $DB->set_field('stage_theme', 'placementdeadline', time() - 5, ['id' => $theme->id]);
        $this->assertStringContainsString(get_string('placementclosedwaiting', 'mod_stage'), $render($s1));

        stage_placement_run_matching($this->reload($theme));
        $html = $render($s1);
        $this->assertStringContainsString('Clinique A', $html);
        $this->assertStringContainsString(get_string('placementcompleterequest', 'mod_stage'), $html);
        $this->assertStringContainsString('placement=' . $theme->id, $html);
        $this->assertStringContainsString(get_string('placementresultnone', 'mod_stage'), $render($s2));

        $DB->set_field('stage_theme', 'placementofflist', 1, ['id' => $theme->id]);
        $this->assertStringContainsString(get_string('placementresultnoneofflist', 'mod_stage'), $render($s2));

        $entry = $stagegen->create_entry($stage, $s1->id, $theme);
        stage_placement_link_entry(stage_placement_get_assignment($theme->id, $s1->id)->id, $entry->id);
        $html = $render($s1);
        $this->assertStringContainsString(get_string('placementrequestdone', 'mod_stage'), $html);
        $this->assertStringNotContainsString(get_string('placementcompleterequest', 'mod_stage'), $html);

        // Activité sans thématique à organismes proposés : pas d'encart.
        $DB->set_field('stage_theme', 'placementenabled', 0, ['stageid' => $stage->id]);
        $this->assertSame('', $render($s1));
    }

    /**
     * Courriel refusé à l'envoi (adresse invalide, serveur indisponible) : l'annonce et la relance
     * sont reprises plus tard pour les seuls étudiants concernés, un nombre borné de fois.
     */
    public function test_unsent_emails_are_retried(): void {
        global $DB;

        [$stage, $theme, [$a], [$s1, $s2]] = $this->fixture(2);
        $cm = get_coursemodule_from_instance('stage', $stage->id, 0, false, MUST_EXIST);
        $sink = $this->redirectEmails();
        $DB->set_field('user', 'email', 'adresse invalide', ['id' => $s2->id]);

        $failed = [];
        $result = (object) ['assigned' => [$s1->id => $a->id, $s2->id => $a->id], 'unassigned' => []];
        $this->assertSame(1, \mod_stage\local\placement_notifier::results($stage, $cm, $theme, $result, $failed));
        $this->assertSame([(int) $s2->id], $failed);
        $this->assertSame(1, \mod_stage\local\placement_notifier::send_reminders($stage, $cm, $theme, [$s1->id, $s2->id], $failed));
        $this->assertSame([(int) $s2->id], $failed);
        $this->assertDebuggingCalledCount(2);
        $sink->clear();

        // La tâche remet en file l'étudiant non joint, lui seul, pour plus tard.
        $pending = function (string $class): array {
            return array_values(\core\task\manager::get_adhoc_tasks($class));
        };
        foreach (
            [
                [\mod_stage\task\notify_placement_results::class, fn($attempt) => \mod_stage\task\notify_placement_results::queue(
                    (int) $theme->id,
                    $result,
                    $attempt
                )],
                [\mod_stage\task\send_placement_reminders::class, fn($attempt) => \mod_stage\task\send_placement_reminders::queue(
                    (int) $theme->id,
                    [$s1->id, $s2->id],
                    $attempt
                )],
            ] as [$class, $queue]
        ) {
            $queue(0);
            $task = $pending($class)[0];
            ob_start();
            $task->execute();
            ob_end_clean();
            $DB->delete_records('task_adhoc', ['id' => $task->get_id()]);
            $this->assertCount(1, $sink->get_messages());
            $sink->clear();
            $retries = $pending($class);
            $this->assertCount(1, $retries);
            $data = $retries[0]->get_custom_data();
            $this->assertSame(1, (int) $data->attempt);
            $targets = array_merge(array_keys((array) ($data->assigned ?? [])), (array) ($data->userids ?? []));
            $this->assertEquals([$s2->id], $targets);
            $this->assertGreaterThan(time() + 30 * MINSECS, $retries[0]->get_next_run_time());
            $DB->delete_records('task_adhoc');

            // Dernière reprise : plus rien n'est remis en file.
            $queue(\mod_stage\local\placement_notifier::RETRIES);
            $task = $pending($class)[0];
            ob_start();
            $task->execute();
            ob_end_clean();
            $DB->delete_records('task_adhoc', ['id' => $task->get_id()]);
            $this->assertCount(0, $pending($class));
            $this->assertDebuggingCalledCount(2);
            $sink->clear();
        }
    }

    /**
     * Le courriel de résultat nomme l'organisme attribué, mène à la page des organismes et dit, à
     * l'étudiant sans affectation, s'il peut déposer une demande hors liste.
     */
    public function test_notification_texts(): void {
        [$stage, $theme, [$a], [$s1, $s2]] = $this->fixture(2, ['placementofflist' => 1]);
        $cm = get_coursemodule_from_instance('stage', $stage->id, 0, false, MUST_EXIST);
        $sink = $this->redirectEmails();

        $sent = \mod_stage\local\placement_notifier::results($stage, $cm, $theme, (object) [
            'assigned' => [$s1->id => $a->id], 'unassigned' => [$s2->id],
        ]);

        $this->assertSame(2, $sent);
        $bodies = [];
        foreach ($sink->get_messages() as $message) {
            $bodies[$message->to] = quoted_printable_decode($message->body);
        }
        $this->assertStringContainsString(get_string('placementresultassigned', 'mod_stage', 'Clinique A'), $bodies[$s1->email]);
        $this->assertStringContainsString('placement.php?id=' . $cm->id, $bodies[$s1->email]);
        $this->assertStringContainsString(
            get_string('placementresultnoneofflist', 'mod_stage'),
            preg_replace('/\s+/', ' ', $bodies[$s2->email])
        );
        $none = (object) ['assigned' => [], 'unassigned' => []];
        $this->assertSame(0, \mod_stage\local\placement_notifier::results($stage, $cm, $theme, $none));
    }

    /**
     * Le transfert d'un étudiant, comme la suppression de ses données, retire ses vœux et libère sa
     * place sans toucher aux autres étudiants ni aux autres activités.
     */
    public function test_delete_users_data(): void {
        global $DB;
        [$stage, $theme, [$a, $b], [$s1, $s2]] = $this->fixture(2);
        stage_placement_save_wishes($theme, $s1->id, [$a->id, $b->id]);
        stage_placement_save_wishes($theme, $s2->id, [$a->id, $b->id]);
        stage_placement_run_matching($theme, [$s1->id, $s2->id]);
        $gen = $this->getDataGenerator();
        $otherstage = $gen->create_module('stage', ['course' => $gen->create_course()->id]);
        $othertheme = $gen->get_plugin_generator('mod_stage')->create_theme($otherstage, ['placementenabled' => 1]);
        $otheroffer = $gen->get_plugin_generator('mod_stage')->create_placement_offer($othertheme);
        stage_placement_set_assignment($othertheme, $s1->id, $otheroffer->id, 2);

        stage_placement_delete_users_data($stage->id, [$s1->id]);

        $this->assertSame([], stage_placement_get_wishes($theme->id, $s1->id));
        $this->assertFalse(stage_placement_get_assignment($theme->id, $s1->id));
        $this->assertEquals($b->id, stage_placement_get_assignment($theme->id, $s2->id)->offerid);
        $this->assertEquals($otheroffer->id, stage_placement_get_assignment($othertheme->id, $s1->id)->offerid);
        $this->assertNull(stage_placement_set_assignment($theme, $s2->id, $a->id, 2), 'la place est libérée');
    }

    /**
     * Demande de convention d'un stage déjà enregistré (convention_request.php) : hors affectation,
     * l'étudiant doit indiquer le SIRET en France, pas à l'étranger ; la DEVE, pour qui la page ne
     * transmet pas la thématique, n'y est pas tenue.
     */
    public function test_request_form_applies_siret_rule(): void {
        [$stage, $theme, [$a], [$student]] = $this->fixture(1);
        $gen = $this->getDataGenerator();
        $stagegen = $gen->get_plugin_generator('mod_stage');
        $referent = $gen->create_user();
        $template = $stagegen->create_convention_template($stage, ['lang' => 'fr']);
        $entry = $stagegen->create_entry($stage, $student->id, $theme);
        $this->setUser($student);
        $base = ['entryid' => $entry->id] + $this->request($referent, $template, $theme);

        $make = function (array $submitted, array $custom) use ($referent, $theme, $template) {
            \mod_stage\form\convention_request_form::mock_submit($submitted);
            return new \mod_stage\form\convention_request_form(null, $custom + [
                'templates' => [$template->id => $template],
                'referentteachers' => [$referent->id => $referent],
                'periods' => [], 'themeid' => (int) $theme->id, 'checklistitems' => [], 'requestquestions' => [],
            ]);
        };
        $student = ['placementtheme' => $theme, 'abroad' => false, 'country' => ''];

        $form = $make($base, $student);
        $this->assertNull($form->get_data());
        $this->assertSame(get_string('placementsiretrequired', 'mod_stage'), $this->field_error($form, 'siret'));
        $this->assertNotNull($make(['siret' => self::SIRET] + $base, $student)->get_data());
        $this->assertNotNull($make($base, ['abroad' => true, 'country' => 'Belgique'] + $student)->get_data());
        // Stage « à l'étranger » sans pays : traité comme un stage en France, erreur portée par le SIRET.
        $form = $make($base, ['abroad' => true] + $student);
        $this->assertNull($form->get_data());
        $this->assertSame(get_string('placementsiretrequired', 'mod_stage'), $this->field_error($form, 'siret'));
        // Demande de la DEVE, ou découlant de l'affectation : la page ne transmet pas la thématique.
        $this->assertNotNull($make($base, ['placementtheme' => null, 'abroad' => false])->get_data());
    }

    /**
     * Formulaire d'un organisme : nom obligatoire, au moins une place, SIRET et courriel du tuteur
     * plausibles.
     */
    public function test_offer_form_validation(): void {
        $this->resetAfterTest();
        $this->setAdminUser();
        $base = ['id' => 1, 'themeid' => 1, 'offerid' => 0, 'name' => 'Clinique du Lac', 'places' => 2,
            'siret' => '732 829 320 00074', 'tutoremail' => 'tuteur@example.com'];
        $make = function (array $submitted) {
            \mod_stage\form\placement_offer_form::mock_submit($submitted);
            return new \mod_stage\form\placement_offer_form();
        };

        $data = $make($base)->get_data();
        $this->assertNotNull($data);
        $this->assertSame('Clinique du Lac', $data->name);

        $badvalues = ['places' => 0, 'siret' => '12345678901234', 'tutoremail' => 'pas-une-adresse', 'name' => '   '];
        foreach ($badvalues as $field => $bad) {
            $form = $make([$field => $bad] + $base);
            $this->assertNull($form->get_data(), $field);
            $this->assertNotEmpty($this->field_error($form, $field), $field);
        }
    }

    /**
     * Fiche de la thématique : avec l'option activée, il faut au moins un vœu à classer ; la case
     * de réouverture n'est proposée qu'une fois l'appariement fait.
     */
    public function test_theme_form_placement_settings(): void {
        $this->resetAfterTest();
        $this->setAdminUser();
        $make = function (array $submitted, bool $matched = false) {
            $custom = ['teachers' => [], 'checklistcount' => 0, 'evallists' => [], 'tutorenabled' => false,
                'filemanageroptions' => [], 'placementmatched' => $matched];
            \mod_stage\form\theme_edit_form::mock_submit($submitted + [
                'id' => 1, 'themeid' => 0, 'name' => 'Rurale', 'requiredduration' => 0, 'sortorder' => 0,
                'minstudyyear' => 0, 'maxstudyyear' => 0, 'reportmode' => STAGE_REPORT_NONE, 'objectivefiles' => 0,
            ]);
            return new \mod_stage\form\theme_edit_form(null, $custom);
        };
        $has = function (\moodleform $form, string $name): bool {
            $property = new \ReflectionProperty(\moodleform::class, '_form');
            $property->setAccessible(true);
            return $property->getValue($form)->elementExists($name);
        };

        $form = $make(['placementenabled' => 1, 'placementchoices' => 0]);
        $this->assertNull($form->get_data());
        $this->assertSame(get_string('placementchoicesinvalid', 'mod_stage'), $this->field_error($form, 'placementchoices'));
        $this->assertFalse($has($form, 'placementreopen'));

        $data = $make(['placementenabled' => 1, 'placementchoices' => 4, 'placementofflist' => 1], true)->get_data();
        $this->assertNotNull($data);
        $this->assertEquals(4, $data->placementchoices);
        $this->assertEquals(1, $data->placementofflist);
        $this->assertEquals(0, $data->placementdeadline, 'date facultative non activée');
        $this->assertTrue($has($make([], true), 'placementreopen'));

        // Option décochée : un nombre de vœux nul n'est pas une erreur.
        $this->assertNotNull($make(['placementenabled' => 0, 'placementchoices' => 0])->get_data());
    }

    /**
     * Deux organismes de même nom qui ont chacun leur SIRET sont deux établissements : l'import les
     * crée tous les deux, la reprise de stages aussi. Sans SIRET d'un côté, le nom suffit à les
     * rapprocher.
     */
    public function test_same_name_different_siret_stay_distinct(): void {
        global $DB;
        [, $theme] = $this->fixture(0);
        $other = '35600000000048';
        $this->assertTrue(stage_siret_valid($other));

        $records = placement_offer_importer::parse_rows([
            0 => ['Organisme', 'SIRET', 'Adresse', 'Places'],
            1 => ['Clinique des Alpes', self::SIRET, 'Annecy', '1'],
            2 => ['Clinique des Alpes', $other, 'Chambéry', '2'],
        ]);
        $results = placement_offer_importer::import($theme, $records);
        $this->assertSame(2, $results->added);
        $this->assertSame(0, $results->updated);
        $address = fn($siret) => $DB->get_field('stage_placement_offer', 'address', ['themeid' => $theme->id, 'siret' => $siret]);
        $this->assertSame('Annecy', $address(self::SIRET));
        $this->assertSame('Chambéry', $address($other));

        // Réimport : chacun est retrouvé par son SIRET.
        $results = placement_offer_importer::import($theme, $records);
        $this->assertSame(0, $results->added);
        $this->assertSame(2, $results->updated);

        // Même nom sans SIRET : rapproché du premier organisme de ce nom, pas ajouté.
        $this->assertSame(0, stage_placement_add_offers($theme->id, [['name' => 'clinique des ALPES']]));
        // Même nom, troisième SIRET : ajouté.
        $this->assertSame(1, stage_placement_add_offers($theme->id, [['name' => 'Clinique des Alpes', 'siret' => '73282932000074']])
            + stage_placement_add_offers($theme->id, [['name' => 'Clinique des Alpes', 'siret' => '55210055400013']]));

        $offers = stage_placement_index_offers(stage_placement_get_offers($theme->id));
        $this->assertNull(stage_placement_find_offer($offers, 'Autre nom', ''));
        $this->assertSame(self::SIRET, stage_placement_find_offer($offers, 'Nom changé', self::SIRET)->siret);
    }

    /**
     * Un pays « France » n'en fait pas un organisme à l'étranger : il est effacé à l'enregistrement,
     * et la demande préremplie reste un stage en France.
     */
    public function test_country_france_is_not_abroad(): void {
        [, $theme] = $this->fixture(0);
        $stagegen = $this->getDataGenerator()->get_plugin_generator('mod_stage');
        foreach (['France', ' france ', 'FR', 'République française'] as $country) {
            $offer = $stagegen->create_placement_offer($theme, ['name' => "Organisme $country", 'country' => $country]);
            $this->assertSame('', $offer->country, $country);
            $this->assertSame(0, stage_placement_prefill($offer)['abroad'], $country);
        }
        $this->assertSame('Belgique', $stagegen->create_placement_offer($theme, ['country' => 'Belgique'])->country);
    }

    /**
     * Les affectations de la DEVE s'appliquent en un lot : deux étudiants échangent leurs
     * organismes, et un lot dont une ligne est refusée n'est pas appliqué du tout.
     */
    public function test_assignments_batch_swap_and_atomicity(): void {
        [, $theme, [$a, $b], [$s1, $s2, $s3]] = $this->fixture(3);
        $this->assertSame([], stage_placement_set_assignments($theme, [$s1->id => $a->id, $s2->id => $b->id], 2));

        // Échange : chacun prend la place que l'autre libère.
        $this->assertSame([], stage_placement_set_assignments($theme, [$s1->id => $b->id, $s2->id => $a->id], 2));
        $this->assertEquals($b->id, stage_placement_get_assignment($theme->id, $s1->id)->offerid);
        $this->assertEquals($a->id, stage_placement_get_assignment($theme->id, $s2->id)->offerid);

        // Lot en partie impossible : s3 vise une place prise, le retrait de s1 n'est pas appliqué non plus.
        $errors = stage_placement_set_assignments($theme, [$s1->id => 0, $s3->id => $a->id], 2);
        $this->assertSame([$s3->id => 'placementofferfull'], $errors);
        $this->assertEquals($b->id, stage_placement_get_assignment($theme->id, $s1->id)->offerid);
        $this->assertFalse(stage_placement_get_assignment($theme->id, $s3->id));

        // Une place libérée dans le même lot peut être reprise.
        $this->assertSame([], stage_placement_set_assignments($theme, [$s2->id => 0, $s3->id => $a->id], 2));
        $this->assertEquals($a->id, stage_placement_get_assignment($theme->id, $s3->id)->offerid);
    }

    /**
     * Une affectation dont la demande de convention est déposée ne se déplace ni ne se retire : le
     * tableau et la convention diraient sinon deux organismes différents. Stage annulé, elle redevient
     * modifiable.
     */
    public function test_used_assignment_is_frozen(): void {
        global $DB;
        [$stage, $theme, [$a, $b], [$s1]] = $this->fixture(1);
        stage_placement_set_assignment($theme, $s1->id, $a->id, 2);
        $entry = $this->getDataGenerator()->get_plugin_generator('mod_stage')->create_entry($stage, $s1->id, $theme);
        stage_placement_link_entry(stage_placement_get_assignment($theme->id, $s1->id)->id, $entry->id);

        $this->assertSame('placementassignmentused', stage_placement_set_assignment($theme, $s1->id, $b->id, 2));
        $this->assertSame('placementassignmentused', stage_placement_set_assignment($theme, $s1->id, 0, 2));
        $this->assertEquals($a->id, stage_placement_get_assignment($theme->id, $s1->id)->offerid);

        $DB->set_field('stage_entry', 'status', STAGE_STATUS_ANNULE, ['id' => $entry->id]);
        $this->assertNull(stage_placement_set_assignment($theme, $s1->id, $b->id, 2));
    }

    /**
     * L'appariement automatique relit la thématique : si la DEVE a repoussé la date, désactivé
     * l'option ou déjà apparié entre-temps, il ne fait rien et ne clôt pas les vœux.
     */
    public function test_automatic_matching_rechecks_the_theme(): void {
        global $DB;
        [, $theme, [$a, $b], [$s1]] = $this->fixture(1, ['placementdeadline' => time() - 60]);
        $DB->set_field('stage_theme', 'placementdeadline', 0, ['id' => $theme->id]);
        stage_placement_save_wishes($theme, $s1->id, [$a->id, $b->id]);
        $stale = clone $theme;

        // Date repoussée après la lecture de la thématique par la tâche.
        $DB->set_field('stage_theme', 'placementdeadline', time() + DAYSECS, ['id' => $theme->id]);
        $result = stage_placement_run_matching($stale, null, true);
        $this->assertTrue($result->skipped);
        $this->assertFalse(stage_placement_get_assignment($theme->id, $s1->id));
        $this->assertSame(STAGE_PLACEMENT_OPEN, stage_placement_state($this->reload($theme)));

        // Option désactivée.
        $DB->set_field('stage_theme', 'placementdeadline', time() - 60, ['id' => $theme->id]);
        $DB->set_field('stage_theme', 'placementenabled', 0, ['id' => $theme->id]);
        $this->assertTrue(stage_placement_run_matching($stale, null, true)->skipped);

        // Vœux clos : l'appariement a lieu, une seule fois.
        $DB->set_field('stage_theme', 'placementenabled', 1, ['id' => $theme->id]);
        $result = stage_placement_run_matching($stale, null, true);
        $this->assertFalse($result->skipped);
        $this->assertEquals([$s1->id => $a->id], $result->assigned);
        $this->assertTrue(stage_placement_run_matching($stale, null, true)->skipped);

        // Lancé par la DEVE, l'appariement reste possible à tout moment.
        $this->assertFalse(stage_placement_run_matching($stale)->skipped);
    }

    /**
     * La réinitialisation efface aussi la date de clôture : sans cela, la tâche planifiée
     * refermerait la campagne de la nouvelle promotion dans l'heure.
     */
    public function test_reset_clears_the_deadline(): void {
        [$stage, $theme, [$a, $b], [$s1]] = $this->fixture(1, ['placementdeadline' => time() - HOURSECS]);
        stage_placement_run_matching($theme);

        stage_placement_reset_userdata($stage->id);

        $theme = $this->reload($theme);
        $this->assertEquals(0, $theme->placementdeadline);
        $this->assertSame(STAGE_PLACEMENT_OPEN, stage_placement_state($theme));
        $this->assertSame([], stage_placement_get_themes_to_match());
        $this->assertNull(stage_placement_save_wishes($theme, $s1->id, [$a->id, $b->id]));
    }

    /**
     * Stage enregistré par la DEVE : la demande découle de l'affectation libre de l'étudiant
     * seulement si le stage est chez l'organisme attribué. Chez un autre organisme, l'affectation
     * n'est pas consommée.
     */
    public function test_assignment_for_entry(): void {
        [$stage, $theme, [$a], [$s1]] = $this->fixture(1);
        $stagegen = $this->getDataGenerator()->get_plugin_generator('mod_stage');
        stage_placement_set_assignment($theme, $s1->id, $a->id, 2);
        $assignment = stage_placement_get_assignment($theme->id, $s1->id);

        $elsewhere = $stagegen->create_entry($stage, $s1->id, $theme, ['structure' => 'Ferme du Haut']);
        $this->assertNull(stage_placement_assignment_for_entry($elsewhere));

        $same = $stagegen->create_entry($stage, $s1->id, $theme, [
            'structure' => 'clinique A', 'datestart' => make_timestamp(2026, 6, 1), 'dateend' => make_timestamp(2026, 6, 10),
        ]);
        $this->assertEquals($assignment->id, stage_placement_assignment_for_entry($same)->id);

        // Une fois rattachée à un stage, elle ne vaut plus pour un autre.
        stage_placement_link_entry($assignment->id, $same->id);
        $this->assertEquals($assignment->id, stage_placement_assignment_for_entry($same)->id);
        $again = $stagegen->create_entry($stage, $s1->id, $theme, [
            'structure' => 'Clinique A', 'datestart' => make_timestamp(2026, 9, 1), 'dateend' => make_timestamp(2026, 9, 10),
        ]);
        $this->assertNull(stage_placement_assignment_for_entry($again));
    }

    /**
     * L'étudiant affecté garde l'accès à sa demande quand la thématique est masquée ensuite.
     */
    public function test_hidden_theme_keeps_assigned_student_access(): void {
        global $DB, $PAGE;
        [$stage, $theme, [$a], [$s1, $s2]] = $this->fixture(2);
        stage_placement_set_assignment($theme, $s1->id, $a->id, 2);
        $DB->set_field('stage_theme', 'visible', 0, ['id' => $theme->id]);
        $cm = get_coursemodule_from_instance('stage', $stage->id, 0, false, MUST_EXIST);
        $PAGE->set_url('/mod/stage/view.php', ['id' => $cm->id]);

        $html = \mod_stage\output\placement_view::student_section($stage, $cm, $s1->id);
        $this->assertStringContainsString(get_string('placementcompleterequest', 'mod_stage'), $html);
        $this->assertSame('', \mod_stage\output\placement_view::student_section($stage, $cm, $s2->id));
    }

    /**
     * L'annonce d'un appariement lancé par la DEVE est mise en file et envoyée par le cron.
     */
    public function test_notification_is_queued(): void {
        [, $theme, [$a], [$s1, $s2]] = $this->fixture(2);
        $result = (object) ['assigned' => [$s1->id => $a->id], 'unassigned' => [$s2->id]];

        \mod_stage\task\notify_placement_results::queue((int) $theme->id, (object) ['assigned' => [], 'unassigned' => []]);
        $this->assertCount(0, \core\task\manager::get_adhoc_tasks(\mod_stage\task\notify_placement_results::class));

        \mod_stage\task\notify_placement_results::queue((int) $theme->id, $result);
        $tasks = \core\task\manager::get_adhoc_tasks(\mod_stage\task\notify_placement_results::class);
        $this->assertCount(1, $tasks);

        $sink = $this->redirectEmails();
        ob_start();
        reset($tasks)->execute();
        ob_end_clean();
        $this->assertSame(2, $sink->count());
        $this->assertEqualsCanonicalizing([$s1->email, $s2->email], array_column($sink->get_messages(), 'to'));
    }

    /**
     * Fiche de la thématique : une date de clôture passée est refusée quand elle vient d'être saisie
     * ou que les vœux sont rouverts ; déjà enregistrée, elle ne bloque pas le reste de la fiche.
     */
    public function test_theme_form_rejects_past_deadline(): void {
        $this->resetAfterTest();
        $this->setAdminUser();
        $past = time() - DAYSECS;
        $date = fn(int $time) => ['enabled' => 1, 'day' => (int) userdate($time, '%d'), 'month' => (int) userdate($time, '%m'),
            'year' => (int) userdate($time, '%Y'), 'hour' => (int) userdate($time, '%H'), 'minute' => (int) userdate($time, '%M')];
        $make = function (array $submitted, array $custom = []) {
            \mod_stage\form\theme_edit_form::mock_submit($submitted + [
                'id' => 1, 'themeid' => 0, 'name' => 'Rurale', 'requiredduration' => 0, 'sortorder' => 0,
                'minstudyyear' => 0, 'maxstudyyear' => 0, 'reportmode' => STAGE_REPORT_NONE, 'objectivefiles' => 0,
                'placementenabled' => 1, 'placementchoices' => 3,
            ]);
            return new \mod_stage\form\theme_edit_form(null, $custom + [
                'teachers' => [], 'checklistcount' => 0, 'evallists' => [], 'tutorenabled' => false, 'filemanageroptions' => [],
            ]);
        };

        $form = $make(['placementdeadline' => $date($past)]);
        $this->assertNull($form->get_data());
        $this->assertSame(get_string('placementdeadlinepast', 'mod_stage'), $this->field_error($form, 'placementdeadline'));

        $this->assertNotNull($make(['placementdeadline' => $date(time() + WEEKSECS)])->get_data());
        $this->assertNotNull($make([])->get_data(), 'sans date');

        // Date passée déjà enregistrée (à la minute, comme le sélecteur) : la fiche reste enregistrable.
        $stored = make_timestamp(
            (int) userdate($past, '%Y'),
            (int) userdate($past, '%m'),
            (int) userdate($past, '%d'),
            (int) userdate($past, '%H'),
            (int) userdate($past, '%M')
        );
        $this->assertNotNull($make(['placementdeadline' => $date($past)], ['placementdeadline' => $stored])->get_data());

        // Réouverture avec la même date passée : refusée.
        $form = $make(
            ['placementdeadline' => $date($past), 'placementreopen' => 1],
            ['placementdeadline' => $stored, 'placementmatched' => true]
        );
        $this->assertNull($form->get_data());
        $this->assertNotEmpty($this->field_error($form, 'placementdeadline'));
    }

    /**
     * Formulaire d'un organisme : pas moins de places que d'étudiants déjà affectés.
     */
    public function test_offer_form_places_below_assigned(): void {
        [, $theme, [, , $c], [$s1, $s2]] = $this->fixture(2);
        $this->setAdminUser();
        stage_placement_set_assignments($theme, [$s1->id => $c->id, $s2->id => $c->id], 2);
        $make = function (int $places) use ($theme, $c) {
            \mod_stage\form\placement_offer_form::mock_submit([
                'id' => 1, 'themeid' => $theme->id, 'offerid' => $c->id, 'name' => $c->name, 'places' => $places,
            ]);
            return new \mod_stage\form\placement_offer_form();
        };

        $form = $make(1);
        $this->assertNull($form->get_data());
        $this->assertSame(get_string('placementplacesbelowassigned', 'mod_stage', 2), $this->field_error($form, 'places'));
        $this->assertNotNull($make(2)->get_data());
    }

    /**
     * Les deux règles sur un cas d'école : A et B veulent X puis Y, C ne veut que X, une place
     * chacun. Le tirage dans l'ordre A, C, B laisse C sans place ; la règle « le plus d'étudiants
     * placés » place A sur Y pour que C ait X.
     */
    public function test_matcher_rules(): void {
        $wishes = [1 => [10, 20], 2 => [10, 20], 3 => [10]];
        $places = [10 => 1, 20 => 1];
        $draw = \mod_stage\local\placement_matcher::draw([1, 3, 2], $wishes, $places);
        $this->assertSame([1 => [10, 1], 2 => [20, 2]], $draw);
        $max = \mod_stage\local\placement_matcher::max_placed([1, 3, 2], $wishes, $places);
        ksort($max);
        $this->assertSame([1 => [20, 2], 3 => [10, 1]], $max);

        // À nombre placés égal, la somme des rangs la plus petite l'emporte.
        $max = \mod_stage\local\placement_matcher::max_placed([1, 2], [1 => [10, 20], 2 => [20, 10]], $places);
        ksort($max);
        $this->assertSame([1 => [10, 1], 2 => [20, 1]], $max);

        // À tout égal, le premier de l'ordre passe devant.
        $tie = \mod_stage\local\placement_matcher::max_placed([2, 1], [1 => [10], 2 => [10]], [10 => 1]);
        $this->assertSame([2 => [10, 1]], $tie);
        $this->assertSame([], \mod_stage\local\placement_matcher::max_placed([1], [1 => [10]], [10 => 0]));
        $this->assertSame([], \mod_stage\local\placement_matcher::max_placed([], [], []));
    }

    /**
     * Sur 300 promotions tirées au hasard, la règle « le plus d'étudiants placés » ne place jamais
     * moins d'étudiants que le tirage, ne dépasse aucune place et n'affecte qu'à un vœu.
     */
    public function test_matcher_max_placed_dominates_draw(): void {
        mt_srand(2026);
        for ($run = 0; $run < 300; $run++) {
            $offers = range(1, mt_rand(2, 8));
            $places = [];
            foreach ($offers as $offer) {
                $places[$offer] = mt_rand(0, 3);
            }
            $wishes = [];
            for ($user = 1; $user <= mt_rand(1, 20); $user++) {
                $chosen = (array) array_rand(array_flip($offers), mt_rand(1, count($offers)));
                shuffle($chosen);
                $wishes[$user] = $chosen;
            }
            $order = \mod_stage\local\placement_matcher::order(array_keys($wishes), $run + 1);
            $draw = \mod_stage\local\placement_matcher::draw($order, $wishes, $places);
            $max = \mod_stage\local\placement_matcher::max_placed($order, $wishes, $places);
            $this->assertGreaterThanOrEqual(count($draw), count($max), "tirage $run");
            foreach (array_count_values(array_column($max, 0)) as $offer => $count) {
                $this->assertLessThanOrEqual($places[$offer], $count, "tirage $run, organisme $offer");
            }
            foreach ($max as $user => [$offer, $rank]) {
                $this->assertSame($offer, $wishes[$user][$rank - 1], "tirage $run, étudiant $user");
            }
        }
    }

    /**
     * L'ordre de passage dépend de la graine seule, pas de l'ordre des identifiants reçus, et chaque
     * étudiant a la même chance de passer le premier.
     */
    public function test_matcher_order_is_reproducible_and_fair(): void {
        $order = \mod_stage\local\placement_matcher::order([9, 3, 5, 1], 42);
        $this->assertSame($order, \mod_stage\local\placement_matcher::order([1, 3, 5, 9], 42));
        $this->assertEqualsCanonicalizing([1, 3, 5, 9], $order);
        $first = array_fill_keys([1, 2, 3, 4], 0);
        for ($seed = 1; $seed <= 4000; $seed++) {
            $first[\mod_stage\local\placement_matcher::order([1, 2, 3, 4], $seed)[0]]++;
        }
        foreach ($first as $user => $count) {
            // Attendu : 1 000 ; écart-type d'environ 27. La borne laisse plus de 5 écarts-types.
            $this->assertGreaterThan(850, $count, "étudiant $user");
            $this->assertLessThan(1150, $count, "étudiant $user");
        }
    }

    /**
     * Règle « le plus d'étudiants placés » appliquée par l'appariement de la thématique.
     */
    public function test_matching_max_placed_mode(): void {
        global $DB;
        [, $theme, [$a, $b], [$s1, $s2, $s3]] = $this->fixture(3, ['placementmode' => STAGE_PLACEMENT_MODE_MAXPLACED]);
        stage_placement_save_wishes($theme, $s1->id, [$a->id, $b->id]);
        stage_placement_save_wishes($theme, $s2->id, [$a->id, $b->id]);
        $DB->set_field('stage_theme', 'placementchoices', 1, ['id' => $theme->id]);
        stage_placement_save_wishes($this->reload($theme), $s3->id, [$a->id]);

        $result = stage_placement_run_matching($this->reload($theme), [$s1->id, $s3->id, $s2->id]);
        $this->assertEquals([$s1->id => $b->id, $s3->id => $a->id], $result->assigned);
        $this->assertEquals([$s2->id], $result->unassigned);
        $mode = $DB->get_field('stage_placement_round', 'mode', ['id' => $result->roundid]);
        $this->assertSame(STAGE_PLACEMENT_MODE_MAXPLACED, $mode);
    }

    /**
     * Chaque tour est consigné et se rejoue à l'identique ; une trace altérée est détectée.
     */
    public function test_round_trace_and_replay(): void {
        global $DB;
        [, $theme, [$a, $b], $students] = $this->fixture(4);
        foreach ($students as $student) {
            stage_placement_save_wishes($theme, $student->id, [$a->id, $b->id]);
        }
        $deve = $this->getDataGenerator()->create_user();
        $result = stage_placement_run_matching($theme, null, false, $deve->id);

        $round = $DB->get_record('stage_placement_round', ['id' => $result->roundid], '*', MUST_EXIST);
        $this->assertSame(STAGE_PLACEMENT_MODE_DRAW, $round->mode);
        $this->assertGreaterThan(0, $round->seed);
        $this->assertEquals($deve->id, $round->runby);
        $this->assertEquals(4, $round->candidates);
        $this->assertEquals(2, $round->assigned);
        $c = $DB->get_field('stage_placement_offer', 'id', ['name' => 'Clinique C', 'themeid' => $theme->id]);
        $this->assertEquals([$a->id => 1, $b->id => 1, $c => 2], json_decode($round->places, true));
        $draws = $DB->get_records('stage_placement_draw', ['roundid' => $round->id], 'position ASC');
        $this->assertSame([1, 2, 3, 4], array_map('intval', array_column($draws, 'position')));
        $order = array_map('intval', array_column($draws, 'userid'));
        $this->assertSame(\mod_stage\local\placement_matcher::order(array_column($students, 'id'), (int) $round->seed), $order);
        $this->assertSame("{$a->id},{$b->id}", reset($draws)->wishes);

        $this->assertTrue(stage_placement_replay_round($round->id)->identical);
        $first = reset($draws);
        $DB->set_field('stage_placement_draw', 'offerid', null, ['id' => $first->id]);
        $replay = stage_placement_replay_round($round->id);
        $this->assertFalse($replay->identical);
        $this->assertSame([(int) $first->userid], $replay->differences);

        // Export de la trace : une ligne d'en-tête, puis un étudiant par ligne dans l'ordre de passage.
        $export = \mod_stage\local\placement_export::round($round);
        $this->assertCount(5, $export['rows']);
        $this->assertSame(1, $export['rows'][1][0]);
        $this->assertSame('Clinique A ; Clinique B', $export['rows'][1][4]);
        $this->assertCount(1, stage_placement_get_rounds($theme->id));
    }

    /**
     * L'appariement ne place pas un étudiant qui a déjà un stage en cours sur la thématique ; un
     * stage annulé ne compte pas.
     */
    public function test_matching_skips_students_with_an_entry(): void {
        global $DB;
        [$stage, $theme, [$a, $b], [$s1, $s2]] = $this->fixture(2);
        stage_placement_save_wishes($theme, $s1->id, [$a->id, $b->id]);
        stage_placement_save_wishes($theme, $s2->id, [$a->id, $b->id]);
        $entry = $this->getDataGenerator()->get_plugin_generator('mod_stage')->create_entry($stage, $s1->id, $theme);

        $this->assertEquals([$s2->id => $a->id], stage_placement_run_matching($theme, [$s1->id, $s2->id])->assigned);

        $DB->set_field('stage_entry', 'status', STAGE_STATUS_ANNULE, ['id' => $entry->id]);
        $this->assertEquals([$s1->id => $b->id], stage_placement_run_matching($this->reload($theme))->assigned);
    }

    /**
     * Renoncer libère la place et retire les vœux ; impossible une fois la demande déposée.
     */
    public function test_renounce(): void {
        [$stage, $theme, [$a, $b], [$s1, $s2]] = $this->fixture(2);
        stage_placement_save_wishes($theme, $s1->id, [$a->id, $b->id]);
        stage_placement_run_matching($theme, [$s1->id]);
        $this->assertSame('placementnotusable', stage_placement_renounce($theme, $s2->id));

        $sink = $this->redirectEvents();
        $this->assertNull(stage_placement_renounce($theme, $s1->id));
        $events = array_values(array_filter(
            $sink->get_events(),
            fn($e) => $e instanceof \mod_stage\event\placement_assignment_renounced
        ));
        $this->assertCount(1, $events);
        $this->assertEquals($s1->id, $events[0]->relateduserid);
        $this->assertEquals($a->id, $events[0]->other['offerid']);
        $this->assertFalse(stage_placement_get_assignment($theme->id, $s1->id));
        $this->assertSame([], stage_placement_get_wishes($theme->id, $s1->id));
        $this->assertNull(stage_placement_set_assignment($theme, $s2->id, $a->id, 2), 'la place est libérée');

        $entry = $this->getDataGenerator()->get_plugin_generator('mod_stage')->create_entry($stage, $s2->id, $theme);
        stage_placement_link_entry(stage_placement_get_assignment($theme->id, $s2->id)->id, $entry->id);
        $this->assertSame('placementrequestalreadydone', stage_placement_renounce($theme, $s2->id));
    }

    /**
     * Vœux incomplets quand des organismes sont ajoutés ; vœux renumérotés quand un organisme est
     * supprimé, sans trou dans le classement.
     */
    public function test_missing_wishes_and_renumbering(): void {
        global $DB;
        [, $theme, [$a, $b, $c], [$s1]] = $this->fixture(1, ['placementchoices' => 4]);
        // Trois organismes pour quatre vœux demandés : trois suffisent.
        $this->assertNull(stage_placement_save_wishes($theme, $s1->id, [$c->id, $a->id, $b->id]));
        $wishes = stage_placement_get_wishes($theme->id, $s1->id);
        $this->assertSame(0, stage_placement_missing_wishes($theme, $wishes, stage_placement_wishable_offers($theme)));
        $this->getDataGenerator()->get_plugin_generator('mod_stage')->create_placement_offer($theme, ['name' => 'Clinique D']);
        $this->assertSame(1, stage_placement_missing_wishes($theme, $wishes, stage_placement_wishable_offers($theme)));
        $this->assertSame(
            0,
            stage_placement_missing_wishes($theme, [], stage_placement_wishable_offers($theme)),
            'sans vœux, rien ne « manque »'
        );

        $this->assertTrue(stage_placement_delete_offer($theme->id, $a->id));
        $where = ['themeid' => $theme->id, 'userid' => $s1->id];
        $ranks = $DB->get_records_menu('stage_placement_wish', $where, 'wishrank', 'offerid, wishrank');
        $this->assertEquals([$c->id => 1, $b->id => 2], $ranks);
    }

    /**
     * La relance part une fois, quelques jours avant la clôture, aux étudiants sans vœux ou aux
     * vœux incomplets ; pas aux autres, ni aux étudiants affectés ou qui ont déjà un stage.
     */
    public function test_reminders(): void {
        global $DB;
        [$stage, $theme, [$a, $b], [$s1, $s2, $s3, $s4]] = $this->fixture(4, ['placementdeadline' => time() + DAYSECS]);
        $far = $this->getDataGenerator()->get_plugin_generator('mod_stage')->create_theme($stage, [
            'name' => 'Lointaine', 'placementenabled' => 1, 'placementdeadline' => time() + 30 * DAYSECS,
        ]);
        stage_placement_save_wishes($theme, $s1->id, [$a->id, $b->id]);
        $this->getDataGenerator()->get_plugin_generator('mod_stage')->create_entry($stage, $s4->id, $theme);
        // s2 : vœux incomplets (un seul enregistré directement en base, comme après un ajout d'organisme).
        $DB->insert_record('stage_placement_wish', (object) [
            'themeid' => $theme->id, 'userid' => $s2->id, 'offerid' => $a->id, 'wishrank' => 1, 'timecreated' => time(),
        ]);

        $this->assertEquals([$theme->id], array_keys(stage_placement_get_themes_to_remind()));
        $this->assertArrayNotHasKey($far->id, stage_placement_get_themes_to_remind());

        $cm = get_coursemodule_from_instance('stage', $stage->id, 0, false, MUST_EXIST);
        $sink = $this->redirectEmails();
        $sent = \mod_stage\local\placement_notifier::reminders($stage, $cm, $theme);
        $this->assertSame(2, $sent);
        // La relance est notée et mise en file ; les courriels partent par la tâche ponctuelle.
        $this->assertSame(0, $sink->count());
        $this->assertSame([], stage_placement_get_themes_to_remind());
        $this->run_reminder_tasks();
        $this->assertEqualsCanonicalizing([$s2->email, $s3->email], array_column($sink->get_messages(), 'to'));
        $this->assertStringContainsString('placement.php', quoted_printable_decode($sink->get_messages()[0]->body));
        $this->assertSame([], stage_placement_get_themes_to_remind(), 'une seule relance par campagne');

        // Par la tâche planifiée, pour une thématique dont la relance n'a pas encore eu lieu.
        $DB->set_field('stage_theme', 'placementremindertime', 0, ['id' => $theme->id]);
        $sink->clear();
        ob_start();
        (new \mod_stage\task\run_placement_matching())->execute();
        ob_end_clean();
        $this->run_reminder_tasks();
        $this->assertSame(2, $sink->count());
        $this->assertGreaterThan(0, $DB->get_field('stage_theme', 'placementremindertime', ['id' => $theme->id]));
    }

    /**
     * Période d'accueil : enregistrée, montrée, et reprise comme plage de dates de la demande.
     */
    public function test_offer_period(): void {
        [, $theme] = $this->fixture(0);
        $start = make_timestamp(2027, 3, 1);
        $end = make_timestamp(2027, 3, 12);
        $offer = $this->getDataGenerator()->get_plugin_generator('mod_stage')->create_placement_offer($theme, [
            'name' => 'Clinique du Lac', 'datestart' => $start, 'dateend' => $end,
        ]);
        $this->assertEquals($start, $offer->datestart);
        $prefill = stage_placement_prefill($offer);
        $this->assertSame([$start], $prefill['perioddatestart']);
        $this->assertSame([$end], $prefill['perioddateend']);
        $this->assertStringContainsString('2027', \mod_stage\output\placement_view::offer_period($offer));
        $this->assertSame('', \mod_stage\output\placement_view::offer_period((object) ['datestart' => 0, 'dateend' => 0]));
        $this->assertArrayNotHasKey('perioddatestart', stage_placement_prefill((object) ['name' => 'X', 'datestart' => 0]));

        // Formulaire : début sans fin, ou fin avant le début, refusés.
        $this->setAdminUser();
        $date = fn($time) => ['enabled' => 1, 'day' => (int) date('j', $time), 'month' => (int) date('n', $time),
            'year' => (int) date('Y', $time)];
        $make = function (array $submitted) {
            \mod_stage\form\placement_offer_form::mock_submit($submitted + ['id' => 1, 'themeid' => 1, 'offerid' => 0,
                'name' => 'Clinique', 'places' => 1]);
            return new \mod_stage\form\placement_offer_form();
        };
        $this->assertNotNull($make(['datestart' => $date($start), 'dateend' => $date($end)])->get_data());
        $this->assertNull($make(['datestart' => $date($start)])->get_data());
        $this->assertNull($make(['datestart' => $date($end), 'dateend' => $date($start)])->get_data());
    }

    /**
     * Cellules telles qu'un tableur les enregistre : nombres décimaux ou en notation scientifique,
     * téléphone privé de son 0, dates en numéro de série ou en texte.
     */
    public function test_import_normalizes_spreadsheet_cells(): void {
        $this->resetAfterTest();
        $n = fn($field, $value) => placement_offer_importer::normalize_cell($field, $value);
        $this->assertSame('2', $n('places', '2.0'));
        $this->assertSame('2', $n('places', '2,0'));
        $this->assertSame('2.5', $n('places', '2.5'), 'refusé ensuite comme nombre de places illisible');
        $this->assertSame(self::SIRET, $n('siret', '73282932000074'));
        $this->assertSame(self::SIRET, $n('siret', '7.3282932000074E+13'));
        $this->assertSame(self::SIRET, $n('siret', '73282932000074.0'));
        $this->assertSame('732 829 320 00074', $n('siret', '732 829 320 00074'));
        $this->assertSame('0478000000', $n('phone', '478000000'));
        $this->assertSame('0478000000', $n('tutorphone', '478000000.0'));
        $this->assertSame('04 78 00 00 00', $n('phone', '04 78 00 00 00'));
        $this->assertSame('+41 22 000 00 00', $n('phone', '+41 22 000 00 00'));
        $this->assertSame(make_timestamp(2027, 3, 1), $n('datestart', '46447'));
        $this->assertSame(make_timestamp(2027, 3, 1), $n('datestart', '01/03/2027'));
        $this->assertSame(make_timestamp(2027, 3, 1), $n('datestart', '1/3/27'));
        $this->assertSame(make_timestamp(2027, 3, 1), $n('datestart', '2027-03-01'));
        $this->assertSame('31/02/2027', $n('datestart', '31/02/2027'));
        $this->assertSame('Clinique 2.0', $n('name', 'Clinique 2.0'));
    }

    /**
     * Import : période d'accueil, dates illisibles refusées, et pas moins de places que d'affectés.
     */
    public function test_import_period_and_places_below_assigned(): void {
        global $DB;
        [, $theme, [$a, , $c], [$s1, $s2]] = $this->fixture(2);
        stage_placement_set_assignments($theme, [$s1->id => $c->id, $s2->id => $c->id], 2);
        $records = placement_offer_importer::parse_rows([
            0 => ['Organisme', 'Places', 'Début', 'Fin'],
            1 => ['Clinique C', '1', '', ''],
            2 => ['Clinique A', '3', '01/03/2027', '46458'],
            3 => ['Clinique E', '1', '01/03/2027', ''],
            4 => ['Clinique F', '1', 'mars', 'avril'],
            5 => ['Clinique G', '1', '12/03/2027', '01/03/2027'],
        ]);
        $results = placement_offer_importer::import($theme, $records);
        $this->assertSame(0, $results->added);
        $this->assertSame(1, $results->updated);
        $this->assertCount(4, $results->errors);
        $this->assertStringContainsString('Clinique C', $results->errors[0]);
        $updated = $DB->get_record('stage_placement_offer', ['id' => $a->id]);
        $this->assertEquals(make_timestamp(2027, 3, 1), $updated->datestart);
        $this->assertEquals(make_timestamp(2027, 3, 12), $updated->dateend);
        $this->assertEquals(2, $DB->get_field('stage_placement_offer', 'places', ['id' => $c->id]));
    }

    /**
     * Classeur réel enregistré par LibreOffice Calc à partir d'un CSV : nombres, SIRET et dates
     * convertis par le tableur, téléphone privé de son 0.
     */
    public function test_import_libreoffice_workbook(): void {
        global $CFG, $DB;
        [, $theme] = $this->fixture(0);
        $records = placement_offer_importer::read($CFG->dirroot . '/mod/stage/tests/fixtures/placement_libreoffice.xlsx');
        $results = placement_offer_importer::import($theme, $records);
        $this->assertSame([], $results->errors);
        $this->assertSame(2, $results->added);
        $farm = $DB->get_record('stage_placement_offer', ['themeid' => $theme->id, 'name' => 'GAEC des Monts'], '*', MUST_EXIST);
        $this->assertEquals(2, $farm->places);
        $this->assertSame(self::SIRET, $farm->siret);
        $this->assertSame('0478000010', $farm->phone);
        $this->assertEquals(make_timestamp(2027, 3, 1), $farm->datestart);
        $this->assertEquals(make_timestamp(2027, 3, 12), $farm->dateend);
    }

    /**
     * Journalisation : vœux, affectation par la DEVE, réouverture et tour d'appariement.
     */
    public function test_events(): void {
        [, $theme, [$a, $b], [$s1, $s2]] = $this->fixture(2);
        $sink = $this->redirectEvents();
        stage_placement_save_wishes($theme, $s1->id, [$a->id, $b->id]);
        $result = stage_placement_run_matching($theme, [$s1->id]);
        stage_placement_set_assignment($theme, $s2->id, $b->id, 2);
        stage_placement_trigger_event(\mod_stage\event\placement_wishes_reopened::class, $theme, null, 0, ['deadline' => 0]);
        $events = [];
        foreach ($sink->get_events() as $event) {
            if (strpos(get_class($event), 'mod_stage\\event\\placement_') === 0) {
                $events[substr(strrchr(get_class($event), '\\'), 1)] = $event;
            }
        }
        $this->assertSame(
            ['placement_wishes_saved', 'placement_matching_run', 'placement_assignment_changed', 'placement_wishes_reopened'],
            array_keys($events)
        );
        $this->assertEquals(2, $events['placement_wishes_saved']->other['count']);
        $this->assertEquals($result->roundid, $events['placement_matching_run']->objectid);
        $this->assertEquals(1, $events['placement_matching_run']->other['assigned']);
        $this->assertEquals($s2->id, $events['placement_assignment_changed']->relateduserid);
        $this->assertEquals($b->id, $events['placement_assignment_changed']->other['offerid']);
        $this->assertEquals(0, $events['placement_assignment_changed']->other['previousofferid']);
        foreach ($events as $event) {
            $this->assertNotEmpty($event->get_name());
            $this->assertNotEmpty($event->get_description());
            $this->assertStringContainsString('placement_matching.php', $event->get_url()->out(false));
        }
    }

    /**
     * Origine de la demande, montrée à ceux qui l'instruisent.
     */
    public function test_entry_origin(): void {
        [$stage, $theme, [$a], [$s1, $s2]] = $this->fixture(2, ['placementofflist' => 1]);
        $stagegen = $this->getDataGenerator()->get_plugin_generator('mod_stage');
        stage_placement_set_assignment($theme, $s1->id, $a->id, 2);
        $assigned = $stagegen->create_entry($stage, $s1->id, $theme, ['structure' => 'Clinique A']);
        stage_placement_link_entry(stage_placement_get_assignment($theme->id, $s1->id)->id, $assigned->id);
        $offlist = $stagegen->create_entry($stage, $s2->id, $theme, ['structure' => 'Ferme du Haut']);
        stage_save_convention_detail($offlist->id, (object) ['siret' => self::SIRET]);

        $html = \mod_stage\output\placement_view::entry_origin($assigned);
        $this->assertStringContainsString(get_string('placementoriginassigned', 'mod_stage'), $html);
        $this->assertStringContainsString('Clinique A', $html);
        $this->assertStringContainsString(get_string('placementorigindeve', 'mod_stage'), $html);
        $html = \mod_stage\output\placement_view::entry_origin($offlist);
        $this->assertStringContainsString(get_string('placementoriginofflist', 'mod_stage'), $html);
        $this->assertStringContainsString(self::SIRET, $html);
        $ordinary = $stagegen->create_entry($stage, $s2->id, $stagegen->create_theme($stage));
        $this->assertSame('', \mod_stage\output\placement_view::entry_origin($ordinary));
    }

    /**
     * Réinitialisation et suppression des données d'un étudiant : la trace des tours suit.
     */
    public function test_trace_cleanup(): void {
        global $DB;
        [$stage, $theme, [$a, $b], [$s1, $s2]] = $this->fixture(2);
        stage_placement_save_wishes($theme, $s1->id, [$a->id, $b->id]);
        stage_placement_save_wishes($theme, $s2->id, [$a->id, $b->id]);
        $round = stage_placement_run_matching($theme)->roundid;

        stage_placement_delete_users_data($stage->id, [$s1->id]);
        $remaining = $DB->get_fieldset_select('stage_placement_draw', 'userid', 'roundid = ?', [$round]);
        $this->assertSame([(int) $s2->id], array_map('intval', $remaining));

        stage_placement_reset_userdata($stage->id);
        $this->assertSame(0, $DB->count_records('stage_placement_round', ['themeid' => $theme->id]));
        $this->assertSame(0, $DB->count_records('stage_placement_draw', ['roundid' => $round]));
        $this->assertEquals(0, $DB->get_field('stage_theme', 'placementremindertime', ['id' => $theme->id]));
    }

    /**
     * Données personnelles : les vœux et l'affectation d'un étudiant sont retrouvés et supprimés
     * avec lui ; le membre de la DEVE qui a décidé une affectation en est seulement dissocié.
     */
    public function test_privacy(): void {
        global $DB;
        [$stage, $theme, [$a, $b], [$s1, $s2]] = $this->fixture(2);
        $deve = $this->getDataGenerator()->create_user();
        $cm = get_coursemodule_from_instance('stage', $stage->id, 0, false, MUST_EXIST);
        $context = \context_module::instance($cm->id);
        stage_placement_save_wishes($theme, $s1->id, [$a->id, $b->id]);
        stage_placement_set_assignment($theme, $s2->id, $b->id, $deve->id);
        // Trace d'un tour lancé par la DEVE, où s1 figure.
        $roundid = stage_placement_run_matching($theme, null, false, $deve->id)->roundid;
        $this->assertTrue($DB->record_exists('stage_placement_draw', ['roundid' => $roundid, 'userid' => $s1->id]));
        stage_placement_set_assignment($theme, $s1->id, 0, $deve->id);

        foreach ([$s1, $s2, $deve] as $user) {
            $this->assertEquals(
                [$context->id],
                \mod_stage\privacy\provider::get_contexts_for_userid($user->id)->get_contextids(),
                $user->id
            );
        }
        $userlist = new \core_privacy\local\request\userlist($context, 'mod_stage');
        \mod_stage\privacy\provider::get_users_in_context($userlist);
        $this->assertEqualsCanonicalizing([$s1->id, $s2->id, $deve->id], $userlist->get_userids());

        \mod_stage\privacy\provider::delete_data_for_user(
            new \core_privacy\local\request\approved_contextlist($deve, 'mod_stage', [$context->id])
        );
        $assignment = stage_placement_get_assignment($theme->id, $s2->id);
        $this->assertEquals($b->id, $assignment->offerid);
        $this->assertNull($assignment->assignedby);
        $this->assertNull($DB->get_field('stage_placement_round', 'runby', ['id' => $roundid]));

        \mod_stage\privacy\provider::delete_data_for_user(
            new \core_privacy\local\request\approved_contextlist($s1, 'mod_stage', [$context->id])
        );
        $this->assertSame([], stage_placement_get_wishes($theme->id, $s1->id));
        $this->assertFalse($DB->record_exists('stage_placement_draw', ['userid' => $s1->id]));
        $this->assertSame(1, $DB->count_records('stage_placement_assign', ['themeid' => $theme->id]));

        \mod_stage\privacy\provider::delete_data_for_user(
            new \core_privacy\local\request\approved_contextlist($s2, 'mod_stage', [$context->id])
        );
        $this->assertSame(0, $DB->count_records('stage_placement_assign', ['themeid' => $theme->id]));
        $this->assertSame(3, $DB->count_records('stage_placement_offer', ['themeid' => $theme->id]));
    }

    /**
     * L'import de thématiques depuis une autre activité reprend le réglage et les organismes, pas
     * la date de clôture ni les vœux.
     */
    public function test_theme_import_copies_offers(): void {
        global $DB;
        [$stage, $theme, [$a, $b], [$s1]] = $this->fixture(1, ['placementofflist' => 1]);
        stage_placement_save_wishes($theme, $s1->id, [$a->id, $b->id]);
        $target = $this->getDataGenerator()->create_module('stage', ['course' => $this->getDataGenerator()->create_course()->id]);

        stage_import_themes($stage->id, $target->id);

        $copy = $DB->get_record('stage_theme', ['stageid' => $target->id, 'name' => $theme->name], '*', MUST_EXIST);
        $this->assertEquals(1, $copy->placementenabled);
        $this->assertEquals(2, $copy->placementchoices);
        $this->assertEquals(1, $copy->placementofflist);
        $this->assertEquals(0, $copy->placementdeadline);
        $this->assertSame(
            ['Clinique A', 'Clinique B', 'Clinique C'],
            array_values(array_map(fn($offer) => $offer->name, stage_placement_get_offers($copy->id)))
        );
        $this->assertSame(0, $DB->count_records('stage_placement_wish', ['themeid' => $copy->id]));
    }
}
