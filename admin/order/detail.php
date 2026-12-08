<?php
require_once __DIR__ . '/../../config/config.php';
require_once __DIR__ . '/../../classes/Database.php';
require_once __DIR__ . '/../../classes/Order.php';
require_once __DIR__ . '/../check_login.php';

$db = new Database();
$conn = $db->connect();
$orderObj = new Order($conn);

// Lấy ID đơn hàng từ URL
$order_id = isset($_GET['id']) ? (int)$_GET['id'] : 0;

// Xử lý khi Admin bấm nút lưu cập nhật trạng thái
$message = '';
$message_type = '';
if ($_SERVER['REQUEST_METHOD'] === 'POST') {
    $new_order_status = $_POST['order_status'] ?? '';
    $new_payment_status = $_POST['payment_status'] ?? '';

    $res1 = $orderObj->updateOrderStatus($order_id, $new_order_status);
    $res2 = $orderObj->updatePaymentStatus($order_id, $new_payment_status);

    if ($res1 || $res2) {
        $message = "Cập nhật trạng thái đơn hàng thành công!";
        $message_type = 'success';
    } else {
        $message = "Có lỗi xảy ra khi cập nhật!";
        $message_type = 'danger';
    }
}

// Lấy thông tin chung của đơn hàng thông qua Class Order
$order = $orderObj->getOrderById($order_id);

if (!$order) {
    $page_title = "Lỗi";
    require_once __DIR__ . '/../admin_header.php';
    echo "<div class='alert alert-danger mt-4'>Đơn hàng không tồn tại! <a href='index.php'>Quay lại danh sách</a></div>";
    require_once __DIR__ . '/../admin_footer.php';
    exit;
}

// Lấy danh sách sản phẩm thuộc đơn hàng thông qua Class Order
$items = $orderObj->getOrderItems($order_id);

$page_title = "Chi tiết Đơn hàng #" . $order['order_id'];
require_once __DIR__ . '/../admin_header.php';
?>

<div class="d-flex justify-content-between align-items-center mb-4">
    <h1 class="h3 mb-0"><i class="fa fa-file-invoice text-primary me-2"></i>Chi tiết Đơn hàng #<?php echo $order['order_id']; ?></h1>
    <a href="index.php" class="btn btn-outline-secondary"><i class="fa fa-arrow-left me-1"></i>Quay lại danh sách</a>
</div>

<?php if ($message): ?>
    <div class="alert alert-<?= $message_type ?>"><?= $message ?></div>
<?php endif; ?>

<div class="row g-3 mb-4">
    <!-- Thông tin khách hàng & Giao hàng -->
    <div class="col-lg-7">
        <div class="card shadow-sm border-0 h-100">
            <div class="card-header bg-white fw-bold"><i class="fa fa-truck me-1"></i> Thông tin khách hàng &amp; Giao hàng</div>
            <div class="card-body">
                <p class="mb-1"><b>Tài khoản:</b> <?php echo htmlspecialchars($order['user_name'] ?? 'Khách vãng lai'); ?> (<?php echo htmlspecialchars($order['email'] ?? 'N/A'); ?>)</p>
                <p class="mb-1"><b>Họ tên người nhận:</b> <?php echo htmlspecialchars($order['shipping_full_name']); ?></p>
                <p class="mb-1"><b>Số điện thoại:</b> <?php echo htmlspecialchars($order['shipping_phone']); ?></p>
                <p class="mb-1"><b>Địa chỉ nhận hàng:</b> <?php echo htmlspecialchars($order['shipping_address']); ?></p>
                <p class="mb-1"><b>Ghi chú:</b> <span class="text-muted"><?php echo htmlspecialchars($order['note'] ?? 'Không có'); ?></span></p>
                <p class="mb-0"><b>Thời gian đặt hàng:</b> <?php echo $order['created_at']; ?></p>
            </div>
        </div>
    </div>

    <!-- Form cập nhật trạng thái đơn hàng & thanh toán -->
    <div class="col-lg-5">
        <div class="card shadow-sm border-0 h-100 bg-warning bg-opacity-10">
            <div class="card-header bg-transparent fw-bold"><i class="fa fa-edit me-1"></i> Cập nhật trạng thái</div>
            <div class="card-body">
                <form method="POST" action="">
                    <div class="mb-3">
                        <label class="form-label fw-bold">Trạng thái đơn hàng</label>
                        <select name="order_status" class="form-select">
                            <option value="pending" <?= ($order['order_status'] == 'pending') ? 'selected' : ''; ?>>Chờ xác nhận (pending)</option>
                            <option value="confirmed" <?= ($order['order_status'] == 'confirmed') ? 'selected' : ''; ?>>Đã xác nhận (confirmed)</option>
                            <option value="shipping" <?= ($order['order_status'] == 'shipping') ? 'selected' : ''; ?>>Đang giao hàng (shipping)</option>
                            <option value="completed" <?= ($order['order_status'] == 'completed') ? 'selected' : ''; ?>>Đã hoàn thành (completed)</option>
                            <option value="cancelled" <?= ($order['order_status'] == 'cancelled') ? 'selected' : ''; ?>>Đã hủy (cancelled)</option>
                        </select>
                    </div>

                    <div class="mb-3">
                        <label class="form-label fw-bold">Trạng thái thanh toán</label>
                        <select name="payment_status" class="form-select">
                            <option value="unpaid" <?= ($order['payment_status'] == 'unpaid') ? 'selected' : ''; ?>>Chưa thanh toán (unpaid)</option>
                            <option value="paid" <?= ($order['payment_status'] == 'paid') ? 'selected' : ''; ?>>Đã thanh toán (paid)</option>
                            <option value="refunded" <?= ($order['payment_status'] == 'refunded') ? 'selected' : ''; ?>>Đã hoàn tiền (refunded)</option>
                        </select>
                    </div>

                    <button type="submit" class="btn btn-success w-100">
                        <i class="fa fa-save me-1"></i> Lưu thay đổi
                    </button>
                </form>
            </div>
        </div>
    </div>
