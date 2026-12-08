<?php
require_once __DIR__ . '/../../config/config.php';
require_once __DIR__ . '/../../classes/Database.php';
require_once __DIR__ . '/../../classes/Order.php';
require_once __DIR__ . '/../check_login.php';

$db = new Database();
$conn = $db->connect();
$orderObj = new Order($conn);

// Lọc theo trạng thái thông qua phương thức của class Order
$status_filter = isset($_GET['status']) ? trim($_GET['status']) : '';

if ($status_filter != '') {
    $orders = $orderObj->getOrdersByStatus($status_filter);
} else {
    $orders = $orderObj->getAllOrders();
}

// Ánh xạ trạng thái sang badge Bootstrap
function status_badge($status) {
    $map = [
        'completed' => 'success',
        'cancelled' => 'danger',
        'shipping'  => 'primary',
        'confirmed' => 'info',
        'pending'   => 'warning text-dark',
    ];
    $color = $map[$status] ?? 'secondary';
    return 'badge badge-status bg-' . $color;
}

$page_title = "Quản lý Đơn hàng";
require_once __DIR__ . '/../admin_header.php';
?>

<div class="d-flex justify-content-between align-items-center mb-4">
    <h1 class="h3 mb-0"><i class="fa fa-shopping-cart text-primary me-2"></i>Quản lý Đơn hàng</h1>
    <a href="../index.php" class="btn btn-outline-secondary"><i class="fa fa-arrow-left me-1"></i>Quay lại Dashboard</a>
</div>

<!-- Bộ lọc trạng thái đơn hàng -->
<div class="filter-bar d-flex flex-wrap gap-2 align-items-center mb-3">
    <b>Lọc trạng thái:</b>
    <?php
    $filters = [
        ''          => 'Tất cả',
        'pending'   => 'Chờ xác nhận',
        'confirmed' => 'Đã xác nhận',
        'shipping'  => 'Đang giao',
        'completed' => 'Hoàn thành',
        'cancelled' => 'Đã hủy',
    ];
    foreach ($filters as $key => $label):
        $active = ($status_filter === $key) ? 'btn-primary' : 'btn-outline-secondary';
        $href = ($key === '') ? 'index.php' : 'index.php?status=' . $key;
    ?>
        <a href="<?= $href ?>" class="btn btn-sm <?= $active ?>"><?= $label ?></a>
    <?php endforeach; ?>
</div>

<div class="card shadow-sm border-0">
    <div class="table-responsive">
        <table class="table table-hover align-middle text-center mb-0">
            <thead class="table-light">
                <tr>
                    <th>Mã ĐH</th>
                    <th>Người nhận</th>
                    <th>Số điện thoại</th>
                    <th>Tổng thanh toán</th>
                    <th>Trạng thái đơn</th>
                    <th>Thanh toán</th>
                    <th>Ngày đặt</th>
                    <th>Thao tác</th>
                </tr>
            </thead>
            <tbody>
                <?php if (!empty($orders)): ?>
                    <?php foreach ($orders as $order): ?>
                    <tr>
                        <td><b>#<?php echo $order['order_id']; ?></b></td>
                        <td><?php echo htmlspecialchars($order['shipping_full_name']); ?></td>
                        <td><?php echo htmlspecialchars($order['shipping_phone']); ?></td>
                        <td><b class="text-danger"><?php echo number_format($order['final_amount'], 0, ',', '.'); ?> đ</b></td>
                        <td>
                            <span class="<?= status_badge($order['order_status']) ?>">
                                <?php echo ucfirst($order['order_status']); ?>
                            </span>
                        </td>
                        <td>
                            <span class="badge badge-status <?= ($order['payment_status'] == 'paid') ? 'bg-success' : 'bg-warning text-dark' ?>">
                                <?php echo ucfirst($order['payment_status']); ?>
                            </span>
                        </td>
                        <td class="small"><?php echo $order['created_at']; ?></td>
                        <td>
                            <a href="detail.php?id=<?php echo $order['order_id']; ?>" class="btn btn-sm btn-primary">
                                <i class="fa fa-eye me-1"></i>Xem &amp; Xử lý
                            </a>
                        </td>
                    </tr>
                    <?php endforeach; ?>
                <?php else: ?>
                    <tr>
                        <td colspan="8" class="text-center text-muted py-4">Không tìm thấy đơn hàng nào.</td>
                    </tr>
                <?php endif; ?>
            </tbody>
        </table>
    </div>
</div>

<?php require_once __DIR__ . '/../admin_footer.php'; ?>
