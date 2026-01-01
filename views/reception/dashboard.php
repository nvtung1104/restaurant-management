<?php
require_once '../../config/database.php';
require_once '../../config/constants.php';
require_once '../../config/auth.php';
require_once '../../models/Reservation.php';

requireRole(ROLE_RECEPTION);
$user = getCurrentUser();

$reservationModel = new Reservation($conn);
$reservations = $reservationModel->getAll('pending');

// Xử lý thông báo
$message = '';
$messageType = '';
if (isset($_GET['msg'])) {
    switch ($_GET['msg']) {
        case 'confirmed':
            $message = 'Đã xác nhận đặt bàn thành công!';
            $messageType = 'success';
            break;
        case 'cancelled':
            $message = 'Đã hủy đặt bàn thành công! Bàn đã được giải phóng.';
            $messageType = 'warning';
            break;
    }
}

if (!function_exists('url')) {
    require_once __DIR__ . '/../../includes/functions.php';
}
?>
<!DOCTYPE html>
<html lang="vi">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title>Lễ tân - Dashboard</title>
    <link rel="stylesheet" href="/assets/css/dashboard.css">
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
        
        @keyframes slideIn {
            from { transform: translateX(-100%); }
            to { transform: translateX(0); }
        }
        
        @keyframes pulse {
            0%, 100% { transform: scale(1); }
            50% { transform: scale(1.05); }
        }
        
        .dashboard {
            display: flex;
            min-height: 100vh;
        }
        
        .sidebar {
            width: 280px;
            background: linear-gradient(180deg, #1a1410 0%, #0f0f0f 100%);
            color: white;
            border-right: 1px solid rgba(212, 165, 116, 0.2);
            position: fixed;
            top: 0;
            left: 0;
            height: 100vh;
            overflow-y: auto;
            overflow-x: hidden;
            z-index: 1000;
            display: flex;
            flex-direction: column;
            box-shadow: 4px 0 20px rgba(0, 0, 0, 0.5);
            animation: slideIn 0.5s ease-out;
        }
        
        .sidebar::-webkit-scrollbar {
            width: 0;
            display: none;
        }
        
        .sidebar h2 {
            padding: 30px 25px;
            border-bottom: 2px solid rgba(212, 165, 116, 0.3);
            font-size: 26px;
            background: linear-gradient(135deg, #d4a574 0%, #f4c794 100%);
            -webkit-background-clip: text;
            -webkit-text-fill-color: transparent;
            background-clip: text;
            display: flex;
            align-items: center;
            gap: 15px;
            margin: 0;
            text-shadow: 0 2px 10px rgba(212, 165, 116, 0.3);
        }
        
        .sidebar h2 i {
            -webkit-text-fill-color: #d4a574;
            font-size: 28px;
            filter: drop-shadow(0 2px 8px rgba(212, 165, 116, 0.5));
        }
        
        .sidebar nav {
            flex: 1;
            display: flex;
            flex-direction: column;
            padding: 25px 20px;
        }
        
        .sidebar nav a {
            display: flex;
            align-items: center;
            gap: 15px;
            color: #c0c0c0;
            text-decoration: none;
            padding: 16px 18px;
            border-radius: 12px;
            transition: all 0.4s cubic-bezier(0.4, 0, 0.2, 1);
            border: 1px solid transparent;
            font-size: 15px;
            font-weight: 500;
            margin-bottom: 10px;
            position: relative;
            overflow: hidden;
        }
        
        .sidebar nav a::before {
            content: '';
            position: absolute;
            top: 0;
            left: -100%;
            width: 100%;
            height: 100%;
            background: linear-gradient(90deg, transparent, rgba(212, 165, 116, 0.1), transparent);
            transition: left 0.5s;
        }
        
        .sidebar nav a:hover::before {
            left: 100%;
        }
        
        .sidebar nav a:hover {
            background: rgba(212, 165, 116, 0.15);
            border-color: rgba(212, 165, 116, 0.4);
            color: #f4c794;
            transform: translateX(5px);
            box-shadow: 0 4px 15px rgba(212, 165, 116, 0.2);
        }
        
        .sidebar nav a.active {
            background: linear-gradient(135deg, rgba(212, 165, 116, 0.3) 0%, rgba(212, 165, 116, 0.15) 100%);
            border-color: #d4a574;
            color: #f4c794;
            box-shadow: 0 6px 20px rgba(212, 165, 116, 0.3), inset 0 1px 0 rgba(255, 255, 255, 0.1);
            font-weight: 600;
        }
        
        .sidebar nav a.active::after {
            content: '';
            position: absolute;
            left: 0;
            top: 50%;
            transform: translateY(-50%);
            width: 4px;
            height: 60%;
            background: linear-gradient(180deg, #d4a574, #f4c794);
            border-radius: 0 4px 4px 0;
            box-shadow: 0 0 10px rgba(212, 165, 116, 0.5);
        }
        
        .sidebar nav a i {
            width: 24px;
            text-align: center;
            font-size: 18px;
            transition: transform 0.3s;
        }
        
        .sidebar nav a:hover i {
            transform: scale(1.2) rotate(5deg);
        }
        
        .nav-bottom {
            margin-top: auto;
            padding-top: 20px;
            border-top: 2px solid rgba(212, 165, 116, 0.2);
        }
        
        .nav-bottom a {
            background: rgba(0, 0, 0, 0.4);
        }
        
        .nav-bottom a:hover {
            background: rgba(212, 165, 116, 0.2);
        }
        
        .content {
            flex: 1;
            margin-left: 280px;
            padding: 35px;
            min-height: 100vh;
            animation: fadeIn 0.6s ease-out;
        }
        
        .page-header {
            background: linear-gradient(135deg, #1a1410 0%, #2a2420 50%, #1a1410 100%);
            border-radius: 16px;
            padding: 30px 35px;
            margin-bottom: 35px;
            border: 1px solid rgba(212, 165, 116, 0.3);
            box-shadow: 0 8px 32px rgba(0, 0, 0, 0.4), inset 0 1px 0 rgba(255, 255, 255, 0.05);
            position: relative;
            overflow: hidden;
        }
        
        .page-header::before {
            content: '';
            position: absolute;
            top: -50%;
            right: -50%;
            width: 200%;
            height: 200%;
            background: radial-gradient(circle, rgba(212, 165, 116, 0.1) 0%, transparent 70%);
            animation: pulse 4s ease-in-out infinite;
        }
        
        .page-header h1 {
            font-size: 32px;
            color: #fff;
            margin: 0 0 12px 0;
            display: flex;
            align-items: center;
            gap: 15px;
            position: relative;
            z-index: 1;
            text-shadow: 0 2px 10px rgba(0, 0, 0, 0.5);
        }
        
        .page-header h1 i {
            color: #d4a574;
            filter: drop-shadow(0 2px 8px rgba(212, 165, 116, 0.6));
        }
        
        .page-header p {
            color: #b0b0b0;
            margin: 0;
            position: relative;
            z-index: 1;
            font-size: 15px;
        }
        
        .page-header p strong {
            color: #f4c794;
            font-weight: 600;
            text-shadow: 0 1px 5px rgba(212, 165, 116, 0.3);
        }
        
        .alert {
            padding: 18px 24px;
            border-radius: 12px;
            margin-bottom: 25px;
            display: flex;
            align-items: center;
            gap: 12px;
            animation: fadeIn 0.5s ease-out;
            box-shadow: 0 4px 15px rgba(0, 0, 0, 0.3);
        }
        
        .alert.success {
            background: linear-gradient(135deg, rgba(81, 207, 102, 0.2) 0%, rgba(81, 207, 102, 0.1) 100%);
            color: #51cf66;
            border: 1px solid rgba(81, 207, 102, 0.4);
        }
        
        .alert.info {
            background: linear-gradient(135deg, rgba(77, 171, 247, 0.2) 0%, rgba(77, 171, 247, 0.1) 100%);
            color: #4dabf7;
            border: 1px solid rgba(77, 171, 247, 0.4);
        }
        
        .alert.warning {
            background: linear-gradient(135deg, rgba(255, 152, 0, 0.2) 0%, rgba(255, 152, 0, 0.1) 100%);
            color: #ff9800;
            border: 1px solid rgba(255, 152, 0, 0.4);
        }
        
        .reservations-grid {
            display: grid;
            grid-template-columns: repeat(auto-fill, minmax(380px, 1fr));
            gap: 25px;
            animation: fadeIn 0.8s ease-out;
        }
        
        .reservation-card {
            background: linear-gradient(135deg, #1e1e1e 0%, #252525 100%);
            border-radius: 16px;
            padding: 28px;
            border: 1px solid rgba(212, 165, 116, 0.2);
            transition: all 0.4s cubic-bezier(0.4, 0, 0.2, 1);
            position: relative;
            overflow: hidden;
            box-shadow: 0 4px 20px rgba(0, 0, 0, 0.3);
        }
        
        .reservation-card::before {
            content: '';
            position: absolute;
            top: 0;
            left: 0;
            width: 5px;
            height: 100%;
            background: linear-gradient(180deg, #ffd43b 0%, #d4a574 100%);
            box-shadow: 0 0 15px rgba(255, 212, 59, 0.5);
        }
        
        .reservation-card::after {
            content: '';
            position: absolute;
            top: -50%;
            right: -50%;
            width: 200%;
            height: 200%;
            background: radial-gradient(circle, rgba(212, 165, 116, 0.05) 0%, transparent 70%);
            opacity: 0;
            transition: opacity 0.4s;
        }
        
        .reservation-card:hover {
            transform: translateY(-8px) scale(1.02);
            box-shadow: 0 12px 40px rgba(212, 165, 116, 0.3), 0 0 0 1px rgba(212, 165, 116, 0.4);
            border-color: rgba(212, 165, 116, 0.5);
        }
        
        .reservation-card:hover::after {
            opacity: 1;
        }
        
        .reservation-header {
            display: flex;
            justify-content: space-between;
            align-items: center;
            margin-bottom: 22px;
            padding-bottom: 18px;
            border-bottom: 1px solid rgba(212, 165, 116, 0.2);
            position: relative;
            z-index: 1;
        }
        
        .customer-name {
            font-size: 22px;
            font-weight: 700;
            color: #fff;
            display: flex;
            align-items: center;
            gap: 12px;
            text-shadow: 0 2px 8px rgba(0, 0, 0, 0.3);
        }
        
        .customer-name i {
            color: #d4a574;
            background: rgba(212, 165, 116, 0.15);
            padding: 8px;
            border-radius: 8px;
            filter: drop-shadow(0 2px 6px rgba(212, 165, 116, 0.4));
        }
        
        .reservation-info {
            display: flex;
            flex-direction: column;
            gap: 14px;
            margin-bottom: 24px;
            position: relative;
            z-index: 1;
        }
        
        .info-row {
            display: flex;
            align-items: center;
            gap: 12px;
            color: #d0d0d0;
            padding: 8px;
            border-radius: 8px;
            transition: all 0.3s;
        }
        
        .info-row:hover {
            background: rgba(212, 165, 116, 0.08);
            transform: translateX(5px);
        }
        
        .info-row i {
            width: 24px;
            color: #d4a574;
            text-align: center;
            font-size: 16px;
        }
        
        .info-value {
            color: #fff;
            font-weight: 600;
            text-shadow: 0 1px 3px rgba(0, 0, 0, 0.3);
        }
        
        .reservation-actions {
            display: flex;
            gap: 12px;
            position: relative;
            z-index: 1;
        }
        
        .btn {
            flex: 1;
            padding: 14px 22px;
            border: none;
            border-radius: 10px;
            font-weight: 600;
            cursor: pointer;
            transition: all 0.4s cubic-bezier(0.4, 0, 0.2, 1);
            text-decoration: none;
            display: inline-flex;
            align-items: center;
            justify-content: center;
            gap: 10px;
            font-size: 15px;
            position: relative;
            overflow: hidden;
        }
        
        .btn::before {
            content: '';
            position: absolute;
            top: 50%;
            left: 50%;
            width: 0;
            height: 0;
            border-radius: 50%;
            background: rgba(255, 255, 255, 0.2);
            transform: translate(-50%, -50%);
            transition: width 0.6s, height 0.6s;
        }
        
        .btn:hover::before {
            width: 300px;
            height: 300px;
        }
        
        .btn i {
            position: relative;
            z-index: 1;
        }
        
        .btn span {
            position: relative;
            z-index: 1;
        }
        
        .btn-success {
            background: linear-gradient(135deg, #51cf66 0%, #37b24d 100%);
            color: white;
            box-shadow: 0 4px 15px rgba(81, 207, 102, 0.3);
        }
        
        .btn-success:hover {
            transform: translateY(-3px);
            box-shadow: 0 8px 25px rgba(81, 207, 102, 0.5);
        }
        
        .btn-success:active {
            transform: translateY(-1px);
        }
        
        .btn-danger {
            background: linear-gradient(135deg, #ff6b6b 0%, #fa5252 100%);
            color: white;
            box-shadow: 0 4px 15px rgba(255, 107, 107, 0.3);
        }
        
        .btn-danger:hover {
            transform: translateY(-3px);
            box-shadow: 0 8px 25px rgba(255, 107, 107, 0.5);
        }
        
        .btn-danger:active {
            transform: translateY(-1px);
        }
        
        .empty-state {
            text-align: center;
            padding: 100px 30px;
            background: linear-gradient(135deg, #1e1e1e 0%, #252525 100%);
            border-radius: 16px;
            border: 1px solid rgba(212, 165, 116, 0.2);
            box-shadow: 0 8px 32px rgba(0, 0, 0, 0.3);
            animation: fadeIn 0.8s ease-out;
        }
        
        .empty-state i {
            font-size: 80px;
            color: #51cf66;
            margin-bottom: 25px;
            filter: drop-shadow(0 4px 15px rgba(81, 207, 102, 0.4));
            animation: pulse 2s ease-in-out infinite;
        }
        
        .empty-state h3 {
            color: #fff;
            margin-bottom: 12px;
            font-size: 24px;
            text-shadow: 0 2px 8px rgba(0, 0, 0, 0.3);
        }
        
        .empty-state p {
            color: #999;
            font-size: 16px;
        }
        
        @media (max-width: 1200px) {
            .reservations-grid {
                grid-template-columns: repeat(auto-fill, minmax(320px, 1fr));
            }
        }
        
        @media (max-width: 768px) {
            .sidebar {
                width: 250px;
            }
            
            .content {
                margin-left: 250px;
                padding: 20px;
            }
            
            .reservations-grid {
                grid-template-columns: 1fr;
            }
        }
    </style>
</head>
<body>
    <div class="dashboard">
        <aside class="sidebar">
            <h2><i class="fas fa-concierge-bell"></i> Lễ tân</h2>
            <nav>
                <a href="/views/reception/dashboard.php" class="active">
                    <i class="fas fa-calendar-check"></i>
                    <span>Đặt bàn chờ duyệt</span>
                </a>
                <a href="/views/reception/tables_overview.php">
                    <i class="fas fa-th"></i>
                    <span>Xem bàn</span>
                </a>
                <a href="/views/reception/reserved_tables.php">
                    <i class="fas fa-chair"></i>
                    <span>Bàn đã đặt</span>
                </a>
                <a href="/views/reception/walk_in.php">
                    <i class="fas fa-walking"></i>
                    <span>Khách đến trực tiếp</span>
                </a>
                <a href="/views/reception/cancelled_reservations.php">
                    <i class="fas fa-ban"></i>
                    <span>Đặt bàn đã hủy</span>
                </a>
                <div class="nav-bottom">
                    <a href="/index.php">
                        <i class="fas fa-home"></i>
                        <span>Trang chủ</span>
                    </a>
                    <a href="/logout.php">
                        <i class="fas fa-sign-out-alt"></i>
                        <span>Đăng xuất</span>
                    </a>
                </div>
            </nav>
        </aside>
        
        <main class="content">
            <?php if ($message): ?>
            <div class="alert <?= $messageType ?>">
                <i class="fas fa-<?= $messageType == 'success' ? 'check-circle' : ($messageType == 'warning' ? 'exclamation-triangle' : 'info-circle') ?>" style="font-size: 20px;"></i>
                <span><?= htmlspecialchars($message) ?></span>
            </div>
            <?php endif; ?>
            
            <div class="page-header">
                <h1>
                    <i class="fas fa-calendar-check"></i>
                    Đặt bàn chờ duyệt
                </h1>
                <p>Xin chào, <strong style="color: #d4a574;"><?= htmlspecialchars($user['fullname']) ?></strong></p>
            </div>
            
            <?php if (empty($reservations)): ?>
            <div class="empty-state">
                <i class="fas fa-check-circle"></i>
                <h3>Không có đặt bàn nào chờ duyệt!</h3>
                <p>Tất cả đặt bàn đã được xử lý</p>
            </div>
            <?php else: ?>
            <div class="reservations-grid">
                <?php foreach ($reservations as $reservation): ?>
                <div class="reservation-card">
                    <div class="reservation-header">
                        <div class="customer-name">
                            <i class="fas fa-user"></i>
                            <?= htmlspecialchars($reservation['customer_name']) ?>
                        </div>
                    </div>
                    
                    <div class="reservation-info">
                        <div class="info-row">
                            <i class="fas fa-phone"></i>
                            <span class="info-value"><?= htmlspecialchars($reservation['phone']) ?></span>
                        </div>
                        
                        <?php if ($reservation['email']): ?>
                        <div class="info-row">
                            <i class="fas fa-envelope"></i>
                            <span class="info-value"><?= htmlspecialchars($reservation['email']) ?></span>
                        </div>
                        <?php endif; ?>
                        
                        <div class="info-row">
                            <i class="fas fa-calendar"></i>
                            <span class="info-value"><?= date('d/m/Y H:i', strtotime($reservation['reservation_time'])) ?></span>
                        </div>
                        
                        <div class="info-row">
                            <i class="fas fa-users"></i>
                            <span class="info-value"><?= $reservation['people'] ?> người</span>
                        </div>
                        
                        <?php if ($reservation['note']): ?>
                        <div class="info-row" style="align-items: flex-start;">
                            <i class="fas fa-comment"></i>
                            <div style="flex: 1;">
                                <div style="color: #888; font-size: 12px; margin-bottom: 5px;">Ghi chú:</div>
                                <div style="color: #a0a0a0; font-size: 14px;">
                                    <?= nl2br(htmlspecialchars($reservation['note'])) ?>
                                </div>
                            </div>
                        </div>
                        <?php endif; ?>
                    </div>
                    
                    <div class="reservation-actions">
                        <a href="confirm.php?id=<?= $reservation['id'] ?>" class="btn btn-success">
                            <i class="fas fa-check"></i>
                            Duyệt
                        </a>
                        <a href="confirm.php?id=<?= $reservation['id'] ?>&action=cancel" 
                           class="btn btn-danger"
                           onclick="return confirm('Bạn có chắc muốn từ chối đặt bàn này?')">
                            <i class="fas fa-times"></i>
                            Từ chối
                        </a>
                    </div>
                </div>
                <?php endforeach; ?>
            </div>
            <?php endif; ?>
        </main>
    </div>
    
    <script>
        // Auto-update reservations every 30 seconds (không reload trang)
        setInterval(() => {
            const scrollPos = window.scrollY;
            fetch(window.location.href)
                .then(res => res.text())
                .then(html => {
                    const parser = new DOMParser();
                    const doc = parser.parseFromString(html, 'text/html');
                    const newContent = doc.querySelector('.reception-content');
                    if (newContent) {
                        document.querySelector('.reception-content').innerHTML = newContent.innerHTML;
                        window.scrollTo(0, scrollPos);
                    }
                })
                .catch(err => console.error('Error updating:', err));
        }, 30000);
    </script>
</body>
</html>
