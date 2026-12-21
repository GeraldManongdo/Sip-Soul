<?php
require_once __DIR__ . '/../includes/bootstrap.php';
if ($_SERVER['REQUEST_METHOD'] !== 'POST') {
    redirect('pages/login.php');
}
verify_csrf();

$identity = trim((string) ($_POST['identity'] ?? $_POST['phone'] ?? ''));
$phone = preg_replace('/[\s\-()]/', '', $identity);
$email = strtolower($identity);
$password = (string) ($_POST['password'] ?? '');
$now = time();
$attempts = array_values(array_filter(
    $_SESSION['login_attempts'] ?? [],
    static fn (int $attempt): bool => $now - $attempt < 600
));
if (count($attempts) >= 8) {
    $_SESSION['login_attempts'] = $attempts;
    flash('Too many tries. Take a short break, then try again.', 'warning');
    redirect('pages/login.php');
}

$statement = db()->prepare('SELECT id, name, phone, password_hash, role, active FROM users WHERE phone = ? OR email = ? LIMIT 1');
$statement->execute([$phone, $email]);
$user = $statement->fetch();
if (!$user || !$user['active'] || !password_verify($password, $user['password_hash'])) {
    $attempts[] = $now;
    $_SESSION['login_attempts'] = $attempts;
    flash('That phone number and password did not match.', 'error');
    redirect('pages/login.php');
}

session_regenerate_id(true);
unset($_SESSION['login_attempts']);
$_SESSION['user_id'] = (int) $user['id'];
redirect(match ($user['role']) {
    'admin' => 'pages/admin.php',
    'cashier' => 'pages/counter.php',
    default => 'pages/card.php',
});
