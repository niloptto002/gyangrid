<?php
require_once __DIR__ . '/../includes/functions.php';
$me = require_admin();
$pageTitle = 'Review queue';
require __DIR__ . '/../includes/header.php';
$page = max(1, (int) ($_GET['page'] ?? 1)); $per = 10;
$f = ['q' => trim((string) ($_GET['q'] ?? ''))];
[$rows, $total] = Resource::list($f, ['status' => 'pending', 'viewer' => $me['id']], $page, $per);
?>
<h1 class="h3 mb-3">Review queue <span class="badge text-bg-warning"><?= $total ?></span></h1>
<form class="mb-3" method="get"><div class="input-group"><input class="form-control" name="q" placeholder="Search pending uploads" value="<?= e($f['q']) ?>"><button class="btn btn-outline-secondary">Search</button></div></form>
<?php foreach ($rows as $r): ?>
  <div class="card shadow-sm mb-3 admin-row"><div class="card-body d-flex flex-column flex-md-row justify-content-between gap-3">
    <div>
      <h2 class="h6 mb-1"><a href="<?= url('resource.php?id=' . (int) $r['id']) ?>"><?= e($r['title']) ?></a></h2>
      <div class="small text-muted"><?= e($r['course_code']) ?> &middot; <?= e(Resource::TYPES[$r['resource_type']]) ?> &middot; by <?= e($r['uploader']) ?> &middot; <?= e(human_size((int) $r['file_size'])) ?></div>
      <?php if ($r['description']): ?><div class="small mt-1"><?= e(mb_strimwidth($r['description'], 0, 160, '...')) ?></div><?php endif; ?>
    </div>
    <div class="d-flex gap-2 align-items-start text-nowrap">
      <a class="btn btn-sm btn-outline-secondary" href="<?= url('download.php?id=' . (int) $r['id']) ?>">Preview file</a>
      <button class="btn btn-sm btn-success" data-admin='<?= e(json_encode(['action' => 'review', 'id' => (int) $r['id'], 'decision' => 'approve'])) ?>'>Approve</button>
      <button class="btn btn-sm btn-danger" data-admin='<?= e(json_encode(['action' => 'review', 'id' => (int) $r['id'], 'decision' => 'reject'])) ?>' data-ask-reason="1">Reject</button>
    </div></div></div>
<?php endforeach; ?>
<?php if (!$rows): ?><p class="text-muted text-center py-4">Nothing is waiting for review.</p><?php endif; ?>
<?= pagination($page, (int) ceil($total / $per)) ?>
<?php require __DIR__ . '/../includes/footer.php'; ?>
