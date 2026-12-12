<?php
require 'config.php';
$user = require_login();
$admin = $user['role'] === 'admin';
$msg = $error = '';

// Run a prepared query
function q($pdo, $sql, $args = []) {
    $st = $pdo->prepare($sql);
    $st->execute($args);
    return $st;
}

if ($_SERVER['REQUEST_METHOD'] === 'POST') {
    check_csrf();
    $action = $_POST['action'] ?? '';
    $id = (int)($_POST['id'] ?? 0);
    $pdo->beginTransaction();

    if ($action === 'request') {
        // Lock this user so two clicks cannot spend the same points
        q($pdo, 'SELECT id FROM users WHERE id = ? FOR UPDATE', [$user['id']]);
        $balance = (int)q($pdo, 'SELECT COALESCE(SUM(points), 0) FROM points_ledger WHERE user_id = ?', [$user['id']])->fetchColumn();
        $r = q($pdo, 'SELECT * FROM rewards WHERE id = ? AND is_active = 1 FOR UPDATE', [$id])->fetch();
        if (!$r || $r['stock'] < 1) $error = 'This reward is out of stock.';
        elseif ($balance < $r['points_required']) $error = 'You do not have enough points.';
        else {
            q($pdo, 'UPDATE rewards SET stock = stock - 1 WHERE id = ?', [$id]);
            q($pdo, 'INSERT INTO redemptions (user_id, reward_id, points_used) VALUES (?, ?, ?)', [$user['id'], $id, $r['points_required']]);
            q($pdo, "INSERT INTO points_ledger (user_id, points, type, redemption_id) VALUES (?, ?, 'redeem', ?)",
                [$user['id'], -$r['points_required'], $pdo->lastInsertId()]);
            $msg = 'Request sent. Waiting for approval.';
        }
    } elseif ($admin && ($action === 'approved' || $action === 'rejected')) {
        $done = q($pdo, "UPDATE redemptions SET status = ? WHERE id = ? AND status = 'pending'", [$action, $id])->rowCount();
        if ($done && $action === 'rejected') { // give back points and stock
            $x = q($pdo, 'SELECT * FROM redemptions WHERE id = ?', [$id])->fetch();
            q($pdo, "INSERT INTO points_ledger (user_id, points, type, redemption_id) VALUES (?, ?, 'refund', ?)", [$x['user_id'], $x['points_used'], $id]);
            q($pdo, 'UPDATE rewards SET stock = stock + 1 WHERE id = ?', [$x['reward_id']]);
        }
        $msg = 'Request updated.';
    } elseif ($admin && $action === 'add') {
        $name = trim($_POST['name'] ?? '');
        $points = (int)($_POST['points'] ?? 0);
        $stock = (int)($_POST['stock'] ?? 0);
        if ($name === '' || $points < 1 || $stock < 0) $error = 'Enter a name, points and stock.';
        else {
            q($pdo, 'INSERT INTO rewards (name, points_required, stock) VALUES (?, ?, ?)', [$name, $points, $stock]);
            $msg = 'Reward added.';
        }
    }
    $pdo->commit();
}

$balance = q($pdo, 'SELECT COALESCE(SUM(points), 0) FROM points_ledger WHERE user_id = ?', [$user['id']])->fetchColumn();
$rewards = q($pdo, 'SELECT * FROM rewards WHERE is_active = 1 ORDER BY points_required')->fetchAll();
// Admin sees every request, a customer sees only their own
$requests = q($pdo, 'SELECT d.*, r.name AS reward, u.name AS customer FROM redemptions d
    JOIN rewards r ON r.id = d.reward_id JOIN users u ON u.id = d.user_id'
    . ($admin ? '' : ' WHERE d.user_id = ?') . ' ORDER BY d.id DESC', $admin ? [] : [$user['id']])->fetchAll();

function button($action, $id, $label) {
    echo '<form method="post" style="display:inline">' . csrf_field()
       . '<input type="hidden" name="action" value="' . $action . '"><input type="hidden" name="id" value="' . (int)$id . '">'
       . '<button style="width:auto">' . $label . '</button></form> ';
}
page_start('Rewards');
?>
<p><a href="index.php">Back to dashboard</a></p>
<p>Your points: <strong><?= e($balance) ?></strong></p>
<p><?= e($msg) ?></p>
<p class="error"><?= e($error) ?></p>
<?php foreach ($rewards as $r): ?>
  <p><?= e($r['name']) ?>: <?= e($r['points_required']) ?> points, <?= e($r['stock']) ?> left<br>
  <?php button('request', $r['id'], 'Request reward'); ?></p>
<?php endforeach; ?>

<h2><?= $admin ? 'All requests' : 'My requests' ?></h2>
<?php foreach ($requests as $d): ?>
  <p><?= $admin ? e($d['customer']) . ': ' : '' ?><?= e($d['reward']) ?> (<?= e($d['status']) ?>)
  <?php if ($admin && $d['status'] === 'pending') { button('approved', $d['id'], 'Approve'); button('rejected', $d['id'], 'Reject'); } ?></p>
<?php endforeach; ?>

<?php if ($admin): ?>
<h2>Add reward</h2>
<form method="post">
  <?= csrf_field() ?><input type="hidden" name="action" value="add">
  <label>Reward name <input name="name" maxlength="100" required></label>
  <label>Points needed <input type="number" name="points" min="1" required></label>
  <label>Stock <input type="number" name="stock" min="0" required></label>
  <button>Add reward</button>
</form>
<?php endif; ?>
