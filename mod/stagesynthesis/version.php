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
 * Version details for mod_stagesynthesis.
 *
 * @package   mod_stagesynthesis
 * @copyright 2026 Sébastien Lefebvre
 * @license   http://www.gnu.org/copyleft/gpl.html GNU GPL v3 or later
 */

defined('MOODLE_INTERNAL') || die();

$plugin->component = 'mod_stagesynthesis';
$plugin->version   = 2026120900;
$plugin->requires  = 2023100900; // Moodle 4.3+.
$plugin->maturity  = MATURITY_STABLE;
$plugin->release   = '0.3.0';
$plugin->dependencies = [
    // Les pages appellent stage_pilotage_columns(), stage_optional_status_param() et la classe
    // \mod_stage\output\pilotage_table (versions 2026100301 à 2026102600), ainsi que les actions
    // à mener et l'alerte des conventions non signées (version 2026120203), puis
    // stage_signed_convention_entryids() (version 2026120900) : la version exigée est celle livrée
    // avec cette synthèse.
    'mod_stage' => 2026120900,
];
