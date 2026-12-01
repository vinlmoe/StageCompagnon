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
 * Signature électronique d'une convention éditée, par Sign.vet (DEVE).
 *
 * La DEVE envoie la convention en signature, suit l'état de chaque signataire, relance, annule, et
 * retrouve ici les fichiers conservés (PDF envoyé, PDF signé, fichier de preuve). L'établissement
 * est sollicité en dernier, une fois que toutes les autres parties ont signé.
 *
 * @package   mod_stage
 * @copyright 2026 Sébastien Lefebvre
 * @license   http://www.gnu.org/copyleft/gpl.html GNU GPL v3 or later
 */

require(__DIR__ . '/../../config.php');
require_once($CFG->dirroot . '/mod/stage/lib.php');
require_once($CFG->dirroot . '/mod/stage/locallib.php');

use mod_stage\local\signvet\api_exception;
use mod_stage\local\signvet\manager;

$id = required_param('id', PARAM_INT);
$entryid = required_param('entryid', PARAM_INT);
$action = optional_param('action', '', PARAM_ALPHA);
$requestid = optional_param('requestid', 0, PARAM_INT);
$returnurlparam = optional_param('returnurl', '', PARAM_LOCALURL);

$cm = get_coursemodule_from_id('stage', $id, 0, false, MUST_EXIST);
$course = get_course($cm->course);
$stage = $DB->get_record('stage', ['id' => $cm->instance], '*', MUST_EXIST);

require_login($course, true, $cm);
$context = context_module::instance($cm->id);
require_capability('mod/stage:registerstages', $context);

$entry = $DB->get_record('stage_entry', ['id' => $entryid, 'stageid' => $stage->id], '*', MUST_EXIST);
$student = $DB->get_record('user', ['id' => $entry->userid], '*', MUST_EXIST);

$backurl = $returnurlparam !== ''
    ? new moodle_url($returnurlparam)
    : new moodle_url('/mod/stage/conventions.php', ['id' => $cm->id]);
$baseurl = new moodle_url('/mod/stage/convention_signvet.php', [
    'id' => $cm->id, 'entryid' => $entryid, 'returnurl' => $returnurlparam,
]);
$PAGE->set_url($baseurl);
$PAGE->set_title(format_string($stage->name) . ' - ' . get_string('signvetpagetitle', 'mod_stage'));
$PAGE->set_heading(format_string($course->fullname));
$PAGE->set_context($context);

// Fichier conservé d'une demande de cette saisie : PDF envoyé, PDF signé ou fichier de preuve.
if ($action === 'file') {
    $kind = required_param('kind', PARAM_ALPHA);
    $request = $DB->get_record('stage_signvet_request', ['id' => $requestid, 'entryid' => $entry->id], '*', MUST_EXIST);
    $file = in_array($kind, ['envoi', 'signe', 'preuve'], true) ? manager::stored_file($request, $kind) : null;
    if (!$file) {
        throw new moodle_exception('signvetfilemissing', 'mod_stage');
    }
    send_stored_file($file, 0, 0, true);
}

if ($action !== '' && data_submitted()) {
    require_sesskey();
    $message = '';
    $type = \core\output\notification::NOTIFY_SUCCESS;
    try {
        if ($action === 'send' || $action === 'sendestablishment') {
            $request = manager::start($stage, $entry, $context, (int) $USER->id, $action === 'sendestablishment');
            manager::advance((int) $request->id);
            $request = $DB->get_record('stage_signvet_request', ['id' => $request->id], '*', MUST_EXIST);
            if ($request->state === manager::STATE_SENT) {
                $message = get_string('signvetsent', 'mod_stage');
            } else if ($request->state === manager::STATE_FAILED) {
                $message = get_string('signvetsendfailed', 'mod_stage', $request->lasterror);
                $type = \core\output\notification::NOTIFY_ERROR;
            } else {
                // Sign.vet injoignable pour l'instant : la tâche planifiée reprendra l'envoi.
                $message = get_string('signvetsendpending', 'mod_stage', $request->lasterror);
                $type = \core\output\notification::NOTIFY_WARNING;
            }
        } else {
            $request = $DB->get_record('stage_signvet_request', ['id' => $requestid, 'entryid' => $entry->id], '*', MUST_EXIST);
            if ($action === 'refresh') {
                manager::advance((int) $request->id);
                $message = get_string('signvetrefreshed', 'mod_stage');
            } else if ($action === 'relaunch') {
                manager::relaunch($request, required_param('recipient', PARAM_ALPHANUMEXT));
                $message = get_string('signvetrelaunched', 'mod_stage');
            } else if ($action === 'cancel') {
                if (manager::cancel((int) $request->id)) {
                    manager::advance((int) $request->id);
                    $message = get_string('signvetcancelled', 'mod_stage');
                } else {
                    $message = get_string('errorentrychanged', 'mod_stage');
                    $type = \core\output\notification::NOTIFY_WARNING;
                }
            }
        }
    } catch (api_exception | moodle_exception $e) {
        $message = $e->getMessage();
        $type = \core\output\notification::NOTIFY_ERROR;
    }
    redirect($baseurl, $message, null, $type);
}

