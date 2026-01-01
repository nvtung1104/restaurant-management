<?php
header('Content-Type: application/json');
require_once '../config/database.php';

$method = $_SERVER['REQUEST_METHOD'];

if ($method !== 'POST') {
    echo json_encode(['success' => false, 'message' => 'Method not allowed']);
    exit;
}

$input = json_decode(file_get_contents('php://input'), true);
$phone = $input['phone'] ?? '';
$email = $input['email'] ?? '';

if (empty($phone) && empty($email)) {
    echo json_encode(['success' => false, 'message' => 'Vui lòng nhập số điện thoại hoặc email']);
    exit;
}

try {
    $conditions = [];
    $params = [];
    
    if (!empty($phone)) {
        $conditions[] = "phone = :phone";
        $params[':phone'] = $phone;
    }
    
    if (!empty($email)) {
        $conditions[] = "email = :email";
        $params[':email'] = $email;
    }
    
    $whereClause = implode(' OR ', $conditions);
    $sql = "SELECT * FROM reservations WHERE $whereClause ORDER BY reservation_time DESC";
    
    $stmt = $conn->prepare($sql);
    $stmt->execute($params);
    $reservations = $stmt->fetchAll(PDO::FETCH_ASSOC);
    
    if (count($reservations) > 0) {
        echo json_encode([
            'success' => true,
            'reservations' => $reservations
        ]);
    } else {
        echo json_encode([
            'success' => false,
            'message' => 'Không tìm thấy đặt bàn nào'
        ]);
    }
} catch (Exception $e) {
    echo json_encode([
        'success' => false,
        'message' => 'Có lỗi xảy ra: ' . $e->getMessage()
    ]);
}
?>
