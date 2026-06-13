<?php
require_once __DIR__ . '/../config.php';
Auth::check();
Auth::requireRole(Auth::ROLE_SUPER_ADMIN);

$id = (int)($_GET['id'] ?? 0);
if ($id) {
    $model  = new Kategori();
    $result = $model->delete($id);
    $_SESSION[$result['success'] ? 'flash_success' : 'flash_error'] = $result['message'];
}

header('Location: ' . BASE_URL . '/kategori/index.php');
exit;
