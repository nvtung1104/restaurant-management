<?php
require_once '../../config/database.php';
require_once '../../config/constants.php';
require_once '../../config/auth.php';

requireRole(ROLE_RECEPTION);

$reservation_id = (int)($_GET['id'] ?? 0);

if (!$reservation_id) {
    header('Location: reserved_tables.php?error=invalid_id');
    exit;
}

try {
    // Lấy thông tin đặt bàn
    $stmt = $conn->prepare("SELECT * FROM reservations WHERE id = ? AND status = 'confirmed'");
    $stmt->execute([$reservation_id]);
    $reservation = $stmt->fetch(PDO::FETCH_ASSOC);
    
    if (!$reservation) {
        header('Location: reserved_tables.php?error=not_found');
        exit;
    }
    
    // Cập nhật trạng thái đặt bàn thành completed
    $updateReservation = $conn->prepare("UPDATE reservations SET status = 'completed' WHERE id = ?");
    $updateReservation->execute([$reservation_id]);
    
    // Cập nhật trạng thái bàn thành using
    if ($reservation['table_id']) {
        $updateTable = $conn->prepare("UPDATE tables SET status = 'using' WHERE id = ?");
        $updateTable->execute([$reservation['table_id']]);
    }
    
    header('Location: reserved_tables.php?success=checked_in');
    exit;
    
} catch (PDOException $e) {
    header('Location: reserved_tables.php?error=check_in_failed');
    exit;
}
?>
