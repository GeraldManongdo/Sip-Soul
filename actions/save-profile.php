<?php
require_once __DIR__ . '/../includes/bootstrap.php';
$user = require_role(['customer']);
if ($_SERVER['REQUEST_METHOD'] !== 'POST') {
    redirect('pages/profile.php');
}
verify_csrf();

$name = trim((string) ($_POST['name'] ?? ''));
$email = strtolower(trim((string) ($_POST['email'] ?? ''))) ?: null;
$birthday = trim((string) ($_POST['birthday'] ?? '')) ?: null;
$currentPassword = (string) ($_POST['current_password'] ?? '');
$newPassword = (string) ($_POST['new_password'] ?? '');
if (mb_strlen($name) < 2 || mb_strlen($name) > 80 || ($email && (!filter_var($email, FILTER_VALIDATE_EMAIL) || mb_strlen($email) > 254))) {
    flash('Check your name and email address.', 'error');
    redirect('pages/profile.php');
}
if ($user['birthday'] && $birthday !== (string) $user['birthday']) {
    flash('Your saved birthday cannot be changed here. Please contact the shop.', 'error');
    redirect('pages/profile.php');
}
if (!$user['birthday'] && $birthday) {
    $parsedBirthday = DateTimeImmutable::createFromFormat('!Y-m-d', $birthday);
    if (!$parsedBirthday || $parsedBirthday->format('Y-m-d') !== $birthday || $birthday > shop_today() || $birthday < '1900-01-01') {
        flash('Please enter a valid birthday.', 'error');
        redirect('pages/profile.php');
    }
}

if ($newPassword !== '') {
    if (strlen($newPassword) < 8 || !password_verify($currentPassword, $user['password_hash'])) {
        flash('Enter your current password and a new password with at least 8 characters.', 'error');
        redirect('pages/profile.php');
    }
}

try {
    $duplicate = db()->prepare('SELECT id FROM users WHERE email = ? AND id <> ?');
    $duplicate->execute([$email, (int) $user['id']]);
    if ($email && $duplicate->fetchColumn()) {
        flash('That email address is already connected to another account.', 'error');
        redirect('pages/profile.php');
    }
    $update = db()->prepare('UPDATE users SET name = ?, email = ?, birthday = ? WHERE id = ?');
    $update->execute([$name, $email, $user['birthday'] ?: $birthday, (int) $user['id']]);
    if ($newPassword !== '') {
        $passwordUpdate = db()->prepare('UPDATE users SET password_hash = ? WHERE id = ?');
        $passwordUpdate->execute([password_hash($newPassword, PASSWORD_DEFAULT), (int) $user['id']]);
    }
} catch (PDOException $error) {
    if (($error->errorInfo[1] ?? null) === 1062) {
        flash('That email address is already connected to another account.', 'error');
        redirect('pages/profile.php');
    }
    error_log('Customer profile update failed: ' . $error->getMessage());
    flash('Your account details could not be saved.', 'error');
    redirect('pages/profile.php');
}
flash('Your account details are up to date.', 'success');
redirect('pages/profile.php');
