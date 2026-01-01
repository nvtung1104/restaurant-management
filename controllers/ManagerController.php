<?php
require_once __DIR__ . '/../config/database.php';
require_once __DIR__ . '/../models/Food.php';
require_once __DIR__ . '/../models/User.php';
require_once __DIR__ . '/../models/Table.php';

class ManagerController {
    private $conn;
    private $foodModel;
    private $userModel;
    private $tableModel;
    
    public function __construct($db) {
        $this->conn = $db;
        $this->foodModel = new Food($db);
        $this->userModel = new User($db);
        $this->tableModel = new Table($db);
    }
    
    // Lấy tất cả món ăn
    public function getAllFoods() {
        return $this->foodModel->getAllFoods();
    }
    
    // Thêm món ăn
    public function addFood($data) {
        return $this->foodModel->addFood($data);
    }
    
    // Cập nhật món ăn
    public function updateFood($id, $data) {
        return $this->foodModel->updateFood($id, $data);
    }
    
    // Xóa món ăn
    public function deleteFood($id) {
        return $this->foodModel->deleteFood($id);
    }
    
    // Lấy tất cả nhân viên
    public function getAllUsers() {
        return $this->userModel->getAllUsers();
    }
    
    // Thêm nhân viên
    public function addUser($data) {
        return $this->userModel->createUser($data);
    }
    
    // Xóa nhân viên
    public function deleteUser($id) {
        return $this->userModel->deleteUser($id);
    }
    
    // Lấy doanh thu
    public function getRevenue($startDate = null, $endDate = null) {
        $sql = "SELECT DATE(payment_time) as date, 
                       SUM(total_amount) as revenue,
                       COUNT(*) as orders
                FROM payments";
        
        if ($startDate && $endDate) {
            $sql .= " WHERE DATE(payment_time) BETWEEN :start_date AND :end_date";
        }
        
        $sql .= " GROUP BY DATE(payment_time) ORDER BY date DESC";
        
        $stmt = $this->conn->prepare($sql);
        
        if ($startDate && $endDate) {
            $stmt->bindParam(':start_date', $startDate);
            $stmt->bindParam(':end_date', $endDate);
        }
        
        $stmt->execute();
        return $stmt->fetchAll(PDO::FETCH_ASSOC);
    }
}
?>
