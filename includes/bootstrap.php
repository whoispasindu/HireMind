<?php
/**
 * HireMind — includes/bootstrap.php
 * Purpose : Loaded first by every page. Loads settings and helpers, installs error handling,
 *           starts a hardened session and provides the shared PDO connection (db()).
 * Owner   : Area A. AI note: generated with Claude Code (Opus 5.5); reviewed by the team.
 */
declare(strict_types=1);

require_once __DIR__ . '/config.php';
require_once __DIR__ . '/helpers.php';
require_once __DIR__ . '/csrf.php';
require_once __DIR__ . '/auth.php';
require_once __DIR__ . '/ui.php';

error_reporting(E_ALL);
ini_set('display_errors', APP_DEBUG ? '1' : '0');
ini_set('log_errors', '1');

// Any uncaught error shows a friendly page instead of a stack trace (details go to the PHP log).
set_exception_handler(static function (Throwable $e): void {
    error_log('[HireMind] ' . $e);
    http_response_code(500);
    $message = APP_DEBUG ? $e->getMessage() : 'Something went wrong on our side. Please try again.';
    require APP_ROOT . '/includes/error_page.php';
    exit;
});

session_name('HIREMIND');
session_set_cookie_params([
    'lifetime' => 0,
    'path'     => BASE_URL === '' ? '/' : BASE_URL . '/',
    'httponly' => true,       // JavaScript cannot read the session cookie
    'samesite' => 'Lax',      // the cookie is not sent on cross-site POSTs (CSRF defence in depth)
    'secure'   => !empty($_SERVER['HTTPS']),
]);
session_start();

// Small, safe security headers (P7 hardening):
header('X-Content-Type-Options: nosniff');      // browsers must not guess file types
header('X-Frame-Options: SAMEORIGIN');          // other sites cannot frame our pages (clickjacking)
header('Referrer-Policy: same-origin');          // do not leak our URLs to other sites
header_remove('X-Powered-By');                   // do not advertise the PHP version

/** Shared PDO connection, created on first use. */
function db(): PDO
{
    static $pdo = null;
    if ($pdo === null) {
        $dsn = sprintf('mysql:host=%s;port=%s;dbname=%s;charset=utf8mb4', DB_HOST, DB_PORT, DB_NAME);
        $pdo = new PDO($dsn, DB_USER, DB_PASS, [
            PDO::ATTR_ERRMODE            => PDO::ERRMODE_EXCEPTION,
            PDO::ATTR_DEFAULT_FETCH_MODE => PDO::FETCH_ASSOC,
            PDO::ATTR_EMULATE_PREPARES   => false,   // real prepared statements
            PDO::MYSQL_ATTR_INIT_COMMAND =>
                "SET SESSION sql_mode = 'ONLY_FULL_GROUP_BY,STRICT_TRANS_TABLES,NO_ZERO_IN_DATE,NO_ZERO_DATE,"
                . "ERROR_FOR_DIVISION_BY_ZERO,NO_ENGINE_SUBSTITUTION', time_zone = '+05:30'",
        ]);
    }
    return $pdo;
}
