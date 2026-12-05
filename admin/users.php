<?php
require_once __DIR__ . '/../includes/functions.php';
$me = require_admin();
$pageTitle = 'Manage users';
require __DIR__ . '/../includes/header.php';
$q = trim((string) ($_GET['q'] ?? '')); $page = max(1, (int) ($_GET['page'] ?? 1)); $per = 10;
$where = $q !== '' ? 'WHERE u.full_name LIKE ? OR u.email LIKE ?' : '';
$p = $q !== '' ? ['%' . $q . '%', '%' . $q . '%'] : [];
$total = (int) Database::value("SELECT COUNT(*) FROM users u $where", $p);
$users = Database::all("SELECT u.*, d.code AS dept_code, (SELECT COUNT(*) FROM resources WHERE user_id = u.id) AS uploads
                        FROM users u LEFT JOIN departments d ON d.id = u.department_id $where ORDER BY u.created_at DESC
                        LIMIT $per OFFSET " . (($page - 1) * $per), $p);
?>
<h1 class="h3 mb-3">Users</h1>
<form class="mb-3" method="get"><div class="input-group"><input class="form-control" name="q" placeholder="Search name or email" value="<?= e($q) ?>"><button class="btn btn-outline-secondary">Search</button></div></form>
<div class="table-responsive"><table class="table align-middle">
  <thead><tr><th>Name</th><th>Email</th><th>Dept</th><th>Uploads</th><th>Role</th><th>Status</th><th class="text-end">Actions</th></tr></thead><tbody>
  <?php foreach ($users as $u): $self = (int) $u['id'] === (int) $me['id']; ?>
    <tr class="user-row"><td><?= e($u['full_name']) ?></td><td><?= e($u['email']) ?></td><td><?= e($u['dept_code'] ?? '-') ?></td><td><?= (int) $u['uploads'] ?></td>
      <td><span class="badge text-bg-<?= $u['role'] === 'admin' ? 'primary' : 'secondary' ?>"><?= e($u['role']) ?></span></td>
      <td><span class="badge text-bg-<?= $u['status'] === 'active' ? 'success' : 'danger' ?>"><?= e($u['status']) ?></span></td>
      <td class="text-end text-nowrap">
        <?php if (!$self): ?>
          <button class="btn btn-sm btn-outline-<?= $u['status'] === 'active' ? 'danger' : 'success' ?>" data-reload="1"
            data-admin='<?= e(json_encode(['action' => 'user', 'id' => (int) $u['id'], 'op' => $u['status'] === 'active' ? 'suspend' : 'activate'])) ?>'><?= $u['status'] === 'active' ? 'Suspend' : 'Activate' ?></button>
          <button class="btn btn-sm btn-outline-secondary" data-reload="1"
            data-admin='<?= e(json_encode(['action' => 'user', 'id' => (int) $u['id'], 'op' => $u['role'] === 'admin' ? 'make_student' : 'make_admin'])) ?>'><?= $u['role'] === 'admin' ? 'Make student' : 'Make admin' ?></button>
        <?php else: ?><span class="text-muted small">You</span><?php endif; ?></td></tr>
  <?php endforeach; ?>
</tbody></table></div>
<?= pagination($page, (int) ceil($total / $per)) ?>
<?php require __DIR__ . '/../includes/footer.php'; ?>
