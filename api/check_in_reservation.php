<?php
/**
 * Check-in Reservation
 * Xác nhận khách đến và chuyển bàn sang trạng thái đang dùng
 */

require_once __DIR__ . '/../config/database.php';
require_once __DIR__ . '/../config/auth.php';
require_once __DIR__ . '/../config/constants.php';

// Chỉ cho phép lễ tân
requireRole(ROLE_RECEPTION);

header('Content-Type: application/json');

if ($_SERVER['REQUEST_METHOD'] !== 'POST') {
    echo json_encode(['success' => false, 'message' => 'Invalid request method']);
    exit;
}

$reservation_id = (int)($_POST['reservation_id'] ?? 0);

if (!$reservation_id) {
    echo json_encode(['success' => false, 'message' => 'ID không hợp lệ']);
    exit;
}

try {
    // Lấy thông tin đặt bàn
    $stmt = $conn->prepare("SELECT * FROM reservations WHERE id = ? AND status = 'confirmed'");
    $stmt->execute([$reservation_id]);
    $reservation = $stmt->fetch(PDO::FETCH_ASSOC);
    
    if (!$reservation) {
        echo json_encode(['success' => false, 'message' => 'Không tìm thấy đặt bàn hoặc đã được xử lý']);
        exit;
    }
    
    if (!$reservation['table_id']) {
        echo json_encode(['success' => false, 'message' => 'Đặt bàn chưa được gán bàn']);
        exit;
    }
    
    // Bắt đầu transaction
    $conn->beginTransaction();
    
    // Cập nhật trạng thái đặt bàn thành checked_in và lưu thời gian check-in
    $stmt = $conn->prepare("UPDATE reservations SET status = 'checked_in', checked_in_at = NOW() WHERE id = ?");
    $stmt->execute([$reservation_id]);
    
    // Cập nhật trạng thái bàn thành using (đang dùng)
    $stmt = $conn->prepare("UPDATE tables SET status = 'using' WHERE id = ?");
    $stmt->execute([$reservation['table_id']]);
    
    // Commit transaction
    $conn->commit();
    
    echo json_encode([
        'success' => true,
        'message' => 'Đã xác nhận khách đến. Bàn chuyển sang trạng thái đang dùng.'
    ]);
    
} catch (PDOException $e) {
    // Rollback nếu có lỗi
    if ($conn->inTransaction()) {
        $conn->rollBack();
    }
    
    echo json_encode([
        'success' => false,
        'message' => 'Lỗi: ' . $e->getMessage()
    ]);
}
?>
