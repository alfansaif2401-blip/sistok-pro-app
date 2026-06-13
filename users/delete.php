<?php
require_once __DIR__ . '/../config.php';
Auth::check();
Auth::requireRole(Auth::ROLE_SUPER_ADMIN);

$id = (int)($_GET['id'] ?? 0);
if ($id) {
    $userModel = new User();
    $result = $userModel->delete($id, Auth::user()['id']);
    if ($result['success']) {
        $_SESSION['flash_success'] = $result['message'];
    } else {
        $_SESSION['flash_error'] = $result['message'];
    }
}

header('Location: ' . BASE_URL . '/users/index.php');
exit;
