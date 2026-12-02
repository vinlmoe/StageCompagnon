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

namespace mod_stage\local\signvet;

defined('MOODLE_INTERNAL') || die();

global $CFG;
require_once($CFG->libdir . '/filelib.php');

/**
 * Client de l'API Sign.vet (version 1.2), limité aux appels dont le module a besoin : créer une
 * demande de signature, la suivre, relancer, annuler, et récupérer le document signé et sa preuve.
 *
 * Chaque appel est authentifié par l'identifiant de l'éditeur (« shortcut », dans l'adresse) et
 * par un jeton (en-tête Authorization). Les références des demandes, des signataires et des
 * documents sont choisies par l'appelant. Toute réponse autre que 2xx lève une api_exception.
 *
 * @package   mod_stage
 * @copyright 2026 Sébastien Lefebvre
 * @license   http://www.gnu.org/copyleft/gpl.html GNU GPL v3 or later
 */
class client {
    /** @var string Adresse de base de la préproduction. */
    public const URL_PREPROD = 'https://beta-api.sign.vet/api';

    /** @var string Adresse de base de la production. */
    public const URL_PROD = 'https://api.sign.vet/api';

    /** @var string Version de l'API, portée par l'adresse. */
    public const VERSION = 'v1.2';

    /** @var string Adresse de base, sans barre finale. */
    protected string $baseurl;

    /** @var string Identifiant de l'éditeur. */
    protected string $shortcut;

    /** @var string Jeton d'accès. */
    protected string $token;

    /** @var \CurlShareHandle|resource|null Connexions gardées ouvertes d'un appel au suivant. */
    private static $share = null;

    /**
     * Constructeur.
     *
     * @param string $baseurl Adresse de base (URL_PREPROD ou URL_PROD).
     * @param string $shortcut Identifiant de l'éditeur.
     * @param string $token Jeton d'accès.
     */
    public function __construct(string $baseurl, string $shortcut, string $token) {
        $this->baseurl = rtrim($baseurl, '/');
        $this->shortcut = $shortcut;
        $this->token = $token;
    }

    /**
     * Crée une demande de signature (elle reste à l'état CREATED jusqu'à start_transaction()).
     *
     * @param string $ref Référence de la demande.
     * @param array $data Champs de la demande (name, requesterName, useCase...).
     * @return \stdClass Demande créée.
     */
    public function create_transaction(string $ref, array $data): \stdClass {
        return $this->json('PUT', $this->transaction_path($ref), $data);
    }

    /**
     * Ajoute un signataire à une demande.
     *
     * @param string $ref Référence de la demande.
     * @param string $recipientref Référence du signataire.
     * @param array $data Champs du signataire (firstName, lastName, email, signatureType...).
     * @return \stdClass Signataire créé.
     */
    public function add_recipient(string $ref, string $recipientref, array $data): \stdClass {
        return $this->json('PUT', $this->transaction_path($ref) . '/recipients/' . rawurlencode($recipientref), $data);
    }

    /**
     * Ajoute à une demande le document PDF à signer.
     *
     * @param string $ref Référence de la demande.
     * @param string $documentref Référence du document.
     * @param string $filename Nom du fichier.
     * @param string $content Contenu du PDF.
     * @return \stdClass Document créé.
     */
    public function add_document(string $ref, string $documentref, string $filename, string $content): \stdClass {
        [$body, $contenttype] = self::multipart_document($filename, $content);
        $response = $this->send(
            'PUT',
            $this->transaction_path($ref) . '/documents/' . rawurlencode($documentref),
            $body,
            ['Content-Type: ' . $contenttype, 'Accept: application/json']
        );
        return self::decode($response);
    }

    /**
     * Envoie la demande aux signataires.
     *
     * @param string $ref Référence de la demande.
     * @return \stdClass État de la demande.
     */
    public function start_transaction(string $ref): \stdClass {
        return $this->json('POST', $this->transaction_path($ref) . '/start');
    }

    /**
     * Annule une demande envoyée : irréversible, les documents sont supprimés chez Sign.vet.
     *
     * @param string $ref Référence de la demande.
     * @return \stdClass État de la demande.
     */
    public function cancel_transaction(string $ref): \stdClass {
        return $this->json('POST', $this->transaction_path($ref) . '/cancel');
    }

