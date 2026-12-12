<?php
require 'config.php';
$error = '';
$name = trim($_POST['name'] ?? '');
$mobile = trim($_POST['mobile'] ?? '');

if ($_SERVER['REQUEST_METHOD'] === 'POST') {
    check_csrf();
    $password = $_POST['password'] ?? '';
    if ($name === '' || strlen($name) > 100) $error = 'Enter your name.';
    elseif (!preg_match('/^[6-9]\d{9}$/', $mobile)) $error = 'Enter a valid 10-digit mobile number.';
    elseif (strlen($password) < 8) $error = 'Password must be at least 8 characters.';
    else {
        try {
            $st = $pdo->prepare('INSERT INTO users (name, mobile, password_hash) VALUES (?, ?, ?)');
            $st->execute([$name, $mobile, password_hash($password, PASSWORD_DEFAULT)]);
            header('Location: login.php?registered=1');
            exit;
        } catch (PDOException $ex) {
            if ($ex->getCode() !== '23000') throw $ex;
            $error = 'This mobile number is already registered. Log in instead.';
        }
    }
}
page_start('Create account');
?>
<p class="error"><?= e($error) ?></p>
<form method="post">
  <?= csrf_field() ?>
  <label>Name <input name="name" value="<?= e($name) ?>" required></label>
  <label>Mobile number <input name="mobile" inputmode="numeric" value="<?= e($mobile) ?>" required></label>
  <label>Password <input type="password" name="password" minlength="8" required></label>
  <button>Create account</button>
</form>
<p><a href="login.php">Already registered? Log in</a></p>
