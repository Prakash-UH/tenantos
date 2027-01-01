<?php
require __DIR__ . '/config.php';
$u = require_login();
$error = null;

if ($_SERVER['REQUEST_METHOD'] === 'POST') {
    csrf_check();
    $action = $_POST['action'] ?? '';
    if ($action === 'profile') {
        db()->prepare("UPDATE users SET name = ? WHERE id = ?")
            ->execute([trim($_POST['name'] ?? ''), $u['id']]);
        flash('Profile updated.');
    } elseif ($action === 'tenant' && $u['role'] === 'tenant_admin') {
        db()->prepare("UPDATE tenants SET name = ? WHERE id = ?")
            ->execute([trim($_POST['tenant_name'] ?? ''), $u['tenant_id']]);
        flash('Company name updated.');
    } elseif ($action === 'password') {
        $st = db()->prepare("SELECT password_hash FROM users WHERE id = ?");
        $st->execute([$u['id']]);
        if (!password_verify($_POST['current'] ?? '', $st->fetchColumn())) {
            $error = 'Current password is wrong.';
        } elseif (strlen($_POST['new'] ?? '') < 6) {
            $error = 'New password must be at least 6 characters.';
        } else {
            db()->prepare("UPDATE users SET password_hash = ? WHERE id = ?")
                ->execute([password_hash($_POST['new'], PASSWORD_DEFAULT), $u['id']]);
            flash('Password changed.');
        }
    }
    if (!$error) { header('Location: settings.php'); exit; }
    $u = current_user();
}

layout_start('Settings');
?>
<h1>Settings</h1>
<?php if ($error): ?><div class="alert error"><?= e($error) ?></div><?php endif; ?>

<form class="card" method="post">
  <?= csrf_field() ?><input type="hidden" name="action" value="profile">
  <h3>Profile</h3>
  <label>Name</label><input name="name" required value="<?= e($u['name']) ?>">
  <label>Email</label><input value="<?= e($u['email']) ?>" disabled>
  <label>Role</label><input value="<?= e(role_label($u['role'])) ?>" disabled>
  <p><button class="btn" type="submit">Save profile</button></p>
</form>

<?php if ($u['role'] === 'tenant_admin'): ?>
<form class="card" method="post">
  <?= csrf_field() ?><input type="hidden" name="action" value="tenant">
  <h3>Company (tenant)</h3>
  <label>Company name</label>
  <input name="tenant_name" required value="<?= e($u['tenant_name']) ?>">
  <label>Plan</label>
  <input value="<?= e(plans()[$u['tenant_plan']]['name'] ?? $u['tenant_plan']) ?>" disabled>
  <p><button class="btn" type="submit">Save company</button>
     <a class="btn btn-ghost" href="plans.php">Change plan</a></p>
</form>
<?php endif; ?>

<form class="card" method="post">
  <?= csrf_field() ?><input type="hidden" name="action" value="password">
  <h3>Change password</h3>
  <label>Current password</label><input type="password" name="current" required>
  <label>New password</label><input type="password" name="new" required minlength="6">
  <p><button class="btn" type="submit">Change password</button></p>
</form>
<?php layout_end(); ?>
