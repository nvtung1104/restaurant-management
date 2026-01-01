<?php
require_once '../../config/database.php';
require_once '../../config/constants.php';
require_once '../../config/auth.php';
require_once '../../models/Order.php';

requireRole(ROLE_KITCHEN);
$user = getCurrentUser();

$orderModel = new Order($conn);

// Lấy tất cả món pending và cooking
$sql = "SELECT oi.*, f.name, o.table_id, t.table_number, o.staff_id, u.fullname as staff_name
        FROM order_items oi 
        JOIN foods f ON oi.food_id = f.id 
        JOIN orders o ON oi.order_id = o.id 
        JOIN tables t ON o.table_id = t.id 
        JOIN users u ON o.staff_id = u.id
        WHERE oi.status IN ('pending', 'cooking')
        ORDER BY oi.status ASC, oi.id ASC";
$pendingItems = $conn->query($sql)->fetchAll(PDO::FETCH_ASSOC);

// Xử lý thông báo
$message = '';
$messageType = '';
if (isset($_GET['msg'])) {
    switch ($_GET['msg']) {
        case 'started':
            $message = 'Đã bắt đầu chế biến món!';
            $messageType = 'success';
            break;
        case 'completed':
            $message = 'Món đã hoàn thành!';
            $messageType = 'success';
            break;
    }
}
if (isset($_GET['error'])) {
    $message = 'Có lỗi xảy ra. Vui lòng thử lại!';
    $messageType = 'error';
}
?>
<!DOCTYPE html>
<html lang="vi">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title>Bếp - Dashboard</title>
    <?php
    // Đảm bảo functions.php đã được load
    if (!function_exists('url')) {
        require_once __DIR__ . '/../../includes/functions.php';
    }
    ?>
    <link rel="stylesheet" href="/assets/css/dashboard.css">
    <link rel="stylesheet" href="/assets/css/responsive.css">">
    <link rel="stylesheet" href="https://cdnjs.cloudflare.com/ajax/libs/font-awesome/6.4.0/css/all.min.css">
    <style>
        .page-header {
            background: linear-gradient(135deg, #1a1410 0%, #2a2420 50%, #1a1410 100%);
            border-radius: 16px;
            padding: 35px 40px;
            margin-bottom: 35px;
            border: 1px solid rgba(255, 107, 53, 0.3);
            box-shadow: 0 8px 32px rgba(0, 0, 0, 0.4), inset 0 1px 0 rgba(255, 255, 255, 0.05);
            display: flex;
            justify-content: space-between;
            align-items: center;
            position: relative;
            overflow: hidden;
            animation: fadeIn 0.6s ease-out;
            width: 100%;
            max-width: none;
        }
        
        .page-header::before {
            content: '';
            position: absolute;
            top: -50%;
            right: -50%;
            width: 200%;
            height: 200%;
            background: radial-gradient(circle, rgba(255, 107, 53, 0.1) 0%, transparent 70%);
            animation: pulse 4s ease-in-out infinite;
        }
        
        .page-header-left {
            position: relative;
            z-index: 1;
        }
        
        .page-header h1 {
            font-size: 32px;
            color: #fff;
            margin: 0 0 12px 0;
            display: flex;
            align-items: center;
            gap: 15px;
            text-shadow: 0 2px 10px rgba(0, 0, 0, 0.5);
        }
        
        .page-header h1 i {
            color: #ff6b35;
            filter: drop-shadow(0 2px 8px rgba(255, 107, 53, 0.6));
        }
        
        .page-header p {
            color: #b0b0b0;
            margin: 0;
            font-size: 15px;
        }
        
        .page-header-right {
            display: flex;
            gap: 18px;
            position: relative;
            z-index: 1;
        }
        
        .stat-badge {
            background: linear-gradient(135deg, rgba(255, 107, 53, 0.2) 0%, rgba(255, 107, 53, 0.1) 100%);
            border: 1px solid rgba(255, 107, 53, 0.4);
            padding: 15px 25px;
            border-radius: 12px;
            display: flex;
            align-items: center;
            gap: 12px;
            box-shadow: 0 4px 15px rgba(0, 0, 0, 0.3);
            transition: all 0.3s;
        }
        
        .stat-badge:hover {
            transform: translateY(-3px);
            box-shadow: 0 6px 20px rgba(255, 107, 53, 0.4);
        }
        
        .stat-badge.cooking {
            background: linear-gradient(135deg, rgba(255, 193, 7, 0.2) 0%, rgba(255, 193, 7, 0.1) 100%);
            border-color: rgba(255, 193, 7, 0.4);
        }
        
        .stat-badge.cooking:hover {
            box-shadow: 0 6px 20px rgba(255, 193, 7, 0.4);
        }
        
        .stat-badge i {
            font-size: 24px;
        }
        
        .stat-badge.pending i {
            color: #ff6b35;
        }
        
        .stat-badge.cooking i {
            color: #ffc107;
        }
        
        .stat-badge .stat-number {
            font-size: 28px;
            font-weight: 800;
        }
        
        .stat-badge.pending .stat-number {
            color: #ff6b35;
        }
        
        .stat-badge.cooking .stat-number {
            color: #ffc107;
        }
        
        .stat-badge .stat-label {
            font-size: 13px;
            color: #a0a0a0;
            font-weight: 600;
        }
        
        .kitchen-table {
            background: linear-gradient(135deg, #1e1e1e 0%, #252525 100%);
            border-radius: 16px;
            overflow: hidden;
            border: 1px solid rgba(255, 107, 53, 0.2);
            box-shadow: 0 8px 32px rgba(0, 0, 0, 0.4);
            animation: fadeIn 0.8s ease-out;
            width: 100%;
            max-width: none;
        }
        
        .kitchen-table table {
            width: 100%;
            border-collapse: collapse;
        }
        
        .kitchen-table thead {
            background: linear-gradient(135deg, #2a2420 0%, #1a1410 100%);
        }
        
        .kitchen-table th {
            padding: 18px 20px;
            text-align: left;
            font-weight: 600;
            color: #ff6b35;
            font-size: 14px;
            text-transform: uppercase;
            letter-spacing: 0.5px;
            border-bottom: 2px solid #333;
        }
        
        .kitchen-table td {
            padding: 18px 20px;
            color: #e0e0e0;
            border-bottom: 1px solid #2a2a2a;
        }
        
        .kitchen-table tbody tr {
            transition: all 0.3s;
        }
        
        .kitchen-table tbody tr:hover {
            background: #252525;
        }
        
        .table-badge {
            display: inline-flex;
            align-items: center;
            gap: 8px;
            background: linear-gradient(135deg, #ff6b35 0%, #f7931e 100%);
            padding: 8px 16px;
            border-radius: 8px;
            color: white;
            font-weight: 700;
            font-size: 16px;
            box-shadow: 0 2px 8px rgba(255, 107, 53, 0.3);
        }
        
        .table-badge i {
            font-size: 18px;
        }
        
        .dish-info {
            display: flex;
            align-items: center;
            gap: 12px;
        }
        
        .dish-icon {
            width: 45px;
            height: 45px;
            border-radius: 10px;
            background: linear-gradient(135deg, #ff6b35 0%, #f7931e 100%);
            display: flex;
            align-items: center;
            justify-content: center;
            color: white;
            font-size: 20px;
        }
        
        .dish-name {
            font-weight: 600;
            color: #fff;
            font-size: 15px;
        }
        
        .quantity-badge {
            display: inline-flex;
            align-items: center;
            gap: 6px;
            background: rgba(255, 107, 53, 0.15);
            padding: 8px 16px;
            border-radius: 20px;
            color: #ff6b35;
            font-weight: 700;
            font-size: 18px;
            border: 1px solid rgba(255, 107, 53, 0.3);
        }
        
        .note-text {
            max-width: 200px;
            overflow: hidden;
            text-overflow: ellipsis;
            white-space: nowrap;
            color: #a0a0a0;
            font-style: italic;
        }
        
        .status-badge {
            display: inline-flex;
            align-items: center;
            gap: 6px;
            padding: 6px 14px;
            border-radius: 20px;
            font-weight: 600;
            font-size: 13px;
        }
        
        .status-pending {
            background: rgba(255, 107, 53, 0.15);
            color: #ff6b35;
            border: 1px solid rgba(255, 107, 53, 0.3);
        }
        
        .status-cooking {
            background: rgba(255, 193, 7, 0.15);
            color: #ffc107;
            border: 1px solid rgba(255, 193, 7, 0.3);
        }
        
        .status-badge i {
            font-size: 10px;
        }
        
        .btn-action {
            padding: 10px 20px;
            border: none;
            border-radius: 8px;
            font-size: 14px;
            font-weight: 600;
            cursor: pointer;
            transition: all 0.3s;
            text-decoration: none;
            display: inline-flex;
            align-items: center;
            gap: 8px;
        }
        
        .btn-start {
            background: linear-gradient(135deg, #ffc107 0%, #ff9800 100%);
            color: #000;
        }
        
        .btn-start:hover {
            transform: translateY(-2px);
            box-shadow: 0 4px 12px rgba(255, 193, 7, 0.4);
        }
        
        .btn-complete {
            background: linear-gradient(135deg, #51cf66 0%, #37b24d 100%);
            color: white;
        }
        
        .btn-complete:hover {
            transform: translateY(-2px);
            box-shadow: 0 4px 12px rgba(81, 207, 102, 0.4);
        }
        
        .empty-state {
            text-align: center;
            padding: 150px 50px;
            background: linear-gradient(135deg, #1e1e1e 0%, #252525 100%);
            border-radius: 16px;
            border: 1px solid rgba(255, 107, 53, 0.2);
            box-shadow: 0 8px 32px rgba(0, 0, 0, 0.3);
            animation: fadeIn 0.8s ease-out;
            width: 100%;
            max-width: none;
            min-height: 600px;
            display: flex;
            flex-direction: column;
            align-items: center;
            justify-content: center;
        }
        
        .empty-state i {
            font-size: 100px;
            color: #ff6b35;
            margin-bottom: 30px;
            filter: drop-shadow(0 4px 15px rgba(255, 107, 53, 0.4));
            animation: pulse 2s ease-in-out infinite;
        }
        
        .empty-state h3 {
            color: #fff;
            margin-bottom: 15px;
            font-size: 28px;
            text-shadow: 0 2px 8px rgba(0, 0, 0, 0.3);
        }
        
        .empty-state p {
            color: #999;
            font-size: 18px;
        }
    </style></head>
<body>    <style>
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
        
        .alert-success {
            background: linear-gradient(135deg, rgba(81, 207, 102, 0.2) 0%, rgba(81, 207, 102, 0.1) 100%);
            color: #51cf66;
            border: 1px solid rgba(81, 207, 102, 0.4);
        }
        
        .alert-error {
            background: linear-gradient(135deg, rgba(255, 107, 107, 0.2) 0%, rgba(255, 107, 107, 0.1) 100%);
            color: #ff6b6b;
            border: 1px solid rgba(255, 107, 107, 0.4);
        }
        
        .alert i {
            font-size: 20px;
        }
        
        .sidebar {
            width: 280px;
            background: linear-gradient(180deg, #1a1410 0%, #0f0f0f 100%);
            color: white;
            border-right: 1px solid rgba(255, 107, 53, 0.2);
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
            border-bottom: 2px solid rgba(255, 107, 53, 0.3);
            font-size: 26px;
            background: linear-gradient(135deg, #ff6b35 0%, #f7931e 100%);
            -webkit-background-clip: text;
            -webkit-text-fill-color: transparent;
            background-clip: text;
            display: flex;
            align-items: center;
            gap: 15px;
            margin: 0;
            text-shadow: 0 2px 10px rgba(255, 107, 53, 0.3);
        }
        
        .sidebar h2 i {
            -webkit-text-fill-color: #ff6b35;
            font-size: 28px;
            filter: drop-shadow(0 2px 8px rgba(255, 107, 53, 0.5));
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
            background: linear-gradient(90deg, transparent, rgba(255, 107, 53, 0.1), transparent);
            transition: left 0.5s;
        }
        
        .sidebar nav a:hover::before {
            left: 100%;
        }
        
        .sidebar nav a:hover {
            background: rgba(255, 107, 53, 0.15);
            border-color: rgba(255, 107, 53, 0.4);
            color: #ff6b35;
            transform: translateX(5px);
            box-shadow: 0 4px 15px rgba(255, 107, 53, 0.2);
        }
        
        .sidebar nav a.active {
            background: linear-gradient(135deg, rgba(255, 107, 53, 0.3) 0%, rgba(255, 107, 53, 0.15) 100%);
            border-color: #ff6b35;
            color: #ff6b35;
            box-shadow: 0 6px 20px rgba(255, 107, 53, 0.3), inset 0 1px 0 rgba(255, 255, 255, 0.1);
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
            background: linear-gradient(180deg, #ff6b35, #f7931e);
            border-radius: 0 4px 4px 0;
            box-shadow: 0 0 10px rgba(255, 107, 53, 0.5);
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
            border-top: 2px solid rgba(255, 107, 53, 0.2);
        }
        
        .nav-bottom a {
            background: rgba(0, 0, 0, 0.4);
        }
        
        .nav-bottom a:hover {
            background: rgba(255, 107, 53, 0.2);
        }
        
        .content {
            margin-left: 280px;
            padding: 35px 50px;
            min-height: 100vh;
            background: transparent;
            animation: fadeIn 0.6s ease-out;
            width: calc(100% - 280px);
        }
    </style>
    
    <div class="dashboard">
        <aside class="sidebar">
            <h2><i class="fas fa-fire-burner"></i> Bếp</h2>
            <nav>
                <a href="dashboard.php" class="active">
                    <i class="fas fa-fire"></i>
                    <span>Món cần nấu</span>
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
            <div class="alert alert-<?= $messageType ?>">
                <i class="fas fa-<?= $messageType == 'success' ? 'check-circle' : 'exclamation-circle' ?>"></i>
                <span><?= htmlspecialchars($message) ?></span>
            </div>
            <?php endif; ?>
            
            <div class="page-header">
                <div class="page-header-left">
                    <h1>
                        <i class="fas fa-fire"></i>
                        Danh sách món cần chế biến
                    </h1>
                    <p>Xin chào, <strong style="color: #ff6b35;"><?= htmlspecialchars($user['fullname']) ?></strong></p>
                </div>
                <div class="page-header-right">
                    <?php
                    $pendingCount = count(array_filter($pendingItems, fn($item) => $item['status'] == 'pending'));
                    $cookingCount = count(array_filter($pendingItems, fn($item) => $item['status'] == 'cooking'));
                    ?>
                    <div class="stat-badge pending">
                        <i class="fas fa-clock"></i>
                        <div>
                            <div class="stat-number"><?= $pendingCount ?></div>
                            <div class="stat-label">Chờ làm</div>
                        </div>
                    </div>
                    <div class="stat-badge cooking">
                        <i class="fas fa-fire"></i>
                        <div>
                            <div class="stat-number"><?= $cookingCount ?></div>
                            <div class="stat-label">Đang làm</div>
                        </div>
                    </div>
                </div>
            </div>
            
            <div class="kitchen-table">
                <table>
                    <thead>
                        <tr>
                            <th><i class="fas fa-chair"></i> Bàn</th>
                            <th><i class="fas fa-utensils"></i> Món</th>
                            <th><i class="fas fa-sort-numeric-up"></i> Số lượng</th>
                            <th><i class="fas fa-comment"></i> Ghi chú</th>
                            <th><i class="fas fa-info-circle"></i> Trạng thái</th>
                            <th><i class="fas fa-cog"></i> Hành động</th>
                        </tr>
                    </thead>
                    <tbody>
                        <?php if (empty($pendingItems)): ?>
                        <tr>
                            <td colspan="6">
                                <div class="empty-state">
                                    <i class="fas fa-check-circle"></i>
                                    <h3>Tất cả món đã hoàn thành!</h3>
                                    <p>Không có món nào cần chế biến</p>
                                </div>
                            </td>
                        </tr>
                        <?php else: ?>
                        <?php foreach ($pendingItems as $item): ?>
                        <tr>
                            <td>
                                <span class="table-badge">
                                    <i class="fas fa-chair"></i>
                                    <?= htmlspecialchars($item['table_number']) ?>
                                </span>
                            </td>
                            <td>
                                <div class="dish-info">
                                    <div class="dish-icon">
                                        <i class="fas fa-utensils"></i>
                                    </div>
                                    <div class="dish-name"><?= htmlspecialchars($item['name']) ?></div>
                                </div>
                            </td>
                            <td>
                                <span class="quantity-badge">
                                    <i class="fas fa-times"></i>
                                    <?= (int)$item['quantity'] ?>
                                </span>
                            </td>
                            <td>
                                <div class="note-text" title="<?= htmlspecialchars($item['note']) ?>">
                                    <?= htmlspecialchars($item['note'] ?: '-') ?>
                                </div>
                            </td>
                            <td>
                                <?php if ($item['status'] == 'pending'): ?>
                                <span class="status-badge status-pending">
                                    <i class="fas fa-circle"></i>
                                    Chờ làm
                                </span>
                                <?php else: ?>
                                <span class="status-badge status-cooking">
                                    <i class="fas fa-circle"></i>
                                    Đang làm
                                </span>
                                <?php endif; ?>
                            </td>
                            <td>
                                <?php if ($item['status'] == 'pending'): ?>
                                <a href="update_status.php?id=<?= $item['id'] ?>&status=cooking" class="btn-action btn-start">
                                    <i class="fas fa-play"></i>
                                    Bắt đầu
                                </a>
                                <?php else: ?>
                                <a href="update_status.php?id=<?= $item['id'] ?>&status=done" class="btn-action btn-complete">
                                    <i class="fas fa-check"></i>
                                    Hoàn thành
                                </a>
                                <?php endif; ?>
                            </td>
                        </tr>
                        <?php endforeach; ?>
                        <?php endif; ?>
                    </tbody>
                </table>
            </div>
        </main>
    </div>
    
    <script>
        // Auto-update kitchen orders every 10 seconds (không reload trang)
        setInterval(() => {
            const scrollPos = window.scrollY;
            fetch(window.location.href)
                .then(res => res.text())
                .then(html => {
                    const parser = new DOMParser();
                    const doc = parser.parseFromString(html, 'text/html');
                    const newTable = doc.querySelector('.orders-table');
                    if (newTable) {
                        document.querySelector('.orders-table').innerHTML = newTable.innerHTML;
                        window.scrollTo(0, scrollPos);
                    }
                })
                .catch(err => console.error('Error updating:', err));
        }, 10000);
    </script>
</body>
</html>
