<?php
class Table {
    private $conn;
    
    public function __construct($db) {
        $this->conn = $db;
    }
    
    // Lấy tất cả bàn
    public function getAllTables() {
        $sql = "SELECT * FROM tables ORDER BY table_number";
        return $this->conn->query($sql)->fetchAll();
    }
    
    // Lấy bàn trống
    public function getAvailableTables() {
        $sql = "SELECT * FROM tables WHERE status = 'available' ORDER BY table_number";
        return $this->conn->query($sql)->fetchAll();
    }
    
    // Cập nhật trạng thái bàn
    public function updateStatus($id, $status) {
        $sql = "UPDATE tables SET status = :status WHERE id = :id";
        $stmt = $this->conn->prepare($sql);
        return $stmt->execute([':status' => $status, ':id' => $id]);
    }
    
    // Lấy thông tin bàn
    public function getTableById($id) {
        $sql = "SELECT * FROM tables WHERE id = :id";
        $stmt = $this->conn->prepare($sql);
        $stmt->execute([':id' => $id]);
        return $stmt->fetch();
    }
}
?>