$enabled = manager::is_enabled_for($stage);
$conventionstatus = (int) $entry->conventionstatus;
$edited = $conventionstatus === STAGE_CONVENTION_EDITED && (int) $entry->status !== STAGE_STATUS_ANNULE;
$requests = manager::requests((int) $entry->id);
$active = manager::active_request((int) $entry->id);

// Demandes affichées en détail : la dernière étape 1 et, si elle existe, la dernière étape 2 qui
// en découle. Les demandes antérieures ne figurent qu'à l'historique.
$parties = null;
$establishment = null;
foreach ($requests as $request) {
    if ((int) $request->phase === manager::PHASE_PARTIES) {
        $parties = $request;
        $establishment = null;
    } else if ($parties && (int) $request->parentid === (int) $parties->id) {
        $establishment = $request;
    }
}

// Libellé de l'état d'un signataire d'une demande.
$recipientstate = function (array $recipient): string {
    $status = $recipient['status'] !== '' ? $recipient['status'] : 'NONE';
    $known = ['NONE', 'CREATED', 'REQUESTED', 'IN_PROGRESS', 'COMPLETED', 'REFUSED'];
    $label = in_array($status, $known, true)
        ? get_string('signvetrecipientstatus_' . strtolower($status), 'mod_stage') : s($status);
    if (in_array($status, ['COMPLETED', 'REFUSED'], true) && !empty($recipient['statustime'])) {
        $label .= ' (' . userdate($recipient['statustime'], get_string('strftimedatetimeshort', 'langconfig')) . ')';
    }
    if ($status === 'REFUSED' && $recipient['refusal'] !== '') {
        $label .= ' : ' . s($recipient['refusal']);
    }
    return $label;
};

// Lignes du tableau des signataires pour une demande.
$recipientrows = function (stdClass $request) use ($recipientstate, $baseurl, $OUTPUT): array {
    $rows = [];
    foreach (manager::recipients($request) as $recipient) {
        $roles = array_map(fn($role) => get_string('signvetrole_' . $role, 'mod_stage'), $recipient['roles']);
        $actions = '';
        $pending = !in_array($recipient['status'], ['COMPLETED', 'REFUSED'], true);
        if ($request->state === manager::STATE_SENT && $pending) {
            if (time() - (int) $recipient['relaunched'] >= manager::RELAUNCH_DELAY) {
                $actions = $OUTPUT->single_button(
                    new moodle_url($baseurl, [
                        'action' => 'relaunch', 'requestid' => $request->id, 'recipient' => $recipient['ref'],
                    ]),
                    get_string('signvetrelaunch', 'mod_stage'),
                    'post'
                );
            } else {
                $actions = get_string(
                    'signvetrelaunchedon',
                    'mod_stage',
                    userdate($recipient['relaunched'], get_string('strftimedatetimeshort', 'langconfig'))
                );
            }
        }
        $rows[] = [
            implode(', ', $roles),
            s(trim($recipient['firstname'] . ' ' . $recipient['lastname'])),
            s($recipient['email']),
            $recipientstate($recipient),
            $actions,
        ];
    }
    return $rows;
};

echo $OUTPUT->header();
echo $OUTPUT->heading(get_string('signvetpagetitle', 'mod_stage'));
echo html_writer::link($backurl, get_string('back'));
echo html_writer::tag('p', get_string('student', 'mod_stage') . ' : ' . fullname($student), ['class' => 'mt-3']);

if (!$enabled) {
    echo $OUTPUT->notification(get_string('signvetnotenabled', 'mod_stage'), 'info');
}
if ($conventionstatus === STAGE_CONVENTION_SIGNED) {
    echo $OUTPUT->notification(get_string('conventionmarkedsigned', 'mod_stage'), 'success');
}

// Signataires : ceux de la demande en cours ou de la dernière demande, ou, avant tout envoi, ceux
// qui seront sollicités.
$table = new html_table();
$table->head = [
    get_string('signvetrole', 'mod_stage'),
    get_string('name'),
    get_string('email'),
    get_string('status'),
    get_string('actions', 'mod_stage'),
];
$table->attributes['class'] = 'generaltable';
$preview = null;
if ($parties && ($active || !$edited || manager::resumable_parent((int) $entry->id))) {
    $table->data = $recipientrows($parties);
    if ($establishment) {
        $table->data = array_merge($table->data, $recipientrows($establishment));
    } else {
        $establishmentsigner = manager::establishment($stage);
        foreach ($establishmentsigner['signers'] as $signer) {
            $table->data[] = [
                get_string('signvetrole_establishment', 'mod_stage'),
                s(trim($signer['firstname'] . ' ' . $signer['lastname'])),
                s($signer['email']),
                get_string('signvetestablishmentwaiting', 'mod_stage'),
                '',
            ];
        }
    }
} else if ($enabled && $edited) {
    $preview = manager::parties($stage, $entry);
    $establishmentsigner = manager::establishment($stage);
    $preview['errors'] = array_merge($preview['errors'], $establishmentsigner['errors']);
    foreach (array_merge($preview['signers'], $establishmentsigner['signers']) as $signer) {
        $roles = array_map(fn($role) => get_string('signvetrole_' . $role, 'mod_stage'), $signer['roles']);
        $table->data[] = [
            implode(', ', $roles),
            s(trim($signer['firstname'] . ' ' . $signer['lastname'])),
            s($signer['email']),
            in_array('establishment', $signer['roles'], true)
                ? get_string('signvetestablishmentlast', 'mod_stage')
                : get_string('signvetrecipientstatus_none', 'mod_stage'),
            '',
        ];
    }
}
if ($table->data) {
    echo $OUTPUT->heading(get_string('signvetsigners', 'mod_stage'), 3);
    echo html_writer::tag('p', get_string('signvetorderinfo', 'mod_stage'));
    echo html_writer::table($table);
}

