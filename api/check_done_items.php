<?php
header('Content-Type: application/json');
require_once '../config/database.php';
require_once '../config/constants.php';
require_once '../config/auth.php';

// Kiểm tra đăng nhập
if (!isset($_SESSION['user_id'])) {
    echo json_encode(['success' => false, 'message' => 'Unauthorized']);
    exit;
}

$userId = $_SESSION['user_id'];
$userRole = $_SESSION['role_id'];

// Chỉ nhân viên mới được dùng API này
if ($userRole != ROLE_STAFF) {
    echo json_encode(['success' => false, 'message' => 'Access denied']);
    exit;
}

try {
    // Đếm số món đã xong chưa phục vụ của nhân viên này
    $sql = "SELECT COUNT(*) as done_count
            FROM order_items oi 
            JOIN orders o ON oi.order_id = o.id 
            WHERE o.staff_id = :staff_id 
            AND oi.status = 'done'
            AND o.status != 'paid'";
    
    $stmt = $conn->prepare($sql);
    $stmt->execute([':staff_id' => $userId]);
    $result = $stmt->fetch(PDO::FETCH_ASSOC);
    
    // Lấy danh sách món mới xong (trong 5 phút gần đây)
    $sql = "SELECT oi.id, f.name as food_name, t.table_number, oi.updated_at
            FROM order_items oi 
            JOIN foods f ON oi.food_id = f.id 
            JOIN orders o ON oi.order_id = o.id 
            JOIN tables t ON o.table_id = t.id 
            WHERE o.staff_id = :staff_id 
            AND oi.status = 'done'
            AND o.status != 'paid'
            AND oi.updated_at >= DATE_SUB(NOW(), INTERVAL 5 MINUTE)
            ORDER BY oi.updated_at DESC";
    
    $stmt = $conn->prepare($sql);
    $stmt->execute([':staff_id' => $userId]);
    $newItems = $stmt->fetchAll(PDO::FETCH_ASSOC);
    
    echo json_encode([
        'success' => true,
        'done_count' => $result['done_count'],
        'new_items' => $newItems
    ]);
    
} catch (PDOException $e) {
    error_log("Error checking done items: " . $e->getMessage());
    echo json_encode([
        'success' => false,
        'message' => 'Database error'
    ]);
}
