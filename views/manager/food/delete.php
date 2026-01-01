<?php
require_once __DIR__ . '/../../../config/database.php';
require_once __DIR__ . '/../../../config/constants.php';
require_once __DIR__ . '/../../../config/auth.php';
require_once __DIR__ . '/../../../models/Food.php';

requireRole(ROLE_MANAGER);

if ($_SERVER['REQUEST_METHOD'] == 'POST' && isset($_POST['id'])) {
    $foodModel = new Food($conn);
    
    // Lấy thông tin món ăn trước khi xóa (để xóa ảnh nếu cần)
    $food = $foodModel->getFoodById($_POST['id']);
    
    if ($foodModel->deleteFood($_POST['id'])) {
        // Có thể xóa ảnh nếu muốn (tùy chọn)
        // $imagePath = __DIR__ . '/../../../' . $food['image'];
        // if ($food && !empty($food['image']) && file_exists($imagePath)) {
        //     @unlink($imagePath);
        // }
        
        header('Location: ../food_list.php?msg=deleted');
    } else {
        header('Location: ../food_list.php?error=delete_failed');
    }
    exit;
}

header('Location: ../food_list.php');
exit;
?>
