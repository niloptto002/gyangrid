<?php /** shared fields for upload + edit. expects $old, optional $showFile */ ?>
<div class="mb-3"><label class="form-label">Title</label><input class="form-control" name="title" data-label="Title" required maxlength="200" value="<?= e($old['title']) ?>"></div>
<div class="row g-2 mb-3">
  <div class="col-md-6"><label class="form-label">Course</label><select class="form-select" name="course_id" data-label="Course" required>
    <option value="">Select a course</option>
    <?php foreach (courses() as $c): ?><option value="<?= (int) $c['id'] ?>" <?= (string) $c['id'] === (string) $old['course_id'] ? 'selected' : '' ?>><?= e($c['course_code']) ?> - <?= e($c['title']) ?></option><?php endforeach; ?></select></div>
  <div class="col-md-6"><label class="form-label">Type</label><select class="form-select" name="resource_type" data-label="Type" required>
    <option value="">Select a type</option>
    <?php foreach (Resource::TYPES as $k => $label): ?><option value="<?= e($k) ?>" <?= $k === $old['resource_type'] ? 'selected' : '' ?>><?= e($label) ?></option><?php endforeach; ?></select></div>
</div>
<div class="row g-2 mb-3">
  <div class="col-md-8"><label class="form-label">Topic</label><input class="form-control" name="topic" maxlength="120" value="<?= e($old['topic']) ?>"></div>
  <div class="col-md-4"><label class="form-label">Exam year (question papers)</label><input class="form-control" type="number" name="exam_year" min="1990" max="<?= date('Y') ?>" value="<?= e($old['exam_year']) ?>"></div>
</div>
<div class="mb-3"><label class="form-label">Description</label><textarea class="form-control" name="description" rows="3"><?= e($old['description']) ?></textarea></div>
<?php if (!empty($showFile)): ?>
<div class="mb-3"><label class="form-label">File (PDF, PPTX, DOCX, JPG, PNG; max 10 MB)</label>
  <input class="form-control" type="file" name="file" data-label="File" accept=".pdf,.pptx,.docx,.jpg,.jpeg,.png" required></div>
<?php endif; ?>