    /**
     * État d'une demande, de ses signataires et de ses documents.
     *
     * @param string $ref Référence de la demande.
     * @return \stdClass
     */
    public function get_transaction(string $ref): \stdClass {
        return $this->json('GET', $this->transaction_path($ref));
    }

    /**
     * Renvoie l'invitation à un signataire qui n'a pas encore signé.
     *
     * @param string $ref Référence de la demande.
     * @param string $recipientref Référence du signataire.
     * @return \stdClass
     */
    public function relaunch_recipient(string $ref, string $recipientref): \stdClass {
        return $this->json(
            'GET',
            $this->transaction_path($ref) . '/recipients/' . rawurlencode($recipientref) . '/relaunch'
        );
    }

    /**
     * Document signé par tous les signataires (disponible 30 jours après la dernière signature).
     *
     * @param string $ref Référence de la demande.
     * @return string Contenu du fichier.
     */
    public function get_response_file(string $ref): string {
        return self::binary($this->send('GET', $this->transaction_path($ref) . '/response-file', null, ['Accept: */*']));
    }

    /**
     * Fichier de preuve de la demande.
     *
     * @param string $ref Référence de la demande.
     * @return string Contenu du fichier.
     */
    public function get_proof_file(string $ref): string {
        return self::binary($this->send('GET', $this->transaction_path($ref) . '/proof-file', null, ['Accept: */*']));
    }

    /**
     * Supprime chez Sign.vet le document signé d'une demande (la preuve y reste).
     *
     * @param string $ref Référence de la demande.
     * @return void
     */
    public function delete_response_file(string $ref): void {
        $this->send('DELETE', $this->transaction_path($ref) . '/response-file', null, ['Accept: application/json']);
    }

    /**
     * Corps « multipart/form-data » de l'envoi d'un document : les métadonnées au format JSON
     * (partie « meta-data »), puis le fichier (partie « file-data »). Composé à la main, chaque
     * partie devant porter son propre type de contenu.
     *
     * @param string $filename Nom du fichier.
     * @param string $content Contenu du PDF.
     * @return string[] Corps de la requête et valeur de son en-tête Content-Type.
     */
    public static function multipart_document(string $filename, string $content): array {
        $boundary = '----stage' . bin2hex(random_bytes(16));
        $safename = str_replace(['"', "\r", "\n", '\\'], '', $filename);
        $metadata = json_encode(['filename' => $safename, 'documentType' => 'DOCUMENT'], JSON_UNESCAPED_UNICODE);
        $body = "--$boundary\r\n"
            . "Content-Disposition: form-data; name=\"meta-data\"\r\n"
            . "Content-Type: application/json\r\n\r\n"
            . $metadata . "\r\n"
            . "--$boundary\r\n"
            . "Content-Disposition: form-data; name=\"file-data\"; filename=\"$safename\"\r\n"
            . "Content-Type: application/pdf\r\n\r\n"
            . $content . "\r\n"
            . "--$boundary--\r\n";
        return [$body, 'multipart/form-data; boundary=' . $boundary];
    }

    /**
     * Contenu d'un fichier renvoyé par le service. La description de l'API n'indique pas s'il est
     * transmis tel quel ou encodé en base64 (éventuellement entre guillemets) : les deux sont
     * acceptés, un contenu qui commence déjà par la signature d'un PDF ou d'une archive étant
     * rendu tel quel.
     *
     * @param string $body Corps de la réponse.
     * @return string
     */
    public static function binary(string $body): string {
        if (self::file_extension($body) !== 'bin') {
            return $body;
        }
        $candidate = trim($body);
        if (strlen($candidate) >= 2 && $candidate[0] === '"' && substr($candidate, -1) === '"') {
            $candidate = stripcslashes(substr($candidate, 1, -1));
        }
        $decoded = base64_decode($candidate, true);
        if ($decoded !== false && $decoded !== '' && self::file_extension($decoded) !== 'bin') {
            return $decoded;
        }
        return $body;
    }

    /**
     * Extension correspondant au début d'un contenu : pdf, zip, ou bin si le format est inconnu.
     *
     * @param string $content
     * @return string
     */
    public static function file_extension(string $content): string {
        if (strncmp($content, '%PDF-', 5) === 0) {
            return 'pdf';
        }
        if (strncmp($content, "PK\x03\x04", 4) === 0) {
            return 'zip';
        }
        return 'bin';
    }

