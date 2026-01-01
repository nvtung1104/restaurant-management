<?php
require_once __DIR__ . '/../config/database.php';
require_once __DIR__ . '/../models/Table.php';
require_once __DIR__ . '/../models/Order.php';
require_once __DIR__ . '/../models/Food.php';

class StaffController {
    private $conn;
    private $tableModel;
    private $orderModel;
    private $foodModel;
    
    public function __construct($db) {
        $this->conn = $db;
        $this->tableModel = new Table($db);
        $this->orderModel = new Order($db);
        $this->foodModel = new Food($db);
    }
    
    // Lấy tất cả bàn
    public function getAllTables() {
        return $this->tableModel->getAllTables();
    }
    
    // Lấy món ăn
    public function getAllFoods() {
        return $this->foodModel->getAllFoods();
    }
    
    // Tạo order mới
    public function createOrder($table_id, $staff_id, $items) {
        // Kiểm tra xem bàn đã có order chưa
        $existingOrder = $this->orderModel->getOrderByTable($table_id);
        
        if (!$existingOrder) {
            // Tạo order mới
            $order_id = $this->orderModel->create($table_id, $staff_id);
            // Cập nhật trạng thái bàn
            $this->tableModel->updateStatus($table_id, 'using');
        } else {
            $order_id = $existingOrder['id'];
        }
        
        // Thêm món vào order
        foreach ($items as $food_id => $item) {
            if ($item['quantity'] > 0) {
                $this->orderModel->addItem(
                    $order_id, 
                    $food_id, 
                    $item['quantity'], 
                    $item['note'] ?? ''
                );
            }
        }
        
        return ['success' => true, 'order_id' => $order_id];
    }
}
?>
