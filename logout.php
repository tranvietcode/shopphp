<?php
// logout.php - Xử lý đăng xuất
require_once 'includes/auth.php';

// Hủy toàn bộ session
session_destroy();

// Bắt đầu session mới để có thể set flash message
session_start();
$_SESSION['success'] = 'Bạn đã đăng xuất thành công.';

header('Location: ' . SITE_URL . '/login.php');

// Không thể dùng SITE_URL sau session_destroy, dùng đường dẫn tương đối
header('Location: login.php');
exit;
