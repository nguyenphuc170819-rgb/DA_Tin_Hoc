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

$baseUrl = rtrim(BASE_URL, '/');
$product_id = isset($_GET['id']) ? (int)$_GET['id'] : 0;
$product = $productObj->getProductById($product_id);

if (!$product) {
    $page_title = "Lỗi";
    require_once __DIR__ . '/../admin_header.php';
    echo "<div class='alert alert-danger mt-4'>Sản phẩm không tồn tại! <a href='index.php'>Quay lại danh sách</a></div>";
    require_once __DIR__ . '/../admin_footer.php';
    exit;
}

$error = '';
$success = '';

$allowedMime = [
    'image/jpeg' => 'jpg',
    'image/png'  => 'png',
    'image/webp' => 'webp'
];
$maxFileSize = 3 * 1024 * 1024; // 3MB

$buildImgUrl = function ($path) use ($baseUrl) {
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

// Xử lý đặt ảnh làm ảnh chính qua GET
if (isset($_GET['set_primary'])) {
    $imgId = (int)$_GET['set_primary'];
    if ($productObj->setPrimaryImage($imgId, $product_id)) {
        header("Location: edit.php?id=" . $product_id . "&msg=primary_updated");
        exit;
    }
}

// Xử lý xóa ảnh qua GET
if (isset($_GET['delete_img'])) {
    $imgId = (int)$_GET['delete_img'];
    if ($productObj->deleteProductImage($imgId, $product_id)) {
        header("Location: edit.php?id=" . $product_id . "&msg=img_deleted");
        exit;
    }
}

// Xử lý xóa biến thể qua GET
if (isset($_GET['delete_variant'])) {
    $varId = (int)$_GET['delete_variant'];
    if ($productObj->deleteVariant($varId, $product_id)) {
        header("Location: edit.php?id=" . $product_id . "&msg=variant_deleted");
        exit;
    } else {
        $error = "Không thể xóa biến thể này (có thể đã phát sinh trong đơn hàng)!";
    }
}

if (isset($_GET['msg'])) {
    if ($_GET['msg'] === 'primary_updated') {
        $success = "Đã cập nhật ảnh đại diện chính!";
    } elseif ($_GET['msg'] === 'img_deleted') {
        $success = "Đã xóa ảnh khỏi sản phẩm!";
    } elseif ($_GET['msg'] === 'saved') {
        $success = "Đã lưu thông tin và cập nhật thư viện ảnh!";
    } elseif ($_GET['msg'] === 'variant_added') {
        $success = "Đã thêm biến thể mới!";
    } elseif ($_GET['msg'] === 'variant_updated') {
        $success = "Đã cập nhật biến thể!";
    } elseif ($_GET['msg'] === 'variant_deleted') {
        $success = "Đã xóa biến thể!";
    }
}

if ($_SERVER['REQUEST_METHOD'] === 'POST') {
    $formAction = $_POST['form_action'] ?? 'update_product';

    // 1. Cập nhật thông tin sản phẩm + upload thêm ảnh phụ
    if ($formAction === 'update_product') {
        $data = [
            'product_name' => trim($_POST['product_name'] ?? ''),
            'slug'         => trim($_POST['slug'] ?? ''),
            'brand_id'     => (int)($_POST['brand_id'] ?? 0),
            'category_id'  => (int)($_POST['category_id'] ?? 0),
            'description'  => trim($_POST['description'] ?? ''),
            'base_price'   => (float)($_POST['base_price'] ?? 0),
            'is_active'    => isset($_POST['is_active']) ? 1 : 0
        ];

        if (empty($data['product_name']) || $data['base_price'] <= 0) {
            $error = "Vui lòng nhập tên giày và giá cơ bản hợp lệ!";
        } else {
            $updated = $productObj->updateProduct($product_id, $data);

            if ($updated) {
                $currentImages = $productObj->getImagesByProductId($product_id);
                $hasPrimary = false;
                foreach ($currentImages as $ci) {
                    if ((int)$ci['is_primary'] === 1) {
                        $hasPrimary = true;
                        break;
                    }
                }

                if (!empty($_FILES['gallery_images']['name'][0])) {
                    $uploadDir = __DIR__ . '/../../image/products/' . $product_id;
                    if (!is_dir($uploadDir)) {
                        mkdir($uploadDir, 0775, true);
                    }

                    $totalFiles = count($_FILES['gallery_images']['name']);
                    $finfo = finfo_open(FILEINFO_MIME_TYPE);

                    for ($i = 0; $i < $totalFiles; $i++) {
                        $fileErr = $_FILES['gallery_images']['error'][$i];
                        if ($fileErr === UPLOAD_ERR_NO_FILE) {
                            continue;
                        }
                        if ($fileErr !== UPLOAD_ERR_OK) {
                            $error = "Có file ảnh upload lỗi (mã lỗi: " . (int)$fileErr . ").";
                            continue;
                        }

                        $tmpName = $_FILES['gallery_images']['tmp_name'][$i];
                        $fileSize = $_FILES['gallery_images']['size'][$i];

                        if ($fileSize > $maxFileSize) {
                            $error = "Một số ảnh vượt quá dung lượng tối đa 3MB và đã được bỏ qua.";
                            continue;
                        }

                        $mime = finfo_file($finfo, $tmpName);
                        if (!isset($allowedMime[$mime])) {
                            $error = "Chỉ hỗ trợ định dạng JPG, PNG, WEBP.";
                            continue;
                        }

                        $ext = $allowedMime[$mime];
                        $uniqueName = 'sub_' . time() . '_' . $i . '_' . bin2hex(random_bytes(2)) . '.' . $ext;
                        $targetPath = $uploadDir . '/' . $uniqueName;
                        $dbPath = 'image/products/' . $product_id . '/' . $uniqueName;

                        if (move_uploaded_file($tmpName, $targetPath)) {
                            $isPrimaryNew = (!$hasPrimary && $i === 0) ? 1 : 0;
                            if ($isPrimaryNew === 1) {
                                $hasPrimary = true;
                            }
                            $productObj->addProductImage($product_id, $dbPath, $isPrimaryNew);
                        }
                    }

                    finfo_close($finfo);
                }

                if (empty($error)) {
                    header("Location: edit.php?id=" . $product_id . "&msg=saved");
                    exit;
                }
            } else {
                $error = "Cập nhật sản phẩm thất bại!";
            }
        }
    }

    // 2. Thêm biến thể mới
    if ($formAction === 'add_variant') {
        $varData = [
            'sku'            => strtoupper(trim($_POST['sku'] ?? '')),
            'size'           => trim($_POST['size'] ?? ''),
            'color'          => trim($_POST['color'] ?? ''),
            'price'          => $_POST['variant_price'] !== '' ? (float)$_POST['variant_price'] : (float)$product['base_price'],
            'stock_quantity' => (int)($_POST['stock_quantity'] ?? 0),
            'image_url'      => trim($_POST['variant_image_url'] ?? '')
        ];

        if (empty($varData['sku']) || empty($varData['size']) || empty($varData['color'])) {
            $error = "Vui lòng nhập đầy đủ SKU, Size và Màu sắc cho biến thể!";
        } elseif ($productObj->isSkuExists($varData['sku'])) {
            $error = "Mã SKU '" . htmlspecialchars($varData['sku']) . "' đã tồn tại!";
        } elseif ($productObj->addVariant($product_id, $varData)) {
            header("Location: edit.php?id=" . $product_id . "&msg=variant_added");
            exit;
        } else {
            $error = "Thêm biến thể thất bại!";
        }
    }

    // 3. Cập nhật biến thể hiện có
    if ($formAction === 'update_variant') {
        $varId = (int)($_POST['variant_id'] ?? 0);
        $varData = [
            'sku'            => strtoupper(trim($_POST['sku'] ?? '')),
            'size'           => trim($_POST['size'] ?? ''),
            'color'          => trim($_POST['color'] ?? ''),
            'price'          => $_POST['variant_price'] !== '' ? (float)$_POST['variant_price'] : (float)$product['base_price'],
            'stock_quantity' => (int)($_POST['stock_quantity'] ?? 0),
            'image_url'      => trim($_POST['variant_image_url'] ?? '')
        ];

        if ($varId <= 0 || empty($varData['sku']) || empty($varData['size']) || empty($varData['color'])) {
            $error = "Dữ liệu cập nhật biến thể không hợp lệ!";
        } elseif ($productObj->isSkuExists($varData['sku'], $varId)) {
            $error = "Mã SKU '" . htmlspecialchars($varData['sku']) . "' bị trùng với biến thể khác!";
        } elseif ($productObj->updateVariant($varId, $product_id, $varData)) {
            header("Location: edit.php?id=" . $product_id . "&msg=variant_updated");
            exit;
        } else {
            $error = "Cập nhật biến thể thất bại!";
        }
    }

    $product = $productObj->getProductById($product_id);
}

$categories = $catObj->getAllCategories();
$brands = $catObj->getAllBrands();
$images = $productObj->getImagesByProductId($product_id);
$variants = $productObj->getVariantsByProductId($product_id);

$page_title = "Sửa Sản phẩm #" . $product_id;
require_once __DIR__ . '/../admin_header.php';
?>

<div class="d-flex justify-content-between align-items-center mb-4">
    <h1 class="h3 mb-0"><i class="fa fa-edit text-primary me-2"></i>Sửa Sản phẩm #<?= (int)$product['product_id'] ?></h1>
    <a href="index.php" class="btn btn-outline-secondary"><i class="fa fa-arrow-left me-1"></i>Quay lại danh sách</a>
</div>

<?php if (!empty($success)): ?>
    <div class="alert alert-success alert-dismissible fade show" role="alert">
        <?= htmlspecialchars($success) ?>
        <button type="button" class="btn-close" data-bs-dismiss="alert"></button>
    </div>
<?php endif; ?>
<?php if (!empty($error)): ?>
    <div class="alert alert-danger alert-dismissible fade show" role="alert">
        <?= htmlspecialchars($error) ?>
        <button type="button" class="btn-close" data-bs-dismiss="alert"></button>
    </div>
<?php endif; ?>

<!-- Cập nhật thông tin sản phẩm -->
<div class="card shadow-sm border-0 mb-4">
    <div class="card-header bg-white fw-bold"><i class="fa fa-box me-1"></i> Thông tin sản phẩm</div>
    <div class="card-body p-4">
        <form action="" method="POST" enctype="multipart/form-data">
            <input type="hidden" name="form_action" value="update_product">
            <div class="row g-3 mb-3">
                <div class="col-md-6">
                    <label class="form-label">Tên giày</label>
                    <input type="text" name="product_name" value="<?= htmlspecialchars($product['product_name']) ?>" class="form-control" required>
                </div>
                <div class="col-md-6">
                    <label class="form-label">Slug</label>
                    <input type="text" name="slug" value="<?= htmlspecialchars($product['slug']) ?>" class="form-control" required>
                </div>
            </div>
            <div class="row g-3 mb-3">
                <div class="col-md-4">
                    <label class="form-label">Danh mục</label>
                    <select name="category_id" class="form-select">
                        <?php foreach ($categories as $cat): ?>
                            <option value="<?= (int)$cat['category_id'] ?>" <?= ((int)$cat['category_id'] === (int)$product['category_id']) ? 'selected' : '' ?>>
                                <?= htmlspecialchars($cat['category_name']) ?>
                            </option>
                        <?php endforeach; ?>
                    </select>
                </div>
                <div class="col-md-4">
                    <label class="form-label">Thương hiệu</label>
                    <select name="brand_id" class="form-select">
                        <?php foreach ($brands as $brand): ?>
                            <option value="<?= (int)$brand['brand_id'] ?>" <?= ((int)$brand['brand_id'] === (int)$product['brand_id']) ? 'selected' : '' ?>>
                                <?= htmlspecialchars($brand['brand_name']) ?>
                            </option>
                        <?php endforeach; ?>
                    </select>
                </div>
                <div class="col-md-4">
                    <label class="form-label">Giá cơ bản (VNĐ)</label>
                    <input type="number" step="0.01" name="base_price" value="<?= htmlspecialchars($product['base_price']) ?>" class="form-control" required>
                </div>
            </div>
            <div class="mb-3">
                <label class="form-label">Mô tả giày</label>
                <textarea name="description" rows="4" class="form-control"><?= htmlspecialchars($product['description'] ?? '') ?></textarea>
            </div>

            <!-- Thư viện ảnh hiện tại -->
            <div class="mb-3 p-3 border rounded bg-light">
                <label class="form-label fw-bold">Thư viện ảnh sản phẩm</label>
                <?php if (!empty($images)): ?>
                    <div class="d-flex flex-wrap gap-3 mt-2">
                        <?php foreach ($images as $img): ?>
                            <div class="image-card">
                                <img width="50" height="50" src="<?= htmlspecialchars($buildImgUrl($img['image_url'])) ?>" alt="Ảnh sản phẩm">
                                <div class="mt-1 small">
                                    <?php if ((int)$img['is_primary'] === 1): ?>
                                        <span class="text-success fw-bold">★ Ảnh chính</span><br>
                                    <?php else: ?>
                                        <a href="edit.php?id=<?= $product_id ?>&set_primary=<?= (int)$img['image_id'] ?>" class="text-primary">Đặt làm chính</a><br>
                                    <?php endif; ?>
                                    <a href="edit.php?id=<?= $product_id ?>&delete_img=<?= (int)$img['image_id'] ?>"
                                       onclick="return confirm('Xóa ảnh này?');"
                                       class="text-danger">Xóa ảnh</a>
                                </div>
                            </div>
                        <?php endforeach; ?>
                    </div>
                <?php else: ?>
                    <p class="text-muted mt-2 mb-0">Sản phẩm chưa có ảnh nào.</p>
                <?php endif; ?>

                <div class="mt-3">
                    <label class="form-label">Thêm các góc chụp / ảnh phụ <span class="text-muted small">(chọn nhiều ảnh cùng lúc)</span></label>
                    <input type="file" name="gallery_images[]" accept="image/jpeg,image/png,image/webp" multiple class="form-control">
                </div>
            </div>

            <div class="form-check mb-3">
                <input class="form-check-input" type="checkbox" name="is_active" value="1" id="is_active"
                       <?= ((int)$product['is_active'] === 1) ? 'checked' : '' ?>>
                <label class="form-check-label" for="is_active">Đang kinh doanh (Hiển thị lên web)</label>
            </div>
            <button type="submit" class="btn btn-primary"><i class="fa fa-save me-1"></i>Cập nhật sản phẩm</button>
        </form>
    </div>
</div>

<!-- Quản lý Biến thể -->
<div class="card shadow-sm border-0">
    <div class="card-header bg-white fw-bold"><i class="fa fa-layer-group me-1"></i> Quản lý Biến thể (Size / Màu sắc / Tồn kho)</div>
    <div class="card-body p-4">

        <!-- Form thêm biến thể mới -->
        <form action="" method="POST" class="bg-light border rounded p-3 mb-4">
            <input type="hidden" name="form_action" value="add_variant">
            <h6 class="fw-bold mb-3">+ Thêm biến thể mới</h6>
            <div class="row g-2 align-items-end">
                <div class="col-12 col-md">
                    <label class="form-label small">Mã SKU (*)</label>
                    <input type="text" name="sku" placeholder="VD: NIK-AF1-WHT-41" class="form-control form-control-sm" required>
                </div>
                <div class="col-6 col-md-1">
                    <label class="form-label small">Size (*)</label>
                    <input type="text" name="size" placeholder="41" class="form-control form-control-sm" required>
                </div>
                <div class="col-6 col-md">
                    <label class="form-label small">Màu sắc (*)</label>
                    <input type="text" name="color" placeholder="Triple White" class="form-control form-control-sm" required>
                </div>
                <div class="col-6 col-md-2">
                    <label class="form-label small">Giá bán (VNĐ)</label>
                    <input type="number" step="0.01" name="variant_price" value="<?= htmlspecialchars($product['base_price']) ?>" class="form-control form-control-sm">
                </div>
                <div class="col-6 col-md-1">
                    <label class="form-label small">Tồn kho</label>
                    <input type="number" name="stock_quantity" value="10" min="0" class="form-control form-control-sm">
                </div>
                <div class="col-12 col-md">
                    <label class="form-label small">Chọn ảnh cho màu này</label>
                    <select name="variant_image_url" class="form-select form-select-sm">
                        <option value="">-- Dùng ảnh chính --</option>
                        <?php foreach ($images as $img): ?>
                            <option value="<?= htmlspecialchars($img['image_url']) ?>">
                                <?= htmlspecialchars(basename($img['image_url'])) ?> <?= ((int)$img['is_primary'] === 1) ? '(Ảnh chính)' : '' ?>
                            </option>
                        <?php endforeach; ?>
                    </select>
                </div>
                <div class="col-auto">
                    <button type="submit" class="btn btn-success btn-sm"><i class="fa fa-plus me-1"></i>Thêm</button>
                </div>
            </div>
        </form>

        <!-- Bảng danh sách biến thể hiện có -->
        <div class="table-responsive">
            <table class="table table-hover align-middle mb-0">
                <thead class="table-light">
                    <tr>
                        <th>ID</th>
                        <th>SKU</th>
                        <th>Size</th>
                        <th>Màu sắc</th>
                        <th>Giá bán</th>
                        <th>Tồn kho</th>
                        <th>Ảnh màu</th>
                        <th>Thao tác</th>
                    </tr>
                </thead>
                <tbody>
                    <?php if (!empty($variants)): ?>
                        <?php foreach ($variants as $var): ?>
                            <tr>
                                <form action="" method="POST">
                                    <input type="hidden" name="form_action" value="update_variant">
                                    <input type="hidden" name="variant_id" value="<?= (int)$var['variant_id'] ?>">
                                    <td>#<?= (int)$var['variant_id'] ?></td>
                                    <td><input type="text" name="sku" value="<?= htmlspecialchars($var['sku']) ?>" class="form-control form-control-sm" style="min-width:120px;" required></td>
                                    <td><input type="text" name="size" value="<?= htmlspecialchars($var['size']) ?>" class="form-control form-control-sm" style="width:60px;" required></td>
                                    <td><input type="text" name="color" value="<?= htmlspecialchars($var['color']) ?>" class="form-control form-control-sm" style="min-width:110px;" required></td>
                                    <td><input type="number" step="0.01" name="variant_price" value="<?= htmlspecialchars($var['price'] ?? $product['base_price']) ?>" class="form-control form-control-sm" style="min-width:100px;"></td>
                                    <td><input type="number" name="stock_quantity" value="<?= (int)$var['stock_quantity'] ?>" class="form-control form-control-sm" style="width:70px;"></td>
                                    <td>
                                        <select name="variant_image_url" class="form-select form-select-sm" style="min-width:120px;">
                                            <option value="">-- Ảnh chính --</option>
                                            <?php foreach ($images as $img): ?>
                                                <option value="<?= htmlspecialchars($img['image_url']) ?>" <?= ($var['image_url'] === $img['image_url']) ? 'selected' : '' ?>>
                                                    <?= htmlspecialchars(basename($img['image_url'])) ?>
                                                </option>
                                            <?php endforeach; ?>
                                        </select>
                                    </td>
                                    <td class="text-nowrap">
                                        <button type="submit" class="btn btn-sm btn-primary"><i class="fa fa-save"></i> Lưu</button>
                                        <a href="edit.php?id=<?= $product_id ?>&delete_variant=<?= (int)$var['variant_id'] ?>"
                                           onclick="return confirm('Xóa biến thể này?');"
                                           class="btn btn-sm btn-outline-danger"><i class="fa fa-trash"></i></a>
                                    </td>
                                </form>
                            </tr>
                        <?php endforeach; ?>
                    <?php else: ?>
                        <tr>
                            <td colspan="8" class="text-center text-muted py-4">Chưa có biến thể nào. Hãy thêm Size/Màu ở form phía trên.</td>
                        </tr>
                    <?php endif; ?>
                </tbody>
            </table>
        </div>
    </div>
</div>

<?php require_once __DIR__ . '/../admin_footer.php'; ?>
