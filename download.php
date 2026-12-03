<?php
require __DIR__ . '/config.php';
require_login();
$id = (int)($_GET['id'] ?? 0);
$stmt = db()->prepare('SELECT s.*,u.role FROM submissions s JOIN users u ON u.id=s.user_id WHERE s.id=?');
$stmt->execute([$id]);
$s = $stmt->fetch();
if (!$s) { http_response_code(404); exit('File tidak ditemukan.'); }
$user = current_user();
if ($user['role'] !== 'lecturer' && (int)$s['user_id'] !== (int)$user['id']) {
    http_response_code(403); exit('Kamu tidak memiliki akses ke file ini.');
}
$path = __DIR__ . '/storage/uploads/' . basename($s['stored_name']);
if (!is_file($path)) { http_response_code(404); exit('File fisik tidak ditemukan di server.'); }
header('X-Content-Type-Options: nosniff');
header('Content-Type: application/octet-stream');
header('Content-Length: ' . filesize($path));
header('Content-Disposition: attachment; filename="' . rawurlencode($s['original_name']) . '"');
readfile($path);
exit;
