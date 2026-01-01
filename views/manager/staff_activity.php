<?php
require_once '../../config/database.php';
require_once '../../config/constants.php';
require_once '../../config/auth.php';

requireRole(ROLE_MANAGER);
$currentUser = getCurrentUser();

// Lấy tham số lọc
$date_from = $_GET['date_from'] ?? date('Y-m-d', strtotime('-30 days'));
$date_to = $_GET['date_to'] ?? date('Y-m-d');
$role_filter = $_GET['role'] ?? 'all';

// Query lấy danh sách nhân viên
$sql = "SELECT u.id, u.fullname, u.username, u.is_active, u.last_login, r.role_name
        FROM users u
        INNER JOIN roles r ON u.role_id = r.id
        WHERE r.role_name != 'manager'";

$params = [];

if ($role_filter != 'all') {
    $sql .= " AND r.role_name = ?";
    $params[] = $role_filter;
}

$sql .= " ORDER BY r.role_name, u.fullname";

$stmt = $conn->prepare($sql);
$stmt->execute($params);
$staff_list = $stmt->fetchAll(PDO::FETCH_ASSOC);

// Tính toán thống kê cho từng nhân viên
foreach ($staff_list as &$staff) {
    $staff_id = $staff['id'];
    $role = $staff['role_name'];
    
    // Khởi tạo các giá trị
    $staff['orders_created'] = 0;
    $staff['tables_served'] = 0;
    $staff['reservations_confirmed'] = 0;
    $staff['guests_checked_in'] = 0;
    $staff['payments_processed'] = 0;
    $staff['total_revenue'] = 0;
    $staff['dishes_cooked'] = 0;
    
    // Tính toán theo vai trò
    if ($role == 'staff') {
        // Số đơn hàng
        $stmt = $conn->prepare("SELECT COUNT(*) FROM orders WHERE staff_id = ? AND DATE(created_at) BETWEEN ? AND ?");
        $stmt->execute([$staff_id, $date_from, $date_to]);
        $staff['orders_created'] = (int)$stmt->fetchColumn();
        
        // Số bàn phục vụ
        $stmt = $conn->prepare("SELECT COUNT(DISTINCT table_id) FROM orders WHERE staff_id = ? AND DATE(created_at) BETWEEN ? AND ?");
        $stmt->execute([$staff_id, $date_from, $date_to]);
        $staff['tables_served'] = (int)$stmt->fetchColumn();
    }
    
    if ($role == 'reception') {
        // Số đặt bàn đã duyệt
        $stmt = $conn->prepare("SELECT COUNT(*) FROM reservations WHERE confirmed_by = ? AND DATE(confirmed_at) BETWEEN ? AND ?");
        $stmt->execute([$staff_id, $date_from, $date_to]);
        $staff['reservations_confirmed'] = (int)$stmt->fetchColumn();
        
        // Số khách check-in
        $stmt = $conn->prepare("SELECT COUNT(*) FROM reservations WHERE checked_in_by = ? AND DATE(checked_in_at) BETWEEN ? AND ?");
        $stmt->execute([$staff_id, $date_from, $date_to]);
        $staff['guests_checked_in'] = (int)$stmt->fetchColumn();
    }
    
    if ($role == 'cashier') {
        // Số giao dịch thanh toán
        $stmt = $conn->prepare("SELECT COUNT(*) FROM payments WHERE cashier_id = ? AND DATE(payment_time) BETWEEN ? AND ?");
        $stmt->execute([$staff_id, $date_from, $date_to]);
        $staff['payments_processed'] = (int)$stmt->fetchColumn();
        
        // Tổng doanh thu
        $stmt = $conn->prepare("SELECT COALESCE(SUM(total_amount), 0) FROM payments WHERE cashier_id = ? AND DATE(payment_time) BETWEEN ? AND ?");
        $stmt->execute([$staff_id, $date_from, $date_to]);
        $staff['total_revenue'] = (float)$stmt->fetchColumn();
    }
    
    if ($role == 'kitchen') {
        // Số món đã nấu (tất cả món trong khoảng thời gian)
        $stmt = $conn->prepare("SELECT COUNT(*) FROM order_items WHERE status IN ('done', 'served') AND DATE(updated_at) BETWEEN ? AND ?");
        $stmt->execute([$date_from, $date_to]);
        $staff['dishes_cooked'] = (int)$stmt->fetchColumn();
    }
}
unset($staff);