    /**
     * Chemin d'une demande, à partir de l'adresse de base.
     *
     * @param string $ref Référence de la demande.
     * @return string
     */
    protected function transaction_path(string $ref): string {
        return '/public/' . self::VERSION . '/from/' . rawurlencode($this->shortcut)
            . '/sign/transactions/' . rawurlencode($ref);
    }

    /**
     * Appel dont la requête et la réponse sont au format JSON.
     *
     * @param string $method Méthode HTTP.
     * @param string $path Chemin, à partir de l'adresse de base.
     * @param array|null $data Corps de la requête, ou null.
     * @return \stdClass Réponse décodée (objet vide si la réponse n'a pas de corps).
     */
    protected function json(string $method, string $path, ?array $data = null): \stdClass {
        $headers = ['Accept: application/json'];
        $body = null;
        if ($data !== null) {
            $headers[] = 'Content-Type: application/json';
            $body = json_encode($data, JSON_UNESCAPED_UNICODE | JSON_UNESCAPED_SLASHES);
        }
        return self::decode($this->send($method, $path, $body, $headers));
    }

    /**
     * Décode une réponse JSON sans rien exiger de son contenu : l'API évolue sans changer de
     * version, et un champ nouveau ou absent ne doit pas faire échouer l'appel.
     *
     * @param string $response
     * @return \stdClass
     */
    protected static function decode(string $response): \stdClass {
        $decoded = json_decode($response);
        return is_object($decoded) ? $decoded : new \stdClass();
    }

    /**
     * Envoie une requête et rend le corps de la réponse. Seul point de sortie vers le réseau : les
     * tests le remplacent.
     *
     * @param string $method Méthode HTTP.
     * @param string $path Chemin, à partir de l'adresse de base.
     * @param string|null $body Corps de la requête.
     * @param string[] $headers En-têtes, hors authentification.
     * @return string Corps de la réponse.
     * @throws api_exception Si la requête n'aboutit pas ou si la réponse n'est pas 2xx.
     */
    protected function send(string $method, string $path, ?string $body, array $headers): string {
        $curl = new \curl();
        $curl->setHeader(array_merge($headers, ['Authorization: Bearer ' . $this->token]));
        $options = [
            'CURLOPT_CUSTOMREQUEST' => $method,
            'CURLOPT_CONNECTTIMEOUT' => 15,
            'CURLOPT_TIMEOUT' => 90,
            'CURLOPT_FOLLOWLOCATION' => 0,
        ];
        $share = self::share();
        if ($share) {
            $options['CURLOPT_SHARE'] = $share;
        }
        $url = $this->baseurl . $path;
        if ($method === 'GET') {
            $response = $curl->get($url, [], $options);
        } else {
            $response = $curl->post($url, $body ?? '', $options);
        }
        $info = $curl->get_info();
        $httpcode = (int) ($info['http_code'] ?? 0);
        if ($curl->get_errno() || $httpcode === 0) {
            throw new api_exception(0, (string) ($curl->error ?: $response));
        }
        if ($httpcode < 200 || $httpcode >= 300) {
            throw new api_exception($httpcode, (string) $response);
        }
        return (string) $response;
    }

    /**
     * Connexions partagées par tous les appels du passage. La classe curl de Moodle ouvre une
     * connexion par requête ; or créer une demande en prend une dizaine, toutes vers le même
     * service. Partagées, la connexion et sa négociation TLS ne sont établies qu'une fois.
     *
     * @return \CurlShareHandle|resource|null Null si la version de cURL ne le permet pas.
     */
    private static function share() {
        if (self::$share === null && defined('CURL_LOCK_DATA_CONNECT')) {
            $share = curl_share_init();
            // Le partage des connexions peut être refusé par une bibliothèque cURL ancienne :
            // on s'en passe alors, sans rien partager d'autre.
            if (curl_share_setopt($share, CURLSHOPT_SHARE, CURL_LOCK_DATA_CONNECT)) {
                curl_share_setopt($share, CURLSHOPT_SHARE, CURL_LOCK_DATA_SSL_SESSION);
                curl_share_setopt($share, CURLSHOPT_SHARE, CURL_LOCK_DATA_DNS);
                self::$share = $share;
            } else {
                self::$share = false;
            }
        }
        return self::$share ?: null;
    }
}
