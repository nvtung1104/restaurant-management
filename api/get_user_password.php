<?php
header('Content-Type: application/json');
require_once '../config/database.php';
require_once '../config/constants.php';
require_once '../config/auth.php';
require_once '../includes/encryption.php';

// Kiểm tra đăng nhập và role
if (!isset($_SESSION['user_id']) || $_SESSION['role_id'] != ROLE_MANAGER) {
    echo json_encode(['success' => false, 'message' => 'Unauthorized']);
    exit;
}

$currentUserId = $_SESSION['user_id'];
$requestedUserId = (int)($_GET['user_id'] ?? 0);

if (!$requestedUserId) {
    echo json_encode(['success' => false, 'message' => 'Invalid user ID']);
    exit;
}

try {
    // Lấy thông tin user được yêu cầu
    $stmt = $conn->prepare("SELECT id, username, role_name, encrypted_password FROM users WHERE id = ?");
    $stmt->execute([$requestedUserId]);
    $requestedUser = $stmt->fetch(PDO::FETCH_ASSOC);
    
    if (!$requestedUser) {
        echo json_encode(['success' => false, 'message' => 'User not found']);
        exit;
    }
    
    // Kiểm tra quyền xem mật khẩu
    if ($requestedUserId == $currentUserId) {
        // Được xem mật khẩu của chính mình
        $allowed = true;
    } elseif ($requestedUser['role_name'] == 'manager') {
        // Không được xem mật khẩu của admin khác
        echo json_encode(['success' => false, 'message' => 'Không có quyền xem mật khẩu của quản lý khác']);
        exit;
    } else {
        // Được xem mật khẩu của nhân viên
        $allowed = true;
    }
    
    if ($allowed) {
        // Giải mã mật khẩu
        if ($requestedUser['encrypted_password']) {
            $plainPassword = decryptPassword($requestedUser['encrypted_password']);
            
            if ($plainPassword) {
                echo json_encode([
                    'success' => true,
                    'password' => $plainPassword
                ]);
            } else {
                echo json_encode([
                    'success' => false,
                    'message' => 'Không thể giải mã mật khẩu'
                ]);
            }
        } else {
            // Nếu chưa có encrypted_password, trả về thông báo
            echo json_encode([
                'success' => false,
                'message' => 'Mật khẩu chưa được lưu dạng có thể xem. Vui lòng đổi mật khẩu để cập nhật.'
            ]);
        }
    }
    
} catch (PDOException $e) {
    error_log("Error getting password: " . $e->getMessage());
    echo json_encode(['success' => false, 'message' => 'Database error']);
}
