<?php
// =============================================
// login.php - Trang đăng nhập
// =============================================
require_once 'includes/db.php';
require_once 'includes/auth.php';

// Nếu đã đăng nhập rồi thì chuyển về trang chủ
if (isLoggedIn()) {
    header('Location: index.php');
    exit;
}

$error = '';

// Xử lý submit form đăng nhập
if ($_SERVER['REQUEST_METHOD'] === 'POST') {
    $email    = trim($_POST['email'] ?? '');
    $password = $_POST['password'] ?? '';

    if (empty($email) || empty($password)) {
        $error = 'Vui lòng nhập đầy đủ email và mật khẩu.';
    } else {
        // Tìm người dùng theo email
        $stmt = $pdo->prepare("SELECT * FROM users WHERE email = ?");
        $stmt->execute([$email]);
        $user = $stmt->fetch();

        // Kiểm tra mật khẩu bằng password_verify (bảo mật)
        if ($user && password_verify($password, $user['password'])) {
            // Đăng nhập thành công - lưu vào session
            $_SESSION['user_id']   = $user['id'];
            $_SESSION['user_name'] = $user['name'];
            $_SESSION['role']      = $user['role'];

            $_SESSION['success'] = 'Chào mừng trở lại, <strong>' . htmlspecialchars($user['name']) . '</strong>!';

            // Chuyển về trang trước đó (nếu có) hoặc trang chủ
            $redirect = $_GET['redirect'] ?? (isAdmin() ? 'admin/index.php' : 'index.php');
            header('Location: ' . $redirect);
            exit;
        } else {
            $error = 'Email hoặc mật khẩu không đúng.';
        }
    }
}

$pageTitle = 'Đăng nhập';
require_once 'includes/header.php';
?>

<div class="container my-5">
    <div class="row justify-content-center">
        <div class="col-md-5">
            <div class="card shadow">
                <div class="card-header bg-dark text-white text-center py-3">
                    <h4 class="mb-0"><i class="bi bi-box-arrow-in-right"></i> Đăng nhập</h4>
                </div>
                <div class="card-body p-4">
                    <?php if ($error): ?>
                        <div class="alert alert-danger">
                            <i class="bi bi-exclamation-triangle"></i> <?= $error ?>
                        </div>
                    <?php endif; ?>

                    <form method="POST">
                        <div class="mb-3">
                            <label class="form-label fw-bold">Email</label>
                            <input type="email" name="email" class="form-control form-control-lg"
                                   placeholder="example@email.com"
                                   value="<?= htmlspecialchars($_POST['email'] ?? '') ?>" required>
                        </div>
                        <div class="mb-4">
                            <label class="form-label fw-bold">Mật khẩu</label>
                            <input type="password" name="password" class="form-control form-control-lg"
                                   placeholder="Nhập mật khẩu..." required>
                        </div>
                        <button type="submit" class="btn btn-primary btn-lg w-100">
                            Đăng nhập
                        </button>
                    </form>

                    <hr>
                    <p class="text-center mb-0">
                        Chưa có tài khoản? 
                        <a href="register.php" class="fw-bold">Đăng ký ngay</a>
                    </p>


                </div>
            </div>
        </div>
    </div>
</div>

<?php require_once 'includes/footer.php'; ?>
