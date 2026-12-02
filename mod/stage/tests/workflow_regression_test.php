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

defined('MOODLE_INTERNAL') || die();

global $CFG;
require_once($CFG->dirroot . '/mod/stage/locallib.php');

/**
 * Régressions des invitations, questionnaires et dérogations DEVE.
 *
 * @package    mod_stage
 * @copyright  2026 Sébastien Lefebvre
 * @license    http://www.gnu.org/copyleft/gpl.html GNU GPL v3 or later
 * @covers     ::stage_maybe_request_tutor_evaluation
 * @covers     ::stage_get_entries_needing_tutor_request
 * @covers     ::stage_resend_tutor_evaluation_request
 * @covers     ::stage_validate_answers
 * @covers     ::stage_apply_deve_validation
 * @covers     ::stage_tutor_invitation_statuses
 * @covers     ::stage_tutor_invitation_convention_statuses
 * @covers     \mod_stage\task\send_tutor_evaluation_requests
 */
final class workflow_regression_test extends \advanced_testcase {
    /**
     * Prépare une saisie dont l'évaluation du maître de stage est activée.
     *
     * @return array Activité, module et saisie.
     */
    private function prepare(): array {
        $this->resetAfterTest();
        $course = $this->getDataGenerator()->create_course();
        $stage = $this->getDataGenerator()->create_module('stage', [
            'course' => $course, 'tutorevaluationenabled' => 1,
        ]);
        $cm = get_coursemodule_from_instance('stage', $stage->id);
        $student = $this->getDataGenerator()->create_user();
        // Inscrit : la tâche planifiée ne sollicite pas le maître de stage d'un étudiant désinscrit.
        $this->getDataGenerator()->enrol_user($student->id, $course->id, 'student');
        $generator = $this->getDataGenerator()->get_plugin_generator('mod_stage');
        $theme = $generator->create_theme($stage, ['tutorevaluationenabled' => 1]);
        // Convention signée : c'est elle qui fait du stage un stage engagé, que le maître de
        // stage peut évaluer (voir stage_tutor_invitation_convention_statuses()).
        $entry = $generator->create_entry($stage, $student->id, $theme, [
            'datestart' => time() - DAYSECS, 'dateend' => time() + DAYSECS,
            'conventionstatus' => STAGE_CONVENTION_SIGNED,
        ]);
        stage_save_convention_detail($entry->id, (object) [
            'tutorname' => 'Tutor Test', 'tutoremail' => 'tutor@example.com',
        ]);
        return [$stage, $cm, $entry];
    }

    /**
     * Un lien consulté par la DEVE ne supprime pas l'invitation automatique.
     */
    public function test_viewing_link_does_not_suppress_invitation(): void {
        [$stage, $cm, $entry] = $this->prepare();
        stage_get_tutor_eval_url($stage, $entry);
        $token = $entry->tutortoken;
        $this->assertArrayHasKey($entry->id, stage_get_entries_needing_tutor_request());
        $sink = $this->redirectEmails();
        $this->assertTrue(stage_maybe_request_tutor_evaluation($stage, $cm, $entry));
        $this->assertSame($token, $entry->tutortoken);
        $this->assertFalse(stage_maybe_request_tutor_evaluation($stage, $cm, $entry));
        $this->assertCount(1, $sink->get_messages());
        $this->assertArrayNotHasKey($entry->id, stage_get_entries_needing_tutor_request());
        $sink->close();
    }

