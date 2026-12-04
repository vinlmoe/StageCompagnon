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

namespace mod_stage\local\signvet;

/**
 * Réglage du secret des notifications de Sign.vet : vide (notifications non utilisées) ou assez
 * long pour ne pas être deviné, le point d'entrée des notifications étant ouvert à tous.
 *
 * @package   mod_stage
 * @copyright 2026 Sébastien Lefebvre
 * @license   http://www.gnu.org/copyleft/gpl.html GNU GPL v3 or later
 */
class secret_setting extends \admin_setting_configpasswordunmask {
    /** @var int Longueur minimale d'un secret. */
    public const MIN_LENGTH = 24;

    /**
     * Contrôle la valeur saisie.
     *
     * @param string $data
     * @return true|string Vrai, ou le message d'erreur.
     */
    public function validate($data) {
        $data = trim((string) $data);
        if ($data !== '' && strlen($data) < self::MIN_LENGTH) {
            return get_string('signvetwebhooksecrettooshort', 'mod_stage', self::MIN_LENGTH);
        }
        return parent::validate($data);
    }
}
