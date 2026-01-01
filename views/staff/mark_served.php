<?php
require_once '../../config/database.php';
require_once '../../config/constants.php';
require_once '../../config/auth.php';

requireRole(ROLE_STAFF);

if ($_SERVER['REQUEST_METHOD'] === 'POST' && isset($_POST['item_id'])) {
    $itemId = $_POST['item_id'];
    $userId = getCurrentUser()['id'];
    
    try {
        // Kiểm tra xem món này có thuộc về nhân viên này không
        $checkSql = "SELECT oi.*, o.staff_id 
                     FROM order_items oi 
                     JOIN orders o ON oi.order_id = o.id 
                     WHERE oi.id = :item_id AND o.staff_id = :staff_id";
        $checkStmt = $conn->prepare($checkSql);
        $checkStmt->execute([
            ':item_id' => $itemId,
            ':staff_id' => $userId
        ]);
        $item = $checkStmt->fetch(PDO::FETCH_ASSOC);
        
        if (!$item) {
            header('Location: my_orders.php?msg=error');
            exit;
        }
        
        // Kiểm tra trạng thái món phải là 'done'
        if ($item['status'] !== 'done') {
            header('Location: my_orders.php?msg=not_ready');
            exit;
        }
        
        // Cập nhật trạng thái món thành 'served'
        $updateSql = "UPDATE order_items SET status = 'served' WHERE id = :item_id";
        $updateStmt = $conn->prepare($updateSql);
        $updateStmt->execute([':item_id' => $itemId]);
        
        header('Location: my_orders.php?msg=served');
        exit;
        
    } catch (PDOException $e) {
        error_log("Error marking item as served: " . $e->getMessage());
        header('Location: my_orders.php?msg=error');
        exit;
    }
} else {
    header('Location: my_orders.php');
    exit;
}
