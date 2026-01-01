<?php
require_once '../../config/database.php';
require_once '../../config/constants.php';
require_once '../../config/auth.php';

requireRole(ROLE_CASHIER);
$user = getCurrentUser();

// Lấy các bàn đang có khách (có order chưa thanh toán)
$sql = "SELECT o.id as order_id, o.table_id, o.total, o.created_at, o.status,
        t.table_number, t.capacity, u.fullname as staff_name,
        r.customer_name, r.phone, r.people,
        (SELECT COUNT(*) FROM order_items WHERE order_id = o.id) as total_items,
        (SELECT COUNT(*) FROM order_items WHERE order_id = o.id AND status = 'served') as served_items,
        TIMESTAMPDIFF(MINUTE, o.created_at, NOW()) as duration_minutes
        FROM orders o 
        JOIN tables t ON o.table_id = t.id 
        JOIN users u ON o.staff_id = u.id 
        LEFT JOIN reservations r ON o.reservation_id = r.id
        WHERE o.status IN ('pending', 'preparing', 'done')
        ORDER BY t.table_number ASC";
$tables = $conn->query($sql)->fetchAll();
?>
<!DOCTYPE html>
<html lang="vi">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title>Thu ngân - Dashboard</title>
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
            margin-left: 280px;
            padding: 35px 50px;
            min-height: 100vh;
            background: transparent;
            animation: fadeIn 0.6s ease-out;
            width: calc(100% - 280px);
        }
        
        .content header {
            background: linear-gradient(135deg, #1a1410 0%, #2a2420 50%, #1a1410 100%);
            border-radius: 16px;
            padding: 30px 35px;
            margin-bottom: 35px;
            border: 1px solid rgba(212, 165, 116, 0.3);
            box-shadow: 0 8px 32px rgba(0, 0, 0, 0.4), inset 0 1px 0 rgba(255, 255, 255, 0.05);
            position: relative;
            overflow: hidden;
        }
        
        .content header::before {
            content: '';
            position: absolute;
            top: -50%;
            right: -50%;
            width: 200%;
            height: 200%;
            background: radial-gradient(circle, rgba(212, 165, 116, 0.1) 0%, transparent 70%);
            animation: pulse 4s ease-in-out infinite;
        }
        
        .content header h1 {
            position: relative;
            z-index: 1;
            text-shadow: 0 2px 10px rgba(0, 0, 0, 0.5);
        }
        
        .content header p {
            position: relative;
            z-index: 1;
        }
        
        .content header p strong {
            color: #f4c794;
            text-shadow: 0 1px 5px rgba(212, 165, 116, 0.3);
        }
        
        .page-header {
            background: linear-gradient(135deg, #1a1410 0%, #2a2420 50%, #1a1410 100%);
            border-radius: 16px;
            padding: 35px 40px;
            margin-bottom: 35px;
            border: 1px solid rgba(212, 165, 116, 0.3);
            box-shadow: 0 8px 32px rgba(0, 0, 0, 0.4), inset 0 1px 0 rgba(255, 255, 255, 0.05);
            position: relative;
            overflow: hidden;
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
            background: radial-gradient(circle, rgba(212, 165, 116, 0.1) 0%, transparent 70%);
            animation: pulse 4s ease-in-out infinite;
        }
        
        .page-header-content {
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
            color: #d4a574;
            filter: drop-shadow(0 2px 8px rgba(212, 165, 116, 0.6));
        }
        
        .page-header p {
            color: #b0b0b0;
            margin: 0;
            font-size: 15px;
        }
        
        .page-header p strong {
            color: #f4c794;
            font-weight: 600;
            text-shadow: 0 1px 5px rgba(212, 165, 116, 0.3);
        }
        
        .orders-container {
            animation: fadeIn 0.8s ease-out;
            background: linear-gradient(135deg, #1e1e1e 0%, #252525 100%);
            border-radius: 16px;
            padding: 30px;
            border: 1px solid rgba(212, 165, 116, 0.2);
            box-shadow: 0 8px 32px rgba(0, 0, 0, 0.4);
        }
        
        .orders-header {
            display: flex;
            justify-content: space-between;
            align-items: center;
            margin-bottom: 25px;
            padding-bottom: 20px;
            border-bottom: 1px solid rgba(212, 165, 116, 0.2);
        }
        
        .orders-header h2 {
            font-size: 22px;
            color: #fff;
            display: flex;
            align-items: center;
            gap: 12px;
            margin: 0;
        }
        
        .orders-header h2 i {
            color: #d4a574;
        }
        
        .orders-count {
            background: linear-gradient(135deg, rgba(212, 165, 116, 0.2) 0%, rgba(212, 165, 116, 0.1) 100%);
            padding: 8px 20px;
            border-radius: 20px;
            color: #d4a574;
            font-weight: 700;
            border: 1px solid rgba(212, 165, 116, 0.3);
            display: flex;
            align-items: center;
            gap: 8px;
        }
        
        .data-table {
            border-radius: 12px;
            overflow: hidden;
        }
        
        .order-id {
            background: linear-gradient(135deg, rgba(212, 165, 116, 0.2) 0%, rgba(212, 165, 116, 0.1) 100%);
            padding: 6px 14px;
            border-radius: 20px;
            color: #d4a574;
            font-weight: 700;
            border: 1px solid rgba(212, 165, 116, 0.3);
            display: inline-block;
        }
        
        .table-badge {
            display: inline-flex;
            align-items: center;
            gap: 8px;
            background: linear-gradient(135deg, #d4a574 0%, #8b4513 100%);
            padding: 8px 16px;
            border-radius: 8px;
            color: white;
            font-weight: 700;
            box-shadow: 0 2px 8px rgba(212, 165, 116, 0.3);
        }
        
        .empty-state {
            text-align: center;
            padding: 150px 50px;
            background: linear-gradient(135deg, #1e1e1e 0%, #252525 100%);
            border-radius: 16px;
            border: 1px solid rgba(212, 165, 116, 0.2);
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
            color: #d4a574;
            margin-bottom: 30px;
            filter: drop-shadow(0 4px 15px rgba(212, 165, 116, 0.4));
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
        
        .orders-grid {
            display: grid;
            grid-template-columns: repeat(auto-fill, minmax(320px, 1fr));
            gap: 25px;
            animation: fadeIn 0.8s ease-out;
            width: 100%;
        }
        
        .table-card {
            background: linear-gradient(135deg, #1e1e1e 0%, #252525 100%);
            border-radius: 16px;
            padding: 25px;
            border: 1px solid rgba(212, 165, 116, 0.2);
            transition: all 0.4s cubic-bezier(0.4, 0, 0.2, 1);
            position: relative;
            overflow: hidden;
            box-shadow: 0 4px 20px rgba(0, 0, 0, 0.3);
            cursor: pointer;
        }
        
        .table-card:hover {
            transform: translateY(-8px) scale(1.02);
            box-shadow: 0 12px 40px rgba(212, 165, 116, 0.3);
            border-color: rgba(212, 165, 116, 0.5);
        }
        
        .status-badge {
            position: absolute;
            top: 15px;
            right: 15px;
            padding: 6px 14px;
            border-radius: 20px;
            font-size: 12px;
            font-weight: 700;
            display: flex;
            align-items: center;
            gap: 6px;
            box-shadow: 0 2px 8px rgba(0, 0, 0, 0.3);
        }
        
        .status-ready {
            background: linear-gradient(135deg, #4caf50, #66bb6a);
            color: white;
            animation: pulse 2s ease-in-out infinite;
        }
        
        .status-eating {
            background: linear-gradient(135deg, #2196f3, #42a5f5);
            color: white;
        }
        
        .table-number-big {
            text-align: center;
            margin-bottom: 20px;
            padding-bottom: 20px;
            border-bottom: 1px solid rgba(212, 165, 116, 0.2);
        }
        
        .table-number-big i {
            font-size: 48px;
            color: #d4a574;
            display: block;
            margin-bottom: 10px;
            filter: drop-shadow(0 2px 8px rgba(212, 165, 116, 0.4));
        }
        
        .table-number-big span {
            font-size: 24px;
            font-weight: 800;
            color: #fff;
            text-shadow: 0 2px 8px rgba(0, 0, 0, 0.3);
        }
        
        .customer-info {
            margin-bottom: 20px;
        }
        
        .info-item {
            display: flex;
            align-items: center;
            gap: 12px;
            padding: 10px;
            color: #d0d0d0;
            font-size: 14px;
            border-radius: 8px;
            transition: all 0.3s;
        }
        
        .info-item:hover {
            background: rgba(212, 165, 116, 0.08);
        }
        
        .info-item i {
            width: 20px;
            color: #d4a574;
            text-align: center;
        }
        
        .time-info {
            background: rgba(0, 0, 0, 0.3);
            border-radius: 12px;
            padding: 15px;
            margin-bottom: 15px;
            display: flex;
            align-items: center;
            gap: 15px;
        }
        
        .time-icon {
            width: 50px;
            height: 50px;
            background: linear-gradient(135deg, rgba(212, 165, 116, 0.3), rgba(212, 165, 116, 0.1));
            border-radius: 50%;
            display: flex;
            align-items: center;
            justify-content: center;
            font-size: 24px;
            color: #d4a574;
        }
        
        .time-details {
            flex: 1;
        }
        
        .time-duration {
            font-size: 20px;
            font-weight: 700;
            color: #fff;
            margin-bottom: 4px;
        }
        
        .time-start {
            font-size: 13px;
            color: #999;
        }
        
        .table-total {
            background: linear-gradient(135deg, rgba(212, 165, 116, 0.2), rgba(212, 165, 116, 0.1));
            border: 2px solid rgba(212, 165, 116, 0.4);
            border-radius: 12px;
            padding: 15px;
            text-align: center;
            margin-bottom: 15px;
        }
        
        .total-label {
            color: #999;
            font-size: 12px;
            margin-bottom: 6px;
            text-transform: uppercase;
            letter-spacing: 1px;
        }
        
        .total-value {
            color: #d4a574;
            font-size: 24px;
            font-weight: 800;
            text-shadow: 0 2px 8px rgba(212, 165, 116, 0.4);
        }
        
        .progress-info {
            background: rgba(0, 0, 0, 0.2);
            border-radius: 10px;
            padding: 12px;
        }
        
        .progress-text {
            display: flex;
            align-items: center;
            gap: 8px;
            color: #d0d0d0;
            font-size: 13px;
            margin-bottom: 8px;
        }
        
        .progress-text i {
            color: #d4a574;
        }
        
        .progress-bar-container {
            height: 6px;
            background: rgba(255, 255, 255, 0.1);
            border-radius: 3px;
            overflow: hidden;
        }
        
        .progress-bar-fill {
            height: 100%;
            background: linear-gradient(90deg, #d4a574, #f4c794);
            border-radius: 3px;
            transition: width 0.5s;
        }
        
        .order-card::before {
            content: '';
            position: absolute;
            top: 0;
            left: 0;
            width: 5px;
            height: 100%;
            background: linear-gradient(180deg, #d4a574 0%, #8b4513 100%);
            box-shadow: 0 0 15px rgba(212, 165, 116, 0.5);
        }
        
        .order-card::after {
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
        
        .order-card:hover {
            transform: translateY(-8px) scale(1.02);
            box-shadow: 0 12px 40px rgba(212, 165, 116, 0.3), 0 0 0 1px rgba(212, 165, 116, 0.4);
            border-color: rgba(212, 165, 116, 0.5);
        }
        
        .order-card:hover::after {
            opacity: 1;
        }
        
        .order-header {
            display: flex;
            justify-content: space-between;
            align-items: center;
            margin-bottom: 22px;
            padding-bottom: 18px;
            border-bottom: 1px solid rgba(212, 165, 116, 0.2);
            position: relative;
            z-index: 1;
        }
        
        .order-number {
            font-size: 22px;
            font-weight: 700;
            color: #d4a574;
            display: flex;
            align-items: center;
            gap: 12px;
        }
        
        .order-number i {
            background: rgba(212, 165, 116, 0.15);
            padding: 10px;
            border-radius: 10px;
            filter: drop-shadow(0 2px 6px rgba(212, 165, 116, 0.4));
        }
        
        .table-number {
            background: linear-gradient(135deg, #d4a574 0%, #8b4513 100%);
            padding: 10px 18px;
            border-radius: 20px;
            color: white;
            font-weight: 700;
            display: flex;
            align-items: center;
            gap: 8px;
            box-shadow: 0 2px 8px rgba(212, 165, 116, 0.3);
            font-size: 15px;
        }
        
        .order-info {
            display: flex;
            flex-direction: column;
            gap: 14px;
            margin-bottom: 24px;
            position: relative;
            z-index: 1;
        }
        
        .info-row {
            display: grid;
            grid-template-columns: 30px 1fr auto;
            align-items: center;
            gap: 12px;
            color: #d0d0d0;
            padding: 10px;
            border-radius: 8px;
            transition: all 0.3s;
            font-size: 14px;
        }
        
        .info-row:hover {
            background: rgba(212, 165, 116, 0.08);
            transform: translateX(5px);
        }
        
        .info-row i {
            width: 24px;
            color: #d4a574;
            text-align: center;
            font-size: 18px;
        }
        
        .info-value {
            color: #fff;
            font-weight: 600;
            text-shadow: 0 1px 3px rgba(0, 0, 0, 0.3);
            text-align: right;
        }
        

        
        .order-actions {
            position: relative;
            z-index: 1;
        }
        
        .order-actions .btn {
            width: 100%;
            justify-content: center;
            font-size: 16px;
            padding: 14px 24px;
        }
        
        @media (max-width: 768px) {
            .orders-grid {
                grid-template-columns: 1fr;
            }
            
            .sidebar {
                width: 250px;
            }
            
            .content {
                margin-left: 250px;
                padding: 20px;
            }
        }
    </style>

</head>
<body>    <div class="dashboard">
        <aside class="sidebar">
            <h2><i class="fas fa-cash-register"></i> Thu ngân</h2>
            <nav>
                <a href="dashboard.php" class="active">
                    <i class="fas fa-receipt"></i>
                    <span>Thanh toán</span>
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
                <div class="page-header-content">
                    <h1>
                        <i class="fas fa-cash-register"></i>
                        Bàn sẵn sàng thanh toán
                    </h1>
                    <p>Xin chào, <strong style="color: #f4c794;"><?= htmlspecialchars($user['fullname']) ?></strong> - 
                    <span style="color: #2196f3; font-weight: 600;">
                        <i class="fas fa-chair"></i> <?= count($tables) ?> bàn đang có khách
                    </span>
                    </p>
                </div>
            </div>
            
            <?php if (empty($tables)): ?>
            <div class="empty-state">
                <i class="fas fa-chair"></i>
                <h3>Không có bàn nào đang sử dụng</h3>
                <p>Chờ khách đến và order</p>
            </div>
            <?php else: ?>
            <div class="orders-grid">
                <?php foreach ($tables as $table): ?>
                    <?php 
                    $hours = floor($table['duration_minutes'] / 60);
                    $minutes = $table['duration_minutes'] % 60;
                    $allServed = $table['served_items'] == $table['total_items'];
                    ?>
                <div class="table-card" onclick="loadCheckout(<?= $table['order_id'] ?>)">
                    <!-- Badge trạng thái -->
                    <?php if ($allServed): ?>
                    <div class="status-badge status-ready">
                        <i class="fas fa-check-circle"></i>
                        Sẵn sàng
                    </div>
                    <?php else: ?>
                    <div class="status-badge status-eating">
                        <i class="fas fa-utensils"></i>
                        Đang ăn
                    </div>
                    <?php endif; ?>
                    
                    <!-- Số bàn lớn -->
                    <div class="table-number-big">
                        <i class="fas fa-chair"></i>
                        <span>Bàn <?= $table['table_number'] ?></span>
                    </div>
                    
                    <!-- Thông tin khách -->
                    <div class="customer-info">
                        <?php if ($table['customer_name']): ?>
                        <div class="info-item">
                            <i class="fas fa-user"></i>
                            <span><?= htmlspecialchars($table['customer_name']) ?></span>
                        </div>
                        <?php endif; ?>
                        
                        <?php if ($table['phone']): ?>
                        <div class="info-item">
                            <i class="fas fa-phone"></i>
                            <span><?= htmlspecialchars($table['phone']) ?></span>
                        </div>
                        <?php endif; ?>
                        
                        <div class="info-item">
                            <i class="fas fa-users"></i>
                            <span><?= $table['people'] ?? $table['capacity'] ?> người</span>
                        </div>
                    </div>
                    
                    <!-- Thời gian -->
                    <div class="time-info">
                        <div class="time-icon">
                            <i class="fas fa-clock"></i>
                        </div>
                        <div class="time-details">
                            <div class="time-duration">
                                <?php if ($hours > 0): ?>
                                    <?= $hours ?> giờ <?= $minutes ?> phút
                                <?php else: ?>
                                    <?= $minutes ?> phút
                                <?php endif; ?>
                            </div>
                            <div class="time-start">
                                Từ <?= date('H:i', strtotime($table['created_at'])) ?>
                            </div>
                        </div>
                    </div>
                    
                    <!-- Tổng tiền -->
                    <div class="table-total">
                        <div class="total-label">Tổng tiền</div>
                        <div class="total-value"><?= number_format($table['total']) ?> VNĐ</div>
                    </div>
                    
                    <!-- Tiến độ món ăn -->
                    <div class="progress-info">
                        <div class="progress-text">
                            <i class="fas fa-utensils"></i>
                            <?= $table['served_items'] ?>/<?= $table['total_items'] ?> món đã phục vụ
                        </div>
                        <div class="progress-bar-container">
                            <div class="progress-bar-fill" style="width: <?= ($table['served_items'] / $table['total_items']) * 100 ?>%"></div>
                        </div>
                    </div>
                </div>
                <?php endforeach; ?>
            </div>
            <?php endif; ?>
        </main>
    </div>
    
    <script>
        let currentView = 'tables'; // 'tables' hoặc 'checkout'
        let currentOrderId = null;
        
        // Function để toggle QR code
        function toggleQR(show) {
            var qr = document.getElementById('qrCodeSection');
            if (qr) {
                qr.style.display = show ? 'block' : 'none';
            }
        }
        
        // Load trang checkout
        function loadCheckout(orderId) {
            window.location.hash = `order-${orderId}`;
            currentView = 'checkout';
            currentOrderId = orderId;
            
            const content = document.querySelector('.content');
            
            // Lưu vị trí scroll
            const scrollPos = window.scrollY;
            
            content.innerHTML = '<div class="loading"><i class="fas fa-spinner fa-spin"></i><p>Đang tải...</p></div>';
            
            fetch(`api_checkout.php?order_id=${orderId}`)
                .then(res => res.text())
                .then(html => {
                    content.innerHTML = html;
                    // Khôi phục vị trí scroll
                    window.scrollTo(0, scrollPos);
                })
                .catch(err => {
                    content.innerHTML = '<div class="empty-state"><i class="fas fa-exclamation-triangle"></i><h3>Lỗi tải dữ liệu</h3></div>';
                });
        }
        
        // Load danh sách bàn (không reload trang)
        function loadTables() {
            currentView = 'tables';
            currentOrderId = null;
            
            // Lưu vị trí scroll
            const scrollPos = window.scrollY;
            
            fetch('api_tables.php')
                .then(res => res.json())
                .then(data => {
                    if (data.success) {
                        updateTablesView(data.tables);
                        // Khôi phục vị trí scroll
                        window.scrollTo(0, scrollPos);
                    }
                })
                .catch(err => {
                    console.error('Error loading tables:', err);
                });
        }
        
        // Cập nhật view danh sách bàn
        function updateTablesView(tables) {
            const content = document.querySelector('.content');
            
            if (tables.length === 0) {
                content.innerHTML = `
                    <div class="page-header">
                        <div class="page-header-content">
                            <h1><i class="fas fa-chair"></i> Bàn sẵn sàng thanh toán</h1>
                            <p>Xin chào, <strong style="color: #f4c794;"><?= htmlspecialchars($user['fullname']) ?></strong> - 
                            <span style="color: #2196f3; font-weight: 600;">
                                <i class="fas fa-chair"></i> 0 bàn đang có khách
                            </span>
                            </p>
                        </div>
                    </div>
                    <div class="empty-state">
                        <i class="fas fa-check-circle"></i>
                        <h3>Không có bàn nào đang sử dụng</h3>
                        <p>Chờ khách đến và order</p>
                    </div>
                `;
                return;
            }
            
            let html = `
                <div class="page-header">
                    <div class="page-header-content">
                        <h1><i class="fas fa-chair"></i> Bàn sẵn sàng thanh toán</h1>
                        <p>Xin chào, <strong style="color: #f4c794;"><?= htmlspecialchars($user['fullname']) ?></strong> - 
                        <span style="color: #2196f3; font-weight: 600;">
                            <i class="fas fa-chair"></i> ${tables.length} bàn đang có khách
                        </span>
                        </p>
                    </div>
                </div>
                <div class="orders-grid">
            `;
            
            tables.forEach(table => {
                const hours = Math.floor(table.duration_minutes / 60);
                const minutes = table.duration_minutes % 60;
                const timeStr = hours > 0 ? `${hours} giờ ${minutes} phút` : `${minutes} phút`;
                const allServed = table.served_items == table.total_items;
                
                html += `
                    <div class="table-card" onclick="loadCheckout(${table.order_id})">
                        <div class="status-badge ${allServed ? 'status-ready' : 'status-eating'}">
                            <i class="fas ${allServed ? 'fa-check-circle' : 'fa-utensils'}"></i>
                            ${allServed ? 'Sẵn sàng' : 'Đang ăn'}
                        </div>
                        
                        <div class="table-number-big">
                            <i class="fas fa-chair"></i>
                            <span>Bàn ${table.table_number}</span>
                        </div>
                        
                        <div class="customer-info">
                            ${table.customer_name ? `<div class="info-item"><i class="fas fa-user"></i><span>${table.customer_name}</span></div>` : ''}
                            ${table.phone ? `<div class="info-item"><i class="fas fa-phone"></i><span>${table.phone}</span></div>` : ''}
                            <div class="info-item"><i class="fas fa-users"></i><span>${table.people || table.capacity} người</span></div>
                        </div>
                        
                        <div class="time-info">
                            <div class="time-icon"><i class="fas fa-clock"></i></div>
                            <div class="time-details">
                                <div class="time-duration">${timeStr}</div>
                                <div class="time-start">Từ ${new Date(table.created_at).toLocaleTimeString('vi-VN', {hour: '2-digit', minute: '2-digit'})}</div>
                            </div>
                        </div>
                        
                        <div class="table-total">
                            <div class="total-label">TỔNG TIỀN</div>
                            <div class="total-value">${new Intl.NumberFormat('vi-VN').format(table.total)} VNĐ</div>
                        </div>
                        
                        <div class="progress-info">
                            <div class="progress-text">
                                <i class="fas fa-utensils"></i>
                                ${table.served_items}/${table.total_items} món đã phục vụ
                            </div>
                            <div class="progress-bar-container">
                                <div class="progress-bar-fill" style="width: ${(table.served_items / table.total_items) * 100}%"></div>
                            </div>
                        </div>
                    </div>
                `;
            });
            
            html += '</div>';
            content.innerHTML = html;
        }
        
        // Xử lý hash change
        window.addEventListener('hashchange', function() {
            if (window.location.hash === '') {
                // Quay về trang chính
                loadTables();
            } else if (window.location.hash.startsWith('#order-')) {
                // Load checkout
                const orderId = window.location.hash.replace('#order-', '');
                if (currentOrderId != orderId) {
                    loadCheckout(orderId);
                }
            }
        });
        
        // Load khi trang vừa mở
        window.addEventListener('DOMContentLoaded', function() {
            if (window.location.hash.startsWith('#order-')) {
                const orderId = window.location.hash.replace('#order-', '');
                loadCheckout(orderId);
            }
        });
        
        // Auto refresh every 15 seconds (không reload trang, chỉ cập nhật dữ liệu)
        setInterval(() => {
            if (currentView === 'tables') {
                // Cập nhật danh sách bàn
                loadTables();
            } else if (currentView === 'checkout' && currentOrderId) {
                // Lưu trạng thái phương thức thanh toán hiện tại
                const selectedMethod = document.querySelector('input[name="payment_method"]:checked');
                const currentMethod = selectedMethod ? selectedMethod.value : null;
                
                // Cập nhật trang checkout (giữ vị trí scroll)
                const scrollPos = window.scrollY;
                fetch(`api_checkout.php?order_id=${currentOrderId}`)
                    .then(res => res.text())
                    .then(html => {
                        document.querySelector('.content').innerHTML = html;
                        window.scrollTo(0, scrollPos);
                        
                        // Khôi phục phương thức thanh toán đã chọn
                        if (currentMethod) {
                            const radio = document.getElementById('payment_' + currentMethod);
                            if (radio) {
                                radio.checked = true;
                                if (currentMethod === 'transfer') {
                                    toggleQR(true);
                                }
                            }
                        }
                    });
            }
        }, 15000);
    </script>
    
    <style>
        .loading {
            text-align: center;
            padding: 100px 20px;
            color: #d4a574;
        }
        
        .loading i {
            font-size: 48px;
            animation: spin 1s linear infinite;
            margin-bottom: 15px;
        }
        
        @keyframes spin {
            from { transform: rotate(0deg); }
            to { transform: rotate(360deg); }
        }
        
        /* Modal thông báo thanh toán thành công */
        .payment-success-modal {
            display: none;
            position: fixed;
            top: 0;
            left: 0;
            width: 100%;
            height: 100%;
            background: rgba(0, 0, 0, 0.8);
            z-index: 10000;
            justify-content: center;
            align-items: center;
            animation: fadeIn 0.3s ease-out;
        }
        
        .payment-success-modal.show {
            display: flex;
        }
        
        .success-modal-content {
            background: linear-gradient(135deg, #1e1e1e, #252525);
            border: 2px solid #d4a574;
            border-radius: 20px;
            padding: 40px;
            max-width: 450px;
            width: 90%;
            text-align: center;
            box-shadow: 0 10px 40px rgba(212, 165, 116, 0.5);
            animation: slideUp 0.4s ease-out;
            position: relative;
        }
        
        @keyframes slideUp {
            from {
                opacity: 0;
                transform: translateY(50px);
            }
            to {
                opacity: 1;
                transform: translateY(0);
            }
        }
        
        .success-icon {
            width: 100px;
            height: 100px;
            margin: 0 auto 20px;
            background: linear-gradient(135deg, #4caf50, #45a049);
            border-radius: 50%;
            display: flex;
            align-items: center;
            justify-content: center;
            animation: scaleIn 0.5s ease-out;
        }
        
        @keyframes scaleIn {
            0% {
                transform: scale(0);
            }
            50% {
                transform: scale(1.1);
            }
            100% {
                transform: scale(1);
            }
        }
        
        .success-icon i {
            font-size: 60px;
            color: white;
        }
        
        .success-title {
            color: #d4a574;
            font-size: 28px;
            font-weight: bold;
            margin-bottom: 15px;
        }
        
        .success-message {
            color: #e0e0e0;
            font-size: 18px;
            margin-bottom: 10px;
        }
        
        .success-amount {
            color: #4caf50;
            font-size: 24px;
            font-weight: bold;
            margin: 15px 0;
        }
        
        .success-button {
            background: linear-gradient(135deg, #d4a574, #f4c794);
            color: #000;
            border: none;
            padding: 15px 40px;
            border-radius: 10px;
            font-size: 16px;
            font-weight: bold;
            cursor: pointer;
            margin-top: 25px;
            transition: all 0.3s;
        }
        
        .success-button:hover {
            transform: translateY(-2px);
            box-shadow: 0 6px 20px rgba(212, 165, 116, 0.5);
        }
    </style>
    
    <!-- Modal thông báo thanh toán thành công -->
    <div id="paymentSuccessModal" class="payment-success-modal">
        <div class="success-modal-content">
            <div class="success-icon">
                <i class="fas fa-check"></i>
            </div>
            <h2 class="success-title">Thanh toán thành công!</h2>
            <p class="success-message">Đơn hàng đã được thanh toán thành công</p>
            <p class="success-message" id="paymentMethodText" style="color: #d4a574; font-weight: bold;"></p>
            <div class="success-amount" id="successAmount"></div>
            <button class="success-button" onclick="closeSuccessModal()">
                <i class="fas fa-check-circle"></i> Đóng
            </button>
        </div>
    </div>
    
    <script>
        // Hàm xử lý thanh toán
        function submitPayment(e, orderId, totalAmount) {
            e.preventDefault();
            
            const formData = new FormData(e.target);
            const paymentMethod = formData.get('payment_method');
            formData.append('order_id', orderId);
            
            // Kiểm tra nếu chưa chọn phương thức thanh toán
            if (!paymentMethod) {
                alert('Vui lòng chọn phương thức thanh toán');
                return false;
            }
            
            // Hiển thị loading
            const submitButton = e.target.querySelector('button[type="submit"]');
            const originalText = submitButton.innerHTML;
            submitButton.disabled = true;
            submitButton.innerHTML = '<i class="fas fa-spinner fa-spin"></i> Đang xử lý...';
            
            fetch('api_process_payment.php', {
                method: 'POST',
                body: formData
            })
            .then(res => {
                if (!res.ok) {
                    throw new Error('HTTP error! status: ' + res.status);
                }
                return res.json();
            })
            .then(data => {
                if (data.success) {
                    // Hiển thị modal thông báo thành công
                    showSuccessModal(totalAmount, paymentMethod);
                } else {
                    alert('Lỗi: ' + (data.message || 'Thanh toán thất bại'));
                    submitButton.disabled = false;
                    submitButton.innerHTML = originalText;
                }
            })
            .catch(error => {
                console.error('Error:', error);
                alert('Có lỗi xảy ra khi thanh toán. Vui lòng thử lại.');
                submitButton.disabled = false;
                submitButton.innerHTML = originalText;
            });
            
            return false;
        }
        
        let modalTimeout = null;
        
        function showSuccessModal(amount, paymentMethod) {
            const modal = document.getElementById('paymentSuccessModal');
            if (!modal) {
                alert('Thanh toán thành công!');
                window.location.hash = '';
                if (typeof loadTables === 'function') {
                    loadTables();
                }
                return;
            }
            
            const amountElement = document.getElementById('successAmount');
            const methodElement = document.getElementById('paymentMethodText');
            
            if (amountElement) {
                amountElement.textContent = number_format(amount) + ' VNĐ';
            }
            
            if (methodElement) {
                const methodNames = {
                    'cash': 'Tiền mặt',
                    'card': 'Thẻ',
                    'transfer': 'Chuyển khoản',
                    'momo': 'MoMo'
                };
                methodElement.textContent = 'Phương thức: ' + (methodNames[paymentMethod] || paymentMethod);
            }
            
            modal.classList.add('show');
            
            // Tự động đóng sau 5 giây
            if (modalTimeout) clearTimeout(modalTimeout);
            modalTimeout = setTimeout(() => {
                closeSuccessModal();
            }, 5000);
        }
        
        function closeSuccessModal() {
            const modal = document.getElementById('paymentSuccessModal');
            if (modal) {
                modal.classList.remove('show');
            }
            
            if (modalTimeout) {
                clearTimeout(modalTimeout);
                modalTimeout = null;
            }
            
            setTimeout(() => {
                window.location.hash = '';
                if (typeof loadTables === 'function') {
                    loadTables();
                }
            }, 300);
        }
        
        function number_format(number) {
            return number.toString().replace(/\B(?=(\d{3})+(?!\d))/g, ",");
        }
        
        // Event delegation cho form submit
        document.addEventListener('submit', function(e) {
            const form = e.target;
            if (form.id === 'paymentForm') {
                const orderId = form.getAttribute('data-order-id');
                const totalAmount = parseFloat(form.getAttribute('data-total'));
                if (orderId && totalAmount) {
                    e.preventDefault();
                    submitPayment(e, orderId, totalAmount);
                }
            }
        });
        
        // Đóng modal khi click ra ngoài
        document.addEventListener('click', function(e) {
            const modal = document.getElementById('paymentSuccessModal');
            if (modal && modal.classList.contains('show') && e.target === modal) {
                closeSuccessModal();
            }
        });
    </script>
</body>
</html>

