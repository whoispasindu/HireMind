<?php
/**
 * HireMind — includes/config.php
 * Purpose : Application settings with XAMPP defaults. Any value can be overridden by an
 *           environment variable (HIREMIND_<KEY>) or by an optional, uncommitted
 *           includes/config.local.php that returns an array, e.g. ['base_url' => ''].
 * Owner   : Area A. AI note: generated with Claude Code (Opus 5.5); reviewed by the team.
 */
declare(strict_types=1);

$localConfig = is_file(__DIR__ . '/config.local.php') ? (array) require __DIR__ . '/config.local.php' : [];

/** Reads one setting: environment variable first, then config.local.php, then the default. */
function config_value(string $key, string $default, array $local): string
{
    $env = getenv('HIREMIND_' . strtoupper($key));
    if ($env !== false) {
        return $env;
    }
    return isset($local[$key]) ? (string) $local[$key] : $default;
}

/**
 * Works out the app's URL path from the running script, so the project folder can have any name
 * (e.g. "HireMind" locally, "pusl2019-hiremind" after a GitHub clone, or '' with `php -S … -t app`).
 * Example: SCRIPT_FILENAME …/htdocs/HireMind/app/client/project.php and SCRIPT_NAME
 * /HireMind/app/client/project.php → the part after the app folder is /client/project.php → '/HireMind/app'.
 */
function detect_base_url(string $appRoot): string
{
    $file = str_replace('\\', '/', (string) (realpath($_SERVER['SCRIPT_FILENAME'] ?? '') ?: ''));
    $root = str_replace('\\', '/', $appRoot);
    $name = (string) ($_SERVER['SCRIPT_NAME'] ?? '');
    if ($file === '' || $name === '' || stripos($file, $root) !== 0) {
        return '/HireMind/app';                       // CLI or unusual server: the XAMPP default
    }
    $relative = substr($file, strlen($root));          // e.g. /client/project.php
    return rtrim(substr($name, 0, strlen($name) - strlen($relative)), '/');
}

define('APP_NAME', 'HireMind');
define('APP_ROOT', dirname(__DIR__));            // …/app
// Detected automatically; can still be forced with HIREMIND_BASE_URL or config.local.php ['base_url' => …].
define('BASE_URL', rtrim(config_value('base_url', detect_base_url(APP_ROOT), $localConfig), '/'));
// Off by default (no internal details shown to users). Turn on with HIREMIND_DEBUG=1 or ['debug' => '1'].
define('APP_DEBUG', config_value('debug', '0', $localConfig) === '1');

// Least-privilege account created by database/07_privileges.sql (local demo credential; the import creates it with this password).
define('DB_HOST', config_value('db_host', '127.0.0.1', $localConfig));
define('DB_PORT', config_value('db_port', '3306', $localConfig));
define('DB_NAME', config_value('db_name', 'hiremind_db', $localConfig));
define('DB_USER', config_value('db_user', 'hiremind_app', $localConfig));
define('DB_PASS', config_value('db_pass', 'HireMind@Local1', $localConfig));

date_default_timezone_set('Asia/Colombo');
