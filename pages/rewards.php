<?php
require_once __DIR__ . '/../includes/bootstrap.php';
$admin = require_role(['admin']);
$rewards = db()->query('SELECT * FROM rewards ORDER BY active DESC, stamps_required, id')->fetchAll();
$pageTitle = 'Rewards';
$activePage = 'rewards';
$navUser = $admin;
require __DIR__ . '/../includes/header.php';
?>
<section class="admin-page-head">
  <div><span class="eyebrow">Member treats</span><h1>Rewards</h1><p>Build a reward menu members will look forward to.</p></div>
  <a class="button button-dark" href="<?= e(url('pages/reward-form.php')) ?>">Add reward <span aria-hidden="true">+</span></a>
</section>
<section class="admin-section-head"><div><span class="eyebrow">Your catalog</span><h2>Reward cards</h2></div><span class="admin-date-chip"><?= count($rewards) ?> rewards</span></section>
<?php if (!$rewards): ?>
  <div class="panel empty-state compact"><span class="empty-mark">✦</span><p>No rewards yet. Add the first one.</p></div>
<?php else: ?>
  <div class="reward-gallery">
    <?php foreach ($rewards as $reward): ?>
      <article class="reward-card <?= $reward['active'] ? '' : 'is-paused' ?>">
        <div class="reward-card-art">
          <img src="<?= e(url($reward['image_path'] ?: 'assets/images/reward-cover.svg')) ?>" alt="">
          <h3 class="reward-card-title"><?= e($reward['name']) ?></h3>
          <span class="reward-stamp-badge"><?= (int) $reward['stamps_required'] ?> stamps</span>
        </div>
        <div class="reward-card-body">
          <p><?= e($reward['description'] ?: 'A little treat for a loyal customer.') ?></p>
          <span class="promo-status <?= $reward['active'] ? 'promo-on' : '' ?>"><?= $reward['active'] ? 'Available' : 'Paused' ?></span>
          <div class="record-actions">
            <a class="button button-outline button-small" href="<?= e(url('pages/record.php?type=reward&id=' . (int) $reward['id'])) ?>">View details</a>
            <a class="button button-dark button-small" href="<?= e(url('pages/reward-form.php?id=' . (int) $reward['id'])) ?>">Edit reward</a>
          </div>
        </div>
      </article>
    <?php endforeach; ?>
  </div>
<?php endif; ?>
<?php require __DIR__ . '/../includes/footer.php'; ?>
