<?php
// =============================================
// index.php - Trang chủ, hiển thị danh sách sản phẩm
// =============================================
require_once 'includes/db.php';
require_once 'includes/auth.php';

$pageTitle = 'Trang chủ';

// Lấy từ khóa tìm kiếm (nếu có)
$search = trim($_GET['search'] ?? '');
$category_id = (int)($_GET['category'] ?? 0);

// Truy vấn sản phẩm có lọc theo tìm kiếm và danh mục
$sql = "SELECT p.*, c.name AS category_name 
        FROM products p 
        LEFT JOIN categories c ON p.category_id = c.id
        WHERE p.quantity > 0";
$params = [];

if ($search !== '') {
    $sql .= " AND (p.name LIKE ? OR p.description LIKE ?)";
    $params[] = "%$search%";
    $params[] = "%$search%";
}

if ($category_id > 0) {
    $sql .= " AND p.category_id = ?";
    $params[] = $category_id;
}

$sql .= " ORDER BY p.created_at DESC";

$stmt = $pdo->prepare($sql);
$stmt->execute($params);
$products = $stmt->fetchAll();

// Lấy danh sách danh mục cho sidebar
$categories = $pdo->query("SELECT * FROM categories ORDER BY name")->fetchAll();

require_once 'includes/header.php';
?>

<div class="container my-4">
    <!-- Thanh tìm kiếm -->
    <div class="row mb-4">
        <div class="col-md-8 mx-auto">
            <form method="GET" action="index.php">
                <div class="input-group input-group-lg">
                    <input type="text" name="search" class="form-control" 
                           placeholder="🔍 Tìm kiếm sản phẩm..." 
                           value="<?= htmlspecialchars($search) ?>">
                    <button class="btn btn-primary" type="submit">Tìm kiếm</button>
                    <?php if ($search || $category_id): ?>
                        <a href="index.php" class="btn btn-outline-secondary">Xóa lọc</a>
                    <?php endif; ?>
                </div>
            </form>
        </div>
    </div>

    <div class="row">
        <!-- Sidebar danh mục -->
        <div class="col-md-3">
            <div class="card shadow-sm mb-4">
                <div class="card-header bg-dark text-white">
                    <i class="bi bi-grid"></i> Danh mục
                </div>
                <div class="list-group list-group-flush">
                    <a href="index.php" class="list-group-item list-group-item-action <?= !$category_id ? 'active' : '' ?>">
                        Tất cả sản phẩm
                    </a>
                    <?php foreach ($categories as $cat): ?>
                        <a href="index.php?category=<?= $cat['id'] ?>" 
                           class="list-group-item list-group-item-action <?= $category_id == $cat['id'] ? 'active' : '' ?>">
                            <?= htmlspecialchars($cat['name']) ?>
                        </a>
                    <?php endforeach; ?>
                </div>
            </div>
        </div>

        <!-- Danh sách sản phẩm -->
        <div class="col-md-9">
            <?php if ($search): ?>
                <p class="text-muted mb-3">
                    Kết quả tìm kiếm cho: <strong>"<?= htmlspecialchars($search) ?>"</strong> 
                    (<?= count($products) ?> sản phẩm)
                </p>
            <?php endif; ?>

            <?php if (empty($products)): ?>
                <div class="text-center py-5">
                    <i class="bi bi-search fs-1 text-muted"></i>
                    <p class="text-muted mt-2">Không tìm thấy sản phẩm nào.</p>
                    <a href="index.php" class="btn btn-primary">Xem tất cả sản phẩm</a>
                </div>
            <?php else: ?>
                <div class="row row-cols-1 row-cols-md-3 g-4">
                    <?php foreach ($products as $product): ?>
                        <div class="col">
                            <div class="card h-100 product-card shadow-sm">
                                <!-- Hình ảnh sản phẩm -->
                                <a href="product.php?id=<?= $product['id'] ?>">
                                    <img src="uploads/products/<?= htmlspecialchars($product['image']) ?>" 
                                         class="card-img-top product-img"
                                         alt="<?= htmlspecialchars($product['name']) ?>"
                                         onerror="this.src='uploads/products/default.jpg'">
                                </a>
                                <div class="card-body d-flex flex-column">
                                    <!-- Danh mục nhỏ -->
                                    <?php if ($product['category_name']): ?>
                                        <span class="badge bg-secondary mb-1" style="width:fit-content">
                                            <?= htmlspecialchars($product['category_name']) ?>
                                        </span>
                                    <?php endif; ?>
                                    <!-- Tên sản phẩm -->
                                    <h6 class="card-title">
                                        <a href="product.php?id=<?= $product['id'] ?>" class="text-decoration-none text-dark">
                                            <?= htmlspecialchars($product['name']) ?>
                                        </a>
                                    </h6>
                                    <!-- Giá -->
                                    <p class="price-tag mt-auto mb-2">
                                        <?= number_format($product['price'], 0, ',', '.') ?>đ
                                    </p>
                                    <!-- Còn hàng -->
                                    <small class="text-muted mb-2">Còn: <?= $product['quantity'] ?> sp</small>
                                    <!-- Nút thêm vào giỏ -->
                                    <form method="POST" action="cart.php">
                                        <input type="hidden" name="action" value="add">
                                        <input type="hidden" name="product_id" value="<?= $product['id'] ?>">
                                        <button type="submit" class="btn btn-primary w-100 btn-sm">
                                            <i class="bi bi-cart-plus"></i> Thêm vào giỏ
                                        </button>
                                    </form>
                                </div>
                            </div>
                        </div>
                    <?php endforeach; ?>
                </div>
            <?php endif; ?>
        </div>
    </div>
</div>

<?php require_once 'includes/footer.php'; ?>
