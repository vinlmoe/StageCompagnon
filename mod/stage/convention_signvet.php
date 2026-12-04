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
$done = optional_param('done', 0, PARAM_INT);

$cm = get_coursemodule_from_id('stage', $id, 0, false, MUST_EXIST);
$course = get_course($cm->course);
$stage = $DB->get_record('stage', ['id' => $cm->instance], '*', MUST_EXIST);

require_login($course, true, $cm);
$context = context_module::instance($cm->id);

$entry = $DB->get_record('stage_entry', ['id' => $entryid, 'stageid' => $stage->id], '*', MUST_EXIST);
$student = $DB->get_record('user', ['id' => $entry->userid], '*', MUST_EXIST);

// La DEVE pilote la signature. L'étudiant propriétaire du stage et son enseignant référent ne font
// que consulter où en sont les signatures : ni envoi, ni relance, ni annulation, ni fichier.
$isdeve = has_capability('mod/stage:registerstages', $context);
$isowner = ((int) $entry->userid === (int) $USER->id) && has_capability('mod/stage:submit', $context);
$isreferentteacher = has_capability('mod/stage:evaluateteacher', $context)
    && array_key_exists($entry->userid, stage_get_assigned_students($stage->id, $USER->id));
if (!$isdeve && !$isowner && !$isreferentteacher) {
    throw new moodle_exception('nopermissions', 'error', '', get_string('signvetpagetitle', 'mod_stage'));
}

$backurl = $returnurlparam !== ''
    ? new moodle_url($returnurlparam)
    : new moodle_url($isdeve ? '/mod/stage/conventions.php' : '/mod/stage/view.php', ['id' => $cm->id]);
$baseurl = new moodle_url('/mod/stage/convention_signvet.php', [
    'id' => $cm->id, 'entryid' => $entryid, 'returnurl' => $returnurlparam,
]);
$PAGE->set_url($baseurl);
$PAGE->set_title(format_string($stage->name) . ' - ' . get_string('signvetpagetitle', 'mod_stage'));
$PAGE->set_heading(format_string($course->fullname));
$PAGE->set_context($context);

if (!$isdeve) {
    echo $OUTPUT->header();
    echo $OUTPUT->heading(get_string('signvetpagetitle', 'mod_stage'));
    echo html_writer::link($backurl, get_string('back'));
    echo html_writer::tag('p', get_string('student', 'mod_stage') . ' : ' . fullname($student), ['class' => 'mt-3']);
    // Le suivi est relu chez Sign.vet à la consultation, la tâche ne le relisant qu'une fois par jour.
    manager::refresh_on_view((int) $entry->id);
    $entry = $DB->get_record('stage_entry', ['id' => $entry->id], '*', MUST_EXIST);
    echo manager::readonly_status($stage, $entry);
    echo $OUTPUT->footer();
    exit;
}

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

// Appels du bandeau de progression, qui répondent en JSON. « process » crée la demande chez
// Sign.vet : c'est la page de suivi qui le déclenche, pour que l'envoi n'attende pas le passage de
// la tâche. « progress » dit où en est cette création. La session est libérée avant les appels au
// service, pour ne pas bloquer les autres pages de l'utilisateur pendant ce temps.
if ($action === 'process' || $action === 'progress') {
    $request = $DB->get_record('stage_signvet_request', ['id' => $requestid, 'entryid' => $entry->id], '*', MUST_EXIST);
    if ($action === 'process') {
        require_sesskey();
        \core\session\manager::write_close();
        if (data_submitted()) {
            manager::advance((int) $request->id);
            $request = $DB->get_record('stage_signvet_request', ['id' => $request->id], '*', MUST_EXIST);
        }
    } else {
        \core\session\manager::write_close();
    }
    header('Content-Type: application/json; charset=utf-8');
    echo json_encode(manager::progress($request));
    exit;
}

