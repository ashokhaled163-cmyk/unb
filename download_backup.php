<?php
require_once __DIR__ . '/config.php';
require_once __DIR__ . '/includes/functions.php';
require_login();
require_role([ROLE_SUPER_ADMIN, ROLE_UNIVERSITY_ADMIN, ROLE_COMPANY_ADMIN]);

$id = (int)$_GET['id'];
$stmt = db()->prepare("SELECT * FROM backup_logs WHERE id = ?");
$stmt->execute([$id]);
$b = $stmt->fetch();

if (!$b || !file_exists($b['file_path'])) {
    http_response_code(404);
    die('النسخة غير موجودة');
}

$ext = $b['format'] === 'sql' ? 'sql' : ($b['format'] === 'csv' ? 'csv' : 'json');
header('Content-Type: application/octet-stream');
header('Content-Length: ' . filesize($b['file_path']));
header('Content-Disposition: attachment; filename="' . basename($b['file_path']) . '"');
readfile($b['file_path']);
exit;
