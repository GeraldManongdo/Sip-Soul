<?php
require_once __DIR__ . '/../includes/bootstrap.php';
$staff = require_role(['cashier', 'admin']);
if ($_SERVER['REQUEST_METHOD'] !== 'POST') {
    redirect('pages/counter.php');
}
verify_csrf();
if ($staff['role'] !== 'admin' && !$staff['perm_stamp']) {
    flash('Your account does not have permission to add stamps.', 'error');
    redirect('pages/counter.php');
}

$customerId = filter_var($_POST['customer_id'] ?? null, FILTER_VALIDATE_INT);
$amount = filter_var($_POST['amount'] ?? null, FILTER_VALIDATE_INT);
$menuItemId = filter_var($_POST['menu_item_id'] ?? null, FILTER_VALIDATE_INT);
$purchaseRef = trim((string) ($_POST['purchase_ref'] ?? ''));
$maxPerVisit = (int) setting('max_stamps_per_visit', '5');
if (!$customerId || !$amount || $amount < 1 || $amount > $maxPerVisit || !$menuItemId
    || !preg_match('/\A[A-Za-z0-9][A-Za-z0-9._\/ -]{2,63}\z/', $purchaseRef)) {
    flash('Enter a valid receipt reference, qualifying item, and stamp amount.', 'error');
    redirect('pages/counter.php?customer=' . (int) $customerId);
}

