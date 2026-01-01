<?php
require_once '../../config/database.php';
require_once '../../config/constants.php';
require_once '../../config/auth.php';
require_once '../../models/Table.php';

requireRole(ROLE_STAFF);
$user = getCurrentUser();

$tableModel = new Table($conn);
$tables = $tableModel->getAllTables();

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
    <title>Nhân viên - Dashboard</title>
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
            overflow-x: hidden;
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
        
        .nav-badge {
            background: #ff6b6b;
            color: white;
            font-size: 11px;
            padding: 3px 8px;
            border-radius: 10px;
            margin-left: auto;
            font-weight: 700;
            animation: bounce 2s ease-in-out infinite;
        }
        
        @keyframes bounce {
            0%, 100% { transform: translateY(0); }
            50% { transform: translateY(-5px); }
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
        
        .table-grid {
            display: grid;
            grid-template-columns: repeat(auto-fill, minmax(220px, 1fr));
            gap: 25px;
            animation: fadeIn 0.8s ease-out;
        }
        
        .table-card {
            background: linear-gradient(135deg, #1e1e1e 0%, #252525 100%);
            border-radius: 16px;
            padding: 28px;
            text-align: center;
            border: 1px solid rgba(212, 165, 116, 0.2);
            transition: all 0.4s cubic-bezier(0.4, 0, 0.2, 1);
            position: relative;
            overflow: hidden;
            box-shadow: 0 4px 20px rgba(0, 0, 0, 0.3);
        }
        
        .table-card::before {
            content: '';
            position: absolute;
            top: 0;
            left: 0;
            width: 5px;
            height: 100%;
            box-shadow: 0 0 15px rgba(255, 212, 59, 0.5);
        }
        
        .table-card.status-available::before {
            background: linear-gradient(180deg, #51cf66 0%, #37b24d 100%);
        }
        
        .table-card.status-using::before {
            background: linear-gradient(180deg, #ffd43b 0%, #d4a574 100%);
        }
        
        .table-card.status-reserved::before {
            background: linear-gradient(180deg, #ff6b6b 0%, #fa5252 100%);
        }
        
        .table-card::after {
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
        
        .table-card:hover {
            transform: translateY(-8px) scale(1.02);
            box-shadow: 0 12px 40px rgba(212, 165, 116, 0.3), 0 0 0 1px rgba(212, 165, 116, 0.4);
            border-color: rgba(212, 165, 116, 0.5);
        }
        
        .table-card:hover::after {
            opacity: 1;
        }
        
        .table-card h3 {
            font-size: 26px;
            color: #fff;
            margin: 0 0 18px 0;
            display: flex;
            align-items: center;
            justify-content: center;
            gap: 12px;
            text-shadow: 0 2px 8px rgba(0, 0, 0, 0.3);
        }
        
        .table-card h3 i {
            color: #d4a574;
            font-size: 30px;
            background: rgba(212, 165, 116, 0.15);
            padding: 10px;
            border-radius: 10px;
            filter: drop-shadow(0 2px 6px rgba(212, 165, 116, 0.4));
        }
        
        .table-card .status {
            padding: 10px 18px;
            border-radius: 25px;
            font-size: 14px;
            font-weight: 600;
            display: inline-block;
            margin-bottom: 18px;
        }
        
        .status-available .status {
            background: linear-gradient(135deg, rgba(81, 207, 102, 0.2) 0%, rgba(81, 207, 102, 0.1) 100%);
            color: #51cf66;
            border: 1px solid rgba(81, 207, 102, 0.4);
        }
        
        .status-using .status {
            background: linear-gradient(135deg, rgba(255, 212, 59, 0.2) 0%, rgba(255, 212, 59, 0.1) 100%);
            color: #ffd43b;
            border: 1px solid rgba(255, 212, 59, 0.4);
        }
        
        .status-reserved .status {
            background: linear-gradient(135deg, rgba(255, 107, 107, 0.2) 0%, rgba(255, 107, 107, 0.1) 100%);
            color: #ff6b6b;
            border: 1px solid rgba(255, 107, 107, 0.4);
        }
        
        .table-card .btn {
            display: inline-flex;
            align-items: center;
            justify-content: center;
            gap: 10px;
            padding: 14px 28px;
            background: linear-gradient(135deg, #d4a574 0%, #8b4513 100%);
            color: white;
            text-decoration: none;
            border-radius: 10px;
            font-weight: 600;
            transition: all 0.4s cubic-bezier(0.4, 0, 0.2, 1);
            border: none;
            cursor: pointer;
            font-size: 15px;
            box-shadow: 0 4px 15px rgba(212, 165, 116, 0.3);
            position: relative;
            overflow: hidden;
            z-index: 10;
        }
        
        .table-card .btn i,
        .table-card .btn span {
            position: relative;
            z-index: 11;
        }
        
        .table-card .btn::before {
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
            z-index: 1;
        }
        
        .table-card .btn:hover::before {
            width: 300px;
            height: 300px;
        }
        
        .table-card .btn:hover {
            transform: translateY(-3px);
            box-shadow: 0 8px 25px rgba(212, 165, 116, 0.5);
        }
        
        .table-card .btn:active {
            transform: translateY(-1px);
        }
        
        .table-card .btn-disabled {
            background: linear-gradient(135deg, #666 0%, #444 100%);
            cursor: not-allowed;
            opacity: 0.6;
            pointer-events: none;
        }
        
        .table-card .btn-disabled:hover {
            transform: none;
            box-shadow: 0 4px 15px rgba(212, 165, 116, 0.3);
        }
        
        .table-card .btn-disabled::before {
            display: none;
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
            color: #d4a574;
            margin-bottom: 25px;
            filter: drop-shadow(0 4px 15px rgba(212, 165, 116, 0.4));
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
        
        @media (max-width: 768px) {
            .sidebar {
                width: 250px;
            }
            
            .content {
                margin-left: 250px;
                padding: 20px;
            }
            
            .table-grid {
                grid-template-columns: 1fr;
            }
        }
    </style>
</head>
<body>
    <div class="dashboard">
        <aside class="sidebar">
            <h2><i class="fas fa-user-tie"></i> Nhân viên</h2>
            <nav>
                <a href="/views/staff/dashboard.php" class="active">
                    <i class="fas fa-table"></i>
                    <span>Chọn bàn</span>
                </a>
                <a href="/views/staff/table_orders.php">
                    <i class="fas fa-list-alt"></i>
                    <span>Danh sách bàn</span>
                </a>
                <a href="/views/staff/my_orders.php">
                    <i class="fas fa-clipboard-list"></i>
                    <span>Món đã order</span>
                    <span class="nav-badge" id="doneItemsBadge" style="display: none;">0</span>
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
            <div class="page-header">
                <h1>
                    <i class="fas fa-table"></i>
                    Chọn bàn phục vụ
                </h1>
                <p>Xin chào, <strong style="color: #d4a574;"><?= htmlspecialchars($user['fullname']) ?></strong></p>
            </div>
            
            <?php if (empty($tables)): ?>
            <div class="empty-state">
                <i class="fas fa-chair"></i>
                <h3>Chưa có bàn nào</h3>
                <p>Vui lòng liên hệ quản lý để thêm bàn</p>
            </div>
            <?php else: ?>
            <div class="table-grid">
                <?php foreach ($tables as $table): ?>
                <div class="table-card status-<?= $table['status'] ?>">
                    <h3>
                        <i class="fas fa-chair"></i>
                        Bàn <?= $table['table_number'] ?>
                    </h3>
                    <p class="status">
                        <?php
                        switch ($table['status']) {
                            case 'available':
                                echo '<i class="fas fa-check-circle"></i> Trống';
                                break;
                            case 'using':
                                echo '<i class="fas fa-utensils"></i> Đang dùng';
                                break;
                            case 'reserved':
                                echo '<i class="fas fa-calendar-check"></i> Đã đặt';
                                break;
                        }
                        ?>
                    </p>
                    <?php if ($table['status'] == 'using'): ?>
                    <a href="order_food.php?table_id=<?= $table['id'] ?>" class="btn" style="pointer-events: auto;">
                        <i class="fas fa-utensils"></i>
                        <span>Gọi món</span>
                    </a>
                    <?php else: ?>
                    <button class="btn btn-disabled" disabled style="pointer-events: none;">
                        <i class="fas fa-ban"></i>
                        <span>Không khả dụng</span>
                    </button>
                    <?php endif; ?>
                </div>
                <?php endforeach; ?>
            </div>
            <?php endif; ?>
        </main>
    </div>
    
    <script>
        // Kiểm tra món đã xong
        async function checkDoneItems() {
            try {
                const response = await fetch('../../api/check_done_items.php');
                const data = await response.json();
                
                if (data.success && data.done_count > 0) {
                    const badge = document.getElementById('doneItemsBadge');
                    if (badge) {
                        badge.textContent = data.done_count;
                        badge.style.display = 'inline-block';
                    }
                } else {
                    const badge = document.getElementById('doneItemsBadge');
                    if (badge) {
                        badge.style.display = 'none';
                    }
                }
            } catch (error) {
                console.error('Error checking done items:', error);
            }
        }
        
        // Kiểm tra ngay khi load trang
        checkDoneItems();
        
        // Kiểm tra mỗi 10 giây
        setInterval(checkDoneItems, 10000);
    </script>
</body>
</html>
