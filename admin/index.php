<?php
// Sửa lại đường dẫn lùi 1 cấp chính xác từ thư mục admin/ ra thư mục gốc
require_once __DIR__ . '/../config/config.php';
require_once __DIR__ . '/../classes/Database.php';
require_once __DIR__ . '/../classes/Product.php';
require_once __DIR__ . '/../classes/Order.php';
require_once __DIR__ . '/../classes/User.php';
require_once __DIR__ . '/../classes/Category.php'; 
require_once __DIR__ . '/check_login.php';

// Khởi tạo kết nối CSDL
$db = new Database();
$conn = $db->connect();

// Khởi tạo các đối tượng nghiệp vụ
$productObj = new Product($conn);
$orderObj = new Order($conn);
$userObj = new User($conn);
$categoryObj = new Category($conn);

// Lấy số liệu thông qua phương thức từ class
$total_products = $productObj->countProducts();
$total_orders = $orderObj->countOrders();
$total_users = $userObj->countCustomers();
$total_revenue = $orderObj->getTotalRevenue();
$total_categories = $categoryObj->countCategories();

// Lấy danh sách đơn hàng chờ xử lý thông qua phương thức của class Order
$pending_orders = $orderObj->getPendingOrders(5);

// Lấy dữ liệu doanh thu theo tháng trong năm hiện tại
$selected_year = isset($_GET['year']) ? intval($_GET['year']) : date('Y');
$revenue_by_month = $orderObj->getRevenueByMonth($selected_year);

$page_title = "Dashboard";
require_once __DIR__ . '/admin_header.php';
?>

<!-- Tiêu đề trang -->
<div class="d-flex justify-content-between align-items-center mb-4">
    <h1 class="h3 mb-0"><i class="fa fa-tachometer-alt text-primary me-2"></i>Bảng điều khiển Quản Trị</h1>
</div>

<!-- Các hộp thống kê KPI -->
<div class="row g-3 mb-4">
    <div class="col-6 col-lg">
        <div class="card stat-card shadow-sm h-100">
            <div class="card-body d-flex align-items-center gap-3">
                <span class="stat-icon bg-primary bg-opacity-10 text-primary"><i class="fa fa-box"></i></span>
                <div>
                    <div class="text-muted small">Tổng sản phẩm</div>
                    <div class="stat-value text-primary"><?= $total_products ?></div>
                </div>
            </div>
        </div>
    </div>
    <div class="col-6 col-lg">
        <div class="card stat-card shadow-sm h-100">
            <div class="card-body d-flex align-items-center gap-3">
                <span class="stat-icon bg-success bg-opacity-10 text-success"><i class="fa fa-receipt"></i></span>
                <div>
                    <div class="text-muted small">Tổng đơn hàng</div>
                    <div class="stat-value text-success"><?= $total_orders ?></div>
                </div>
            </div>
        </div>
    </div>
    <div class="col-6 col-lg">
        <div class="card stat-card shadow-sm h-100">
            <div class="card-body d-flex align-items-center gap-3">
                <span class="stat-icon bg-warning bg-opacity-10 text-warning"><i class="fa fa-users"></i></span>
                <div>
                    <div class="text-muted small">Khách hàng</div>
                    <div class="stat-value text-warning"><?= $total_users ?></div>
                </div>
            </div>
        </div>
    </div>
    <div class="col-6 col-lg">
        <div class="card stat-card shadow-sm h-100">
            <div class="card-body d-flex align-items-center gap-3">
                <span class="stat-icon bg-info bg-opacity-10 text-info"><i class="fa fa-tags"></i></span>
                <div>
                    <div class="text-muted small">Danh mục</div>
                    <div class="stat-value text-info"><?= $total_categories ?? 0 ?></div>
                </div>
            </div>
        </div>
    </div>
    <div class="col-12 col-lg">
        <div class="card stat-card shadow-sm h-100">
            <div class="card-body d-flex align-items-center gap-3">
                <span class="stat-icon bg-danger bg-opacity-10 text-danger"><i class="fa fa-coins"></i></span>
                <div>
                    <div class="text-muted small">Doanh thu (Đã hoàn thành)</div>
                    <div class="stat-value text-danger"><?= number_format($total_revenue, 0, ',', '.') ?> đ</div>
                </div>
            </div>
        </div>
    </div>
</div>

