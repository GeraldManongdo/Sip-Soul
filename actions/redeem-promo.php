<?php
require_once __DIR__ . '/../includes/bootstrap.php';
$staff = require_role(['cashier', 'admin']);
if ($_SERVER['REQUEST_METHOD'] !== 'POST') {
    redirect('pages/counter.php');
}
verify_csrf();
if ($staff['role'] !== 'admin' && !$staff['perm_redeem']) {
    flash('Your account does not have permission to redeem promos.', 'error');
    redirect('pages/counter.php');
}

$redemptionId = filter_var($_POST['redemption_id'] ?? null, FILTER_VALIDATE_INT);
$scanned = $_SESSION['promo_scan'] ?? null;
$ids = [];
if (!$redemptionId || !is_array($scanned) || (int) ($scanned['id'] ?? 0) !== $redemptionId) {
    flash('Scan the member’s current promo QR before confirming it.', 'error');
    redirect('pages/counter.php');
}

$pdo = db();
try {
    $pdo->beginTransaction();
    $identity = $pdo->prepare('SELECT promo_id, user_id FROM promo_redemptions WHERE id = ?');
    $identity->execute([$redemptionId]);
    $ids = $identity->fetch();
    if (!$ids) {
        throw new RuntimeException('That promo redemption could not be found.');
    }

    $promoQuery = $pdo->prepare("SELECT * FROM promos WHERE id = ? AND type = 'redeemable' FOR UPDATE");
    $promoQuery->execute([(int) $ids['promo_id']]);
    $promo = $promoQuery->fetch();
    $customerQuery = $pdo->prepare("SELECT * FROM users WHERE id = ? AND role = 'customer' FOR UPDATE");
    $customerQuery->execute([(int) $ids['user_id']]);
    $customer = $customerQuery->fetch();
    $redemptionQuery = $pdo->prepare('SELECT * FROM promo_redemptions WHERE id = ? FOR UPDATE');
    $redemptionQuery->execute([$redemptionId]);
    $redemption = $redemptionQuery->fetch();

    if (!$promo || !$customer || !$customer['active'] || !$redemption
        || (int) $redemption['promo_id'] !== (int) $promo['id']
        || (int) $redemption['user_id'] !== (int) $customer['id']
        || !hash_equals((string) ($scanned['token_hash'] ?? ''), (string) $redemption['token_hash'])) {
        throw new RuntimeException('This promo QR is no longer valid. Scan the member’s current code again.');
    }
    if ($redemption['status'] !== 'pending' || strtotime($redemption['expires_at'] . ' UTC') <= time()) {
        throw new RuntimeException('This promo QR has expired or has already been used.');
    }
    $periodKey = promo_period_key($promo, $customer);
    if (!$promo['active'] || $periodKey === null || $periodKey !== $redemption['period_key']) {
        throw new RuntimeException('This promo is no longer eligible for the member.');
    }

    $redeemedAt = gmdate('Y-m-d H:i:s');
    $save = $pdo->prepare(
        "UPDATE promo_redemptions SET status = 'redeemed', redeemed_at = ?, redeemed_by = ? WHERE id = ?"
    );
    $save->execute([$redeemedAt, (int) $staff['id'], $redemptionId]);
    add_notification(
        (int) $customer['id'],
        'Promo redeemed',
        'Your ' . $promo['title'] . ' offer has been confirmed at the counter.'
    );
    $pdo->commit();
    unset($_SESSION['promo_scan'], $_SESSION['promo_qr']);
    flash(promo_offer_label($promo) . ' applied for ' . $customer['name'] . '.', 'success');
} catch (Throwable $error) {
    if ($pdo->inTransaction()) {
        $pdo->rollBack();
    }
    flash($error instanceof RuntimeException ? $error->getMessage() : 'The promo could not be redeemed.', 'error');
    if (!$error instanceof RuntimeException) {
        error_log('Promo redemption failed: ' . $error->getMessage());
    }
}
redirect('pages/counter.php?customer=' . (int) ($ids['user_id'] ?? 0));
