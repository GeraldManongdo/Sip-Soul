<?php
require_once __DIR__ . '/../includes/bootstrap.php';
$admin = require_role(['admin']);
$search = trim((string) ($_GET['q'] ?? ''));
$type = (string) ($_GET['type'] ?? '');
$from = trim((string) ($_GET['from'] ?? ''));
$to = trim((string) ($_GET['to'] ?? ''));
$where = ['1 = 1'];
$params = [];
$validDate = static function (string $date): bool {
    $parsed = DateTimeImmutable::createFromFormat('!Y-m-d', $date);
    return $parsed && $parsed->format('Y-m-d') === $date;
};
if ($search !== '') {
    $where[] = '(t.purchase_ref LIKE ? OR u.name LIKE ? OR u.email LIKE ? OR u.phone LIKE ? OR u.member_code LIKE ? OR s.name LIKE ? OR m.name LIKE ? OR t.reward_name LIKE ? OR t.note LIKE ?)';
    $like = '%' . $search . '%';
    array_push($params, $like, $like, $like, $like, $like, $like, $like, $like, $like);
}
if (in_array($type, ['stamp', 'bonus', 'redeem', 'adjust'], true)) {
    $where[] = 't.type = ?';
    $params[] = $type;
} else {
    $type = '';
}
if ($from !== '' && $validDate($from)) {
    $where[] = 't.created_at >= ?';
    $params[] = $from . ' 00:00:00';
} else {
    $from = '';
}
if ($to !== '' && $validDate($to)) {
    $where[] = 't.created_at < DATE_ADD(?, INTERVAL 1 DAY)';
    $params[] = $to;
} else {
    $to = '';
}
$query = db()->prepare(
    'SELECT t.id, t.type, t.amount, t.purchase_ref, t.reward_name, t.note, t.created_at,
            u.name AS customer_name, u.phone, u.email, u.member_code,
            s.name AS staff_name, m.name AS menu_item_name
     FROM transactions t
     JOIN users u ON u.id = t.user_id
     LEFT JOIN users s ON s.id = t.staff_id
     LEFT JOIN menu_items m ON m.id = t.menu_item_id
     WHERE ' . implode(' AND ', $where) . '
     ORDER BY t.id DESC LIMIT 200'
);
$query->execute($params);
$transactions = $query->fetchAll();
$pageTitle = 'Transaction activity';
$activePage = 'transactions';
$navUser = $admin;
require __DIR__ . '/../includes/header.php';
?>
<section class="admin-page-head">
  <div><span class="eyebrow">Audit trail</span><h1>Transaction activity</h1><p>Search purchase references, members, staff, and reward activity.</p></div>
  <span class="admin-date-chip">Latest 200 results</span>
</section>
<form class="panel transaction-filters" method="get" action="<?= e(url('pages/transactions.php')) ?>">
  <label class="field"><span>Search</span><input name="q" value="<?= e($search) ?>" placeholder="Receipt, name, email, phone, or member code"></label>
  <label class="field"><span>Activity type</span><select name="type"><option value="">All activity</option><?php foreach (['stamp' => 'Purchase stamp', 'bonus' => 'Bonus', 'redeem' => 'Redemption', 'adjust' => 'Adjustment'] as $value => $label): ?><option value="<?= e($value) ?>" <?= $type === $value ? 'selected' : '' ?>><?= e($label) ?></option><?php endforeach; ?></select></label>
  <label class="field"><span>From</span><input type="date" name="from" value="<?= e($from) ?>"></label>
  <label class="field"><span>To</span><input type="date" name="to" value="<?= e($to) ?>"></label>
  <button class="button button-dark" type="submit">Search activity</button>
</form>
<section class="panel transaction-results">
  <?php if (!$transactions): ?><div class="empty-state compact"><span class="empty-mark">✳</span><p>No transactions match those filters.</p></div><?php else: ?>
    <div class="table-scroll"><table><thead><tr><th>Activity</th><th>Member</th><th>Staff</th><th>Reference / item</th><th>Change</th><th>When</th></tr></thead><tbody>
      <?php foreach ($transactions as $transaction): ?>
        <tr><td><b><?= e(ucfirst($transaction['type'])) ?></b><small>#<?= (int) $transaction['id'] ?></small></td>
          <td><b><?= e($transaction['customer_name']) ?></b><small><?= e($transaction['email'] ?: $transaction['phone']) ?> · <?= e($transaction['member_code']) ?></small></td>
          <td><?= e($transaction['staff_name'] ?: 'Shop') ?></td>
          <td><code><?= e($transaction['purchase_ref'] ?: '—') ?></code><small><?= e($transaction['menu_item_name'] ?: ($transaction['reward_name'] ?: $transaction['note'] ?: '—')) ?></small></td>
          <td><?= (int) $transaction['amount'] === 0 ? 'Treat' : ((int) $transaction['amount'] > 0 ? '+' : '') . (int) $transaction['amount'] ?></td>
          <td><?= e(date('M j, Y · g:i a', strtotime($transaction['created_at'] . ' UTC'))) ?></td></tr>
      <?php endforeach; ?>
    </tbody></table></div>
  <?php endif; ?>
</section>
<?php require __DIR__ . '/../includes/footer.php'; ?>
