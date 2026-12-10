
<?php
require_once __DIR__ . '/includes/functions.php';

$me = require_login();

$r = Database::one(
    'SELECT * FROM resources WHERE id = ?',
    [(int) ($_GET['id'] ?? 0)]
);

if (
    !$r ||
    (
        (int) $r['user_id'] !== (int) $me['id'] &&
        $me['role'] !== 'admin'
    )
) {
    require __DIR__ . '/404.php';
    exit;
}

$errors = [];

$courseDept = Database::value(
    'SELECT department_id FROM courses WHERE id = ?',
    [$r['course_id']]
);

$old = [
    'department_id' => (string) $courseDept,
    'course_id' => $r['course_id'],
    'title' => $r['title'],
    'topic' => (string) $r['topic'],
    'resource_type' => $r['resource_type'],
    'exam_year' => (string) $r['exam_year'],
    'description' => (string) $r['description']
];

if ($_SERVER['REQUEST_METHOD'] === 'POST') {
    require_csrf();

    foreach ($old as $k => $_) {
        $old[$k] = post($k);
    }

    if ($old['title'] === '') {
        $errors[] = "Title can't be empty.";
    }

    if (
        post('department_id') === '__custom' &&
        post('custom_department') === ''
    ) {
        $errors[] = 'Enter your department name.';
    }

    if (
        $old['course_id'] !== '__custom' &&
        !Database::one(
            'SELECT id FROM courses WHERE id = ?',
            [(int) $old['course_id']]
        )
    ) {
        $errors[] = 'Please choose a course.';
    }

    if (
        $old['course_id'] === '__custom' &&
        (
            post('new_course_code') === '' ||
            post('new_course_title') === '' ||
            (int) post('new_course_semester') < 1 ||
            (int) post('new_course_semester') > 12
        )
    ) {
        $errors[] = 'Enter a course code, course name and semester (1–12).';
    }

    if (!isset(Resource::TYPES[$old['resource_type']])) {
        $errors[] = 'Please choose a resource type.';
    }

    $year = $old['exam_year'] !== ''
        ? (int) $old['exam_year']
        : null;

    if (!$errors) {
        $deptId = resolve_department(
            post('department_id'),
            post('custom_department')
        );

        $courseId = resolve_course(
            $old['course_id'],
            (int) ($deptId ?? 0),
            post('new_course_code'),
            post('new_course_title'),
            post('new_course_semester')
        );

        if (!$courseId) {
            $errors[] = 'Choose a department and a valid course.';
        }
    }

    if (!$errors) {
        Resource::update(
            (int) $r['id'],
            [
                'course_id' => $courseId,
                'title' => $old['title'],
                'description' => $old['description'] ?: null,
                'topic' => $old['topic'] ?: null,
                'resource_type' => $old['resource_type'],
                'exam_year' => $year
            ],
            $me['role'] !== 'admin'
        );

        flash(
            'success',
            $me['role'] === 'admin'
                ? 'Resource updated.'
                : 'Updated. It will be reviewed again before it is public.'
        );

        redirect('my-uploads.php');
    }
}

$pageTitle = 'Edit resource';

require __DIR__ . '/includes/header.php';
?>

<div class="row justify-content-center">
    <div class="col-lg-8">

        <h1 class="h3 mb-3">Edit resource</h1>

        <?php foreach ($errors as $er): ?>
            <div class="alert alert-danger py-2">
                <?= e($er) ?>
            </div>
        <?php endforeach; ?>

        <form
            class="card card-body shadow-sm"
            method="post"
            novalidate
            data-validate
        >

            <?= csrf_field() ?>

            <?php
            $showFile = false;
            include __DIR__ . '/includes/resource_form.php';
            ?>

            <div class="d-flex gap-2">

                <button class="btn btn-primary">
                    <i class="bi bi-check-circle me-1"></i>
                    Save changes
                </button>

                <a
                    class="btn btn-outline-secondary"
                    href="<?= url('my-uploads.php') ?>"
                >
                    Cancel
                </a>

            </div>

        </form>

    </div>
</div>

<?php require __DIR__ . '/includes/footer.php'; ?>
