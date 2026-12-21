<?php
require_once __DIR__ . '/../includes/bootstrap.php';
if ($_SERVER['REQUEST_METHOD'] !== 'POST') {
    redirect('pages/setup.php');
}
verify_csrf();
if ((int) db()->query("SELECT COUNT(*) FROM users WHERE role = 'admin'")->fetchColumn() > 0) {
    redirect('pages/login.php');
}

$name = trim((string) ($_POST['name'] ?? ''));
$phone = preg_replace('/[\s\-()]/', '', (string) ($_POST['phone'] ?? ''));
$email = trim((string) ($_POST['email'] ?? '')) ?: null;
$password = (string) ($_POST['password'] ?? '');
if (mb_strlen($name) < 2 || mb_strlen($name) > 80 || !preg_match('/^\+?\d{7,15}$/', $phone) || strlen($password) < 8) {
    flash('Add a name, valid phone number, and password with at least 8 characters.', 'error');
    redirect('pages/setup.php');
}
if ($email && !filter_var($email, FILTER_VALIDATE_EMAIL)) {
    flash('Enter a valid email address or leave it blank.', 'error');
    redirect('pages/setup.php');
}

try {
    $insert = db()->prepare(
        "INSERT INTO users (name, phone, email, password_hash, role, member_code)
         VALUES (?, ?, ?, ?, 'admin', ?)"
    );
    $insert->execute([$name, $phone, $email, password_hash($password, PASSWORD_DEFAULT), make_member_code()]);
    session_regenerate_id(true);
    $_SESSION['user_id'] = (int) db()->lastInsertId();
    redirect('pages/admin.php');
} catch (PDOException $error) {
    error_log('Initial owner setup failed: ' . $error->getMessage());
    flash('The owner account could not be created. Check that the phone number is not already in use.', 'error');
    redirect('pages/setup.php');
}