// Thống kê tổng
$total_active = 0;
$total_inactive = 0;
foreach ($staff_list as $s) {
    if ($s['is_active']) {
        $total_active++;
    } else {
        $total_inactive++;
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
    <title>Hoạt động nhân viên - Quản lý</title>
    <link rel="stylesheet" href="<?= url('assets/css/dashboard.css') ?>">
    <link rel="stylesheet" href="https://cdnjs.cloudflare.com/ajax/libs/font-awesome/6.4.0/css/all.min.css">
    <style>
        body {
            background: #0f0f0f;
            color: #e0e0e0;
            margin: 0;
            font-family: 'Segoe UI', Tahoma, Geneva, Verdana, sans-serif;
        }
        
        .dashboard {
            display: flex;
            min-height: 100vh;
        }
        
        .content {
            flex: 1;
            margin-left: 250px;
            padding: 30px;
        }
        
        .page-header {
            background: linear-gradient(135deg, #1a1410 0%, #2a2420 100%);
            border-radius: 12px;
            padding: 25px 30px;
            margin-bottom: 30px;
            border: 1px solid #333;
        }
        
        .page-header h1 {
            font-size: 28px;
            color: #fff;
            margin: 0 0 8px 0;
            display: flex;
            align-items: center;
            gap: 12px;
        }
        
        .page-header h1 i {
            color: #d4a574;
        }
        
        .stats-grid {
            display: grid;
            grid-template-columns: repeat(auto-fit, minmax(200px, 1fr));
            gap: 20px;
            margin-bottom: 30px;
        }
        
        .stat-card {
            background: #1e1e1e;
            border-radius: 12px;
            padding: 20px;
            border: 1px solid #333;
            text-align: center;
        }
        
        .stat-card .stat-icon {
            font-size: 32px;
            margin-bottom: 10px;
        }
        
        .stat-card.active .stat-icon {
            color: #51cf66;
        }
        
        .stat-card.inactive .stat-icon {
            color: #ff6b6b;
        }
        
        .stat-card .stat-number {
            font-size: 36px;
            font-weight: 700;
            color: #fff;
            margin-bottom: 5px;
        }
        
        .stat-card .stat-label {
            color: #888;
            font-size: 14px;
        }
        
        .filter-section {
            background: #1e1e1e;
            border-radius: 12px;
            padding: 25px;
            margin-bottom: 30px;
            border: 1px solid #333;
        }
        
        .filter-grid {
            display: grid;
            grid-template-columns: 1fr 1fr 1fr auto;
            gap: 20px;
            align-items: end;
        }
        
        @media (max-width: 1024px) {
            .filter-grid {
                grid-template-columns: 1fr 1fr;
            }
        }
        
        @media (max-width: 640px) {
            .filter-grid {
                grid-template-columns: 1fr;
            }
        }
        
        .filter-group {
            display: flex;
            flex-direction: column;
        }
        
        .filter-group label {
            display: block;
            color: #a0a0a0;
            font-size: 13px;
            margin-bottom: 8px;
            font-weight: 600;
        }
        
        .filter-group input,
        .filter-group select {
            width: 100%;
            padding: 12px 15px;
            background: #2a2a2a;
            border: 1px solid #444;
            border-radius: 8px;
            color: #fff;
            font-size: 14px;
            box-sizing: border-box;
        }
        
        .filter-group input:focus,
        .filter-group select:focus {
            outline: none;
            border-color: #d4a574;
        }
        
        .btn {
            padding: 12px 24px;
            border: none;
            border-radius: 8px;
            font-weight: 600;
            cursor: pointer;
            transition: all 0.3s;
            display: inline-flex;
            align-items: center;
            justify-content: center;
            gap: 8px;
            font-size: 14px;
            white-space: nowrap;
        }
        
        .btn-primary {
            background: linear-gradient(135deg, #d4a574 0%, #8b4513 100%);
            color: white;
            min-width: 120px;
        }
        
        .btn-primary:hover {
            transform: translateY(-2px);
            box-shadow: 0 4px 12px rgba(212, 165, 116, 0.3);
        }
        
        .staff-table {
            background: #1e1e1e;
            border-radius: 12px;
            overflow: hidden;
            border: 1px solid #333;
        }
        
        table {
            width: 100%;
            border-collapse: collapse;
        }
        
        thead {
            background: #2a2a2a;
        }
        
        th {
            padding: 15px;
            text-align: left;
            color: #d4a574;
            font-weight: 600;
            font-size: 14px;
            border-bottom: 2px solid #333;
        }
        
        td {
            padding: 15px;
            border-bottom: 1px solid #2a2a2a;
            color: #e0e0e0;
        }
        
        tr:hover {
            background: rgba(212, 165, 116, 0.05);
        }
        
        .status-badge {
            padding: 4px 12px;
            border-radius: 12px;
            font-size: 12px;
            font-weight: 600;
            display: inline-block;
        }
        
        .status-badge.active {
            background: rgba(81, 207, 102, 0.15);
            color: #51cf66;
            border: 1px solid rgba(81, 207, 102, 0.3);
        }
        
        .status-badge.inactive {
            background: rgba(255, 107, 107, 0.15);
            color: #ff6b6b;
            border: 1px solid rgba(255, 107, 107, 0.3);
        }
        
        .role-badge {
            padding: 4px 10px;
            border-radius: 8px;
            font-size: 12px;
            font-weight: 600;
            display: inline-block;
        }
        
        .role-badge.staff {
            background: rgba(66, 165, 245, 0.15);
            color: #42a5f5;
        }
        
        .role-badge.reception {
            background: rgba(102, 187, 106, 0.15);
            color: #66bb6a;
        }
        
        .role-badge.cashier {
            background: rgba(255, 193, 7, 0.15);
            color: #ffc107;
        }
        
        .role-badge.kitchen {
            background: rgba(255, 107, 107, 0.15);
            color: #ff6b6b;
        }
        
        .metric {
            font-weight: 700;
            color: #d4a574;
        }
        
        .empty-state {
            text-align: center;
            padding: 60px 20px;
            color: #666;
        }
        
        .empty-state i {
            font-size: 64px;
            margin-bottom: 20px;
            opacity: 0.5;
        }
    </style>
</head>
<body>
    <div class="dashboard">
        <?php include 'sidebar.php'; ?>
        
        <main class="content">
            <div class="page-header">
                <h1>
                    <i class="fas fa-chart-line"></i>
                    Hoạt động nhân viên
                </h1>
                <p>Xin chào, <strong style="color: #d4a574;"><?= htmlspecialchars($currentUser['fullname']) ?></strong></p>
            </div>
            
            <!-- Thống kê tổng quan -->
            <div class="stats-grid">
                <div class="stat-card active">
                    <div class="stat-icon">
                        <i class="fas fa-user-check"></i>
                    </div>
                    <div class="stat-number"><?= $total_active ?></div>
                    <div class="stat-label">Đang hoạt động</div>
                </div>
                
                <div class="stat-card inactive">
                    <div class="stat-icon">
                        <i class="fas fa-user-times"></i>
                    </div>
                    <div class="stat-number"><?= $total_inactive ?></div>
                    <div class="stat-label">Không hoạt động</div>
                </div>
                
                <div class="stat-card">
                    <div class="stat-icon" style="color: #4a90e2;">
                        <i class="fas fa-users"></i>
                    </div>
                    <div class="stat-number"><?= count($staff_list) ?></div>
                    <div class="stat-label">Tổng nhân viên</div>
                </div>
            </div>
            
            <!-- Bộ lọc -->
            <div class="filter-section">
                <form method="GET">
                    <div class="filter-grid">
                        <div class="filter-group">
                            <label>Từ ngày</label>
                            <input type="date" name="date_from" value="<?= htmlspecialchars($date_from) ?>">
                        </div>
                        
                        <div class="filter-group">
                            <label>Đến ngày</label>
                            <input type="date" name="date_to" value="<?= htmlspecialchars($date_to) ?>">
                        </div>
                        
                        <div class="filter-group">
                            <label>Vai trò</label>
                            <select name="role">
                                <option value="all" <?= $role_filter == 'all' ? 'selected' : '' ?>>Tất cả</option>
                                <option value="staff" <?= $role_filter == 'staff' ? 'selected' : '' ?>>Nhân viên phục vụ</option>
                                <option value="reception" <?= $role_filter == 'reception' ? 'selected' : '' ?>>Lễ tân</option>
                                <option value="cashier" <?= $role_filter == 'cashier' ? 'selected' : '' ?>>Thu ngân</option>
                                <option value="kitchen" <?= $role_filter == 'kitchen' ? 'selected' : '' ?>>Bếp</option>
                            </select>
                        </div>
                        
                        <div class="filter-group">
                            <button type="submit" class="btn btn-primary">
                                <i class="fas fa-filter"></i>
                                Lọc
                            </button>
                        </div>
                    </div>
                </form>
            </div>
            
            <!-- Bảng nhân viên -->
            <div class="staff-table">
                <?php if (empty($staff_list)): ?>
                <div class="empty-state">
                    <i class="fas fa-users-slash"></i>
                    <h3>Không có nhân viên nào</h3>
                    <p>Không tìm thấy nhân viên phù hợp với bộ lọc</p>
                </div>
                <?php else: ?>
                <table>
                    <thead>
                        <tr>
                            <th>Nhân viên</th>
                            <th>Vai trò</th>
                            <th>Trạng thái</th>
                            <th>Đăng nhập cuối</th>
                            
                            <?php if ($role_filter == 'all' || $role_filter == 'staff'): ?>
                            <th>Đơn hàng</th>
                            <th>Bàn phục vụ</th>
                            <?php endif; ?>
                            
                            <?php if ($role_filter == 'all' || $role_filter == 'reception'): ?>
                            <th>Đặt bàn duyệt</th>
                            <th>Khách check-in</th>
                            <?php endif; ?>
                            
                            <?php if ($role_filter == 'all' || $role_filter == 'cashier'): ?>
                            <th>Thanh toán</th>
                            <th>Doanh thu</th>
                            <?php endif; ?>
                            
                            <?php if ($role_filter == 'all' || $role_filter == 'kitchen'): ?>
                            <th>Món nấu</th>
                            <?php endif; ?>
                        </tr>
                    </thead>
                    <tbody>
                        <?php foreach ($staff_list as $staff): ?>
                        <tr>
                            <td>
                                <div style="font-weight: 600; color: #fff; margin-bottom: 3px;">
                                    <?= htmlspecialchars($staff['fullname']) ?>
                                </div>
                                <div style="font-size: 12px; color: #888;">
                                    @<?= htmlspecialchars($staff['username']) ?>
                                </div>
                            </td>
                            <td>
                                <?php
                                $role_names = [
                                    'staff' => 'Phục vụ',
                                    'reception' => 'Lễ tân',
                                    'cashier' => 'Thu ngân',
                                    'kitchen' => 'Bếp'
                                ];
                                $role_display = $role_names[$staff['role_name']] ?? $staff['role_name'];
                                ?>
                                <span class="role-badge <?= $staff['role_name'] ?>">
                                    <?= $role_display ?>
                                </span>
                            </td>
                            <td>
                                <span class="status-badge <?= $staff['is_active'] ? 'active' : 'inactive' ?>">
                                    <?= $staff['is_active'] ? 'Hoạt động' : 'Tạm khóa' ?>
                                </span>
                            </td>
                            <td>
                                <?php if ($staff['last_login']): ?>
                                    <div style="font-size: 13px;">
                                        <?= date('d/m/Y H:i', strtotime($staff['last_login'])) ?>
                                    </div>
                                <?php else: ?>
                                    <span style="color: #666;">Chưa đăng nhập</span>
                                <?php endif; ?>
                            </td>
                            
                            <?php if ($role_filter == 'all' || $role_filter == 'staff'): ?>
                            <td>
                                <?php if ($staff['role_name'] == 'staff'): ?>
                                    <span class="metric"><?= $staff['orders_created'] ?></span>
                                <?php else: ?>
                                    <span style="color: #666;">-</span>
                                <?php endif; ?>
                            </td>
                            <td>
                                <?php if ($staff['role_name'] == 'staff'): ?>
                                    <span class="metric"><?= $staff['tables_served'] ?></span>
                                <?php else: ?>
                                    <span style="color: #666;">-</span>
                                <?php endif; ?>
                            </td>
                            <?php endif; ?>
                            
                            <?php if ($role_filter == 'all' || $role_filter == 'reception'): ?>
                            <td>
                                <?php if ($staff['role_name'] == 'reception'): ?>
                                    <span class="metric"><?= $staff['reservations_confirmed'] ?></span>
                                <?php else: ?>
                                    <span style="color: #666;">-</span>
                                <?php endif; ?>
                            </td>
                            <td>
                                <?php if ($staff['role_name'] == 'reception'): ?>
                                    <span class="metric"><?= $staff['guests_checked_in'] ?></span>
                                <?php else: ?>
                                    <span style="color: #666;">-</span>
                                <?php endif; ?>
                            </td>
                            <?php endif; ?>
                            
                            <?php if ($role_filter == 'all' || $role_filter == 'cashier'): ?>
                            <td>
                                <?php if ($staff['role_name'] == 'cashier'): ?>
                                    <span class="metric"><?= $staff['payments_processed'] ?></span>
                                <?php else: ?>
                                    <span style="color: #666;">-</span>
                                <?php endif; ?>
                            </td>
                            <td>
                                <?php if ($staff['role_name'] == 'cashier'): ?>
                                    <span class="metric"><?= number_format($staff['total_revenue'], 0, ',', '.') ?>đ</span>
                                <?php else: ?>
                                    <span style="color: #666;">-</span>
                                <?php endif; ?>
                            </td>
                            <?php endif; ?>
                            
                            <?php if ($role_filter == 'all' || $role_filter == 'kitchen'): ?>
                            <td>
                                <?php if ($staff['role_name'] == 'kitchen'): ?>
                                    <span class="metric"><?= $staff['dishes_cooked'] ?></span>
                                <?php else: ?>
                                    <span style="color: #666;">-</span>
                                <?php endif; ?>
                            </td>
                            <?php endif; ?>
                        </tr>
                        <?php endforeach; ?>
                    </tbody>
                </table>
                <?php endif; ?>
            </div>
        </main>
    </div>
</body>
</html>
