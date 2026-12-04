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
 * Signature électronique : corrections de l'analyse avant mise en production (version 2026120400).
 * Document périmé, annulation refusée par le service, preuve manquante, numéros de mobile, jeton
 * de consultation, envoi à la réponse perdue, relance manquée, données personnelles, secret.
 *
 * @package    mod_stage
 * @copyright  2026 Sébastien Lefebvre
 * @license    http://www.gnu.org/copyleft/gpl.html GNU GPL v3 or later
 * @covers     \mod_stage\local\signvet\manager
 * @covers     \mod_stage\local\signvet\secret_setting
 * @covers     \mod_stage\privacy\provider
 */
final class signvet_corrections_test extends \advanced_testcase {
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
     * Étape 2 d'une saisie, la plus récente.
     *
     * @param int $entryid
     * @return \stdClass
     */
    private function establishment_request(int $entryid): \stdClass {
        global $DB;

        $requests = $DB->get_records(
            'stage_signvet_request',
            ['entryid' => $entryid, 'phase' => manager::PHASE_ESTABLISHMENT],
            'id DESC'
        );
        return reset($requests);
    }

    /**
     * Après un refus de l'établissement, la convention se renvoie à lui seul tant que le stage n'a
     * pas changé. Dès que ses dates ou le détail de sa convention sont corrigés, le PDF signé par
     * les parties ne le décrit plus : il n'est plus proposé, et l'envoi à l'établissement seul est
     * refusé. Un nouvel envoi à tous reste possible.
     */
    public function test_stale_document_is_not_resent_to_establishment(): void {
        global $DB, $USER;

        [$stage, $entry, $context] = $this->prepare();
        $this->redirectEmails();
        $first = $this->send($stage, $entry, $context);
        $this->service->sign($first->externalref);
        manager::advance((int) $first->id);
        $second = $this->establishment_request((int) $entry->id);
        $this->service->refuse($second->externalref, 'deve@example.com', 'Dates à corriger');
        manager::advance((int) $second->id);

        $this->assertFalse(manager::parent_is_stale((int) $entry->id));
        $this->assertSame((int) $first->id, (int) manager::resumable_parent((int) $entry->id)->id);

        // Détail de la convention corrigé, puis remis : l'empreinte suit les données, pas leur date.
        $detail = stage_get_convention_detail($entry->id);
        $DB->set_field('stage_convention_detail', 'hostaddress', '1 rue Neuve', ['id' => $detail->id]);
        $this->assertTrue(manager::parent_is_stale((int) $entry->id));
        $DB->set_field('stage_convention_detail', 'hostaddress', $detail->hostaddress, ['id' => $detail->id]);
        $this->assertFalse(manager::parent_is_stale((int) $entry->id));
        // Une confirmation de mobile ne figure pas sur la convention.
        $DB->set_field('stage_convention_detail', 'tutorphonemobile', 1, ['id' => $detail->id]);
        $this->assertFalse(manager::parent_is_stale((int) $entry->id));

        $DB->update_record('stage_entry', (object) [
            'id' => $entry->id,
            'datestart' => $entry->datestart + 14 * DAYSECS,
            'dateend' => $entry->dateend + 14 * DAYSECS,
        ]);
        $entry = $DB->get_record('stage_entry', ['id' => $entry->id], '*', MUST_EXIST);
        $this->assertTrue(manager::parent_is_stale((int) $entry->id));
        $this->assertNull(manager::resumable_parent((int) $entry->id));
        $outcome = manager::send($stage, $entry, $context, (int) $USER->id, true);
        $this->assertFalse($outcome['queued']);
        $this->assertSame(get_string('signvetnothingtoresume', 'mod_stage'), $outcome['message']);
        $this->assertCount(2, $this->service->refs());

        // Le nouvel envoi à tous porte les nouvelles données ; l'ancienne étape 1 est caduque.
        $third = $this->send($stage, $entry, $context);
        $this->assertSame(manager::PHASE_PARTIES, (int) $third->phase);
        $this->assertSame(manager::convention_fingerprint($entry), $third->datahash);
        $this->assertFalse(manager::parent_is_stale((int) $entry->id));
    }

