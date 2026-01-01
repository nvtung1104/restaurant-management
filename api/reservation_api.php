<?php
header('Content-Type: application/json');
require_once '../config/database.php';
require_once '../models/Reservation.php';

$method = $_SERVER['REQUEST_METHOD'];
$reservationModel = new Reservation($conn);

switch ($method) {
    case 'GET':
        // Lấy danh sách đặt bàn
        $status = $_GET['status'] ?? null;
        $reservations = $reservationModel->getAll($status);
        echo json_encode(['success' => true, 'data' => $reservations]);
        break;
        
    case 'POST':
        // Tạo đặt bàn mới
        $data = json_decode(file_get_contents('php://input'), true);
        $result = $reservationModel->create([
            ':customer_name' => $data['customer_name'],
            ':phone' => $data['phone'],
            ':email' => $data['email'] ?? '',
            ':reservation_time' => $data['reservation_time'],
            ':people' => $data['people'],
            ':note' => $data['note'] ?? ''
        ]);
        echo json_encode(['success' => $result]);
        break;
        
    case 'PUT':
        // Cập nhật trạng thái đặt bàn
        $data = json_decode(file_get_contents('php://input'), true);
        $result = $reservationModel->updateStatus($data['id'], $data['status']);
        echo json_encode(['success' => $result]);
        break;
        
    default:
        echo json_encode(['success' => false, 'message' => 'Method not allowed']);
}
?>
