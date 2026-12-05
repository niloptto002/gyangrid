<?php
require_once __DIR__ . '/includes/functions.php';
$me = require_login();
if ($_SERVER['REQUEST_METHOD'] === 'POST' && post('action') === 'delete') {
    require_csrf();
    $r = Database::one('SELECT id FROM resources WHERE id = ? AND user_id = ?', [(int) post('id'), $me['id']]);
    if ($r) { Resource::delete((int) $r['id']); flash('success', 'Resource deleted.'); }
    redirect('my-uploads.php');
}
$pageTitle = 'My uploads';
require __DIR__ . '/includes/header.php';
$page = max(1, (int) ($_GET['page'] ?? 1)); $per = 10;
$f = ['q' => trim((string) ($_GET['q'] ?? ''))];
[$rows, $total] = Resource::list($f, ['owner' => $me['id'], 'viewer' => $me['id']], $page, $per);
$badge = ['pending' => 'warning', 'approved' => 'success', 'rejected' => 'danger'];
?>
<div class="d-flex justify-content-between align-items-center mb-3"><h1 class="h3 mb-0">My uploads</h1><a class="btn btn-primary" href="<?= url('upload.php') ?>">Upload new</a></div>
<form class="mb-3" method="get"><div class="input-group"><input class="form-control" name="q" placeholder="Search my uploads" value="<?= e($f['q']) ?>"><button class="btn btn-outline-secondary">Search</button></div></form>
<div class="table-responsive"><table class="table align-middle">
  <thead><tr><th>Title</th><th>Course</th><th>Status</th><th class="text-end">Actions</th></tr></thead><tbody>
  <?php foreach ($rows as $r): ?>
    <tr><td><a href="<?= url('resource.php?id=' . (int) $r['id']) ?>"><?= e($r['title']) ?></a>
        <?php if ($r['status'] === 'rejected' && $r['rejection_reason']): ?><div class="small text-danger">Reason: <?= e($r['rejection_reason']) ?></div><?php endif; ?></td>
      <td><?= e($r['course_code']) ?></td>
      <td><span class="badge text-bg-<?= $badge[$r['status']] ?>"><?= e(ucfirst($r['status'])) ?></span></td>
      <td class="text-end text-nowrap">
        <a class="btn btn-sm btn-outline-secondary" href="<?= url('edit-resource.php?id=' . (int) $r['id']) ?>">Edit</a>
        <form class="d-inline" method="post" onsubmit="return confirm('Delete this resource?')">
          <?= csrf_field() ?><input type="hidden" name="action" value="delete"><input type="hidden" name="id" value="<?= (int) $r['id'] ?>">
          <button class="btn btn-sm btn-outline-danger">Delete</button></form></td></tr>
  <?php endforeach; ?>
  <?php if (!$rows): ?><tr><td colspan="4" class="text-center text-muted py-4">You have not uploaded anything yet.</td></tr><?php endif; ?>
</tbody></table></div>
<?= pagination($page, (int) ceil($total / $per)) ?>
<?php require __DIR__ . '/includes/footer.php'; ?>
