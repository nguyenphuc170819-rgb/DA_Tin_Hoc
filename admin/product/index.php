<?php
require_once __DIR__ . '/../../config/config.php';
require_once __DIR__ . '/../../classes/Database.php';
require_once __DIR__ . '/../../classes/Product.php';
require_once __DIR__ . '/../check_login.php';

$db = new Database();
$conn = $db->connect();
$productObj = new Product($conn);
$products = $productObj->getAllProductsAdmin();

$buildImgUrl = function ($path) {
    $baseUrl = rtrim(BASE_URL, '/');
    if (empty($path)) {
        return $baseUrl . '/image/products/no-image.jpg';
    }
    if (preg_match('#^https?://#i', $path)) {
        return $path;
    }
    $cleanPath = ltrim($path, '/');
    if (strpos($cleanPath, 'image/') !== 0) {
        $cleanPath = 'image/' . $cleanPath;
    }
    return $baseUrl . '/' . $cleanPath;
};

$page_title = "Quản lý Sản phẩm";
require_once __DIR__ . '/../admin_header.php';
?>

<div class="d-flex justify-content-between align-items-center mb-4">
    <h1 class="h3 mb-0"><i class="fa fa-box text-primary me-2"></i>Quản lý Sản phẩm Giày</h1>
    <a href="add.php" class="btn btn-success"><i class="fa fa-plus me-1"></i>Thêm sản phẩm mới</a>
</div>

<div class="card shadow-sm border-0">
    <div class="table-responsive">
        <table class="table table-hover align-middle mb-0">
            <thead class="table-light">
                <tr>
                    <th>STT</th>
                    <th>Ảnh</th>
                    <th>Tên giày</th>
                    <th>Danh mục</th>
                    <th>Thương hiệu</th>
                    <th>Giá gốc</th>
                    <th>Trạng thái</th>
                    <th>Thao tác</th>
                </tr>
            </thead>
            <tbody>
                <?php if (!empty($products)): ?>
                    <?php $stt = 1; foreach ($products as $pro): ?>
                        <?php $imgUrl = $buildImgUrl($pro['primary_image'] ?? ''); ?>
                        <tr>
                            <td><?= $stt ?></td>
                            <td>
                                <img src="<?= htmlspecialchars($imgUrl) ?>"
                                     alt="<?= htmlspecialchars($pro['product_name']) ?>"
                                     width="50" height="50"
                                     style="object-fit:cover; border-radius:4px; border:1px solid #dee2e6;">
                            </td>
                            <td><b><?= htmlspecialchars($pro['product_name']) ?></b></td>
                            <td><?= htmlspecialchars($pro['category_name'] ?? 'Chưa phân loại') ?></td>
                            <td><?= htmlspecialchars($pro['brand_name'] ?? 'Không rõ') ?></td>
                            <td><b class="text-danger"><?= number_format($pro['base_price'], 0, ',', '.') ?> đ</b></td>
                            <td>
                                <?php if (!empty($pro['is_active'])): ?>
                                    <span class="badge badge-status bg-success">Đang bán</span>
                                <?php else: ?>
                                    <span class="badge badge-status bg-secondary">Ngừng bán</span>
                                <?php endif; ?>
                            </td>
                            <td>
                                <a href="edit.php?id=<?= (int)$pro['product_id'] ?>" class="btn btn-sm btn-outline-primary">
                                    <i class="fa fa-edit"></i> Sửa
                                </a>
                                <a href="delete.php?id=<?= (int)$pro['product_id'] ?>"
                                   onclick="return confirm('Bạn có chắc chắn muốn xóa sản phẩm này?');"
                                   class="btn btn-sm btn-outline-danger">
                                    <i class="fa fa-trash"></i> Xóa
                                </a>
                            </td>
                        </tr>
                    <?php $stt++; endforeach; ?>
                <?php else: ?>
                    <tr>
                        <td colspan="8" class="text-center text-muted py-4">Chưa có sản phẩm giày nào trong hệ thống.</td>
                    </tr>
                <?php endif; ?>
            </tbody>
        </table>
    </div>
</div>

<?php require_once __DIR__ . '/../admin_footer.php'; ?>
