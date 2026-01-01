<?php
class Order {
    private $conn;
    
    public function __construct($db) {
        $this->conn = $db;
    }
    
    // Tạo order mới
    public function create($table_id, $staff_id) {
        $sql = "INSERT INTO orders (table_id, staff_id) VALUES (:table_id, :staff_id)";
        $stmt = $this->conn->prepare($sql);
        $stmt->execute([':table_id' => $table_id, ':staff_id' => $staff_id]);
        return $this->conn->lastInsertId();
    }
    
    // Thêm món vào order
    public function addItem($order_id, $food_id, $quantity, $note = '') {
        // Lấy giá món ăn
        $sql = "SELECT price FROM foods WHERE id = :food_id";
        $stmt = $this->conn->prepare($sql);
        $stmt->execute([':food_id' => $food_id]);
        $food = $stmt->fetch(PDO::FETCH_ASSOC);
        
        if (!$food || !isset($food['price'])) {
            throw new Exception("Không tìm thấy món ăn với ID: " . $food_id);
        }
        
        // Đảm bảo quantity là số
        $quantity = (int)$quantity;
        if ($quantity <= 0) {
            $quantity = 1;
        }
        
        // Lấy giá
        $price = (float)$food['price'];
        $subtotal = $price * $quantity;
        
        // Insert order item với cả price và subtotal
        // Trigger sẽ tự động tính lại subtotal nhưng cần có price
        $sql = "INSERT INTO order_items (order_id, food_id, quantity, price, subtotal, note) 
                VALUES (:order_id, :food_id, :quantity, :price, :subtotal, :note)";
        $stmt = $this->conn->prepare($sql);
        return $stmt->execute([
            ':order_id' => (int)$order_id,
            ':food_id' => (int)$food_id,
            ':quantity' => $quantity,
            ':price' => $price,
            ':subtotal' => $subtotal,
            ':note' => $note
        ]);
    }
    
    // Lấy chi tiết order
    public function getOrderDetails($order_id) {
        $sql = "SELECT oi.*, f.name, f.price 
                FROM order_items oi 
                JOIN foods f ON oi.food_id = f.id 
                WHERE oi.order_id = :order_id";
        $stmt = $this->conn->prepare($sql);
        $stmt->execute([':order_id' => $order_id]);
        return $stmt->fetchAll();
    }
    
    // Lấy order theo bàn
    public function getOrderByTable($table_id) {
        $sql = "SELECT * FROM orders WHERE table_id = :table_id AND status != 'paid' ORDER BY id DESC LIMIT 1";
        $stmt = $this->conn->prepare($sql);
        $stmt->execute([':table_id' => $table_id]);
        return $stmt->fetch();
    }
    
    // Cập nhật trạng thái order
    public function updateStatus($order_id, $status) {
        $sql = "UPDATE orders SET status = :status WHERE id = :id";
        $stmt = $this->conn->prepare($sql);
        return $stmt->execute([':status' => $status, ':id' => $order_id]);
    }
    
    // Lấy món pending cho bếp
    public function getPendingItems() {
        $sql = "SELECT oi.*, f.name, o.table_id, t.table_number 
                FROM order_items oi 
                JOIN foods f ON oi.food_id = f.id 
                JOIN orders o ON oi.order_id = o.id 
                JOIN tables t ON o.table_id = t.id 
                WHERE oi.status = 'pending' 
                ORDER BY oi.id ASC";
        return $this->conn->query($sql)->fetchAll();
    }
    
    // Cập nhật trạng thái món
    public function updateItemStatus($item_id, $status) {
        $sql = "UPDATE order_items SET status = :status WHERE id = :id";
        $stmt = $this->conn->prepare($sql);
        return $stmt->execute([':status' => $status, ':id' => $item_id]);
    }
}
?>
