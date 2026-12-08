<?php
require_once __DIR__ . '/../../config/config.php';
require_once __DIR__ . '/../../classes/Database.php';
require_once __DIR__ . '/../../classes/Product.php';
require_once __DIR__ . '/../../classes/Category.php';
require_once __DIR__ . '/../check_login.php';

$db = new Database();
$conn = $db->connect();
$productObj = new Product($conn);
$catObj = new Category($conn);

$error = '';

if ($_SERVER['REQUEST_METHOD'] === 'POST') {
    $data = [
        'product_name' => trim($_POST['product_name'] ?? ''),
        'slug'         => trim($_POST['slug'] ?? ''),
        'brand_id'     => (int)($_POST['brand_id'] ?? 0),
        'category_id'  => (int)($_POST['category_id'] ?? 0),
        'description'  => trim($_POST['description'] ?? ''),
        'base_price'   => (float)($_POST['base_price'] ?? 0),
        'is_active'    => isset($_POST['is_active']) ? 1 : 0
    ];

    // Kiểm tra file ảnh chính (nếu có chọn file)
    $hasFile = isset($_FILES['primary_image']) && $_FILES['primary_image']['error'] !== UPLOAD_ERR_NO_FILE;
    $allowedMime = [
        'image/jpeg' => 'jpg',
        'image/png'  => 'png',
        'image/webp' => 'webp'
    ];
    $maxFileSize = 3 * 1024 * 1024; // 3MB
    $ext = '';

    if (empty($data['product_name']) || $data['base_price'] <= 0) {
        $error = "Vui lòng nhập tên giày và giá cơ bản hợp lệ!";
    } elseif ($hasFile) {
        if ($_FILES['primary_image']['error'] !== UPLOAD_ERR_OK) {
            $error = "Upload ảnh thất bại (mã lỗi: " . (int)$_FILES['primary_image']['error'] . ").";
        } elseif ($_FILES['primary_image']['size'] > $maxFileSize) {
            $error = "Ảnh chính không được vượt quá 3MB!";
        } else {
            $finfo = finfo_open(FILEINFO_MIME_TYPE);
            $mime = finfo_file($finfo, $_FILES['primary_image']['tmp_name']);
            finfo_close($finfo);

            if (!isset($allowedMime[$mime])) {
                $error = "Chỉ chấp nhận file ảnh JPG, PNG hoặc WEBP!";
            } else {
                $ext = $allowedMime[$mime];
            }
        }
    }

    if (empty($error)) {
        $newProductId = $productObj->addProduct($data);

        if ($newProductId) {
            if ($hasFile && $ext !== '') {
                $uploadDir = __DIR__ . '/../../image/products/' . $newProductId;
                if (!is_dir($uploadDir)) {
                    mkdir($uploadDir, 0775, true);
                }

                $fileName = 'main.' . $ext;
                $targetPath = $uploadDir . '/' . $fileName;
                $dbImagePath = 'image/products/' . $newProductId . '/' . $fileName;

                if (move_uploaded_file($_FILES['primary_image']['tmp_name'], $targetPath)) {
                    $productObj->addProductImage($newProductId, $dbImagePath, 1);
                }
            }

            header("Location: index.php");
            exit;
        } else {
            $error = "Thêm sản phẩm thất bại!";
        }
    }
}

$categories = $catObj->getAllCategories();
$brands = $catObj->getAllBrands();

$page_title = "Thêm Sản phẩm";
require_once __DIR__ . '/../admin_header.php';
?>

<div class="d-flex justify-content-between align-items-center mb-4">
    <h1 class="h3 mb-0"><i class="fa fa-plus text-success me-2"></i>Thêm Đôi Giày Mới</h1>
    <a href="index.php" class="btn btn-outline-secondary"><i class="fa fa-arrow-left me-1"></i>Quay lại</a>
</div>

<div class="card shadow-sm border-0">
    <div class="card-body p-4">
        <?php if (!empty($error)): ?>
            <div class="alert alert-danger"><?= htmlspecialchars($error) ?></div>
        <?php endif; ?>

        <form action="" method="POST" enctype="multipart/form-data" class="form-admin">
            <div class="mb-3">
                <label class="form-label">Tên giày</label>
                <input type="text" name="product_name" class="form-control" required>
            </div>
            <div class="mb-3">
                <label class="form-label">Slug</label>
                <input type="text" name="slug" class="form-control" required>
            </div>
            <div class="row g-3 mb-3">
                <div class="col-md-6">
                    <label class="form-label">Danh mục</label>
                    <select name="category_id" class="form-select">
                        <?php foreach ($categories as $cat): ?>
                            <option value="<?= (int)$cat['category_id'] ?>"><?= htmlspecialchars($cat['category_name']) ?></option>
                        <?php endforeach; ?>
                    </select>
                </div>
                <div class="col-md-6">
                    <label class="form-label">Thương hiệu</label>
                    <select name="brand_id" class="form-select">
                        <?php foreach ($brands as $brand): ?>
                            <option value="<?= (int)$brand['brand_id'] ?>"><?= htmlspecialchars($brand['brand_name']) ?></option>
                        <?php endforeach; ?>
                    </select>
                </div>
            </div>
            <div class="mb-3">
                <label class="form-label">Giá cơ bản (VNĐ)</label>
                <input type="number" step="0.01" name="base_price" class="form-control" required>
            </div>
            <div class="mb-3">
                <label class="form-label">Ảnh chính của sản phẩm <span class="text-muted small">(các góc chụp khác có thể thêm sau khi sửa)</span></label>
                <input type="file" name="primary_image" accept="image/jpeg,image/png,image/webp" class="form-control">
            </div>
            <div class="mb-3">
                <label class="form-label">Mô tả giày</label>
                <textarea name="description" rows="4" class="form-control"></textarea>
            </div>
            <div class="form-check mb-4">
                <input class="form-check-input" type="checkbox" name="is_active" value="1" id="is_active" checked>
                <label class="form-check-label" for="is_active">Đang kinh doanh (Hiển thị lên web)</label>
            </div>
            <button type="submit" class="btn btn-success"><i class="fa fa-save me-1"></i>Lưu sản phẩm</button>
        </form>
    </div>
</div>

<?php require_once __DIR__ . '/../admin_footer.php'; ?>
