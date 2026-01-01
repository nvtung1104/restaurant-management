<?php
header('Content-Type: application/json');
require_once '../config/database.php';
require_once '../models/Payment.php';
require_once '../models/Order.php';

$method = $_SERVER['REQUEST_METHOD'];
$paymentModel = new Payment($conn);
$orderModel = new Order($conn);

switch ($method) {
    case 'POST':
        // Xử lý thanh toán
        $data = json_decode(file_get_contents('php://input'), true);
        
        $total = $paymentModel->calculateTotal($data['order_id']);
        $result = $paymentModel->create(
            $data['order_id'],
            $data['cashier_id'],
            $total,
            $data['payment_method']
        );
        
        if ($result) {
            // Cập nhật trạng thái order
            $orderModel->updateStatus($data['order_id'], 'paid');
            echo json_encode(['success' => true, 'total' => $total]);
        } else {
            echo json_encode(['success' => false, 'message' => 'Payment failed']);
        }
        break;
        
    case 'GET':
        // Tính tổng tiền order
        $order_id = $_GET['order_id'] ?? 0;
        $total = $paymentModel->calculateTotal($order_id);
        echo json_encode(['success' => true, 'total' => $total]);
        break;
        
    default:
        echo json_encode(['success' => false, 'message' => 'Method not allowed']);
}
?>