    /**
     * Un échec laisse la saisie éligible, et une relance échouée ne rapporte pas de succès.
     */
    public function test_failed_dispatch_can_be_retried(): void {
        global $DB;
        [$stage, $cm, $entry] = $this->prepare();
        $studentid = $entry->userid;
        $entry->userid = 0;
        $DB->set_field('stage_entry', 'userid', 0, ['id' => $entry->id]);
        $this->assertFalse(stage_maybe_request_tutor_evaluation($stage, $cm, $entry));
        $this->assertFalse(stage_resend_tutor_evaluation_request($stage, $cm, $entry));
        $this->assertEquals(0, $DB->get_field('stage_entry', 'tutorrequesttime', ['id' => $entry->id]));
        $this->assertArrayHasKey($entry->id, stage_get_entries_needing_tutor_request());
        $token = $entry->tutortoken;
        $entry->userid = $studentid;
        $DB->set_field('stage_entry', 'userid', $studentid, ['id' => $entry->id]);
        $sink = $this->redirectEmails();
        $this->assertTrue(stage_maybe_request_tutor_evaluation($stage, $cm, $entry));
        $this->assertSame($token, $entry->tutortoken);
        $this->assertCount(1, $sink->get_messages());
        $sink->close();
    }

    /**
     * Un refus d'email_to_user ne marque pas l'invitation comme envoyée.
     */
    public function test_email_failure_is_reported_and_retried(): void {
        global $DB;
        [$stage, $cm, $entry] = $this->prepare();
        stage_save_convention_detail($entry->id, (object) ['tutoremail' => 'not-an-email']);
        $sink = $this->redirectEmails();
        $this->assertFalse(stage_maybe_request_tutor_evaluation($stage, $cm, $entry));
        $this->assertDebuggingCalled();
        $this->assertFalse(stage_resend_tutor_evaluation_request($stage, $cm, $entry));
        $this->assertDebuggingCalled();
        $this->assertEquals(0, $DB->get_field('stage_entry', 'tutorrequesttime', ['id' => $entry->id]));
        $this->assertCount(0, $sink->get_messages());
        stage_save_convention_detail($entry->id, (object) ['tutoremail' => 'tutor@example.com']);
        $this->assertTrue(stage_maybe_request_tutor_evaluation($stage, $cm, $entry));
        $this->assertCount(1, $sink->get_messages());
        $sink->close();
    }

    /**
     * La tâche planifiée écarte sans tentative une adresse invalide, qui ne doit ni bloquer les
     * invitations suivantes ni être retentée, et invite les autres maîtres de stage.
     */
    public function test_task_skips_invalid_address_and_invites_others(): void {
        global $DB;
        [$stage, $cm, $entry] = $this->prepare();
        // Un second stage, plus ancien (donc en tête de liste), dont l'adresse est invalide.
        $student = $this->getDataGenerator()->create_user();
        $generator = $this->getDataGenerator()->get_plugin_generator('mod_stage');
        $invalid = $generator->create_entry($stage, $student->id, $entry->themeid, [
            'datestart' => time() - 3 * DAYSECS, 'dateend' => time() + DAYSECS,
            'conventionstatus' => STAGE_CONVENTION_SIGNED,
        ]);
        stage_save_convention_detail($invalid->id, (object) ['tutorname' => 'Autre', 'tutoremail' => 'pas-une-adresse']);

        $sink = $this->redirectEmails();
        ob_start();
        (new \mod_stage\task\send_tutor_evaluation_requests())->execute();
        $output = ob_get_clean();

        $this->assertCount(1, $sink->get_messages());
        $this->assertSame('tutor@example.com', $sink->get_messages()[0]->to);
        $this->assertNotEquals(0, $DB->get_field('stage_entry', 'tutorrequesttime', ['id' => $entry->id]));
        $this->assertEquals(0, $DB->get_field('stage_entry', 'tutorrequesttime', ['id' => $invalid->id]));
        $this->assertNotEquals(0, $DB->get_field('stage_entry', 'tutorrequestfailtime', ['id' => $invalid->id]));
        $this->assertArrayNotHasKey($invalid->id, stage_get_entries_needing_tutor_request());
        $this->assertStringContainsString('1 adresse(s) invalide(s)', $output);
        $sink->close();
    }

