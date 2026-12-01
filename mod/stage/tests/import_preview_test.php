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

use mod_stage\local\import_preview;

/**
 * Prévisualisation d'un import : la confirmation n'est acceptée que pour la prévisualisation que le
 * formulaire affichait (docs/audit/test-de-pannes.tex).
 *
 * @package    mod_stage
 * @copyright  2026 Sébastien Lefebvre
 * @license    http://www.gnu.org/copyleft/gpl.html GNU GPL v3 or later
 * @covers     \mod_stage\local\import_preview
 */
final class import_preview_test extends \advanced_testcase {
    /**
     * Un second fichier analysé remplace la prévisualisation : le formulaire du premier ne la confirme
     * plus, celui du second si.
     */
    public function test_second_preview_invalidates_first_form(): void {
        $this->resetAfterTest();
        $this->setUser($this->getDataGenerator()->create_user());

        import_preview::set('historical', 42, ['records' => [['line' => 1]]]);
        $first = import_preview::id('historical', 42);
        $this->assertNotSame('', $first);

        import_preview::set('historical', 42, ['records' => [['line' => 2]]]);
        $second = import_preview::id('historical', 42);
        $this->assertNotSame($first, $second);

        $pending = import_preview::get('historical', 42);
        $this->assertSame(2, $pending['records'][0]['line']);
        $this->assertFalse(import_preview::matches($pending, $first));
        $this->assertTrue(import_preview::matches($pending, $second));

        import_preview::delete('historical', 42);
    }

    /**
     * Une prévisualisation complétée (correspondance des thématiques) garde son identifiant ; un
     * formulaire sans identifiant, ou sans prévisualisation, n'est jamais accepté.
     */
    public function test_completed_preview_keeps_its_id(): void {
        $this->resetAfterTest();
        $this->setUser($this->getDataGenerator()->create_user());

        import_preview::set('historical', 42, ['rawrecords' => [['line' => 1]], 'ready' => false]);
        $id = import_preview::id('historical', 42);

        $pending = import_preview::get('historical', 42);
        $pending['ready'] = true;
        import_preview::set('historical', 42, $pending);
        $this->assertSame($id, import_preview::id('historical', 42));
        $this->assertTrue(import_preview::matches(import_preview::get('historical', 42), $id));

        $this->assertFalse(import_preview::matches(import_preview::get('historical', 42), ''));
        $this->assertFalse(import_preview::matches(null, $id));

        // Une prévisualisation propre à un autre type d'import ou à une autre activité a son identifiant.
        import_preview::set('global', 42, ['records' => [['line' => 1]]]);
        $this->assertNotSame($id, import_preview::id('global', 42));
        $this->assertSame('', import_preview::id('historical', 43));

        import_preview::delete('historical', 42);
        import_preview::delete('global', 42);
    }
}
