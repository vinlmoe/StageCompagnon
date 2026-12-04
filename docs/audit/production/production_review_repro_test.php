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
// along with Moodle.  If not, see <http://www.gnu.org/licenses/>.

namespace mod_stage;

use mod_stage\local\signvet\manager;

defined('MOODLE_INTERNAL') || die();

global $CFG;
require_once($CFG->libdir . '/pdflib.php');
require_once($CFG->dirroot . '/mod/stage/locallib.php');
require_once($CFG->dirroot . '/mod/stage/tests/fixtures/fake_signvet_client.php');

/**
 * Reproductions des défauts relevés par l'analyse avant mise en production (version 2026120209).
 *
 * Chaque test RÉUSSIT tant que le défaut est présent : il décrit le comportement fautif constaté,
 * pas le comportement attendu. Ce fichier n'appartient pas à la suite du module ; pour le jouer,
 * le copier dans mod/stage/tests/ d'un Moodle de test (voir le README du dossier).
 *
 * @package    mod_stage
 * @copyright  2026 Sébastien Lefebvre
 * @license    http://www.gnu.org/copyleft/gpl.html GNU GPL v3 or later
 * @coversNothing
 */
final class production_review_repro_test extends \advanced_testcase {
    /** @var fake_signvet_client Faux service. */
    private fake_signvet_client $service;

    /**
     * Retire le faux service après chaque test.
     *
     * @return void
     */
    protected function tearDown(): void {
        manager::set_client(null);
        parent::tearDown();
    }

    /**
     * Activité qui signe par Sign.vet et stage dont la convention est éditée (même préparation que
     * signvet_test).
     *
     * @return array Activité, saisie, contexte.
     */
    private function prepare(): array {
        global $DB;

        $this->resetAfterTest();
        $this->setAdminUser();
        set_config('signvetenabled', 1, 'mod_stage');
        set_config('signvetshortcut', 'essai', 'mod_stage');
        set_config('signvettoken', 'jeton', 'mod_stage');
        $this->service = new fake_signvet_client();
        manager::set_client($this->service);

        $generator = $this->getDataGenerator();
        $course = $generator->create_course();
        $stage = $generator->create_module('stage', ['course' => $course]);
        $context = \context_module::instance($stage->cmid);
        $DB->update_record('stage', (object) [
            'id' => $stage->id,
            'conventionsignmode' => STAGE_CONVENTION_SIGNMODE_SIGNVET,
            'establishmentsignatory' => 'Dominique Martin',
            'establishmentsignatoryemail' => 'deve@example.com',
        ]);
        $stage = $DB->get_record('stage', ['id' => $stage->id], '*', MUST_EXIST);

        $student = $generator->create_user(['email' => 'etudiant@example.com']);
        $teacher = $generator->create_user(['email' => 'referent@example.com']);
        $plugingenerator = $generator->get_plugin_generator('mod_stage');
        $entry = $plugingenerator->create_entry($stage, $student->id, $plugingenerator->create_theme($stage));
        $plugingenerator->assign_teacher($stage, $student->id, $teacher->id);

        $template = $plugingenerator->create_convention_template($stage);
        $pdf = new \pdf();
        $pdf->AddPage();
        $pdf->Write(10, 'Articles');
        get_file_storage()->create_file_from_string([
            'contextid' => $context->id, 'component' => 'mod_stage', 'filearea' => 'conventiontemplate',
            'itemid' => $template->id, 'filepath' => '/', 'filename' => 'articles.pdf',
        ], $pdf->Output('', 'S'));

        stage_save_convention_detail($entry->id, (object) [
            'referentteacherid' => $teacher->id,
            'yearsituation' => 'normal',
            'stagetype' => 'obligatoire',
            'studentphone' => '06 12 34 56 78',
            'studentphonemobile' => 1,
            'tutorname' => 'Alex Durand',
            'tutoremail' => 'tuteur@example.com',
            'tutorphone' => '04 72 00 00 00',
            'hostrepresentative' => 'Claude Petit',
            'hostemail' => 'clinique@example.com',
            'hostphone' => '',
        ]);
        $DB->update_record('stage_entry', (object) [
            'id' => $entry->id, 'conventiontemplateid' => $template->id, 'conventionstatus' => STAGE_CONVENTION_EDITED,
        ]);
        $entry = $DB->get_record('stage_entry', ['id' => $entry->id], '*', MUST_EXIST);
        return [$stage, $entry, $context];
    }

