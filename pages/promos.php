<?php
require_once __DIR__ . '/../includes/bootstrap.php';
$admin = require_role(['admin']);
$promos = db()->query('SELECT * FROM promos ORDER BY id DESC')->fetchAll();
$days = ['Sun', 'Mon', 'Tue', 'Wed', 'Thu', 'Fri', 'Sat'];
$pageTitle = 'Promotions';
$activePage = 'promos';
$navUser = $admin;
require __DIR__ . '/../includes/header.php';
?>
<section class="admin-page-head">
  <div><span class="eyebrow">Shop updates</span><h1>Promotions</h1><p>Create photo-led announcements, stamp offers, and account-redeemable deals.</p></div>
  <a class="button button-dark" href="<?= e(url('pages/promo-form.php')) ?>">Create promotion <span aria-hidden="true">+</span></a>
</section>
<section class="admin-section-head"><div><span class="eyebrow">Your calendar</span><h2>Promotion posts</h2></div><span class="admin-date-chip"><?= count($promos) ?> posts</span></section>
<?php if (!$promos): ?>
  <div class="panel empty-state compact"><span class="empty-mark">✳</span><p>No promotions yet. Publish your first post.</p></div>
<?php else: ?>
  <div class="promo-grid">
    <?php foreach ($promos as $promo):
      $schedule = array_filter(explode(',', (string) $promo['weekdays']), 'strlen');
      $when = $promo['type'] === 'redeemable'
        ? promo_frequency_label($promo)
        : ($schedule ? implode(', ', array_map(static fn ($n) => $days[(int) $n], $schedule)) : 'Every day');
      $postLabel = $promo['type'] === 'redeemable'
        ? promo_offer_label($promo)
        : ($promo['type'] === 'multiplier' ? (int) $promo['multiplier'] . '× stamp offer' : 'From the coffee club');
    ?>
      <article class="promo-post">
        <div class="promo-art">
          <img src="<?= e(url($promo['image_path'] ?: 'assets/images/promo-cover.svg')) ?>" alt="">
          <span class="promo-art-label"><?= e($postLabel) ?></span>
        </div>
        <div class="promo-post-body">
          <div class="promo-info">
            <div class="promo-titleline"><b><?= e($promo['title']) ?></b><span class="promo-status <?= $promo['active'] ? 'promo-on' : '' ?>"><?= $promo['active'] ? 'Live' : 'Paused' ?></span></div>
            <p><?= e($promo['description']) ?></p>
            <small><?= e($when) ?> · <?= e($promo['start_date'] ?: 'Any start') ?> — <?= e($promo['end_date'] ?: 'No end') ?></small>
            <?php if ($promo['type'] === 'redeemable'): ?><small class="promo-terms"><?= e($promo['offer_details'] ?: 'No additional terms.') ?></small><?php endif; ?>
          </div>
          <div class="record-actions">
            <a class="button button-outline button-small" href="<?= e(url('pages/record.php?type=promo&id=' . (int) $promo['id'])) ?>">View details</a>
            <a class="button button-dark button-small" href="<?= e(url('pages/promo-form.php?id=' . (int) $promo['id'])) ?>">Edit</a>
          </div>
          <form method="post" action="<?= e(url('actions/save-promo.php')) ?>" class="promo-toggle-form">
            <?= csrf_field() ?><input type="hidden" name="id" value="<?= (int) $promo['id'] ?>">
            <input type="hidden" name="title" value="<?= e($promo['title']) ?>"><input type="hidden" name="description" value="<?= e($promo['description']) ?>">
            <input type="hidden" name="type" value="<?= e($promo['type']) ?>"><input type="hidden" name="multiplier" value="<?= (int) $promo['multiplier'] ?>">
            <input type="hidden" name="offer_type" value="<?= e($promo['offer_type']) ?>"><input type="hidden" name="offer_value" value="<?= e($promo['offer_value']) ?>">
            <input type="hidden" name="offer_details" value="<?= e($promo['offer_details']) ?>"><input type="hidden" name="frequency" value="<?= e($promo['frequency']) ?>">
            <input type="hidden" name="start_date" value="<?= e($promo['start_date']) ?>"><input type="hidden" name="end_date" value="<?= e($promo['end_date']) ?>">
            <?php foreach ($schedule as $day): ?><input type="hidden" name="weekdays[]" value="<?= (int) $day ?>"><?php endforeach; ?>
            <input type="hidden" name="active" value="<?= $promo['active'] ? '0' : '1' ?>">
            <button class="text-button" type="submit"><?= $promo['active'] ? 'Pause promotion' : 'Publish again' ?></button>
          </form>
        </div>
      </article>
    <?php endforeach; ?>
  </div>
<?php endif; ?>
<?php require __DIR__ . '/../includes/footer.php'; ?>
