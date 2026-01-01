<?php
require_once '../../config/database.php';
require_once '../../config/constants.php';
require_once '../../config/auth.php';

requireRole(ROLE_STAFF);
$user = getCurrentUser();

try {
    // Lấy danh sách bàn có order của nhân viên này
    $sql = "SELECT DISTINCT t.id, t.table_number, t.capacity, o.id as order_id, 
            o.created_at, o.status as order_status,
            COUNT(oi.id) as total_items,
            SUM(CASE WHEN oi.status = 'done' THEN 1 ELSE 0 END) as done_items,
            SUM(CASE WHEN oi.status = 'cooking' THEN 1 ELSE 0 END) as cooking_items,
            SUM(CASE WHEN oi.status = 'pending' THEN 1 ELSE 0 END) as pending_items,
            o.total
            FROM tables t
            JOIN orders o ON t.id = o.table_id
            LEFT JOIN order_items oi ON o.id = oi.order_id
            WHERE o.staff_id = :staff_id 
            AND o.status != 'paid'
            GROUP BY t.id, o.id
            ORDER BY t.table_number";
    
    $stmt = $conn->prepare($sql);
    $stmt->execute([':staff_id' => $user['id']]);
    $tables = $stmt->fetchAll(PDO::FETCH_ASSOC);
    
    // Lấy chi tiết món ăn cho mỗi order
    $orderDetails = [];
    foreach ($tables as $table) {
        $sql = "SELECT oi.*, f.name as food_name, f.price
                FROM order_items oi
                JOIN foods f ON oi.food_id = f.id
                WHERE oi.order_id = :order_id
                AND oi.status != 'cancelled'
                ORDER BY oi.created_at DESC";
        $stmt = $conn->prepare($sql);
        $stmt->execute([':order_id' => $table['order_id']]);
        $orderDetails[$table['order_id']] = $stmt->fetchAll(PDO::FETCH_ASSOC);
    }
    
} catch (PDOException $e) {
    $tables = [];
    $orderDetails = [];
}

if (!function_exists('url')) {
    require_once __DIR__ . '/../../includes/functions.php';
}

