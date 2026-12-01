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

namespace mod_stage\task;

use mod_stage\local\signvet\manager;

/**
 * Suit les conventions envoyées en signature chez Sign.vet : reprend les envois et les annulations
 * inachevés, lit l'état des demandes en cours et rapatrie les conventions signées. C'est le filet
 * des notifications du service, qui peuvent ne pas arriver (Moodle non joignable, message perdu).
 *
 * @package   mod_stage
 * @copyright 2026 Sébastien Lefebvre
 * @license   http://www.gnu.org/copyleft/gpl.html GNU GPL v3 or later
 */
class signvet_sync extends \core\task\scheduled_task {
    /**
     * Nom de la tâche.
     *
     * @return string
     */
    public function get_name() {
        return get_string('tasksignvetsync', 'mod_stage');
    }

    /**
     * Exécute la tâche.
     *
     * @return void
     */
    public function execute() {
        $count = manager::sync();
        mtrace("Sign.vet : $count demande(s) de signature traitée(s).");
    }
}
