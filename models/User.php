<?php
require_once __DIR__ . '/../includes/encryption.php';

class User {
    private $conn;
    
    public function __construct($db) {
        $this->conn = $db;
    }
    
    // Kiểm tra username đã tồn tại
    public function usernameExists($username) {
        $sql = "SELECT COUNT(*) FROM users WHERE username = :username";
        $stmt = $this->conn->prepare($sql);
        $stmt->execute([':username' => $username]);
        return $stmt->fetchColumn() > 0;
    }
    
    // Đăng ký quản lý
    public function registerManager($data) {
        // Kiểm tra username đã tồn tại
        if ($this->usernameExists($data['username'])) {
            return false;
        }
        
        try {
            // Mã hóa mật khẩu theo 2 cách
            $hashedPassword = password_hash($data['password'], PASSWORD_DEFAULT); // Cho login
            $encryptedPassword = encryptPassword($data['password']); // Cho xem sau
            
            $sql = "INSERT INTO users (fullname, username, password, encrypted_password, email, phone, role_id, register_key) 
                    VALUES (:fullname, :username, :password, :encrypted_password, :email, :phone, :role_id, :register_key)";
            
            $stmt = $this->conn->prepare($sql);
            $stmt->execute([
                ':fullname' => $data['fullname'],
                ':username' => $data['username'],
                ':password' => $hashedPassword,
                ':encrypted_password' => $encryptedPassword,
                ':email' => $data['email'] ?? null,
                ':phone' => $data['phone'] ?? null,
                ':role_id' => ROLE_MANAGER,
                ':register_key' => $data['register_key']
            ]);
            
            return $stmt->rowCount() > 0;
        } catch (PDOException $e) {
            // Log error nếu cần
            error_log("Register manager error: " . $e->getMessage());
            return false;
        }
    }
    
    // Đăng nhập
    public function login($username, $password) {
        $sql = "SELECT u.*, r.role_name 
                FROM users u 
                JOIN roles r ON u.role_id = r.id 
                WHERE u.username = :username AND u.is_active = 1";
        
        $stmt = $this->conn->prepare($sql);
        $stmt->execute([':username' => $username]);
        $user = $stmt->fetch();
        
        if ($user && password_verify($password, $user['password'])) {
            // Cập nhật last_login
            $this->updateLastLogin($user['id']);
            return $user;
        }
        return false;
    }
    
    // Cập nhật thời gian đăng nhập cuối
    public function updateLastLogin($userId) {
        $sql = "UPDATE users SET last_login = NOW() WHERE id = :id";
        $stmt = $this->conn->prepare($sql);
        return $stmt->execute([':id' => $userId]);
    }
    
    // Tạo tài khoản nhân viên (chỉ quản lý)
    public function createUser($data) {
        // Kiểm tra username đã tồn tại
        if ($this->usernameExists($data['username'])) {
            return false;
        }
        
        try {
            // Mã hóa mật khẩu theo 2 cách
            $hashedPassword = password_hash($data['password'], PASSWORD_DEFAULT); // Cho login
            $encryptedPassword = encryptPassword($data['password']); // Cho xem sau
            
            $sql = "INSERT INTO users (fullname, username, password, encrypted_password, email, phone, role_id) 
                    VALUES (:fullname, :username, :password, :encrypted_password, :email, :phone, :role_id)";
            
            $stmt = $this->conn->prepare($sql);
            return $stmt->execute([
                ':fullname' => $data['fullname'],
                ':username' => $data['username'],
                ':password' => $hashedPassword,
                ':encrypted_password' => $encryptedPassword,
                ':email' => $data['email'] ?? null,
                ':phone' => $data['phone'] ?? null,
                ':role_id' => $data['role_id']
            ]);
        } catch (PDOException $e) {
            error_log("Create user error: " . $e->getMessage());
            return false;
        }
    }
    
    // Lấy danh sách user
    public function getAllUsers() {
        $sql = "SELECT u.*, r.role_name FROM users u JOIN roles r ON u.role_id = r.id ORDER BY u.id DESC";
        $stmt = $this->conn->query($sql);
        return $stmt->fetchAll();
    }
    
    // Xóa user
    public function deleteUser($id) {
        $sql = "DELETE FROM users WHERE id = :id";
        $stmt = $this->conn->prepare($sql);
        return $stmt->execute([':id' => $id]);
    }
    
    // Cập nhật mật khẩu (lưu cả hash và encrypted)
    public function updatePassword($userId, $newPassword) {
        try {
            $hashedPassword = password_hash($newPassword, PASSWORD_DEFAULT);
            $encryptedPassword = encryptPassword($newPassword);
            
            $sql = "UPDATE users SET password = :password, encrypted_password = :encrypted_password WHERE id = :id";
            $stmt = $this->conn->prepare($sql);
            return $stmt->execute([
                ':password' => $hashedPassword,
                ':encrypted_password' => $encryptedPassword,
                ':id' => $userId
            ]);
        } catch (PDOException $e) {
            error_log("Update password error: " . $e->getMessage());
            return false;
        }
    }
    
    // Cập nhật thông tin user
    public function updateUser($userId, $data) {
        try {
            $sql = "UPDATE users SET fullname = :fullname, email = :email, phone = :phone WHERE id = :id";
            $stmt = $this->conn->prepare($sql);
            return $stmt->execute([
                ':fullname' => $data['fullname'],
                ':email' => $data['email'] ?? null,
                ':phone' => $data['phone'] ?? null,
                ':id' => $userId
            ]);
        } catch (PDOException $e) {
            error_log("Update user error: " . $e->getMessage());
            return false;
        }
    }
}
?>
