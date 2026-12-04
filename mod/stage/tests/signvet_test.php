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

use mod_stage\local\signvet\client;
use mod_stage\local\signvet\manager;

defined('MOODLE_INTERNAL') || die();

global $CFG;
require_once($CFG->dirroot . '/mod/stage/lib.php');
require_once($CFG->dirroot . '/mod/stage/locallib.php');
require_once($CFG->libdir . '/pdflib.php');
require_once($CFG->dirroot . '/mod/stage/tests/fixtures/fake_signvet_client.php');

/**
 * Signature électronique des conventions par Sign.vet : envoi en deux étapes (l'établissement en
 * dernier), récupération de la convention signée et de sa preuve, reprise après une panne, refus,
 * annulation.
 *
 * @package    mod_stage
 * @copyright  2026 Sébastien Lefebvre
 * @license    http://www.gnu.org/copyleft/gpl.html GNU GPL v3 or later
 * @covers     \mod_stage\local\signvet\manager
 * @covers     \mod_stage\local\signvet\client
 * @covers     \mod_stage\local\signvet\api_exception
 */
final class signvet_test extends \advanced_testcase {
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
     * Activité qui signe par Sign.vet, et stage dont la convention est éditée : étudiant, maître
     * de stage, organisme d'accueil, enseignant référent et signataire de l'établissement ont
     * chacun leur adresse.
     *
     * @param array $detail Champs du détail de la convention à surcharger.
     * @return array Activité, saisie, contexte.
     */
    private function prepare(array $detail = []): array {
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

        $student = $generator->create_user(['firstname' => 'Camille', 'lastname' => 'Leroy', 'email' => 'etudiant@example.com']);
        $teacher = $generator->create_user(['email' => 'referent@example.com']);
        $plugingenerator = $generator->get_plugin_generator('mod_stage');
        $entry = $plugingenerator->create_entry($stage, $student->id, $plugingenerator->create_theme($stage));
        $plugingenerator->assign_teacher($stage, $student->id, $teacher->id);

        // Gabarit avec un vrai fichier PDF : la convention envoyée est produite pour de bon.
        $template = $plugingenerator->create_convention_template($stage);
        $pdf = new \pdf();
        $pdf->AddPage();
        $pdf->Write(10, 'Articles');
        get_file_storage()->create_file_from_string([
            'contextid' => $context->id, 'component' => 'mod_stage', 'filearea' => 'conventiontemplate',
            'itemid' => $template->id, 'filepath' => '/', 'filename' => 'articles.pdf',
        ], $pdf->Output('', 'S'));

        stage_save_convention_detail($entry->id, (object) array_merge([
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
        ], $detail));
        $DB->update_record('stage_entry', (object) [
            'id' => $entry->id, 'conventiontemplateid' => $template->id, 'conventionstatus' => STAGE_CONVENTION_EDITED,
        ]);
        $entry = $DB->get_record('stage_entry', ['id' => $entry->id], '*', MUST_EXIST);
        return [$stage, $entry, $context];
    }

    /**
     * Envoie la convention en signature et crée la demande chez le service.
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
     * Demande de l'étape 2 d'une saisie.
     *
     * @param int $entryid
     * @return \stdClass|false
     */
    private function establishment_request(int $entryid) {
        global $DB;

        $requests = $DB->get_records(
            'stage_signvet_request',
            ['entryid' => $entryid, 'phase' => manager::PHASE_ESTABLISHMENT],
            'id DESC'
        );
        return $requests ? reset($requests) : false;
    }

    /**
     * Réglage du site « tous les signataires en même temps » : l'établissement est joint à la
     * demande des autres parties, aucune étape 2 n'est créée, et la convention est marquée signée
     * dès que tous ont signé.
     */
    public function test_all_parties_can_be_asked_at_the_same_time(): void {
        global $DB;

        [$stage, $entry, $context] = $this->prepare();
        set_config('signvetsimultaneous', 1, 'mod_stage');
        $establishment = manager::establishment($stage)['signers'][0]['email'];
        $request = $this->send($stage, $entry, $context);

        $this->assertSame(manager::STATE_SENT, $request->state);
        $this->assertSame(manager::PHASE_PARTIES, (int) $request->phase);
        $this->assertTrue(manager::includes_establishment($request));
        $ref = $this->service->refs()[0];
        $this->assertEqualsCanonicalizing(
            ['etudiant@example.com', 'tuteur@example.com', 'clinique@example.com', 'referent@example.com', $establishment],
            $this->service->emails($ref)
        );
        $this->assertStringContainsString(
            get_string('signvetorderinfo_together', 'mod_stage'),
            manager::readonly_status($stage, $entry)
        );

        // L'établissement peut signer avant les autres : la demande reste en cours.
        $this->service->sign($ref, $establishment);
        manager::advance((int) $request->id);
        $this->assertSame(manager::STATE_SENT, $DB->get_field('stage_signvet_request', 'state', ['id' => $request->id]));

        // Le réglage retiré entre-temps ne change rien à une demande déjà partie.
        set_config('signvetsimultaneous', 0, 'mod_stage');
        $this->service->sign($ref);
        manager::advance((int) $request->id);
        $this->assertSame(manager::STATE_COMPLETED, $DB->get_field('stage_signvet_request', 'state', ['id' => $request->id]));
        $this->assertCount(1, $this->service->refs());
        $this->assertFalse($this->establishment_request((int) $entry->id));
        $this->assertSame(
            STAGE_CONVENTION_SIGNED,
            (int) $DB->get_field('stage_entry', 'conventionstatus', ['id' => $entry->id])
        );
        $this->assertNull(manager::resumable_parent((int) $entry->id));
    }

