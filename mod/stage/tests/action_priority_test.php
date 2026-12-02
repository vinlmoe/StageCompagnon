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
 * Tests du classement des actions à mener par priorité et de l'alerte des conventions non signées
 * à moins d'une semaine du stage (deve_actions.php, dashboard.php, page de synthèse).
 *
 * @package    mod_stage
 * @copyright  2026 Sébastien Lefebvre
 * @license    http://www.gnu.org/copyleft/gpl.html GNU GPL v3 or later
 * @covers     ::stage_entry_has_convention_alert
 * @covers     ::stage_entry_action_priority
 * @covers     ::stage_compare_action_entries
 * @covers     ::stage_get_convention_alert_entries
 * @covers     ::stage_get_deve_entry_actions
 * @covers     ::stage_get_entry_pending_actions
 */
final class action_priority_test extends \advanced_testcase {
    /** @var \stdClass Activité. */
    private $stage;

    /** @var \stdClass Thématique. */
    private $theme;

    /** @var \mod_stage_generator Générateur du module. */
    private $generator;

    /**
     * Prépare une activité et une thématique.
     */
    protected function setUp(): void {
        parent::setUp();
        $this->resetAfterTest();
        $course = $this->getDataGenerator()->create_course();
        $this->stage = $this->getDataGenerator()->create_module('stage', ['course' => $course]);
        $this->generator = $this->getDataGenerator()->get_plugin_generator('mod_stage');
        $this->theme = $this->generator->create_theme($this->stage);
    }

    /**
     * Crée un stage pour un nouvel étudiant, commençant dans $startdays jours (négatif : déjà
     * commencé) et durant $length jours, puis force les champs donnés.
     *
     * @param int $startdays
     * @param array $fields
     * @param int $length
     * @return \stdClass La saisie, relue en base.
     */
    private function entry(int $startdays, array $fields = [], int $length = 14): \stdClass {
        global $DB;

        $student = $this->getDataGenerator()->create_user();
        $entry = $this->generator->create_entry($this->stage, $student->id, $this->theme);
        $start = usergetmidnight(time()) + $startdays * DAYSECS;
        $fields += ['datestart' => $start, 'dateend' => $start + $length * DAYSECS];
        foreach ($fields as $field => $value) {
            $DB->set_field('stage_entry', $field, $value, ['id' => $entry->id]);
        }
        return $DB->get_record('stage_entry', ['id' => $entry->id], '*', MUST_EXIST);
    }

    /**
     * L'alerte vise les stages encore dans le circuit qui commencent dans 7 jours au plus, ou ont
     * commencé sans être terminés, sans convention signée ni dispensée.
     */
    public function test_convention_alert(): void {
        $this->assertTrue(stage_entry_has_convention_alert($this->entry(3)));
        $this->assertTrue(stage_entry_has_convention_alert($this->entry(0)));
        $this->assertTrue(stage_entry_has_convention_alert($this->entry(STAGE_CONVENTION_ALERT_DAYS)));
        $this->assertTrue(stage_entry_has_convention_alert($this->entry(-2)));
        $this->assertTrue(stage_entry_has_convention_alert(
            $this->entry(5, ['conventionstatus' => STAGE_CONVENTION_EDITED])
        ));

        // Trop loin, terminé, convention signée, dispensée ou signée sur StageVet, stage annulé ou validé.
        $this->assertFalse(stage_entry_has_convention_alert($this->entry(STAGE_CONVENTION_ALERT_DAYS + 1)));
        $this->assertFalse(stage_entry_has_convention_alert($this->entry(-20)));
        $this->assertFalse(stage_entry_has_convention_alert($this->entry(3, ['conventionstatus' => STAGE_CONVENTION_SIGNED])));
        $this->assertFalse(stage_entry_has_convention_alert($this->entry(3, ['conventionstatus' => STAGE_CONVENTION_EXEMPT])));
        $this->assertFalse(stage_entry_has_convention_alert($this->entry(3, ['conventionstatus' => STAGE_CONVENTION_STAGEVET])));
        $this->assertFalse(stage_entry_has_convention_alert($this->entry(3, ['status' => STAGE_STATUS_ANNULE])));
        $this->assertFalse(stage_entry_has_convention_alert($this->entry(3, ['status' => STAGE_STATUS_VALIDE_DEVE])));
        $this->assertFalse(stage_entry_has_convention_alert($this->entry(3, ['datestart' => 0])));
        // Sans date de fin : signalé avant son début seulement, jamais une fois commencé ou passé.
        $this->assertTrue(stage_entry_has_convention_alert($this->entry(3, ['dateend' => 0])));
        $this->assertFalse(stage_entry_has_convention_alert($this->entry(-2, ['dateend' => 0])));
        $this->assertFalse(stage_entry_has_convention_alert($this->entry(-400, ['dateend' => 0])));
        // Terminé hier : plus d'alerte.
        $this->assertFalse(stage_entry_has_convention_alert($this->entry(-10, [], 9)));
    }

