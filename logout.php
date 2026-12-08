<?php
/**
 * HireMind — logout.php
 * Purpose : Sign out. POST only with a CSRF token, so another site cannot log users out.
 * Owner   : Area A. AI note: generated with Claude Code (Opus 5.5); reviewed by the team.
 */
declare(strict_types=1);
require __DIR__ . '/includes/bootstrap.php';

if (is_post()) {
    csrf_check();
    logout_user();
    restart_session();
    flash('success', 'You have signed out.');
}
redirect('login.php');
