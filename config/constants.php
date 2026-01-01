<?php
// Các hằng số chung
define('SITE_NAME', 'Nhà Hàng Ngon');

// Tự động detect BASE_URL
$protocol = isset($_SERVER['HTTPS']) && $_SERVER['HTTPS'] === 'on' ? 'https' : 'http';
$host = $_SERVER['HTTP_HOST'];

// Tính base path từ document root
$docRoot = str_replace('\\', '/', $_SERVER['DOCUMENT_ROOT']);
$projectRoot = str_replace('\\', '/', dirname(__DIR__)); // Thư mục gốc của project (lên 1 cấp từ config/)

// Nếu project nằm trong document root
if (strpos($projectRoot, $docRoot) === 0) {
    $basePath = substr($projectRoot, strlen($docRoot));
    $basePath = str_replace('\\', '/', $basePath);
} else {
    $basePath = '';
}

$baseUrl = $protocol . '://' . $host . $basePath;
define('BASE_URL', $baseUrl);

define('UPLOAD_PATH', __DIR__ . '/../assets/uploads/');
define('UPLOAD_URL', BASE_URL . 'assets/uploads/');

// Key đăng ký cho quản lý
define('MANAGER_REGISTER_KEY', 'ABC123');

// Vai trò
define('ROLE_MANAGER', 1);
define('ROLE_STAFF', 2);
define('ROLE_RECEPTION', 3);
define('ROLE_CASHIER', 4);
define('ROLE_KITCHEN', 5);
?>
