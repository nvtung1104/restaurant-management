<?php
class Payment {
    private $conn;
    
    public function __construct($db) {
        $this->conn = $db;
    }
    
    // Tạo thanh toán
    public function create($order_id, $cashier_id, $total_amount, $payment_method, $amount_paid = null) {
        // Nếu không có amount_paid, mặc định bằng total_amount (thanh toán đủ)
        if ($amount_paid === null) {
            $amount_paid = $total_amount;
        }
        
        // Tính tiền thừa
        $change_amount = max(0, $amount_paid - $total_amount);
        
        $sql = "INSERT INTO payments (order_id, cashier_id, total_amount, payment_method, amount_paid, change_amount) 
                VALUES (:order_id, :cashier_id, :total_amount, :payment_method, :amount_paid, :change_amount)";
        $stmt = $this->conn->prepare($sql);
        return $stmt->execute([
            ':order_id' => $order_id,
            ':cashier_id' => $cashier_id,
            ':total_amount' => $total_amount,
            ':payment_method' => $payment_method,
            ':amount_paid' => $amount_paid,
            ':change_amount' => $change_amount
        ]);
    }
    
    // Tính tổng tiền order
    public function calculateTotal($order_id) {
        $sql = "SELECT SUM(oi.quantity * f.price) as total 
                FROM order_items oi 
                JOIN foods f ON oi.food_id = f.id 
                WHERE oi.order_id = :order_id";
        $stmt = $this->conn->prepare($sql);
        $stmt->execute([':order_id' => $order_id]);
        $result = $stmt->fetch();
        return $result['total'] ?? 0;
    }
}
?>
