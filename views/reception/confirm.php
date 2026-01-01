<?php
require_once '../../config/database.php';
require_once '../../config/constants.php';
require_once '../../config/auth.php';
require_once '../../models/Reservation.php';
require_once '../../models/Table.php';

requireRole(ROLE_RECEPTION);
$user = getCurrentUser();

$id = (int)($_GET['id'] ?? 0);
$action = $_GET['action'] ?? '';

if (!$id) {
    header('Location: dashboard.php');
    exit;
}

// Lấy thông tin đặt bàn
$stmt = $conn->prepare("SELECT * FROM reservations WHERE id = ?");
$stmt->execute([$id]);
$reservation = $stmt->fetch(PDO::FETCH_ASSOC);

if (!$reservation) {
    header('Location: dashboard.php');
    exit;
}

// Xử lý từ chối
if ($action == 'cancel') {
    $reservationModel = new Reservation($conn);
    $reservationModel->updateStatus($id, 'cancelled');
    
    // Cập nhật trạng thái bàn về available nếu đã được gán bàn
    if ($reservation['table_id']) {
        $tableModel = new Table($conn);
        $tableModel->updateStatus($reservation['table_id'], 'available');
    }
    
    header('Location: dashboard.php?msg=cancelled');
    exit;
}

// Xử lý duyệt - hiển thị form chọn bàn
if ($_SERVER['REQUEST_METHOD'] === 'POST' && isset($_POST['table_id'])) {
    $table_id = (int)$_POST['table_id'];
    
    // Cập nhật trạng thái đặt bàn và gán bàn với thời gian confirmed
    $stmt = $conn->prepare("UPDATE reservations SET status = 'confirmed', table_id = ?, confirmed_at = NOW() WHERE id = ?");
    $stmt->execute([$table_id, $id]);
    
    // Cập nhật trạng thái bàn
    $stmt = $conn->prepare("UPDATE tables SET status = 'reserved' WHERE id = ?");
    $stmt->execute([$table_id]);
    
    header('Location: dashboard.php?msg=confirmed');
    exit;
}

// Lấy danh sách bàn trống
$tableModel = new Table($conn);
$allAvailableTables = $tableModel->getAvailableTables();

// Lọc và sắp xếp bàn phù hợp với số người
$numberOfPeople = (int)$reservation['people'];

// Lọc bàn có sức chứa >= số người đặt
$suitableTables = array_filter($allAvailableTables, function($table) use ($numberOfPeople) {
    return (int)$table['capacity'] >= $numberOfPeople;
});

// Sắp xếp theo sức chứa tăng dần (ưu tiên bàn vừa đủ)
usort($suitableTables, function($a, $b) {
    return (int)$a['capacity'] - (int)$b['capacity'];
});

// Nếu không có bàn phù hợp, hiển thị tất cả bàn trống
$availableTables = !empty($suitableTables) ? $suitableTables : $allAvailableTables;