    /**
     * L'établissement signe en dernier : il n'est pas sollicité tant que les autres parties n'ont
     * pas toutes signé, puis il reçoit, seul, le PDF qu'elles ont signé. La convention n'est
     * marquée signée qu'après sa signature, avec le PDF final et les preuves des deux étapes.
     */
    public function test_establishment_signs_last(): void {
        global $DB;

        [$stage, $entry, $context] = $this->prepare();
        $request = $this->send($stage, $entry, $context);

        $this->assertSame(manager::STATE_SENT, $request->state);
        $this->assertCount(1, $this->service->refs());
        $first = $this->service->refs()[0];
        $this->assertEqualsCanonicalizing(
            ['etudiant@example.com', 'tuteur@example.com', 'clinique@example.com', 'referent@example.com'],
            $this->service->emails($first)
        );
        $this->assertSame('ANYONE_SIGNATURE', $this->service->transactions[$first]['data']['useCase']);
        // Le mobile de l'étudiant, confirmé comme tel, est transmis pour le SMS ; la ligne fixe du
        // maître de stage ne l'est pas : il signe par courriel seul.
        $mobiles = array_column($this->service->transactions[$first]['recipients'], 'mobile', 'email');
        $this->assertSame(['etudiant@example.com' => '+33612345678'], $mobiles);
        $sent = reset($this->service->transactions[$first]['documents']);
        $this->assertSame('pdf', client::file_extension($sent));
        $this->assertSame($request->sourcehash, hash('sha256', $sent));
        $this->assertSame($sent, manager::stored_file($request, 'envoi')->get_content());

        // Trois signatures sur quatre : rien ne part vers l'établissement.
        foreach (['etudiant@example.com', 'tuteur@example.com', 'clinique@example.com'] as $email) {
            $this->service->sign($first, $email);
        }
        manager::advance((int) $request->id);
        $this->assertCount(1, $this->service->refs());
        $this->assertFalse($this->establishment_request((int) $entry->id));
        $reread = $DB->get_record('stage_signvet_request', ['id' => $request->id], '*', MUST_EXIST);
        $recipients = array_column(manager::recipients($reread), 'status', 'email');
        $this->assertSame('COMPLETED', $recipients['tuteur@example.com']);
        $this->assertSame('REQUESTED', $recipients['referent@example.com']);

        // Dernière signature des parties : le PDF signé est rapatrié et part à l'établissement seul.
        $this->service->sign($first, 'referent@example.com');
        manager::advance((int) $request->id);
        $request = $DB->get_record('stage_signvet_request', ['id' => $request->id], '*', MUST_EXIST);
        $this->assertSame(manager::STATE_COMPLETED, $request->state);
        $signedbyparties = manager::stored_file($request, 'signe')->get_content();
        $this->assertSame($request->signedhash, hash('sha256', $signedbyparties));
        $this->assertNotNull(manager::stored_file($request, 'preuve'));

        $second = $this->establishment_request((int) $entry->id);
        $this->assertSame(manager::STATE_SENT, $second->state);
        $this->assertSame((int) $request->id, (int) $second->parentid);
        $this->assertCount(2, $this->service->refs());
        $this->assertSame(['deve@example.com'], $this->service->emails($second->externalref));
        $this->assertSame($signedbyparties, reset($this->service->transactions[$second->externalref]['documents']));
        $this->assertEquals(STAGE_CONVENTION_EDITED, $DB->get_field('stage_entry', 'conventionstatus', ['id' => $entry->id]));
        $this->assertNull(stage_get_signed_convention_file($context, $entry->id));

        // Signature de l'établissement : la convention est signée.
        $this->service->sign($second->externalref);
        manager::advance((int) $second->id);
        $second = $DB->get_record('stage_signvet_request', ['id' => $second->id], '*', MUST_EXIST);
        $this->assertSame(manager::STATE_COMPLETED, $second->state);
        $this->assertSame('', (string) $second->lasterror);
        $this->assertEquals(STAGE_CONVENTION_SIGNED, $DB->get_field('stage_entry', 'conventionstatus', ['id' => $entry->id]));
        $final = stage_get_signed_convention_file($context, $entry->id);
        $this->assertSame($second->signedhash, hash('sha256', $final->get_content()));
        $this->assertStringContainsString('deve@example.com', $final->get_content());
        $this->assertNotNull(manager::stored_file($second, 'preuve'));
        $this->assertNull(manager::active_request((int) $entry->id));
    }

