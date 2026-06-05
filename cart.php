<?php
// =============================================
// cart.php - Quản lý giỏ hàng (dùng Session)
// =============================================
require_once 'includes/db.php';
require_once 'includes/auth.php';

// Khởi tạo giỏ hàng nếu chưa có trong session
if (!isset($_SESSION['cart'])) {
    $_SESSION['cart'] = [];
}

// =============================================
// XỬ LÝ CÁC HÀNH ĐỘNG VỚI GIỎ HÀNG
// =============================================
if ($_SERVER['REQUEST_METHOD'] === 'POST') {
    $action = $_POST['action'] ?? '';
    $product_id = (int)($_POST['product_id'] ?? 0);

    // Thêm sản phẩm vào giỏ
    if ($action === 'add' && $product_id > 0) {
        $qty = max(1, (int)($_POST['quantity'] ?? 1));

        // Kiểm tra sản phẩm có tồn tại và còn hàng không
        $stmt = $pdo->prepare("SELECT * FROM products WHERE id = ? AND quantity > 0");
        $stmt->execute([$product_id]);
        $product = $stmt->fetch();

        if ($product) {
            if (isset($_SESSION['cart'][$product_id])) {
                // Nếu đã có trong giỏ, tăng số lượng
                $newQty = $_SESSION['cart'][$product_id]['quantity'] + $qty;
                // Không vượt quá số lượng tồn kho
                $_SESSION['cart'][$product_id]['quantity'] = min($newQty, $product['quantity']);
            } else {
                // Thêm mới vào giỏ
                $_SESSION['cart'][$product_id] = [
                    'product_id' => $product_id,
                    'name'       => $product['name'],
                    'price'      => $product['price'],
                    'image'      => $product['image'],
                    'quantity'   => min($qty, $product['quantity']),
                ];
            }
            $_SESSION['success'] = "Đã thêm <strong>{$product['name']}</strong> vào giỏ hàng!";
        } else {
            $_SESSION['error'] = 'Sản phẩm không tồn tại hoặc đã hết hàng.';
        }

        // Quay lại trang trước
        $redirect = $_POST['redirect'] ?? 'cart.php';
        header("Location: $redirect");
        exit;
    }

    // Cập nhật số lượng sản phẩm
    if ($action === 'update' && $product_id > 0) {
        $qty = (int)($_POST['quantity'] ?? 1);
        if ($qty <= 0) {
            // Số lượng = 0 thì xóa khỏi giỏ
            unset($_SESSION['cart'][$product_id]);
        } else {
            $_SESSION['cart'][$product_id]['quantity'] = $qty;
        }
        $_SESSION['success'] = 'Đã cập nhật giỏ hàng.';
        header('Location: cart.php');
        exit;
    }

    // Xóa một sản phẩm khỏi giỏ
    if ($action === 'remove' && $product_id > 0) {
        $name = $_SESSION['cart'][$product_id]['name'] ?? 'Sản phẩm';
        unset($_SESSION['cart'][$product_id]);
        $_SESSION['success'] = "Đã xóa <strong>$name</strong> khỏi giỏ hàng.";
        header('Location: cart.php');
        exit;
    }

    // Xóa toàn bộ giỏ hàng
    if ($action === 'clear') {
        $_SESSION['cart'] = [];
        $_SESSION['success'] = 'Đã xóa toàn bộ giỏ hàng.';
        header('Location: cart.php');
        exit;
    }
}

// =============================================
// TÍNH TỔNG TIỀN
// =============================================
$total = 0;
foreach ($_SESSION['cart'] as $item) {
    $total += $item['price'] * $item['quantity'];
}

$pageTitle = 'Giỏ hàng';
require_once 'includes/header.php';
?>

