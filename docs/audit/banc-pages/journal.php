<?php
// Journal des requêtes SQL de chaque page du module, à inclure dans le config.php du Moodle de
// mesure, juste avant require_once(__DIR__ . '/lib/setup.php') :
//
//     require('/chemin/vers/docs/audit/banc-pages/journal.php');
//
// et une ligne à ajouter au début de moodle_database::query_start() (lib/dml/moodle_database.php) :
//
//     if (isset($GLOBALS['QLOG'])) { $GLOBALS['QLOG'][] = $sql; }
//
// Chaque requête HTTP servie par le serveur intégré de PHP ajoute une ligne JSON au fichier
// QLOGFILE : adresse, nombre de requêtes, durée, mémoire et requêtes répétées au moins trois fois
// (à leurs paramètres près), signe d'une lecture ligne par ligne.
if (php_sapi_name() === 'cli-server') {
    $GLOBALS['QLOG'] = [];
    $GLOBALS['QT0'] = microtime(true);
    register_shutdown_function(function () {
        $uri = $_SERVER['REQUEST_URI'] ?? '';
        if (strpos($uri, '/mod/stage') !== 0) {
            return;
        }
        $counts = [];
        foreach ($GLOBALS['QLOG'] as $sql) {
            $key = preg_replace('/\s+/', ' ', $sql);
            $key = preg_replace('/\$\d+(, ?\$\d+)*/', '?', $key);
            $key = preg_replace('/(:\w+?)\d+/', '$1N', $key);
            $counts[$key] = ($counts[$key] ?? 0) + 1;
        }
        arsort($counts);
        $repeated = array_filter($counts, function ($count) {
            return $count >= 3;
        });
        file_put_contents(getenv('QLOGFILE') ?: 'qlog.jsonl', json_encode([
            'uri' => $uri,
            'q' => count($GLOBALS['QLOG']),
            'ms' => round(1000 * (microtime(true) - $GLOBALS['QT0'])),
            'mem' => round(memory_get_peak_usage() / 1048576, 1),
            'rep' => (object) array_slice($repeated, 0, 25, true),
        ], JSON_UNESCAPED_UNICODE) . "\n", FILE_APPEND | LOCK_EX);
    });
}
