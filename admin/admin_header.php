<?php
// Ngăn truy cập trực tiếp
if (!defined('ROOT_PATH')) {
    require_once __DIR__ . '/../config/config.php';
}
?>
<!DOCTYPE html>
<html lang="vi">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title><?= isset($page_title) ? htmlspecialchars($page_title) . ' - Admin' : 'Admin Dashboard' ?></title>
    <!-- Bootstrap 5 CSS -->
    <link href="https://cdn.jsdelivr.net/npm/bootstrap@5.3.0/dist/css/bootstrap.min.css" rel="stylesheet">
    <!-- Font Awesome -->
    <link rel="stylesheet" href="https://cdnjs.cloudflare.com/ajax/libs/font-awesome/6.4.0/css/all.min.css">
    <!-- Admin Custom CSS -->
    <link rel="stylesheet" href="<?= BASE_URL ?>/admin/css/style.css">
</head>
<body class="bg-light">

<!-- Thanh điều hướng trên cùng -->
<nav class="navbar navbar-expand-lg navbar-dark bg-dark sticky-top shadow-sm">
    <div class="container-fluid px-4">
        <a class="navbar-brand fw-bold" href="<?= BASE_URL ?>/admin/index.php">
            <i class="fa fa-shoe-prints text-warning me-2"></i> Admin Panel
        </a>
        <button class="navbar-toggler" type="button" data-bs-toggle="collapse" data-bs-target="#adminNav">
            <span class="navbar-toggler-icon"></span>
        </button>
        <div class="collapse navbar-collapse" id="adminNav">
            <ul class="navbar-nav me-auto mb-2 mb-lg-0">
                <li class="nav-item">
                    <a class="nav-link <?= (strpos($_SERVER['PHP_SELF'], 'admin/index.php') !== false) ? 'active' : '' ?>"
                       href="<?= BASE_URL ?>/admin/index.php">
                        <i class="fa fa-tachometer-alt me-1"></i> Dashboard
                    </a>
                </li>
                <li class="nav-item">
                    <a class="nav-link <?= (strpos($_SERVER['PHP_SELF'], '/product/') !== false) ? 'active' : '' ?>"
                       href="<?= BASE_URL ?>/admin/product/index.php">
                        <i class="fa fa-box me-1"></i> Sản phẩm
                    </a>
                </li>
                <li class="nav-item">
                    <a class="nav-link <?= (strpos($_SERVER['PHP_SELF'], '/category/') !== false) ? 'active' : '' ?>"
                       href="<?= BASE_URL ?>/admin/category/index.php">
                        <i class="fa fa-tags me-1"></i> Danh mục
                    </a>
                </li>
                <li class="nav-item">
                    <a class="nav-link <?= (strpos($_SERVER['PHP_SELF'], '/order/') !== false) ? 'active' : '' ?>"
                       href="<?= BASE_URL ?>/admin/order/index.php">
                        <i class="fa fa-shopping-cart me-1"></i> Đơn hàng
                    </a>
                </li>
                <li class="nav-item">
                    <a class="nav-link <?= (strpos($_SERVER['PHP_SELF'], '/customer/') !== false) ? 'active' : '' ?>"
                       href="<?= BASE_URL ?>/admin/customer/index.php">
                        <i class="fa fa-users me-1"></i> Khách hàng
                    </a>
                </li>
                <li class="nav-item">
                    <a class="nav-link <?= (strpos($_SERVER['PHP_SELF'], '/user/') !== false) ? 'active' : '' ?>"
                       href="<?= BASE_URL ?>/admin/user/index.php">
                        <i class="fa fa-user-shield me-1"></i> Nhân sự
                    </a>
                </li>
            </ul>
            <div class="d-flex align-items-center gap-3">
                <a href="<?= BASE_URL ?>/index.php" target="_blank" class="btn btn-sm btn-outline-warning">
                    <i class="fa fa-globe me-1"></i> Xem website
                </a>
                <span class="text-white small"><i class="fa fa-user-circle me-1"></i><?= htmlspecialchars($_SESSION['admin_name'] ?? 'Admin') ?></span>
                <a href="<?= BASE_URL ?>/module/user/logout.php" class="btn btn-sm btn-outline-light">
                    <i class="fa fa-sign-out-alt me-1"></i> Đăng xuất
                </a>
            </div>
        </div>
    </div>
</nav>

<!-- Nội dung chính -->
<div class="container-fluid px-4 py-4">
