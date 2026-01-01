<?php
// Hàm tiện ích

// Helper function để lấy base URL
if (!function_exists('getBaseUrl')) {
    function getBaseUrl() {
        // Tự động detect protocol và host
        $protocol = (!empty($_SERVER['HTTPS']) && $_SERVER['HTTPS'] !== 'off') || 
                    (!empty($_SERVER['HTTP_X_FORWARDED_PROTO']) && $_SERVER['HTTP_X_FORWARDED_PROTO'] === 'https') ? 
                    'https' : 'http';
        $host = $_SERVER['HTTP_HOST'];
        
        // Lấy đường dẫn đến thư mục root
        $scriptName = $_SERVER['SCRIPT_NAME'];
        $scriptDir = dirname($scriptName);
        
        // Nếu script ở root hoặc trong thư mục con
        $basePath = ($scriptDir === '/' || $scriptDir === '\\') ? '' : $scriptDir;
        
        return $protocol . '://' . $host . $basePath;
    }
}

// Helper function để tạo URL
if (!function_exists('url')) {
    function url($path = '') {
        $baseUrl = getBaseUrl();
        $path = ltrim($path, '/');
        
        if ($path === '') {
            return $baseUrl;
        }
        
        return $baseUrl . '/' . $path;
    }
}

// Helper function để lấy đường dẫn tuyệt đối từ root project
if (!function_exists('basePath')) {
    function basePath($path = '') {
        $root = dirname(__DIR__); // Lên 1 cấp từ includes/
        return $root . ($path ? '/' . ltrim($path, '/') : '');
    }
}

// Helper function để tạo URL cho assets
if (!function_exists('asset')) {
    function asset($path) {
        return url('assets/' . ltrim($path, '/'));
    }
}

// Helper function để tạo URL cho views
if (!function_exists('view')) {
    function view($path) {
        return url('views/' . ltrim($path, '/'));
    }
}

// Format số tiền
function formatMoney($amount) {
    return number_format($amount, 0, ',', '.') . ' đ';
}

// Format ngày giờ
function formatDateTime($datetime) {
    return date('d/m/Y H:i', strtotime($datetime));
}

// Format ngày
function formatDate($date) {
    return date('d/m/Y', strtotime($date));
}

// Lấy menu items
function getMenuItems($conn, $category = null, $limit = null) {
    $sql = "SELECT f.*, c.name as category_name 
            FROM foods f 
            JOIN categories c ON f.category_id = c.id 
            WHERE f.available = 1";
    
    if ($category) {
        $sql .= " AND c.name = :category";
    }
    
    $sql .= " ORDER BY f.created_at DESC";
    
    if ($limit) {
        $sql .= " LIMIT " . (int)$limit;
    }
    
    $stmt = $conn->prepare($sql);
    
    if ($category) {
        $stmt->bindParam(':category', $category);
    }
    
    $stmt->execute();
    return $stmt->fetchAll(PDO::FETCH_ASSOC);
}

// Lấy danh sách bàn
function getTables($conn) {
    $sql = "SELECT * FROM tables ORDER BY table_number";
    $result = $conn->query($sql);
    return $result->fetchAll(PDO::FETCH_ASSOC);
}

// Đếm số lượng món theo category
function countMenuItemsByCategory($conn) {
    $sql = "SELECT c.name as category, COUNT(*) as count 
            FROM foods f 
            JOIN categories c ON f.category_id = c.id 
            WHERE f.available = 1 
            GROUP BY c.name";
    $result = $conn->query($sql);
    return $result->fetchAll(PDO::FETCH_ASSOC);
}
?>
