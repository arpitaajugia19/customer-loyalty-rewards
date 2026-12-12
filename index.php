<?php
require 'config.php';
$user = require_login();
$st = $pdo->prepare('SELECT COALESCE(SUM(points), 0) FROM points_ledger WHERE user_id = ?');
$st->execute([$user['id']]);
page_start('Hello, ' . $user['name']);
?>
<p class="points"><?= e($st->fetchColumn()) ?></p>
<p>reward points</p>
<p><a href="redeem.php">Enter box code</a></p>
<p><a href="rewards.php">Rewards</a></p>
<?php if ($user['role'] === 'admin'): ?><p><a href="admin.php">Admin panel</a></p><?php endif; ?>
<form method="post" action="logout.php"><?= csrf_field() ?><button>Log out</button></form>