    /**
     * Le maître de stage qui représente aussi l'organisme (même adresse) n'est sollicité qu'une
     * fois, à ses deux titres : le service refuse deux signataires de même adresse.
     */
    public function test_same_address_gives_one_signer(): void {
        [$stage, $entry, $context] = $this->prepare(['hostemail' => 'Tuteur@Example.com']);
        $parties = manager::parties($stage, $entry);
        $this->assertSame([], $parties['errors']);
        $this->assertCount(3, $parties['signers']);
        $byemail = array_column($parties['signers'], 'roles', 'email');
        $this->assertSame(['tutor', 'host'], $byemail['tuteur@example.com']);

        $request = $this->send($stage, $entry, $context);
        $this->assertSame(manager::STATE_SENT, $request->state);
        $this->assertCount(3, $this->service->emails($request->externalref));
    }

    /**
     * Une adresse manquante ou invalide empêche l'envoi, sans rien créer : ni demande, ni appel.
     */
    public function test_invalid_address_blocks_sending(): void {
        global $DB, $USER;

        [$stage, $entry, $context] = $this->prepare(['hostemail' => 'pas une adresse']);
        try {
            manager::start($stage, $entry, $context, (int) $USER->id);
            $this->fail('Envoi accepté malgré une adresse invalide.');
        } catch (\moodle_exception $e) {
            $this->assertSame('signveterrorsigners', $e->errorcode);
        }
        $this->assertSame(0, $DB->count_records('stage_signvet_request'));
        $this->assertSame([], $this->service->calls);

        // Sans signataire pour l'établissement, l'envoi est refusé dès le départ : les autres
        // parties ne signent pas une convention que personne ne pourra signer en dernier.
        $DB->set_field('stage', 'establishmentsignatoryemail', '', ['id' => $stage->id]);
        $DB->set_field('stage_convention_detail', 'hostemail', 'clinique@example.com', ['entryid' => $entry->id]);
        $stage = $DB->get_record('stage', ['id' => $stage->id], '*', MUST_EXIST);
        $this->expectException(\moodle_exception::class);
        manager::start($stage, $entry, $context, (int) $USER->id);
    }

    /**
     * Une panne au milieu de la création n'envoie rien en double : la reprise repart de l'appel
     * qui a échoué, et un appel appliqué dont la réponse s'est perdue est reconnu.
     */
    public function test_creation_resumes_after_failure(): void {
        global $DB, $USER;

        [$stage, $entry, $context] = $this->prepare();
        $request = manager::start($stage, $entry, $context, (int) $USER->id);

        // Panne au deuxième signataire (troisième appel).
        $this->service->fail_next(503, false, 2);
        manager::advance((int) $request->id);
        $request = $DB->get_record('stage_signvet_request', ['id' => $request->id], '*', MUST_EXIST);
        $this->assertSame(manager::STATE_PENDING, $request->state);
        $this->assertSame(1, (int) $request->attempts);
        $this->assertNotSame('', (string) $request->lasterror);
        $this->assertCount(1, $this->service->emails($request->externalref));

        // Reprise : l'ajout du document aboutit chez le service, mais sa réponse se perd.
        $this->service->fail_next(0, true, 3);
        manager::advance((int) $request->id);
        $request = $DB->get_record('stage_signvet_request', ['id' => $request->id], '*', MUST_EXIST);
        $this->assertSame(manager::STATE_PENDING, $request->state);
        $this->assertSame(2, (int) $request->step);

        manager::advance((int) $request->id);
        $request = $DB->get_record('stage_signvet_request', ['id' => $request->id], '*', MUST_EXIST);
        $this->assertSame(manager::STATE_SENT, $request->state);
        $this->assertCount(4, $this->service->emails($request->externalref));
        $this->assertCount(1, $this->service->transactions[$request->externalref]['documents']);
        $this->assertSame('SENT', $this->service->transactions[$request->externalref]['status']);
    }

    /**
     * Une requête refusée par le service (jeton invalide) arrête l'envoi tout de suite et prévient
     * la personne qui l'a lancé ; la convention reste éditée et peut être renvoyée.
     */
    public function test_rejected_call_fails_the_request(): void {
        global $DB, $USER;

        [$stage, $entry, $context] = $this->prepare();
        $sink = $this->redirectEmails();
        $request = manager::start($stage, $entry, $context, (int) $USER->id);
        $this->service->fail_next(401);
        manager::advance((int) $request->id);
        $request = $DB->get_record('stage_signvet_request', ['id' => $request->id], '*', MUST_EXIST);
        $this->assertSame(manager::STATE_FAILED, $request->state);
        $this->assertCount(1, $sink->get_messages());
        $this->assertNull(manager::active_request((int) $entry->id));
        $this->assertSame(manager::STATE_SENT, $this->send($stage, $entry, $context)->state);
    }

