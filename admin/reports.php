<?php
require_once __DIR__ . '/../includes/functions.php';
require_admin();
$pageTitle = 'Reports';
require __DIR__ . '/../includes/header.php';
$page = max(1, (int) ($_GET['page'] ?? 1)); $per = 10;
$total = (int) Database::value("SELECT COUNT(*) FROM reports WHERE status = 'open'");
$rows = Database::all("SELECT rp.*, r.title, u.full_name AS reporter FROM reports rp
                       JOIN resources r ON r.id = rp.resource_id JOIN users u ON u.id = rp.reporter_id
                       WHERE rp.status = 'open' ORDER BY rp.created_at DESC LIMIT $per OFFSET " . (($page - 1) * $per));
?>
<h1 class="h3 mb-3">Open reports <span class="badge text-bg-danger"><?= $total ?></span></h1>
<?php foreach ($rows as $rp): ?>
  <div class="card shadow-sm mb-3 admin-row"><div class="card-body d-flex flex-column flex-md-row justify-content-between gap-3">
    <div>
      <h2 class="h6 mb-1"><a href="<?= url('resource.php?id=' . (int) $rp['resource_id']) ?>"><?= e($rp['title']) ?></a></h2>
      <div class="small"><span class="badge text-bg-warning"><?= e(str_replace('_', ' ', $rp['reason'])) ?></span> reported by <?= e($rp['reporter']) ?> on <?= e(date('d M Y', strtotime($rp['created_at']))) ?></div>
      <?php if ($rp['details']): ?><div class="small mt-1"><?= e($rp['details']) ?></div><?php endif; ?>
    </div>
    <div class="d-flex gap-2 align-items-start text-nowrap">
      <button class="btn btn-sm btn-outline-secondary" data-admin='<?= e(json_encode(['action' => 'report', 'id' => (int) $rp['id'], 'decision' => 'dismiss'])) ?>'>Dismiss</button>
      <button class="btn btn-sm btn-danger" data-confirm="Remove this resource permanently?" data-admin='<?= e(json_encode(['action' => 'report', 'id' => (int) $rp['id'], 'decision' => 'remove'])) ?>'>Remove resource</button>
    </div></div></div>
<?php endforeach; ?>
<?php if (!$rows): ?><p class="text-muted text-center py-4">No open reports.</p><?php endif; ?>
<?= pagination($page, (int) ceil($total / $per)) ?>
<?php require __DIR__ . '/../includes/footer.php'; ?>