    /**
     * Annulation refusée par le service (jeton révoqué) : la demande n'est pas notée annulée tant
     * qu'elle ne l'est pas chez Sign.vet. Elle reste « en cours d'annulation », bloque un nouvel
     * envoi, et la personne qui l'a envoyée est prévenue une fois. Le réglage corrigé, l'annulation
     * aboutit. Une demande inconnue du service (404) n'a plus à être annulée.
     */
    public function test_refused_cancellation_is_not_recorded_as_done(): void {
        global $DB;

        [$stage, $entry, $context] = $this->prepare();
        $request = $this->send($stage, $entry, $context);
        $sink = $this->redirectEmails();
        $this->assertTrue(manager::cancel((int) $request->id));
        $this->service->fail_next(401);
        manager::advance((int) $request->id);

        $record = $DB->get_record('stage_signvet_request', ['id' => $request->id], '*', MUST_EXIST);
        $this->assertSame(manager::STATE_CANCELLING, $record->state);
        $this->assertNotSame('', $record->lasterror);
        $this->assertSame('SENT', $this->service->transactions[$request->externalref]['status']);
        $this->assertNotNull(manager::active_request((int) $entry->id));
        $this->assertCount(1, $sink->get_messages());

        // Second refus, au passage suivant de la tâche : pas de second courriel.
        $DB->set_field('stage_signvet_request', 'timemodified', time() - DAYSECS, ['id' => $request->id]);
        $this->service->fail_next(401);
        manager::sync();
        $this->assertSame(manager::STATE_CANCELLING, $DB->get_field('stage_signvet_request', 'state', ['id' => $request->id]));
        $this->assertCount(1, $sink->get_messages());

        // Le passage suivant n'est pas immédiat : la tâche ne rappelle pas le service à chaque minute.
        $calls = count($this->service->calls);
        manager::sync();
        $this->assertCount($calls, $this->service->calls);

        $DB->set_field('stage_signvet_request', 'timemodified', time() - DAYSECS, ['id' => $request->id]);
        manager::sync();
        $this->assertSame(manager::STATE_CANCELLED, $DB->get_field('stage_signvet_request', 'state', ['id' => $request->id]));
        $this->assertSame('CANCELLED', $this->service->transactions[$request->externalref]['status']);

        // Demande inconnue du service : rien à annuler.
        $other = $this->send($stage, $entry, $context);
        $this->assertTrue(manager::cancel((int) $other->id));
        $this->service->fail_next(404);
        manager::advance((int) $other->id);
        $this->assertSame(manager::STATE_CANCELLED, $DB->get_field('stage_signvet_request', 'state', ['id' => $other->id]));
    }

