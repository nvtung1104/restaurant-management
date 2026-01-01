<?php
require_once '../../config/database.php';
require_once '../../config/constants.php';
require_once '../../config/auth.php';

requireRole(ROLE_STAFF);
$user = getCurrentUser();

try {
    $sql = "SELECT oi.*, f.name as food_name, o.table_id, t.table_number, o.id as order_id,
            o.created_at as order_time
            FROM order_items oi 
            JOIN foods f ON oi.food_id = f.id 
            JOIN orders o ON oi.order_id = o.id 
            JOIN tables t ON o.table_id = t.id 
            WHERE o.staff_id = :staff_id 
            AND o.status != 'paid'
            AND oi.status NOT IN ('served', 'cancelled')
            ORDER BY 
                CASE oi.status 
                    WHEN 'done' THEN 1
                    WHEN 'cooking' THEN 2
                    WHEN 'pending' THEN 3
                    ELSE 4
                END,
                oi.id DESC";
    $stmt = $conn->prepare($sql);
    $stmt->execute([':staff_id' => $user['id']]);
    $myItems = $stmt->fetchAll(PDO::FETCH_ASSOC);
} catch (PDOException $e) {
    $myItems = [];
}

$doneCount = 0;
$cookingCount = 0;
$pendingCount = 0;
foreach ($myItems as $item) {
    if ($item['status'] == 'done') $doneCount++;
    elseif ($item['status'] == 'cooking') $cookingCount++;
    elseif ($item['status'] == 'pending') $pendingCount++;
}

if (!function_exists('url')) {
    require_once __DIR__ . '/../../includes/functions.php';
}