    /**
     * Refus de l'établissement : les signatures des autres parties ne sont pas perdues, la
     * convention se renvoie à l'établissement seul.
     */
    public function test_establishment_refusal_can_be_resent_alone(): void {
        global $DB, $USER;

        [$stage, $entry, $context] = $this->prepare();
        $sink = $this->redirectEmails();
        $request = $this->send($stage, $entry, $context);
        $this->service->sign($request->externalref);
        manager::advance((int) $request->id);
        $second = $this->establishment_request((int) $entry->id);

        $this->service->refuse($second->externalref, 'deve@example.com', 'Dates à corriger');
        manager::advance((int) $second->id);
        $second = $DB->get_record('stage_signvet_request', ['id' => $second->id], '*', MUST_EXIST);
        $this->assertSame(manager::STATE_REFUSED, $second->state);
        $this->assertStringContainsString('Dates à corriger', $second->lasterror);
        // Deux courriels : le lien de suivi remis au maître de stage à l'envoi, puis le refus
        // signalé à la personne qui a envoyé la convention.
        $this->assertCount(2, $sink->get_messages());
        $this->assertEquals(STAGE_CONVENTION_EDITED, $DB->get_field('stage_entry', 'conventionstatus', ['id' => $entry->id]));

        $this->assertSame((int) $request->id, (int) manager::resumable_parent((int) $entry->id)->id);
        $third = manager::start($stage, $entry, $context, (int) $USER->id, true);
        $this->assertSame(manager::PHASE_ESTABLISHMENT, (int) $third->phase);
        manager::advance((int) $third->id);
        $this->assertCount(3, $this->service->refs());
        $this->service->sign($third->externalref);
        manager::advance((int) $third->id);
        $this->assertEquals(STAGE_CONVENTION_SIGNED, $DB->get_field('stage_entry', 'conventionstatus', ['id' => $entry->id]));
    }

    /**
     * Annulation par la DEVE : transmise au service, et la convention peut alors être marquée
     * signée sur papier. L'annulation du stage annule aussi la demande.
     */
    public function test_cancellation(): void {
        global $DB;

        [$stage, $entry, $context] = $this->prepare();
        $request = $this->send($stage, $entry, $context);
        $this->assertNotNull(manager::active_request((int) $entry->id));
        $this->assertSame([(int) $entry->id => true], manager::entries_in_signature([(int) $entry->id, 0]));

        $this->assertTrue(manager::cancel((int) $request->id));
        manager::advance((int) $request->id);
        $this->assertSame('CANCELLED', $this->service->transactions[$request->externalref]['status']);
        $this->assertSame(manager::STATE_CANCELLED, $DB->get_field('stage_signvet_request', 'state', ['id' => $request->id]));
        $this->assertNull(manager::active_request((int) $entry->id));
        $this->assertFalse(manager::cancel((int) $request->id));

        // Nouvelle demande, puis annulation du stage : la demande passe en annulation, qu'une tâche
        // transmet au service.
        $request = $this->send($stage, $entry, $context);
        $this->assertTrue(stage_cancel_entry($entry, 2, 'Stage annulé'));
        $this->assertSame(manager::STATE_CANCELLING, $DB->get_field('stage_signvet_request', 'state', ['id' => $request->id]));
        $this->runAdhocTasks(\mod_stage\task\signvet_advance::class);
        $this->assertSame('CANCELLED', $this->service->transactions[$request->externalref]['status']);
        $this->assertSame(manager::STATE_CANCELLED, $DB->get_field('stage_signvet_request', 'state', ['id' => $request->id]));
    }

    /**
     * Voie de secours : la DEVE dépose une convention signée par un autre moyen pendant qu'une
     * demande est en cours. La convention est signée et la demande annulée, ici et chez le service.
     * L'action s'appelle « Suivre les signatures » dans une activité qui signe par Sign.vet.
     */
    public function test_deposit_cancels_the_request(): void {
        global $DB;

        [$stage, $entry, $context] = $this->prepare();
        $this->assertSame(get_string('signvetfollow', 'mod_stage'), stage_convention_sign_label($stage));
        $this->assertSame(get_string('signvetfollow', 'mod_stage'), stage_convention_sign_label((int) $stage->id));
        $DB->set_field('stage', 'conventionsignmode', STAGE_CONVENTION_SIGNMODE_PAPER, ['id' => $stage->id]);
        $this->assertSame(get_string('conventionmarksigned', 'mod_stage'), stage_convention_sign_label((int) $stage->id));
        $DB->set_field('stage', 'conventionsignmode', STAGE_CONVENTION_SIGNMODE_SIGNVET, ['id' => $stage->id]);

        $request = $this->send($stage, $entry, $context);
        $this->service->sign($request->externalref, 'etudiant@example.com');

        // Ce que fait convention_sign.php à l'envoi du formulaire de dépôt.
        $applied = stage_run_entry_transition(
            fn() => stage_convention_mark_signed($entry, 2, [STAGE_CONVENTION_EDITED])
        );
        $this->assertTrue($applied);
        manager::cancel_for_entries([(int) $entry->id]);

        $this->assertEquals(STAGE_CONVENTION_SIGNED, $DB->get_field('stage_entry', 'conventionstatus', ['id' => $entry->id]));
        $this->assertSame(manager::STATE_CANCELLING, $DB->get_field('stage_signvet_request', 'state', ['id' => $request->id]));
        $this->runAdhocTasks(\mod_stage\task\signvet_advance::class);
        $this->assertSame('CANCELLED', $this->service->transactions[$request->externalref]['status']);
        $this->assertSame(manager::STATE_CANCELLED, $DB->get_field('stage_signvet_request', 'state', ['id' => $request->id]));
        $this->assertNull(manager::active_request((int) $entry->id));
    }

