<?php
require_once __DIR__ . '/../config/database.php';
require_once __DIR__ . '/../models/Order.php';
require_once __DIR__ . '/../models/Payment.php';
require_once __DIR__ . '/../models/Table.php';

class CashierController {
    private $conn;
    private $orderModel;
    private $paymentModel;
    private $tableModel;
    
    public function __construct($db) {
        $this->conn = $db;
        $this->orderModel = new Order($db);
        $this->paymentModel = new Payment($db);
        $this->tableModel = new Table($db);
    }
    
    // Lấy các order cần thanh toán
    public function getPendingOrders() {
        $sql = "SELECT o.*, t.table_number, u.fullname as staff_name 
                FROM orders o 
                JOIN tables t ON o.table_id = t.id 
                JOIN users u ON o.staff_id = u.id 
                WHERE o.status = 'done' 
                ORDER BY o.id DESC";
        return $this->conn->query($sql)->fetchAll(PDO::FETCH_ASSOC);
    }
    
    // Lấy chi tiết order
    public function getOrderDetails($order_id) {
        return $this->orderModel->getOrderDetails($order_id);
    }
    
    // Tính tổng tiền
    public function calculateTotal($order_id) {
        return $this->paymentModel->calculateTotal($order_id);
    }
    
    // Xử lý thanh toán
    public function processPayment($order_id, $cashier_id, $payment_method) {
        $total = $this->calculateTotal($order_id);
        
        // Tạo thanh toán
        $this->paymentModel->create($order_id, $cashier_id, $total, $payment_method);
        
        // Cập nhật trạng thái order
        $this->orderModel->updateStatus($order_id, 'paid');
        
        // Lấy thông tin order để cập nhật bàn
        $order = $this->conn->query("SELECT table_id FROM orders WHERE id = $order_id")->fetch();
        
        // Cập nhật trạng thái bàn
        $this->tableModel->updateStatus($order['table_id'], 'available');
        
        return ['success' => true, 'total' => $total];
    }
}
?>
