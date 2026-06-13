<?php
/**
 * SiStok Pro - Hapus Barang
 */

require_once __DIR__ . '/../config.php';
Auth::check();
Auth::requireRole(Auth::ROLE_SUPER_ADMIN);

$id = (int)($_GET['id'] ?? 0);

if ($id) {
    $barangModel = new Barang();
    $result = $barangModel->delete($id);
    if ($result['success']) {
        $_SESSION['flash_success'] = $result['message'];
    } else {
        $_SESSION['flash_error'] = $result['message'];
    }
}

header('Location: ' . BASE_URL . '/barang/index.php');
exit;
