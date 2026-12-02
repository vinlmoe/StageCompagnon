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

use mod_stage\form\convention_review_form;
use mod_stage\local\signvet\manager;

defined('MOODLE_INTERNAL') || die();

global $CFG;
require_once($CFG->dirroot . '/mod/stage/lib.php');
require_once($CFG->dirroot . '/mod/stage/locallib.php');
require_once($CFG->libdir . '/pdflib.php');
require_once($CFG->dirroot . '/mod/stage/classes/form/convention_review_form.php');
require_once($CFG->dirroot . '/mod/stage/tests/fixtures/fake_signvet_client.php');

/**
 * Ergonomie du circuit des conventions : choix explicite du circuit de signature à la validation,
 * rappel d'avant stage qui dit à l'étudiant ce qui est attendu et relance les signataires, motif
 * de refus et signature en cours visibles dans la liste de l'étudiant, barre de navigation.
 *
 * @package    mod_stage
 * @copyright  2026 Sébastien Lefebvre
 * @license    http://www.gnu.org/copyleft/gpl.html GNU GPL v3 or later
 * @covers     ::stage_convention_reminder_situation
 * @covers     ::stage_notify_student_convention_reminder
 * @covers     ::stage_notify_student_signer_relaunched
 * @covers     ::stage_print_student_dashboard
 * @covers     ::stage_render_navlinks
 * @covers     \mod_stage\form\convention_review_form
 * @covers     \mod_stage\local\signvet\manager
 * @covers     \mod_stage\task\send_convention_reminders
 */
