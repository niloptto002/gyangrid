<?php
require_once __DIR__ . '/../includes/functions.php';
require_admin();
$pageTitle = 'Admin dashboard';
$stats = [
  ['Total users', (int) Database::value('SELECT COUNT(*) FROM users'), 'bi-people'],
  ['Approved resources', (int) Database::value("SELECT COUNT(*) FROM resources WHERE status='approved'"), 'bi-journal-check'],
  ['Pending review', (int) Database::value("SELECT COUNT(*) FROM resources WHERE status='pending'"), 'bi-hourglass-split'],
  ['Uploads this week', (int) Database::value('SELECT COUNT(*) FROM resources WHERE created_at >= DATE_SUB(NOW(), INTERVAL 7 DAY)'), 'bi-cloud-upload'],
  ['Open reports', (int) Database::value("SELECT COUNT(*) FROM reports WHERE status='open'"), 'bi-flag'],
];
$monthly = Database::all("SELECT DATE_FORMAT(created_at,'%Y-%m') AS m, COUNT(*) AS c FROM resources
                          WHERE created_at >= DATE_SUB(CURDATE(), INTERVAL 5 MONTH) GROUP BY DATE_FORMAT(created_at,'%Y-%m') ORDER BY m");
$perDept = Database::all("SELECT d.code, COUNT(r.id) AS c FROM departments d
                          LEFT JOIN courses c ON c.department_id = d.id LEFT JOIN resources r ON r.course_id = c.id AND r.status='approved'
                          GROUP BY d.id, d.code ORDER BY d.code");
$extraScripts = '<script src="https://cdn.jsdelivr.net/npm/chart.js@4.4.3/dist/chart.umd.min.js"></script><script>'
  . 'const monthly=' . json_encode($monthly) . ',perDept=' . json_encode($perDept) . ';'
  . 'new Chart(document.getElementById("chartMonthly"),{type:"bar",data:{labels:monthly.map(x=>x.m),datasets:[{label:"Uploads",data:monthly.map(x=>+x.c),backgroundColor:"#0d6efd"}]},options:{plugins:{legend:{display:false}},scales:{y:{beginAtZero:true,ticks:{precision:0}}}}});'
  . 'new Chart(document.getElementById("chartDept"),{type:"doughnut",data:{labels:perDept.map(x=>x.code),datasets:[{data:perDept.map(x=>+x.c)}]}});'
  . '</script>';
require __DIR__ . '/../includes/header.php';
?>
<h1 class="h3 mb-3">Admin dashboard</h1>
<div class="row g-3 mb-4">
  <?php foreach ($stats as [$label, $n, $icon]): ?>
    <div class="col-6 col-md-4 col-lg"><div class="card shadow-sm text-center"><div class="card-body">
      <i class="bi <?= $icon ?> fs-3 text-primary"></i><div class="fs-3 fw-bold"><?= $n ?></div><div class="small text-muted"><?= e($label) ?></div></div></div></div>
  <?php endforeach; ?>
</div>
<div class="row g-3">
  <div class="col-lg-7"><div class="card shadow-sm"><div class="card-body"><h2 class="h6">Uploads per month</h2><canvas id="chartMonthly" height="140"></canvas></div></div></div>
  <div class="col-lg-5"><div class="card shadow-sm"><div class="card-body"><h2 class="h6">Approved resources per department</h2><canvas id="chartDept" height="200"></canvas></div></div></div>
</div>
<?php require __DIR__ . '/../includes/footer.php'; ?>
