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

/**
 * Réglages du site pour mod_stage : signature électronique des conventions par Sign.vet.
 *
 * L'option est facultative. Une fois paramétrée ici, chaque activité choisit de l'utiliser ou non
 * dans le paramétrage de ses conventions (convention_templates.php).
 *
 * @package   mod_stage
 * @copyright 2026 Sébastien Lefebvre
 * @license   http://www.gnu.org/copyleft/gpl.html GNU GPL v3 or later
 */

defined('MOODLE_INTERNAL') || die();

if ($ADMIN->fulltree) {
    // Les dates de stage sont des jours, enregistrés à minuit du fuseau de qui les saisit : si les
    // comptes n'ont pas tous le même fuseau, un stage peut gagner ou perdre un jour d'un lecteur à
    // l'autre. Le réglage du site « Imposer le fuseau horaire » l'évite.
    if (empty($CFG->forcetimezone) || (string) $CFG->forcetimezone === '99') {
        $settings->add(new admin_setting_heading(
            'mod_stage/timezonewarning',
            get_string('timezonewarning', 'mod_stage'),
            html_writer::div(get_string('timezonewarning_desc', 'mod_stage'), 'alert alert-warning')
        ));
    }
    $settings->add(new admin_setting_heading(
        'mod_stage/signvetheading',
        get_string('signvetsettings', 'mod_stage'),
        get_string('signvetsettings_desc', 'mod_stage')
    ));
    $settings->add(new admin_setting_configcheckbox(
        'mod_stage/signvetenabled',
        get_string('signvetenabled', 'mod_stage'),
        get_string('signvetenabled_desc', 'mod_stage'),
        0
    ));
    $settings->add(new admin_setting_configselect(
        'mod_stage/signvetenvironment',
        get_string('signvetenvironment', 'mod_stage'),
        get_string('signvetenvironment_desc', 'mod_stage'),
        'preprod',
        [
            'preprod' => get_string('signvetenvironment_preprod', 'mod_stage'),
            'prod' => get_string('signvetenvironment_prod', 'mod_stage'),
        ]
    ));
    $settings->add(new admin_setting_configtext(
        'mod_stage/signvetshortcut',
        get_string('signvetshortcut', 'mod_stage'),
        get_string('signvetshortcut_desc', 'mod_stage'),
        '',
        PARAM_RAW_TRIMMED
    ));
    $settings->add(new admin_setting_configpasswordunmask(
        'mod_stage/signvettoken',
        get_string('signvettoken', 'mod_stage'),
        get_string('signvettoken_desc', 'mod_stage'),
        ''
    ));
    $settings->add(new admin_setting_configselect(
        'mod_stage/signvetsignaturetype',
        get_string('signvetsignaturetype', 'mod_stage'),
        get_string('signvetsignaturetype_desc', 'mod_stage'),
        'REMOTE',
        [
            'REMOTE' => get_string('signvetsignaturetype_remote', 'mod_stage'),
            'REMOTE_AES' => get_string('signvetsignaturetype_remoteaes', 'mod_stage'),
        ]
    ));
    $settings->add(new admin_setting_configcheckbox(
        'mod_stage/signvetsimultaneous',
        get_string('signvetsimultaneous', 'mod_stage'),
        get_string('signvetsimultaneous_desc', 'mod_stage'),
        0
    ));
    $settings->add(new \mod_stage\local\signvet\secret_setting(
        'mod_stage/signvetwebhooksecret',
        get_string('signvetwebhooksecret', 'mod_stage'),
        get_string(
            'signvetwebhooksecret_desc',
            'mod_stage',
            (new moodle_url('/mod/stage/signvet_webhook.php'))->out(false)
        ),
        ''
    ));
    $settings->add(new admin_setting_configcheckbox(
        'mod_stage/signvetpurge',
        get_string('signvetpurge', 'mod_stage'),
        get_string('signvetpurge_desc', 'mod_stage'),
        0
    ));
}
