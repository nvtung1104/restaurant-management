<?php
require_once __DIR__ . '/../../../config/database.php';
require_once __DIR__ . '/../../../config/constants.php';
require_once __DIR__ . '/../../../config/auth.php';
require_once __DIR__ . '/../../../models/Food.php';

requireRole(ROLE_MANAGER);

if ($_SERVER['REQUEST_METHOD'] == 'POST' && isset($_POST['id'])) {
    $foodModel = new Food($conn);
    
    $image = $_POST['current_image'] ?? '';
    if (isset($_FILES['image']) && $_FILES['image']['error'] == 0) {
        $target_dir = __DIR__ . "/../../../assets/uploads/";
        if (!file_exists($target_dir)) {
            mkdir($target_dir, 0777, true);
        }
        $image = 'assets/uploads/' . time() . '_' . basename($_FILES["image"]["name"]);
        move_uploaded_file($_FILES["image"]["tmp_name"], $target_dir . basename($image));
        
        // Xóa ảnh cũ nếu có
        $oldImagePath = __DIR__ . '/../../../' . $_POST['current_image'];
        if (!empty($_POST['current_image']) && file_exists($oldImagePath)) {
            @unlink($oldImagePath);
        }
    }
    
    $data = [
        ':category_id' => $_POST['category_id'],
        ':name' => $_POST['name'],
        ':price' => $_POST['price'],
        ':description' => $_POST['description'] ?? '',
        ':image' => $image
    ];
    
    if ($foodModel->updateFood($_POST['id'], $data)) {
        header('Location: ../food_list.php?msg=updated');
    } else {
        header('Location: ../food_list.php?error=update_failed');
    }
    exit;
}

header('Location: ../food_list.php');
exit;
?>
