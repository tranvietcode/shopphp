<?php
// =============================================
// checkout.php - Trang thanh toán / đặt hàng
// =============================================
require_once 'includes/db.php';
require_once 'includes/auth.php';

// Bắt buộc đăng nhập mới được checkout
requireLogin();

// Giỏ hàng trống thì quay về giỏ hàng
if (empty($_SESSION['cart'])) {
    $_SESSION['error'] = 'Giỏ hàng của bạn đang trống!';
    header('Location: cart.php');
    exit;
}

// =============================================
// XỬ LÝ KHI SUBMIT FORM ĐẶT HÀNG
// =============================================
$errors = [];

if ($_SERVER['REQUEST_METHOD'] === 'POST') {
    $phone   = trim($_POST['phone'] ?? '');
    $address = trim($_POST['address'] ?? '');

    // Validation
    if (empty($phone))   $errors[] = 'Vui lòng nhập số điện thoại.';
    if (empty($address)) $errors[] = 'Vui lòng nhập địa chỉ giao hàng.';
    if (!preg_match('/^[0-9]{9,11}$/', $phone)) $errors[] = 'Số điện thoại không hợp lệ (9-11 chữ số).';

    if (empty($errors)) {
        // Tính tổng tiền từ giỏ hàng
        $total = 0;
        foreach ($_SESSION['cart'] as $item) {
            $total += $item['price'] * $item['quantity'];
        }

        try {
            // Bắt đầu transaction để đảm bảo toàn vẹn dữ liệu
            $pdo->beginTransaction();

            // 1. Tạo đơn hàng mới trong bảng orders
            $stmt = $pdo->prepare("INSERT INTO orders (user_id, total_price, status, shipping_address, phone) 
                                   VALUES (?, ?, 'pending', ?, ?)");
            $stmt->execute([getCurrentUserId(), $total, $address, $phone]);
            $orderId = $pdo->lastInsertId(); // Lấy ID đơn hàng vừa tạo

            // 2. Thêm từng sản phẩm vào bảng order_details
            $stmtDetail = $pdo->prepare("INSERT INTO order_details (order_id, product_id, quantity, price) 
                                         VALUES (?, ?, ?, ?)");
            $stmtUpdateQty = $pdo->prepare("UPDATE products SET quantity = quantity - ? WHERE id = ?");

            foreach ($_SESSION['cart'] as $item) {
                // Thêm chi tiết đơn hàng
                $stmtDetail->execute([
                    $orderId,
                    $item['product_id'],
                    $item['quantity'],
                    $item['price']
                ]);

                // Trừ số lượng tồn kho
                $stmtUpdateQty->execute([$item['quantity'], $item['product_id']]);
            }

            // 3. Commit transaction
            $pdo->commit();

            // 4. Xóa giỏ hàng sau khi đặt hàng thành công
            $_SESSION['cart'] = [];
            $_SESSION['success'] = "🎉 Đặt hàng thành công! Mã đơn hàng của bạn: <strong>#$orderId</strong>";

            header('Location: orders.php');
            exit;

        } catch (Exception $e) {
            // Nếu có lỗi, rollback để không lưu dữ liệu sai
            $pdo->rollBack();
            $errors[] = 'Có lỗi xảy ra, vui lòng thử lại. (' . $e->getMessage() . ')';
        }
    }
}

// Tính tổng tiền để hiển thị
$total = 0;
foreach ($_SESSION['cart'] as $item) {
    $total += $item['price'] * $item['quantity'];
}

$pageTitle = 'Thanh toán';
require_once 'includes/header.php';
?>

<div class="container my-4">
    <h2 class="mb-4"><i class="bi bi-bag-check"></i> Thanh toán</h2>

    <!-- Hiển thị lỗi nếu có -->
    <?php if (!empty($errors)): ?>
        <div class="alert alert-danger">
            <ul class="mb-0">
                <?php foreach ($errors as $e): ?>
                    <li><?= $e ?></li>
                <?php endforeach; ?>
            </ul>
        </div>
    <?php endif; ?>

    <div class="row">
        <!-- Form nhập thông tin giao hàng -->
        <div class="col-md-7">
            <div class="card shadow-sm">
                <div class="card-header bg-dark text-white">
                    <h5 class="mb-0"><i class="bi bi-geo-alt"></i> Thông tin giao hàng</h5>
                </div>
                <div class="card-body">
                    <form method="POST">
                        <!-- Thông tin người nhận (lấy từ session) -->
                        <div class="mb-3">
                            <label class="form-label fw-bold">Người nhận</label>
                            <input type="text" class="form-control" 
                                   value="<?= htmlspecialchars(getCurrentUserName()) ?>" readonly>
                        </div>

                        <div class="mb-3">
                            <label class="form-label fw-bold">Số điện thoại <span class="text-danger">*</span></label>
                            <input type="tel" name="phone" class="form-control" 
                                   placeholder="Nhập số điện thoại..."
                                   value="<?= htmlspecialchars($_POST['phone'] ?? '') ?>" required>
                        </div>

                        <div class="mb-3">
                            <label class="form-label fw-bold">Địa chỉ giao hàng <span class="text-danger">*</span></label>
                            <textarea name="address" class="form-control" rows="3" 
                                      placeholder="Số nhà, đường, phường/xã, quận/huyện, tỉnh/thành phố..."
                                      required><?= htmlspecialchars($_POST['address'] ?? '') ?></textarea>
                        </div>

                        <!-- Phương thức thanh toán (COD cố định) -->
                        <div class="mb-3">
                            <label class="form-label fw-bold">Phương thức thanh toán</label>
                            <div class="alert alert-info">
                                <i class="bi bi-cash-coin"></i> 
                                <strong>Thanh toán khi nhận hàng (COD)</strong>
                                <br><small>Bạn sẽ thanh toán khi nhận được hàng.</small>
                            </div>
                        </div>

                        <button type="submit" class="btn btn-success btn-lg w-100">
                            <i class="bi bi-check-circle"></i> Xác nhận đặt hàng
                            (<?= number_format($total, 0, ',', '.') ?>đ)
                        </button>
                    </form>
                </div>
            </div>
        </div>

        <!-- Tóm tắt đơn hàng -->
        <div class="col-md-5">
            <div class="card shadow-sm">
                <div class="card-header bg-dark text-white">
                    <h5 class="mb-0">Đơn hàng của bạn</h5>
                </div>
                <div class="card-body p-0">
                    <table class="table mb-0">
                        <?php foreach ($_SESSION['cart'] as $item): ?>
                            <tr>
                                <td>
                                    <strong><?= htmlspecialchars($item['name']) ?></strong><br>
                                    <small class="text-muted">
                                        <?= number_format($item['price'], 0, ',', '.') ?>đ × <?= $item['quantity'] ?>
                                    </small>
                                </td>
                                <td class="text-end align-middle price-tag">
                                    <?= number_format($item['price'] * $item['quantity'], 0, ',', '.') ?>đ
                                </td>
                            </tr>
                        <?php endforeach; ?>
                        <tr class="table-dark">
                            <td class="fw-bold">Tổng cộng</td>
                            <td class="text-end fw-bold fs-5">
                                <?= number_format($total, 0, ',', '.') ?>đ
                            </td>
                        </tr>
                    </table>
                </div>
            </div>

            <a href="cart.php" class="btn btn-outline-secondary w-100 mt-3">
                <i class="bi bi-pencil"></i> Sửa giỏ hàng
            </a>
        </div>
    </div>
</div>

<?php require_once 'includes/footer.php'; ?>
