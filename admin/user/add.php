<?php
require_once __DIR__ . '/../../config/config.php';
require_once __DIR__ . '/../../classes/Database.php';
require_once __DIR__ . '/../../classes/User.php';
require_once __DIR__ . '/../check_login.php';

$db = new Database();
$conn = $db->connect();
$userObj = new User($conn);

$error = '';
$success = '';

if ($_SERVER['REQUEST_METHOD'] == 'POST') {
    $full_name = trim($_POST['full_name']);
    $email = trim($_POST['email']);
    $phone_number = trim($_POST['phone_number']);
    $password = trim($_POST['password']);
    $role = $_POST['role']; // 'admin' hoặc 'staff'

    if (empty($full_name) || empty($email) || empty($password) || empty($role)) {
        $error = "Vui lòng nhập đầy đủ thông tin bắt buộc!";
    } else {
        $result = $userObj->addStaffOrAdmin($full_name, $email, $phone_number, $password, $role);
        if ($result === true) {
            header("Location: index.php");
            exit;
        } else {
            $error = $result; // Thông báo lỗi từ hàm addStaffOrAdmin (ví dụ: email trùng)
        }
    }
}

$page_title = "Thêm Tài khoản Nhân sự";
require_once __DIR__ . '/../admin_header.php';
?>

<div class="d-flex justify-content-between align-items-center mb-4">
    <h1 class="h3 mb-0"><i class="fa fa-user-plus text-success me-2"></i>Thêm Tài khoản Quản trị / Nhân viên</h1>
    <a href="index.php" class="btn btn-outline-secondary"><i class="fa fa-arrow-left me-1"></i>Quay lại danh sách</a>
</div>

<div class="card shadow-sm border-0">
    <div class="card-body p-4">
        <?php if (!empty($error)): ?>
            <div class="alert alert-danger"><?= htmlspecialchars($error) ?></div>
        <?php endif; ?>

        <form action="" method="POST" class="form-admin">
            <div class="mb-3">
                <label class="form-label">Họ và tên</label>
                <input type="text" name="full_name" class="form-control" required>
            </div>
            <div class="mb-3">
                <label class="form-label">Email đăng nhập</label>
                <input type="email" name="email" class="form-control" required>
            </div>
            <div class="mb-3">
                <label class="form-label">Số điện thoại</label>
                <input type="text" name="phone_number" class="form-control">
            </div>
            <div class="mb-3">
                <label class="form-label">Mật khẩu tạm tính</label>
                <input type="password" name="password" class="form-control" required>
            </div>
            <div class="mb-4">
                <label class="form-label">Phân quyền (Role)</label>
                <select name="role" class="form-select">
                    <option value="staff">Nhân viên (Staff)</option>
                    <option value="admin">Quản trị viên (Admin)</option>
                </select>
            </div>
            <button type="submit" class="btn btn-success"><i class="fa fa-user-plus me-1"></i>Tạo tài khoản</button>
        </form>
    </div>
</div>

<?php require_once __DIR__ . '/../admin_footer.php'; ?>
