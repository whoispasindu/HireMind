<?php
declare(strict_types=1);
require __DIR__ . '/includes/bootstrap.php';

$user = current_user();
redirect($user ? home_path_for($user['role']) : 'login.php');