// Đảm bảo functions.php đã được load
if (!function_exists('url')) {
    require_once __DIR__ . '/../../includes/functions.php';
}
?>
<!DOCTYPE html>
<html lang="vi">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title>Xác nhận đặt bàn - Lễ tân</title>
    <link rel="stylesheet" href="<?= url('assets/css/dashboard.css') ?>
    <link rel="stylesheet" href="<?= url('assets/css/responsive.css') ?>">">
    <link rel="stylesheet" href="https://cdnjs.cloudflare.com/ajax/libs/font-awesome/6.4.0/css/all.min.css">
    <style>
        * {
            margin: 0;
            padding: 0;
            box-sizing: border-box;
        }
        
        body {
            background: linear-gradient(135deg, #0a0a0a 0%, #1a1410 50%, #0f0f0f 100%);
            color: #e0e0e0;
            font-family: 'Segoe UI', Tahoma, Geneva, Verdana, sans-serif;
            min-height: 100vh;
        }
        
        @keyframes fadeIn {
            from { opacity: 0; transform: translateY(20px); }
            to { opacity: 1; transform: translateY(0); }
        }
        
        .confirm-container {
            max-width: 1200px;
            margin: 50px auto;
            padding: 35px;
            animation: fadeIn 0.6s ease-out;
        }
        
        .back-link {
            display: inline-flex;
            align-items: center;
            gapor: #d4a574;
            text-decoration: none;
            margin-bottom: 30px;
            font-weight: 600;
            transition: all 0.3s;
        }
        
        .back-link:hover {
            color: #c29563;
            transform: translateX(-3px);
        }
        
        .confirm-header {
            background: linear-gradient(135deg, #1a1410 0%, #2a2420 100%);
            border-radius: 12px;
            padding: 30px;
            margin-bottom: 30px;
            border: 1px solid #333;
        }
        
        .confirm-header h1 {
            font-size: 28px;
            color: #fff;
            margin: 0 0 10px 0;
            display: flex;
            align-items: center;
            gap: 12px;
        }
        
        .confirm-header h1 i {
            color: #d4a574;
        }
        
        .confirm-header p {
            color: #a0a0a0;
            margin: 0;
        }
        
        .reservation-info {
            background: #1e1e1e;
            border-radius: 12px;
            padding: 30px;
            margin-bottom: 30px;
            border: 1px solid #333;
        }
        
        .reservation-info h2 {
            color: #d4a574;
            margin: 0 0 20px 0;
            font-size: 20px;
            display: flex;
            align-items: center;
            gap: 10px;
        }
        
        .info-grid {
            display: grid;
            grid-template-columns: repeat(auto-fit, minmax(250px, 1fr));
            gap: 20px;
        }
        
        .info-item {
            display: flex;
            align-items: center;
            gap: 12px;
        }
        
        .info-icon {
            width: 45px;
            height: 45px;
            border-radius: 10px;
            background: linear-gradient(135deg, #d4a574 0%, #8b4513 100%);
            display: flex;
            align-items: center;
            justify-content: center;
            color: white;
            font-size: 18px;
        }
        
        .info-content {
            flex: 1;
        }
        
        .info-label {
            font-size: 13px;
            color: #888;
            margin-bottom: 3px;
        }
        
        .info-value {
            font-size: 16px;
            color: #fff;
            font-weight: 600;
        }
        
        .table-selection {
            background: #1e1e1e;
            border-radius: 12px;
            padding: 30px;
            border: 1px solid #333;
        }
        
        .table-selection h2 {
            color: #d4a574;
            margin: 0 0 20px 0;
            font-size: 20px;
            display: flex;
            align-items: center;
            gap: 10px;
        }
        
        .tables-grid {
            display: grid;
            grid-template-columns: repeat(auto-fill, minmax(150px, 1fr));
            gap: 15px;
            margin-bottom: 30px;
        }
        
        .table-card {
            background: #2a2a2a;
            border: 2px solid #333;
            border-radius: 12px;
            padding: 20px;
            text-align: center;
            cursor: pointer;
            transition: all 0.3s;
            position: relative;
        }
        
        .table-card.recommended {
            border-color: #51cf66;
            background: linear-gradient(135deg, rgba(81, 207, 102, 0.1) 0%, rgba(81, 207, 102, 0.05) 100%);
        }
        
        .table-card:hover {
            border-color: #d4a574;
            transform: translateY(-3px);
            box-shadow: 0 4px 12px rgba(212, 165, 116, 0.3);
        }
        
        .table-card.recommended:hover {
            border-color: #51cf66;
            box-shadow: 0 4px 12px rgba(81, 207, 102, 0.4);
        }
        
        .recommended-badge {
            position: absolute;
            top: -10px;
            right: -10px;
            background: linear-gradient(135deg, #51cf66 0%, #37b24d 100%);
            color: white;
            padding: 4px 10px;
            border-radius: 12px;
            font-size: 11px;
            font-weight: 700;
            box-shadow: 0 2px 8px rgba(81, 207, 102, 0.4);
            display: flex;
            align-items: center;
            gap: 4px;
        }
        
        .table-card input[type="radio"] {
            position: absolute;
            opacity: 0;
        }
        
        .table-card input[type="radio"]:checked + .table-content {
            background: linear-gradient(135deg, rgba(212, 165, 116, 0.25) 0%, rgba(212, 165, 116, 0.15) 100%);
        }
        
        .table-card input[type="radio"]:checked ~ .check-icon {
            display: flex;
        }
        
        .table-content {
            border-radius: 8px;
            padding: 15px;
            transition: all 0.3s;
        }
        
        .table-icon {
            font-size: 36px;
            color: #d4a574;
            margin-bottom: 10px;
        }
        
        .table-number {
            font-size: 20px;
            font-weight: 700;
            color: #fff;
            margin-bottom: 5px;
        }
        
        .table-capacity {
            font-size: 13px;
            color: #888;
        }
        
        .check-icon {
            position: absolute;
            top: 10px;
            right: 10px;
            width: 30px;
            height: 30px;
            background: #51cf66;
            border-radius: 50%;
            display: none;
            align-items: center;
            justify-content: center;
            color: white;
            font-size: 14px;
        }
        
        .form-actions {
            display: flex;
            gap: 15px;
            justify-content: center;
        }
        
        .btn {
            padding: 14px 30px;
            border: none;
            border-radius: 10px;
            font-size: 16px;
            font-weight: 600;
            cursor: pointer;
            transition: all 0.3s;
            text-decoration: none;
            display: inline-flex;
            align-items: center;
            gap: 10px;
        }
        
        .btn-primary {
            background: linear-gradient(135deg, #51cf66 0%, #37b24d 100%);
            color: white;
        }
        
        .btn-primary:hover {
            transform: translateY(-2px);
            box-shadow: 0 6px 20px rgba(81, 207, 102, 0.4);
        }
        
        .btn-primary:disabled {
            opacity: 0.5;
            cursor: not-allowed;
            transform: none;
        }
        
        .btn-secondary {
            background: #2a2a2a;
            color: #e0e0e0;
            border: 1px solid #444;
        }
        
        .btn-secondary:hover {
            background: #333;
            border-color: #555;
        }
        
        .empty-state {
            text-align: center;
            padding: 60px 20px;
            color: #666;
        }
        
        .empty-state i {
            font-size: 64px;
            margin-bottom: 20px;
            opacity: 0.5;
        }
    </style></head>
<body>    <div class="confirm-container">
        <a href="dashboard.php" class="back-link">
            <i class="fas fa-arrow-left"></i>
            Quay lại danh sách
        </a>
        
        <div class="confirm-header">
            <h1>
                <i class="fas fa-check-circle"></i>
                Xác nhận đặt bàn
            </h1>
            <p>Chọn bàn phù hợp cho khách hàng</p>
        </div>
        
        <div class="reservation-info">
            <h2>
                <i class="fas fa-info-circle"></i>
                Thông tin đặt bàn
            </h2>
            <div class="info-grid">
                <div class="info-item">
                    <div class="info-icon">
                        <i class="fas fa-user"></i>
                    </div>
                    <div class="info-content">
                        <div class="info-label">Khách hàng</div>
                        <div class="info-value"><?= htmlspecialchars($reservation['customer_name']) ?></div>
                    </div>
                </div>
                
                <div class="info-item">
                    <div class="info-icon">
                        <i class="fas fa-phone"></i>
                    </div>
                    <div class="info-content">
                        <div class="info-label">Số điện thoại</div>
                        <div class="info-value"><?= htmlspecialchars($reservation['phone']) ?></div>
                    </div>
                </div>
                
                <div class="info-item">
                    <div class="info-icon">
                        <i class="fas fa-calendar"></i>
                    </div>
                    <div class="info-content">
                        <div class="info-label">Thời gian</div>
                        <div class="info-value"><?= date('d/m/Y H:i', strtotime($reservation['reservation_time'])) ?></div>
                    </div>
                </div>
                
                <div class="info-item">
                    <div class="info-icon">
                        <i class="fas fa-users"></i>
                    </div>
                    <div class="info-content">
                        <div class="info-label">Số người</div>
                        <div class="info-value"><?= (int)$reservation['people'] ?> người</div>
                    </div>
                </div>
            </div>
            
            <?php if (!empty($reservation['note'])): ?>
            <div style="margin-top: 20px; padding: 15px; background: rgba(212, 165, 116, 0.1); border-radius: 8px; border-left: 4px solid #d4a574;">
                <div style="color: #d4a574; font-weight: 600; margin-bottom: 5px;">
                    <i class="fas fa-comment"></i> Ghi chú:
                </div>
                <div style="color: #e0e0e0;"><?= nl2br(htmlspecialchars($reservation['note'])) ?></div>
            </div>
            <?php endif; ?>
        </div>
        
        <form method="POST" id="confirmForm">
            <div class="table-selection">
                <h2>
                    <i class="fas fa-chair"></i>
                    Chọn bàn phù hợp
                </h2>
                
                <?php if (!empty($suitableTables)): ?>
                <div style="background: rgba(81, 207, 102, 0.15); padding: 12px 16px; border-radius: 8px; margin-bottom: 20px; border-left: 4px solid #51cf66;">
                    <div style="color: #51cf66; font-weight: 600; display: flex; align-items: center; gap: 8px;">
                        <i class="fas fa-check-circle"></i>
                        Tìm thấy <?= count($suitableTables) ?> bàn phù hợp cho <?= $numberOfPeople ?> người
                    </div>
                    <div style="color: #a0a0a0; font-size: 13px; margin-top: 5px;">
                        Các bàn được sắp xếp theo độ phù hợp (từ vừa đủ đến rộng rãi)
                    </div>
                </div>
                <?php elseif (!empty($allAvailableTables)): ?>
                <div style="background: rgba(255, 193, 7, 0.15); padding: 12px 16px; border-radius: 8px; margin-bottom: 20px; border-left: 4px solid #ffc107;">
                    <div style="color: #ffc107; font-weight: 600; display: flex; align-items: center; gap: 8px;">
                        <i class="fas fa-exclamation-triangle"></i>
                        Không có bàn vừa đủ cho <?= $numberOfPeople ?> người
                    </div>
                    <div style="color: #a0a0a0; font-size: 13px; margin-top: 5px;">
                        Hiển thị tất cả <?= count($allAvailableTables) ?> bàn trống
                    </div>
                </div>
                <?php endif; ?>
                
                <?php if (empty($availableTables)): ?>
                <div class="empty-state">
                    <i class="fas fa-exclamation-triangle"></i>
                    <h3>Không có bàn trống!</h3>
                    <p>Vui lòng thử lại sau hoặc từ chối đặt bàn này</p>
                </div>
                <?php else: ?>
                <div class="tables-grid">
                    <?php foreach ($availableTables as $index => $table): 
                        $isRecommended = (int)$table['capacity'] >= $numberOfPeople && (int)$table['capacity'] <= $numberOfPeople + 2;
                    ?>
                    <label class="table-card <?= $isRecommended ? 'recommended' : '' ?>">
                        <input type="radio" name="table_id" value="<?= $table['id'] ?>" required>
                        <div class="table-content">
                            <?php if ($isRecommended): ?>
                            <div class="recommended-badge">
                                <i class="fas fa-star"></i> Phù hợp
                            </div>
                            <?php endif; ?>
                            <div class="table-icon">
                                <i class="fas fa-chair"></i>
                            </div>
                            <div class="table-number">Bàn <?= $table['table_number'] ?></div>
                            <div class="table-capacity">
                                <i class="fas fa-users"></i> <?= $table['capacity'] ?> chỗ
                            </div>
                            <?php if ((int)$table['capacity'] == $numberOfPeople): ?>
                            <div style="font-size: 11px; color: #51cf66; margin-top: 5px;">
                                <i class="fas fa-check"></i> Vừa đủ
                            </div>
                            <?php elseif ((int)$table['capacity'] > $numberOfPeople): ?>
                            <div style="font-size: 11px; color: #4dabf7; margin-top: 5px;">
                                <i class="fas fa-plus"></i> Rộng rãi
                            </div>
                            <?php endif; ?>
                        </div>
                        <div class="check-icon">
                            <i class="fas fa-check"></i>
                        </div>
                    </label>
                    <?php endforeach; ?>
                </div>
                
                <div class="form-actions">
                    <button type="submit" class="btn btn-primary" id="submitBtn" disabled>
                        <i class="fas fa-check"></i>
                        Xác nhận đặt bàn
                    </button>
                    <a href="dashboard.php" class="btn btn-secondary">
                        <i class="fas fa-times"></i>
                        Hủy
                    </a>
                </div>
                <?php endif; ?>
            </div>
        </form>
    </div>
    
    <script>
        // Enable submit button when a table is selected
        const radioButtons = document.querySelectorAll('input[name="table_id"]');
        const submitBtn = document.getElementById('submitBtn');
        
        radioButtons.forEach(radio => {
            radio.addEventListener('change', () => {
                submitBtn.disabled = false;
            });
        });
        
        // Highlight selected table card
        document.querySelectorAll('.table-card').forEach(card => {
            card.addEventListener('click', function() {
                document.querySelectorAll('.table-card').forEach(c => {
                    c.style.borderColor = '#333';
                });
                this.style.borderColor = '#d4a574';
            });
        });
    </script>
</body>
</html>
