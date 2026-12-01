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

namespace mod_stage;

use mod_stage\local\signvet\api_exception;
use mod_stage\local\signvet\client;

/**
 * Faux service Sign.vet pour les tests : garde les demandes en mémoire et répond comme l'API
 * décrite par sa documentation (états, codes d'erreur), sans aucun appel au réseau. Les tests
 * font signer, refuser ou expirer les demandes, et provoquent des pannes.
 *
 * @package   mod_stage
 * @copyright 2026 Sébastien Lefebvre
 * @license   http://www.gnu.org/copyleft/gpl.html GNU GPL v3 or later
 */
class fake_signvet_client extends client {
    /** @var array[] Demandes, indexées par référence. */
    public array $transactions = [];

    /** @var string[] Appels reçus (« MÉTHODE chemin »), dans l'ordre. */
    public array $calls = [];

    /** @var array[] Pannes à venir : code HTTP, corps, et si l'appel est appliqué malgré tout. */
    public array $failures = [];

    /** @var bool Rend les fichiers encodés en base64 plutôt que tels quels. */
    public bool $base64 = false;

    /** @var int Nombre d'appels à laisser passer avant la première panne. */
    public int $failafter = 0;

    /**
     * Constructeur.
     */
    public function __construct() {
        parent::__construct('https://sign.invalid/api', 'essai', 'jeton');
    }

    /**
     * Programme une panne pour un prochain appel.
     *
     * @param int $httpcode Code HTTP (0 : pas de réponse).
     * @param bool $applied L'appel est appliqué chez le service, mais sa réponse est perdue.
     * @param int $after Nombre d'appels à laisser passer avant la panne.
     * @return void
     */
    public function fail_next(int $httpcode = 503, bool $applied = false, int $after = 0): void {
        $this->failures[] = ['code' => $httpcode, 'applied' => $applied];
        $this->failafter = $after;
    }

    /**
     * Fait signer un signataire, ou tous ceux d'une demande. La demande est signée quand tous ont signé.
     *
     * @param string $ref Référence de la demande.
     * @param string|null $email Signataire, ou null pour tous.
     * @return void
     */
    public function sign(string $ref, ?string $email = null): void {
        foreach ($this->transactions[$ref]['recipients'] as $recipientref => $recipient) {
            if ($email === null || $recipient['email'] === $email) {
                $this->transactions[$ref]['recipients'][$recipientref]['status'] = 'COMPLETED';
            }
        }
        $statuses = array_column($this->transactions[$ref]['recipients'], 'status');
        if (array_unique($statuses) === ['COMPLETED']) {
            $this->transactions[$ref]['status'] = 'COMPLETED';
        }
    }

    /**
     * Fait refuser un signataire : la demande est refusée.
     *
     * @param string $ref Référence de la demande.
     * @param string $email Signataire.
     * @param string $message Motif.
     * @return void
     */
    public function refuse(string $ref, string $email, string $message): void {
        foreach ($this->transactions[$ref]['recipients'] as $recipientref => $recipient) {
            if ($recipient['email'] === $email) {
                $this->transactions[$ref]['recipients'][$recipientref]['status'] = 'REFUSED';
                $this->transactions[$ref]['recipients'][$recipientref]['refusalMessage'] = $message;
            }
        }
        $this->transactions[$ref]['status'] = 'REFUSED';
    }

    /**
     * Références des demandes reçues, dans l'ordre de leur création.
     *
     * @return string[]
     */
    public function refs(): array {
        return array_keys($this->transactions);
    }

    /**
     * Courriels des signataires d'une demande.
     *
     * @param string $ref
     * @return string[]
     */
    public function emails(string $ref): array {
        return array_values(array_column($this->transactions[$ref]['recipients'], 'email'));
    }

    /**
     * Répond à un appel comme le ferait le service.
     *
     * @param string $method
     * @param string $path
     * @param string|null $body
     * @param string[] $headers
     * @return string
     */
    protected function send(string $method, string $path, ?string $body, array $headers): string {
        $this->calls[] = $method . ' ' . $path;
        $failure = null;
        if ($this->failures) {
            if ($this->failafter > 0) {
                $this->failafter--;
            } else {
                $failure = array_shift($this->failures);
            }
        }
        if ($failure && !$failure['applied']) {
            throw new api_exception($failure['code'], 'Service indisponible');
        }
        $response = $this->handle($method, $path, (string) $body);
        if ($failure) {
            throw new api_exception($failure['code'], 'Réponse perdue');
        }
        return $response;
    }

