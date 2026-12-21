<?php
require_once __DIR__ . '/../includes/bootstrap.php';
$user = require_role(['customer']);
if ($_SERVER['REQUEST_METHOD'] !== 'POST') {
    redirect('pages/offers.php');
}
verify_csrf();

$promoId = filter_var($_POST['promo_id'] ?? null, FILTER_VALIDATE_INT);
$pdo = db();
try {
    $pdo->beginTransaction();
    $promoQuery = $pdo->prepare("SELECT * FROM promos WHERE id = ? AND type = 'redeemable' FOR UPDATE");
    $promoQuery->execute([$promoId ?: 0]);
    $promo = $promoQuery->fetch();
    $customerQuery = $pdo->prepare("SELECT * FROM users WHERE id = ? AND role = 'customer' AND active = 1 FOR UPDATE");
    $customerQuery->execute([(int) $user['id']]);
    $customer = $customerQuery->fetch();
    if (!$promo || !$customer) {
        throw new RuntimeException('That promo or member account is no longer available.');
    }
    $periodKey = promo_period_key($promo, $customer);
    if ($periodKey === null) {
        throw new RuntimeException('This promo is not available for your account right now.');
    }

    $redemptionQuery = $pdo->prepare(
        'SELECT id, status FROM promo_redemptions WHERE promo_id = ? AND user_id = ? AND period_key = ? FOR UPDATE'
    );
    $redemptionQuery->execute([(int) $promo['id'], (int) $customer['id'], $periodKey]);
    $redemption = $redemptionQuery->fetch();
    if ($redemption && $redemption['status'] === 'redeemed') {
        throw new RuntimeException('This promo has already been redeemed for the current period.');
    }

    $token = bin2hex(random_bytes(32));
    $tokenHash = hash('sha256', $token);
    $issuedAt = gmdate('Y-m-d H:i:s');
    $expiresAt = gmdate('Y-m-d H:i:s', time() + 900);
    if ($redemption) {
        $save = $pdo->prepare(
            "UPDATE promo_redemptions
             SET token_hash = ?, status = 'pending', issued_at = ?, expires_at = ?, redeemed_at = NULL, redeemed_by = NULL
             WHERE id = ?"
        );
        $save->execute([$tokenHash, $issuedAt, $expiresAt, (int) $redemption['id']]);
        $redemptionId = (int) $redemption['id'];
    } else {
        $save = $pdo->prepare(
            "INSERT INTO promo_redemptions (promo_id, user_id, period_key, token_hash, status, issued_at, expires_at)
             VALUES (?, ?, ?, ?, 'pending', ?, ?)"
        );
        $save->execute([(int) $promo['id'], (int) $customer['id'], $periodKey, $tokenHash, $issuedAt, $expiresAt]);
        $redemptionId = (int) $pdo->lastInsertId();
    }
    $pdo->commit();
    $_SESSION['promo_qr'] = ['id' => $redemptionId, 'token' => $token];
    flash('Your promo QR is ready. Show it to staff at the counter.', 'success');
} catch (Throwable $error) {
    if ($pdo->inTransaction()) {
        $pdo->rollBack();
    }
    flash($error instanceof RuntimeException ? $error->getMessage() : 'The promo QR could not be created.', 'error');
    if (!$error instanceof RuntimeException) {
        error_log('Promo QR issuance failed: ' . $error->getMessage());
    }
}
redirect('pages/offers.php');
