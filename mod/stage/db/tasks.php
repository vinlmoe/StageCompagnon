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

/**
 * Scheduled tasks for mod_stage.
 *
 * @package   mod_stage
 * @copyright 2026 Sébastien Lefebvre
 * @license   http://www.gnu.org/copyleft/gpl.html GNU GPL v3 or later
 */

defined('MOODLE_INTERNAL') || die();

$tasks = [
    [
        // Une fois par jour au petit matin : la relance se joue à la journée près, la faire
        // tourner plus souvent n'avancerait rien (chaque saisie n'est relancée qu'une fois).
        'classname' => 'mod_stage\task\send_convention_reminders',
        'blocking' => 0,
        'minute' => '30',
        'hour' => '6',
        'day' => '*',
        'month' => '*',
        'dayofweek' => '*',
    ],
    [
        // Même logique qu'au-dessus : l'invitation part le jour même du début du stage, une seule
        // fois, quelle que soit l'heure exacte de passage du cron ce jour-là.
        'classname' => 'mod_stage\task\send_tutor_evaluation_requests',
        'blocking' => 0,
        'minute' => '45',
        'hour' => '6',
        'day' => '*',
        'month' => '*',
        'dayofweek' => '*',
    ],
    [
        // Toutes les heures : l'appariement d'une thématique part dans l'heure qui suit la clôture
        // de ses vœux, fixée à l'heure près par la DEVE. Chaque thématique n'est appariée qu'une fois.
        'classname' => 'mod_stage\task\run_placement_matching',
        'blocking' => 0,
        'minute' => '5',
        'hour' => '*',
        'day' => '*',
        'month' => '*',
        'dayofweek' => '*',
    ],
    [
        // Deux fois par heure : filet des notifications de Sign.vet. Le passage ne coûte qu'une
        // requête en base : une demande envoyée n'est relue chez Sign.vet qu'une fois par jour
        // (davantage si son suivi est consulté) ; seuls les envois et annulations inachevés sont
        // repris à chaque passage.
        'classname' => 'mod_stage\\task\\signvet_sync',
        'blocking' => 0,
        'minute' => '*/30',
        'hour' => '*',
        'day' => '*',
        'month' => '*',
        'dayofweek' => '*',
    ],
];