// Dernière erreur de la demande en cours : Sign.vet injoignable, appel refusé...
if ($active && $active->lasterror !== '') {
    echo $OUTPUT->notification(get_string('signvetlasterror', 'mod_stage', s($active->lasterror)), 'warning');
}

// Actions.
if ($active) {
    echo $OUTPUT->single_button(
        new moodle_url($baseurl, ['action' => 'refresh', 'requestid' => $active->id]),
        get_string('signvetrefresh', 'mod_stage'),
        'post',
        ['type' => single_button::BUTTON_PRIMARY]
    );
    if ($active->state !== manager::STATE_CANCELLING) {
        $cancelbutton = new single_button(
            new moodle_url($baseurl, ['action' => 'cancel', 'requestid' => $active->id]),
            get_string('signvetcancel', 'mod_stage'),
            'post',
            single_button::BUTTON_DANGER
        );
        $cancelbutton->add_confirm_action(get_string('signvetcancelconfirm', 'mod_stage'));
        echo $OUTPUT->render($cancelbutton);
    }
} else if ($enabled && $edited) {
    if ($preview && $preview['errors']) {
        echo $OUTPUT->notification(
            get_string('signveterrorsigners', 'mod_stage', html_writer::alist(array_map('s', $preview['errors']))),
            'error'
        );
    }
    if (manager::resumable_parent((int) $entry->id)) {
        echo $OUTPUT->single_button(
            new moodle_url($baseurl, ['action' => 'sendestablishment']),
            get_string('signvetsendestablishment', 'mod_stage'),
            'post',
            ['type' => single_button::BUTTON_PRIMARY]
        );
        echo $OUTPUT->single_button(
            new moodle_url($baseurl, ['action' => 'send']),
            get_string('signvetsendagain', 'mod_stage'),
            'post'
        );
    } else if (!$preview || !$preview['errors']) {
        echo $OUTPUT->single_button(
            new moodle_url($baseurl, ['action' => 'send']),
            get_string('signvetsend', 'mod_stage'),
            'post',
            ['type' => single_button::BUTTON_PRIMARY]
        );
    }
}

// Voie de secours : déposer une convention signée par un autre moyen (papier, autre outil), qui
// vaut convention signée. Proposée tant que la convention est éditée, demande en cours ou non.
if ($edited) {
    echo html_writer::div(
        html_writer::link(
            new moodle_url('/mod/stage/convention_sign.php', [
                'id' => $cm->id, 'entryid' => $entry->id, 'paper' => 1, 'returnurl' => $returnurlparam,
            ]),
            get_string('signvetdeposit', 'mod_stage'),
            ['class' => 'btn btn-secondary']
        ) . html_writer::div(get_string('signvetdepositinfo', 'mod_stage'), 'small text-muted mt-1'),
        'mt-4'
    );
}

// Historique des demandes et fichiers conservés.
if ($requests) {
    echo $OUTPUT->heading(get_string('signvethistory', 'mod_stage'), 3, 'mt-4');
    $history = new html_table();
    $history->head = [
        get_string('date'),
        get_string('signvetphase', 'mod_stage'),
        get_string('status'),
        get_string('signvetreason', 'mod_stage'),
        get_string('files'),
    ];
    $history->attributes['class'] = 'generaltable';
    foreach ($requests as $request) {
        $links = [];
        foreach (['envoi', 'signe', 'preuve'] as $kind) {
            if (manager::stored_file($request, $kind)) {
                $links[] = html_writer::link(
                    new moodle_url($baseurl, ['action' => 'file', 'requestid' => $request->id, 'kind' => $kind]),
                    get_string('signvetfile_' . $kind, 'mod_stage')
                );
            }
        }
        $history->data[] = [
            userdate($request->timecreated, get_string('strftimedatetimeshort', 'langconfig')),
            get_string('signvetphase_' . (int) $request->phase, 'mod_stage'),
            get_string('signvetstate_' . $request->state, 'mod_stage'),
            s((string) $request->lasterror),
            implode(html_writer::empty_tag('br'), $links),
        ];
    }
    echo html_writer::table($history);
}

echo $OUTPUT->footer();