    /**
     * Un envoi automatique refusé n'est pas retenté par la tâche planifiée ; la relance manuelle
     * de la DEVE reste possible et efface l'échec.
     */
    public function test_failed_automatic_invitation_is_only_resent_manually(): void {
        global $DB;
        [$stage, $cm, $entry] = $this->prepare();
        // Étudiant introuvable : l'invitation ne peut pas être composée, l'envoi échoue.
        $studentid = $entry->userid;
        $DB->set_field('stage_entry', 'userid', 0, ['id' => $entry->id]);

        $sink = $this->redirectEmails();
        ob_start();
        (new \mod_stage\task\send_tutor_evaluation_requests())->execute();
        $DB->set_field('stage_entry', 'userid', $studentid, ['id' => $entry->id]);
        (new \mod_stage\task\send_tutor_evaluation_requests())->execute();
        ob_end_clean();

        $this->assertCount(0, $sink->get_messages());
        $this->assertNotEquals(0, $DB->get_field('stage_entry', 'tutorrequestfailtime', ['id' => $entry->id]));
        $this->assertArrayNotHasKey($entry->id, stage_get_entries_needing_tutor_request());

        $entry = $DB->get_record('stage_entry', ['id' => $entry->id]);
        $this->assertTrue(stage_resend_tutor_evaluation_request($stage, $cm, $entry));
        $this->assertCount(1, $sink->get_messages());
        $this->assertEquals(0, $DB->get_field('stage_entry', 'tutorrequestfailtime', ['id' => $entry->id]));
        $sink->close();
    }

    /**
     * Un stage terminé depuis plus de STAGE_TUTOR_REQUEST_MAX_DAYS_AFTER_END jours n'est plus
     * proposé à l'invitation automatique : activer l'évaluation sur une promotion qui a un
     * historique ne doit pas inviter les maîtres de stage de stages anciens.
     */
    public function test_old_internship_is_not_invited(): void {
        global $DB;
        [$stage, $cm, $entry] = $this->prepare();
        $end = time() - (STAGE_TUTOR_REQUEST_MAX_DAYS_AFTER_END + 1) * DAYSECS;
        $DB->update_record('stage_entry', (object) ['id' => $entry->id, 'datestart' => $end - 10 * DAYSECS, 'dateend' => $end]);
        $this->assertArrayNotHasKey($entry->id, stage_get_entries_needing_tutor_request());

        $recentend = time() - (STAGE_TUTOR_REQUEST_MAX_DAYS_AFTER_END - 1) * DAYSECS;
        $DB->set_field('stage_entry', 'dateend', $recentend, ['id' => $entry->id]);
        $this->assertArrayHasKey($entry->id, stage_get_entries_needing_tutor_request());
    }

    /**
     * Une évaluation déjà soumise sans invitation (ou restaurée) ne déclenche pas d'envoi.
     */
    public function test_completed_evaluation_is_not_invited(): void {
        global $DB;
        [$stage, $cm, $entry] = $this->prepare();
        $entry->tutortime = time();
        $DB->set_field('stage_entry', 'tutortime', $entry->tutortime, ['id' => $entry->id]);
        $this->assertFalse(stage_maybe_request_tutor_evaluation($stage, $cm, $entry));
        $this->assertArrayNotHasKey($entry->id, stage_get_entries_needing_tutor_request());
    }