if ($action !== '' && data_submitted()) {
    require_sesskey();
    $message = '';
    $type = \core\output\notification::NOTIFY_SUCCESS;
    try {
        if ($action === 'send' || $action === 'sendestablishment') {
            $outcome = manager::send($stage, $entry, $context, (int) $USER->id, $action === 'sendestablishment');
            if ($outcome['queued']) {
                // Demande enregistrée : la page de suivi la crée chez Sign.vet et montre l'avancement.
                redirect($baseurl);
            }
            $message = $outcome['message'];
            $type = $outcome['type'];
        } else {
            $request = $DB->get_record('stage_signvet_request', ['id' => $requestid, 'entryid' => $entry->id], '*', MUST_EXIST);
            if ($action === 'refresh') {
                manager::advance((int) $request->id);
                $message = get_string('signvetrefreshed', 'mod_stage');
            } else if ($action === 'relaunch') {
                $recipientref = required_param('recipient', PARAM_ALPHANUMEXT);
                manager::relaunch($request, $recipientref);
                $message = get_string('signvetrelaunched', 'mod_stage');
                // L'étudiant, responsable de sa convention, est prévenu de la relance.
                foreach (manager::recipients($request) as $recipient) {
                    if (
                        $recipient['ref'] === $recipientref
                            && stage_notify_student_signer_relaunched($stage, $cm, $entry, $recipient)
                    ) {
                        $message = get_string('signvetrelaunchedstudenttold', 'mod_stage');
                    }
                }
            } else if ($action === 'cancel') {
                if (manager::cancel((int) $request->id)) {
                    manager::advance((int) $request->id);
                    $message = get_string('signvetcancelled', 'mod_stage');
                } else if (manager::is_active((int) $request->id)) {
                    // Un autre passage lit la demande en ce moment : l'annulation est reprise par
                    // une tâche plutôt que perdue.
                    \mod_stage\task\signvet_advance::queue((int) $request->id, true);
                    $message = get_string('signvetcancelqueued', 'mod_stage');
                    $type = \core\output\notification::NOTIFY_INFO;
                } else {
                    $message = get_string('errorentrychanged', 'mod_stage');
                    $type = \core\output\notification::NOTIFY_WARNING;
                }
            }
        }
    } catch (api_exception | moodle_exception $e) {
        // Le message d'une erreur du service reprend le début de sa réponse : il est échappé, la
        // notification de redirect() l'affichant tel quel.
        $message = s($e->getMessage());
        $type = \core\output\notification::NOTIFY_ERROR;
    }
    redirect($baseurl, $message, null, $type);
}

// Ouverture du suivi : l'état est relu chez Sign.vet s'il ne l'a pas été récemment, la tâche
// planifiée ne le relisant qu'une fois par jour. Le bouton « Actualiser » force la relecture.
manager::refresh_on_view((int) $entry->id);
$entry = $DB->get_record('stage_entry', ['id' => $entry->id], '*', MUST_EXIST);

$enabled = manager::is_enabled_for($stage);
$conventionstatus = (int) $entry->conventionstatus;
$edited = $conventionstatus === STAGE_CONVENTION_EDITED && (int) $entry->status !== STAGE_STATUS_ANNULE;
$requests = manager::requests((int) $entry->id);
$active = manager::active_request((int) $entry->id);
// Étape 1 signée dont l'envoi à l'établissement reste à refaire : cherchée une seule fois.
$resumable = !$active && $edited ? manager::resumable_parent((int) $entry->id) : null;

// Demandes affichées en détail : la dernière étape 1 et la dernière étape 2 qui en découle.
[$parties, $establishment] = manager::current_requests((int) $entry->id);

