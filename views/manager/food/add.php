<?php
require_once __DIR__ . '/../../../config/database.php';
require_once __DIR__ . '/../../../config/constants.php';
require_once __DIR__ . '/../../../config/auth.php';
require_once __DIR__ . '/../../../models/Food.php';

requireRole(ROLE_MANAGER);

if ($_SERVER['REQUEST_METHOD'] == 'POST') {
    $foodModel = new Food($conn);
    
    $image = '';
    if (isset($_FILES['image']) && $_FILES['image']['error'] == 0) {
        $target_dir = __DIR__ . "/../../../assets/uploads/";
        if (!file_exists($target_dir)) {
            mkdir($target_dir, 0777, true);
        }
        $image = 'assets/uploads/' . time() . '_' . basename($_FILES["image"]["name"]);
        move_uploaded_file($_FILES["image"]["tmp_name"], $target_dir . basename($image));
    }
    
    $data = [
        ':category_id' => $_POST['category_id'],
        ':name' => $_POST['name'],
        ':price' => $_POST['price'],
        ':description' => $_POST['description'] ?? '',
        ':image' => $image
    ];
    
    if ($foodModel->addFood($data)) {
        header('Location: ../food_list.php?msg=added');
    } else {
        header('Location: ../food_list.php?error=add_failed');
    }
    exit;
}

header('Location: ../food_list.php');
exit;
?>
