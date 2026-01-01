<?php
class Category {
    private $conn;
    
    public function __construct($db) {
        $this->conn = $db;
    }
    
    // Lấy tất cả danh mục
    public function getAll() {
        $sql = "SELECT * FROM categories WHERE is_active = 1 ORDER BY display_order, id";
        $stmt = $this->conn->query($sql);
        return $stmt->fetchAll(PDO::FETCH_ASSOC);
    }
    
    // Alias cho getAllCategories (để tương thích)
    public function getAllCategories() {
        return $this->getAll();
    }
    
    // Lấy danh mục theo ID
    public function getById($id) {
        $sql = "SELECT * FROM categories WHERE id = ?";
        $stmt = $this->conn->prepare($sql);
        $stmt->execute([$id]);
        return $stmt->fetch(PDO::FETCH_ASSOC);
    }
    
    // Tạo danh mục mới
    public function create($data) {
        $sql = "INSERT INTO categories (name, description, display_order, is_active) 
                VALUES (:name, :description, :display_order, :is_active)";
        $stmt = $this->conn->prepare($sql);
        
        $params = [
            ':name' => $data['name'],
            ':description' => $data['description'] ?? null,
            ':display_order' => $data['display_order'] ?? 0,
            ':is_active' => $data['is_active'] ?? 1
        ];
        
        if ($stmt->execute($params)) {
            return $this->conn->lastInsertId();
        }
        return false;
    }
    
    // Cập nhật danh mục
    public function update($id, $data) {
        $sql = "UPDATE categories 
                SET name = :name, 
                    description = :description, 
                    display_order = :display_order, 
                    is_active = :is_active 
                WHERE id = :id";
        $stmt = $this->conn->prepare($sql);
        
        $params = [
            ':id' => $id,
            ':name' => $data['name'],
            ':description' => $data['description'] ?? null,
            ':display_order' => $data['display_order'] ?? 0,
            ':is_active' => $data['is_active'] ?? 1
        ];
        
        return $stmt->execute($params);
    }
    
    // Xóa danh mục (soft delete)
    public function delete($id) {
        $sql = "UPDATE categories SET is_active = 0 WHERE id = ?";
        $stmt = $this->conn->prepare($sql);
        return $stmt->execute([$id]);
    }
    
    // Xóa vĩnh viễn
    public function hardDelete($id) {
        $sql = "DELETE FROM categories WHERE id = ?";
        $stmt = $this->conn->prepare($sql);
        return $stmt->execute([$id]);
    }
    
    // Lấy danh mục với số lượng món ăn
    public function getAllWithFoodCount() {
        $sql = "SELECT c.*, COUNT(f.id) as food_count 
                FROM categories c 
                LEFT JOIN foods f ON c.id = f.category_id AND f.available = 1
                WHERE c.is_active = 1
                GROUP BY c.id 
                ORDER BY c.display_order, c.id";
        $stmt = $this->conn->query($sql);
        return $stmt->fetchAll(PDO::FETCH_ASSOC);
    }
    
    // Kiểm tra tên danh mục đã tồn tại
    public function nameExists($name, $excludeId = null) {
        if ($excludeId) {
            $sql = "SELECT COUNT(*) FROM categories WHERE name = ? AND id != ?";
            $stmt = $this->conn->prepare($sql);
            $stmt->execute([$name, $excludeId]);
        } else {
            $sql = "SELECT COUNT(*) FROM categories WHERE name = ?";
            $stmt = $this->conn->prepare($sql);
            $stmt->execute([$name]);
        }
        return $stmt->fetchColumn() > 0;
    }
}
?>
