<?php
header('Content-Type: application/json');
require_once '../config/database.php';
require_once '../models/Food.php';

$method = $_SERVER['REQUEST_METHOD'];
$foodModel = new Food($conn);

switch ($method) {
    case 'GET':
        // Lấy danh sách món ăn
        $category = $_GET['category'] ?? null;
        $foods = $category ? $foodModel->getFoodsByCategory($category) : $foodModel->getAllFoods();
        echo json_encode(['success' => true, 'data' => $foods]);
        break;
        
    case 'POST':
        // Thêm món ăn mới (chỉ manager)
        $data = json_decode(file_get_contents('php://input'), true);
        $result = $foodModel->addFood($data);
        echo json_encode(['success' => $result]);
        break;
        
    case 'PUT':
        // Cập nhật món ăn
        $data = json_decode(file_get_contents('php://input'), true);
        $id = $data['id'] ?? 0;
        unset($data['id']);
        $result = $foodModel->updateFood($id, $data);
        echo json_encode(['success' => $result]);
        break;
        
    case 'DELETE':
        // Xóa món ăn
        $id = $_GET['id'] ?? 0;
        $result = $foodModel->deleteFood($id);
        echo json_encode(['success' => $result]);
        break;
        
    default:
        echo json_encode(['success' => false, 'message' => 'Method not allowed']);
}
?>