    /**
     * Envoie la convention et crée la demande chez le service.
     *
     * @param \stdClass $stage
     * @param \stdClass $entry
     * @param \context $context
     * @return \stdClass Demande de l'étape 1, relue.
     */
    private function send(\stdClass $stage, \stdClass $entry, \context $context): \stdClass {
        global $DB, $USER;

        $request = manager::start($stage, $entry, $context, (int) $USER->id);
        manager::advance((int) $request->id);
        return $DB->get_record('stage_signvet_request', ['id' => $request->id], '*', MUST_EXIST);
    }

    /**
     * S1 : après un refus de l'établissement, les dates du stage sont corrigées ; le renvoi « à
     * l'établissement seul » reste proposé et lui soumet le PDF signé à l'étape 1, qui porte les
     * anciennes dates. Sa signature marque la convention signée.
     */
    public function test_s1_stale_document_resent_to_establishment(): void {
        global $DB, $USER;

        [$stage, $entry, $context] = $this->prepare();
        $this->redirectEmails();
        $first = $this->send($stage, $entry, $context);
        $this->service->sign($first->externalref);
        manager::advance((int) $first->id);
        $seconds = $DB->get_records('stage_signvet_request', ['entryid' => $entry->id, 'phase' => manager::PHASE_ESTABLISHMENT]);
        $second = reset($seconds);
        $this->service->refuse($second->externalref, 'deve@example.com', 'Dates à corriger');
        manager::advance((int) $second->id);
        $signedatstep1 = reset($this->service->transactions[$second->externalref]['documents']);

        // La DEVE corrige les dates : plus aucune demande n'est active, rien ne s'y oppose.
        $this->assertNull(manager::active_request((int) $entry->id));
        $DB->update_record('stage_entry', (object) [
            'id' => $entry->id,
            'datestart' => $entry->datestart + 14 * DAYSECS,
            'dateend' => $entry->dateend + 14 * DAYSECS,
        ]);
        $entry = $DB->get_record('stage_entry', ['id' => $entry->id], '*', MUST_EXIST);

        // Le renvoi à l'établissement seul est toujours proposé...
        $this->assertSame((int) $first->id, (int) manager::resumable_parent((int) $entry->id)->id);
        $third = manager::start($stage, $entry, $context, (int) $USER->id, true);
        manager::advance((int) $third->id);
        // ...avec le document signé avant la correction, octet pour octet.
        $this->assertSame($signedatstep1, reset($this->service->transactions[$third->externalref]['documents']));
        $this->service->sign($third->externalref);
        manager::advance((int) $third->id);
        $this->assertEquals(STAGE_CONVENTION_SIGNED, $DB->get_field('stage_entry', 'conventionstatus', ['id' => $entry->id]));
    }

    /**
     * S2 : l'annulation est refusée par le service (jeton révoqué, 401) ; la demande est notée
     * annulée dans Moodle alors qu'elle reste ouverte aux signataires chez Sign.vet.
     */
    public function test_s2_cancellation_recorded_while_request_stays_open(): void {
        global $DB;

        [$stage, $entry, $context] = $this->prepare();
        $request = $this->send($stage, $entry, $context);
        $this->assertTrue(manager::cancel((int) $request->id));
        $this->service->fail_next(401);
        manager::advance((int) $request->id);

        $this->assertSame(manager::STATE_CANCELLED, $DB->get_field('stage_signvet_request', 'state', ['id' => $request->id]));
        $this->assertSame('SENT', $this->service->transactions[$request->externalref]['status']);
        $this->assertNull(manager::active_request((int) $entry->id));
        // Plus rien ne la relit : un nouveau passage ne fait aucun appel.
        $calls = count($this->service->calls);
        manager::advance((int) $request->id);
        manager::sync();
        $this->assertCount($calls, $this->service->calls);
    }

