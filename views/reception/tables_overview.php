<?php
require_once '../../config/database.php';
require_once '../../config/constants.php';
require_once '../../config/auth.php';

requireRole(ROLE_RECEPTION);
$user = getCurrentUser();

// Lấy tất cả bàn với thông tin đặt bàn (nếu có)
$sql = "SELECT 
            t.id,
            t.table_number,
            t.capacity,
            t.status,
            r.customer_name,
            r.phone,
            r.reservation_time,
            r.people
        FROM tables t
        LEFT JOIN reservations r ON t.id = r.table_id AND r.status = 'confirmed'
        ORDER BY t.table_number";

$stmt = $conn->query($sql);
$tables = $stmt->fetchAll(PDO::FETCH_ASSOC);

// Thống kê
$available = count(array_filter($tables, fn($t) => $t['status'] == 'available'));
$reserved = count(array_filter($tables, fn($t) => $t['status'] == 'reserved'));
$using = count(array_filter($tables, fn($t) => $t['status'] == 'using'));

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
    <title>Xem bàn - Lễ tân</title>
    <link rel="stylesheet" href="/assets/css/dashboard.css">
    <link rel="stylesheet" href="/assets/css/responsive.css">">
    <link rel="stylesheet" href="https://cdnjs.cloudflare.com/ajax/libs/font-awesome/6.4.0/css/all.min.css">
    <?php include __DIR__ . '/_shared_styles.php'; ?>
    <style>
        .stats-grid {
            display: grid;
            grid-template-columns: repeat(auto-fit, minmax(220px, 1fr));
            gap: 25px;
            margin-bottom: 35px;
            animation: fadeIn 0.8s ease-out;
        }
        
        .stat-card {
            background: linear-gradient(135deg, #1e1e1e 0%, #252525 100%);
            padding: 30px;
            border-radius: 16px;
            border: 1px solid rgba(212, 165, 116, 0.2);
            text-align: center;
            transition: all 0.4s cubic-bezier(0.4, 0, 0.2, 1);
            position: relative;
            overflow: hidden;
            box-shadow: 0 4px 20px rgba(0, 0, 0, 0.3);
        }
        
        .stat-card::before {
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
        
        .stat-card:hover {
            transform: translateY(-8px) scale(1.02);
            box-shadow: 0 12px 40px rgba(0, 0, 0, 0.4);
        }
        
        .stat-card:hover::before {
            opacity: 1;
        }
        
        .stat-card h3 {
            color: #a0a0a0;
            font-size: 13px;
            margin-bottom: 15px;
            text-transform: uppercase;
            letter-spacing: 1px;
            font-weight: 600;
        }
        
        .stat-card .number {
            font-size: 48px;
            font-weight: 700;
            margin-bottom: 8px;
            text-shadow: 0 2px 10px rgba(0, 0, 0, 0.5);
            position: relative;
            z-index: 1;
        }
        
        .stat-card.total .number { 
            color: #d4a574;
            filter: drop-shadow(0 2px 8px rgba(212, 165, 116, 0.5));
        }
        .stat-card.available .number { 
            color: #51cf66;
            filter: drop-shadow(0 2px 8px rgba(81, 207, 102, 0.5));
        }
        .stat-card.reserved .number { 
            color: #ff6b6b;
            filter: drop-shadow(0 2px 8px rgba(255, 107, 107, 0.5));
        }
        .stat-card.using .number { 
            color: #ffd43b;
            filter: drop-shadow(0 2px 8px rgba(255, 212, 59, 0.5));
        }
        
        .tables-grid {
            display: grid;
            grid-template-columns: repeat(auto-fill, minmax(220px, 1fr));
            gap: 25px;
            animation: fadeIn 1s ease-out;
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
        }
        
        .table-card.available::before { 
            background: linear-gradient(180deg, #51cf66, #37b24d);
            box-shadow: 0 0 15px rgba(81, 207, 102, 0.5);
        }
        .table-card.reserved::before { 
            background: linear-gradient(180deg, #ff6b6b, #fa5252);
            box-shadow: 0 0 15px rgba(255, 107, 107, 0.5);
        }
        .table-card.using::before { 
            background: linear-gradient(180deg, #ffd43b, #ffc107);
            box-shadow: 0 0 15px rgba(255, 212, 59, 0.5);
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
        
        .table-icon {
            font-size: 52px;
            color: #d4a574;
            margin-bottom: 18px;
            filter: drop-shadow(0 2px 8px rgba(212, 165, 116, 0.4));
            position: relative;
            z-index: 1;
        }
        
        .table-number {
            font-size: 30px;
            font-weight: 700;
            color: #fff;
            margin-bottom: 12px;
            text-shadow: 0 2px 8px rgba(0, 0, 0, 0.3);
            position: relative;
            z-index: 1;
        }
        
        .table-capacity {
            display: inline-flex;
            align-items: center;
            gap: 8px;
            background: rgba(212, 165, 116, 0.15);
            padding: 8px 18px;
            border-radius: 25px;
            color: #d4a574;
            font-weight: 600;
            font-size: 15px;
            margin-bottom: 15px;
            border: 1px solid rgba(212, 165, 116, 0.3);
            box-shadow: 0 2px 8px rgba(212, 165, 116, 0.2);
            position: relative;
            z-index: 1;
        }
        
        .table-status {
            display: inline-block;
            padding: 8px 20px;
            border-radius: 25px;
            font-size: 14px;
            font-weight: 600;
            margin-bottom: 12px;
            position: relative;
            z-index: 1;
            box-shadow: 0 2px 8px rgba(0, 0, 0, 0.2);
        }
        
        .table-status.available {
            background: linear-gradient(135deg, rgba(81, 207, 102, 0.2) 0%, rgba(81, 207, 102, 0.1) 100%);
            color: #51cf66;
            border: 1px solid rgba(81, 207, 102, 0.4);
        }
        
        .table-status.reserved {
            background: linear-gradient(135deg, rgba(255, 107, 107, 0.2) 0%, rgba(255, 107, 107, 0.1) 100%);
            color: #ff6b6b;
            border: 1px solid rgba(255, 107, 107, 0.4);
        }
        
        .table-status.using {
            background: linear-gradient(135deg, rgba(255, 212, 59, 0.2) 0%, rgba(255, 212, 59, 0.1) 100%);
            color: #ffd43b;
            border: 1px solid rgba(255, 212, 59, 0.4);
        }
        
        .table-info {
            font-size: 14px;
            color: #a0a0a0;
            margin-top: 15px;
            padding-top: 15px;
            border-top: 1px solid rgba(212, 165, 116, 0.2);
            position: relative;
            z-index: 1;
        }
        
        .table-info strong {
            color: #fff;
            display: block;
            margin-bottom: 5px;
            font-size: 15px;
        }
        
        .table-info div {
            margin-top: 6px;
            display: flex;
            align-items: center;
            justify-content: center;
            gap: 6px;
        }
        
        @media (max-width: 1200px) {
            .tables-grid {
                grid-template-columns: repeat(auto-fill, minmax(180px, 1fr));
            }
        }
        
        @media (max-width: 768px) {
            .stats-grid {
                grid-template-columns: repeat(2, 1fr);
            }
            
            .tables-grid {
                grid-template-columns: repeat(auto-fill, minmax(150px, 1fr));
            }
        }
        

    </style></head>
<body>    <div class="dashboard">
        <aside class="sidebar">
            <h2><i class="fas fa-concierge-bell"></i> Lễ tân</h2>
            <nav>
                <a href="/views/reception/dashboard.php">
                    <i class="fas fa-calendar-check"></i>
                    <span>Đặt bàn chờ duyệt</span>
                </a>
                <a href="/views/reception/tables_overview.php" class="active">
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
                    <i class="fas fa-th"></i>
                    Tổng quan bàn
                </h1>
                <p>Xin chào, <strong style="color: #d4a574;"><?= htmlspecialchars($user['fullname']) ?></strong></p>
            </div>
            
            <!-- Stats -->
            <div class="stats-grid">
                <div class="stat-card total">
                    <h3>Tổng số bàn</h3>
                    <div class="number"><?= count($tables) ?></div>
                </div>
                <div class="stat-card available">
                    <h3>Bàn trống</h3>
                    <div class="number"><?= $available ?></div>
                </div>
                <div class="stat-card reserved">
                    <h3>Đã đặt</h3>
                    <div class="number"><?= $reserved ?></div>
                </div>
                <div class="stat-card using">
                    <h3>Đang dùng</h3>
                    <div class="number"><?= $using ?></div>
                </div>
            </div>
            
            <!-- Tables Grid -->
            <div class="tables-grid">
                <?php foreach ($tables as $table): ?>
                <div class="table-card <?= $table['status'] ?>">
                    <div class="table-icon">
                        <i class="fas fa-chair"></i>
                    </div>
                    <div class="table-number">Bàn <?= $table['table_number'] ?></div>
                    <div class="table-capacity">
                        <i class="fas fa-users"></i>
                        <?= $table['capacity'] ?> chỗ
                    </div>
                    <div class="table-status <?= $table['status'] ?>">
                        <?php
                        switch ($table['status']) {
                            case 'available': echo 'Trống'; break;
                            case 'reserved': echo 'Đã đặt'; break;
                            case 'using': echo 'Đang dùng'; break;
                        }
                        ?>
                    </div>
                    
                    <?php if ($table['customer_name']): ?>
                    <div class="table-info">
                        <strong><?= htmlspecialchars($table['customer_name']) ?></strong>
                        <div><?= htmlspecialchars($table['phone']) ?></div>
                        <?php if ($table['reservation_time']): ?>
                        <div style="margin-top: 5px;">
                            <i class="fas fa-clock"></i>
                            <?= date('H:i d/m', strtotime($table['reservation_time'])) ?>
                        </div>
                        <?php endif; ?>
                        <div style="margin-top: 5px;">
                            <i class="fas fa-users"></i>
                            <?= $table['people'] ?> người
                        </div>
                    </div>
                    <?php endif; ?>
                </div>
                <?php endforeach; ?>
            </div>
        </main>
    </div>
    
    <script>
        // Auto-update tables status every 15 seconds (không reload trang)
        setInterval(() => {
            const scrollPos = window.scrollY;
            fetch(window.location.href)
                .then(res => res.text())
                .then(html => {
                    const parser = new DOMParser();
                    const doc = parser.parseFromString(html, 'text/html');
                    const newGrid = doc.querySelector('.tables-grid');
                    if (newGrid) {
                        document.querySelector('.tables-grid').innerHTML = newGrid.innerHTML;
                        window.scrollTo(0, scrollPos);
                    }
                })
                .catch(err => console.error('Error updating:', err));
        }, 15000);
    </script>
</body>
</html>