    /**
     * Envoi depuis les pages de la DEVE (validation d'une demande sans cadre de signatures, bouton
     * « Envoyer en signature ») : la demande est enregistrée sans qu'aucun appel au service soit fait
     * dans la requête, et une tâche est mise en file pour la créer. Le PDF envoyé ne porte pas le
     * cadre de signatures, réservé à la convention papier. Le traitement passé, le message dit ce
     * qu'il en est. Un envoi refusé d'emblée donne un message d'erreur, sans exception.
     */
    public function test_send_reports_outcome(): void {
        global $DB, $USER;

        [$stage, $entry, $context] = $this->prepare();
        $outcome = manager::send($stage, $entry, $context, (int) $USER->id);
        $this->assertTrue($outcome['queued']);
        $this->assertSame('', $outcome['message']);
        $this->assertSame([], $this->service->calls);
        $request = manager::active_request((int) $entry->id);
        $this->assertSame((int) $request->id, $outcome['requestid']);
        $this->assertSame(manager::STATE_PENDING, $request->state);
        $this->assertCount(1, \core\task\manager::get_adhoc_tasks(\mod_stage\task\signvet_advance::class));
        $withframe = stage_build_convention_pdf($stage, $entry, $context, true)['pdf']->Output('', 'S');
        $this->assertLessThan(strlen($withframe), strlen(manager::stored_file($request, 'envoi')->get_content()));

        // En attente de traitement : le bandeau annonce la première étape, il n'y a rien à dire encore.
        $progress = manager::progress($request);
        $this->assertTrue($progress['running']);
        $this->assertSame(get_string('signvetprogress_step0', 'mod_stage'), $progress['label']);
        $this->assertSame('', manager::outcome($request)['message']);

        // Déjà en cours : pas de seconde demande.
        $again = manager::send($stage, $entry, $context, (int) $USER->id);
        $this->assertFalse($again['queued']);
        $this->assertSame(\core\output\notification::NOTIFY_ERROR, $again['type']);
        $this->assertSame(1, $DB->count_records('stage_signvet_request'));

        // La tâche (ou la page de suivi) crée la demande : elle part chez les signataires.
        $this->runAdhocTasks(\mod_stage\task\signvet_advance::class);
        $request = $DB->get_record('stage_signvet_request', ['id' => $request->id], '*', MUST_EXIST);
        $this->assertSame(manager::STATE_SENT, $request->state);
        $this->assertFalse(manager::progress($request)['running']);
        $sent = manager::outcome($request);
        $this->assertSame(get_string('signvetsent', 'mod_stage'), $sent['message']);
        $this->assertSame(\core\output\notification::NOTIFY_SUCCESS, $sent['type']);

        // Service injoignable : l'envoi est remis à plus tard, la demande reste à créer.
        manager::cancel((int) $request->id);
        manager::advance((int) $request->id);
        $later = manager::send($stage, $entry, $context, (int) $USER->id);
        $this->assertTrue($later['queued']);
        $this->service->fail_next(503);
        manager::advance($later['requestid']);
        $request = manager::active_request((int) $entry->id);
        $this->assertSame(manager::STATE_PENDING, $request->state);
        $this->assertFalse(manager::progress($request)['running']);
        $this->assertSame(\core\output\notification::NOTIFY_WARNING, manager::outcome($request)['type']);

        // Reprise : l'avancement suit les appels déjà passés.
        $this->service->fail_next(503, false, 2);
        manager::advance((int) $request->id);
        $request = $DB->get_record('stage_signvet_request', ['id' => $request->id], '*', MUST_EXIST);
        $this->assertSame(1, (int) $request->step);
        $a = (object) ['done' => 2, 'total' => count(manager::recipients($request))];
        $this->assertSame(get_string('signvetprogress_step1', 'mod_stage', $a), manager::progress($request)['label']);
    }

