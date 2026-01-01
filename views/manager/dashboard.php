<?php
require_once '../../config/database.php';
require_once '../../config/constants.php';
require_once '../../config/auth.php';

requireRole(ROLE_MANAGER);
$user = getCurrentUser();
$pageTitle = 'Dashboard Quản lý';

// Lấy thống kê
$today = date('Y-m-d');

// Doanh thu hôm nay (từ bảng payments)
$stmt = $conn->prepare("SELECT COALESCE(SUM(total_amount), 0) as revenue FROM payments WHERE DATE(payment_time) = ?");
$stmt->execute([$today]);
$todayRevenue = $stmt->fetch(PDO::FETCH_ASSOC)['revenue'];

// Đơn hàng hôm nay
$stmt = $conn->prepare("SELECT COUNT(*) as count FROM orders WHERE DATE(created_at) = ?");
$stmt->execute([$today]);
$todayOrders = $stmt->fetch(PDO::FETCH_ASSOC)['count'];

// Bàn đang sử dụng
$stmt = $conn->query("SELECT COUNT(*) as count FROM tables WHERE status = 'using'");
$tablesUsing = $stmt->fetch(PDO::FETCH_ASSOC)['count'];

// Đặt bàn chờ duyệt
$stmt = $conn->query("SELECT COUNT(*) as count FROM reservations WHERE status = 'pending'");
$pendingReservations = $stmt->fetch(PDO::FETCH_ASSOC)['count'];

// Tổng nhân viên
$stmt = $conn->query("SELECT COUNT(*) as count FROM users WHERE role_id != 1");
$totalStaff = $stmt->fetch(PDO::FETCH_ASSOC)['count'];

// Tổng món ăn
$stmt = $conn->query("SELECT COUNT(*) as count FROM foods WHERE available = 1");
$totalFoods = $stmt->fetch(PDO::FETCH_ASSOC)['count'];

