<?php
// =============================================
// product.php - Trang chi tiết sản phẩm
// =============================================
require_once 'includes/db.php';
require_once 'includes/auth.php';

// Lấy ID sản phẩm từ URL
$id = (int)($_GET['id'] ?? 0);

if ($id <= 0) {
    header('Location: index.php');
    exit;
}

// Truy vấn thông tin sản phẩm
$stmt = $pdo->prepare("SELECT p.*, c.name AS category_name 
                        FROM products p 
                        LEFT JOIN categories c ON p.category_id = c.id
                        WHERE p.id = ?");
$stmt->execute([$id]);
$product = $stmt->fetch();

// Nếu không tìm thấy sản phẩm
if (!$product) {
    $_SESSION['error'] = 'Sản phẩm không tồn tại!';
    header('Location: index.php');
    exit;
}

$pageTitle = $product['name'];
require_once 'includes/header.php';
?>

<div class="container my-4">
    <!-- Breadcrumb điều hướng -->
    <nav aria-label="breadcrumb" class="mb-3">
        <ol class="breadcrumb">
            <li class="breadcrumb-item"><a href="index.php">Trang chủ</a></li>
            <?php if ($product['category_name']): ?>
                <li class="breadcrumb-item">
                    <a href="index.php?category=<?= $product['category_id'] ?>">
                        <?= htmlspecialchars($product['category_name']) ?>
                    </a>
                </li>
            <?php endif; ?>
            <li class="breadcrumb-item active"><?= htmlspecialchars($product['name']) ?></li>
        </ol>
    </nav>

    <div class="row">
        <!-- Hình ảnh sản phẩm -->
        <div class="col-md-5">
            <div class="card shadow-sm p-3">
                <img src="uploads/products/<?= htmlspecialchars($product['image']) ?>"
                     class="img-fluid rounded"
                     alt="<?= htmlspecialchars($product['name']) ?>"
                     style="max-height: 400px; object-fit: contain;"
                     onerror="this.src='uploads/products/default.jpg'">
            </div>
        </div>

        <!-- Thông tin sản phẩm -->
        <div class="col-md-7">
            <div class="card shadow-sm p-4">
                <?php if ($product['category_name']): ?>
                    <span class="badge bg-secondary mb-2"><?= htmlspecialchars($product['category_name']) ?></span>
                <?php endif; ?>

                <h2 class="mb-3"><?= htmlspecialchars($product['name']) ?></h2>

                <div class="price-tag fs-3 mb-3">
                    <?= number_format($product['price'], 0, ',', '.') ?>đ
                </div>

                <!-- Tình trạng hàng -->
                <?php if ($product['quantity'] > 0): ?>
                    <p class="text-success mb-3">
                        <i class="bi bi-check-circle"></i> Còn hàng (<?= $product['quantity'] ?> sản phẩm)
                    </p>
                <?php else: ?>
                    <p class="text-danger mb-3">
                        <i class="bi bi-x-circle"></i> Hết hàng
                    </p>
                <?php endif; ?>

                <!-- Mô tả -->
                <div class="mb-4">
                    <h6 class="fw-bold">Mô tả sản phẩm:</h6>
                    <p class="text-muted"><?= nl2br(htmlspecialchars($product['description'])) ?></p>
                </div>

                <!-- Form thêm vào giỏ hàng -->
                <?php if ($product['quantity'] > 0): ?>
                    <form method="POST" action="cart.php" class="d-flex gap-2 align-items-center">
                        <input type="hidden" name="action" value="add">
                        <input type="hidden" name="product_id" value="<?= $product['id'] ?>">
                        <div class="input-group" style="width: 130px;">
                            <span class="input-group-text">SL</span>
                            <input type="number" name="quantity" class="form-control" 
                                   value="1" min="1" max="<?= $product['quantity'] ?>">
                        </div>
                        <button type="submit" class="btn btn-primary btn-lg flex-grow-1">
                            <i class="bi bi-cart-plus"></i> Thêm vào giỏ hàng
                        </button>
                    </form>
                <?php else: ?>
                    <button class="btn btn-secondary btn-lg" disabled>Hết hàng</button>
                <?php endif; ?>

                <a href="index.php" class="btn btn-outline-secondary mt-2">
                    <i class="bi bi-arrow-left"></i> Tiếp tục mua sắm
                </a>
            </div>
        </div>
    </div>
</div>

<?php require_once 'includes/footer.php'; ?>
