<?php
require_once __DIR__ . '/includes/functions.php';
$me = current_user();
$r = Resource::find((int) ($_GET['id'] ?? 0), (int) ($me['id'] ?? 0));
$canSee = $r && ($r['status'] === 'approved' || ($me && ($me['role'] === 'admin' || (int) $me['id'] === (int) $r['user_id'])));
if (!$canSee) { require __DIR__ . '/404.php'; exit; }
$isOwner = $me && (int) $me['id'] === (int) $r['user_id'];
$mine = $me ? Database::one('SELECT * FROM ratings WHERE user_id = ? AND resource_id = ?', [$me['id'], $r['id']]) : null;
$reviews = Database::all('SELECT rt.rating, rt.feedback, rt.created_at, u.full_name FROM ratings rt JOIN users u ON u.id = rt.user_id
                          WHERE rt.resource_id = ? ORDER BY rt.created_at DESC LIMIT 20', [$r['id']]);
$pageTitle = $r['title'];
require __DIR__ . '/includes/header.php';
$badge = ['pending' => 'warning', 'approved' => 'success', 'rejected' => 'danger'][$r['status']];
?>
<div class="row g-4">
  <div class="col-lg-8">
    <div class="d-flex flex-wrap gap-2 mb-2">
      <span class="badge text-bg-primary"><?= e(Resource::TYPES[$r['resource_type']]) ?></span>
      <span class="badge text-bg-<?= $badge ?>"><?= e(ucfirst($r['status'])) ?></span>
    </div>
    <h1 class="h3"><?= e($r['title']) ?></h1>
    <p class="text-muted"><?= e($r['course_code']) ?> - <?= e($r['course_title']) ?> &middot; <?= e($r['dept_name']) ?> &middot; Semester <?= (int) $r['semester'] ?><?= $r['exam_year'] ? ' &middot; Year ' . e($r['exam_year']) : '' ?></p>
    <?php if ($r['topic']): ?><p><strong>Topic:</strong> <?= e($r['topic']) ?></p><?php endif; ?>
    <?php if ($r['description']): ?><p><?= nl2br(e($r['description'])) ?></p><?php endif; ?>
    <?php if ($r['status'] === 'rejected' && $r['rejection_reason']): ?><div class="alert alert-danger">Rejected: <?= e($r['rejection_reason']) ?></div><?php endif; ?>
    <div class="d-flex flex-wrap gap-2 my-3">
      <a class="btn btn-primary" href="<?= url('download.php?id=' . (int) $r['id']) ?>"><i class="bi bi-download"></i> Download (<?= e(strtoupper(pathinfo($r['file_name'], PATHINFO_EXTENSION))) ?>, <?= human_size((int) $r['file_size']) ?>)</a>
      <?php if ($me && $r['status'] === 'approved'): ?>
        <button class="btn btn-outline-primary" data-bookmark="<?= (int) $r['id'] ?>"><i class="bi <?= $r['is_bookmarked'] ? 'bi-bookmark-fill' : 'bi-bookmark' ?>"></i> Bookmark</button>
        <?php if (!$isOwner): ?><button class="btn btn-outline-danger" data-bs-toggle="collapse" data-bs-target="#reportBox"><i class="bi bi-flag"></i> Report</button><?php endif; ?>
      <?php endif; ?>
      <?php if ($isOwner || is_admin()): ?><a class="btn btn-outline-secondary" href="<?= url('edit-resource.php?id=' . (int) $r['id']) ?>">Edit</a><?php endif; ?>
      <?php if (is_admin()): ?><button class="btn btn-danger" data-admin='<?= e(json_encode(['action' => 'delete_resource', 'id' => (int) $r['id'], 'redirect' => url('browse.php')])) ?>' data-confirm="Delete this resource permanently?">Delete</button><?php endif; ?>
    </div>

    <?php if ($me && !$isOwner && $r['status'] === 'approved'): ?>
    <div class="collapse mb-4" id="reportBox"><div class="card card-body">
      <form id="reportForm" data-id="<?= (int) $r['id'] ?>">
        <div class="mb-2"><select class="form-select" name="reason" required>
          <option value="wrong_content">Wrong content</option><option value="copyright">Copyright</option>
          <option value="spam">Spam</option><option value="inappropriate">Inappropriate</option><option value="other">Other</option></select></div>
        <div class="mb-2"><textarea class="form-control" name="details" maxlength="500" rows="2" placeholder="Details (optional)"></textarea></div>
        <button class="btn btn-danger btn-sm" type="submit">Send report</button>
      </form></div></div>
    <?php endif; ?>

    <h2 class="h5 mt-4">Ratings and feedback</h2>
    <?php if ($me && !$isOwner && $r['status'] === 'approved'): ?>
      <form id="ratingForm" class="card card-body mb-3" data-id="<?= (int) $r['id'] ?>">
        <div class="row g-2 align-items-start">
          <div class="col-md-3"><select class="form-select" name="rating" required>
            <option value="">Your rating</option>
            <?php for ($i = 5; $i >= 1; $i--): ?><option value="<?= $i ?>" <?= $mine && (int) $mine['rating'] === $i ? 'selected' : '' ?>><?= $i ?> star<?= $i > 1 ? 's' : '' ?></option><?php endfor; ?></select></div>
          <div class="col-md-7"><input class="form-control" name="feedback" maxlength="500" placeholder="Feedback (optional)" value="<?= e($mine['feedback'] ?? '') ?>"></div>
          <div class="col-md-2"><button class="btn btn-primary w-100" type="submit"><?= $mine ? 'Update' : 'Submit' ?></button></div>
        </div></form>
    <?php endif; ?>
    <div id="reviewList">
      <?php foreach ($reviews as $rv): ?>
        <div class="border-bottom py-2"><strong><?= e($rv['full_name']) ?></strong>
          <span class="text-warning ms-2"><?= str_repeat('★', (int) $rv['rating']) . str_repeat('☆', 5 - (int) $rv['rating']) ?></span>
          <?php if ($rv['feedback']): ?><div class="small"><?= e($rv['feedback']) ?></div><?php endif; ?></div>
      <?php endforeach; ?>
      <?php if (!$reviews): ?><p class="text-muted small">No ratings yet.</p><?php endif; ?>
    </div>
  </div>
  <div class="col-lg-4"><div class="card shadow-sm"><div class="card-body">
    <div class="fs-2" id="avgRating"><?= $r['avg_rating'] !== null ? e($r['avg_rating']) : '-' ?> <small class="text-warning"><i class="bi bi-star-fill"></i></small></div>
    <div class="text-muted small mb-3"><span id="ratingCount"><?= (int) $r['rating_count'] ?></span> rating(s)</div>
    <ul class="list-unstyled small mb-0">
      <li><i class="bi bi-person"></i> Uploaded by <?= e($r['uploader']) ?></li>
      <li><i class="bi bi-calendar"></i> <?= e(date('d M Y', strtotime($r['created_at']))) ?></li>
      <li><i class="bi bi-download"></i> <?= (int) $r['download_count'] ?> downloads</li>
    </ul>
  </div></div></div>
</div>
<?php require __DIR__ . '/includes/footer.php'; ?>