// Đơn hàng gần đây với tổng tiền từ payments
$stmt = $conn->query("SELECT o.*, t.table_number, u.fullname as staff_name, p.total_amount, p.payment_time
                      FROM orders o 
                      LEFT JOIN tables t ON o.table_id = t.id 
                      LEFT JOIN users u ON o.staff_id = u.id 
                      LEFT JOIN payments p ON o.id = p.order_id
                      ORDER BY o.created_at DESC LIMIT 5");
$recentOrders = $stmt->fetchAll(PDO::FETCH_ASSOC);

include 'header.php';
?>

<style>
    @keyframes fadeIn {
        from { opacity: 0; transform: translateY(20px); }
        to { opacity: 1; transform: translateY(0); }
    }
    
    @keyframes pulse {
        0%, 100% { transform: scale(1); }
        50% { transform: scale(1.05); }
    }
    
    .welcome-card {
        background: linear-gradient(135deg, #1a1410 0%, #2a2420 50%, #1a1410 100%);
        border-radius: 16px;
        padding: 35px 40px;
        margin-bottom: 35px;
        border: 1px solid rgba(212, 165, 116, 0.3);
        box-shadow: 0 8px 32px rgba(0, 0, 0, 0.4), inset 0 1px 0 rgba(255, 255, 255, 0.05);
        position: relative;
        overflow: hidden;
        animation: fadeIn 0.6s ease-out;
    }
    
    .welcome-card::before {
        content: '';
        position: absolute;
        top: -50%;
        right: -10%;
        width: 400px;
        height: 400px;
        background: radial-gradient(circle, rgba(212, 165, 116, 0.2) 0%, transparent 70%);
        border-radius: 50%;
        animation: pulse 4s ease-in-out infinite;
    }
    
    .welcome-content {
        position: relative;
        z-index: 1;
    }
    
    .welcome-content h2 {
        font-size: 32px;
        background: linear-gradient(135deg, #d4a574 0%, #f4c794 100%);
        -webkit-background-clip: text;
        -webkit-text-fill-color: transparent;
        background-clip: text;
        margin-bottom: 12px;
        display: flex;
        align-items: center;
        gap: 15px;
        text-shadow: 0 2px 10px rgba(212, 165, 116, 0.3);
    }
    
    .welcome-content h2 i {
        -webkit-text-fill-color: #d4a574;
        filter: drop-shadow(0 2px 8px rgba(212, 165, 116, 0.5));
    }
    
    .welcome-content p {
        color: #b0b0b0;
        font-size: 16px;
    }
    
    .stats-grid {
        grid-template-columns: repeat(auto-fit, minmax(260px, 1fr));
        margin-bottom: 35px;
        animation: fadeIn 0.8s ease-out 0.2s both;
    }
    
    .stat-card {
        position: relative;
        overflow: hidden;
    }
    
    .stat-card::before {
        content: '';
        position: absolute;
        top: 0;
        right: 0;
        width: 120px;
        height: 120px;
        background: radial-gradient(circle, rgba(212, 165, 116, 0.15) 0%, transparent 70%);
        border-radius: 50%;
        transform: translate(40%, -40%);
    }
    
    .stat-icon {
        font-size: 42px;
        color: #d4a574;
        margin-bottom: 18px;
        opacity: 0.95;
        filter: drop-shadow(0 2px 8px rgba(212, 165, 116, 0.4));
        transition: transform 0.3s;
    }
    
    .stat-card:hover .stat-icon {
        transform: scale(1.1) rotate(5deg);
    }
    
    .quick-actions {
        display: grid;
        grid-template-columns: repeat(auto-fit, minmax(220px, 1fr));
        gap: 20px;
        margin-bottom: 35px;
        animation: fadeIn 0.8s ease-out 0.4s both;
    }
    
    .action-card {
        background: linear-gradient(135deg, #1e1e1e 0%, #252525 100%);
        border: 1px solid rgba(212, 165, 116, 0.2);
        border-radius: 16px;
        padding: 25px;
        text-align: center;
        text-decoration: none;
        transition: all 0.4s cubic-bezier(0.4, 0, 0.2, 1);
        display: flex;
        flex-direction: column;
        align-items: center;
        gap: 12px;
        box-shadow: 0 4px 20px rgba(0, 0, 0, 0.3);
        position: relative;
        overflow: hidden;
    }
    
    .action-card::before {
        content: '';
        position: absolute;
        top: -50%;
        right: -50%;
        width: 200%;
        height: 200%;
        background: radial-gradient(circle, rgba(212, 165, 116, 0.08) 0%, transparent 70%);
        opacity: 0;
        transition: opacity 0.4s;
    }
    
    .action-card:hover::before {
        opacity: 1;
    }
    
    .action-card:hover {
        border-color: #d4a574;
        transform: translateY(-8px) scale(1.02);
        box-shadow: 0 12px 40px rgba(212, 165, 116, 0.3);
    }
    
    .action-card i {
        font-size: 38px;
        color: #d4a574;
        background: rgba(212, 165, 116, 0.15);
        padding: 15px;
        border-radius: 12px;
        filter: drop-shadow(0 2px 6px rgba(212, 165, 116, 0.4));
        transition: transform 0.3s;
    }
    
    .action-card:hover i {
        transform: scale(1.1) rotate(5deg);
    }
    
    .action-card span {
        color: #e0e0e0;
        font-weight: 600;
        font-size: 15px;
    }
    
    .recent-orders {
        background: linear-gradient(135deg, #1e1e1e 0%, #252525 100%);
        border-radius: 16px;
        padding: 30px;
        border: 1px solid rgba(212, 165, 116, 0.2);
        box-shadow: 0 8px 32px rgba(0, 0, 0, 0.4);
        animation: fadeIn 0.8s ease-out 0.6s both;
    }
    
    .section-title {
        font-size: 22px;
        font-weight: 700;
        color: #fff;
        margin-bottom: 25px;
        display: flex;
        align-items: center;
        gap: 12px;
        text-shadow: 0 2px 8px rgba(0, 0, 0, 0.3);
    }
    
    .section-title i {
        color: #d4a574;
        filter: drop-shadow(0 2px 6px rgba(212, 165, 116, 0.4));
    }
    
    .order-item {
        padding: 18px;
        border-bottom: 1px solid rgba(212, 165, 116, 0.1);
        display: flex;
        justify-content: space-between;
        align-items: center;
        transition: all 0.3s;
        border-radius: 10px;
    }
    
    .order-item:last-child {
        border-bottom: none;
    }
    
    .order-item:hover {
        background: rgba(212, 165, 116, 0.08);
        transform: translateX(5px);
    }
    
    .order-info h4 {
        color: #fff;
        margin-bottom: 8px;
        font-size: 16px;
    }
    
    .order-info p {
        color: #888;
        font-size: 13px;
    }
    
    .order-amount {
        font-size: 20px;
        font-weight: 800;
        background: linear-gradient(135deg, #d4a574 0%, #f4c794 100%);
        -webkit-background-clip: text;
        -webkit-text-fill-color: transparent;
        background-clip: text;
    }
    
    .status-badge {
        padding: 6px 14px;
        border-radius: 20px;
        font-size: 12px;
        font-weight: 600;
        margin-top: 5px;
    }
    
    .status-pending {
        background: linear-gradient(135deg, rgba(255, 193, 7, 0.2) 0%, rgba(255, 193, 7, 0.1) 100%);
        color: #ffc107;
        border: 1px solid rgba(255, 193, 7, 0.3);
    }
    
    .status-preparing {
        background: linear-gradient(135deg, rgba(33, 150, 243, 0.2) 0%, rgba(33, 150, 243, 0.1) 100%);
        color: #42a5f5;
        border: 1px solid rgba(33, 150, 243, 0.3);
    }
    
    .status-done {
        background: linear-gradient(135deg, rgba(76, 175, 80, 0.2) 0%, rgba(76, 175, 80, 0.1) 100%);
        color: #66bb6a;
        border: 1px solid rgba(76, 175, 80, 0.3);
    }
    
    .status-paid {
        background: linear-gradient(135deg, rgba(81, 207, 102, 0.2) 0%, rgba(81, 207, 102, 0.1) 100%);
        color: #51cf66;
        border: 1px solid rgba(81, 207, 102, 0.3);
    }
</style>

<!-- Welcome Card -->
<div class="welcome-card">
    <div class="welcome-content">
        <h2><i class="fas fa-crown"></i> Chào mừng trở lại!</h2>
        <p>Hệ thống quản lý nhà hàng - <?= date('d/m/Y H:i') ?></p>
    </div>
</div>

<!-- Stats Grid -->
<div class="stats-grid">
    <div class="stat-card">
        <div class="stat-icon"><i class="fas fa-dollar-sign"></i></div>
        <h3>Doanh thu hôm nay</h3>
        <p class="stat-number" id="todayRevenue"><?= number_format($todayRevenue) ?>đ</p>
    </div>
    
    <div class="stat-card">
        <div class="stat-icon"><i class="fas fa-receipt"></i></div>
        <h3>Đơn hàng hôm nay</h3>
        <p class="stat-number" id="todayOrders"><?= $todayOrders ?></p>
    </div>
    
    <div class="stat-card">
        <div class="stat-icon"><i class="fas fa-chair"></i></div>
        <h3>Bàn đang sử dụng</h3>
        <p class="stat-number"><?= $tablesUsing ?></p>
    </div>
    
    <div class="stat-card">
        <div class="stat-icon"><i class="fas fa-calendar-check"></i></div>
        <h3>Đặt bàn chờ duyệt</h3>
        <p class="stat-number"><?= $pendingReservations ?></p>
    </div>
    
    <div class="stat-card">
        <div class="stat-icon"><i class="fas fa-users"></i></div>
        <h3>Tổng nhân viên</h3>
        <p class="stat-number"><?= $totalStaff ?></p>
    </div>
    
    <div class="stat-card">
        <div class="stat-icon"><i class="fas fa-utensils"></i></div>
        <h3>Tổng món ăn</h3>
        <p class="stat-number"><?= $totalFoods ?></p>
    </div>
</div>

<!-- Quick Actions -->
<div class="section-title">
    <i class="fas fa-bolt"></i> Thao tác nhanh
</div>
<div class="quick-actions">
    <a href="user_list.php" class="action-card">
        <i class="fas fa-user-plus"></i>
        <span>Thêm nhân viên</span>
    </a>
    <a href="food_list.php" class="action-card">
        <i class="fas fa-plus-circle"></i>
        <span>Thêm món ăn</span>
    </a>
    <a href="table_list.php" class="action-card">
        <i class="fas fa-chair"></i>
        <span>Quản lý bàn</span>
    </a>
    <a href="revenue.php" class="action-card">
        <i class="fas fa-chart-line"></i>
        <span>Xem báo cáo</span>
    </a>
</div>

<!-- Recent Orders -->
<div class="recent-orders">
    <div class="section-title">
        <i class="fas fa-history"></i> Đơn hàng gần đây
    </div>
    
    <?php if (!empty($recentOrders)): ?>
        <?php foreach ($recentOrders as $order): ?>
            <div class="order-item">
                <div class="order-info">
                    <h4>Bàn <?= $order['table_number'] ?? 'N/A' ?></h4>
                    <p>
                        <i class="fas fa-user"></i> <?= htmlspecialchars($order['staff_name'] ?? 'N/A') ?> • 
                        <i class="fas fa-clock"></i> <?= date('H:i d/m/Y', strtotime($order['created_at'])) ?>
                    </p>
                </div>
                <div style="text-align: right;">
                    <?php if ($order['total_amount']): ?>
                        <div class="order-amount"><?= number_format($order['total_amount']) ?>đ</div>
                    <?php else: ?>
                        <div class="order-amount" style="color: #666;">Chưa thanh toán</div>
                    <?php endif; ?>
                    <span class="status-badge status-<?= $order['status'] ?>">
                        <?php
                        switch ($order['status']) {
                            case 'paid': echo 'Đã thanh toán'; break;
                            case 'done': echo 'Hoàn thành'; break;
                            case 'preparing': echo 'Đang chuẩn bị'; break;
                            default: echo 'Đang xử lý';
                        }
                        ?>
                    </span>
                </div>
            </div>
        <?php endforeach; ?>
    <?php else: ?>
        <p style="text-align: center; color: #666; padding: 40px 0;">
            <i class="fas fa-inbox" style="font-size: 48px; margin-bottom: 15px; display: block;"></i>
            Chưa có đơn hàng nào
        </p>
    <?php endif; ?>
</div>

<script>
    // Load dữ liệu doanh thu từ webhook API
    async function loadTodayRevenue() {
        try {
            const response = await fetch(`/api/webhook_revenue.php?period=today&t=${Date.now()}`);
            const result = await response.json();
            
            if (result.success && result.data) {
                const overview = result.data.overview || {};
                
                // Cập nhật doanh thu hôm nay
                if (overview.total_revenue !== undefined) {
                    const revenueElement = document.getElementById('todayRevenue');
                    if (revenueElement) {
                        revenueElement.textContent = formatCurrency(overview.total_revenue) + 'đ';
                    }
                }
                
                // Cập nhật số đơn hàng hôm nay
                if (overview.total_orders !== undefined) {
                    const ordersElement = document.getElementById('todayOrders');
                    if (ordersElement) {
                        ordersElement.textContent = overview.total_orders;
                    }
                }
                
                console.log('Revenue data updated:', overview);
            }
        } catch (error) {
            console.error('Error loading revenue data:', error);
        }
    }
    
    function formatCurrency(value) {
        return new Intl.NumberFormat('vi-VN').format(value);
    }
    
    // Load dữ liệu khi trang load
    document.addEventListener('DOMContentLoaded', function() {
        loadTodayRevenue();
    });
    
    // Auto-update doanh thu mỗi 30 giây
    setInterval(loadTodayRevenue, 30000);
</script>

<?php include 'footer.php'; ?>
