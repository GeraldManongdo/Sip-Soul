<?php
require_once __DIR__ . '/includes/bootstrap.php';

$adminExists = (int) db()->query("SELECT COUNT(*) FROM users WHERE role = 'admin'")->fetchColumn() > 0;
if (!$adminExists) {
    redirect('pages/setup.php');
}

$user = current_user();
if (!$user) {
    redirect('pages/home.php');
}

redirect(match ($user['role']) {
    'admin' => 'pages/admin.php',
    'cashier' => 'pages/counter.php',
    default => 'pages/card.php',
});
