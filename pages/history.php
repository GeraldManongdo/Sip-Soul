<?php
require_once __DIR__ . '/../includes/bootstrap.php';
$user = require_role(['customer']);
$query = db()->prepare(
    'SELECT t.type, t.amount, t.reward_name, t.note, t.purchase_ref, t.created_at, m.name AS menu_item_name
     FROM transactions t LEFT JOIN menu_items m ON m.id = t.menu_item_id
     WHERE t.user_id = ? ORDER BY t.id DESC LIMIT 100'
);
$query->execute([(int) $user['id']]);
$history = $query->fetchAll();
$pageTitle = 'Your activity';
$activePage = 'history';
$navUser = $user;
require __DIR__ . '/../includes/header.php';
?>
<section class="welcome-row"><div><span class="eyebrow">The little things add up</span><h1>Your activity.</h1><p class="lede">Every visit, stamp, and treat — all in one place.</p></div><a class="quiet-link" href="<?= e(url('pages/card.php')) ?>">Back to my card <span aria-hidden="true">↗</span></a></section>
<section class="panel history-panel">
  <?php if (!$history): ?>
    <div class="empty-state"><span class="empty-mark">✳</span><h2>Your first visit is waiting.</h2><p>Show your member code at the counter and your activity will start here.</p></div>
  <?php else: ?>
    <?php foreach ($history as $item):
      $isPositive = (int) $item['amount'] > 0;
      $isFree = (int) $item['amount'] === 0;
      $title = match ($item['type']) {
          'stamp' => 'Purchase stamps',
          'bonus' => $item['note'] ?: 'Bonus stamps',
          'adjust' => 'Card adjustment',
          default => $item['note'] === 'Birthday reward' ? 'Birthday treat' : 'Reward redeemed',
      };
    ?>
      <article class="history-row">
        <span class="history-icon <?= $isPositive ? 'icon-positive' : 'icon-neutral' ?>"><?= $isPositive ? '＋' : ($isFree ? '✿' : '−') ?></span>
        <div class="history-detail"><b><?= e($title) ?><?= $item['type'] === 'redeem' && (int) $item['amount'] < 0 ? ' · Redeemed' : '' ?></b><small><?= e($item['menu_item_name'] ?: $item['reward_name'] ?: $item['note'] ?: 'A visit to the shop') ?><?= $item['purchase_ref'] ? ' · Ref ' . e($item['purchase_ref']) : '' ?></small></div>
        <time><?= e(date('M j, Y · g:i a', strtotime($item['created_at'] . ' UTC'))) ?></time>
        <strong class="<?= $isPositive ? 'amount-positive' : '' ?>"><?= $isFree ? 'On us' : (($isPositive ? '+' : '') . (int) $item['amount']) ?></strong>
      </article>
    <?php endforeach; ?>
  <?php endif; ?>
</section>
<?php require __DIR__ . '/../includes/footer.php'; ?>