// Lignes du tableau des signataires pour une demande.
$recipientrows = function (stdClass $request) use ($baseurl, $OUTPUT): array {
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
            $recipient['mobile'] !== '' ? s($recipient['mobile']) : get_string('signvetnomobile', 'mod_stage'),
            manager::recipient_state_label($recipient),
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

// Création de la demande chez Sign.vet en cours : le bandeau la déclenche, en suit les étapes et
// recharge la page quand elle a abouti ou échoué. Sans lui (page quittée, JavaScript absent), la
// tâche fait le même travail.
$sending = $active ? manager::progress($active) : null;
if ($sending && $sending['running']) {
    $processurl = new moodle_url($baseurl, ['action' => 'process', 'requestid' => $active->id, 'sesskey' => sesskey()]);
    $progressurl = new moodle_url($baseurl, ['action' => 'progress', 'requestid' => $active->id]);
    $doneurl = new moodle_url($baseurl, ['done' => $active->id]);
    echo html_writer::div(
        html_writer::tag(
            'strong',
            html_writer::span('', 'spinner-border spinner-border-sm mr-2 me-2', ['aria-hidden' => 'true'])
                . get_string('signvetprogresstitle', 'mod_stage')
        )
        . html_writer::div(s($sending['label']), 'mt-1', ['data-region' => 'label'])
        . html_writer::div(get_string('signvetprogressinfo', 'mod_stage'), 'small mt-1', ['data-region' => 'info'])
        . html_writer::tag('noscript', html_writer::div(get_string('signvetprogressnojs', 'mod_stage'), 'small mt-1')),
        'alert alert-info',
        [
            'id' => 'stage-signvet-progress',
            'role' => 'status',
            'aria-live' => 'polite',
            'data-process' => $processurl->out(false),
            'data-progress' => $progressurl->out(false),
            'data-done' => $doneurl->out(false),
            'data-slow' => get_string('signvetprogressslow', 'mod_stage'),
        ]
    );
    $PAGE->requires->js_amd_inline(<<<'JS'
require([], function() {
    var box = document.getElementById('stage-signvet-progress');
    if (!box) {
        return;
    }
    var label = box.querySelector('[data-region="label"]');
    var info = box.querySelector('[data-region="info"]');
    var started = Date.now();
    var finished = false;
    var timer = null;
    // Affiche l'étape en cours ; recharge la page dès que la création a abouti ou échoué.
    var update = function(data) {
        if (finished || !data || typeof data.label !== 'string') {
            return;
        }
        label.textContent = data.label;
        if (!data.running) {
            finished = true;
            window.clearInterval(timer);
            window.location.replace(box.dataset.done);
        }
    };
    var read = function(url, options) {
        return window.fetch(url, options).then(function(response) {
            return response.ok ? response.json() : null;
        }).then(update).catch(function() {
            // Réponse perdue : la lecture suivante, ou la tâche, prend le relais.
        });
    };
    timer = window.setInterval(function() {
        if (Date.now() - started > 180000) {
            window.clearInterval(timer);
            info.textContent = box.dataset.slow;
            return;
        }
        read(box.dataset.progress, {credentials: 'same-origin'});
    }, 1500);
    read(box.dataset.process, {method: 'POST', credentials: 'same-origin', body: new URLSearchParams({process: 1})});
});
JS
    );
} else if ($done) {
    // Retour du bandeau : ce qu'il est advenu de l'envoi.
    foreach ($requests as $request) {
        $result = (int) $request->id === $done ? manager::outcome($request) : null;
        if ($result && $result['message'] !== '') {
            echo $OUTPUT->notification($result['message'], $result['type']);
        }
    }
}

// Signataires : ceux de la demande en cours ou de la dernière demande, ou, avant tout envoi, ceux
// qui seront sollicités.
$table = new html_table();
$table->head = [
    get_string('signvetrole', 'mod_stage'),
    get_string('name'),
    get_string('email'),
    get_string('signvetmobile', 'mod_stage'),
    get_string('status'),
    get_string('actions', 'mod_stage'),
];
$table->attributes['class'] = 'generaltable';
$preview = null;
if ($parties && ($active || !$edited || $resumable)) {
    $table->data = $recipientrows($parties);
    if ($establishment) {
        $table->data = array_merge($table->data, $recipientrows($establishment));
    } else if (!manager::includes_establishment($parties)) {
        $establishmentsigner = manager::establishment($stage);
        foreach ($establishmentsigner['signers'] as $signer) {
            $table->data[] = [
                get_string('signvetrole_establishment', 'mod_stage'),
                s(trim($signer['firstname'] . ' ' . $signer['lastname'])),
                s($signer['email']),
                $signer['mobile'] !== '' ? s($signer['mobile']) : get_string('signvetnomobile', 'mod_stage'),
                get_string('signvetestablishmentwaiting', 'mod_stage'),
                '',
            ];
        }
    }
} else if ($enabled && $edited) {
    $preview = manager::signers($stage, $entry);
    foreach (array_merge($preview['signers'], $preview['establishment']) as $signer) {
        $roles = array_map(fn($role) => get_string('signvetrole_' . $role, 'mod_stage'), $signer['roles']);
        $table->data[] = [
            implode(', ', $roles),
            s(trim($signer['firstname'] . ' ' . $signer['lastname'])),
            s($signer['email']),
            $signer['mobile'] !== '' ? s($signer['mobile']) : get_string('signvetnomobile', 'mod_stage'),
            $signer['roles'] === ['establishment'] && $preview['establishment']
                ? get_string('signvetestablishmentlast', 'mod_stage')
                : get_string('signvetrecipientstatus_none', 'mod_stage'),
            '',
        ];
    }
}
if ($table->data) {
    echo $OUTPUT->heading(get_string('signvetsigners', 'mod_stage'), 3);
    // Circuit de la demande affichée ; à défaut de demande, celui que le site réserve au prochain envoi.
    $together = $preview ? !$preview['establishment'] : ($parties && manager::includes_establishment($parties));
    echo html_writer::tag('p', get_string($together ? 'signvetorderinfo_together' : 'signvetorderinfo', 'mod_stage'));
    echo html_writer::table($table);
    echo html_writer::tag('p', get_string('signvetmobileinfo', 'mod_stage'), ['class' => 'small text-muted']);
}

// Dernière erreur de la demande en cours : Sign.vet injoignable, appel refusé...
if ($active && $active->lasterror !== '' && (int) $active->id !== $done) {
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
    if (manager::parent_is_stale((int) $entry->id)) {
        // Le stage a été corrigé depuis que les parties ont signé : leur signature porte sur
        // l'ancien document, qui n'est plus proposé à l'établissement.
        echo $OUTPUT->notification(get_string('signvetparentstale', 'mod_stage'), 'warning');
    }
    if ($resumable) {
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

// Voies de secours, proposées tant que la convention est éditée, demande en cours ou non : générer
// la convention avec son cadre de signatures pour la faire signer à la main, puis déposer la
// convention signée par un autre moyen (papier, autre outil), qui vaut convention signée. Le lien
// de génération, en GET, ne fait que télécharger le PDF : il ne prévient pas l'étudiant (voir
// convention.php, qui ne l'avertit qu'à l'envoi de son propre formulaire).
if ($edited) {
    $generateurl = new moodle_url('/mod/stage/convention.php', [
        'id' => $cm->id, 'entryid' => $entry->id, 'confirmgenerate' => 1, 'withsignatures' => 1,
        'returnurl' => $baseurl->out_as_local_url(false),
    ]);
    echo html_writer::div(
        html_writer::link(
            $generateurl,
            get_string('signvetgeneratepaper', 'mod_stage'),
            ['class' => 'btn btn-secondary mr-1 mb-1']
        )
        . html_writer::link(
            new moodle_url('/mod/stage/convention_sign.php', [
                'id' => $cm->id, 'entryid' => $entry->id, 'paper' => 1, 'returnurl' => $returnurlparam,
            ]),
            get_string('signvetdeposit', 'mod_stage'),
            ['class' => 'btn btn-secondary mb-1']
        )
        . html_writer::div(get_string('signvetgeneratepaperinfo', 'mod_stage'), 'small text-muted mt-1')
        . html_writer::div(get_string('signvetdepositinfo', 'mod_stage'), 'small text-muted mt-1'),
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
        if (manager::needs_proof($request)) {
            // Preuve non rapatriée avec le PDF signé : la tâche la redemande pendant 30 jours, et
            // ce bouton tout de suite.
            $links[] = $OUTPUT->single_button(
                new moodle_url($baseurl, ['action' => 'refresh', 'requestid' => $request->id]),
                get_string('signvetfetchproof', 'mod_stage'),
                'post'
            );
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