final class circuit_ergonomics_test extends \advanced_testcase {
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
     * Activité, étudiant inscrit et stage qui commence dans trois jours.
     *
     * @param bool $signvet Activité qui signe par Sign.vet.
     * @return array Activité, saisie, contexte, étudiant.
     */
    private function prepare(bool $signvet = false): array {
        global $DB;

        $this->resetAfterTest();
        $this->setAdminUser();
        $generator = $this->getDataGenerator();
        $course = $generator->create_course();
        $stage = $generator->create_module('stage', ['course' => $course]);
        $context = \context_module::instance($stage->cmid);
        if ($signvet) {
            set_config('signvetenabled', 1, 'mod_stage');
            set_config('signvetshortcut', 'essai', 'mod_stage');
            set_config('signvettoken', 'jeton', 'mod_stage');
            $this->service = new fake_signvet_client();
            manager::set_client($this->service);
            $DB->update_record('stage', (object) [
                'id' => $stage->id,
                'conventionsignmode' => STAGE_CONVENTION_SIGNMODE_SIGNVET,
                'establishmentsignatory' => 'Dominique Martin',
                'establishmentsignatoryemail' => 'deve@example.com',
            ]);
        }
        $stage = $DB->get_record('stage', ['id' => $stage->id], '*', MUST_EXIST);
        $stage->cmid = $context->instanceid;

        $student = $generator->create_user(['email' => 'etudiant@example.com']);
        $generator->enrol_user($student->id, $course->id, 'student');
        $teacher = $generator->create_user(['email' => 'referent@example.com']);
        $plugingenerator = $generator->get_plugin_generator('mod_stage');
        $start = time() + 3 * DAYSECS;
        $entry = $plugingenerator->create_entry(
            $stage,
            $student->id,
            $plugingenerator->create_theme($stage),
            ['datestart' => $start, 'dateend' => $start + 5 * DAYSECS]
        );
        $plugingenerator->assign_teacher($stage, $student->id, $teacher->id);

        if ($signvet) {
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
                'tutorname' => 'Alex Durand',
                'tutoremail' => 'tuteur@example.com',
                'hostrepresentative' => 'Claude Petit',
                'hostemail' => 'clinique@example.com',
            ]);
            $DB->update_record('stage_entry', (object) [
                'id' => $entry->id, 'conventiontemplateid' => $template->id, 'conventionstatus' => STAGE_CONVENTION_EDITED,
            ]);
        }
        $entry = $DB->get_record('stage_entry', ['id' => $entry->id], '*', MUST_EXIST);
        return [$stage, $entry, $context, $student];
    }

    /**
     * Noms des éléments du groupe de boutons d'un formulaire de validation DEVE.
     *
     * @param bool $signvet Activité qui signe par Sign.vet.
     * @return array Noms des boutons, et présence de la case du cadre de signatures.
     */
    private function review_form_controls(bool $signvet): array {
        $form = new class (null, [
            'referentteachers' => [], 'periods' => [], 'withsignatureoption' => true, 'signvet' => $signvet,
        ]) extends convention_review_form {
            /**
             * Donne accès au formulaire interne.
             *
             * @return \MoodleQuickForm
             */
            public function mform(): \MoodleQuickForm {
                return $this->_form;
            }
        };
        $buttons = array_map(fn($element) => $element->getName(), $form->mform()->getElement('buttonar')->getElements());
        return [$buttons, $form->mform()->elementExists('withsignatures')];
    }

    /**
     * Activité Sign.vet : deux boutons de validation, l'un pour la signature électronique, l'autre
     * pour le papier, et plus de case dont l'état décoché déclenchait l'envoi. Activité papier :
     * une validation et la case du cadre de signatures, comme avant.
     */
    public function test_review_form_makes_the_signature_circuit_explicit(): void {
        $this->resetAfterTest();
        $this->setAdminUser();

        [$buttons, $checkbox] = $this->review_form_controls(true);
        $this->assertContains('validateconvention', $buttons);
        $this->assertContains('validateconventionpaper', $buttons);
        $this->assertFalse($checkbox);

        [$buttons, $checkbox] = $this->review_form_controls(false);
        $this->assertContains('validateconvention', $buttons);
        $this->assertNotContains('validateconventionpaper', $buttons);
        $this->assertTrue($checkbox);
    }

    /**
     * Le rappel d'avant stage dit ce que la convention attend, statut par statut, au lieu de
     * demander à l'étudiant de « régulariser » ce qui ne dépend pas de lui.
     */
    public function test_reminder_says_what_the_convention_awaits(): void {
        global $DB;

        [$stage, $entry, , $student] = $this->prepare();
        $cases = [
            STAGE_CONVENTION_NONE => 'none',
            STAGE_CONVENTION_REJECTED => 'rejected',
            STAGE_CONVENTION_TEACHERPENDING => 'teacherpending',
            STAGE_CONVENTION_REQUESTED => 'requested',
            STAGE_CONVENTION_EDITED => 'edited',
        ];
        foreach ($cases as $status => $key) {
            $entry->conventionstatus = $status;
            $this->assertSame(
                get_string('conventionremindersituation_' . $key, 'mod_stage'),
                stage_convention_reminder_situation($entry)
            );
        }

        // Le courriel envoyé porte cette phrase.
        $DB->set_field('stage_entry', 'conventionstatus', STAGE_CONVENTION_REQUESTED, ['id' => $entry->id]);
        $sink = $this->redirectEmails();
        ob_start();
        (new \mod_stage\task\send_convention_reminders())->execute();
        ob_end_clean();
        $messages = $sink->get_messages();
        $sink->close();
        $this->assertCount(1, $messages);
        $this->assertSame($student->email, $messages[0]->to);
        $body = quoted_printable_decode($messages[0]->body);
        $this->assertStringContainsString(
            get_string('conventionremindersituation_requested', 'mod_stage'),
            preg_replace('/\s+/', ' ', $body)
        );
    }

    /**
     * Convention en signature électronique à l'approche du stage : le rappel nomme les signataires
     * en retard, et la tâche les relance chez Sign.vet. Celui qui a signé n'est pas relancé.
     */
    public function test_reminder_relaunches_the_signers_who_have_not_signed(): void {
        global $DB, $USER;

        [$stage, $entry, $context] = $this->prepare(true);
        // L'envoi prévient le maître de stage par courriel : rien ne part pour de bon.
        $sink = $this->redirectEmails();
        $request = manager::start($stage, $entry, $context, (int) $USER->id);
        manager::advance((int) $request->id);
        $sink->clear();
        $request = $DB->get_record('stage_signvet_request', ['id' => $request->id], '*', MUST_EXIST);
        $this->assertSame(manager::STATE_SENT, $request->state);

        // L'étudiant a signé ; la demande, relue, le sait.
        $this->service->sign($request->externalref, 'etudiant@example.com');
        $DB->set_field('stage_signvet_request', 'timechecked', 0, ['id' => $request->id]);
        manager::advance((int) $request->id);

        $this->assertSame(
            implode(', ', [
                get_string('signvetrole_tutor', 'mod_stage'),
                get_string('signvetrole_host', 'mod_stage'),
                get_string('signvetrole_referent', 'mod_stage'),
            ]),
            manager::pending_signers_label((int) $entry->id)
        );

        // Demande envoyée à l'instant : personne n'est relancé.
        $this->assertSame(0, manager::relaunch_pending((int) $entry->id));

        // Envoyée depuis plus de 24 heures : le rappel relance les trois signataires en retard.
        $DB->set_field('stage_signvet_request', 'timesent', time() - 2 * DAYSECS, ['id' => $request->id]);
        ob_start();
        (new \mod_stage\task\send_convention_reminders())->execute();
        ob_end_clean();
        $messages = $sink->get_messages();
        $sink->close();

        $this->assertCount(1, $messages);
        $body = preg_replace('/\s+/', ' ', quoted_printable_decode($messages[0]->body));
        $this->assertStringContainsString(
            get_string('signvetrole_tutor', 'mod_stage'),
            $body
        );
        $relaunches = [];
        foreach ($this->service->transactions[$request->externalref]['recipients'] as $recipient) {
            $relaunches[$recipient['email']] = $recipient['relaunches'] ?? 0;
        }
        $this->assertSame(0, $relaunches['etudiant@example.com']);
        $this->assertSame(1, $relaunches['tuteur@example.com']);
        $this->assertSame(1, $relaunches['clinique@example.com']);
        $this->assertSame(1, $relaunches['referent@example.com']);

        // Une seconde passe ne relance plus : chaque signataire l'a été dans les 24 heures.
        $this->assertSame(0, manager::relaunch_pending((int) $entry->id));
    }

    /**
     * Relance d'un signataire par la scolarité : l'étudiant, responsable de sa convention, en est
     * prévenu par courriel, sauf si c'est lui qui est relancé.
     */
    public function test_student_is_told_when_a_signer_is_relaunched(): void {
        global $USER;

        [$stage, $entry, $context, $student] = $this->prepare(true);
        $cm = get_coursemodule_from_instance('stage', $stage->id, 0, false, MUST_EXIST);
        $sink = $this->redirectEmails();
        $request = manager::start($stage, $entry, $context, (int) $USER->id);
        manager::advance((int) $request->id);
        $sink->clear();

        $byrole = [];
        foreach (manager::recipients(manager::active_request((int) $entry->id)) as $recipient) {
            $byrole[$recipient['roles'][0]] = $recipient;
        }
        $this->assertTrue(stage_notify_student_signer_relaunched($stage, $cm, $entry, $byrole['tutor']));
        $this->assertFalse(stage_notify_student_signer_relaunched($stage, $cm, $entry, $byrole['student']));
        $messages = $sink->get_messages();
        $sink->close();

        $this->assertCount(1, $messages);
        $this->assertSame($student->email, $messages[0]->to);
        $this->assertStringContainsString(
            get_string('signvetrole_tutor', 'mod_stage'),
            preg_replace('/\\s+/', ' ', quoted_printable_decode($messages[0]->body))
        );
        $this->assertArrayHasKey('signerrelaunched', stage_get_email_definitions());
    }

    /**
     * Liste des stages de l'étudiant : une demande refusée affiche son motif et l'action
     * « Corriger la demande » ; une convention en signature électronique porte son étiquette.
     */
    public function test_student_list_shows_reject_reason_and_signing_badge(): void {
        global $DB, $PAGE, $USER;

        [$stage, $entry, $context, $student] = $this->prepare(true);
        $cm = get_coursemodule_from_instance('stage', $stage->id, 0, false, MUST_EXIST);
        $PAGE->set_url('/mod/stage/view.php', ['id' => $cm->id]);

        $sink = $this->redirectEmails();
        $request = manager::start($stage, $entry, $context, (int) $USER->id);
        manager::advance((int) $request->id);
        $sink->close();
        $this->setUser($student);
        ob_start();
        stage_print_student_dashboard($stage, $student->id, $cm, true, false);
        $html = ob_get_clean();
        $this->assertStringContainsString(get_string('signvetbadge', 'mod_stage'), $html);
        $this->assertStringNotContainsString(get_string('conventionfixrequest', 'mod_stage'), $html);

        $this->setAdminUser();
        manager::cancel((int) $request->id);
        manager::advance((int) $request->id);
        $DB->update_record('stage_entry', (object) [
            'id' => $entry->id, 'conventionstatus' => STAGE_CONVENTION_REJECTED,
            'conventionrejectcomment' => 'Dates incohérentes',
        ]);
        $this->setUser($student);
        ob_start();
        stage_print_student_dashboard($stage, $student->id, $cm, true, false);
        $html = ob_get_clean();
        $this->assertStringContainsString(get_string('conventionrejectreason', 'mod_stage', 'Dates incohérentes'), $html);
        $this->assertStringContainsString(get_string('conventionfixrequest', 'mod_stage'), $html);
        $this->assertStringNotContainsString(get_string('signvetbadge', 'mod_stage'), $html);
    }

    /**
     * Barre de navigation de la DEVE : ce qui l'attend vient en premier.
     */
    public function test_pending_actions_lead_the_navigation(): void {
        [$stage, , $context] = $this->prepare();
        $cm = get_coursemodule_from_instance('stage', $stage->id, 0, false, MUST_EXIST);

        $html = stage_render_navlinks($cm, $context);
        $actions = strpos($html, 'deve_actions.php');
        $this->assertNotFalse($actions);
        $this->assertLessThan(strpos($html, 'register.php'), $actions);
        $this->assertLessThan(strpos($html, 'conventions.php'), $actions);
    }
}
