<?php
require 'config.php';
$user = require_login();
if ($user['role'] !== 'admin') { http_response_code(403); exit('Admins only.'); }

function rows($pdo, $sql) { return $pdo->query($sql)->fetchAll(); }
function table($data, $empty) {
    if (!$data) { echo '<p>' . e($empty) . '</p>'; return; }
    echo '<div style="overflow-x:auto"><table><tr>';
    foreach (array_keys($data[0]) as $h) echo '<th>' . e($h) . '</th>';
    echo '</tr>';
    foreach ($data as $row) {
        echo '<tr>';
        foreach ($row as $v) echo '<td>' . e($v) . '</td>';
        echo '</tr>';
    }
    echo '</table></div>';
}
page_start('Monitoring');
?>
<style>
  main { max-width: 760px; }
  table { border-collapse: collapse; width: 100%; }
  th, td { border-bottom: 1px solid #ccc; padding: 6px; text-align: left; }
</style>
<p><a href="index.php">Back to dashboard</a></p>

<h2>Summary</h2>
<?php table(rows($pdo, "SELECT
  (SELECT COUNT(*) FROM users WHERE role = 'customer') AS Customers,
  (SELECT COUNT(*) FROM codes) AS Codes,
  (SELECT COUNT(*) FROM codes WHERE status = 'redeemed') AS Used,
  (SELECT COUNT(*) FROM redemptions WHERE status = 'pending') AS Pending"), ''); ?>

<h2>Suspicious users (3 or more wrong tries in 24 hours)</h2>
<?php table(rows($pdo, "SELECT u.name AS Name, u.mobile AS Mobile, COUNT(*) AS Wrong
  FROM attempt_logs a JOIN users u ON u.id = a.user_id
  WHERE a.result <> 'success' AND a.created_at > NOW() - INTERVAL 24 HOUR
  GROUP BY u.id, u.name, u.mobile HAVING COUNT(*) >= 3 ORDER BY Wrong DESC"), 'No suspicious users.'); ?>

<h2>Last 20 code attempts</h2>
<?php table(rows($pdo, "SELECT a.created_at AS Time, u.name AS Name, a.result AS Result, a.ip_address AS IP
  FROM attempt_logs a JOIN users u ON u.id = a.user_id ORDER BY a.id DESC LIMIT 20"), 'No attempts yet.'); ?>
