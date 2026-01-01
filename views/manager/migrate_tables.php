<?php
/**
 * Migration: Thêm cột capacity và table_id
 * Chạy file này qua trình duyệt: http://localhost:8181/views/manager/migrate_tables.php
 */

require_once '../../config/database.php';
require_once '../../config/constants.php';
require_once '../../config/auth.php';

// Chỉ cho phép manager chạy migration
requireRole(ROLE_MANAGER);

$messages = [];
$errors = [];
$success = false;

if (isset($_GET['run']) && $_GET['run'] == 'yes') {
    try {
        // 1. Kiểm tra và thêm cột capacity vào bảng tables
        $checkCapacity = $conn->query("SHOW COLUMNS FROM tables LIKE 'capacity'");
        
        if ($checkCapacity->rowCount() == 0) {
            $conn->exec("ALTER TABLE tables ADD COLUMN capacity INT NOT NULL DEFAULT 4 COMMENT 'Sức chứa (số người)' AFTER table_number");
            $messages[] = "✓ Đã thêm cột capacity vào bảng tables";
            
            // Cập nhật giá trị cho các bàn hiện có
            $conn->exec("UPDATE tables SET capacity = 4 WHERE capacity = 0 OR capacity IS NULL");
            $messages[] = "✓ Đã cập nhật sức chứa mặc định cho các bàn hiện có";
        } else {
            $messages[] = "✓ Cột capacity đã tồn tại";
        }
        
        // 2. Kiểm tra và thêm cột table_id vào bảng reservations
        $checkTableId = $conn->query("SHOW COLUMNS FROM reservations LIKE 'table_id'");
        
        if ($checkTableId->rowCount() == 0) {
            $conn->exec("ALTER TABLE reservations ADD COLUMN table_id INT NULL COMMENT 'Bàn được sắp xếp' AFTER people");
            $messages[] = "✓ Đã thêm cột table_id vào bảng reservations";
            
            // Thêm foreign key
            try {
                $conn->exec("ALTER TABLE reservations ADD CONSTRAINT fk_reservations_table FOREIGN KEY (table_id) REFERENCES tables(id) ON DELETE SET NULL");
                $messages[] = "✓ Đã thêm foreign key cho table_id";
            } catch (PDOException $e) {
                // Foreign key có thể đã tồn tại
                $messages[] = "⚠ Foreign key có thể đã tồn tại";
            }
        } else {
            $messages[] = "✓ Cột table_id đã tồn tại";
        }
        
        // 3. Cập nhật enum status trong reservations nếu cần
        try {
            $conn->exec("ALTER TABLE reservations MODIFY COLUMN status ENUM('pending','confirmed','completed','cancelled') DEFAULT 'pending'");
            $messages[] = "✓ Đã cập nhật enum status";
        } catch (PDOException $e) {
            // Có thể đã đúng rồi
        }
        
        $success = true;
        
    } catch (PDOException $e) {
        $errors[] = "✗ Lỗi: " . $e->getMessage();
    }
}

// Kiểm tra trạng thái hiện tại
$status = [];
try {
    $checkCapacity = $conn->query("SHOW COLUMNS FROM tables LIKE 'capacity'");
    $status['capacity'] = $checkCapacity->rowCount() > 0;
    
    $checkTableId = $conn->query("SHOW COLUMNS FROM reservations LIKE 'table_id'");
    $status['table_id'] = $checkTableId->rowCount() > 0;
} catch (PDOException $e) {
    $errors[] = "Không thể kiểm tra database: " . $e->getMessage();
}

