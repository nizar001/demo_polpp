<?php
define('DAMKAR_APP', true);
require_once __DIR__ . '/../config/database.php';

$id = (int)($_GET['id'] ?? 0);
if ($id > 0) {
    $db = getDB();
    // Hapus logo file jika ada
    $stmt = $db->prepare('SELECT logo_path FROM surat WHERE id = ?');
    $stmt->execute([$id]);
    $row = $stmt->fetch();
    if ($row && $row['logo_path']) {
        $path = __DIR__ . '/../' . $row['logo_path'];
        if (is_file($path)) @unlink($path);
    }
    $db->prepare('DELETE FROM surat WHERE id = ?')->execute([$id]);
}
header('Location: ../agenda.php');
exit;
