<?php
// =============================================
// orders.php - Lịch sử đơn hàng của người dùng
// =============================================
require_once 'includes/db.php';
require_once 'includes/auth.php';

requireLogin(); // Bắt buộc đăng nhập

$userId = getCurrentUserId();

// Lấy danh sách đơn hàng của user hiện tại
$stmt = $pdo->prepare("SELECT * FROM orders WHERE user_id = ? ORDER BY order_date DESC");
$stmt->execute([$userId]);
$orders = $stmt->fetchAll();

// Bảng màu trạng thái đơn hàng
$statusBadge = [
    'pending'   => 'warning',
    'shipping'  => 'info',
    'completed' => 'success',
    'cancelled' => 'danger',
];
$statusText = [
    'pending'   => 'Chờ xử lý',
    'shipping'  => 'Đang giao',
    'completed' => 'Hoàn thành',
    'cancelled' => 'Đã hủy',
];

$pageTitle = 'Đơn hàng của tôi';
require_once 'includes/header.php';
?>

<div class="container my-4">
    <h2 class="mb-4"><i class="bi bi-bag"></i> Đơn hàng của tôi</h2>

    <?php if (empty($orders)): ?>
        <div class="text-center card shadow-sm py-5">
            <i class="bi bi-bag-x fs-1 text-muted"></i>
            <h4 class="text-muted mt-3">Bạn chưa có đơn hàng nào</h4>
            <a href="index.php" class="btn btn-primary mt-3">
                <i class="bi bi-shop"></i> Mua sắm ngay
            </a>
        </div>
    <?php else: ?>
        <?php foreach ($orders as $order): ?>
            <div class="card shadow-sm mb-3">
                <div class="card-header d-flex justify-content-between align-items-center">
                    <div>
                        <strong>Đơn hàng #<?= $order['id'] ?></strong>
                        <span class="text-muted ms-2 small">
                            <?= date('d/m/Y H:i', strtotime($order['order_date'])) ?>
                        </span>
                    </div>
                    <span class="badge bg-<?= $statusBadge[$order['status']] ?> fs-6">
                        <?= $statusText[$order['status']] ?>
                    </span>
                </div>
                <div class="card-body">
                    <?php
                    // Lấy chi tiết đơn hàng
                    $stmtDetail = $pdo->prepare("
                        SELECT od.*, p.name AS product_name, p.image 
                        FROM order_details od
                        LEFT JOIN products p ON od.product_id = p.id
                        WHERE od.order_id = ?
                    ");
                    $stmtDetail->execute([$order['id']]);
                    $details = $stmtDetail->fetchAll();
                    ?>
                    <div class="row">
                        <?php foreach ($details as $detail): ?>
                            <div class="col-md-6 mb-2">
                                <div class="d-flex align-items-center gap-2">
                                    <img src="uploads/products/<?= htmlspecialchars($detail['image'] ?? 'default.jpg') ?>"
                                         style="width:50px;height:50px;object-fit:contain"
                                         onerror="this.src='uploads/products/default.jpg'">
                                    <div>
                                        <div><?= htmlspecialchars($detail['product_name']) ?></div>
                                        <small class="text-muted">
                                            <?= number_format($detail['price'], 0, ',', '.') ?>đ 
                                            × <?= $detail['quantity'] ?>
                                        </small>
                                    </div>
                                </div>
                            </div>
                        <?php endforeach; ?>
                    </div>
                    <hr>
                    <div class="d-flex justify-content-between align-items-center">
                        <div class="text-muted small">
                            <i class="bi bi-geo-alt"></i> <?= htmlspecialchars($order['shipping_address']) ?><br>
                            <i class="bi bi-telephone"></i> <?= htmlspecialchars($order['phone']) ?>
                        </div>
                        <div class="text-end">
                            <div class="price-tag fs-5">
                                Tổng: <?= number_format($order['total_price'], 0, ',', '.') ?>đ
                            </div>
                            <small class="text-muted">Thanh toán khi nhận hàng (COD)</small>
                        </div>
                    </div>
                </div>
            </div>
        <?php endforeach; ?>
    <?php endif; ?>
</div>

<?php require_once 'includes/footer.php'; ?>
