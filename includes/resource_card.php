<?php /** expects $r (a row from Resource::list) and optional $me */ ?>
<div class="col-md-6 col-lg-4 resource-col">
  <div class="card h-100 shadow-sm">
    <div class="card-body d-flex flex-column">
      <div class="d-flex justify-content-between align-items-start mb-2">
        <span class="badge text-bg-primary"><?= e(Resource::TYPES[$r['resource_type']] ?? 'Other') ?></span>
        <?php if (!empty($me)): ?>
          <button class="btn btn-sm btn-link p-0 fs-5" data-bookmark="<?= (int) $r['id'] ?>" title="Bookmark">
            <i class="bi <?= $r['is_bookmarked'] ? 'bi-bookmark-fill' : 'bi-bookmark' ?>"></i></button>
        <?php endif; ?>
      </div>
      <h3 class="h6 card-title"><a class="stretched-link-off text-decoration-none" href="<?= url('resource.php?id=' . (int) $r['id']) ?>"><?= e($r['title']) ?></a></h3>
      <p class="small text-muted mb-1"><?= e($r['course_code']) ?> &middot; <?= e($r['dept_code']) ?> &middot; Sem <?= (int) $r['semester'] ?><?= $r['exam_year'] ? ' &middot; ' . e($r['exam_year']) : '' ?></p>
      <?php if ($r['topic']): ?><p class="small mb-2">Topic: <?= e($r['topic']) ?></p><?php endif; ?>
      <div class="mt-auto d-flex justify-content-between small">
        <span><?= stars($r['avg_rating']) ?> <span class="text-muted">(<?= (int) $r['rating_count'] ?>)</span></span>
        <span class="text-muted"><i class="bi bi-download"></i> <?= (int) $r['download_count'] ?></span>
      </div>
      <div class="small text-muted mt-1">by <?= e($r['uploader']) ?></div>
    </div>
  </div>
</div>