    /**
     * S3 : le fichier de preuve est refusé une fois (404) au moment du rapatriement ; la demande
     * est terminée sans preuve et aucun passage ultérieur ne la redemande.
     */
    public function test_s3_proof_never_fetched_again(): void {
        global $DB;

        [$stage, $entry, $context] = $this->prepare();
        $this->redirectEmails();
        $request = $this->send($stage, $entry, $context);
        $this->service->sign($request->externalref);
        // Passent : la lecture de l'état et le PDF signé. Échoue : la preuve.
        $this->service->fail_next(404, false, 2);
        manager::advance((int) $request->id);

        $request = $DB->get_record('stage_signvet_request', ['id' => $request->id], '*', MUST_EXIST);
        $this->assertSame(manager::STATE_COMPLETED, $request->state);
        $this->assertSame('', $request->proofhash);
        $this->assertNotSame('', $request->signedhash);

        $proofcalls = fn() => count(array_filter($this->service->calls, fn($call) => str_contains($call, 'proof-file')));
        $before = $proofcalls();
        manager::advance((int) $request->id);
        manager::sync();
        $this->assertSame($before, $proofcalls());
        $this->assertSame('', $DB->get_field('stage_signvet_request', 'proofhash', ['id' => $request->id]));
    }

    /**
     * S4 : numéros transformés en un autre numéro, de forme mobile, qui recevrait le code SMS.
     *
     * @dataProvider wrong_mobiles
     * @param string $entered Numéro saisi.
     * @param string $country Indicatif choisi dans le formulaire.
     * @param string $transmitted Numéro transmis au service.
     */
    public function test_s4_wrong_mobile_transmitted(string $entered, string $country, string $transmitted): void {
        $this->assertSame($transmitted, manager::normalise_mobile(stage_phone_with_country($entered, $country)));
    }

    /**
     * Cas de S4.
     *
     * @return array
     */
    public static function wrong_mobiles(): array {
        return [
            'Fixe de Bergame (035), pays Italie : le zéro tombe, le numéro devient un mobile 351' =>
                ['035 1234567', '39', '+39351234567'],
            'Fixe d\'Udine (0432), pays Italie' => ['0432 1234567', '39', '+394321234567'],
            'Mobile suisse saisi en national, pays laissé sur France' => ['079 123 45 67', '33', '+33791234567'],
            'Mobile néerlandais saisi en national, pays laissé sur France' => ['06 12345678', '33', '+33612345678'],
            'Mobile autrichien saisi en national, pays laissé sur France' => ['0660 123456', '33', '+33660123456'],
        ];
    }

    /**
     * I1 : import CSV enregistré par Excel (Windows-1252) dont une ligne recoupe un stage existant.
     * Le fichier est gardé pour la confirmation dans la prévisualisation, où chaque lettre
     * accentuée est remplacée ; la ligne confirmée crée un stage au nom d'organisme abîmé.
     */
    public function test_i1_confirmed_csv_line_loses_accents(): void {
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

        $csv = mb_convert_encoding(
            "email;theme;structure;datestart;dateend;duration\n"
            . "camille@example.test;Clinique;Clinique vétérinaire;2026-02-01;2026-02-05;5\n",
            'Windows-1252',
            'UTF-8'
        );
        $first = \mod_stage\local\csv_importer::entries($stage, $context, $csv)['results'];
        $this->assertEquals([2], array_keys($first->probableduplicates));

        // Ce que fait import.php : le fichier est rangé dans la prévisualisation, puis relu à la confirmation.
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
        $this->assertSame(1, $second->created);
        $structures = $DB->get_fieldset_select('stage_entry', 'structure', 'userid = ?', [$student->id]);
        $this->assertContains("Clinique v\u{FFFD}t\u{FFFD}rinaire", $structures);
        $this->assertNotContains('Clinique vétérinaire', $structures);
    }
}
