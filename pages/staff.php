<?php
require_once __DIR__ . '/../includes/bootstrap.php';
$admin = require_role(['admin']);
$team = db()->query("SELECT id, name, phone, active, perm_stamp, perm_redeem FROM users WHERE role = 'cashier' ORDER BY name")->fetchAll();
$activeTeamCount = count(array_filter($team, static fn (array $member): bool => (bool) $member['active']));
$pageTitle = 'Branch employees';
$activePage = 'staff';
$navUser = $admin;
require __DIR__ . '/../includes/header.php';
?>
<section class="admin-page-head">
  <div><span class="eyebrow">Your people</span><h1>Branch employees</h1><p>Manage counter logins, shift access, and employee permissions.</p></div>
  <a class="button button-dark" href="<?= e(url('pages/staff-form.php')) ?>">Add employee <span aria-hidden="true">+</span></a>
</section>
<section class="admin-section-head"><div><span class="eyebrow">The people behind the bar</span><h2>Employee access</h2></div><span class="admin-date-chip"><?= $activeTeamCount ?> active / <?= count($team) ?> total</span></section>
<?php if (!$team): ?>
  <div class="panel empty-state compact"><span class="empty-mark">✳</span><p>No branch employees yet. Add the first counter login.</p></div>
<?php else: ?>
  <div class="employee-grid">
    <?php foreach ($team as $member): ?>
      <article class="employee-card">
        <div class="employee-card-head">
          <span class="avatar"><?= e(strtoupper(substr($member['name'], 0, 1))) ?></span>
          <div class="team-identity"><b><?= e($member['name']) ?></b><small><?= e($member['phone']) ?></small></div>
          <span class="promo-status <?= $member['active'] ? 'promo-on' : '' ?>"><?= $member['active'] ? 'Active' : 'Paused' ?></span>
        </div>
        <div class="employee-permissions">
          <span><?= $member['perm_stamp'] ? 'Can add stamps' : 'Stamp access off' ?></span>
          <span><?= $member['perm_redeem'] ? 'Can redeem rewards' : 'Redemption access off' ?></span>
        </div>
        <div class="record-actions">
          <a class="button button-outline button-small" href="<?= e(url('pages/record.php?type=employee&id=' . (int) $member['id'])) ?>">View details</a>
          <a class="button button-dark button-small" href="<?= e(url('pages/staff-form.php?id=' . (int) $member['id'])) ?>">Edit employee</a>
        </div>
      </article>
    <?php endforeach; ?>
  </div>
<?php endif; ?>
<?php require __DIR__ . '/../includes/footer.php'; ?>
