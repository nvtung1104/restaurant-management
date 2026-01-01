<?php
class Reservation {
    private $conn;
    
    public function __construct($db) {
        $this->conn = $db;
    }
    
    // Tạo đặt bàn mới
    public function create($data) {
        $sql = "INSERT INTO reservations (customer_name, phone, email, reservation_time, people, note) 
                VALUES (:customer_name, :phone, :email, :reservation_time, :people, :note)";
        $stmt = $this->conn->prepare($sql);
        if ($stmt->execute($data)) {
            return $this->conn->lastInsertId();
        }
        return false;
    }
    
    // Lấy danh sách đặt bàn
    public function getAll($status = null) {
        if ($status) {
            $sql = "SELECT * FROM reservations WHERE status = :status ORDER BY reservation_time DESC";
            $stmt = $this->conn->prepare($sql);
            $stmt->execute([':status' => $status]);
            return $stmt->fetchAll();
        }
        $sql = "SELECT * FROM reservations ORDER BY reservation_time DESC";
        return $this->conn->query($sql)->fetchAll();
    }
    
    // Cập nhật trạng thái
    public function updateStatus($id, $status) {
        $sql = "UPDATE reservations SET status = :status WHERE id = :id";
        $stmt = $this->conn->prepare($sql);
        return $stmt->execute([':status' => $status, ':id' => $id]);
    }
}
?>
