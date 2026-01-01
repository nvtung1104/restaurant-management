<?php
header('Content-Type: application/json');
require_once '../../config/database.php';
require_once '../../config/constants.php';
require_once '../../config/auth.php';
require_once '../../models/Order.php';
require_once '../../models/Payment.php';
require_once '../../models/Table.php';

requireRole(ROLE_CASHIER);
$user = getCurrentUser();

try {
    $order_id = $_POST['order_id'] ?? 0;
    $payment_method = $_POST['payment_method'] ?? 'cash';
    
    if (!$order_id) {
        throw new Exception('Order ID không hợp lệ');
    }
    
    // Lấy thông tin order
    $stmt = $conn->prepare("SELECT * FROM orders WHERE id = ?");
    $stmt->execute([$order_id]);
    $order = $stmt->fetch();
    
    if (!$order) {
        throw new Exception('Không tìm thấy order');
    }
    
    // Tạo thanh toán
    $paymentModel = new Payment($conn);
    $paymentModel->create($order_id, $user['id'], $order['total'], $payment_method);
    
    // Cập nhật trạng thái order
    $orderModel = new Order($conn);
    $orderModel->updateStatus($order_id, 'paid');
    
    // Cập nhật trạng thái bàn
    $tableModel = new Table($conn);
    $tableModel->updateStatus($order['table_id'], 'available');
    
    echo json_encode([
        'success' => true,
        'message' => 'Thanh toán thành công'
    ]);
    
} catch (Exception $e) {
    echo json_encode([
        'success' => false,
        'message' => $e->getMessage()
    ]);
}
