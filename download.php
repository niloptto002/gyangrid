<?php
require_once __DIR__ . '/includes/functions.php';
$me = current_user();
$r = Database::one('SELECT * FROM resources WHERE id = ?', [(int) ($_GET['id'] ?? 0)]);
$ok = $r && ($r['status'] === 'approved' || ($me && ($me['role'] === 'admin' || (int) $me['id'] === (int) $r['user_id'])));
$file = $r ? __DIR__ . '/uploads/resources/' . basename($r['file_path']) : '';
if (!$ok || !is_file($file)) { http_response_code(404); flash('danger', 'That file is not available.'); redirect('browse.php'); }
Database::run('UPDATE resources SET download_count = download_count + 1 WHERE id = ?', [$r['id']]);
$ext = strtolower(pathinfo($r['file_path'], PATHINFO_EXTENSION));
$mimes = ['pdf' => 'application/pdf', 'jpg' => 'image/jpeg', 'jpeg' => 'image/jpeg', 'png' => 'image/png',
  'pptx' => 'application/vnd.openxmlformats-officedocument.presentationml.presentation',
  'docx' => 'application/vnd.openxmlformats-officedocument.wordprocessingml.document'];
$safe = preg_replace('/[^A-Za-z0-9._-]+/', '_', $r['title']) . '.' . $ext;
header('Content-Type: ' . ($mimes[$ext] ?? 'application/octet-stream'));
header('Content-Disposition: attachment; filename="' . $safe . '"');
header('Content-Length: ' . filesize($file));
header('X-Content-Type-Options: nosniff');
readfile($file);
exit;
