<?php
class Food {
    private $conn;
    
    public function __construct($db) {
        $this->conn = $db;
    }
    
    // Lấy tất cả món ăn
    public function getAllFoods() {
        $sql = "SELECT f.*, c.name as category_name 
                FROM foods f 
                LEFT JOIN categories c ON f.category_id = c.id 
                WHERE f.available = 1 
                ORDER BY f.category_id, f.name";
        return $this->conn->query($sql)->fetchAll(PDO::FETCH_ASSOC);
    }
    
    // Lấy món theo danh mục
    public function getFoodsByCategory($category_id) {
        $sql = "SELECT * FROM foods WHERE category_id = :cat_id AND available = 1";
        $stmt = $this->conn->prepare($sql);
        $stmt->execute([':cat_id' => $category_id]);
        return $stmt->fetchAll(PDO::FETCH_ASSOC);
    }
    
    // Lấy món theo ID
    public function getFoodById($id) {
        $sql = "SELECT * FROM foods WHERE id = :id";
        $stmt = $this->conn->prepare($sql);
        $stmt->execute([':id' => $id]);
        return $stmt->fetch(PDO::FETCH_ASSOC);
    }
    
    // Thêm món mới
    public function addFood($data) {
        $sql = "INSERT INTO foods (category_id, name, price, description, image) 
                VALUES (:category_id, :name, :price, :description, :image)";
        $stmt = $this->conn->prepare($sql);
        return $stmt->execute($data);
    }
    
    // Cập nhật món
    public function updateFood($id, $data) {
        $sql = "UPDATE foods SET 
                category_id = :category_id, 
                name = :name, 
                price = :price, 
                description = :description, 
                image = :image 
                WHERE id = :id";
        $data[':id'] = $id;
        $stmt = $this->conn->prepare($sql);
        return $stmt->execute($data);
    }
    
    // Xóa món (soft delete)
    public function deleteFood($id) {
        $sql = "UPDATE foods SET available = 0 WHERE id = :id";
        $stmt = $this->conn->prepare($sql);
        return $stmt->execute([':id' => $id]);
    }
}
?>