    /**
     * Traite un appel.
     *
     * @param string $method
     * @param string $path
     * @param string $body
     * @return string
     */
    private function handle(string $method, string $path, string $body): string {
        $prefix = '#^/public/v1\.2/from/essai/sign/transactions/([^/]+)';
        if (preg_match($prefix . '$#', $path, $m)) {
            $ref = $m[1];
            if ($method === 'PUT') {
                if (isset($this->transactions[$ref])) {
                    $this->error('07-01-903 - La référence externe a déjà été associée à une autre transaction');
                }
                $this->transactions[$ref] = [
                    'status' => 'CREATED', 'data' => json_decode($body, true), 'recipients' => [], 'documents' => [],
                    'responsedeleted' => false,
                ];
                return json_encode(['transactionExternalReference' => $ref, 'status' => 'CREATED']);
            }
            return $this->details($ref);
        }
        if (preg_match($prefix . '/recipients/([^/]+)$#', $path, $m)) {
            [, $ref, $recipientref] = $m;
            $data = json_decode($body, true);
            if (isset($this->transactions[$ref]['recipients'][$recipientref])) {
                $this->error('08-01-903 - Un destinataire avec la même référence externe est déjà associé à la transaction');
            }
            if (in_array($data['email'], $this->emails($ref), true)) {
                $this->error('08-01-001 - Un destinataire avec le même email est déjà associé à la transaction');
            }
            $this->transactions[$ref]['recipients'][$recipientref] = $data + ['status' => 'CREATED', 'refusalMessage' => ''];
            return json_encode(['recipientExternalReference' => $recipientref, 'status' => 'CREATED']);
        }
        if (preg_match($prefix . '/recipients/([^/]+)/relaunch$#', $path, $m)) {
            if ($this->transactions[$m[1]]['status'] !== 'SENT') {
                $this->error('08-05-001 - La transaction n\'est pas dans le statut attendu');
            }
            $this->transactions[$m[1]]['recipients'][$m[2]]['relaunches'] =
                ($this->transactions[$m[1]]['recipients'][$m[2]]['relaunches'] ?? 0) + 1;
            return json_encode(['succeed' => true]);
        }
        if (preg_match($prefix . '/documents/([^/]+)$#', $path, $m)) {
            [, $ref, $documentref] = $m;
            if (isset($this->transactions[$ref]['documents'][$documentref])) {
                $this->error('10-01-903 - Un document avec la même référence externe est déjà associé à la transaction');
            }
            $start = strpos($body, "Content-Type: application/pdf\r\n\r\n") + strlen("Content-Type: application/pdf\r\n\r\n");
            $end = strrpos($body, "\r\n--");
            $this->transactions[$ref]['documents'][$documentref] = substr($body, $start, $end - $start);
            return json_encode(['documentExternalReference' => $documentref]);
        }
        if (preg_match($prefix . '/start$#', $path, $m)) {
            if ($this->transactions[$m[1]]['status'] !== 'CREATED') {
                $this->error('07-05-001 - La transaction doit être au statut \'Créée\'');
            }
            $this->transactions[$m[1]]['status'] = 'SENT';
            foreach (array_keys($this->transactions[$m[1]]['recipients']) as $recipientref) {
                $this->transactions[$m[1]]['recipients'][$recipientref]['status'] = 'REQUESTED';
            }
            return $this->details($m[1]);
        }
        if (preg_match($prefix . '/cancel$#', $path, $m)) {
            if ($this->transactions[$m[1]]['status'] !== 'SENT') {
                $this->error('07-05-005 - La transaction doit être au statut \'Envoyée\' pour pouvoir être annulée');
            }
            $this->transactions[$m[1]]['status'] = 'CANCELLED';
            return $this->details($m[1]);
        }
        if (preg_match($prefix . '/(response|proof)-file$#', $path, $m)) {
            [, $ref, $kind] = $m;
            if ($method === 'DELETE') {
                $this->transactions[$ref]['responsedeleted'] = true;
                return '';
            }
            if ($this->transactions[$ref]['status'] !== 'COMPLETED') {
                $this->error('Entity not found', 404);
            }
            $content = $kind === 'response'
                ? reset($this->transactions[$ref]['documents']) . "\n%signé " . implode(',', $this->emails($ref))
                : '%PDF-1.4 preuve ' . $ref;
            return $this->base64 ? base64_encode($content) : $content;
        }
        $this->error('Chemin inconnu : ' . $path, 404);
    }

    /**
     * État d'une demande, au format de l'API.
     *
     * @param string $ref
     * @return string
     */
    private function details(string $ref): string {
        if (!isset($this->transactions[$ref])) {
            $this->error('Entity not found', 404);
        }
        $recipients = [];
        foreach ($this->transactions[$ref]['recipients'] as $recipientref => $recipient) {
            $recipients[] = [
                'recipientExternalReference' => $recipientref,
                'email' => $recipient['email'],
                'status' => $recipient['status'],
                'refusalMessage' => $recipient['refusalMessage'],
                'date' => '2026-12-01T10:00:00Z',
            ];
        }
        return json_encode([
            'transactionExternalReference' => $ref,
            'status' => $this->transactions[$ref]['status'],
            'recipients' => $recipients,
            'champInconnu' => 'ignoré',
        ]);
    }

    /**
     * Répond par une erreur.
     *
     * @param string $detail
     * @param int $httpcode
     * @return void
     */
    private function error(string $detail, int $httpcode = 400): void {
        throw new api_exception($httpcode, json_encode(['status' => $httpcode, 'detail' => $detail]));
    }
}