// Đếm tổng số món đã xong
$totalDone = 0;
foreach ($tables as $table) {
    $totalDone += $table['done_items'];
}
?>
<!DOCTYPE html>
<html lang="vi">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title>Danh sách bàn - Nhân viên</title>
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
            overflow-x: hidden;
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
            transition: all 0.4s;
            border-radius: 12px;
            margin-bottom: 10px;
            border: 1px solid transparent;
        }
        
        .sidebar-menu a:hover {
            background: rgba(212, 165, 116, 0.15);
            border-color: rgba(212, 165, 116, 0.4);
            color: #f4c794;
            transform: translateX(5px);
        }
        
        .sidebar-menu a.active {
            background: linear-gradient(135deg, rgba(212, 165, 116, 0.3), rgba(212, 165, 116, 0.15));
            border-color: #d4a574;
            color: #f4c794;
            box-shadow: 0 6px 20px rgba(212, 165, 116, 0.3);
            font-weight: 600;
        }
        
        .sidebar-menu a i {
            width: 24px;
            text-align: center;
            margin-right: 12px;
        }
        
        .badge {
            background: linear-gradient(135deg, #ff6b6b, #ff5252);
            color: white;
            padding: 4px 10px;
            border-radius: 12px;
            font-size: 11px;
            margin-left: auto;
            font-weight: bold;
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
            margin-bottom: 10px;
        }
        
        .sidebar-footer a:hover {
            background: rgba(212, 165, 116, 0.2);
            color: #d4a574;
        }
        
        .sidebar-footer a i {
            width: 24px;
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
        }
        
        .page-title h1 {
            font-size: 36px;
            background: linear-gradient(135deg, #d4a574 0%, #f4c794 100%);
            -webkit-background-clip: text;
            -webkit-text-fill-color: transparent;
            margin-bottom: 10px;
        }
        
        .page-title p {
            color: #999;
            font-size: 16px;
        }
        
        .tables-grid {
            display: grid;
            grid-template-columns: repeat(auto-fill, minmax(400px, 1fr));
            gap: 25px;
        }
        
        .table-card {
            background: linear-gradient(135deg, rgba(26, 20, 16, 0.8), rgba(15, 15, 15, 0.8));
            border: 1px solid rgba(212, 165, 116, 0.2);
            border-radius: 16px;
            padding: 25px;
            transition: all 0.4s;
            animation: fadeIn 0.6s ease-out;
            box-shadow: 0 4px 20px rgba(0, 0, 0, 0.3);
        }
        
        .table-card:hover {
            transform: translateY(-5px);
            box-shadow: 0 8px 30px rgba(212, 165, 116, 0.2);
            border-color: rgba(212, 165, 116, 0.4);
        }
        
        .table-header {
            display: flex;
            justify-content: space-between;
            align-items: center;
            margin-bottom: 20px;
            padding-bottom: 15px;
            border-bottom: 1px solid rgba(212, 165, 116, 0.1);
        }
        
        .table-number {
            background: linear-gradient(135deg, #d4a574, #f4c794);
            color: #0a0a0a;
            padding: 10px 20px;
            border-radius: 10px;
            font-weight: 700;
            font-size: 20px;
            box-shadow: 0 4px 15px rgba(212, 165, 116, 0.3);
        }
        
        .table-stats {
            display: flex;
            gap: 15px;
            font-size: 13px;
        }
        
        .stat-item {
            display: flex;
            align-items: center;
            gap: 5px;
            padding: 5px 10px;
            border-radius: 6px;
        }
        
        .stat-item.done {
            background: rgba(76, 175, 80, 0.2);
            color: #4caf50;
        }
        
        .stat-item.cooking {
            background: rgba(255, 152, 0, 0.2);
            color: #ff9800;
        }
        
        .stat-item.pending {
            background: rgba(158, 158, 158, 0.2);
            color: #9e9e9e;
        }
        
        .items-list {
            display: flex;
            flex-direction: column;
            gap: 12px;
        }
        
        .item-row {
            display: flex;
            justify-content: space-between;
            align-items: center;
            padding: 12px;
            background: rgba(0, 0, 0, 0.3);
            border-radius: 8px;
            border-left: 3px solid transparent;
        }
        
        .item-row.done {
            border-left-color: #4caf50;
        }
        
        .item-row.cooking {
            border-left-color: #ff9800;
        }
        
        .item-row.pending {
            border-left-color: #9e9e9e;
        }
        
        .item-info {
            flex: 1;
        }
        
        .item-name {
            color: #fff;
            font-weight: 600;
            margin-bottom: 5px;
        }
        
        .item-details {
            color: #999;
            font-size: 13px;
            display: flex;
            gap: 15px;
        }
        
        .item-status {
            padding: 4px 10px;
            border-radius: 6px;
            font-size: 11px;
            font-weight: 600;
            text-transform: uppercase;
        }
        
        .item-status.done {
            background: rgba(76, 175, 80, 0.2);
            color: #4caf50;
        }
        
        .item-status.cooking {
            background: rgba(255, 152, 0, 0.2);
            color: #ff9800;
        }
        
        .item-status.pending {
            background: rgba(158, 158, 158, 0.2);
            color: #9e9e9e;
        }
        
        .table-total {
            margin-top: 15px;
            padding-top: 15px;
            border-top: 1px solid rgba(212, 165, 116, 0.1);
            display: flex;
            justify-content: space-between;
            align-items: center;
            font-size: 18px;
            font-weight: 700;
        }
        
        .table-total .label {
            color: #999;
        }
        
        .table-total .amount {
            color: #d4a574;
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
            
            .tables-grid {
                grid-template-columns: 1fr;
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
                <a href="/views/staff/table_orders.php" class="active">
                    <i class="fas fa-list-alt"></i>
                    <span>Danh sách bàn</span>
                </a>
                <a href="/views/staff/my_orders.php">
                    <i class="fas fa-clipboard-list"></i>
                    <span>Món đã order</span>
                    <?php if ($totalDone > 0): ?>
                        <span class="badge"><?= $totalDone ?></span>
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
            <div class="page-title">
                <h1><i class="fas fa-list-alt"></i> Danh sách bàn</h1>
                <p>Xem chi tiết món ăn của từng bàn</p>
            </div>
            
            <?php if (empty($tables)): ?>
                <div class="empty-state">
                    <i class="fas fa-inbox"></i>
                    <h3>Chưa có bàn nào</h3>
                    <p>Hiện tại không có bàn nào đang order món</p>
                </div>
            <?php else: ?>
                <div class="tables-grid">
                    <?php foreach ($tables as $table): ?>
                        <div class="table-card">
                            <div class="table-header">
                                <div class="table-number">
                                    <i class="fas fa-chair"></i> Bàn <?= $table['table_number'] ?>
                                </div>
                                <div class="table-stats">
                                    <?php if ($table['done_items'] > 0): ?>
                                        <div class="stat-item done">
                                            <i class="fas fa-check-circle"></i>
                                            <?= $table['done_items'] ?>
                                        </div>
                                    <?php endif; ?>
                                    <?php if ($table['cooking_items'] > 0): ?>
                                        <div class="stat-item cooking">
                                            <i class="fas fa-fire"></i>
                                            <?= $table['cooking_items'] ?>
                                        </div>
                                    <?php endif; ?>
                                    <?php if ($table['pending_items'] > 0): ?>
                                        <div class="stat-item pending">
                                            <i class="fas fa-clock"></i>
                                            <?= $table['pending_items'] ?>
                                        </div>
                                    <?php endif; ?>
                                </div>
                            </div>
                            
                            <div class="items-list">
                                <?php if (isset($orderDetails[$table['order_id']])): ?>
                                    <?php foreach ($orderDetails[$table['order_id']] as $item): ?>
                                        <div class="item-row <?= $item['status'] ?>">
                                            <div class="item-info">
                                                <div class="item-name">
                                                    <i class="fas fa-utensils"></i>
                                                    <?= htmlspecialchars($item['food_name']) ?>
                                                </div>
                                                <div class="item-details">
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
                                            <div class="item-status <?= $item['status'] ?>">
                                                <?php if ($item['status'] == 'done'): ?>
                                                    <i class="fas fa-check-circle"></i> Xong
                                                <?php elseif ($item['status'] == 'cooking'): ?>
                                                    <i class="fas fa-fire"></i> Nấu
                                                <?php elseif ($item['status'] == 'served'): ?>
                                                    <i class="fas fa-check-double"></i> Đã phục vụ
                                                <?php else: ?>
                                                    <i class="fas fa-clock"></i> Chờ
                                                <?php endif; ?>
                                            </div>
                                        </div>
                                    <?php endforeach; ?>
                                <?php endif; ?>
                            </div>
                            
                            <div class="table-total">
                                <span class="label">Tổng cộng:</span>
                                <span class="amount"><?= number_format($table['total']) ?> VNĐ</span>
                            </div>
                        </div>
                    <?php endforeach; ?>
                </div>
            <?php endif; ?>
        </main>
    </div>
    
    <script>
        // Auto-update table orders every 10 seconds (không reload trang)
        setInterval(() => {
            const scrollPos = window.scrollY;
            fetch(window.location.href)
                .then(res => res.text())
                .then(html => {
                    const parser = new DOMParser();
                    const doc = parser.parseFromString(html, 'text/html');
                    const newContent = doc.querySelector('.tables-container');
                    if (newContent) {
                        document.querySelector('.tables-container').innerHTML = newContent.innerHTML;
                        window.scrollTo(0, scrollPos);
                    }
                })
                .catch(err => console.error('Error updating:', err));
        }, 10000);
    </script>
</body>
</html>
