<?php
require_once __DIR__ . '/../../config/config.php';
require_once __DIR__ . '/../../classes/Database.php';
require_once __DIR__ . '/../../classes/User.php';
require_once __DIR__ . '/../check_login.php';

$db = new Database();
$conn = $db->connect();
$userObj = new User($conn);

// Xử lý khi Admin bấm nút đổi quyền nhanh
if (isset($_GET['action']) && $_GET['action'] == 'changerole') {
    $target_id = (int)$_GET['id'];
    $current_role = $_GET['current'];
    
    // Đảo ngược quyền: Nếu đang là admin thì chuyển thành staff và ngược lại
    $new_role = ($current_role == 'admin') ? 'staff' : 'admin';
    
    $userObj->updateRole($target_id, $new_role);
    header("Location: index.php");
    exit;
}

$staff_list = $userObj->getStaffAndAdmins();

$page_title = "Quản lý Nhân sự";
require_once __DIR__ . '/../admin_header.php';
?>

<div class="d-flex justify-content-between align-items-center mb-4">
    <h1 class="h3 mb-0"><i class="fa fa-user-shield text-primary me-2"></i>Quản lý Tài khoản Nội bộ (Admin &amp; Staff)</h1>
    <a href="add.php" class="btn btn-success"><i class="fa fa-plus me-1"></i>Thêm tài khoản nhân sự</a>
</div>

<div class="card shadow-sm border-0">
    <div class="table-responsive">
        <table class="table table-hover align-middle text-center mb-0">
            <thead class="table-light">
                <tr>
                    <th>ID</th>
                    <th>Họ tên</th>
                    <th>Email</th>
                    <th>Số điện thoại</th>
                    <th>Vai trò (Role)</th>
                    <th>Trạng thái</th>
                    <th>Thao tác</th>
                </tr>
            </thead>
            <tbody>
                <?php if (!empty($staff_list)): ?>
                    <?php foreach ($staff_list as $staff): ?>
                    <tr>
                        <td>#<?php echo $staff['user_id']; ?></td>
                        <td class="text-start"><b><?php echo htmlspecialchars($staff['full_name']); ?></b></td>
                        <td class="text-start"><?php echo htmlspecialchars($staff['email']); ?></td>
                        <td><?php echo htmlspecialchars($staff['phone_number']); ?></td>
                        <td>
                            <span class="badge badge-status <?= ($staff['role'] == 'admin') ? 'bg-danger' : 'bg-info text-dark' ?>">
                                <?php echo strtoupper($staff['role']); ?>
                            </span>
                        </td>
                        <td>
                            <?php if ($staff['is_active'] == 1): ?>
                                <span class="badge badge-status bg-success">Hoạt động</span>
                            <?php else: ?>
                                <span class="badge badge-status bg-secondary">Đã khóa</span>
                            <?php endif; ?>
                        </td>
                        <td>
                            <!-- Nút bấm đổi quyền nhanh -->
                            <a href="index.php?action=changerole&id=<?php echo $staff['user_id']; ?>&current=<?php echo $staff['role']; ?>"
                               onclick="return confirm('Bạn có chắc muốn đổi quyền của tài khoản này không?');"
                               class="btn btn-sm btn-outline-dark">
                               <i class="fa fa-exchange-alt me-1"></i>Đổi role <?php echo ($staff['role'] == 'admin') ? 'Staff' : 'Admin'; ?>
                            </a>
                        </td>
                    </tr>
                    <?php endforeach; ?>
                <?php else: ?>
                    <tr>
                        <td colspan="7" class="text-center text-muted py-4">Chưa có tài khoản nhân sự nào khác.</td>
                    </tr>
                <?php endif; ?>
            </tbody>
        </table>
    </div>
</div>

<?php require_once __DIR__ . '/../admin_footer.php'; ?>
