<?php
require_once __DIR__ . '/../includes/bootstrap.php';
$staff = require_role(['cashier', 'admin']);
if ($_SERVER['REQUEST_METHOD'] !== 'POST') {
    redirect('pages/counter.php');
}
verify_csrf();
if ($staff['role'] !== 'admin' && !$staff['perm_redeem']) {
    flash('Your account does not have permission to redeem rewards.', 'error');
    redirect('pages/counter.php');
}

$customerId = filter_var($_POST['customer_id'] ?? null, FILTER_VALIDATE_INT);
$rewardId = filter_var($_POST['reward_id'] ?? null, FILTER_VALIDATE_INT);
$pdo = db();
try {
    $pdo->beginTransaction();
    $customerQuery = $pdo->prepare("SELECT * FROM users WHERE id = ? AND role = 'customer' FOR UPDATE");
    $customerQuery->execute([$customerId ?: 0]);
    $customer = $customerQuery->fetch();
    $rewardQuery = $pdo->prepare('SELECT * FROM rewards WHERE id = ? AND active = 1');
    $rewardQuery->execute([$rewardId ?: 0]);
    $reward = $rewardQuery->fetch();
    if (!$customer || !$customer['active'] || !$reward) {
        throw new RuntimeException('Customer or reward is no longer available.');
    }
    if ((int) $customer['stamps'] < (int) $reward['stamps_required']) {
        throw new RuntimeException('There are not enough stamps for this reward.');
    }
    $balanceAfterRedemption = (int) $customer['stamps'] - (int) $reward['stamps_required'];
    $rolloverMode = setting('reward_rollover_mode', 'rollover');
    $remainingStamps = $rolloverMode === 'reset' ? 0 : $balanceAfterRedemption;
    $update = $pdo->prepare('UPDATE users SET stamps = ? WHERE id = ?');
    $update->execute([$remainingStamps, (int) $customer['id']]);
    $log = $pdo->prepare(
        "INSERT INTO transactions (user_id, staff_id, type, amount, reward_id, reward_name)
         VALUES (?, ?, 'redeem', ?, ?, ?)"
    );
    $log->execute([(int) $customer['id'], (int) $staff['id'], -(int) $reward['stamps_required'], (int) $reward['id'], $reward['name']]);
    add_notification((int) $customer['id'], 'Enjoy your reward', 'Your ' . $reward['name'] . ' has been redeemed.');
    $pdo->commit();
    flash($reward['name'] . ' redeemed for ' . $customer['name'] . '.', 'success');
} catch (Throwable $error) {
    if ($pdo->inTransaction()) {
        $pdo->rollBack();
    }
    flash($error instanceof RuntimeException ? $error->getMessage() : 'The redemption could not be completed.', 'error');
    if (!$error instanceof RuntimeException) {
        error_log('Reward redemption failed: ' . $error->getMessage());
    }
}
redirect('pages/counter.php?customer=' . (int) $customerId);
