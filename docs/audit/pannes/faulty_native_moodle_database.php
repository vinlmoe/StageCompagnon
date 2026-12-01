<?php
// Pilote d'injection de pannes : PostgreSQL, plus un compteur d'écritures qui peut tracer chaque
// écriture (table, dans une transaction ou non) et arrêter le processus à la k-ième.
//
// Ligne de commande : FAULT_AT=k FAULT_MODE=kill|exit|throw [FAULT_TRACE=fichier], ou faulty_arm().
// Web : fichier <dataroot>/fault.json {"match":"/mod/stage/x.php","at":k,"mode":"exit","post":true},
// consommé par la première requête qui correspond.
defined('MOODLE_INTERNAL') || die();
require_once(__DIR__ . '/pgsql_native_moodle_database.php');

class faulty_native_moodle_database extends pgsql_native_moodle_database {
    public static $at = 0;
    public static $mode = 'kill';
    public static $count = 0;
    public static $trace = '';
    public static $tag = '';
    public static $armed = false;
    public static $ignore = ['sessions', 'logstore_standard_log', 'user_lastaccess', 'cache_flags', 'log_queries',
        'task_scheduled', 'task_adhoc', 'task_log', 'lock_db', 'user_preferences', 'config', 'config_plugins',
        'config_log', 'user_private_key', 'external_tokens'];
    private static $webchecked = false;
    private static $rid = '';
    private static function rid() {
        return self::$rid ?: (self::$rid = uniqid());
    }

    public function get_dbfamily() {
        return 'postgres';
    }
    protected function get_dbtype() {
        return 'pgsql';
    }

    public static function arm($at, $mode = 'kill', $trace = '', $tag = '') {
        self::$at = (int) $at;
        self::$mode = $mode;
        self::$count = 0;
        self::$trace = $trace;
        self::$tag = $tag;
        self::$armed = true;
    }
    public static function disarm() {
        self::$armed = false;
        return self::$count;
    }

    private static function init() {
        global $CFG;
        if (self::$webchecked) {
            return;
        }
        self::$webchecked = true;
        if (getenv('FAULT_AT') !== false || getenv('FAULT_TRACE') !== false) {
            self::arm((int) getenv('FAULT_AT'), getenv('FAULT_MODE') ?: 'kill', (string) getenv('FAULT_TRACE'),
                (string) getenv('FAULT_TAG'));
            return;
        }
        if (PHP_SAPI === 'cli' || empty($CFG->dataroot)) {
            return;
        }
        $script = $_SERVER['SCRIPT_NAME'] ?? '';
        $post = ($_SERVER['REQUEST_METHOD'] ?? '') === 'POST';
        $tracefile = $CFG->dataroot . '/fault-trace.on';
        if (is_file($tracefile) && strpos($script, '/mod/') === 0) {
            $action = $_REQUEST['action'] ?? ($_REQUEST['op'] ?? '');
            self::arm(0, 'none', $CFG->dataroot . '/fault-trace.jsonl',
                ($post ? 'POST ' : 'GET ') . $script . (is_string($action) && $action !== '' ? '?action=' . $action : ''));
        }
        $file = $CFG->dataroot . '/fault.json';
        if (is_file($file)) {
            $spec = json_decode((string) @file_get_contents($file), true);
            if ($spec && strpos($script, $spec['match']) !== false && (empty($spec['post']) || $post)
                    && @rename($file, $file . '.used')) {
                self::arm($spec['at'], $spec['mode'] ?? 'exit', $CFG->dataroot . '/fault-trace.jsonl',
                    'FAULT ' . $script);
            }
        }
    }

    protected function query_start($sql, ?array $params, $type, $extrainfo = null) {
        if ($type === SQL_QUERY_INSERT || $type === SQL_QUERY_UPDATE) {
            self::init();
            if (self::$armed && preg_match('/^\s*(INSERT INTO|UPDATE|DELETE FROM)\s+"?(\w+)/i', $sql, $m)) {
                $table = preg_replace('/^' . preg_quote($this->prefix, '/') . '/', '', $m[2]);
                if (!in_array($table, self::$ignore)) {
                    self::$count++;
                    $hit = self::$at > 0 && self::$count === self::$at;
                    if (self::$trace !== '') {
                        file_put_contents(self::$trace, json_encode(['pid' => getmypid(), 'rid' => self::rid(), 'tag' => self::$tag,
                            'n' => self::$count, 'verb' => strtoupper($m[1][0]), 'table' => $table,
                            'tx' => $this->is_transaction_started() ? 1 : 0, 'hit' => $hit ? self::$mode : '']) . "\n",
                            FILE_APPEND | LOCK_EX);
                    }
                    if ($hit) {
                        self::$armed = false;
                        if (self::$mode === 'kill') {
                            posix_kill(getmypid(), SIGKILL);
                        } else if (self::$mode === 'exit') {
                            exit(1);
                        } else if (self::$mode === 'throw') {
                            throw new dml_write_exception('panne injectée', $sql, $params);
                        }
                    }
                }
            }
        }
        parent::query_start($sql, $params, $type, $extrainfo);
    }
}
