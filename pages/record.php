<?php
require_once __DIR__ . '/../includes/bootstrap.php';
$admin = require_role(['admin']);
$type = (string) ($_GET['type'] ?? '');
$id = filter_var($_GET['id'] ?? null, FILTER_VALIDATE_INT);
$records = [
    'reward' => ['title' => 'Reward details', 'table' => 'rewards', 'list' => 'pages/rewards.php', 'form' => 'pages/reward-form.php'],
    'promo' => ['title' => 'Promotion details', 'table' => 'promos', 'list' => 'pages/promos.php', 'form' => 'pages/promo-form.php'],
    'employee' => ['title' => 'Employee details', 'table' => 'users', 'list' => 'pages/staff.php', 'form' => 'pages/staff-form.php'],
    'menu' => ['title' => 'Menu item details', 'table' => 'menu_items', 'list' => 'pages/menu.php', 'form' => 'pages/menu-form.php'],
];
if (!isset($records[$type]) || !$id) {
    flash('Choose a valid record to view.', 'error');
    redirect('pages/admin.php');
}
$config = $records[$type];
if ($type === 'employee') {
    $query = db()->prepare("SELECT id, name, phone, active, perm_stamp, perm_redeem, created_at FROM users WHERE id = ? AND role = 'cashier'");
} else {
    $query = db()->prepare('SELECT * FROM ' . $config['table'] . ' WHERE id = ?');
}
$query->execute([$id]);
$record = $query->fetch();
if (!$record) {
    flash('That record could not be found.', 'error');
    redirect($config['list']);
}
$pageTitle = $config['title'];
$activePage = $type === 'employee' ? 'staff' : ($type === 'promo' ? 'promos' : ($type === 'menu' ? 'menu' : 'rewards'));
$navUser = $admin;
require __DIR__ . '/../includes/header.php';
?>
<section class="admin-page-head">
  <div><span class="eyebrow"><?= $type === 'employee' ? 'Branch employees' : ($type === 'promo' ? 'Shop updates' : ($type === 'menu' ? 'Public menu' : 'Member treats')) ?></span><h1><?= e($config['title']) ?></h1><p>Review the saved information for this record.</p></div>
  <div class="detail-head-actions"><a class="button button-outline" href="<?= e(url($config['list'])) ?>">Back to list</a><a class="button button-dark" href="<?= e(url($config['form'] . '?id=' . (int) $record['id'])) ?>">Edit</a></div>
