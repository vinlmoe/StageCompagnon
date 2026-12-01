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

namespace mod_stage\fixtures;

/**
 * Base de données qui échoue à sa k-ième écriture : placée devant la vraie base le temps d'un appel,
 * elle montre ce qu'une procédure laisse derrière elle quand elle s'arrête en cours de route.
 *
 * @package    mod_stage
 * @copyright  2026 Sébastien Lefebvre
 * @license    http://www.gnu.org/copyleft/gpl.html GNU GPL v3 or later
 */
class failing_database {
    /** @var string[] Méthodes d'écriture comptées. */
    const WRITES = ['insert_record', 'insert_records', 'insert_record_raw', 'update_record', 'update_record_raw',
        'set_field', 'set_field_select', 'delete_records', 'delete_records_select', 'delete_records_list', 'execute'];

    /** @var \moodle_database La vraie base. */
    private $db;

    /** @var int Rang de l'écriture qui échoue. */
    private $failat;

    /** @var int Écritures vues. */
    private $writes = 0;

    /**
     * Constructeur.
     *
     * @param \moodle_database $db
     * @param int $failat Rang de l'écriture qui échoue (1 : la première).
     */
    public function __construct(\moodle_database $db, int $failat) {
        $this->db = $db;
        $this->failat = $failat;
    }

    /**
     * Transmet l'appel à la vraie base, sauf la k-ième écriture, qui échoue.
     *
     * @param string $name
     * @param array $arguments
     * @return mixed
     */
    public function __call($name, $arguments) {
        if (in_array($name, self::WRITES, true) && ++$this->writes === $this->failat) {
            throw new \dml_write_exception('panne injectée par le test');
        }
        return $this->db->$name(...$arguments);
    }

    /**
     * Exécute un appel avec une base qui échoue à sa k-ième écriture, puis annule la transaction que
     * l'appel a laissée ouverte, comme le fait Moodle à la fin d'une requête en erreur.
     *
     * @param int $failat
     * @param callable $call
     * @return bool Vrai si la panne a eu lieu (l'appel a bien fait au moins $failat écritures).
     */
    public static function run(int $failat, callable $call): bool {
        global $DB;

        $real = $DB;
        $DB = new self($real, $failat);
        $failed = false;
        try {
            $call();
        } catch (\dml_write_exception $e) {
            $failed = true;
        } finally {
            $DB = $real;
        }
        if ($DB->is_transaction_started()) {
            $DB->force_transaction_rollback();
        }
        return $failed;
    }
}