</div>

<!-- Bảng sản phẩm trong đơn -->
<div class="card shadow-sm border-0 mb-4">
    <div class="card-header bg-white fw-bold"><i class="fa fa-shoe-prints me-1"></i> Danh sách giày trong đơn hàng</div>
    <div class="table-responsive">
        <table class="table table-hover align-middle text-center mb-0">
            <thead class="table-light">
                <tr>
                    <th>Tên sản phẩm</th>
                    <th>Size / Màu</th>
                    <th>Mã SKU</th>
                    <th>Đơn giá</th>
                    <th>Số lượng</th>
                    <th>Thành tiền</th>
                </tr>
            </thead>
            <tbody>
                <?php if (!empty($items)): ?>
                    <?php foreach ($items as $item): ?>
                    <tr>
                        <td class="text-start"><b><?php echo htmlspecialchars($item['product_name']); ?></b></td>
                        <td>Size: <b><?php echo $item['size']; ?></b> | Màu: <b><?php echo htmlspecialchars($item['color']); ?></b></td>
                        <td><code><?php echo htmlspecialchars($item['sku']); ?></code></td>
                        <td><?php echo number_format($item['unit_price'], 0, ',', '.'); ?> đ</td>
                        <td><?php echo $item['quantity']; ?></td>
                        <td><b class="text-danger"><?php echo number_format($item['unit_price'] * $item['quantity'], 0, ',', '.'); ?> đ</b></td>
                    </tr>
                    <?php endforeach; ?>
                <?php else: ?>
                    <tr>
                        <td colspan="6" class="text-center text-muted py-4">Không có sản phẩm nào trong đơn hàng này.</td>
                    </tr>
                <?php endif; ?>
            </tbody>
        </table>
    </div>
</div>

<!-- Tổng tiền thanh toán -->
<div class="order-summary">
    <div class="row justify-content-end">
        <div class="col-md-6">
            <p class="mb-1 d-flex justify-content-between"><span>Tiền hàng:</span> <b><?php echo number_format($order['total_amount'], 0, ',', '.'); ?> đ</b></p>
            <p class="mb-1 d-flex justify-content-between"><span>Giảm giá (Mã coupon):</span> <b class="text-success">-<?php echo number_format($order['discount_amount'], 0, ',', '.'); ?> đ</b></p>
            <p class="mb-1 d-flex justify-content-between"><span>Phí vận chuyển:</span> <b><?php echo number_format($order['shipping_fee'] ?? 0, 0, ',', '.'); ?> đ</b></p>
            <hr>
            <h2 class="h4 d-flex justify-content-between">Tổng thanh toán: <span class="text-danger"><?php echo number_format($order['final_amount'], 0, ',', '.'); ?> đ</span></h2>
        </div>
    </div>
</div>

<?php require_once __DIR__ . '/../admin_footer.php'; ?>
