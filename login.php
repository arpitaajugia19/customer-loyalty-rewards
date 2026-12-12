<?php
require 'config.php';
$error = '';

if ($_SERVER['REQUEST_METHOD'] === 'POST') {
    check_csrf();
    $st = $pdo->prepare('SELECT * FROM users WHERE mobile = ?');
    $st->execute([trim($_POST['mobile'] ?? '')]);
    $user = $st->fetch();
    if ($user && password_verify($_POST['password'] ?? '', $user['password_hash'])) {
        session_regenerate_id(true); // stops session fixation
        $_SESSION['user'] = ['id' => $user['id'], 'name' => $user['name'], 'role' => $user['role']];
        header('Location: index.php');
        exit;
    }
    $error = 'Mobile number or password is wrong.';
}
page_start('Log in');
?>
<?php if (isset($_GET['registered'])): ?><p>Account created. Log in now.</p><?php endif; ?>
<p class="error"><?= e($error) ?></p>
<form method="post">
  <?= csrf_field() ?>
  <label>Mobile number <input name="mobile" inputmode="numeric" required></label>
  <label>Password <input type="password" name="password" required></label>
  <button>Log in</button>
</form>
<p><a href="register.php">New customer? Create account</a></p>
