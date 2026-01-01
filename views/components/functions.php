<?php
// Hàm tiện ích

// Helper function để lấy base URL
if (!function_exists('getBaseUrl')) {
    function getBaseUrl() {
        $protocol = isset($_SERVER['HTTPS']) && $_SERVER['HTTPS'] === 'on' ? 'https' : 'http';
        $host = $_SERVER['HTTP_HOST'];
        $docRoot = str_replace('\\', '/', rtrim($_SERVER['DOCUMENT_ROOT'], '/'));
        $scriptFile = str_replace('\\', '/', $_SERVER['SCRIPT_FILENAME']);
        
        if (strpos($scriptFile, $docRoot) === 0) {
            $relativePath = substr($scriptFile, strlen($docRoot));
            $pathParts = explode('/', trim($relativePath, '/'));
            
            if (!empty($pathParts)) {
                $basePath = '/' . $pathParts[0];
                return $protocol . '://' . $host . $basePath;
            }
        }
        
        return $protocol . '://' . $host;
    }
}

// Helper function để tạo URL
if (!function_exists('url')) {
    function url($path = '') {
        $baseUrl = getBaseUrl();
        $path = ltrim($path, '/');
        
        if ($path === '') {
            return rtrim($baseUrl, '/');
        }
        
        return rtrim($baseUrl, '/') . '/' . $path;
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

// Lấy user từ database (khác với getCurrentUser() trong auth.php)
function getUserFromDatabase($conn, $user_id) {
    $sql = "SELECT u.*, r.role_name 
            FROM users u 
            JOIN roles r ON u.role_id = r.id 
            WHERE u.id = :user_id";
    $stmt = $conn->prepare($sql);
    $stmt->bindParam(':user_id', $user_id);
    $stmt->execute();
    
    return $stmt->fetch(PDO::FETCH_ASSOC);
}
?>
