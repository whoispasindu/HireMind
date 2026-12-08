<?php
declare(strict_types=1);

$localConfig = is_file(__DIR__ . '/config.local.php') ? (array) require __DIR__ . '/config.local.php' : [];

function config_value(string $key, string $default, array $local): string
{
    $env = getenv('HIREMIND_' . strtoupper($key));
    if ($env !== false) {
        return $env;
    }
    return isset($local[$key]) ? (string) $local[$key] : $default;
}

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
define('APP_ROOT', dirname(__DIR__));            
define('BASE_URL', rtrim(config_value('base_url', detect_base_url(APP_ROOT), $localConfig), '/'));
define('APP_DEBUG', config_value('debug', '0', $localConfig) === '1');

define('DB_HOST', config_value('db_host', '127.0.0.1', $localConfig));
define('DB_PORT', config_value('db_port', '3306', $localConfig));
define('DB_NAME', config_value('db_name', 'hiremind_db', $localConfig));
define('DB_USER', config_value('db_user', 'hiremind_app', $localConfig));
define('DB_PASS', config_value('db_pass', 'HireMind@Local1', $localConfig));

date_default_timezone_set('Asia/Colombo');