    /**
     * Fichier de preuve refusé au rapatriement : la demande est signée sans preuve, et la tâche la
     * redemande. La DEVE est prévenue après douze échecs ; la preuve obtenue, le message s'efface.
     */
    public function test_missing_proof_is_fetched_again(): void {
        global $DB;

        [$stage, $entry, $context] = $this->prepare();
        $sink = $this->redirectEmails();
        $request = $this->send($stage, $entry, $context);
        $sink->clear();
        $this->service->sign($request->externalref);
        // Passent : la lecture de l'état et le PDF signé. Échoue : la preuve.
        $this->service->fail_next(404, false, 2);
        manager::advance((int) $request->id);

        $record = $DB->get_record('stage_signvet_request', ['id' => $request->id], '*', MUST_EXIST);
        $this->assertSame(manager::STATE_COMPLETED, $record->state);
        $this->assertTrue(manager::needs_proof($record));
        $this->assertNull(manager::stored_file($record, 'preuve'));
        $this->assertStringContainsString(strstr(get_string('signveterrorproof', 'mod_stage', '|'), '|', true), $record->lasterror);

        // Lue à l'instant : la tâche attend le délai entre deux lectures.
        $proofcalls = fn() => count(array_filter($this->service->calls, fn($call) => str_contains($call, 'proof-file')));
        $before = $proofcalls();
        manager::sync();
        $this->assertSame($before, $proofcalls());

        // Onze nouveaux refus : pas de courriel ; le douzième prévient la DEVE.
        for ($attempt = 1; $attempt <= manager::PROOF_ALERT_ATTEMPTS; $attempt++) {
            $DB->set_field('stage_signvet_request', 'timechecked', time() - DAYSECS, ['id' => $request->id]);
            $this->service->fail_next(404);
            manager::sync();
            $this->assertCount($attempt === manager::PROOF_ALERT_ATTEMPTS ? 1 : 0, $sink->get_messages());
        }

        $DB->set_field('stage_signvet_request', 'timechecked', time() - DAYSECS, ['id' => $request->id]);
        manager::sync();
        $record = $DB->get_record('stage_signvet_request', ['id' => $request->id], '*', MUST_EXIST);
        $this->assertFalse(manager::needs_proof($record));
        $this->assertNotNull(manager::stored_file($record, 'preuve'));
        $this->assertSame('', $record->lasterror);
        $this->assertSame(0, (int) $record->attempts);

        // Au-delà de 30 jours, Sign.vet a archivé la demande : la preuve n'est plus redemandée.
        $DB->update_record('stage_signvet_request', (object) [
            'id' => $request->id, 'proofhash' => '', 'timechecked' => 0, 'timecompleted' => time() - 31 * DAYSECS,
        ]);
        $before = $proofcalls();
        manager::sync();
        $this->assertSame($before, $proofcalls());
    }

    /**
     * Numéros de mobile : le zéro d'un numéro italien fait partie du numéro, un fixe n'y devient
     * pas un mobile ; pour un stage à l'étranger, le numéro confirmé de l'organisme ou du maître de
     * stage doit dire son pays.
     */
    public function test_mobile_numbers_are_not_transformed(): void {
        // Fixes de Bergame et d'Udine, pays Italie : non transmis, et refusés à la confirmation.
        foreach (['035 1234567', '0432 1234567'] as $landline) {
            $this->assertSame('', manager::normalise_mobile(stage_phone_with_country($landline, '39')));
            $errors = stage_validate_phone_mobile_flags(
                ['tutorphone' => $landline, 'tutorphonecountry' => '39', 'tutorphonemobile' => 1],
                true
            );
            $this->assertSame(['tutorphonemobile' => get_string('phonenotmobile', 'mod_stage')], $errors);
        }
        // Un mobile italien reste reconnu, avec ou sans indicatif.
        $this->assertSame('+393471234567', manager::normalise_mobile(stage_phone_with_country('347 1234567', '39')));
        $this->assertSame('+393471234567', manager::normalise_mobile('+39 347 123 4567'));
        // Le zéro national des autres pays tombe toujours.
        $this->assertSame('+41791234567', manager::normalise_mobile('+41 (0)79 123 45 67'));

        // Stage à l'étranger, mobile suisse saisi en national, pays laissé sur France.
        $data = ['tutorphone' => '079 123 45 67', 'tutorphonecountry' => '33', 'tutorphonemobile' => 1];
        $this->assertSame(
            ['tutorphonemobile' => get_string('phoneneedscountry', 'mod_stage')],
            stage_validate_phone_mobile_flags($data, true)
        );
        // Pays choisi, ou indicatif saisi : accepté.
        $this->assertSame([], stage_validate_phone_mobile_flags(['tutorphonecountry' => '41'] + $data, true));
        $this->assertSame([], stage_validate_phone_mobile_flags(['tutorphone' => '+41 79 123 45 67'] + $data, true));
        // Stage en France, numéro de l'étudiant, numéro non confirmé : rien n'est exigé.
        $this->assertSame([], stage_validate_phone_mobile_flags(['tutorphone' => '06 12 34 56 78'] + $data));
        $student = ['studentphone' => '06 12 34 56 78', 'studentphonecountry' => '33', 'studentphonemobile' => 1];
        $this->assertSame([], stage_validate_phone_mobile_flags($student, true));
        $this->assertSame([], stage_validate_phone_mobile_flags(['tutorphonemobile' => 0] + $data, true));
    }

