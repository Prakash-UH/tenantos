<?php
require __DIR__ . '/config.php';
$u = require_login();
$pdo = db();
$isSuper = $u['role'] === 'super_admin';

if ($isSuper) {
    $tenantCount = (int)$pdo->query("SELECT COUNT(*) FROM tenants")->fetchColumn();
    $userCount   = (int)$pdo->query("SELECT COUNT(*) FROM users")->fetchColumn();
    $tenants = $pdo->query("SELECT t.*, COUNT(u.id) AS members FROM tenants t
                            LEFT JOIN users u ON u.tenant_id = t.id
                            GROUP BY t.id ORDER BY t.created_at")->fetchAll();
} else {
    // Tenant isolation: every count is scoped to the logged-in tenant.
    $st = $pdo->prepare("SELECT COUNT(*) FROM users WHERE tenant_id = ?");
    $st->execute([$u['tenant_id']]);
    $userCount = (int)$st->fetchColumn();
    $tenantCount = 1;
    $tenants = [];
}
$plan = plans()[$u['tenant_plan'] ?? 'free'] ?? plans()['free'];
layout_start('Dashboard');
?>
<h1>Dashboard</h1>
<p class="muted">Logged in as <?= e($u['name']) ?> (<?= e(role_label($u['role'])) ?>)
<?php if ($u['tenant_name']): ?>at <?= e($u['tenant_name']) ?><?php endif; ?>.</p>

<div class="grid">
  <div class="card"><div class="stat"><?= $tenantCount ?></div><p><?= $isSuper ? 'Tenants on platform' : 'Your tenant' ?></p></div>
  <div class="card"><div class="stat"><?= $userCount ?></div><p><?= $isSuper ? 'Total users' : 'Users in your tenant' ?></p></div>
  <?php if (!$isSuper): ?>
  <div class="card"><div class="stat"><?= e($plan['name']) ?></div>
    <p>Current plan - <?= $userCount ?> / <?= $plan['users'] ?> user seats used.
    <a href="plans.php">Change plan</a></p></div>
  <?php endif; ?>
  <div class="card"><div class="stat"><?= e(role_label($u['role'])) ?></div>
    <p>Your access level. <a href="users.php">Manage users</a></p></div>
</div>

<?php if ($isSuper): ?>
<h2>All tenants</h2>
<div class="table-wrap"><table>
  <tr><th>Company</th><th>Slug</th><th>Plan</th><th>Members</th><th>Status</th><th>Created</th></tr>
  <?php foreach ($tenants as $t): ?>
  <tr>
    <td><?= e($t['name']) ?></td><td><?= e($t['slug']) ?></td>
    <td><span class="badge"><?= e(plans()[$t['plan']]['name'] ?? $t['plan']) ?></span></td>
    <td><?= (int)$t['members'] ?></td><td><?= e($t['status']) ?></td><td><?= e($t['created_at']) ?></td>
  </tr>
  <?php endforeach; ?>
</table></div>
<?php else: ?>
<div class="card">
  <h3>Tenant isolation check</h3>
  <p>You only see data belonging to <strong><?= e($u['tenant_name']) ?></strong>.
     Other tenants on this platform are invisible to you - that is the core of
     multi-tenancy. Compare with the Globex demo account to verify.</p>
</div>
<?php endif; ?>
<?php layout_end(); ?>
