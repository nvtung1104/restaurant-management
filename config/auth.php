<?php
if (session_status() === PHP_SESSION_NONE) {
    session_start();
}

// Load constants nếu chưa có
if (!defined('BASE_URL')) {
    require_once __DIR__ . '/constants.php';
}

// Kiểm tra đăng nhập
function isLoggedIn() {
    return isset($_SESSION['user_id']);
}

// Lấy thông tin user hiện tại
function getCurrentUser() {
    if (!isLoggedIn()) return null;
    return [
        'id' => $_SESSION['user_id'],
        'username' => $_SESSION['username'],
        'fullname' => $_SESSION['fullname'],
        'role_id' => $_SESSION['role_id'],
        'role_name' => $_SESSION['role_name']
    ];
}

// Kiểm tra quyền
function hasRole($role_id) {
    return isLoggedIn() && $_SESSION['role_id'] == $role_id;
}

// Yêu cầu đăng nhập
function requireLogin() {
    if (!isLoggedIn()) {
        header('Location: ' . BASE_URL . 'login.php');
        exit;
    }
}

// Yêu cầu quyền cụ thể
function requireRole($role_id) {
    requireLogin();
    if (!hasRole($role_id)) {
        die('Bạn không có quyền truy cập trang này!');
    }
}

// Đăng xuất
function logout() {
    // Xóa tất cả session variables
    $_SESSION = array();
    
    // Xóa session cookie
    if (isset($_COOKIE[session_name()])) {
        setcookie(session_name(), '', time()-3600, '/');
    }
    
    // Hủy session
    session_destroy();
    
    // Tính toán đường dẫn về login
    $protocol = isset($_SERVER['HTTPS']) && $_SERVER['HTTPS'] === 'on' ? 'https' : 'http';
    $host = $_SERVER['HTTP_HOST'];
    
    // Lấy base path từ document root
    $docRoot = str_replace('\\', '/', $_SERVER['DOCUMENT_ROOT']);
    $scriptPath = str_replace('\\', '/', dirname(dirname(__FILE__))); // Thư mục gốc của project
    
    $basePath = '';
    if (strpos($scriptPath, $docRoot) === 0) {
        $basePath = substr($scriptPath, strlen($docRoot));
    }
    
    $loginUrl = $protocol . '://' . $host . $basePath . '/login.php';
    
    header('Location: ' . $loginUrl);
    exit;
}
?>