    /**
     * Le lien de consultation remis au maître de stage ne vaut que pour la demande en vigueur : une
     * demande annulée, ou remplacée par un nouvel envoi, ne montre plus rien. Le jeton de l'étape 2,
     * que personne ne reçoit, n'ouvre rien.
     */
    public function test_view_token_follows_the_current_request(): void {
        global $DB;

        [$stage, $entry, $context] = $this->prepare();
        $this->redirectEmails();
        $first = $this->send($stage, $entry, $context);
        $this->assertSame((int) $entry->id, (int) manager::entry_by_view_token($first->viewtoken)->id);

        manager::cancel((int) $first->id);
        manager::advance((int) $first->id);
        $this->assertNull(manager::entry_by_view_token($first->viewtoken));

        $second = $this->send($stage, $entry, $context);
        $this->assertNull(manager::entry_by_view_token($first->viewtoken));
        $this->assertSame((int) $entry->id, (int) manager::entry_by_view_token($second->viewtoken)->id);

        // Étape 2 : elle a un jeton (index unique), qui ne donne accès à rien ; celui de l'étape 1
        // reste valable jusqu'à la signature et après.
        $this->service->sign($second->externalref);
        manager::advance((int) $second->id);
        $establishment = $this->establishment_request((int) $entry->id);
        $this->assertSame(64, strlen($establishment->viewtoken));
        $this->assertNull(manager::entry_by_view_token($establishment->viewtoken));
        $this->service->sign($establishment->externalref);
        manager::advance((int) $establishment->id);
        $this->assertEquals(STAGE_CONVENTION_SIGNED, $DB->get_field('stage_entry', 'conventionstatus', ['id' => $entry->id]));
        $this->assertSame((int) $entry->id, (int) manager::entry_by_view_token($second->viewtoken)->id);
    }

    /**
     * Envoi appliqué chez Sign.vet mais dont la réponse se perd : la demande reste « en création ».
     * Son annulation, ou la suppression du stage, est quand même transmise au service, les
     * invitations étant parties.
     */
    public function test_ambiguous_start_is_cancelled_remotely(): void {
        global $DB, $USER;

        [$stage, $entry, $context] = $this->prepare();
        $this->redirectEmails();
        $request = manager::start($stage, $entry, $context, (int) $USER->id);
        // Demande, quatre signataires, document : six appels passent ; l'envoi aboutit sans réponse.
        $this->service->fail_next(503, true, 6);
        manager::advance((int) $request->id);
        $record = $DB->get_record('stage_signvet_request', ['id' => $request->id], '*', MUST_EXIST);
        $this->assertSame(manager::STATE_PENDING, $record->state);
        $this->assertSame(3, (int) $record->step);
        $this->assertSame(0, (int) $record->timesent);
        $this->assertSame('SENT', $this->service->transactions[$request->externalref]['status']);

        $this->assertTrue(manager::cancel((int) $request->id));
        manager::advance((int) $request->id);
        $this->assertSame(manager::STATE_CANCELLED, $DB->get_field('stage_signvet_request', 'state', ['id' => $request->id]));
        $this->assertSame('CANCELLED', $this->service->transactions[$request->externalref]['status']);

        // Même situation, puis suppression du stage : l'annulation distante est mise en file.
        $other = manager::start($stage, $entry, $context, (int) $USER->id);
        $this->service->fail_next(503, true, 6);
        manager::advance((int) $other->id);
        stage_delete_entries([$entry->id], $context);
        $this->runAdhocTasks(\mod_stage\task\signvet_cancel_remote::class);
        $this->assertSame('CANCELLED', $this->service->transactions[$other->externalref]['status']);
    }