$needMigration = !($status['capacity'] ?? false) || !($status['table_id'] ?? false);
?>
<!DOCTYPE html>
<html lang="vi">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title>Database Migration - Quản lý bàn</title>
    <link rel="stylesheet" href="https://cdnjs.cloudflare.com/ajax/libs/font-awesome/6.4.0/css/all.min.css">
    <style>
        * {
            margin: 0;
            padding: 0;
            box-sizing: border-box;
        }
        
        body {
            font-family: 'Segoe UI', Tahoma, Geneva, Verdana, sans-serif;
            background: linear-gradient(135deg, #0f0f0f 0%, #1a1a1a 100%);
            color: #e0e0e0;
            min-height: 100vh;
            display: flex;
            align-items: center;
            justify-content: center;
            padding: 20px;
        }
        
        .container {
            max-width: 700px;
            width: 100%;
            background: #1e1e1e;
            border-radius: 12px;
            padding: 40px;
            border: 1px solid #333;
            box-shadow: 0 20px 60px rgba(0,0,0,0.5);
        }
        
        h1 {
            color: #d4a574;
            margin-bottom: 10px;
            display: flex;
            align-items: center;
            gap: 12px;
            font-size: 28px;
        }
        
        .subtitle {
            color: #a0a0a0;
            margin-bottom: 30px;
            font-size: 14px;
        }
        
        .status-box {
            background: #2a2a2a;
            padding: 20px;
            border-radius: 8px;
            margin-bottom: 25px;
            border-left: 4px solid #d4a574;
        }
        
        .status-box h3 {
            color: #d4a574;
            margin-bottom: 15px;
            font-size: 16px;
            display: flex;
            align-items: center;
            gap: 8px;
        }
        
        .status-item {
            display: flex;
            justify-content: space-between;
            align-items: center;
            padding: 12px 0;
            border-bottom: 1px solid #333;
        }
        
        .status-item:last-child {
            border-bottom: none;
        }
        
        .status-label {
            color: #a0a0a0;
            display: flex;
            align-items: center;
            gap: 8px;
        }
        
        .status-value {
            font-weight: 600;
            padding: 4px 12px;
            border-radius: 12px;
            font-size: 13px;
        }
        
        .status-value.success {
            background: rgba(81, 207, 102, 0.15);
            color: #51cf66;
            border: 1px solid rgba(81, 207, 102, 0.3);
        }
        
        .status-value.error {
            background: rgba(255, 107, 107, 0.15);
            color: #ff6b6b;
            border: 1px solid rgba(255, 107, 107, 0.3);
        }
        
        .message-box {
            padding: 15px 20px;
            border-radius: 8px;
            margin-bottom: 15px;
            display: flex;
            align-items: flex-start;
            gap: 10px;
            line-height: 1.6;
        }
        
        .message-box.success {
            background: rgba(81, 207, 102, 0.15);
            border: 1px solid rgba(81, 207, 102, 0.3);
            color: #51cf66;
        }
        
        .message-box.error {
            background: rgba(255, 107, 107, 0.15);
            border: 1px solid rgba(255, 107, 107, 0.3);
            color: #ff6b6b;
        }
        
        .message-box.warning {
            background: rgba(255, 193, 7, 0.15);
            border: 1px solid rgba(255, 193, 7, 0.3);
            color: #ffc107;
        }
        
        .message-box i {
            font-size: 18px;
            margin-top: 2px;
        }
        
        .btn {
            display: inline-flex;
            align-items: center;
            gap: 8px;
            padding: 14px 28px;
            background: linear-gradient(135deg, #d4a574 0%, #8b4513 100%);
            color: white;
            text-decoration: none;
            border-radius: 8px;
            font-weight: 600;
            transition: all 0.3s;
            border: none;
            cursor: pointer;
            font-size: 16px;
        }
        
        .btn:hover {
            transform: translateY(-2px);
            box-shadow: 0 6px 20px rgba(212, 165, 116, 0.4);
        }
        
        .btn-secondary {
            background: #2a2a2a;
            border: 1px solid #444;
        }
        
        .btn-secondary:hover {
            background: #333;
            box-shadow: 0 4px 12px rgba(0,0,0,0.3);
        }
        
        .btn-success {
            background: linear-gradient(135deg, #51cf66 0%, #37b24d 100%);
        }
        
        .actions {
            display: flex;
            gap: 15px;
            margin-top: 25px;
            flex-wrap: wrap;
        }
        
        code {
            background: #2a2a2a;
            padding: 2px 8px;
            border-radius: 4px;
            font-family: 'Courier New', monospace;
            color: #d4a574;
        }
    </style>
</head>
<body>
    <div class="container">
        <h1>
            <i class="fas fa-database"></i>
            Database Migration
        </h1>
        <p class="subtitle">Cập nhật cấu trúc database cho tính năng quản lý bàn</p>
        
        <?php if (!empty($messages)): ?>
            <?php foreach ($messages as $msg): ?>
            <div class="message-box success">
                <i class="fas fa-check-circle"></i>
                <div><?= $msg ?></div>
            </div>
            <?php endforeach; ?>
        <?php endif; ?>
        
        <?php if (!empty($errors)): ?>
            <?php foreach ($errors as $err): ?>
            <div class="message-box error">
                <i class="fas fa-exclamation-circle"></i>
                <div><?= $err ?></div>
            </div>
            <?php endforeach; ?>
        <?php endif; ?>
        
        <div class="status-box">
            <h3>
                <i class="fas fa-info-circle"></i>
                Trạng thái Database
            </h3>
            <div class="status-item">
                <span class="status-label">
                    <i class="fas fa-table"></i>
                    Bảng <code>tables</code> - Cột <code>capacity</code>
                </span>
                <span class="status-value <?= ($status['capacity'] ?? false) ? 'success' : 'error' ?>">
                    <?= ($status['capacity'] ?? false) ? '✓ Đã có' : '✗ Chưa có' ?>
                </span>
            </div>
            <div class="status-item">
                <span class="status-label">
                    <i class="fas fa-calendar-check"></i>
                    Bảng <code>reservations</code> - Cột <code>table_id</code>
                </span>
                <span class="status-value <?= ($status['table_id'] ?? false) ? 'success' : 'error' ?>">
                    <?= ($status['table_id'] ?? false) ? '✓ Đã có' : '✗ Chưa có' ?>
                </span>
            </div>
        </div>
        
        <?php if ($needMigration && !$success): ?>
        <div class="message-box warning">
            <i class="fas fa-exclamation-triangle"></i>
            <div>
                <strong>Cần chạy migration:</strong><br>
                Database chưa có đầy đủ cấu trúc cần thiết. Click nút bên dưới để cập nhật.
            </div>
        </div>
        <?php endif; ?>
        
        <?php if ($success): ?>
        <div class="message-box success">
            <i class="fas fa-check-circle"></i>
            <div>
                <strong>Migration hoàn thành!</strong><br>
                Database đã được cập nhật thành công. Bạn có thể xóa file này sau khi hoàn tất.
            </div>
        </div>
        <?php endif; ?>
        
        <div class="actions">
            <?php if ($needMigration && !$success): ?>
            <a href="?run=yes" class="btn">
                <i class="fas fa-play"></i>
                Chạy Migration
            </a>
            <?php else: ?>
            <a href="table_list.php" class="btn btn-success">
                <i class="fas fa-chair"></i>
                Quản lý bàn
            </a>
            <?php endif; ?>
            <a href="dashboard.php" class="btn btn-secondary">
                <i class="fas fa-tachometer-alt"></i>
                Dashboard
            </a>
        </div>
    </div>
</body>
</html>
