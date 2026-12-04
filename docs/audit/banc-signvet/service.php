<?php
// Faux service Sign.vet du banc d'essai (voir README.md) : celui des tests du module, dont l'état
// est gardé dans le dossier de données de Moodle pour être partagé par les pages web, les tâches et
// les commandes de ctl.php. Inclus à la fin du config.php du site de banc, jamais en production.
defined('MOODLE_INTERNAL') || die();

require_once($CFG->dirroot . '/mod/stage/tests/fixtures/fake_signvet_client.php');

/**
 * Faux service persistant : chaque appel relit l'état, l'applique et l'enregistre.
 */
class bench_signvet_client extends \mod_stage\fake_signvet_client {
    /** @var string[] Propriétés gardées d'un appel à l'autre. */
    private const FIELDS = ['transactions', 'calls', 'failures', 'base64', 'failafter'];

    /**
     * Fichier d'état.
     *
     * @return string
     */
    public static function file(): string {
        global $CFG;
        return $CFG->dataroot . '/banc_signvet_service.ser';
    }

    /**
     * Relit l'état enregistré.
     *
     * @return void
     */
    public function load(): void {
        $state = file_exists(self::file()) ? unserialize(file_get_contents(self::file())) : [];
        foreach (self::FIELDS as $field) {
            if (array_key_exists($field, $state)) {
                $this->$field = $state[$field];
            }
        }
    }

    /**
     * Enregistre l'état.
     *
     * @return void
     */
    public function save(): void {
        $state = [];
        foreach (self::FIELDS as $field) {
            $state[$field] = $this->$field;
        }
        file_put_contents(self::file(), serialize($state), LOCK_EX);
    }

    /**
     * Traite un appel sur l'état enregistré.
     *
     * @param string $method
     * @param string $path
     * @param string|null $body
     * @param string[] $headers
     * @return string
     */
    protected function send(string $method, string $path, ?string $body, array $headers): string {
        $this->load();
        try {
            return parent::send($method, $path, $body, $headers);
        } finally {
            $this->save();
        }
    }
}

\mod_stage\local\signvet\manager::set_client(new bench_signvet_client());