    /**
     * Suppression d'un stage alors que le jeton est refusé : la tâche d'annulation ne se termine pas
     * « sans objet », elle échoue pour être rejouée.
     */
    public function test_remote_cancellation_task_retries_on_refusal(): void {
        [$stage, $entry, $context] = $this->prepare();
        $request = $this->send($stage, $entry, $context);
        $task = new \mod_stage\task\signvet_cancel_remote();
        $task->set_custom_data((object) ['externalref' => $request->externalref]);
        $this->service->fail_next(401);
        try {
            $task->execute();
            $this->fail('La tâche aurait dû échouer.');
        } catch (\mod_stage\local\signvet\api_exception $e) {
            $this->assertSame('SENT', $this->service->transactions[$request->externalref]['status']);
        }
        ob_start();
        $task->execute();
        ob_end_clean();
        $this->assertSame('CANCELLED', $this->service->transactions[$request->externalref]['status']);
    }

    /**
     * Rappel de convention passé alors que la demande avait moins de 24 heures : les signataires
     * sont relancés une fois par la tâche de suivi, dès que la demande a 24 heures.
     */
    public function test_missed_relaunch_is_caught_up(): void {
        global $DB;

        [$stage, $entry, $context] = $this->prepare();
        $this->redirectEmails();
        $request = $this->send($stage, $entry, $context);
        $relaunches = fn() => array_sum(array_map(
            fn($recipient) => $recipient['relaunches'] ?? 0,
            $this->service->transactions[$request->externalref]['recipients']
        ));

        // Demande de 12 heures au passage du rappel : rien, ni alors ni tant qu'elle n'a pas 24 heures.
        $DB->set_field('stage_entry', 'conventionremindertime', time(), ['id' => $entry->id]);
        $DB->update_record('stage_signvet_request', (object) [
            'id' => $request->id, 'timesent' => time() - 12 * HOURSECS, 'timechecked' => 0,
        ]);
        manager::sync();
        $this->assertSame(0, $relaunches());

        // Le lendemain : la demande a 25 heures, le rappel est passé il y a 13 heures.
        $DB->set_field('stage_entry', 'conventionremindertime', time() - 13 * HOURSECS, ['id' => $entry->id]);
        $DB->update_record('stage_signvet_request', (object) [
            'id' => $request->id, 'timesent' => time() - 25 * HOURSECS, 'timechecked' => 0,
        ]);
        manager::sync();
        $this->assertSame(4, $relaunches());

        // Une seule fois.
        $DB->set_field('stage_signvet_request', 'timechecked', 0, ['id' => $request->id]);
        manager::sync();
        $this->assertSame(4, $relaunches());
    }

    /**
     * Option désactivée sur le site après des envois : les demandes en cours restent suivies tant
     * que le raccourci et le jeton sont renseignés.
     */
    public function test_requests_are_followed_after_the_option_is_disabled(): void {
        global $DB;

        [$stage, $entry, $context] = $this->prepare();
        $this->redirectEmails();
        $request = $this->send($stage, $entry, $context);
        set_config('signvetenabled', 0, 'mod_stage');
        $this->assertFalse(manager::is_configured());
        $this->assertTrue(manager::has_credentials());
        $this->service->sign($request->externalref);
        $DB->set_field('stage_signvet_request', 'timechecked', 0, ['id' => $request->id]);
        manager::sync();
        $this->assertSame(manager::STATE_COMPLETED, $DB->get_field('stage_signvet_request', 'state', ['id' => $request->id]));

        set_config('signvettoken', '', 'mod_stage');
        $this->assertFalse(manager::has_credentials());
        $this->assertSame(0, manager::sync());
    }

