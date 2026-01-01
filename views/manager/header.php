<?php
// Đảm bảo functions.php đã được load
if (!function_exists('url')) {
    require_once __DIR__ . '/../../includes/functions.php';
}

if (!isset($pageTitle)) {
    $pageTitle = 'Quản lý';
}
?>
<!DOCTYPE html>
<html lang="vi">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title><?= $pageTitle ?> - <?= SITE_NAME ?></title>
    <link rel="stylesheet" href="/assets/css/dashboard.css">
    <link rel="stylesheet" href="/assets/css/page-header.css">
    <link rel="stylesheet" href="/assets/css/manager.css">
    <link rel="stylesheet" href="https://cdnjs.cloudflare.com/ajax/libs/font-awesome/6.4.0/css/all.min.css">
    <style>
        @keyframes fadeIn {
            from { opacity: 0; transform: translateY(20px); }
            to { opacity: 1; transform: translateY(0); }
        }
        
        @keyframes pulse {
            0%, 100% { transform: scale(1); }
            50% { transform: scale(1.05); }
        }
        
        .page-header {
            background: linear-gradient(135deg, #1a1410 0%, #2a2420 50%, #1a1410 100%);
            border-radius: 16px;
            padding: 30px 35px;
            margin-bottom: 35px;
            border: 1px solid rgba(212, 165, 116, 0.3);
            box-shadow: 0 8px 32px rgba(0, 0, 0, 0.4), inset 0 1px 0 rgba(255, 255, 255, 0.05);
            display: flex;
            justify-content: space-between;
            align-items: center;
            position: relative;
            overflow: hidden;
            animation: fadeIn 0.6s ease-out;
        }
        
        .page-header::before {
            content: '';
            position: absolute;
            top: -50%;
            right: -5%;
            width: 300px;
            height: 300px;
            background: radial-gradient(circle, rgba(212, 165, 116, 0.15) 0%, transparent 70%);
            border-radius: 50%;
            animation: pulse 4s ease-in-out infinite;
        }
        
        .page-header-left {
            position: relative;
            z-index: 1;
        }
        
        .page-header h1 {
            font-size: 32px;
            color: #fff;
            margin-bottom: 12px;
            display: flex;
            align-items: center;
            gap: 15px;
            text-shadow: 0 2px 10px rgba(0, 0, 0, 0.5);
        }
        
        .page-header h1 i {
            color: #d4a574;
            filter: drop-shadow(0 2px 8px rgba(212, 165, 116, 0.6));
        }
        
        .page-header-meta {
            display: flex;
            align-items: center;
            gap: 25px;
            color: #b0b0b0;
            font-size: 15px;
        }
        
        .page-header-meta span {
            display: flex;
            align-items: center;
            gap: 8px;
        }
        
        .page-header-meta i {
            color: #d4a574;
        }
        
        .page-header-meta .user-name {
            color: #f4c794;
            font-weight: 600;
            text-shadow: 0 1px 5px rgba(212, 165, 116, 0.3);
        }
        
        .page-header-right {
            position: relative;
            z-index: 1;
            display: flex;
            align-items: center;
            gap: 18px;
        }
        
        .header-time {
            background: rgba(0, 0, 0, 0.4);
            padding: 12px 20px;
            border-radius: 10px;
            border: 1px solid rgba(212, 165, 116, 0.2);
            display: flex;
            align-items: center;
            gap: 10px;
            color: #e0e0e0;
            font-size: 15px;
            font-weight: 600;
            box-shadow: 0 4px 15px rgba(0, 0, 0, 0.3);
        }
        
        .header-time i {
            color: #d4a574;
            font-size: 16px;
        }
        
        .user-avatar {
            width: 50px;
            height: 50px;
            border-radius: 50%;
            background: linear-gradient(135deg, #d4a574 0%, #8b4513 100%);
            display: flex;
            align-items: center;
            justify-content: center;
            color: #fff;
            font-weight: 700;
            font-size: 20px;
            border: 2px solid rgba(212, 165, 116, 0.3);
            box-shadow: 0 4px 15px rgba(212, 165, 116, 0.3);
            transition: all 0.3s;
        }
        
        .user-avatar:hover {
            transform: scale(1.1);
            box-shadow: 0 6px 20px rgba(212, 165, 116, 0.5);
        }
        
        /* Override content header */
        .content > header {
            display: none;
        }
    </style>
</head>
<body>
    <div class="dashboard">
        <?php include 'sidebar.php'; ?>
        
        <main class="content">
            <!-- Page Header -->
            <div class="page-header">
                <div class="page-header-left">
                    <h1>
                        <?php
                        // Icon theo trang
                        $icon = 'fa-tachometer-alt';
                        if (strpos($pageTitle, 'Dashboard') !== false) $icon = 'fa-chart-pie';
                        elseif (strpos($pageTitle, 'Doanh thu') !== false) $icon = 'fa-chart-line';
                        elseif (strpos($pageTitle, 'nhân viên') !== false) $icon = 'fa-users-cog';
                        elseif (strpos($pageTitle, 'bàn') !== false) $icon = 'fa-chair';
                        elseif (strpos($pageTitle, 'món') !== false || strpos($pageTitle, 'Menu') !== false) $icon = 'fa-utensils';
                        ?>
                        <i class="fas <?= $icon ?>"></i>
                        <?= $pageTitle ?>
                    </h1>
                    <div class="page-header-meta">
                        <span>
                            <i class="fas fa-user"></i>
                            Xin chào, <span class="user-name"><?= htmlspecialchars($user['fullname']) ?></span>
                        </span>
                        <span>
                            <i class="fas fa-shield-alt"></i>
                            <?php
                            $roleNames = [
                                'manager' => 'Quản lý',
                                'staff' => 'Nhân viên',
                                'reception' => 'Lễ tân',
                                'cashier' => 'Thu ngân',
                                'kitchen' => 'Bếp'
                            ];
                            echo $roleNames[$user['role_name']] ?? 'Nhân viên';
                            ?>
                        </span>
                    </div>
                </div>
                <div class="page-header-right">
                    <div class="header-time">
                        <i class="fas fa-clock"></i>
                        <span id="currentTime"><?= date('H:i:s') ?></span>
                    </div>
                    <div class="user-avatar" title="<?= htmlspecialchars($user['fullname']) ?>">
                        <?= strtoupper(mb_substr($user['fullname'], 0, 1)) ?>
                    </div>
                </div>
            </div>
            
            <script>
                // Cập nhật đồng hồ realtime
                function updateTime() {
                    const now = new Date();
                    const hours = String(now.getHours()).padStart(2, '0');
                    const minutes = String(now.getMinutes()).padStart(2, '0');
                    const seconds = String(now.getSeconds()).padStart(2, '0');
                    document.getElementById('currentTime').textContent = `${hours}:${minutes}:${seconds}`;
                }
                setInterval(updateTime, 1000);
            </script>
