<?php
require_once __DIR__ . '/../../config/config.php';
require_once __DIR__ . '/../../classes/Database.php';
require_once __DIR__ . '/../../classes/Category.php';
require_once __DIR__ . '/../check_login.php';

$db = new Database();
$conn = $db->connect();
$catObj = new Category($conn);

$category_id = isset($_GET['id']) ? (int)$_GET['id'] : 0;
$category = $catObj->getCategoryById($category_id);

if (!$category) {
    $page_title = "Lỗi";
    require_once __DIR__ . '/../admin_header.php';
    echo "<div class='alert alert-danger'>Danh mục không tồn tại! <a href='index.php'>Quay lại</a></div>";
    require_once __DIR__ . '/../admin_footer.php';
    exit;
}

$error = '';
if ($_SERVER['REQUEST_METHOD'] == 'POST') {
    $category_name = trim($_POST['category_name']);
    $slug = trim($_POST['slug']);
    $parent_id = !empty($_POST['parent_id']) ? $_POST['parent_id'] : null;

    if (empty($category_name) || empty($slug)) {
        $error = "Vui lòng nhập đầy đủ tên và slug!";
    } else {
        if ($catObj->updateCategory($category_id, $category_name, $slug, $parent_id)) {
            header("Location: index.php");
            exit;
        } else {
            $error = "Cập nhật danh mục thất bại!";
        }
    }
}
$all_cats = $catObj->getAllCategories();

$page_title = "Sửa Danh mục";
require_once __DIR__ . '/../admin_header.php';
?>

<div class="d-flex justify-content-between align-items-center mb-4">
    <h1 class="h3 mb-0"><i class="fa fa-edit text-primary me-2"></i>Sửa Danh mục #<?php echo $category['category_id']; ?></h1>
    <a href="index.php" class="btn btn-outline-secondary"><i class="fa fa-arrow-left me-1"></i>Quay lại</a>
</div>

<div class="card shadow-sm border-0">
    <div class="card-body p-4">
        <?php if (!empty($error)): ?>
            <div class="alert alert-danger"><?= htmlspecialchars($error) ?></div>
        <?php endif; ?>

        <form action="" method="POST" class="form-admin">
            <div class="mb-3">
                <label class="form-label">Tên danh mục</label>
                <input type="text" name="category_name" value="<?php echo htmlspecialchars($category['category_name']); ?>" class="form-control" required>
            </div>
            <div class="mb-3">
                <label class="form-label">Slug</label>
                <input type="text" name="slug" value="<?php echo htmlspecialchars($category['slug']); ?>" class="form-control" required>
            </div>
            <div class="mb-3">
                <label class="form-label">Thuộc danh mục cha</label>
                <select name="parent_id" class="form-select">
                    <option value="">-- Làm danh mục gốc --</option>
                    <?php foreach ($all_cats as $c): ?>
                        <?php if ($c['category_id'] == $category['category_id']) continue; // Tránh chọn chính nó làm cha ?>
                        <option value="<?php echo $c['category_id']; ?>" <?php echo ($c['category_id'] == $category['parent_id']) ? 'selected' : ''; ?>>
                            <?php echo $c['category_name']; ?>
                        </option>
                    <?php endforeach; ?>
                </select>
            </div>
            <button type="submit" class="btn btn-primary"><i class="fa fa-save me-1"></i>Cập nhật</button>
        </form>
    </div>
</div>

<?php require_once __DIR__ . '/../admin_footer.php'; ?>
