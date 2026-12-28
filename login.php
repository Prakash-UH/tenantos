<?php
require __DIR__ . '/config.php';
if (current_user()) { header('Location: dashboard.php'); exit; }
$error = null;
if ($_SERVER['REQUEST_METHOD'] === 'POST') {
    csrf_check();
    $st = db()->prepare("SELECT * FROM users WHERE email = ? AND status = 'active'");
    $st->execute([trim($_POST['email'] ?? '')]);
    $user = $st->fetch();
    if ($user && password_verify($_POST['password'] ?? '', $user['password_hash'])) {
        session_regenerate_id(true);
        $_SESSION['user_id'] = (int)$user['id'];
        flash('Welcome back, ' . $user['name'] . '!');
        header('Location: dashboard.php'); exit;
    }
    $error = 'Invalid email or password.';
}
layout_start('Login');
?>
<h1>Login</h1>
<?php if ($error): ?><div class="alert error"><?= e($error) ?></div><?php endif; ?>
<form class="card" method="post">
  <?= csrf_field() ?>
  <label>Email</label>
  <input type="email" name="email" required value="<?= e($_POST['email'] ?? '') ?>">
  <label>Password</label>
  <input type="password" name="password" required>
  <p><button class="btn" type="submit">Login</button></p>
  <p class="muted">New company? <a href="register.php">Register your tenant</a>.
     Demo: admin@acme.test / admin123</p>
</form>
<?php layout_end(); ?>
