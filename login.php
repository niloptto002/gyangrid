<?php
require_once __DIR__ . '/includes/functions.php';
if (current_user()) { redirect('index.php'); }
$error = ''; $email = '';
if ($_SERVER['REQUEST_METHOD'] === 'POST') {
    require_csrf();
    $email = strtolower(post('email')); $pass = (string) ($_POST['password'] ?? '');
    if ($email === '' || $pass === '') { $error = 'Enter your email and password.'; }
    else {
        [$u, $error] = User::attempt($email, $pass);
        if ($u) {
            session_regenerate_id(true);
            $_SESSION['uid'] = (int) $u['id'];
            flash('success', 'Welcome back, ' . $u['full_name'] . '!');
            redirect($u['role'] === 'admin' ? 'admin/dashboard.php' : 'index.php');
        }
    }
}
$pageTitle = 'Login';
require __DIR__ . '/includes/header.php';
?>
<div class="row justify-content-center"><div class="col-md-6 col-lg-4">
  <div class="card shadow-sm"><div class="card-body p-4">
    <h1 class="h4 mb-3">Log in</h1>
    <?php if ($error): ?><div class="alert alert-danger py-2"><?= e($error) ?></div><?php endif; ?>
    <form method="post" novalidate data-validate>
      <?= csrf_field() ?>
      <div class="mb-3"><label class="form-label">Email</label><input class="form-control" type="email" name="email" data-label="Email" required value="<?= e($email) ?>"></div>
      <div class="mb-3"><label class="form-label">Password</label><input class="form-control" type="password" name="password" data-label="Password" required></div>
      <button class="btn btn-primary w-100">Log in</button>
    </form>
    <?php include __DIR__ . '/includes/google_button.php'; ?>
    <p class="text-center small mt-3 mb-0">New here? <a href="<?= url('signup.php') ?>">Create an account</a></p>
  </div></div>
</div></div>
<?php require __DIR__ . '/includes/footer.php'; ?>
