<?php
require_once __DIR__ . '/../config/database.php';
require_once __DIR__ . '/../models/Order.php';

class KitchenController {
    private $conn;
    private $orderModel;
    
    public function __construct($db) {
        $this->conn = $db;
        $this->orderModel = new Order($db);
    }
    
    // Lấy món pending
    public function getPendingItems() {
        return $this->orderModel->getPendingItems();
    }
    
    // Cập nhật trạng thái món
    public function updateItemStatus($item_id, $status) {
        return $this->orderModel->updateItemStatus($item_id, $status);
    }
    
    // Lấy món đang nấu
    public function getCookingItems() {
        $sql = "SELECT oi.*, f.name, o.table_id, t.table_number 
                FROM order_items oi 
                JOIN foods f ON oi.food_id = f.id 
                JOIN orders o ON oi.order_id = o.id 
                JOIN tables t ON o.table_id = t.id 
                WHERE oi.status = 'cooking' 
                ORDER BY oi.id ASC";
        return $this->conn->query($sql)->fetchAll(PDO::FETCH_ASSOC);
    }
}
?>