    /**
     * Données personnelles : le membre de la DEVE qui a envoyé une convention et l'enseignant
     * référent qui la signe sont retrouvés, puis dissociés des demandes des stages d'autrui ;
     * l'export de l'étudiant donne le suivi des signatures, pas le fichier de preuve.
     */
    public function test_privacy_covers_signature_requests(): void {
        global $DB;

        [$stage, $entry, $context] = $this->prepare();
        $this->redirectEmails();
        $generator = $this->getDataGenerator();
        $deve = $generator->create_user();
        $request = manager::start($stage, $entry, $context, (int) $deve->id);
        manager::advance((int) $request->id);
        $this->service->sign($request->externalref);
        manager::advance((int) $request->id);
        $teacher = $DB->get_record('user', ['email' => 'referent@example.com'], '*', MUST_EXIST);

        $contexts = \mod_stage\privacy\provider::get_contexts_for_userid((int) $deve->id);
        $this->assertEquals([$context->id], $contexts->get_contextids());
        $userlist = new \core_privacy\local\request\userlist($context, 'mod_stage');
        \mod_stage\privacy\provider::get_users_in_context($userlist);
        $this->assertContains((int) $deve->id, array_map('intval', $userlist->get_userids()));

        // Export de l'étudiant : le suivi, le PDF signé, pas la preuve.
        $student = $DB->get_record('user', ['id' => $entry->userid], '*', MUST_EXIST);
        \mod_stage\privacy\provider::export_user_data(
            new \core_privacy\local\request\approved_contextlist($student, 'mod_stage', [$context->id])
        );
        $writer = \core_privacy\local\request\writer::with_context($context);
        $this->assertTrue($writer->has_any_data());
        $exported = json_encode($writer->get_data([
            get_string('mystages', 'mod_stage'),
            (string) $entry->id,
            get_string('signvetpagetitle', 'mod_stage'),
        ]));
        $this->assertStringContainsString('Durand', $exported);
        $this->assertStringNotContainsString('tuteur@example.com', $exported);

        $approved = new \core_privacy\local\request\approved_userlist($context, 'mod_stage', [$deve->id, $teacher->id]);
        \mod_stage\privacy\provider::delete_data_for_users($approved);
        foreach ($DB->get_records('stage_signvet_request', ['entryid' => $entry->id]) as $record) {
            $this->assertSame(0, (int) $record->createdby);
            foreach (manager::recipients($record) as $recipient) {
                if (in_array('referent', $recipient['roles'], true)) {
                    $this->assertSame('', $recipient['email']);
                    $this->assertSame('', $recipient['lastname']);
                    $this->assertSame('COMPLETED', $recipient['status']);
                } else {
                    $this->assertNotSame('', $recipient['email']);
                }
            }
        }
        $this->assertTrue($DB->record_exists('stage_entry', ['id' => $entry->id]));
    }

    /**
     * Secret des notifications : vide, ou d'au moins 24 caractères.
     */
    public function test_webhook_secret_must_be_long(): void {
        global $CFG;
        require_once($CFG->libdir . '/adminlib.php');

        $this->resetAfterTest();
        $setting = new \mod_stage\local\signvet\secret_setting('mod_stage/signvetwebhooksecret', 'Secret', '', '');
        $this->assertTrue($setting->validate(''));
        $this->assertTrue($setting->validate(str_repeat('a1', 12)));
        $this->assertSame(get_string('signvetwebhooksecrettooshort', 'mod_stage', 24), $setting->validate('test'));
    }

