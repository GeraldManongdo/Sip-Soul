<?php
require_once __DIR__ . '/../includes/bootstrap.php';
require_role(['admin']);
if ($_SERVER['REQUEST_METHOD'] !== 'POST') {
    redirect('pages/staff.php');
}
verify_csrf();
$id = filter_var($_POST['id'] ?? null, FILTER_VALIDATE_INT);
if (!$id) {
    flash('Choose a team member first.', 'error');
    redirect('pages/staff.php');
}
$formUrl = 'pages/staff-form.php?id=' . $id;
$name = trim((string) ($_POST['name'] ?? ''));
$phone = preg_replace('/[\s\-()]/', '', (string) ($_POST['phone'] ?? ''));
$password = (string) ($_POST['password'] ?? '');
if (mb_strlen($name) < 2 || mb_strlen($name) > 80 || !preg_match('/^\+?\d{7,15}$/', $phone) || ($password !== '' && strlen($password) < 8)) {
    flash('Add a name, valid phone number, and an optional password with at least 8 characters.', 'error');
    redirect($formUrl);
}
try {
    $sql = "UPDATE users SET name = ?, phone = ?, active = ?, perm_stamp = ?, perm_redeem = ?";
    $params = [
        $name,
        $phone,
        isset($_POST['active']) ? 1 : 0,
        isset($_POST['perm_stamp']) ? 1 : 0,
        isset($_POST['perm_redeem']) ? 1 : 0,
    ];
    if ($password !== '') {
        $sql .= ', password_hash = ?';
        $params[] = password_hash($password, PASSWORD_DEFAULT);
    }
    $sql .= " WHERE id = ? AND role = 'cashier'";
    $params[] = $id;
    $update = db()->prepare($sql);
    $update->execute($params);
    if ($update->rowCount() === 0) {
        $check = db()->prepare("SELECT 1 FROM users WHERE id = ? AND role = 'cashier'");
        $check->execute([$id]);
        if (!$check->fetchColumn()) {
            flash('That branch employee could not be found.', 'error');
            redirect('pages/staff.php');
        }
    }
    flash('Employee details saved.', 'success');
} catch (PDOException $error) {
    if ($error->getCode() === '23000') {
        flash('That phone number is already being used.', 'error');
    } else {
        error_log('Cashier update failed: ' . $error->getMessage());
        flash('The employee details could not be saved.', 'error');
    }
    redirect($formUrl);
}
redirect('pages/staff.php');
