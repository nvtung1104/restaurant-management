<?php
require_once __DIR__ . '/../config/database.php';
require_once __DIR__ . '/../config/constants.php';
require_once __DIR__ . '/../models/User.php';

class AuthController {
    private $conn;
    private $userModel;
    
    public function __construct($db) {
        $this->conn = $db;
        $this->userModel = new User($db);
    }
    
    // Xử lý đăng nhập
    public function login($username, $password, $role_id) {
        $user = $this->userModel->login($username, $password);
        
        if ($user && $user['role_id'] == $role_id) {
            $_SESSION['user_id'] = $user['id'];
            $_SESSION['username'] = $user['username'];
            $_SESSION['fullname'] = $user['fullname'];
            $_SESSION['role_id'] = $user['role_id'];
            $_SESSION['role_name'] = $user['role_name'];
            
            return [
                'success' => true,
                'redirect' => $this->getDashboardUrl($user['role_id'])
            ];
        }
        
        return [
            'success' => false,
            'message' => 'Tên đăng nhập, mật khẩu hoặc vai trò không đúng!'
        ];
    }
    
    // Xử lý đăng ký quản lý
    public function registerManager($data) {
        if ($data['register_key'] !== MANAGER_REGISTER_KEY) {
            return [
                'success' => false,
                'message' => 'Khóa đăng ký không đúng!'
            ];
        }
        
        if ($this->userModel->registerManager($data)) {
            return [
                'success' => true,
                'message' => 'Đăng ký thành công! Bạn có thể đăng nhập ngay.'
            ];
        }
        
        return [
            'success' => false,
            'message' => 'Đăng ký thất bại! Tên đăng nhập có thể đã tồn tại.'
        ];
    }
    
    // Đăng xuất
    public function logout() {
        session_destroy();
        header('Location: ' . BASE_URL . 'login.php');
        exit;
    }
    
    // Lấy URL dashboard theo role
    private function getDashboardUrl($role_id) {
        switch ($role_id) {
            case ROLE_MANAGER:
                return 'views/manager/dashboard.php';
            case ROLE_STAFF:
                return 'views/staff/dashboard.php';
            case ROLE_RECEPTION:
                return 'views/reception/dashboard.php';
            case ROLE_CASHIER:
                return 'views/cashier/dashboard.php';
            case ROLE_KITCHEN:
                return 'views/kitchen/dashboard.php';
            default:
                return 'index.php';
        }
    }
}
?>