$message = '';
if (isset($_GET['msg']) && $_GET['msg'] == 'served') {
    $message = 'Đã đánh dấu món đã phục vụ!';
}
?>
<!DOCTYPE html>
<html lang="vi">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title>Món đã order - Nhân viên</title>
    <link rel="stylesheet" href="https://cdnjs.cloudflare.com/ajax/libs/font-awesome/6.4.0/css/all.min.css">
    <style>
        * {
            margin: 0;
            padding: 0;
            box-sizing: border-box;
        }
        
        body {
            font-family: 'Segoe UI', Tahoma, Geneva, Verdana, sans-serif;
            background: linear-gradient(135deg, #0a0a0a 0%, #1a1410 50%, #0f0f0f 100%);
            color: #e0e0e0;
            min-height: 100vh;
        }
        
        @keyframes fadeIn {
            from { opacity: 0; transform: translateY(20px); }
            to { opacity: 1; transform: translateY(0); }
        }
        
        @keyframes slideIn {
            from { transform: translateX(-100%); opacity: 0; }
            to { transform: translateX(0); opacity: 1; }
        }
        
        @keyframes pulse {
            0%, 100% { transform: scale(1); }
            50% { transform: scale(1.05); }
        }
        
        @keyframes glow {
            0%, 100% { box-shadow: 0 0 20px rgba(76, 175, 80, 0.3); }
            50% { box-shadow: 0 0 30px rgba(76, 175, 80, 0.6); }
        }
        
        .container {
            display: flex;
            min-height: 100vh;
        }
        
        .sidebar {
            width: 260px;
            background: linear-gradient(180deg, #1a1410 0%, #0f0f0f 100%);
            border-right: 1px solid rgba(212, 165, 116, 0.2);
            position: fixed;
            height: 100vh;
            overflow-y: auto;
            overflow-x: hidden;
            display: flex;
            flex-direction: column;
            box-shadow: 4px 0 20px rgba(0, 0, 0, 0.5);
            animation: slideIn 0.5s ease-out;
        }
        
        .sidebar::-webkit-scrollbar {
            width: 0;
            display: none;
        }
        
        .sidebar-header {
            padding: 30px 25px;
            border-bottom: 2px solid rgba(212, 165, 116, 0.3);
            font-size: 22px;
            background: linear-gradient(135deg, #d4a574 0%, #f4c794 100%);
            -webkit-background-clip: text;
            -webkit-text-fill-color: transparent;
            background-clip: text;
            font-weight: bold;
        }
        
        .sidebar-header i {
            -webkit-text-fill-color: #d4a574;
            margin-right: 10px;
            filter: drop-shadow(0 2px 8px rgba(212, 165, 116, 0.5));
        }
        
        .sidebar-menu {
            padding: 25px 20px;
            flex: 1;
        }
        
        .sidebar-menu a {
            display: flex;
            align-items: center;
            padding: 16px 18px;
            color: #c0c0c0;
            text-decoration: none;
            transition: all 0.4s cubic-bezier(0.4, 0, 0.2, 1);
            border-radius: 12px;
            margin-bottom: 10px;
            position: relative;
            overflow: hidden;
            border: 1px solid transparent;
        }
        
        .sidebar-menu a::before {
            content: '';
            position: absolute;
            top: 0;
            left: -100%;
            width: 100%;
            height: 100%;
            background: linear-gradient(90deg, transparent, rgba(212, 165, 116, 0.1), transparent);
            transition: left 0.5s;
        }
        
        .sidebar-menu a:hover::before {
            left: 100%;
        }
        
        .sidebar-menu a:hover {
            background: rgba(212, 165, 116, 0.15);
            border-color: rgba(212, 165, 116, 0.4);
            color: #f4c794;
            transform: translateX(5px);
            box-shadow: 0 4px 15px rgba(212, 165, 116, 0.2);
        }
        
        .sidebar-menu a.active {
            background: linear-gradient(135deg, rgba(212, 165, 116, 0.3) 0%, rgba(212, 165, 116, 0.15) 100%);
            border-color: #d4a574;
            color: #f4c794;
            box-shadow: 0 6px 20px rgba(212, 165, 116, 0.3);
            font-weight: 600;
        }
        
        .sidebar-menu a.active::after {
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
        
        .sidebar-menu a i {
            width: 24px;
            text-align: center;
            margin-right: 12px;
            font-size: 18px;
            transition: transform 0.3s;
        }
        
        .sidebar-menu a:hover i {
            transform: scale(1.2) rotate(5deg);
        }
        
        .badge {
            background: linear-gradient(135deg, #ff6b6b, #ff5252);
            color: white;
            padding: 4px 10px;
            border-radius: 12px;
            font-size: 11px;
            margin-left: auto;
            font-weight: bold;
            box-shadow: 0 2px 8px rgba(255, 107, 107, 0.4);
            animation: pulse 2s ease-in-out infinite;
        }
        
        .sidebar-footer {
            border-top: 2px solid rgba(212, 165, 116, 0.2);
            margin-top: auto;
            padding: 20px;
        }
        
        .sidebar-footer a {
            display: flex;
            align-items: center;
            padding: 16px 18px;
            color: #c0c0c0;
            text-decoration: none;
            transition: all 0.3s;
            border-radius: 12px;
            background: rgba(0, 0, 0, 0.3);
        }
        
        .sidebar-footer a:hover {
            background: rgba(212, 165, 116, 0.2);
            color: #d4a574;
            transform: translateX(5px);
        }
        
        .sidebar-footer a i {
            width: 24px;
            text-align: center;
            margin-right: 12px;
        }
        
        .main-content {
            flex: 1;
            margin-left: 260px;
            padding: 35px 50px;
            animation: fadeIn 0.6s ease-out;
        }
        
        .page-title {
            margin-bottom: 35px;
            animation: fadeIn 0.6s ease-out;
        }
        
        .page-title h1 {
            font-size: 36px;
            background: linear-gradient(135deg, #d4a574 0%, #f4c794 100%);
            -webkit-background-clip: text;
            -webkit-text-fill-color: transparent;
            background-clip: text;
            margin-bottom: 10px;
            display: flex;
            align-items: center;
            gap: 15px;
        }
        
        .page-title p {
            color: #999;
            font-size: 16px;
        }
        
        .alert {
            background: linear-gradient(135deg, rgba(76, 175, 80, 0.2), rgba(76, 175, 80, 0.1));
            border: 1px solid rgba(76, 175, 80, 0.4);
            color: #81c784;
            padding: 18px 24px;
            border-radius: 12px;
            margin-bottom: 25px;
            display: flex;
            align-items: center;
            gap: 12px;
            animation: fadeIn 0.5s ease-out;
            box-shadow: 0 4px 15px rgba(76, 175, 80, 0.2);
        }
        
        .alert i {
            font-size: 20px;
        }
        
        .stats-row {
            display: grid;
            grid-template-columns: repeat(auto-fit, minmax(250px, 1fr));
            gap: 25px;
            margin-bottom: 35px;
        }
        
        .stat-card {
            background: linear-gradient(135deg, rgba(26, 20, 16, 0.8), rgba(15, 15, 15, 0.8));
            border: 1px solid rgba(212, 165, 116, 0.2);
            border-radius: 16px;
            padding: 25px;
            display: flex;
            align-items: center;
            gap: 20px;
            transition: all 0.4s cubic-bezier(0.4, 0, 0.2, 1);
            animation: fadeIn 0.6s ease-out;
            box-shadow: 0 4px 20px rgba(0, 0, 0, 0.3);
        }
        
        .stat-card:hover {
            transform: translateY(-5px);
            box-shadow: 0 8px 30px rgba(212, 165, 116, 0.2);
            border-color: rgba(212, 165, 116, 0.4);
        }
        
        .stat-icon {
            width: 60px;
            height: 60px;
            border-radius: 12px;
            display: flex;
            align-items: center;
            justify-content: center;
            font-size: 28px;
            flex-shrink: 0;
        }
        
        .stat-icon.done {
            background: linear-gradient(135deg, rgba(76, 175, 80, 0.3), rgba(76, 175, 80, 0.1));
            color: #4caf50;
            animation: glow 2s ease-in-out infinite;
        }
        
        .stat-icon.cooking {
            background: linear-gradient(135deg, rgba(255, 152, 0, 0.3), rgba(255, 152, 0, 0.1));
            color: #ff9800;
        }
        
        .stat-icon.pending {
            background: linear-gradient(135deg, rgba(158, 158, 158, 0.3), rgba(158, 158, 158, 0.1));
            color: #9e9e9e;
        }
        
        .stat-info h3 {
            font-size: 32px;
            color: #fff;
            margin-bottom: 5px;
        }
        
        .stat-info p {
            color: #999;
            font-size: 14px;
        }
        
        .filter-tabs {
            display: flex;
            gap: 15px;
            margin-bottom: 25px;
            flex-wrap: wrap;
        }
        
        .filter-tab {
            padding: 12px 24px;
            background: rgba(26, 20, 16, 0.6);
            border: 1px solid rgba(212, 165, 116, 0.2);
            border-radius: 10px;
            color: #c0c0c0;
            cursor: pointer;
            transition: all 0.3s;
            font-size: 14px;
            font-weight: 500;
        }
        
        .filter-tab:hover {
            background: rgba(212, 165, 116, 0.1);
            border-color: rgba(212, 165, 116, 0.4);
            color: #f4c794;
            transform: translateY(-2px);
        }
        
        .filter-tab.active {
            background: linear-gradient(135deg, rgba(212, 165, 116, 0.3), rgba(212, 165, 116, 0.15));
            border-color: #d4a574;
            color: #f4c794;
            box-shadow: 0 4px 15px rgba(212, 165, 116, 0.3);
        }
        
        .orders-list {
            display: flex;
            flex-direction: column;
            gap: 20px;
        }
        
        .order-card {
            background: linear-gradient(135deg, rgba(26, 20, 16, 0.8), rgba(15, 15, 15, 0.8));
            border: 1px solid rgba(212, 165, 116, 0.2);
            border-radius: 16px;
            padding: 25px;
            transition: all 0.4s cubic-bezier(0.4, 0, 0.2, 1);
            animation: fadeIn 0.6s ease-out;
            box-shadow: 0 4px 20px rgba(0, 0, 0, 0.3);
        }
        
        .order-card:hover {
            transform: translateY(-3px);
            box-shadow: 0 8px 30px rgba(212, 165, 116, 0.2);
            border-color: rgba(212, 165, 116, 0.4);
        }
        
        .order-card.done {
            border-left: 4px solid #4caf50;
            animation: glow 3s ease-in-out infinite;
        }
        
        .order-card.cooking {
            border-left: 4px solid #ff9800;
        }
        
        .order-card.pending {
            border-left: 4px solid #9e9e9e;
        }
        
        .order-header {
            display: flex;
            justify-content: space-between;
            align-items: center;
            margin-bottom: 20px;
            padding-bottom: 15px;
            border-bottom: 1px solid rgba(212, 165, 116, 0.1);
        }
        
        .order-meta {
            display: flex;
            align-items: center;
            gap: 15px;
        }
        
        .table-badge {
            background: linear-gradient(135deg, #d4a574, #f4c794);
            color: #0a0a0a;
            padding: 8px 16px;
            border-radius: 8px;
            font-weight: 700;
            font-size: 16px;
            display: flex;
            align-items: center;
            gap: 8px;
            box-shadow: 0 4px 15px rgba(212, 165, 116, 0.3);
        }
        
        .order-time {
            color: #999;
            font-size: 13px;
        }
        
        .status-badge {
            padding: 8px 16px;
            border-radius: 8px;
            font-size: 13px;
            font-weight: 600;
            text-transform: uppercase;
            letter-spacing: 0.5px;
            display: inline-flex;
            align-items: center;
            gap: 8px;
        }
        
        .status-badge.done {
            background: linear-gradient(135deg, rgba(76, 175, 80, 0.3), rgba(76, 175, 80, 0.2));
            color: #4caf50;
            border: 1px solid rgba(76, 175, 80, 0.5);
            animation: pulse 2s ease-in-out infinite;
        }
        
        .status-badge.cooking {
            background: linear-gradient(135deg, rgba(255, 152, 0, 0.3), rgba(255, 152, 0, 0.2));
            color: #ff9800;
            border: 1px solid rgba(255, 152, 0, 0.5);
        }
        
        .status-badge.pending {
            background: linear-gradient(135deg, rgba(158, 158, 158, 0.3), rgba(158, 158, 158, 0.2));
            color: #9e9e9e;
            border: 1px solid rgba(158, 158, 158, 0.5);
        }
        
        .order-body {
            display: flex;
            justify-content: space-between;
            align-items: center;
            gap: 20px;
        }
        
        .food-info {
            flex: 1;
        }
        
        .food-name {
            font-size: 20px;
            color: #fff;
            margin-bottom: 8px;
            font-weight: 600;
        }
        
        .food-details {
            display: flex;
            gap: 20px;
            color: #999;
            font-size: 14px;
        }
        
        .food-details span {
            display: flex;
            align-items: center;
            gap: 6px;
        }
        
        .btn {
            padding: 12px 24px;
            border: none;
            border-radius: 10px;
            cursor: pointer;
            font-size: 14px;
            font-weight: 600;
            transition: all 0.3s;
            display: inline-flex;
            align-items: center;
            gap: 8px;
        }
        
        .btn-success {
            background: linear-gradient(135deg, #4caf50, #45a049);
            color: white;
            box-shadow: 0 4px 15px rgba(76, 175, 80, 0.3);
        }
        
        .btn-success:hover {
            transform: translateY(-2px);
            box-shadow: 0 6px 20px rgba(76, 175, 80, 0.4);
        }
        
        .btn-success:disabled {
            opacity: 0.5;
            cursor: not-allowed;
            transform: none;
        }
        
        .empty-state {
            text-align: center;
            padding: 60px 20px;
            color: #999;
        }
        
        .empty-state i {
            font-size: 64px;
            margin-bottom: 20px;
            opacity: 0.5;
        }
        
        .empty-state h3 {
            font-size: 24px;
            margin-bottom: 10px;
            color: #c0c0c0;
        }
        
        @media (max-width: 768px) {
            .sidebar {
                width: 100%;
                position: relative;
                height: auto;
            }
            
            .main-content {
                margin-left: 0;
                padding: 20px;
            }
            
            .stats-row {
                grid-template-columns: 1fr;
            }
            
            .order-body {
                flex-direction: column;
                align-items: flex-start;
            }
            
            .btn {
                width: 100%;
                justify-content: center;
            }
        }
    </style>
</head>
<body>
    <div class="container">
        <aside class="sidebar">
            <div class="sidebar-header">
                <i class="fas fa-utensils"></i> Nhân viên
            </div>
            <nav class="sidebar-menu">
                <a href="/views/staff/dashboard.php">
                    <i class="fas fa-table"></i>
                    <span>Chọn bàn</span>
                </a>
                <a href="/views/staff/table_orders.php">
                    <i class="fas fa-list-alt"></i>
                    <span>Danh sách bàn</span>
                </a>
                <a href="/views/staff/my_orders.php" class="active">
                    <i class="fas fa-clipboard-list"></i>
                    <span>Món đã order</span>
                    <?php if ($doneCount > 0): ?>
                        <span class="badge" id="doneItemsBadge"><?= $doneCount ?></span>
                    <?php endif; ?>
                </a>
            </nav>
            <div class="sidebar-footer">
                <a href="/index.php">
                    <i class="fas fa-home"></i>
                    <span>Trang chủ</span>
                </a>
                <a href="/logout.php">
                    <i class="fas fa-sign-out-alt"></i>
                    <span>Đăng xuất</span>
                </a>
            </div>
        </aside>
        
        <main class="main-content">
            <?php if ($message): ?>
                <div class="alert">
                    <i class="fas fa-check-circle"></i>
                    <span><?= htmlspecialchars($message) ?></span>
                </div>
            <?php endif; ?>
            
            <div class="page-title">
                <h1><i class="fas fa-clipboard-list"></i> Món đã order</h1>
                <p>Theo dõi trạng thái các món ăn và phục vụ khách hàng</p>
            </div>
            
            <div class="stats-row">
                <div class="stat-card">
                    <div class="stat-icon done">
                        <i class="fas fa-check-circle"></i>
                    </div>
                    <div class="stat-info">
                        <h3><?= $doneCount ?></h3>
                        <p>Món đã làm xong</p>
                    </div>
                </div>
                
                <div class="stat-card">
                    <div class="stat-icon cooking">
                        <i class="fas fa-fire"></i>
                    </div>
                    <div class="stat-info">
                        <h3><?= $cookingCount ?></h3>
                        <p>Đang nấu</p>
                    </div>
                </div>
                
                <div class="stat-card">
                    <div class="stat-icon pending">
                        <i class="fas fa-clock"></i>
                    </div>
                    <div class="stat-info">
                        <h3><?= $pendingCount ?></h3>
                        <p>Chờ xử lý</p>
                    </div>
                </div>
            </div>
            
            <div class="filter-tabs">
                <div class="filter-tab active" data-filter="all">
                    <i class="fas fa-list"></i> Tất cả (<?= count($myItems) ?>)
                </div>
                <div class="filter-tab" data-filter="done">
                    <i class="fas fa-check-circle"></i> Đã xong (<?= $doneCount ?>)
                </div>
                <div class="filter-tab" data-filter="cooking">
                    <i class="fas fa-fire"></i> Đang nấu (<?= $cookingCount ?>)
                </div>
                <div class="filter-tab" data-filter="pending">
                    <i class="fas fa-clock"></i> Chờ xử lý (<?= $pendingCount ?>)
                </div>
            </div>
            
            <div class="orders-list">
                <?php if (empty($myItems)): ?>
                    <div class="empty-state">
                        <i class="fas fa-inbox"></i>
                        <h3>Chưa có món nào</h3>
                        <p>Bạn chưa order món nào cho khách hàng</p>
                    </div>
                <?php else: ?>
                    <?php foreach ($myItems as $item): ?>
                        <div class="order-card <?= $item['status'] ?>" data-status="<?= $item['status'] ?>">
                            <div class="order-header">
                                <div class="order-meta">
                                    <div class="table-badge">
                                        <i class="fas fa-chair"></i> Bàn <?= htmlspecialchars($item['table_number']) ?>
                                    </div>
                                    <div class="order-time">
                                        <i class="far fa-clock"></i>
                                        <?= date('H:i - d/m/Y', strtotime($item['order_time'])) ?>
                                    </div>
                                </div>
                                <div class="status-badge <?= $item['status'] ?>">
                                    <?php if ($item['status'] == 'done'): ?>
                                        <i class="fas fa-check-circle"></i> Đã xong
                                    <?php elseif ($item['status'] == 'cooking'): ?>
                                        <i class="fas fa-fire"></i> Đang nấu
                                    <?php else: ?>
                                        <i class="fas fa-clock"></i> Chờ xử lý
                                    <?php endif; ?>
                                </div>
                            </div>
                            
                            <div class="order-body">
                                <div class="food-info">
                                    <div class="food-name">
                                        <i class="fas fa-utensils"></i>
                                        <?= htmlspecialchars($item['food_name']) ?>
                                    </div>
                                    <div class="food-details">
                                        <span>
                                            <i class="fas fa-sort-numeric-up"></i>
                                            SL: <?= $item['quantity'] ?>
                                        </span>
                                        <span>
                                            <i class="fas fa-money-bill-wave"></i>
                                            <?= number_format($item['price']) ?> VNĐ
                                        </span>
                                    </div>
                                </div>
                                
                                <div>
                                    <?php if ($item['status'] == 'done'): ?>
                                        <form method="POST" action="mark_served.php" style="display: inline;">
                                            <input type="hidden" name="item_id" value="<?= $item['id'] ?>">
                                            <button type="submit" class="btn btn-success">
                                                <i class="fas fa-check"></i>
                                                Đã phục vụ
                                            </button>
                                        </form>
                                    <?php else: ?>
                                        <button class="btn btn-success" disabled>
                                            <i class="fas fa-hourglass-half"></i>
                                            Chờ bếp làm
                                        </button>
                                    <?php endif; ?>
                                </div>
                            </div>
                        </div>
                    <?php endforeach; ?>
                <?php endif; ?>
            </div>
        </main>
    </div>
    
    <script>
        let lastDoneCount = <?= $doneCount ?>;
        
        async function checkNewDoneItems() {
            try {
                const response = await fetch('../../api/check_done_items.php');
                const data = await response.json();
                
                if (data.success) {
                    const badge = document.getElementById('doneItemsBadge');
                    if (data.done_count > 0) {
                        if (badge) {
                            badge.textContent = data.done_count;
                            badge.style.display = 'inline-block';
                        }
                    } else {
                        if (badge) {
                            badge.style.display = 'none';
                        }
                    }
                    
                    if (data.done_count > lastDoneCount && data.new_items.length > 0) {
                        showNotification(data.new_items);
                        playNotificationSound();
                        lastDoneCount = data.done_count;
                        // Cập nhật lại danh sách món ăn thay vì reload
                        setTimeout(() => {
                            fetch(window.location.href)
                                .then(res => res.text())
                                .then(html => {
                                    const parser = new DOMParser();
                                    const doc = parser.parseFromString(html, 'text/html');
                                    const newOrders = doc.querySelector('.orders-container');
                                    if (newOrders) {
                                        document.querySelector('.orders-container').innerHTML = newOrders.innerHTML;
                                    }
                                });
                        }, 2000);
                    }
                }
            } catch (error) {
                console.error('Error:', error);
            }
        }
        
        function showNotification(items) {
            const notification = document.createElement('div');
            notification.style.cssText = `
                position: fixed;
                top: 20px;
                right: 20px;
                background: linear-gradient(135deg, #4caf50, #45a049);
                color: white;
                padding: 20px 30px;
                border-radius: 12px;
                box-shadow: 0 8px 32px rgba(76, 175, 80, 0.4);
                z-index: 10000;
                max-width: 400px;
                animation: slideInRight 0.5s ease-out;
            `;
            
            let itemsHtml = items.map(item => 
                \`<div style="margin-top: 10px; padding: 10px; background: rgba(255,255,255,0.1); border-radius: 8px;">
                    <strong>\${item.food_name}</strong> - Bàn \${item.table_number}
                </div>\`
            ).join('');
            
            notification.innerHTML = \`
                <div style="display: flex; align-items: center; gap: 15px;">
                    <i class="fas fa-check-circle" style="font-size: 32px;"></i>
                    <div>
                        <h3 style="margin: 0 0 5px 0; font-size: 18px;">Món đã xong!</h3>
                        <p style="margin: 0; font-size: 14px;">Có \${items.length} món mới hoàn thành</p>
                    </div>
                </div>
                \${itemsHtml}
            \`;
            
            document.body.appendChild(notification);
            setTimeout(() => notification.remove(), 5000);
        }
        
        function playNotificationSound() {
            const audio = new Audio('data:audio/wav;base64,UklGRnoGAABXQVZFZm10IBAAAAABAAEAQB8AAEAfAAABAAgAZGF0YQoGAACBhYqFbF1fdJivrJBhNjVgodDbq2EcBj+a2/LDciUFLIHO8tiJNwgZaLvt559NEAxQp+PwtmMcBjiR1/LMeSwFJHfH8N2QQAoUXrTp66hVFApGn+DyvmwhBSuBzvLZiTYIGGS57OihUBELTKXh8bllHAU2jdXvzn0pBSh+zPDajzsKElyx6OyrWBUIQ5zd8sFuJAUuhM/z24k2CBhku+zooVARC0yl4fG5ZRwFNo3V7859KQUofsz');
            audio.play().catch(e => console.log('Sound blocked'));
        }
        
        setInterval(checkNewDoneItems, 10000);
        
        document.querySelectorAll('.filter-tab').forEach(tab => {
            tab.addEventListener('click', function() {
                document.querySelectorAll('.filter-tab').forEach(t => t.classList.remove('active'));
                this.classList.add('active');
                
                const filter = this.dataset.filter;
                const cards = document.querySelectorAll('.order-card');
                
                cards.forEach(card => {
                    if (filter === 'all' || card.dataset.status === filter) {
                        card.style.display = 'block';
                    } else {
                        card.style.display = 'none';
                    }
                });
            });
        });
        
        const style = document.createElement('style');
        style.textContent = \`
            @keyframes slideInRight {
                from { transform: translateX(400px); opacity: 0; }
                to { transform: translateX(0); opacity: 1; }
            }
        \`;
        document.head.appendChild(style);
    </script>
</body>
</html>
