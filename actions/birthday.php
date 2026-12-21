<?php
require_once __DIR__ . '/../includes/bootstrap.php';
$staff = require_role(['cashier', 'admin']);
if ($_SERVER['REQUEST_METHOD'] !== 'POST') {
    redirect('pages/counter.php');
}
verify_csrf();
if ($staff['role'] !== 'admin' && !$staff['perm_redeem']) {
    flash('Your account does not have permission to give rewards.', 'error');
    redirect('pages/counter.php');
}

$customerId = filter_var($_POST['customer_id'] ?? null, FILTER_VALIDATE_INT);
$customerQuery = db()->prepare("SELECT * FROM users WHERE id = ? AND role = 'customer' AND active = 1");
$customerQuery->execute([$customerId ?: 0]);
$customer = $customerQuery->fetch();
if (!$customer || !$customer['birthday']) {
    flash('There is no birthday on file for this customer.', 'error');
    redirect('pages/counter.php?customer=' . (int) $customerId);
}
$year = (int) substr(shop_today(), 0, 4);
if (substr((string) $customer['birthday'], 5, 2) !== substr(shop_today(), 5, 2)) {
    flash('This is not the customer’s birthday month.', 'error');
    redirect('pages/counter.php?customer=' . (int) $customerId);
}
if ((int) ($customer['birthday_claimed_year'] ?? 0) === $year) {
    flash('This year’s birthday treat has already been claimed.', 'warning');
    redirect('pages/counter.php?customer=' . (int) $customerId);
}

$pdo = db();
try {
    $pdo->beginTransaction();
    $lock = $pdo->prepare('SELECT birthday_claimed_year FROM users WHERE id = ? FOR UPDATE');
    $lock->execute([(int) $customer['id']]);
    if ((int) ($lock->fetchColumn() ?: 0) === $year) {
        throw new RuntimeException('This year’s birthday treat has already been claimed.');
    }
    $update = $pdo->prepare('UPDATE users SET birthday_claimed_year = ? WHERE id = ?');
    $update->execute([$year, (int) $customer['id']]);
    $rewardName = setting('birthday_reward_name', 'Free birthday drink');
    $log = $pdo->prepare(
        "INSERT INTO transactions (user_id, staff_id, type, amount, reward_name, note)
         VALUES (?, ?, 'redeem', 0, ?, 'Birthday reward')"
    );
    $log->execute([(int) $customer['id'], (int) $staff['id'], $rewardName]);
    add_notification((int) $customer['id'], 'Happy birthday', 'Your ' . $rewardName . ' is ready at the counter.');
    $pdo->commit();
    flash('Birthday treat given to ' . $customer['name'] . '.', 'success');
} catch (Throwable $error) {
    if ($pdo->inTransaction()) {
        $pdo->rollBack();
    }
    flash($error instanceof RuntimeException ? $error->getMessage() : 'The birthday treat could not be recorded.', 'error');
    if (!$error instanceof RuntimeException) {
        error_log('Birthday reward failed: ' . $error->getMessage());
    }
}
redirect('pages/counter.php?customer=' . (int) $customerId);
