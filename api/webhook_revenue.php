<?php
header('Content-Type: application/json');
require_once '../config/database.php';
require_once '../config/constants.php';
require_once '../config/auth.php';

// Kiểm tra quyền manager
if (!isset($_SESSION['user_id']) || $_SESSION['role_id'] != ROLE_MANAGER) {
    http_response_code(401);
    echo json_encode([
        'success' => false,
        'message' => 'Unauthorized - Manager access required'
    ]);
    exit;
}

// Lấy tham số từ query string hoặc POST body
$method = $_SERVER['REQUEST_METHOD'];
$period = $_GET['period'] ?? ($_POST['period'] ?? 'week'); // week, month, year, custom
$start_date = $_GET['start_date'] ?? ($_POST['start_date'] ?? null);
$end_date = $_GET['end_date'] ?? ($_POST['end_date'] ?? null);

try {
    // Xác định khoảng thời gian
    if ($period === 'week') {
        $start_date = date('Y-m-d', strtotime('-7 days'));
        $end_date = date('Y-m-d');
    } elseif ($period === 'month') {
        $start_date = date('Y-m-d', strtotime('-30 days'));
        $end_date = date('Y-m-d');
    } elseif ($period === 'year') {
        $start_date = date('Y-m-d', strtotime('-365 days'));
        $end_date = date('Y-m-d');
    } elseif ($period === 'today') {
        $start_date = date('Y-m-d');
        $end_date = date('Y-m-d');
    } elseif ($period === 'custom' && $start_date && $end_date) {
        // Sử dụng start_date và end_date đã cung cấp
    } else {
        throw new Exception('Invalid period or missing date range');
    }

    // ==========================================
    // 1. DOANH THU TỔNG QUAN
    // ==========================================
    $revenueOverview = [];
    
    // Tổng doanh thu trong khoảng thời gian
    $stmt = $conn->prepare("
        SELECT 
            COALESCE(SUM(total_amount), 0) as total_revenue,
            COUNT(*) as total_orders,
            COALESCE(SUM(amount_paid), 0) as total_paid,
            COALESCE(SUM(change_amount), 0) as total_change,
            COUNT(DISTINCT DATE(payment_time)) as days_with_payments
        FROM payments 
        WHERE DATE(payment_time) BETWEEN :start_date AND :end_date
    ");
    $stmt->execute([':start_date' => $start_date, ':end_date' => $end_date]);
    $revenueOverview = $stmt->fetch(PDO::FETCH_ASSOC);
    
    // Doanh thu trung bình mỗi ngày
    $avgDailyRevenue = $revenueOverview['days_with_payments'] > 0 
        ? ($revenueOverview['total_revenue'] / $revenueOverview['days_with_payments']) 
        : 0;
    $revenueOverview['avg_daily_revenue'] = round($avgDailyRevenue, 2);
    
    // Doanh thu trung bình mỗi đơn hàng
    $avgOrderValue = $revenueOverview['total_orders'] > 0 
        ? ($revenueOverview['total_revenue'] / $revenueOverview['total_orders']) 
        : 0;
    $revenueOverview['avg_order_value'] = round($avgOrderValue, 2);

    // ==========================================
    // 2. DOANH THU THEO NGÀY
    // ==========================================
    $stmt = $conn->prepare("
        SELECT 
            DATE(payment_time) as date,
            SUM(total_amount) as daily_revenue,
            COUNT(*) as daily_orders,
            COUNT(DISTINCT cashier_id) as cashiers_count
        FROM payments 
        WHERE DATE(payment_time) BETWEEN :start_date AND :end_date
        GROUP BY DATE(payment_time)
        ORDER BY date ASC
    ");
    $stmt->execute([':start_date' => $start_date, ':end_date' => $end_date]);
    $dailyRevenue = $stmt->fetchAll(PDO::FETCH_ASSOC);

    // ==========================================
    // 3. DOANH THU THEO PHƯƠNG THỨC THANH TOÁN
    // ==========================================
    $stmt = $conn->prepare("
        SELECT 
            payment_method,
            COUNT(*) as orders_count,
            SUM(total_amount) as total_amount,
            AVG(total_amount) as avg_amount
        FROM payments 
        WHERE DATE(payment_time) BETWEEN :start_date AND :end_date
        GROUP BY payment_method
        ORDER BY total_amount DESC
    ");
    $stmt->execute([':start_date' => $start_date, ':end_date' => $end_date]);
    $revenueByMethod = $stmt->fetchAll(PDO::FETCH_ASSOC);

    // ==========================================
    // 4. DOANH THU THEO THU NGÂN
    // ==========================================
    $stmt = $conn->prepare("
        SELECT 
            u.id,
            u.fullname,
            COUNT(p.id) as orders_count,
            SUM(p.total_amount) as total_amount,
            AVG(p.total_amount) as avg_amount
        FROM payments p
        JOIN users u ON p.cashier_id = u.id
        WHERE DATE(p.payment_time) BETWEEN :start_date AND :end_date
        GROUP BY u.id, u.fullname
        ORDER BY total_amount DESC
    ");
    $stmt->execute([':start_date' => $start_date, ':end_date' => $end_date]);
    $revenueByCashier = $stmt->fetchAll(PDO::FETCH_ASSOC);

    // ==========================================
    // 5. TOP SẢN PHẨM BÁN CHẠY
    // ==========================================
    $stmt = $conn->prepare("
        SELECT 
            f.id,
            f.name,
            f.price,
            SUM(oi.quantity) as total_quantity,
            SUM(oi.subtotal) as total_revenue
        FROM order_items oi
        JOIN foods f ON oi.food_id = f.id
        JOIN orders o ON oi.order_id = o.id
        JOIN payments p ON o.id = p.order_id
        WHERE DATE(p.payment_time) BETWEEN :start_date AND :end_date
        GROUP BY f.id, f.name, f.price
        ORDER BY total_revenue DESC
        LIMIT 10
    ");
    $stmt->execute([':start_date' => $start_date, ':end_date' => $end_date]);
    $topProducts = $stmt->fetchAll(PDO::FETCH_ASSOC);

    // ==========================================
    // 6. DOANH THU THEO GIỜ TRONG NGÀY (cho hôm nay)
    // ==========================================
    $hourlyRevenue = [];
    if ($period === 'today' || $end_date === date('Y-m-d')) {
        $stmt = $conn->prepare("
            SELECT 
                HOUR(payment_time) as hour,
                COUNT(*) as orders_count,
                SUM(total_amount) as total_amount
            FROM payments 
            WHERE DATE(payment_time) = :today
            GROUP BY HOUR(payment_time)
            ORDER BY hour ASC
        ");
        $stmt->execute([':today' => date('Y-m-d')]);
        $hourlyRevenue = $stmt->fetchAll(PDO::FETCH_ASSOC);
    }

    // ==========================================
    // 7. SO SÁNH VỚI KỲ TRƯỚC
    // ==========================================
    $daysDiff = (strtotime($end_date) - strtotime($start_date)) / (60 * 60 * 24);
    $prevStartDate = date('Y-m-d', strtotime($start_date . " -$daysDiff days"));
    $prevEndDate = date('Y-m-d', strtotime($start_date . " -1 day"));
    
    $stmt = $conn->prepare("
        SELECT 
            COALESCE(SUM(total_amount), 0) as total_revenue,
            COUNT(*) as total_orders
        FROM payments 
        WHERE DATE(payment_time) BETWEEN :start_date AND :end_date
    ");
    $stmt->execute([':start_date' => $prevStartDate, ':end_date' => $prevEndDate]);
    $previousPeriod = $stmt->fetch(PDO::FETCH_ASSOC);
    
    $comparison = [
        'previous_period' => [
            'start_date' => $prevStartDate,
            'end_date' => $prevEndDate,
            'total_revenue' => floatval($previousPeriod['total_revenue']),
            'total_orders' => intval($previousPeriod['total_orders'])
        ],
        'current_period' => [
            'start_date' => $start_date,
            'end_date' => $end_date,
            'total_revenue' => floatval($revenueOverview['total_revenue']),
            'total_orders' => intval($revenueOverview['total_orders'])
        ],
        'revenue_change' => 0,
        'revenue_change_percent' => 0,
        'orders_change' => 0,
        'orders_change_percent' => 0
    ];
    
    // Tính phần trăm thay đổi
    if ($previousPeriod['total_revenue'] > 0) {
        $comparison['revenue_change'] = floatval($revenueOverview['total_revenue']) - floatval($previousPeriod['total_revenue']);
        $comparison['revenue_change_percent'] = round(($comparison['revenue_change'] / floatval($previousPeriod['total_revenue'])) * 100, 2);
    }
    
    if ($previousPeriod['total_orders'] > 0) {
        $comparison['orders_change'] = intval($revenueOverview['total_orders']) - intval($previousPeriod['total_orders']);
        $comparison['orders_change_percent'] = round(($comparison['orders_change'] / intval($previousPeriod['total_orders'])) * 100, 2);
    }

    // ==========================================
    // 8. THỐNG KÊ ĐƠN HÀNG
    // ==========================================
    $stmt = $conn->prepare("
        SELECT 
            COUNT(DISTINCT o.id) as total_orders,
            COUNT(DISTINCT o.table_id) as tables_used,
            AVG(TIMESTAMPDIFF(MINUTE, o.created_at, p.payment_time)) as avg_order_duration
        FROM orders o
        JOIN payments p ON o.id = p.order_id
        WHERE DATE(p.payment_time) BETWEEN :start_date AND :end_date
    ");
    $stmt->execute([':start_date' => $start_date, ':end_date' => $end_date]);
    $orderStats = $stmt->fetch(PDO::FETCH_ASSOC);

    // ==========================================
    // TRẢ VỀ KẾT QUẢ
    // ==========================================
    echo json_encode([
        'success' => true,
        'period' => $period,
        'date_range' => [
            'start_date' => $start_date,
            'end_date' => $end_date
        ],
        'timestamp' => date('Y-m-d H:i:s'),
        'data' => [
            'overview' => $revenueOverview,
            'daily_revenue' => $dailyRevenue,
            'revenue_by_method' => $revenueByMethod,
            'revenue_by_cashier' => $revenueByCashier,
            'top_products' => $topProducts,
            'hourly_revenue' => $hourlyRevenue,
            'comparison' => $comparison,
            'order_stats' => $orderStats
        ]
    ], JSON_PRETTY_PRINT | JSON_UNESCAPED_UNICODE);

} catch (Exception $e) {
    http_response_code(400);
    echo json_encode([
        'success' => false,
        'message' => $e->getMessage(),
        'error' => $e->getMessage()
    ]);
}

