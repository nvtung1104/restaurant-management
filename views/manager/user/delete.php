<?php
require_once '../../../config/database.php';
require_once '../../../config/constants.php';
require_once '../../../config/auth.php';

requireRole(ROLE_MANAGER);
$user = getCurrentUser();

$id = (int)($_GET['id'] ?? 0);

if ($id == 0) {
    header('Location: ../user_list.php?error=invalid_id');
    exit;
}

// Không cho phép xóa chính mình
if ($id == $user['id']) {
    header('Location: ../user_list.php?error=cannot_delete_self');
    exit;
}

// Lấy thông tin nhân viên
$stmt = $conn->prepare("SELECT * FROM users WHERE id = ?");
$stmt->execute([$id]);
$employee = $stmt->fetch(PDO::FETCH_ASSOC);

if (!$employee) {
    header('Location: ../user_list.php?error=not_found');
    exit;
}

// Không cho phép xóa tài khoản manager
if ($employee['role_id'] == ROLE_MANAGER) {
    header('Location: ../user_list.php?error=cannot_delete_manager');
    exit;
}

// Xóa nhân viên
try {
    $stmt = $conn->prepare("DELETE FROM users WHERE id = ?");
    if ($stmt->execute([$id])) {
        header('Location: ../user_list.php?success=deleted');
    } else {
        header('Location: ../user_list.php?error=delete_failed');
    }
} catch (PDOException $e) {
    // Nếu có ràng buộc khóa ngoại (nhân viên đã tạo đơn hàng, v.v.)
    header('Location: ../user_list.php?error=has_relations');
}
exit;
?>
