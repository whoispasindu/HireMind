<?php
/**
 * HireMind — index.php
 * Purpose : Entry point. Signed-in users go to their role's dashboard; everyone else to sign-in.
 * Owner   : Area A. AI note: generated with Claude Code (Opus 5.5); reviewed by the team.
 */
declare(strict_types=1);
require __DIR__ . '/includes/bootstrap.php';

$user = current_user();
redirect($user ? home_path_for($user['role']) : 'login.php');
