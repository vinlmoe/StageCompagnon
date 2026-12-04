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

use mod_stage\local\signvet\api_exception;
use mod_stage\local\signvet\manager;

/**
 * Annule chez Sign.vet la demande de signature d'un stage supprimé de Moodle : la demande n'a plus
 * de ligne dans la base, seule sa référence est connue.
 *
 * @package   mod_stage
 * @copyright 2026 Sébastien Lefebvre
 * @license   http://www.gnu.org/copyleft/gpl.html GNU GPL v3 or later
 */
class signvet_cancel_remote extends \core\task\adhoc_task {
    /**
     * Met la tâche en file.
     *
     * @param string $externalref Référence de la demande chez Sign.vet.
     * @return void
     */
    public static function queue(string $externalref): void {
        $task = new self();
        $task->set_component('mod_stage');
        $task->set_custom_data((object) ['externalref' => $externalref]);
        \core\task\manager::queue_adhoc_task($task, true);
    }

    /**
     * Exécute la tâche. Une panne du service, un jeton refusé ou des réglages incomplets la font
     * rejouer plus tard ; elle se termine quand la demande est annulée, ou n'a plus à l'être (déjà
     * signée, expirée, annulée ou inconnue du service).
     *
     * @return void
     */
    public function execute() {
        if (!manager::has_credentials()) {
            // Raccourci ou jeton retiré des réglages : l'annulation attend qu'ils soient remis.
            throw new \moodle_exception('signvetnotenabled', 'mod_stage');
        }
        try {
            manager::client()->cancel_transaction((string) $this->get_custom_data()->externalref);
        } catch (api_exception $e) {
            // Seuls « plus au statut Envoyée » et « demande inconnue » disent qu'il n'y a plus rien
            // à annuler. Un jeton refusé ou un accès interdit laisse la demande ouverte chez Sign.vet.
            if (!$e->has_service_code('07-05-005') && $e->httpcode !== 404) {
                throw $e;
            }
            mtrace('Sign.vet : annulation sans objet (' . $e->summary() . ').');
        }
    }
}