<!-- ================= PHẦN ĐƠN HÀNG MỚI CẦN XỬ LÝ ================= -->
<div class="card shadow-sm border-0 mb-4">
    <div class="card-header bg-white d-flex justify-content-between align-items-center">
        <h3 class="h6 mb-0 text-danger"><i class="fa fa-clock me-1"></i> Đơn hàng mới cần xử lý gấp (Chờ xác nhận)</h3>
        <a href="order/index.php" class="small fw-bold">Xem tất cả đơn hàng &rarr;</a>
    </div>
    <div class="table-responsive">
        <table class="table table-hover align-middle text-center mb-0">
            <thead class="table-light">
                <tr>
                    <th>Mã ĐH</th>
                    <th>Khách hàng</th>
                    <th>Số điện thoại</th>
                    <th>Tổng tiền</th>
                    <th>Thanh toán</th>
                    <th>Thời gian đặt</th>
                    <th>Thao tác</th>
                </tr>
            </thead>
            <tbody>
                <?php if (!empty($pending_orders)): ?>
                    <?php foreach ($pending_orders as $p_order): ?>
                    <tr>
                        <td><b>#<?php echo $p_order['order_id']; ?></b></td>
                        <td><?php echo htmlspecialchars($p_order['shipping_full_name']); ?></td>
                        <td><?php echo htmlspecialchars($p_order['shipping_phone']); ?></td>
                        <td class="text-danger fw-bold"><?php echo number_format($p_order['final_amount'], 0, ',', '.'); ?> đ</td>
                        <td>
                            <span class="badge badge-status <?= ($p_order['payment_status'] == 'paid') ? 'bg-success' : 'bg-warning text-dark' ?>">
                                <?php echo ucfirst($p_order['payment_status']); ?>
                            </span>
                        </td>
                        <td class="small"><?php echo $p_order['created_at']; ?></td>
                        <td>
                            <a href="order/detail.php?id=<?php echo $p_order['order_id']; ?>" class="btn btn-sm btn-primary">
                                <i class="fa fa-bolt me-1"></i>Xử lý ngay
                            </a>
                        </td>
                    </tr>
                    <?php endforeach; ?>
                <?php else: ?>
                    <tr>
                        <td colspan="7" class="text-center text-muted py-4">Tuyệt vời! Không có đơn hàng nào đang chờ xử lý.</td>
                    </tr>
                <?php endif; ?>
            </tbody>
        </table>
    </div>
</div>
<!-- ================= KẾT THÚC PHẦN ĐƠN HÀNG MỚI ================= -->

<!-- ================= PHẦN QUẢN LÝ DOANH THU THEO THỜI GIAN ================= -->
<div class="card shadow-sm border-0">
    <div class="card-header bg-white d-flex justify-content-between align-items-center flex-wrap gap-2">
        <h3 class="h6 mb-0"><i class="fa fa-chart-line text-primary me-1"></i> Thống kê doanh thu theo tháng (Năm <?= $selected_year ?>)</h3>

        <!-- Form chọn năm thống kê -->
        <form method="GET" action="" class="d-flex gap-2 align-items-center">
            <label for="year" class="small">Chọn năm:</label>
            <select name="year" id="year" onchange="this.form.submit()" class="form-select form-select-sm" style="width: auto;">
                <?php for($y = date('Y'); $y >= 2024; $y--): ?>
                    <option value="<?= $y ?>" <?= ($selected_year == $y) ? 'selected' : '' ?>><?= $y ?></option>
                <?php endfor; ?>
            </select>
        </form>
    </div>
    <div class="table-responsive">
        <table class="table table-hover align-middle text-center mb-0">
            <thead class="table-light">
                <tr>
                    <th>Tháng</th>
                    <th>Số lượng đơn hoàn thành</th>
                    <th>Tổng doanh thu</th>
                </tr>
            </thead>
            <tbody>
                <?php 
                // Tạo mảng đủ 12 tháng để hiển thị trực quan
                $months_data = array_fill(1, 12, ['doanh_thu' => 0, 'tong_don' => 0]);
                foreach ($revenue_by_month as $item) {
                    $m = intval($item['thong_ke_thang']);
                    $months_data[$m] = [
                        'doanh_thu' => $item['doanh_thu'],
                        'tong_don' => $item['tong_don']
                    ];
                }
                
                $total_year_revenue = 0;
                foreach ($months_data as $month => $data): 
                    $total_year_revenue += $data['doanh_thu'];
                    if($data['tong_don']>0){
                ?>
                <tr>
                    <td><b>Tháng <?= $month ?></b></td>
                    <td><?= $data['tong_don'] ?> đơn</td>
                    <td class="text-danger fw-bold"><?= number_format($data['doanh_thu'], 0, ',', '.') ?> đ</td>
                </tr>
                <?php }endforeach; ?>
            </tbody>
            <tfoot class="table-light">
                <tr class="fw-bold">
                    <td colspan="2" class="text-end">Tổng doanh thu năm <?= $selected_year ?>:</td>
                    <td class="text-success fs-5"><?= number_format($total_year_revenue, 0, ',', '.') ?> đ</td>
                </tr>
            </tfoot>
        </table>
    </div>
</div>
<!-- ================= KẾT THÚC PHẦN THỐNG KÊ ================= -->

<?php require_once __DIR__ . '/admin_footer.php'; ?>
