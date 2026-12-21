<?php
require_once __DIR__ . '/../includes/bootstrap.php';
$admin = require_role(['admin']);
$pdo = db();
$customerCount = (int) $pdo->query("SELECT COUNT(*) FROM users WHERE role = 'customer'")->fetchColumn();
$stampCount = (int) $pdo->query("SELECT COALESCE(SUM(amount), 0) FROM transactions WHERE type = 'stamp'")->fetchColumn();
$redeemCount = (int) $pdo->query("SELECT COUNT(*) FROM transactions WHERE type = 'redeem' AND amount < 0")->fetchColumn();
$goal = max(1, (int) setting('card_goal', '9'));
$readyQuery = $pdo->prepare("SELECT COUNT(*) FROM users WHERE role = 'customer' AND active = 1 AND stamps >= ?");
$readyQuery->execute([$goal]);
$rewardsAvailable = (int) $readyQuery->fetchColumn();
$customers = $pdo->query("SELECT name, phone, member_code, stamps, tier, active FROM users WHERE role = 'customer' ORDER BY id DESC LIMIT 10")->fetchAll();
$recent = $pdo->query(
    "SELECT t.type, t.amount, t.reward_name, t.created_at, u.name AS customer_name, s.name AS staff_name
     FROM transactions t JOIN users u ON u.id = t.user_id LEFT JOIN users s ON s.id = t.staff_id
     ORDER BY t.id DESC LIMIT 6"
)->fetchAll();
$activityRows = $pdo->query(
    "SELECT DATE(created_at) AS activity_date, COUNT(*) AS visits
     FROM transactions
     WHERE type IN ('stamp', 'redeem') AND created_at >= DATE_SUB(UTC_TIMESTAMP(), INTERVAL 6 DAY)
     GROUP BY DATE(created_at)"
)->fetchAll();
$activityByDay = [];
foreach ($activityRows as $row) {
    $activityByDay[$row['activity_date']] = (int) $row['visits'];
}
$chartDays = [];
$chartStart = new DateTimeImmutable('today', new DateTimeZone('UTC'));
for ($dayOffset = 6; $dayOffset >= 0; $dayOffset--) {
    $day = $chartStart->modify("-{$dayOffset} days");
    $key = $day->format('Y-m-d');
    $chartDays[] = ['label' => $day->format('D'), 'date' => $key, 'visits' => $activityByDay[$key] ?? 0];
}
$maxVisits = max(1, max(array_column($chartDays, 'visits')));
$pageTitle = 'Dashboard';
$activePage = 'admin';
$navUser = $admin;
require __DIR__ . '/../includes/header.php';
?>
<section class="admin-page-head">
  <div><span class="eyebrow">Shop overview</span><h1>Good morning, <?= e(explode(' ', trim($admin['name']))[0]) ?>.</h1><p>Here’s what’s happening across your loyalty club.</p></div>
  <span class="admin-date-chip"><?= e(date('l, F j')) ?></span>
</section>

<section class="admin-stat-grid" aria-label="Shop at a glance">
  <article class="admin-stat-card"><div class="admin-stat-top"><span>Members</span><span class="admin-stat-icon">♙</span></div><strong><?= $customerCount ?></strong><small>Customer loyalty cards</small></article>
  <article class="admin-stat-card"><div class="admin-stat-top"><span>Purchase stamps</span><span class="admin-stat-icon">✦</span></div><strong><?= $stampCount ?></strong><small>Earned across all visits</small></article>
  <article class="admin-stat-card"><div class="admin-stat-top"><span>Rewards redeemed</span><span class="admin-stat-icon">↗</span></div><strong><?= $redeemCount ?></strong><small>Treats shared with members</small></article>
  <article class="admin-stat-card"><div class="admin-stat-top"><span>Rewards available</span><span class="admin-stat-icon">✦</span></div><strong><?= $rewardsAvailable ?></strong><small>Members with <?= $goal ?> stamps ready</small></article>