    /**
     * Sauvegarde et restauration : les demandes signées suivent leurs fichiers, renommés d'après
     * leur nouvel identifiant ; une demande annulée et son PDF ne sont pas repris. La copie, faite
     * sur le site d'origine, a ses propres références et n'interroge pas le service.
     */
    public function test_backup_keeps_completed_requests(): void {
        global $CFG, $DB, $USER;
        require_once($CFG->dirroot . '/backup/util/includes/backup_includes.php');
        require_once($CFG->dirroot . '/backup/util/includes/restore_includes.php');

        [$stage, $entry, $context] = $this->prepare();
        $this->redirectEmails();
        $cancelled = $this->send($stage, $entry, $context);
        manager::cancel((int) $cancelled->id);
        manager::advance((int) $cancelled->id);
        $first = $this->send($stage, $entry, $context);
        $this->service->sign($first->externalref);
        manager::advance((int) $first->id);
        $second = $this->establishment_request((int) $entry->id);
        $this->service->sign($second->externalref);
        manager::advance((int) $second->id);
        $calls = count($this->service->calls);

        $CFG->keeptempdirectoriesonbackup = true;
        $CFG->backup_file_logger_level = \backup::LOG_NONE;
        $bc = new \backup_controller(
            \backup::TYPE_1COURSE,
            $stage->course,
            \backup::FORMAT_MOODLE,
            \backup::INTERACTIVE_NO,
            \backup::MODE_GENERAL,
            $USER->id
        );
        $backupid = $bc->get_backupid();
        $bc->execute_plan();
        $bc->destroy();
        $course = get_course($stage->course);
        $newcourseid = \restore_dbops::create_new_course($course->fullname, $course->shortname . '_copie', $course->category);
        $rc = new \restore_controller(
            $backupid,
            $newcourseid,
            \backup::INTERACTIVE_NO,
            \backup::MODE_GENERAL,
            $USER->id,
            \backup::TARGET_NEW_COURSE
        );
        $rc->execute_precheck();
        $rc->execute_plan();
        $rc->destroy();

        $copy = $DB->get_record('stage', ['course' => $newcourseid], '*', MUST_EXIST);
        $copyentry = $DB->get_record('stage_entry', ['stageid' => $copy->id], '*', MUST_EXIST);
        $requests = array_values(manager::requests((int) $copyentry->id));
        $this->assertCount(2, $requests);
        [$copyfirst, $copysecond] = $requests;
        $this->assertSame(manager::PHASE_PARTIES, (int) $copyfirst->phase);
        $this->assertSame((int) $copyfirst->id, (int) $copysecond->parentid);
        foreach ($requests as $request) {
            $this->assertSame(manager::STATE_COMPLETED, $request->state);
            $this->assertNotContains($request->externalref, [$first->externalref, $second->externalref]);
            $this->assertNotContains($request->viewtoken, [$first->viewtoken, $second->viewtoken]);
            $this->assertNotNull(manager::stored_file($request, 'signe'));
            $this->assertNotNull(manager::stored_file($request, 'preuve'));
            $this->assertFalse(manager::needs_proof($request));
        }
        $original = manager::stored_file($DB->get_record('stage_signvet_request', ['id' => $second->id]), 'signe');
        $this->assertSame($original->get_contenthash(), manager::stored_file($copysecond, 'signe')->get_contenthash());
        // Deux demandes, trois fichiers chacune au plus (envoi, signé, preuve) : rien de la demande annulée.
        $copycontext = \context_module::instance(get_coursemodule_from_instance('stage', $copy->id)->id);
        $fs = get_file_storage();
        foreach ([STAGE_SIGNVET_DOCUMENT_FILEAREA, STAGE_SIGNVET_PROOF_FILEAREA] as $area) {
            foreach ($fs->get_area_files($copycontext->id, 'mod_stage', $area, false, 'id', false) as $file) {
                $this->assertMatchesRegularExpression(
                    '/^demande-(' . $copyfirst->id . '|' . $copysecond->id . ')-/',
                    $file->get_filename()
                );
            }
        }
        // Les demandes d'origine sont intactes, et la tâche de suivi n'appelle pas le service pour la copie.
        $this->assertNotNull(manager::stored_file($DB->get_record('stage_signvet_request', ['id' => $first->id]), 'preuve'));
        manager::sync();
        $this->assertCount($calls, $this->service->calls);
    }

    /**
     * Un étudiant dont une convention est en cours de signature n'est pas transféré vers une autre
     * promotion : la demande se suit dans l'activité qui l'a envoyée.
     */
    public function test_transfer_waits_for_signature(): void {
        global $DB;

        [$stage, $entry, $context] = $this->prepare();
        $this->redirectEmails();
        $target = $this->getDataGenerator()->create_module('stage', ['course' => $stage->course]);
        $request = $this->send($stage, $entry, $context);
        $blocker = get_string('transfersignvetactive', 'mod_stage', 1);
        $plan = stage_plan_student_transfer($stage, $target, (int) $entry->userid);
        $this->assertContains($blocker, $plan->blockers);

        manager::cancel((int) $request->id);
        manager::advance((int) $request->id);
        $plan = stage_plan_student_transfer($stage, $target, (int) $entry->userid);
        $this->assertNotContains($blocker, $plan->blockers);
    }
}
