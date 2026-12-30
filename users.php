<?php
require __DIR__ . '/config.php';
$u = require_login();
$pdo = db();
$isSuper = $u['role'] === 'super_admin';
$canManage = $isSuper || $u['role'] === 'tenant_admin';
$error = null;

// Which tenant does an action apply to? Tenant admins are locked to their own
// tenant; only the Super Admin may pick another tenant. This is isolation.
function target_tenant_id($u, $isSuper) {
    if (!$isSuper) return (int)$u['tenant_id'];
    $tid = (int)($_POST['tenant_id'] ?? $_GET['tenant_id'] ?? 0);
    return $tid > 0 ? $tid : null;
}

if ($_SERVER['REQUEST_METHOD'] === 'POST' && $canManage) {
    csrf_check();
    $action = $_POST['action'] ?? '';
    try {
        if ($action === 'create') {
            $tid = target_tenant_id($u, $isSuper);
            $role = $_POST['role'] ?? 'user';
            if (!in_array($role, ['tenant_admin', 'user'], true)) $role = 'user';
            if ($tid === null) throw new Exception('Choose a tenant for the new user.');
            // Enforce plan user limit for the tenant.
            $st = $pdo->prepare("SELECT plan FROM tenants WHERE id = ?");
            $st->execute([$tid]);
            $planKey = $st->fetchColumn();
            if (!$planKey) throw new Exception('Tenant not found.');
            $st = $pdo->prepare("SELECT COUNT(*) FROM users WHERE tenant_id = ?");
            $st->execute([$tid]);
            if ((int)$st->fetchColumn() >= plans()[$planKey]['users']) {
                throw new Exception('Plan user limit reached. Upgrade the plan to add more users.');
            }
            $newName = trim($_POST['name'] ?? '');
            $newEmail = trim($_POST['email'] ?? '');
            if ($newName === '' || !filter_var($newEmail, FILTER_VALIDATE_EMAIL)) {
                throw new Exception('Enter a name and a valid email for the new user.');
            }
            $pdo->prepare("INSERT INTO users (tenant_id, name, email, password_hash, role) VALUES (?, ?, ?, ?, ?)")
                ->execute([$tid, $newName, $newEmail,
                           password_hash(($_POST['password'] ?? '') ?: 'user123', PASSWORD_DEFAULT), $role]);
            flash('User created.');
        } elseif ($action === 'update') {
            $id = (int)$_POST['id'];
            $role = $_POST['role'] ?? 'user';
            if (!in_array($role, ['tenant_admin', 'user'], true)) $role = 'user';
            $status = ($_POST['status'] ?? 'active') === 'inactive' ? 'inactive' : 'active';
            if ($isSuper) {
                $pdo->prepare("UPDATE users SET name = ?, role = ?, status = ? WHERE id = ? AND role != 'super_admin'")
                    ->execute([trim($_POST['name'] ?? ''), $role, $status, $id]);
            } else {
                // Scoped update: cannot touch another tenant's user even by guessing the id.
                $pdo->prepare("UPDATE users SET name = ?, role = ?, status = ? WHERE id = ? AND tenant_id = ? AND role != 'super_admin'")
                    ->execute([trim($_POST['name'] ?? ''), $role, $status, $id, $u['tenant_id']]);
            }
            flash('User updated.');
        } elseif ($action === 'delete') {
            $id = (int)$_POST['id'];
            if ($id === (int)$u['id']) throw new Exception('You cannot delete your own account.');
            if ($isSuper) {
                $pdo->prepare("DELETE FROM users WHERE id = ? AND role != 'super_admin'")->execute([$id]);
            } else {
                $pdo->prepare("DELETE FROM users WHERE id = ? AND tenant_id = ? AND role != 'super_admin'")
                    ->execute([$id, $u['tenant_id']]);
            }
            flash('User deleted.');
        }
        header('Location: users.php'); exit;
    } catch (Exception $ex) {
        $error = $ex->getMessage();
        if ($ex instanceof PDOException) $error = 'That email is already in use.';
    }
}

