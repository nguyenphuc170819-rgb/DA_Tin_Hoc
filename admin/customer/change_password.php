<?php
require_once __DIR__ . '/../../config/config.php';
require_once __DIR__ . '/../../classes/Database.php';
require_once __DIR__ . '/../../classes/User.php';
require_once __DIR__ . '/../check_login.php';

$db = new Database();
$conn = $db->connect();
$userObj = new User($conn);

$user_id = isset($_GET['id']) ? (int)$_GET['id'] : 0;

// Lấy thông tin nhân viên cần đổi mật khẩu
$stmt = $conn->prepare("SELECT user_id, full_name, email FROM users WHERE user_id = :id LIMIT 1");
$stmt->execute([':id' => $user_id]);
$staff = $stmt->fetch(PDO::FETCH_ASSOC);

if (!$staff) {
    $page_title = "Lỗi";
    require_once __DIR__ . '/../admin_header.php';
    echo "<div class='alert alert-danger'>Tài khoản không tồn tại! <a href='index.php'>Quay lại</a></div>";
    require_once __DIR__ . '/../admin_footer.php';
    exit;
}

$error = '';
$success = '';

if ($_SERVER['REQUEST_METHOD'] == 'POST') {
    $new_password = trim($_POST['new_password']);
    $confirm_password = trim($_POST['confirm_password']);

    if (empty($new_password) || empty($confirm_password)) {
        $error = "Vui lòng nhập đầy đủ thông tin!";
    } elseif ($new_password !== $confirm_password) {
        $error = "Mật khẩu nhập lại không khớp!";
    } else {
        // Gọi hàm đổi mật khẩu trong Class
        $result = $userObj->updatePassword($user_id, $new_password);
        if ($result) {
            $success = "Đổi mật khẩu thành công cho tài khoản " . htmlspecialchars($staff['email']) . "!";
        } else {
            $error = "Đổi mật khẩu thất bại, vui lòng thử lại!";
        }
    }
}

$page_title = "Đổi Mật khẩu";
require_once __DIR__ . '/../admin_header.php';
?>

<div class="row justify-content-center">
    <div class="col-lg-5">
        <div class="card shadow-sm border-0">
            <div class="card-body p-4">
                <h2 class="h4"><i class="fa fa-key text-warning me-2"></i>Đổi mật khẩu cho: <?php echo htmlspecialchars($staff['full_name']); ?></h2>
                <p class="text-muted small">Email: <?php echo htmlspecialchars($staff['email']); ?></p>
                <hr>

                <p><a href="index.php" class="text-decoration-none"><i class="fa fa-arrow-left me-1"></i>Quay lại danh sách nhân sự</a></p>

                <?php if (!empty($error)): ?>
                    <div class="alert alert-danger"><?= htmlspecialchars($error) ?></div>
                <?php endif; ?>

                <?php if (!empty($success)): ?>
                    <div class="alert alert-success"><?= htmlspecialchars($success) ?></div>
                <?php endif; ?>

                <form action="" method="POST">
                    <div class="mb-3">
                        <label class="form-label fw-bold">Mật khẩu mới</label>
                        <input type="password" name="new_password" required placeholder="Nhập mật khẩu mới..." class="form-control">
                    </div>
                    <div class="mb-4">
                        <label class="form-label fw-bold">Xác nhận mật khẩu mới</label>
                        <input type="password" name="confirm_password" required placeholder="Nhập lại mật khẩu mới..." class="form-control">
                    </div>
                    <button type="submit" class="btn btn-success w-100"><i class="fa fa-save me-1"></i>Cập nhật mật khẩu</button>
                </form>
            </div>
        </div>
    </div>
</div>

<?php require_once __DIR__ . '/../admin_footer.php'; ?>
