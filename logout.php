<?php
declare(strict_types=1);
require __DIR__ . '/includes/bootstrap.php';

if (is_post()) {
    csrf_check();
    logout_user();
    restart_session();
    flash('success', 'You have signed out.');
}
redirect('login.php');