    /**
     * La liste des alertes d'une activité suit stage_entry_has_convention_alert(), triée par date
     * de début, et se restreint aux étudiants donnés.
     */
    public function test_alert_entries(): void {
        $later = $this->entry(6, ['conventionstatus' => STAGE_CONVENTION_TEACHERPENDING]);
        $sooner = $this->entry(1);
        $this->entry(3, ['conventionstatus' => STAGE_CONVENTION_SIGNED]);
        $this->entry(15);
        $this->entry(-30);
        $this->entry(-30, ['dateend' => 0]);

        $this->assertSame(
            [(int) $sooner->id, (int) $later->id],
            array_map('intval', array_keys(stage_get_convention_alert_entries($this->stage->id)))
        );
        $this->assertSame(
            [(int) $later->id],
            array_map('intval', array_keys(stage_get_convention_alert_entries($this->stage->id, [$later->userid])))
        );
        $this->assertSame([], stage_get_convention_alert_entries($this->stage->id, []));
    }

    /**
     * Un stage imminent dont la convention attend encore l'étudiant ou l'enseignant devient une
     * action DEVE (relance) ; celle déjà entre les mains de la DEVE garde son action propre.
     */
    public function test_deve_chase_action(): void {
        $none = $this->entry(2);
        $teacherpending = $this->entry(2, ['conventionstatus' => STAGE_CONVENTION_TEACHERPENDING]);
        $requested = $this->entry(2, ['conventionstatus' => STAGE_CONVENTION_REQUESTED]);
        $far = $this->entry(20);

        $entries = stage_get_deve_action_entries($this->stage);

        $this->assertSame(['conventionchase'], $entries[$none->id]->deveactions);
        $this->assertSame(['conventionchase'], $entries[$teacherpending->id]->deveactions);
        $this->assertSame(['conventionreview'], $entries[$requested->id]->deveactions);
        $this->assertArrayNotHasKey($far->id, $entries);
        $this->assertSame(STAGE_ACTION_PRIORITY_URGENT, $entries[$none->id]->priority);
        $this->assertTrue($entries[$requested->id]->conventionalert);
    }

    /**
     * Priorités et ordre : les alertes d'abord, puis les stages du mois à venir, puis le reste ; à
     * priorité égale, la date de début la plus proche passe devant, les stages sans date en dernier.
     */
    public function test_priority_and_order(): void {
        $requested = ['conventionstatus' => STAGE_CONVENTION_REQUESTED];
        $urgentlater = $this->entry(5, $requested);
        $urgent = $this->entry(1, $requested);
        $soon = $this->entry(20, $requested);
        $normal = $this->entry(60, $requested);
        $past = $this->entry(-60, ['status' => STAGE_STATUS_EVAL_ENSEIGNANT, 'conventionstatus' => STAGE_CONVENTION_SIGNED]);
        $nodate = $this->entry(0, $requested + ['datestart' => 0, 'dateend' => 0]);

        $entries = stage_get_deve_action_entries($this->stage);
        $this->assertSame(STAGE_ACTION_PRIORITY_URGENT, $entries[$urgent->id]->priority);
        $this->assertSame(STAGE_ACTION_PRIORITY_SOON, $entries[$soon->id]->priority);
        $this->assertSame(STAGE_ACTION_PRIORITY_NORMAL, $entries[$normal->id]->priority);
        $this->assertSame(STAGE_ACTION_PRIORITY_NORMAL, $entries[$past->id]->priority);

        uasort($entries, 'stage_compare_action_entries');
        $this->assertSame(
            array_map('intval', [$urgent->id, $urgentlater->id, $soon->id, $past->id, $normal->id, $nodate->id]),
            array_map('intval', array_keys($entries))
        );
    }

    /**
     * Les actions de tous les acteurs, pour la page de synthèse : étudiant, enseignant, DEVE.
     */
    public function test_pending_actions_by_actor(): void {
        $actions = fn($entry) => stage_get_entry_pending_actions($this->stage, $entry, $this->theme);

        $this->assertSame(
            [['key' => 'conventionrequest', 'actor' => 'student']],
            $actions($this->entry(3))
        );
        $this->assertSame(
            [['key' => 'conventionvalidate', 'actor' => 'teacher']],
            $actions($this->entry(3, ['conventionstatus' => STAGE_CONVENTION_TEACHERPENDING]))
        );
        $this->assertSame(
            [['key' => 'conventionsign', 'actor' => 'deve']],
            $actions($this->entry(3, ['conventionstatus' => STAGE_CONVENTION_EDITED]))
        );
        // Auto-évaluation : seulement une fois le stage commencé et la convention signée.
        $this->assertSame([], $actions($this->entry(3, ['conventionstatus' => STAGE_CONVENTION_SIGNED])));
        $this->assertSame(
            [['key' => 'selfeval', 'actor' => 'student']],
            $actions($this->entry(-3, ['conventionstatus' => STAGE_CONVENTION_SIGNED]))
        );
        $this->assertSame(
            [['key' => 'teachereval', 'actor' => 'teacher']],
            $actions($this->entry(-30, ['status' => STAGE_STATUS_EVAL_ETUDIANT, 'conventionstatus' => STAGE_CONVENTION_SIGNED]))
        );
        $this->assertSame(
            [['key' => 'validate', 'actor' => 'deve']],
            $actions($this->entry(-30, ['status' => STAGE_STATUS_EVAL_ENSEIGNANT, 'conventionstatus' => STAGE_CONVENTION_SIGNED]))
        );
        // Plus rien à attendre d'un stage validé ou annulé, ni de demande de convention pour un stage terminé.
        $this->assertSame([], $actions($this->entry(-30, ['status' => STAGE_STATUS_VALIDE_DEVE])));
        $this->assertSame([], $actions($this->entry(3, ['status' => STAGE_STATUS_ANNULE])));
        $this->assertSame([], $actions($this->entry(-30)));
    }
}
