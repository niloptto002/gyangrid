<?php
require_once __DIR__ . '/includes/functions.php';
if (current_user()) { redirect('index.php'); }
$errors = []; $old = ['name' => '', 'email' => '', 'department' => '', 'semester' => ''];
if ($_SERVER['REQUEST_METHOD'] === 'POST') {
    require_csrf();
    $old = ['name' => post('name'), 'email' => strtolower(post('email')), 'department' => post('department'), 'semester' => post('semester')];
    $pass = (string) ($_POST['password'] ?? ''); $conf = (string) ($_POST['confirm'] ?? '');
    if ($old['name'] === '') { $errors[] = "Name can't be empty."; }
    if ($old['email'] === '') { $errors[] = "Email can't be empty."; }
    elseif (!filter_var($old['email'], FILTER_VALIDATE_EMAIL)) { $errors[] = 'Enter a valid email address.'; }
    if (strlen($pass) < 8) { $errors[] = 'Password must be at least 8 characters.'; }
    if ($pass !== $conf) { $errors[] = 'Passwords do not match.'; }
    if (!$errors && User::findByEmail($old['email'])) { $errors[] = 'That email is already registered.'; }
    if (!$errors) {
        $dept = $old['department'] !== '' ? (int) $old['department'] : null;
        $sem = $old['semester'] !== '' ? max(1, min(12, (int) $old['semester'])) : null;
        $id = User::create($old['name'], $old['email'], $pass, $dept, $sem);
        session_regenerate_id(true);
        $_SESSION['uid'] = $id;
        flash('success', 'Welcome to GyanGrid!');
        redirect('index.php');
    }
}
$pageTitle = 'Sign up';
require __DIR__ . '/includes/header.php';
?>
<div class="row justify-content-center"><div class="col-md-7 col-lg-5">
  <div class="card shadow-sm"><div class="card-body p-4">
    <h1 class="h4 mb-3">Create your account</h1>
    <?php foreach ($errors as $er): ?><div class="alert alert-danger py-2"><?= e($er) ?></div><?php endforeach; ?>
    <form method="post" novalidate data-validate>
      <?= csrf_field() ?>
      <div class="mb-3"><label class="form-label">Full name</label><input class="form-control" name="name" data-label="Name" required value="<?= e($old['name']) ?>"></div>
      <div class="mb-3"><label class="form-label">Email</label><input class="form-control" type="email" name="email" data-label="Email" required value="<?= e($old['email']) ?>"></div>
      <div class="row g-2 mb-3">
        <div class="col-8"><label class="form-label">Department</label>
          <select class="form-select" name="department"><option value="">Select (optional)</option>
            <?php foreach (departments() as $d): ?><option value="<?= (int) $d['id'] ?>" <?= (string) $d['id'] === $old['department'] ? 'selected' : '' ?>><?= e($d['name']) ?></option><?php endforeach; ?>
          </select></div>
        <div class="col-4"><label class="form-label">Semester</label><input class="form-control" type="number" min="1" max="12" name="semester" value="<?= e($old['semester']) ?>"></div>
      </div>
      <div class="mb-3"><label class="form-label">Password</label><input class="form-control" type="password" id="password" name="password" data-label="Password" minlength="8" required></div>
      <div class="mb-3"><label class="form-label">Confirm password</label><input class="form-control" type="password" name="confirm" data-label="Confirm password" data-match="#password" required></div>
      <button class="btn btn-primary w-100">Sign up</button>
    </form>
    <?php include __DIR__ . '/includes/google_button.php'; ?>
    <p class="text-center small mt-3 mb-0">Already have an account? <a href="<?= url('login.php') ?>">Log in</a></p>
  </div></div>
</div></div>
<?php require __DIR__ . '/includes/footer.php'; ?>
