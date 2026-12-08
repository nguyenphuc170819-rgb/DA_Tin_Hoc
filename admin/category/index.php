<?php
require_once __DIR__ . '/../../config/config.php';
require_once __DIR__ . '/../../classes/Database.php';
require_once __DIR__ . '/../../classes/Category.php';
require_once __DIR__ . '/../check_login.php';

$db = new Database();
$conn = $db->connect();
$catObj = new Category($conn);
$categories = $catObj->getAllCategories();

$page_title = "Quản lý Danh mục";
require_once __DIR__ . '/../admin_header.php';
?>

<div class="d-flex justify-content-between align-items-center mb-4">
    <h1 class="h3 mb-0"><i class="fa fa-tags text-primary me-2"></i>Quản lý Danh mục Giày</h1>
    <a href="add.php" class="btn btn-success"><i class="fa fa-plus me-1"></i>Thêm danh mục mới</a>
</div>

<div class="card shadow-sm border-0">
    <div class="table-responsive">
        <table class="table table-hover align-middle mb-0">
            <thead class="table-light">
                <tr>
                    <th>ID</th>
                    <th>Tên danh mục</th>
                    <th>Slug</th>
                    <th>Danh mục cha (Parent ID)</th>
                    <th>Thao tác</th>
                </tr>
            </thead>
            <tbody>
                <?php if (!empty($categories)): ?>
                    <?php foreach ($categories as $cat): ?>
                    <tr>
                        <td>#<?php echo $cat['category_id']; ?></td>
                        <td><b><?php echo htmlspecialchars($cat['category_name']); ?></b></td>
                        <td><code><?php echo htmlspecialchars($cat['slug']); ?></code></td>
                        <td><?php echo $cat['parent_id'] ? $cat['parent_id'] : '--- (Danh mục gốc)'; ?></td>
                        <td>
                            <a href="edit.php?id=<?php echo $cat['category_id']; ?>" class="btn btn-sm btn-outline-primary">
                                <i class="fa fa-edit"></i> Sửa
                            </a>
                            <a href="delete.php?id=<?php echo $cat['category_id']; ?>"
                               onclick="return confirm('Bạn có chắc chắn muốn xóa danh mục này?');"
                               class="btn btn-sm btn-outline-danger">
                                <i class="fa fa-trash"></i> Xóa
                            </a>
                        </td>
                    </tr>
                    <?php endforeach; ?>
                <?php else: ?>
                    <tr>
                        <td colspan="5" class="text-center text-muted py-4">Chưa có danh mục nào.</td>
                    </tr>
                <?php endif; ?>
            </tbody>
        </table>
    </div>
</div>

<?php require_once __DIR__ . '/../admin_footer.php'; ?>
