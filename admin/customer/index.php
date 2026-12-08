<?php
require_once __DIR__ . '/../../config/config.php';
require_once __DIR__ . '/../../classes/Database.php';
require_once __DIR__ . '/../../classes/User.php';
require_once __DIR__ . '/../check_login.php';

$db = new Database();
$conn = $db->connect();

$userObj = new User($conn);
$customers = $userObj->getAllCustomers();

$page_title = "Quản lý Khách hàng";
require_once __DIR__ . '/../admin_header.php';
?>

<div class="d-flex justify-content-between align-items-center mb-4">
    <h1 class="h3 mb-0"><i class="fa fa-users text-primary me-2"></i>Quản lý Khách hàng</h1>
    <a href="<?= BASE_URL ?>/admin/index.php" class="btn btn-outline-secondary"><i class="fa fa-arrow-left me-1"></i>Quay lại Dashboard</a>
</div>

<div class="card shadow-sm border-0">
    <div class="table-responsive">
        <table class="table table-hover align-middle mb-0">
            <thead class="table-light">
                <tr>
                    <th>ID</th>
                    <th>Họ tên</th>
                    <th>Email</th>
                    <th>Số điện thoại</th>
                    <th>Trạng thái</th>
                    <th>Ngày đăng ký</th>
                </tr>
            </thead>
            <tbody>
                <?php if (!empty($customers)): ?>
                    <?php foreach ($customers as $cus): ?>
                    <tr>
                        <td>#<?php echo $cus['user_id']; ?></td>
                        <td><?php echo htmlspecialchars($cus['full_name']); ?></td>
                        <td><?php echo htmlspecialchars($cus['email']); ?></td>
                        <td><?php echo htmlspecialchars($cus['phone_number']); ?></td>
                        <td>
                            <?php if ($cus['is_active'] == 1): ?>
                                <span class="badge badge-status bg-success">Hoạt động</span>
                            <?php else: ?>
                                <span class="badge badge-status bg-danger">Đã khóa</span>
                            <?php endif; ?>
                        </td>
                        <td class="small"><?php echo $cus['created_at']; ?></td>
                    </tr>
                    <?php endforeach; ?>
                <?php else: ?>
                    <tr>
                        <td colspan="6" class="text-center text-muted py-4">Chưa có khách hàng nào.</td>
                    </tr>
                <?php endif; ?>
            </tbody>
        </table>
    </div>
</div>

<?php require_once __DIR__ . '/../admin_footer.php'; ?>