    /**
     * Suivi en lecture seule (étudiant, enseignant référent, maître de stage) : les signataires et
     * leur état, sans adresse. Le maître de stage reçoit à l'envoi un lien à jeton, qui désigne
     * la saisie tant que la demande existe.
     */
    public function test_readonly_follow_up(): void {
        global $DB;

        [$stage, $entry, $context] = $this->prepare();
        $this->assertStringContainsString(
            get_string('signvetnorequest', 'mod_stage'),
            manager::readonly_status($stage, $entry)
        );

        $sink = $this->redirectEmails();
        $request = $this->send($stage, $entry, $context);
        $messages = $sink->get_messages();
        $this->assertCount(1, $messages);
        $this->assertSame('tuteur@example.com', $messages[0]->to);
        $this->assertSame(64, strlen($request->viewtoken));
        $body = str_replace("=\r\n", '', $messages[0]->body);
        $this->assertStringContainsString('signvet_status.php?token=3D' . $request->viewtoken, $body);

        $this->assertEquals($entry->id, manager::entry_by_view_token($request->viewtoken)->id);
        $this->assertNull(manager::entry_by_view_token(str_repeat('a', 64)));
        $this->assertNull(manager::entry_by_view_token('court'));

        $this->service->sign($request->externalref, 'tuteur@example.com');
        manager::advance((int) $request->id);
        $html = manager::readonly_status($stage, $entry);
        $this->assertStringContainsString('Alex Durand', $html);
        $this->assertStringContainsString(get_string('signvetrecipientstatus_completed', 'mod_stage'), $html);
        $this->assertStringContainsString(get_string('signvetestablishmentwaiting', 'mod_stage'), $html);
        $this->assertStringContainsString(get_string('signvetsummary_running', 'mod_stage'), $html);
        $this->assertStringNotContainsString('@example.com', $html);

        // L'étape 2 n'adresse pas de second courriel au maître de stage, et son jeton n'ouvre rien.
        $this->service->sign($request->externalref);
        manager::advance((int) $request->id);
        $this->assertNull(manager::entry_by_view_token($this->establishment_request((int) $entry->id)->viewtoken));
        $this->assertCount(1, $sink->get_messages());

        stage_delete_entries([$entry->id], $context);
        $this->assertNull(manager::entry_by_view_token($request->viewtoken));
    }

    /**
     * Un téléphone n'est transmis que s'il est confirmé comme mobile dans la convention : un mobile
     * non confirmé donne une signature par courriel seul. Une confirmation sur un numéro qui n'a
     * pas la forme d'un mobile est refusée par les formulaires.
     */
    public function test_mobile_must_be_confirmed(): void {
        [$stage, $entry] = $this->prepare(['studentphonemobile' => 0, 'tutorphone' => '07 51 22 33 44']);
        $mobiles = array_column(manager::parties($stage, $entry)['signers'], 'mobile', 'email');
        $this->assertSame('', $mobiles['etudiant@example.com']);
        $this->assertSame('', $mobiles['tuteur@example.com']);

        stage_save_convention_detail($entry->id, (object) ['tutorphonemobile' => 1]);
        $mobiles = array_column(manager::parties($stage, $entry)['signers'], 'mobile', 'email');
        $this->assertSame('+33751223344', $mobiles['tuteur@example.com']);

        $this->assertSame([], stage_validate_phone_mobile_flags([
            'studentphone' => '06 12 34 56 78', 'studentphonemobile' => 1,
            'hostphone' => '04 72 00 00 00', 'hostphonemobile' => 0,
            'tutorphone' => '+32 470 12 34 56', 'tutorphonemobile' => 1,
        ]));
        $errors = stage_validate_phone_mobile_flags([
            'hostphone' => '04 72 00 00 00', 'hostphonemobile' => 1,
            'tutorphone' => '087 123 4567', 'tutorphonemobile' => 1,
        ]);
        $this->assertSame(['hostphonemobile', 'tutorphonemobile'], array_keys($errors));

        // Indicatif choisi dans la liste : le numéro national est contrôlé et enregistré avec lui.
        $this->assertSame('+32 470 12 34 56', stage_phone_with_country('0470 12 34 56', '32'));
        $this->assertSame('+39 347 123 4567', stage_phone_with_country('347 123 4567', '39'));
        $this->assertSame('06 12 34 56 78', stage_phone_with_country('06 12 34 56 78', '33'));
        $this->assertSame('+41 79 123 45 67', stage_phone_with_country('+41 79 123 45 67', '32'));
        $this->assertSame('+32470123456', manager::normalise_mobile(stage_phone_with_country('0470 12 34 56', '32')));
        $this->assertSame([], stage_validate_phone_mobile_flags([
            'tutorphone' => '0470 12 34 56', 'tutorphonecountry' => '32', 'tutorphonemobile' => 1,
        ]));
        $this->assertSame(['tutorphonemobile'], array_keys(stage_validate_phone_mobile_flags([
            'tutorphone' => '02 123 45 67', 'tutorphonecountry' => '32', 'tutorphonemobile' => 1,
        ])));
        $this->assertSame('33', (string) array_key_first(stage_phone_country_options()));

        // Amérique du Nord : le numéro est gardé avec son indicatif, mais n'est jamais transmis.
        $this->assertArrayHasKey('1', stage_phone_country_options());
        $this->assertSame('+1 212 555 0123', stage_phone_with_country('212 555 0123', '1'));
        $this->assertSame([], stage_validate_phone_mobile_flags([
            'tutorphone' => '212 555 0123', 'tutorphonecountry' => '1', 'tutorphonemobile' => 1,
        ]));
        stage_save_convention_detail($entry->id, (object) ['tutorphone' => '+1 212 555 0123', 'tutorphonemobile' => 1]);
        $mobiles = array_column(manager::parties($stage, $entry)['signers'], 'mobile', 'email');
        $this->assertSame('', $mobiles['tuteur@example.com']);
        $target = (object) ['tutorphone' => '0470 12 34 56'];
        stage_copy_phone_mobile_flags(
            $target,
            (object) ['tutorphone' => '0470 12 34 56', 'tutorphonecountry' => '32', 'tutorphonemobile' => 1],
            0
        );
        $this->assertSame('+32 470 12 34 56', $target->tutorphone);
        $this->assertSame(1, $target->tutorphonemobile);

        // Case absente du formulaire (activité papier) : la confirmation enregistrée est gardée.
        $target = new \stdClass();
        stage_copy_phone_mobile_flags($target, (object) ['studentphonemobile' => 1], (int) $entry->id);
        $this->assertSame(1, $target->studentphonemobile);
        $this->assertSame(1, $target->tutorphonemobile);
        $this->assertSame(0, $target->hostphonemobile);
    }

