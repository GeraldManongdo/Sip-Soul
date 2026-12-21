<?php
require_once __DIR__ . '/../includes/bootstrap.php';
require_role(['admin']);
if ($_SERVER['REQUEST_METHOD'] !== 'POST') {
    redirect('pages/staff-form.php');
}
verify_csrf();

$name = trim((string) ($_POST['name'] ?? ''));
$phone = preg_replace('/[\s\-()]/', '', (string) ($_POST['phone'] ?? ''));
$password = (string) ($_POST['password'] ?? '');
if (mb_strlen($name) < 2 || !preg_match('/^\+?\d{7,15}$/', $phone) || strlen($password) < 8) {
    flash('Add a name, valid phone number, and password with at least 8 characters.', 'error');
    redirect('pages/staff-form.php');
}
try {
    $insert = db()->prepare(
        "INSERT INTO users (name, phone, password_hash, role, member_code, perm_stamp, perm_redeem, active)
         VALUES (?, ?, ?, 'cashier', ?, ?, ?, ?)"
    );
    $insert->execute([
        $name,
        $phone,
        password_hash($password, PASSWORD_DEFAULT),
        make_member_code(),
        isset($_POST['perm_stamp']) ? 1 : 0,
        isset($_POST['perm_redeem']) ? 1 : 0,
        isset($_POST['active']) ? 1 : 0,
    ]);
    flash('Counter login created.', 'success');
} catch (PDOException $error) {
    if ($error->getCode() === '23000') {
        flash('That phone number is already being used.', 'error');
    } else {
        error_log('Cashier creation failed: ' . $error->getMessage());
        flash('The counter login could not be created.', 'error');
    }
    redirect('pages/staff-form.php');
}
redirect('pages/staff.php');
