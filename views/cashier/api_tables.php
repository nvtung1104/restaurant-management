<?php
header('Content-Type: application/json');
require_once '../../config/database.php';
require_once '../../config/constants.php';
require_once '../../config/auth.php';

requireRole(ROLE_CASHIER);

try {
    $sql = "SELECT o.id as order_id, o.table_id, o.total, o.created_at, o.status,
            t.table_number, t.capacity, u.fullname as staff_name,
            r.customer_name, r.phone, r.people,
            (SELECT COUNT(*) FROM order_items WHERE order_id = o.id) as total_items,
            (SELECT COUNT(*) FROM order_items WHERE order_id = o.id AND status = 'served') as served_items,
            TIMESTAMPDIFF(MINUTE, o.created_at, NOW()) as duration_minutes
            FROM orders o 
            JOIN tables t ON o.table_id = t.id 
            JOIN users u ON o.staff_id = u.id 
            LEFT JOIN reservations r ON o.reservation_id = r.id
            WHERE o.status IN ('pending', 'preparing', 'done')
            ORDER BY t.table_number ASC";
    
    $tables = $conn->query($sql)->fetchAll(PDO::FETCH_ASSOC);
    
    echo json_encode([
        'success' => true,
        'tables' => $tables
    ]);
} catch (Exception $e) {
    echo json_encode([
        'success' => false,
        'message' => $e->getMessage()
    ]);
}