    /**
     * La tâche planifiée suit les demandes sans notification du service : elle reprend les envois
     * inachevés et rapatrie les conventions signées. Les fichiers rendus en base64 sont décodés.
     */
    public function test_scheduled_task_follows_requests(): void {
        global $DB, $USER;

        [$stage, $entry, $context] = $this->prepare();
        $this->service->base64 = true;
        set_config('signvetpurge', 1, 'mod_stage');
        $request = manager::start($stage, $entry, $context, (int) $USER->id);

        $task = new \mod_stage\task\signvet_sync();
        ob_start();
        $task->execute();
        $this->assertSame(manager::STATE_SENT, $DB->get_field('stage_signvet_request', 'state', ['id' => $request->id]));

        // Une demande envoyée, lue à l'instant, n'est pas relue avant le délai prévu.
        $this->service->sign($request->externalref);
        $task->execute();
        $this->assertSame(manager::STATE_SENT, $DB->get_field('stage_signvet_request', 'state', ['id' => $request->id]));
        $DB->set_field('stage_signvet_request', 'timechecked', time() - manager::POLL_DELAY - 1, ['id' => $request->id]);
        $task->execute();
        ob_end_clean();

        $request = $DB->get_record('stage_signvet_request', ['id' => $request->id], '*', MUST_EXIST);
        $this->assertSame(manager::STATE_COMPLETED, $request->state);
        $this->assertSame('pdf', client::file_extension(manager::stored_file($request, 'signe')->get_content()));
        $this->assertTrue($this->service->transactions[$request->externalref]['responsedeleted']);
        $this->assertSame(manager::STATE_SENT, $this->establishment_request((int) $entry->id)->state);
    }

    /**
     * L'ouverture du suivi relit la demande chez Sign.vet, sans attendre le passage quotidien de la
     * tâche, mais pas plus souvent que le délai prévu entre deux consultations.
     */
    public function test_viewing_the_follow_up_reads_the_request_again(): void {
        global $DB, $USER;

        [$stage, $entry, $context] = $this->prepare();
        $request = manager::start($stage, $entry, $context, (int) $USER->id);
        manager::advance((int) $request->id);
        $this->assertSame(manager::STATE_SENT, $DB->get_field('stage_signvet_request', 'state', ['id' => $request->id]));
        $this->service->sign($request->externalref);

        // Lue à l'instant : la consultation ne déclenche pas d'appel.
        $calls = count($this->service->calls);
        manager::refresh_on_view((int) $entry->id);
        $this->assertCount($calls, $this->service->calls);
        $this->assertSame(manager::STATE_SENT, $DB->get_field('stage_signvet_request', 'state', ['id' => $request->id]));

        // Lue il y a plus longtemps, mais trop récemment pour la tâche : seule la consultation la relit.
        $DB->set_field('stage_signvet_request', 'timechecked', time() - manager::VIEW_DELAY - 1, ['id' => $request->id]);
        ob_start();
        (new \mod_stage\task\signvet_sync())->execute();
        ob_end_clean();
        $this->assertSame(manager::STATE_SENT, $DB->get_field('stage_signvet_request', 'state', ['id' => $request->id]));
        manager::refresh_on_view((int) $entry->id);
        $this->assertSame(manager::STATE_COMPLETED, $DB->get_field('stage_signvet_request', 'state', ['id' => $request->id]));
    }

    /**
     * La suppression d'un stage supprime ses demandes et ses fichiers, et annule chez le service la
     * demande encore en cours.
     */
    public function test_entry_deletion(): void {
        global $DB;

        [$stage, $entry, $context] = $this->prepare();
        $request = $this->send($stage, $entry, $context);
        stage_delete_entries([$entry->id], $context);

        $this->assertSame(0, $DB->count_records('stage_signvet_request'));
        $this->assertSame([], get_file_storage()->get_area_files(
            $context->id,
            'mod_stage',
            STAGE_SIGNVET_DOCUMENT_FILEAREA,
            $entry->id,
            'id',
            false
        ));
        $this->runAdhocTasks(\mod_stage\task\signvet_cancel_remote::class);
        $this->assertSame('CANCELLED', $this->service->transactions[$request->externalref]['status']);
    }

