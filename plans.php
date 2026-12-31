<?php
require __DIR__ . '/config.php';
$u = current_user();

if ($_SERVER['REQUEST_METHOD'] === 'POST') {
    $u = require_login();
    csrf_check();
    $plan = $_POST['plan'] ?? '';
    if (!isset(plans()[$plan])) { flash('Unknown plan.'); header('Location: plans.php'); exit; }
    if ($u['role'] === 'tenant_admin') {
        // Only own tenant's plan can change - scoped by tenant_id.
        db()->prepare("UPDATE tenants SET plan = ? WHERE id = ?")->execute([$plan, $u['tenant_id']]);
        flash('Plan changed to ' . plans()[$plan]['name'] . '.');
    } elseif ($u['role'] === 'super_admin' && !empty($_POST['tenant_id'])) {
        db()->prepare("UPDATE tenants SET plan = ? WHERE id = ?")->execute([$plan, (int)$_POST['tenant_id']]);
        flash('Tenant plan updated.');
    } else {
        flash('Only a Tenant Admin can change the subscription plan.');
    }
    header('Location: plans.php'); exit;
}

$tenants = [];
if ($u && $u['role'] === 'super_admin') {
    $tenants = db()->query("SELECT * FROM tenants ORDER BY name")->fetchAll();
}
layout_start('Subscription Plans');
?>
<h1>Subscription plans</h1>
<div class="grid">
<?php foreach (plans() as $key => $p): ?>
  <div class="card <?= ($u && ($u['tenant_plan'] ?? '') === $key) ? 'plan-current' : '' ?>">
    <h3><?= e($p['name']) ?>
      <?php if ($u && ($u['tenant_plan'] ?? '') === $key): ?><span class="badge">Current</span><?php endif; ?>
    </h3>
    <p class="price">Rs.<?= number_format($p['price']) ?><span class="muted">/month</span></p>
    <ul>
      <?php foreach ($p['features'] as $f): ?><li><?= e($f) ?></li><?php endforeach; ?>
    </ul>
    <?php if ($u && $u['role'] === 'tenant_admin' && ($u['tenant_plan'] ?? '') !== $key): ?>
      <form method="post"><?= csrf_field() ?>
        <input type="hidden" name="plan" value="<?= e($key) ?>">
        <button class="btn" type="submit">Switch to <?= e($p['name']) ?></button>
      </form>
    <?php elseif (!$u): ?>
      <a class="btn" href="register.php">Start with <?= e($p['name']) ?></a>
    <?php endif; ?>
  </div>
<?php endforeach; ?>
</div>

<?php if ($tenants): ?>
<h2>Super Admin: set a tenant's plan</h2>
<form class="card" method="post">
  <?= csrf_field() ?>
  <label>Tenant</label>
  <select name="tenant_id">
    <?php foreach ($tenants as $t): ?>
      <option value="<?= (int)$t['id'] ?>"><?= e($t['name']) ?> (<?= e($t['plan']) ?>)</option>
    <?php endforeach; ?>
  </select>
  <label>Plan</label>
  <select name="plan">
    <?php foreach (plans() as $key => $p): ?>
      <option value="<?= e($key) ?>"><?= e($p['name']) ?></option>
    <?php endforeach; ?>
  </select>
  <p><button class="btn" type="submit">Update plan</button></p>
</form>
<?php endif; ?>
<?php layout_end(); ?>