</section>

<section class="admin-chart-panel panel">
  <div class="admin-section-head"><div><span class="eyebrow">Last seven days</span><h2>Member activity</h2></div><span class="table-caption">Visits and redemptions</span></div>
  <div class="admin-chart" role="img" aria-label="Member activity over the last seven days">
    <?php foreach ($chartDays as $day): $height = $day['visits'] ? max(9, (int) round($day['visits'] / $maxVisits * 100)) : 3; ?>
      <div class="admin-chart-day" title="<?= (int) $day['visits'] ?> activities on <?= e($day['date']) ?>"><span style="height: <?= $height ?>%"></span><small><?= e($day['label']) ?></small></div>
    <?php endforeach; ?>
  </div>
</section>

<div class="admin-columns section-block">
  <section class="panel admin-table-panel">
    <div class="section-heading"><div><span class="eyebrow">The regulars</span><h2>Recent members</h2></div><span class="table-caption">Latest 10</span></div>
    <?php if (!$customers): ?><p class="muted">No customer cards yet.</p><?php else: ?>
      <div class="table-scroll"><table><thead><tr><th>Name</th><th>Member code</th><th>Level</th><th>Stamps</th><th>Status</th></tr></thead><tbody>
      <?php foreach ($customers as $customer): ?><tr><td><b><?= e($customer['name']) ?></b><small><?= e($customer['phone']) ?></small></td><td><code><?= e($customer['member_code']) ?></code></td><td><span class="tier-text tier-<?= e($customer['tier']) ?>"><?= e(tier_label($customer['tier'])) ?></span></td><td><?= (int) $customer['stamps'] ?></td><td><span class="status-dot <?= $customer['active'] ? 'status-on' : 'status-off' ?>"><?= $customer['active'] ? 'Active' : 'Paused' ?></span></td></tr><?php endforeach; ?>
      </tbody></table></div>
    <?php endif; ?>
  </section>
  <aside class="panel admin-recent"><span class="eyebrow">The day’s story</span><h2>Recent activity</h2>
    <?php foreach ($recent as $item): ?><article class="admin-activity"><span class="activity-mark"><?= $item['type'] === 'stamp' ? '+' : ($item['amount'] === 0 ? '*' : '-') ?></span><div><b><?= e($item['customer_name']) ?></b><small><?= e($item['type'] === 'stamp' ? 'Collected stamps' : ($item['reward_name'] ?: 'Card activity')) ?> · <?= e($item['staff_name'] ?: 'Shop') ?></small></div><time><?= e(date('M j', strtotime($item['created_at'] . ' UTC'))) ?></time></article><?php endforeach; ?>
    <?php if (!$recent): ?><p class="muted">Nothing on the ledger yet.</p><?php endif; ?>
  </aside>
</div>

<section class="management-links" aria-label="Quick management links">
  <a href="<?= e(url('pages/rewards.php')) ?>"><span class="eyebrow">01 / Member treats</span><b>Manage rewards</b><span>Set stamp costs and reward artwork →</span></a>
  <a href="<?= e(url('pages/promos.php')) ?>"><span class="eyebrow">02 / Shop updates</span><b>Manage promotions</b><span>Publish photo-led offers for your club →</span></a>
  <a href="<?= e(url('pages/staff.php')) ?>"><span class="eyebrow">03 / Your people</span><b>Branch employees</b><span>Manage counter accounts and access →</span></a>
  <a href="<?= e(url('pages/menu.php')) ?>"><span class="eyebrow">04 / Public menu</span><b>Update the menu</b><span>Manage drinks and qualifying items →</span></a>
  <a href="<?= e(url('pages/transactions.php')) ?>"><span class="eyebrow">05 / Audit trail</span><b>Search activity</b><span>Find confirmed purchases and redemptions →</span></a>
</section>
<?php require __DIR__ . '/../includes/footer.php'; ?>