<div class="container my-4">
    <h2 class="mb-4"><i class="bi bi-cart3"></i> Giỏ hàng của bạn</h2>

    <?php if (empty($_SESSION['cart'])): ?>
        <!-- Giỏ hàng trống -->
        <div class="text-center py-5 card shadow-sm">
            <i class="bi bi-cart-x fs-1 text-muted"></i>
            <h4 class="text-muted mt-3">Giỏ hàng của bạn đang trống</h4>
            <a href="index.php" class="btn btn-primary mt-3">
                <i class="bi bi-shop"></i> Tiếp tục mua sắm
            </a>
        </div>
    <?php else: ?>
        <div class="row">
            <!-- Bảng danh sách sản phẩm trong giỏ -->
            <div class="col-md-8">
                <div class="card shadow-sm">
                    <div class="card-body p-0">
                        <table class="table table-hover mb-0">
                            <thead class="table-dark">
                                <tr>
                                    <th>Sản phẩm</th>
                                    <th class="text-center">Đơn giá</th>
                                    <th class="text-center" style="width:130px">Số lượng</th>
                                    <th class="text-center">Thành tiền</th>
                                    <th></th>
                                </tr>
                            </thead>
                            <tbody>
                                <?php foreach ($_SESSION['cart'] as $pid => $item): ?>
                                    <tr>
                                        <!-- Tên + hình sản phẩm -->
                                        <td>
                                            <div class="d-flex align-items-center gap-2">
                                                <img src="uploads/products/<?= htmlspecialchars($item['image']) ?>"
                                                     style="width:50px;height:50px;object-fit:contain"
                                                     onerror="this.src='uploads/products/default.jpg'">
                                                <a href="product.php?id=<?= $pid ?>" class="text-decoration-none text-dark">
                                                    <?= htmlspecialchars($item['name']) ?>
                                                </a>
                                            </div>
                                        </td>
                                        <!-- Đơn giá -->
                                        <td class="text-center align-middle">
                                            <?= number_format($item['price'], 0, ',', '.') ?>đ
                                        </td>
                                        <!-- Ô cập nhật số lượng -->
                                        <td class="align-middle">
                                            <form method="POST" class="d-flex gap-1">
                                                <input type="hidden" name="action" value="update">
                                                <input type="hidden" name="product_id" value="<?= $pid ?>">
                                                <input type="number" name="quantity" 
                                                       value="<?= $item['quantity'] ?>"
                                                       min="0" max="99"
                                                       class="form-control form-control-sm text-center"
                                                       style="width:60px">
                                                <button type="submit" class="btn btn-sm btn-outline-primary">
                                                    <i class="bi bi-arrow-clockwise"></i>
                                                </button>
                                            </form>
                                        </td>
                                        <!-- Thành tiền -->
                                        <td class="text-center align-middle price-tag">
                                            <?= number_format($item['price'] * $item['quantity'], 0, ',', '.') ?>đ
                                        </td>
                                        <!-- Nút xóa -->
                                        <td class="align-middle">
                                            <form method="POST">
                                                <input type="hidden" name="action" value="remove">
                                                <input type="hidden" name="product_id" value="<?= $pid ?>">
                                                <button type="submit" class="btn btn-sm btn-outline-danger"
                                                        onclick="return confirm('Xóa sản phẩm này?')">
                                                    <i class="bi bi-trash"></i>
                                                </button>
                                            </form>
                                        </td>
                                    </tr>
                                <?php endforeach; ?>
                            </tbody>
                        </table>
                    </div>
                </div>

                <!-- Nút hành động -->
                <div class="d-flex justify-content-between mt-3">
                    <a href="index.php" class="btn btn-outline-secondary">
                        <i class="bi bi-arrow-left"></i> Tiếp tục mua sắm
                    </a>
                    <form method="POST">
                        <input type="hidden" name="action" value="clear">
                        <button type="submit" class="btn btn-outline-danger"
                                onclick="return confirm('Xóa toàn bộ giỏ hàng?')">
                            <i class="bi bi-trash"></i> Xóa giỏ hàng
                        </button>
                    </form>
                </div>
            </div>

            <!-- Tóm tắt đơn hàng -->
            <div class="col-md-4">
                <div class="card shadow-sm">
                    <div class="card-header bg-dark text-white">
                        <h5 class="mb-0">Tóm tắt đơn hàng</h5>
                    </div>
                    <div class="card-body">
                        <?php foreach ($_SESSION['cart'] as $item): ?>
                            <div class="d-flex justify-content-between small text-muted mb-1">
                                <span><?= htmlspecialchars($item['name']) ?> × <?= $item['quantity'] ?></span>
                                <span><?= number_format($item['price'] * $item['quantity'], 0, ',', '.') ?>đ</span>
                            </div>
                        <?php endforeach; ?>
                        <hr>
                        <div class="d-flex justify-content-between fw-bold fs-5">
                            <span>Tổng cộng:</span>
                            <span class="text-danger"><?= number_format($total, 0, ',', '.') ?>đ</span>
                        </div>
                        <div class="text-muted small mb-3">
                            <i class="bi bi-truck"></i> Thanh toán khi nhận hàng (COD)
                        </div>
                        <a href="checkout.php" class="btn btn-success w-100 btn-lg">
                            <i class="bi bi-bag-check"></i> Đặt hàng ngay
                        </a>
                    </div>
                </div>
            </div>
        </div>
    <?php endif; ?>
</div>

<?php require_once 'includes/footer.php'; ?>
