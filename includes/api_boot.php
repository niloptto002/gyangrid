<?php
// Common start for every JSON endpoint: POST only, CSRF token, logged-in user.
define('IS_API', true);
require_once __DIR__ . '/functions.php';
if ($_SERVER['REQUEST_METHOD'] !== 'POST') { json_out(false, 'Invalid request.', [], 405); }
if (!csrf_ok()) { json_out(false, 'Your session expired. Please refresh the page.', [], 419); }
$me = current_user();
if (!$me) { json_out(false, 'Please log in first.', [], 401); }