</section>
<section class="panel record-detail">
  <?php if ($type === 'reward' || $type === 'promo' || $type === 'menu'): ?>
    <div class="record-hero">
      <img src="<?= e(url($record['image_path'] ?: ($type === 'reward' ? 'assets/images/reward-cover.svg' : ($type === 'menu' ? 'assets/images/sip-soul-hero.jpg' : 'assets/images/promo-cover.svg')))) ?>" alt="">
      <div><span class="eyebrow"><?= $type === 'promo' ? 'Promotion post' : ($type === 'menu' ? 'Featured menu item' : 'Reward artwork') ?></span><h2><?= e($type === 'promo' ? $record['title'] : $record['name']) ?></h2></div>
    </div>
  <?php else: ?>
    <div class="record-person-heading"><span class="avatar"><?= e(strtoupper(substr($record['name'], 0, 1))) ?></span><div><span class="eyebrow">Counter employee</span><h2><?= e($record['name']) ?></h2></div></div>
  <?php endif; ?>
  <dl class="record-detail-grid">
    <?php if ($type === 'reward'): ?>
      <div><dt>Description</dt><dd><?= e($record['description'] ?: 'No description provided.') ?></dd></div>
      <div><dt>Stamps to redeem</dt><dd><?= (int) $record['stamps_required'] ?> stamps</dd></div>
      <div><dt>Availability</dt><dd><?= $record['active'] ? 'Available to customers' : 'Paused' ?></dd></div>
      <?php
      $usage = db()->prepare("SELECT COUNT(*) FROM transactions WHERE reward_id = ? AND type = 'redeem'");
      $usage->execute([(int) $record['id']]);
      ?>
      <div><dt>Times redeemed</dt><dd><?= (int) $usage->fetchColumn() ?></dd></div>
    <?php elseif ($type === 'promo'): ?>
      <div><dt>Description</dt><dd><?= e($record['description'] ?: 'No post copy provided.') ?></dd></div>
      <div><dt>Type</dt><dd><?= $record['type'] === 'redeemable' ? 'Account-redeemable offer' : ($record['type'] === 'multiplier' ? (int) $record['multiplier'] . '× purchase stamps' : 'Shop announcement') ?></dd></div>
      <?php if ($record['type'] === 'redeemable'): ?>
        <div><dt>Offer</dt><dd><?= e(promo_offer_label($record)) ?></dd></div>
        <div><dt>Offer details</dt><dd><?= e($record['offer_details'] ?: 'No additional terms.') ?></dd></div>
        <div><dt>Redemption limit</dt><dd><?= e(promo_frequency_label($record)) ?></dd></div>
        <?php $usage = db()->prepare("SELECT COUNT(*) FROM promo_redemptions WHERE promo_id = ? AND status = 'redeemed'"); $usage->execute([(int) $record['id']]); ?>
        <div><dt>Times redeemed</dt><dd><?= (int) $usage->fetchColumn() ?></dd></div>
      <?php else: ?>
      <div><dt>Schedule</dt><dd>
        <?php $days = ['Sun', 'Mon', 'Tue', 'Wed', 'Thu', 'Fri', 'Sat']; $weekdays = array_filter(explode(',', (string) $record['weekdays']), 'strlen'); ?>
        <?= e($weekdays ? implode(', ', array_map(static fn ($day) => $days[(int) $day], $weekdays)) : 'Every day') ?>
      </dd></div>
      <?php endif; ?>
      <div><dt>Dates</dt><dd><?= e($record['start_date'] ?: 'Any start') ?> — <?= e($record['end_date'] ?: 'No end date') ?></dd></div>
      <div><dt>Status</dt><dd><?= $record['active'] ? 'Live' : 'Paused' ?></dd></div>
      <div><dt>Created</dt><dd><?= e($record['created_at']) ?></dd></div>
    <?php elseif ($type === 'menu'): ?>
      <div><dt>Description</dt><dd><?= e($record['description']) ?></dd></div>
      <div><dt>Category</dt><dd><?= e($record['category']) ?></dd></div>
      <div><dt>Price display</dt><dd><?= e($record['price_label']) ?></dd></div>
      <div><dt>Availability</dt><dd><?= $record['available'] ? 'Shown on public menu' : 'Hidden from public menu' ?></dd></div>
      <div><dt>Stamp eligibility</dt><dd><?= $record['qualifies_for_stamp'] ? 'Qualifies for a purchase stamp' : 'Does not qualify' ?></dd></div>
      <div><dt>Display order</dt><dd><?= (int) $record['sort_order'] ?></dd></div>
    <?php else: ?>
      <div><dt>Phone number</dt><dd><?= e($record['phone']) ?></dd></div>
      <div><dt>Sign-in status</dt><dd><?= $record['active'] ? 'Active' : 'Paused' ?></dd></div>
      <div><dt>Stamp permission</dt><dd><?= $record['perm_stamp'] ? 'Can add stamps' : 'Not allowed' ?></dd></div>
      <div><dt>Reward permission</dt><dd><?= $record['perm_redeem'] ? 'Can redeem rewards' : 'Not allowed' ?></dd></div>
      <div><dt>Joined</dt><dd><?= e($record['created_at']) ?></dd></div>
    <?php endif; ?>
  </dl>
</section>
<?php require __DIR__ . '/../includes/footer.php'; ?>