$pdo = db();
try {
    $pdo->beginTransaction();
    $customerQuery = $pdo->prepare("SELECT * FROM users WHERE id = ? AND role = 'customer' FOR UPDATE");
    $customerQuery->execute([$customerId]);
    $customer = $customerQuery->fetch();
    if (!$customer || !$customer['active']) {
        throw new RuntimeException('This customer account is not available.');
    }
    $goal = max(1, (int) setting('card_goal', '9'));
    $before = (int) $customer['stamps'];
    if ($before >= $goal) {
        throw new RuntimeException('A reward is already available. Redeem it before adding more purchase stamps.');
    }
    if ($before + $amount > $goal) {
        throw new RuntimeException('This member needs only ' . ($goal - $before) . ' more stamp(s) to complete the card. Choose a smaller amount.');
    }

    $today = shop_today();
    $campaignStart = setting('campaign_start_date');
    $campaignEnd = setting('campaign_end_date');
    if (($campaignStart !== '' && $today < $campaignStart) || ($campaignEnd !== '' && $today > $campaignEnd)) {
        throw new RuntimeException('This loyalty campaign is outside its configured dates.');
    }

    $menuItemQuery = $pdo->prepare('SELECT id, name FROM menu_items WHERE id = ? AND available = 1 AND qualifies_for_stamp = 1');
    $menuItemQuery->execute([$menuItemId]);
    $menuItem = $menuItemQuery->fetch();
    if (!$menuItem) {
        throw new RuntimeException('That menu item does not currently qualify for purchase stamps.');
    }
    $referenceQuery = $pdo->prepare('SELECT id FROM transactions WHERE purchase_ref = ? FOR UPDATE');
    $referenceQuery->execute([$purchaseRef]);
    if ($referenceQuery->fetchColumn()) {
        throw new RuntimeException('That receipt reference has already been used.');
    }

    [$dayStart, $dayEnd] = local_day_range();
    $dailyQuery = $pdo->prepare(
        "SELECT COALESCE(SUM(amount), 0) FROM transactions
         WHERE user_id = ? AND type = 'stamp' AND created_at >= ? AND created_at < ?"
    );
    $dailyQuery->execute([$customerId, $dayStart, $dayEnd]);
    $stampsToday = (int) $dailyQuery->fetchColumn();
    $maxPerDay = (int) setting('max_stamps_per_day', '5');
    if ($stampsToday + $amount > $maxPerDay) {
        throw new RuntimeException("Daily limit reached. {$stampsToday} of {$maxPerDay} purchase stamps have been given today.");
    }

    $lifetime = (int) $customer['lifetime_stamps'] + $amount;
    $addPurchase = $pdo->prepare('UPDATE users SET stamps = stamps + ?, lifetime_stamps = lifetime_stamps + ? WHERE id = ?');
    $addPurchase->execute([$amount, $amount, $customerId]);
    $log = $pdo->prepare(
        "INSERT INTO transactions (user_id, staff_id, type, amount, note, purchase_ref, menu_item_id)
         VALUES (?, ?, 'stamp', ?, 'Qualifying purchase', ?, ?)"
    );
    $log->execute([$customerId, $staff['id'], $amount, $purchaseRef, $menuItemId]);
    $bonusLines = [];

    $weekday = (int) (new DateTimeImmutable(shop_today()))->format('w');
    $promos = $pdo->prepare(
        "SELECT * FROM promos WHERE active = 1 AND type = 'multiplier'
         AND (start_date IS NULL OR start_date = '' OR start_date <= ?)
         AND (end_date IS NULL OR end_date = '' OR end_date >= ?)
         ORDER BY multiplier DESC, id DESC"
    );
    $promos->execute([$today, $today]);
    foreach ($promos->fetchAll() as $promo) {
        $days = array_filter(explode(',', (string) $promo['weekdays']), 'strlen');
        if ($days && !in_array((string) $weekday, $days, true)) {
            continue;
        }
        $extra = $amount * ((int) $promo['multiplier'] - 1);
        if ($extra > 0) {
            $credited = apply_bonus($pdo, $customerId, (int) $staff['id'], $extra, $promo['title']);
            if ($credited > 0) {
                $bonusLines[] = "+{$credited} from {$promo['title']}";
            }
        }
        break;
    }

    $customerQuery->execute([$customerId]);
    $customer = $customerQuery->fetch();
    if ($customer['referred_by'] && !$customer['referral_rewarded']) {
        $markReferral = $pdo->prepare('UPDATE users SET referral_rewarded = 1 WHERE id = ?');
        $markReferral->execute([$customerId]);
        $referralBonus = (int) setting('referral_bonus_stamps', '1');
        if ($referralBonus > 0) {
            $customerReferralBonus = apply_bonus($pdo, $customerId, (int) $staff['id'], $referralBonus, 'Referral welcome bonus');
            if ($customerReferralBonus > 0) {
                $bonusLines[] = "+{$customerReferralBonus} referral bonus";
                add_notification($customerId, 'A little welcome extra', "You earned {$customerReferralBonus} bonus stamp(s) for joining with a friend.");
            }

            $referrerQuery = $pdo->prepare("SELECT id, name FROM users WHERE id = ? AND role = 'customer' AND active = 1");
            $referrerQuery->execute([(int) $customer['referred_by']]);
            $referrer = $referrerQuery->fetch();
            if ($referrer) {
                $referrerBonus = apply_bonus($pdo, (int) $referrer['id'], (int) $staff['id'], $referralBonus, 'Friend made a first purchase');
                if ($referrerBonus > 0) {
                    add_notification((int) $referrer['id'], 'Your friend made their first visit', "You earned {$referrerBonus} bonus stamp(s).");
                }
            }
        }
    }

    $newTier = tier_for($lifetime);
    $tierRank = ['bronze' => 0, 'silver' => 1, 'gold' => 2];
    if ($tierRank[$newTier] > $tierRank[$customer['tier']]) {
        $updateTier = $pdo->prepare('UPDATE users SET tier = ? WHERE id = ?');
        $updateTier->execute([$newTier, $customerId]);
        $tierBonus = (int) setting('tier_' . $newTier . '_bonus', '0');
        if ($tierBonus > 0) {
            $credited = apply_bonus($pdo, $customerId, (int) $staff['id'], $tierBonus, 'Reached ' . tier_label($newTier));
            if ($credited > 0) {
                $bonusLines[] = "+{$credited} for reaching " . tier_label($newTier);
            }
        }
        add_notification($customerId, 'New coffee-club level', 'You reached ' . tier_label($newTier) . '. Thanks for making us part of your routine.');
    }

    $afterQuery = $pdo->prepare('SELECT stamps FROM users WHERE id = ?');
    $afterQuery->execute([$customerId]);
    $after = (int) $afterQuery->fetchColumn();
    $rewards = $pdo->query('SELECT name, stamps_required FROM rewards WHERE active = 1');
    foreach ($rewards->fetchAll() as $reward) {
        if ($before < (int) $reward['stamps_required'] && $after >= (int) $reward['stamps_required']) {
            add_notification($customerId, 'A reward is ready', 'You have enough stamps for ' . $reward['name'] . '. Let us know next time.');
        }
    }
    $pdo->commit();
    flash($bonusLines ? "{$amount} purchase stamp(s) added. " . implode(' · ', $bonusLines) : "{$amount} purchase stamp(s) added.", 'success');
} catch (Throwable $error) {
    if ($pdo->inTransaction()) {
        $pdo->rollBack();
    }
    $duplicateReference = $error instanceof PDOException && ($error->errorInfo[1] ?? null) === 1062;
    flash(
        $duplicateReference ? 'That receipt reference has already been used.'
            : ($error instanceof RuntimeException ? $error->getMessage() : 'The stamp could not be recorded. Please try again.'),
        'error'
    );
    if (!$error instanceof RuntimeException) {
        error_log('Stamp action failed: ' . $error->getMessage());
    }
}
redirect('pages/counter.php?customer=' . (int) $customerId);

function apply_bonus(PDO $pdo, int $userId, int $staffId, int $amount, string $note): int
{
    $lock = $pdo->prepare('SELECT stamps FROM users WHERE id = ? FOR UPDATE');
    $lock->execute([$userId]);
    $stamps = $lock->fetchColumn();
    if ($stamps === false) {
        throw new RuntimeException('The bonus recipient account is no longer available.');
    }
    $goal = max(1, (int) setting('card_goal', '9'));
    $credited = min($amount, max(0, $goal - (int) $stamps));
    if ($credited === 0) {
        return 0;
    }
    $update = $pdo->prepare('UPDATE users SET stamps = stamps + ? WHERE id = ?');
    $update->execute([$credited, $userId]);
    $insert = $pdo->prepare("INSERT INTO transactions (user_id, staff_id, type, amount, note) VALUES (?, ?, 'bonus', ?, ?)");
    $insert->execute([$userId, $staffId, $credited, $note]);
    return $credited;
}
