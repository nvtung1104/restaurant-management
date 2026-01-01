<?php
require_once '../../config/database.php';
require_once '../../config/constants.php';
require_once '../../config/auth.php';
require_once '../../models/Order.php';

requireRole(ROLE_KITCHEN);

if (!isset($_GET['id']) || !isset($_GET['status'])) {
    header('Location: dashboard.php?error=missing_params');
    exit;
}

$item_id = (int)$_GET['id'];
$new_status = $_GET['status'];

// Validate status
$valid_statuses = ['cooking', 'done'];
if (!in_array($new_status, $valid_statuses)) {
    header('Location: dashboard.php?error=invalid_status');
    exit;
}

$orderModel = new Order($conn);

// Cập nhật trạng thái món
if ($orderModel->updateItemStatus($item_id, $new_status)) {
    // Nếu món đã hoàn thành, kiểm tra xem tất cả món trong order đã xong chưa
    if ($new_status == 'done') {
        // Lấy thông tin order_item để biết order_id
        $sql = "SELECT order_id FROM order_items WHERE id = :id";
        $stmt = $conn->prepare($sql);
        $stmt->execute([':id' => $item_id]);
        $item = $stmt->fetch(PDO::FETCH_ASSOC);
        
        if ($item) {
            // Kiểm tra xem tất cả món trong order đã done chưa
            $sql = "SELECT COUNT(*) as total, 
                           SUM(CASE WHEN status = 'done' THEN 1 ELSE 0 END) as done_count
                    FROM order_items 
                    WHERE order_id = :order_id";
            $stmt = $conn->prepare($sql);
            $stmt->execute([':order_id' => $item['order_id']]);
            $result = $stmt->fetch(PDO::FETCH_ASSOC);
            
            // Nếu tất cả món đã done, cập nhật trạng thái order
            if ($result['total'] == $result['done_count']) {
                $orderModel->updateStatus($item['order_id'], 'done');
            }
        }
    }
    
    $msg = $new_status == 'cooking' ? 'started' : 'completed';
    header('Location: dashboard.php?msg=' . $msg);
} else {
    header('Location: dashboard.php?error=update_failed');
}
exit;
