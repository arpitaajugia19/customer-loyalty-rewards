<?php
require 'config.php';
$user = require_login();
if ($user['role'] !== 'admin') { http_response_code(403); exit('Admins only.'); }

$msg = $error = '';
$newCodes = [];

if ($_SERVER['REQUEST_METHOD'] === 'POST') {
    check_csrf();
    $action = $_POST['action'] ?? '';

    if ($action === 'product') {
        $name = trim($_POST['name'] ?? '');
        $points = (int)($_POST['points'] ?? 0);
        if ($name === '' || $points < 1 || $points > 10000) {
            $error = 'Enter a product name and points from 1 to 10000.';
        } else {
            $pdo->prepare('INSERT INTO products (name, points_per_box) VALUES (?, ?)')->execute([$name, $points]);
            $msg = 'Product added.';
        }
    }

    if ($action === 'batch') {
        $product = (int)($_POST['product_id'] ?? 0);
        $batchNo = trim($_POST['batch_no'] ?? '');
        $qty = (int)($_POST['quantity'] ?? 0);
        if (!$product || $batchNo === '' || $qty < 1 || $qty > 500) {
            $error = 'Choose a product, enter a batch number and a quantity from 1 to 500.';
        } else {
            try {
                $pdo->beginTransaction();
                $pdo->prepare('INSERT INTO batches (product_id, batch_no, quantity) VALUES (?, ?, ?)')
                    ->execute([$product, $batchNo, $qty]);
                $batchId = $pdo->lastInsertId();
                $insert = $pdo->prepare('INSERT INTO codes (batch_id, code_hash) VALUES (?, ?)');
                $chars = 'ABCDEFGHJKLMNPQRSTUVWXYZ23456789'; // no 0, O, 1, I
                for ($i = 0; $i < $qty; $i++) {
                    $code = '';
                    for ($j = 0; $j < 12; $j++) $code .= $chars[random_int(0, strlen($chars) - 1)];
                    $insert->execute([$batchId, hash('sha256', $code)]); // only the hash is saved
                    $newCodes[] = $code;
                }
                $pdo->commit();
                $msg = "$qty codes created. Download them now, they cannot be shown again.";
            } catch (PDOException $ex) {
                $pdo->rollBack();
                $newCodes = [];
                if ($ex->getCode() !== '23000') throw $ex;
                $error = 'This batch number already exists.';
            }
        }
    }

    if ($action === 'dispatch' || $action === 'block') {
        $sql = $action === 'dispatch'
            ? "UPDATE batches SET status = 'dispatched' WHERE id = ? AND status = 'generated'"
            : "UPDATE batches SET status = 'blocked' WHERE id = ?";
        $pdo->prepare($sql)->execute([(int)($_POST['batch_id'] ?? 0)]);
        $msg = 'Batch updated.';
    }
}

$products = $pdo->query('SELECT * FROM products WHERE is_active = 1 ORDER BY name')->fetchAll();
$batches = $pdo->query(
    "SELECT b.*, p.name AS product,
       (SELECT COUNT(*) FROM codes c WHERE c.batch_id = b.id AND c.status = 'redeemed') AS used
     FROM batches b JOIN products p ON p.id = b.product_id ORDER BY b.id DESC"
)->fetchAll();

page_start('Admin panel');
?>
<style>
  main { max-width: 760px; }
  select { box-sizing: border-box; width: 100%; padding: 10px; font: inherit; }
  .scroll { overflow-x: auto; }
  table { border-collapse: collapse; width: 100%; }
  th, td { border-bottom: 1px solid #ccc; padding: 6px; text-align: left; }
  td button { width: auto; padding: 4px 10px; }
  td form { display: inline; }
</style>
<p><a href="index.php">Back to dashboard</a></p>
<p><?= e($msg) ?></p>
<p class="error"><?= e($error) ?></p>

<?php if ($newCodes): ?>
  <p><a download="codes.csv" href="data:text/csv;base64,<?= base64_encode("code\n" . implode("\n", $newCodes)) ?>">Download codes (CSV)</a></p>
<?php endif; ?>

<h2>Add product</h2>
<form method="post">
  <?= csrf_field() ?><input type="hidden" name="action" value="product">
  <label>Product name <input name="name" maxlength="100" required></label>
  <label>Points per box <input type="number" name="points" min="1" max="10000" required></label>
  <button>Add product</button>
</form>

<h2>Create batch and codes</h2>
<form method="post">
  <?= csrf_field() ?><input type="hidden" name="action" value="batch">
  <label>Product
    <select name="product_id" required>
      <?php foreach ($products as $p): ?>
        <option value="<?= e($p['id']) ?>"><?= e($p['name']) ?> (<?= e($p['points_per_box']) ?> points)</option>
      <?php endforeach; ?>
    </select>
  </label>
  <label>Batch number <input name="batch_no" maxlength="50" required></label>
  <label>Number of boxes <input type="number" name="quantity" min="1" max="500" required></label>
  <button>Create codes</button>
</form>

<h2>Batches</h2>
<div class="scroll">
<table>
  <tr><th>Batch</th><th>Product</th><th>Used</th><th>Status</th><th>Action</th></tr>
  <?php foreach ($batches as $b): ?>
  <tr>
    <td><?= e($b['batch_no']) ?></td>
    <td><?= e($b['product']) ?></td>
    <td><?= e($b['used']) ?> / <?= e($b['quantity']) ?></td>
    <td><?= e($b['status']) ?></td>
    <td>
      <?php foreach (['generated' => ['dispatch', 'block'], 'dispatched' => ['block'], 'blocked' => []][$b['status']] as $a): ?>
        <form method="post">
          <?= csrf_field() ?>
          <input type="hidden" name="action" value="<?= $a ?>">
          <input type="hidden" name="batch_id" value="<?= e($b['id']) ?>">
          <button><?= ucfirst($a) ?></button>
        </form>
      <?php endforeach; ?>
    </td>
  </tr>
  <?php endforeach; ?>
</table>
</div>