    /**
     * Régression : l'invitation partait dès la date de début, quel que soit l'état de la
     * convention ou du stage. Elle est désormais réservée aux stages engagés (convention signée,
     * sur StageVet ou dispensée) et encore en attente de l'avis du maître de stage.
     */
    public function test_invitation_requires_engaged_internship_awaiting_tutor(): void {
        global $DB;
        [$stage, $cm, $entry] = $this->prepare();
        $sink = $this->redirectEmails();
        $cases = [
            'convention seulement demandée' => ['conventionstatus' => STAGE_CONVENTION_REQUESTED],
            'convention refusée' => ['conventionstatus' => STAGE_CONVENTION_REJECTED],
            'convention en attente du référent' => ['conventionstatus' => STAGE_CONVENTION_TEACHERPENDING],
            'évaluation contournée' => ['tutorbypassed' => 1],
            'stage validé' => ['status' => STAGE_STATUS_VALIDE_DEVE],
            'stage non validé' => ['status' => STAGE_STATUS_NON_VALIDE],
            'stage évalué par l\'enseignant' => ['status' => STAGE_STATUS_EVAL_ENSEIGNANT],
        ];
        foreach ($cases as $label => $fields) {
            $copy = clone $entry;
            foreach ($fields as $field => $value) {
                $copy->$field = $value;
                $DB->set_field('stage_entry', $field, $value, ['id' => $entry->id]);
            }
            $this->assertArrayNotHasKey($entry->id, stage_get_entries_needing_tutor_request(), $label);
            $this->assertFalse(stage_maybe_request_tutor_evaluation($stage, $cm, $copy), $label);
            $DB->update_record('stage_entry', $entry);
        }
        $this->assertCount(0, $sink->get_messages());

        foreach ([STAGE_CONVENTION_STAGEVET, STAGE_CONVENTION_EXEMPT] as $conventionstatus) {
            $DB->set_field('stage_entry', 'conventionstatus', $conventionstatus, ['id' => $entry->id]);
            $this->assertArrayHasKey($entry->id, stage_get_entries_needing_tutor_request());
        }
        $DB->set_field('stage_entry', 'status', STAGE_STATUS_EVAL_ETUDIANT, ['id' => $entry->id]);
        $this->assertArrayHasKey($entry->id, stage_get_entries_needing_tutor_request());

        // Activité dans la corbeille : plus d'invitation.
        $DB->set_field('course_modules', 'deletioninprogress', 1, ['id' => $cm->id]);
        $this->assertArrayNotHasKey($entry->id, stage_get_entries_needing_tutor_request());
        $sink->close();
    }

    /**
     * La DEVE garde le droit de valider sans enseignant, maître de stage ou dispense.
     */
    public function test_deve_can_validate_without_either_evaluator(): void {
        global $DB;
        [$stage, $cm, $entry] = $this->prepare();
        $deve = $this->getDataGenerator()->create_user();
        stage_apply_deve_validation($entry, $deve->id, 7);
        $saved = $DB->get_record('stage_entry', ['id' => $entry->id]);
        $this->assertEquals(STAGE_STATUS_VALIDE_DEVE, $saved->status);
        $this->assertEquals(7, $saved->retainedduration);
        $this->assertEmpty($saved->teachertime);
        $this->assertEmpty($saved->tutortime);
        $this->assertEmpty($saved->tutorbypassed);
    }

    /**
     * Une ancienne page ouverte ne permet pas de valider un stage annulé entretemps.
     */
    public function test_stale_entry_cannot_validate_cancelled_internship(): void {
        global $DB;
        [$stage, $cm, $entry] = $this->prepare();
        $DB->set_field('stage_entry', 'status', STAGE_STATUS_ANNULE, ['id' => $entry->id]);
        $this->expectException(\moodle_exception::class);
        $this->expectExceptionMessage(get_string('errorvalidatecancelled', 'mod_stage'));
        stage_apply_deve_validation($entry, 2, 7);
    }

    /**
     * Les champs absents d'une requête POST ne sont pas des réponses valides.
     */
    public function test_required_answer_cannot_be_omitted(): void {
        $question = (object) ['id' => 1, 'name' => 'Bilan', 'required' => 1, 'qtype' => 'text'];
        $this->expectException(\moodle_exception::class);
        stage_validate_answers([$question], []);
    }

    /**
     * Les valeurs de QCM sont vérifiées dans la langue du formulaire.
     */
    public function test_translated_choices_are_validated(): void {
        $question = (object) [
            'id' => 1, 'name' => 'Bilan', 'required' => 1, 'qtype' => 'choice',
            'options' => "Oui\nNon", 'optionsen' => "Yes\nNo",
        ];
        stage_validate_answers([$question], [1 => 'Yes'], 'en');
        $this->expectException(\moodle_exception::class);
        stage_validate_answers([$question], [1 => 'Forged answer'], 'en');
    }
}
