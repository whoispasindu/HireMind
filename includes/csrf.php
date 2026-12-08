<?php
/**
 * HireMind — includes/csrf.php
 * Purpose : Cross-Site Request Forgery protection. Every POST form carries a secret token that
 *           only our pages know; a forged form on another site cannot include it.
 * Owner   : Area A. AI note: generated with Claude Code (Opus 5.5); reviewed by the team.
 */
declare(strict_types=1);

function csrf_token(): string
{
    if (empty($_SESSION['csrf_token'])) {
        $_SESSION['csrf_token'] = bin2hex(random_bytes(32));
    }
    return $_SESSION['csrf_token'];
}

/** Hidden input to put inside every <form method="post">. */
function csrf_field(): string
{
    return '<input type="hidden" name="csrf_token" value="' . e(csrf_token()) . '">';
}

/** Call at the top of every POST handler. Stops the request if the token is missing or wrong. */
function csrf_check(): void
{
    $sent = $_POST['csrf_token'] ?? '';
    if (!is_string($sent) || !hash_equals(csrf_token(), $sent)) {
        http_response_code(400);
        $message = 'Your form expired or was sent from another site. Please go back, refresh the page and try again.';
        require APP_ROOT . '/includes/error_page.php';
        exit;
    }
}
