<?php
header('Content-Type: application/json');
require_once '../config/database.php';
require_once '../models/Order.php';

$method = $_SERVER['REQUEST_METHOD'];
$orderModel = new Order($conn);

switch ($method) {
    case 'GET':
        // Lấy danh sách order
        $table_id = $_GET['table_id'] ?? null;
        if ($table_id) {
            $order = $orderModel->getOrderByTable($table_id);
            echo json_encode(['success' => true, 'data' => $order]);
        } else {
            echo json_encode(['success' => false, 'message' => 'Table ID required']);
        }
        break;
        
    case 'POST':
        // Tạo order mới
        $data = json_decode(file_get_contents('php://input'), true);
        $order_id = $orderModel->create($data['table_id'], $data['staff_id']);
        
        // Thêm items
        foreach ($data['items'] as $item) {
            $orderModel->addItem($order_id, $item['food_id'], $item['quantity'], $item['note'] ?? '');
        }
        
        echo json_encode(['success' => true, 'order_id' => $order_id]);
        break;
        
    case 'PUT':
        // Cập nhật trạng thái order
        $data = json_decode(file_get_contents('php://input'), true);
        $result = $orderModel->updateStatus($data['order_id'], $data['status']);
        echo json_encode(['success' => $result]);
        break;
        
    default:
        echo json_encode(['success' => false, 'message' => 'Method not allowed']);
}
?>