// List: super admin sees everyone; everyone else only their own tenant.
if ($isSuper) {
    $users = $pdo->query("SELECT u.*, t.name AS tenant_name FROM users u
                          LEFT JOIN tenants t ON t.id = u.tenant_id ORDER BY t.name, u.name")->fetchAll();
    $tenants = $pdo->query("SELECT * FROM tenants ORDER BY name")->fetchAll();
} else {
    $st = $pdo->prepare("SELECT u.*, t.name AS tenant_name FROM users u
                         LEFT JOIN tenants t ON t.id = u.tenant_id
                         WHERE u.tenant_id = ? ORDER BY u.name");
    $st->execute([$u['tenant_id']]);
    $users = $st->fetchAll();
    $tenants = [];
}

$edit = null;
if ($canManage && isset($_GET['edit'])) {
    foreach ($users as $row) if ((int)$row['id'] === (int)$_GET['edit']) $edit = $row;
}

layout_start('Users');
?>
<h1>Users</h1>
<?php if ($error): ?><div class="alert error"><?= e($error) ?></div><?php endif; ?>
<p><input id="user-search" type="search" placeholder="Search users..."></p>

<div class="table-wrap"><table id="users-table">
  <thead><tr><th>Name</th><th>Email</th><th>Role</th>
  <?php if ($isSuper): ?><th>Tenant</th><?php endif; ?>
  <th>Status</th><?php if ($canManage): ?><th>Actions</th><?php endif; ?></tr></thead>
  <tbody>
  <?php foreach ($users as $row): ?>
    <tr>
      <td><?= e($row['name']) ?></td><td><?= e($row['email']) ?></td>
      <td><span class="badge"><?= e(role_label($row['role'])) ?></span></td>
      <?php if ($isSuper): ?><td><?= e($row['tenant_name'] ?? '-') ?></td><?php endif; ?>
      <td><?= e($row['status']) ?></td>
      <?php if ($canManage): ?>
      <td class="actions">
        <?php if ($row['role'] !== 'super_admin'): ?>
          <a class="btn btn-ghost" href="users.php?edit=<?= (int)$row['id'] ?>">Edit</a>
          <form method="post" data-confirm="Delete this user?">
            <?= csrf_field() ?><input type="hidden" name="action" value="delete">
            <input type="hidden" name="id" value="<?= (int)$row['id'] ?>">
            <button class="btn btn-danger" type="submit">Delete</button>
          </form>
        <?php endif; ?>
      </td>
      <?php endif; ?>
    </tr>
  <?php endforeach; ?>
  </tbody>
</table></div>

<?php if (!$canManage): ?>
<p class="muted">You have read-only access. Ask your Tenant Admin to add or change users.</p>
<?php endif; ?>

<?php if ($canManage && $edit): ?>
<h2>Edit user</h2>
<form class="card" method="post">
  <?= csrf_field() ?><input type="hidden" name="action" value="update">
  <input type="hidden" name="id" value="<?= (int)$edit['id'] ?>">
  <label>Name</label><input name="name" required value="<?= e($edit['name']) ?>">
  <label>Role</label>
  <select name="role">
    <option value="user" <?= $edit['role'] === 'user' ? 'selected' : '' ?>>User</option>
    <option value="tenant_admin" <?= $edit['role'] === 'tenant_admin' ? 'selected' : '' ?>>Tenant Admin</option>
  </select>
  <label>Status</label>
  <select name="status">
    <option value="active" <?= $edit['status'] === 'active' ? 'selected' : '' ?>>Active</option>
    <option value="inactive" <?= $edit['status'] === 'inactive' ? 'selected' : '' ?>>Inactive</option>
  </select>
  <p><button class="btn" type="submit">Save changes</button>
     <a class="btn btn-ghost" href="users.php">Cancel</a></p>
</form>
<?php elseif ($canManage): ?>
<h2>Add user</h2>
<form class="card" method="post">
  <?= csrf_field() ?><input type="hidden" name="action" value="create">
  <?php if ($isSuper): ?>
  <label>Tenant</label>
  <select name="tenant_id" required>
    <?php foreach ($tenants as $t): ?>
      <option value="<?= (int)$t['id'] ?>"><?= e($t['name']) ?></option>
    <?php endforeach; ?>
  </select>
  <?php endif; ?>
  <label>Name</label><input name="name" required>
  <label>Email</label><input type="email" name="email" required>
  <label>Temporary password</label><input name="password" placeholder="Defaults to user123">
  <label>Role</label>
  <select name="role"><option value="user">User</option><option value="tenant_admin">Tenant Admin</option></select>
  <p><button class="btn" type="submit">Create user</button></p>
</form>
<?php endif; ?>
<?php layout_end(); ?>
