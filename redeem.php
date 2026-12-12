<?php
require 'config.php';
$user = require_login();
$msg = $error = '';

function log_attempt($pdo, $userId, $result) {
    $pdo->prepare('INSERT INTO attempt_logs (user_id, ip_address, result) VALUES (?, ?, ?)')
        ->execute([$userId, $_SERVER['REMOTE_ADDR'], $result]);
}

if ($_SERVER['REQUEST_METHOD'] === 'POST') {
    check_csrf();

    // Block guessing: 5 wrong tries in 15 minutes
    $st = $pdo->prepare("SELECT COUNT(*) FROM attempt_logs
        WHERE user_id = ? AND result <> 'success' AND created_at > NOW() - INTERVAL 15 MINUTE");
    $st->execute([$user['id']]);

    if ($st->fetchColumn() >= 5) {
        $error = 'Too many wrong tries. Try again after 15 minutes.';
    } else {
        $code = preg_replace('/[^A-Z0-9]/', '', strtoupper((string)($_POST['code'] ?? '')));
        $hash = hash('sha256', $code);

        $pdo->beginTransaction();
        // One query checks and marks the code, so it cannot be used twice
        $update = $pdo->prepare("UPDATE codes c JOIN batches b ON b.id = c.batch_id
            SET c.status = 'redeemed', c.redeemed_by = ?, c.redeemed_at = NOW()
            WHERE c.code_hash = ? AND c.status = 'unused' AND b.status = 'dispatched'");
        $update->execute([$user['id'], $hash]);
        $ok = $update->rowCount() === 1;

        $st = $pdo->prepare('SELECT c.id, c.status, p.points_per_box FROM codes c
            JOIN batches b ON b.id = c.batch_id
            JOIN products p ON p.id = b.product_id WHERE c.code_hash = ?');
        $st->execute([$hash]);
        $row = $st->fetch();

        if ($ok) {
            $pdo->prepare("INSERT INTO points_ledger (user_id, points, type, code_id) VALUES (?, ?, 'earn', ?)")
                ->execute([$user['id'], $row['points_per_box'], $row['id']]);
            log_attempt($pdo, $user['id'], 'success');
            $msg = $row['points_per_box'] . ' points added.';
        } else {
            $result = !$row ? 'invalid' : ($row['status'] === 'redeemed' ? 'used' : 'inactive');
            log_attempt($pdo, $user['id'], $result);
            $error = ['invalid'  => 'This code is not valid. Check it and type again.',
                      'used'     => 'This code has already been used.',
                      'inactive' => 'This code is not active.'][$result];
        }
        $pdo->commit();
    }
}
page_start('Enter box code');
?>
<p><?= e($msg) ?></p>
<p class="error"><?= e($error) ?></p>
<form method="post">
  <?= csrf_field() ?>
  <label>Code from your box <input name="code" maxlength="20" autocomplete="off" required></label>
  <button>Get points</button>
</form>
<p><a href="index.php">See my points</a></p>
