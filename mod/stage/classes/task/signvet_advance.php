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
 * Fait avancer une demande de signature Sign.vet sans attendre le passage de la tâche planifiée :
 * après une notification du service, ou pour transmettre l'annulation d'une demande.
 *
 * @package   mod_stage
 * @copyright 2026 Sébastien Lefebvre
 * @license   http://www.gnu.org/copyleft/gpl.html GNU GPL v3 or later
 */
class signvet_advance extends \core\task\adhoc_task {
    /**
     * Met la tâche en file pour une demande. Plusieurs notifications de la même demande ne donnent
     * qu'une tâche en attente.
     *
     * @param int $requestid
     * @param bool $cancel Annuler d'abord la demande : l'annulation demandée n'a pas pu être
     *        enregistrée, un autre passage traitant la demande à ce moment-là.
     * @return void
     */
    public static function queue(int $requestid, bool $cancel = false): void {
        $task = new self();
        $task->set_component('mod_stage');
        $task->set_custom_data((object) ($cancel ? ['requestid' => $requestid, 'cancel' => 1] : ['requestid' => $requestid]));
        \core\task\manager::queue_adhoc_task($task, true);
    }

    /**
     * Exécute la tâche.
     *
     * @return void
     */
    public function execute() {
        $data = $this->get_custom_data();
        $requestid = (int) $data->requestid;
        if (!empty($data->cancel) && !manager::cancel($requestid) && manager::is_active($requestid)) {
            // Demande toujours prise par un autre passage : la tâche est rejouée plus tard.
            throw new \moodle_exception('signvetbusy', 'mod_stage');
        }
        manager::advance($requestid);
    }
}
