<?php
require_once __DIR__ . '/../includes/api_boot.php';
$theme = post('theme') === 'dark' ? 'dark' : 'light';
Database::run('UPDATE users SET theme = ? WHERE id = ?', [$theme, $me['id']]);
json_out(true, 'Theme saved.', ['theme' => $theme]);
