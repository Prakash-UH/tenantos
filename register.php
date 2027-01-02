<?php
require __DIR__ . '/config.php';
$error = null;
if ($_SERVER['REQUEST_METHOD'] === 'POST') {
    csrf_check();
    $company = trim($_POST['company'] ?? '');
    $name    = trim($_POST['name'] ?? '');
    $email   = trim($_POST['email'] ?? '');
    $pass    = $_POST['password'] ?? '';
    $plan    = $_POST['plan'] ?? 'free';
    if (!isset(plans()[$plan])) $plan = 'free';
    $slug = strtolower(preg_replace('/[^a-z0-9]+/', '-', $company));
    $slug = trim($slug, '-');

    if ($company === '' || $name === '' || !filter_var($email, FILTER_VALIDATE_EMAIL)) {
        $error = 'Please fill company, your name and a valid email.';
    } elseif (strlen($pass) < 6) {
        $error = 'Password must be at least 6 characters.';
    } else {
        try {
            $pdo = db();
            $pdo->beginTransaction();
            $pdo->prepare("INSERT INTO tenants (name, slug, plan) VALUES (?, ?, ?)")
                ->execute([$company, $slug, $plan]);
            $tenantId = (int)$pdo->lastInsertId();
            $pdo->prepare("INSERT INTO users (tenant_id, name, email, password_hash, role) VALUES (?, ?, ?, ?, 'tenant_admin')")
                ->execute([$tenantId, $name, $email, password_hash($pass, PASSWORD_DEFAULT)]);
            $userId = (int)$pdo->lastInsertId();
            $pdo->commit();
            session_regenerate_id(true);
            $_SESSION['user_id'] = $userId;
            flash('Tenant "' . $company . '" created. You are its Tenant Admin.');
            header('Location: dashboard.php'); exit;
        } catch (PDOException $ex) {
            if (db()->inTransaction()) db()->rollBack();
            $error = 'That company name or email is already registered.';
        }
    }
}
layout_start('Register Company');
?>
<h1>Register your company (tenant)</h1>
<?php if ($error): ?><div class="alert error"><?= e($error) ?></div><?php endif; ?>
<form class="card" method="post">
  <?= csrf_field() ?>
  <label>Company name</label>
  <input name="company" required value="<?= e($_POST['company'] ?? '') ?>" placeholder="e.g. Acme Technologies">
  <label>Your name (Tenant Admin)</label>
  <input name="name" required value="<?= e($_POST['name'] ?? '') ?>">
  <label>Email</label>
  <input type="email" name="email" required value="<?= e($_POST['email'] ?? '') ?>">
  <label>Password</label>
  <input type="password" name="password" required minlength="6">
  <label>Plan</label>
  <select name="plan">
    <?php foreach (plans() as $key => $p): ?>
      <option value="<?= e($key) ?>"><?= e($p['name']) ?> - Rs.<?= number_format($p['price']) ?>/month (up to <?= $p['users'] ?> users)</option>
    <?php endforeach; ?>
  </select>
  <p><button class="btn" type="submit">Create tenant</button></p>
</form>
<?php layout_end(); ?>
