<?php
header('Content-Type: application/json');
require_once '../config/database.php';
require_once '../config/constants.php';
require_once '../config/auth.php';

// Kiểm tra quyền manager
if (!isset($_SESSION['user_id']) || $_SESSION['role_id'] != ROLE_MANAGER) {
    echo json_encode(['success' => false, 'message' => 'Unauthorized']);
    exit;
}

$period = $_GET['period'] ?? 'week'; // week hoặc month

// Validate period
if (!in_array($period, ['week', 'month'])) {
    echo json_encode(['success' => false, 'message' => 'Invalid period']);
    exit;
}

// Tạo tên file unique
$chartFilename = "revenue_chart_{$period}_" . date('YmdHis') . ".png";
$chartPath = "../assets/uploads/charts/{$chartFilename}";
$chartDir = dirname($chartPath);

// Tạo thư mục nếu chưa có
if (!file_exists($chartDir)) {
    mkdir($chartDir, 0755, true);
}

// Xóa các chart cũ (giữ lại 10 file gần nhất)
$oldCharts = glob($chartDir . "/revenue_chart_*.png");
if (count($oldCharts) > 10) {
    usort($oldCharts, function($a, $b) {
        return filemtime($a) - filemtime($b);
    });
    foreach (array_slice($oldCharts, 0, -10) as $oldChart) {
        @unlink($oldChart);
    }
}

// Gọi Python script
$pythonScript = __DIR__ . "/generate_revenue_chart.py";
$command = "python \"$pythonScript\" $period \"$chartPath\" 2>&1";

exec($command, $output, $returnCode);

if ($returnCode === 0 && file_exists($chartPath)) {
    // Parse JSON output từ Python
    $pythonOutput = implode("\n", $output);
    $lastLine = trim(end($output));
    
    // Thử parse JSON từ dòng cuối
    $result = json_decode($lastLine, true);
    
    if ($result && isset($result['success'])) {
        echo json_encode([
            'success' => true,
            'chart_url' => "/assets/uploads/charts/{$chartFilename}",
            'data_points' => $result['data_points'] ?? 0,
            'total_revenue' => $result['total_revenue'] ?? 0,
            'timestamp' => time()
        ]);
    } else {
        echo json_encode([
            'success' => true,
            'chart_url' => "/assets/uploads/charts/{$chartFilename}",
            'timestamp' => time()
        ]);
    }
} else {
    // Log lỗi
    error_log("Chart generation failed: " . implode("\n", $output));
    
    echo json_encode([
        'success' => false,
        'message' => 'Failed to generate chart',
        'error' => implode("\n", $output),
        'command' => $command
    ]);
}
