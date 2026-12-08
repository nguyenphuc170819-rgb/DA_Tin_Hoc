<?php
require_once __DIR__ . '/../../config/config.php';
require_once __DIR__ . '/../../classes/Database.php';
require_once __DIR__ . '/../../classes/Category.php';
require_once __DIR__ . '/../check_login.php';

$db = new Database();
$conn = $db->connect();
$catObj = new Category($conn);

$error = '';
if ($_SERVER['REQUEST_METHOD'] == 'POST') {
    $category_name = trim($_POST['category_name']);
    $slug = trim($_POST['slug']);
    $parent_id = !empty($_POST['parent_id']) ? $_POST['parent_id'] : null;

    if (empty($category_name) || empty($slug)) {
        $error = "Vui lòng nhập đầy đủ tên và slug danh mục!";
    } else {
        if ($catObj->addCategory($category_name, $slug, $parent_id)) {
            header("Location: index.php");
            exit;
        } else {
            $error = "Thêm danh mục thất bại!";
        }
    }
}
$all_cats = $catObj->getAllCategories();

$page_title = "Thêm Danh mục";
require_once __DIR__ . '/../admin_header.php';
?>

<div class="d-flex justify-content-between align-items-center mb-4">
    <h1 class="h3 mb-0"><i class="fa fa-plus text-success me-2"></i>Thêm Danh mục mới</h1>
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
                <input type="text" name="category_name" class="form-control" required>
            </div>
            <div class="mb-3">
                <label class="form-label">Slug (đường dẫn URL)</label>
                <input type="text" name="slug" class="form-control" required>
            </div>
            <div class="mb-3">
                <label class="form-label">Thuộc danh mục cha</label>
                <select name="parent_id" class="form-select">
                    <option value="">-- Chọn làm danh mục gốc --</option>
                    <?php foreach ($all_cats as $c): ?>
                        <option value="<?php echo $c['category_id']; ?>"><?php echo $c['category_name']; ?></option>
                    <?php endforeach; ?>
                </select>
            </div>
            <button type="submit" class="btn btn-success"><i class="fa fa-save me-1"></i>Thêm danh mục</button>
        </form>
    </div>
</div>

<?php require_once __DIR__ . '/../admin_footer.php'; ?>
