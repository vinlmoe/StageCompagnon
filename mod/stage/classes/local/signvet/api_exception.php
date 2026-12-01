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

/**
 * Échec d'un appel à l'API Sign.vet : code HTTP, corps de la réponse et, s'il y figure, code
 * d'erreur du service (« 07-01-903 »...).
 *
 * @package   mod_stage
 * @copyright 2026 Sébastien Lefebvre
 * @license   http://www.gnu.org/copyleft/gpl.html GNU GPL v3 or later
 */
class api_exception extends \moodle_exception {
    /** @var int Code HTTP de la réponse ; 0 si la requête n'a pas abouti (réseau, délai). */
    public int $httpcode;

    /** @var string Corps de la réponse, tronqué. */
    public string $responsebody;

    /**
     * Constructeur.
     *
     * @param int $httpcode Code HTTP, 0 si la requête n'a pas abouti.
     * @param string $responsebody Corps de la réponse ou message de l'erreur réseau.
     */
    public function __construct(int $httpcode, string $responsebody) {
        $this->httpcode = $httpcode;
        $this->responsebody = \core_text::substr($responsebody, 0, 1000);
        parent::__construct('signveterrorapi', 'mod_stage', '', (object) [
            'code' => $httpcode,
            'detail' => $this->summary(),
        ]);
    }

    /**
     * Codes d'erreur Sign.vet cités dans la réponse (deux chiffres, deux chiffres, trois chiffres).
     *
     * @return string[]
     */
    public function service_codes(): array {
        preg_match_all('/\b\d{2}-\d{2}-\d{3}\b/', $this->responsebody, $matches);
        return array_values(array_unique($matches[0]));
    }

    /**
     * Indique si la réponse cite l'un des codes d'erreur donnés.
     *
     * @param string ...$codes
     * @return bool
     */
    public function has_service_code(string ...$codes): bool {
        return array_intersect($codes, $this->service_codes()) !== [];
    }

    /**
     * Une nouvelle tentative a-t-elle des chances d'aboutir ? Oui pour une panne du réseau ou du
     * service (pas de réponse, 429, 5xx), non pour une requête refusée (4xx).
     *
     * @return bool
     */
    public function is_transient(): bool {
        return $this->httpcode === 0 || $this->httpcode === 408 || $this->httpcode === 429 || $this->httpcode >= 500;
    }

    /**
     * Résumé lisible de l'erreur : le champ « detail » ou « title » de la réponse si elle est au
     * format JSON, son début sinon.
     *
     * @return string
     */
    public function summary(): string {
        $decoded = json_decode($this->responsebody);
        if (is_object($decoded)) {
            foreach (['detail', 'title', 'message'] as $field) {
                if (!empty($decoded->$field) && is_string($decoded->$field)) {
                    return \core_text::substr($decoded->$field, 0, 300);
                }
            }
        }
        return \core_text::substr(trim($this->responsebody), 0, 300);
    }
}
