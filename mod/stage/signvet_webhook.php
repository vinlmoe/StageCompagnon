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
 * Point de notification de Sign.vet : le service y signale qu'une demande de signature ou l'un de
 * ses signataires a changé d'état.
 *
 * Page sans connexion, appelée par le service. Elle n'accepte que les appels qui portent le secret
 * paramétré sur le site, ne retient du message que la référence de la demande, et ne fait rien
 * d'autre que mettre en file la relecture de cette demande : l'état est toujours relu chez Sign.vet
 * par un appel authentifié, jamais cru sur la foi du message.
 *
 * @package   mod_stage
 * @copyright 2026 Sébastien Lefebvre
 * @license   http://www.gnu.org/copyleft/gpl.html GNU GPL v3 or later
 */

define('NO_MOODLE_COOKIES', true);
define('NO_DEBUG_DISPLAY', true);

// phpcs:ignore moodle.Files.RequireLogin.Missing -- Appel de serveur à serveur, authentifié par un secret en en-tête.
require(__DIR__ . '/../../config.php');

use mod_stage\local\signvet\manager;

$secret = trim((string) get_config('mod_stage', 'signvetwebhooksecret'));
if (!manager::is_configured() || $secret === '') {
    http_response_code(404);
    die();
}
$headerkey = 'HTTP_' . strtoupper(str_replace('-', '_', manager::WEBHOOK_HEADER));
$received = (string) ($_SERVER[$headerkey] ?? '');
if (!hash_equals($secret, $received)) {
    http_response_code(403);
    die();
}

$payload = json_decode((string) file_get_contents('php://input'));
$ref = is_object($payload) && isset($payload->transactionExternalRef) && is_string($payload->transactionExternalRef)
    ? clean_param($payload->transactionExternalRef, PARAM_ALPHANUMEXT) : '';
if ($ref !== '') {
    $requestid = $DB->get_field('stage_signvet_request', 'id', ['externalref' => $ref]);
    if ($requestid) {
        // La relecture immédiate ignore le délai entre deux lectures de la tâche planifiée.
        \mod_stage\task\signvet_advance::queue((int) $requestid);
    }
}
// Même réponse que la référence soit connue ou non : l'appelant n'apprend rien sur les demandes.
http_response_code(204);
