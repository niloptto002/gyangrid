
<?php /** shared fields for upload + edit. expects $old, optional $showFile */ ?>

<div class="mb-3">
  <label class="form-label">Title</label>
  <input class="form-control" name="title" data-label="Title" required maxlength="200" value="<?= e($old['title']) ?>">
</div>

<div class="row g-2 mb-3">
  <div class="col-md-6">
    <label class="form-label">Department</label>
    <select class="form-select" name="department_id" data-custom-select="department">
      <option value="">Select a department</option>
      <?php foreach (departments() as $d): ?>
        <option value="<?= (int) $d['id'] ?>" <?= (string) $d['id'] === (string) ($old['department_id'] ?? '') ? 'selected' : '' ?>>
          <?= e($d['name']) ?>
        </option>
      <?php endforeach; ?>
      <option value="__custom">Other / Add new department</option>
    </select>
    <input class="form-control mt-2 d-none" name="custom_department" data-custom-field="department" maxlength="120" placeholder="Enter department name">
  </div>

  <div class="col-md-6">
    <label class="form-label">Course</label>
    <select class="form-select" name="course_id" data-custom-select="course" data-label="Course" required>
      <option value="">Select a course</option>
      <?php foreach (courses() as $c): ?>
        <option value="<?= (int) $c['id'] ?>" data-department="<?= (int) $c['department_id'] ?>" <?= (string) $c['id'] === (string) $old['course_id'] ? 'selected' : '' ?>>
          <?= e($c['course_code']) ?> - <?= e($c['title']) ?>
        </option>
      <?php endforeach; ?>
      <option value="__custom">Other / Add new course</option>
    </select>
    <div class="form-text">Choose an existing course or add your own below.</div>
  </div>
</div>

<div class="row g-2 mb-3 d-none" data-custom-course>
  <div class="col-md-4">
    <label class="form-label">Course code</label>
    <input class="form-control" name="new_course_code" maxlength="20" placeholder="e.g. CSE-401">
  </div>
  <div class="col-md-5">
    <label class="form-label">Course name</label>
    <input class="form-control" name="new_course_title" maxlength="150" placeholder="Enter course name">
  </div>
  <div class="col-md-3">
    <label class="form-label">Semester</label>
    <input class="form-control" type="number" name="new_course_semester" min="1" max="12" placeholder="1–12">
  </div>
</div>

<div class="row g-2 mb-3">
  <div class="col-md-6">
    <label class="form-label">Type</label>
    <select class="form-select" name="resource_type" data-label="Type" required>
      <option value="">Select a type</option>
      <?php foreach (Resource::TYPES as $k => $label): ?>
        <option value="<?= e($k) ?>" <?= $k === $old['resource_type'] ? 'selected' : '' ?>>
          <?= e($label) ?>
        </option>
      <?php endforeach; ?>
    </select>
  </div>
</div>

<div class="row g-2 mb-3">
  <div class="col-md-8">
    <label class="form-label">Topic</label>
    <input class="form-control" name="topic" maxlength="120" value="<?= e($old['topic']) ?>">
  </div>
  <div class="col-md-4">
    <label class="form-label">Exam year (question papers)</label>
    <input class="form-control" type="number" name="exam_year" min="1990" max="<?= date('Y') ?>" value="<?= e($old['exam_year']) ?>">
  </div>
</div>

<div class="mb-3">
  <label class="form-label">Description</label>
  <textarea class="form-control" name="description" rows="3"><?= e($old['description']) ?></textarea>
</div>

<?php if (!empty($showFile)): ?>
  <div class="mb-3">
    <label class="form-label">File (PDF, PPTX, DOCX, JPG, PNG; max 10 MB)</label>
    <input class="form-control" type="file" name="file" data-label="File" accept=".pdf,.pptx,.docx,.jpg,.jpeg,.png" required>
  </div>
<?php endif; ?>
