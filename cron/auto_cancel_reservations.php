<?php
/**
 * Auto Cancel Reservations
 * Tự động hủy các đặt bàn quá giờ 1 tiếng
 * Chạy file này định kỳ hoặc gọi qua AJAX
 */

require_once __DIR__ . '/../config/database.php';

try {
    // Tìm các đặt bàn đã xác nhận nhưng quá giờ hơn 1 tiếng
    $sql = "SELECT r.id, r.table_id, r.customer_name, r.reservation_time
            FROM reservations r
            WHERE r.status = 'confirmed'
            AND r.reservation_time < DATE_SUB(NOW(), INTERVAL 1 HOUR)";
    
    $stmt = $conn->query($sql);
    $expiredReservations = $stmt->fetchAll(PDO::FETCH_ASSOC);
    
    $canceledCount = 0;
    
    foreach ($expiredReservations as $reservation) {
        // Cập nhật trạng thái đặt bàn thành cancelled với thời gian và lý do
        $updateReservation = $conn->prepare("UPDATE reservations SET status = 'cancelled', cancelled_at = NOW(), cancel_reason = 'Tự động hủy - Khách không đến quá 1 tiếng' WHERE id = ?");
        $updateReservation->execute([$reservation['id']]);
        
        // Cập nhật trạng thái bàn về available
        if ($reservation['table_id']) {
            $updateTable = $conn->prepare("UPDATE tables SET status = 'available' WHERE id = ?");
            $updateTable->execute([$reservation['table_id']]);
        }
        
        $canceledCount++;
    }
    
    // Trả về JSON nếu gọi qua AJAX
    if (isset($_GET['ajax'])) {
        header('Content-Type: application/json');
        echo json_encode([
            'success' => true,
            'canceled' => $canceledCount,
            'message' => "Đã tự động hủy $canceledCount đặt bàn quá giờ"
        ]);
    } else {
        echo "Đã tự động hủy $canceledCount đặt bàn quá giờ\n";
    }
    
} catch (PDOException $e) {
    if (isset($_GET['ajax'])) {
        header('Content-Type: application/json');
        echo json_encode([
            'success' => false,
            'message' => $e->getMessage()
        ]);
    } else {
        echo "Lỗi: " . $e->getMessage() . "\n";
    }
}
?>
