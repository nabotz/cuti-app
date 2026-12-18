<?php
require_once __DIR__ . '/../src/portal_auth.php';

$db = mulai_portal();
$user = user_aktif($db);
if (!$user) {
    header('Location: index.php');
    exit;
}
$id = filter_var($_GET['id'] ?? null, FILTER_VALIDATE_INT);
if ($id === false || $id < 1 || !in_array($user['role'], ['hrd', 'karyawan'], true)) {
    http_response_code(404);
    exit('Dokumen tidak tersedia.');
}
$stmt = $db->prepare('SELECT karyawan_id, nama_surat, mime_surat, isi_surat FROM pengajuan WHERE id = ? AND nama_surat IS NOT NULL');
$stmt->execute([$id]);
$p = $stmt->fetch();
if (!$p || ($user['role'] === 'karyawan' && (int) $p['karyawan_id'] !== (int) $user['id'])) {
    http_response_code(404);
    exit('Dokumen tidak tersedia.');
}
$ext = ['application/pdf' => 'pdf', 'image/jpeg' => 'jpg', 'image/png' => 'png', 'text/plain' => 'txt'][$p['mime_surat']];
header('Content-Type: ' . $p['mime_surat']);
header('Content-Disposition: attachment; filename="surat-dokter-' . $id . '.' . $ext . '"');
header('X-Content-Type-Options: nosniff');
header('Content-Length: ' . strlen($p['isi_surat']));
echo $p['isi_surat'];
