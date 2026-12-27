<?php
require __DIR__ . '/config.php';
layout_start('Multi-Tenant B2B SaaS');
?>
<section class="hero">
  <span class="badge">Multi-Tenant B2B SaaS Architecture</span>
  <h1>One platform. Every company, isolated.</h1>
  <p>TenantOS lets many companies (tenants) share one application while each
     tenant's users and data stay completely separate, with role-based access
     and subscription plans.</p>
  <p>
    <a class="btn btn-light" href="register.php">Register your company</a>
    <a class="btn" href="login.php">Login</a>
  </p>
</section>

<section id="features">
  <h2>Features</h2>
  <div class="grid">
    <div class="card"><h3>Tenant isolation</h3><p>Every query is scoped by <code>tenant_id</code>. Acme can never see Globex data - try the demo accounts and check.</p></div>
    <div class="card"><h3>Role-based access</h3><p>Super Admin manages the platform, Tenant Admin manages their company, Users get read-only access.</p></div>
    <div class="card"><h3>User management</h3><p>Full CRUD for users inside each tenant, with search, roles and active/inactive status.</p></div>
    <div class="card"><h3>Subscription plans</h3><p>Free, Pro and Enterprise plans with user limits, upgradeable from the Plans page.</p></div>
    <div class="card"><h3>Dashboard &amp; stats</h3><p>Live counts of tenants, users and plan usage, scoped to what your role may see.</p></div>
    <div class="card"><h3>Secure by default</h3><p>Hashed passwords, CSRF tokens on every form, prepared statements everywhere.</p></div>
  </div>
</section>

<section>
  <h2>Demo accounts</h2>
  <div class="table-wrap"><table>
    <tr><th>Role</th><th>Email</th><th>Password</th><th>Sees</th></tr>
    <tr><td>Super Admin</td><td>super@tenantos.local</td><td>admin123</td><td>All tenants</td></tr>
    <tr><td>Tenant Admin (Acme)</td><td>admin@acme.test</td><td>admin123</td><td>Only Acme</td></tr>
    <tr><td>User (Acme)</td><td>user@acme.test</td><td>user123</td><td>Only Acme, read-only</td></tr>
    <tr><td>Tenant Admin (Globex)</td><td>admin@globex.test</td><td>admin123</td><td>Only Globex</td></tr>
  </table></div>
</section>
<?php layout_end(); ?>