    /**
     * Relance d'un signataire : une fois par 24 heures au plus.
     */
    public function test_relaunch_is_rate_limited(): void {
        global $DB;

        [$stage, $entry, $context] = $this->prepare();
        $request = $this->send($stage, $entry, $context);
        $recipient = manager::recipients($request)[0];

        manager::relaunch($request, $recipient['ref']);
        $this->assertSame(1, $this->service->transactions[$request->externalref]['recipients'][$recipient['ref']]['relaunches']);
        $this->expectException(\moodle_exception::class);
        manager::relaunch($DB->get_record('stage_signvet_request', ['id' => $request->id]), $recipient['ref']);
    }

    /**
     * L'option ne s'applique qu'aux activités qui l'ont choisie, sur un site où elle est paramétrée.
     */
    public function test_option_is_opt_in(): void {
        global $DB, $USER;

        [$stage, $entry, $context] = $this->prepare();
        $this->assertTrue(manager::is_enabled_for($stage));
        $paper = clone $stage;
        $paper->conventionsignmode = STAGE_CONVENTION_SIGNMODE_PAPER;
        $this->assertFalse(manager::is_enabled_for($paper));
        set_config('signvettoken', '', 'mod_stage');
        $this->assertFalse(manager::is_enabled_for($stage));
        $this->expectException(\moodle_exception::class);
        manager::start($stage, $entry, $context, (int) $USER->id);
    }

    /**
     * Mise en forme des données transmises : téléphone au format international, découpage du nom,
     * corps de l'envoi du document, contenu des fichiers rendus.
     */
    public function test_formatting(): void {
        // Mobiles reconnus : français (métropole et outre-mer), étrangers avec indicatif.
        $this->assertSame('+33612345678', manager::normalise_mobile('06 12.34-56 78'));
        $this->assertSame('+33752345678', manager::normalise_mobile('+33 (0)7 52 34 56 78'));
        $this->assertSame('+262692123456', manager::normalise_mobile('0692 12 34 56'));
        $this->assertSame('+596696123456', manager::normalise_mobile('06 96 12 34 56'));
        $this->assertSame('+41791234567', manager::normalise_mobile('0041 79 123 45 67'));
        $this->assertSame('+32470123456', manager::normalise_mobile('+32 470 12 34 56'));
        $this->assertSame('+353871234567', manager::normalise_mobile('+353 87 123 4567'));
        // Pas de SMS : ligne fixe, numéro étranger sans indicatif, pays inconnu, saisie illisible.
        $this->assertSame('+41731234567', manager::normalise_mobile('+41 73 123 45 67'));
        $this->assertSame('+262709212345', manager::normalise_mobile('07 09 21 23 45'));
        // Tranches non attribuées aux mobiles, Amérique du Nord (mobiles et fixes indistincts).
        $this->assertSame('', manager::normalise_mobile('07 12 34 56 78'));
        $this->assertSame('', manager::normalise_mobile('+1 212 555 0123'));
        $this->assertSame('', manager::normalise_mobile('04 72 00 00 00'));
        $this->assertSame('', manager::normalise_mobile('+33 4 72 00 00 00'));
        $this->assertSame('', manager::normalise_mobile('+32 (2) 555 12 34'));
        $this->assertSame('', manager::normalise_mobile('087 123 4567'));
        $this->assertSame('', manager::normalise_mobile('+998 90 123 45 67'));
        $this->assertSame('', manager::normalise_mobile('poste 12'));
        $this->assertSame('', manager::normalise_mobile(''));

        $this->assertSame(['Alex', 'Durand Petit'], manager::split_name('  Alex  Durand Petit '));
        $this->assertSame(['-', 'Clinique'], manager::split_name('Clinique'));
        $this->assertSame(['', ''], manager::split_name('-'));

        [$body, $contenttype] = client::multipart_document('convention "1".pdf', '%PDF-1.4 contenu');
        $this->assertMatchesRegularExpression('#^multipart/form-data; boundary=(\S+)$#', $contenttype);
        $boundary = substr($contenttype, strlen('multipart/form-data; boundary='));
        $this->assertStringContainsString(
            "name=\"meta-data\"\r\nContent-Type: application/json\r\n\r\n"
                . '{"filename":"convention 1.pdf","documentType":"DOCUMENT"}',
            $body
        );
        $this->assertStringContainsString("Content-Type: application/pdf\r\n\r\n%PDF-1.4 contenu\r\n--$boundary--", $body);

        $this->assertSame('%PDF-1.4 x', client::binary('%PDF-1.4 x'));
        $this->assertSame('%PDF-1.4 x', client::binary(base64_encode('%PDF-1.4 x')));
        $this->assertSame('%PDF-1.4 x', client::binary('"' . base64_encode('%PDF-1.4 x') . '"'));
        $this->assertSame('texte', client::binary('texte'));
        $this->assertSame('zip', client::file_extension("PK\x03\x04..."));
    }
}
