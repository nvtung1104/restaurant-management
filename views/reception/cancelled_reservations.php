<?php
require_once '../../config/database.php';
require_once '../../config/constants.php';
require_once '../../config/auth.php';
require_once '../../models/Reservation.php';

requireRole(ROLE_RECEPTION);
$user = getCurrentUser();

// Lấy danh sách đặt bàn đã hủy
$sql = "SELECT r.*, t.table_number, t.capacity
        FROM reservations r
        LEFT JOIN tables t ON r.table_id = t.id
        WHERE r.status = 'cancelled'
        ORDER BY r.cancelled_at DESC, r.created_at DESC
        LIMIT 100";

$stmt = $conn->query($sql);
$cancelledReservations = $stmt->fetchAll(PDO::FETCH_ASSOC);

if (!function_exists('url')) {
    require_once __DIR__ . '/../../includes/functions.php';
}
?>
<!DOCTYPE html>
<html lang="vi">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title>Đặt bàn đã hủy - Lễ tân</title>
    <link rel="stylesheet" href="/assets/css/dashboard.css">
    <link rel="stylesheet" href="https://cdnjs.cloudflare.com/ajax/libs/font-awesome/6.4.0/css/all.min.css">
    <?php include __DIR__ . '/_shared_styles.php'; ?>
</head>
<body>
    <div class="dashboard">
        <aside class="sidebar">
            <h2><i class="fas fa-concierge-bell"></i> Lễ tân</h2>
            <nav>
                <a href="/views/reception/dashboard.php">
                    <i class="fas fa-calendar-check"></i>
                    <span>Đặt bàn chờ duyệt</span>
                </a>
                <a href="/views/reception/tables_overview.php">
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
                <a href="/views/reception/cancelled_reservations.php" class="active">
                    <i class="fas fa-ban"></i>
                    <span>Đặt bàn đã hủy</span>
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
                        <i class="fas fa-ban"></i>
                        Đặt bàn đã hủy
                    </h1>
                    <p>Lịch sử các đặt bàn đã bị hủy</p>
                </div>
            </div>
            
            <?php if (empty($cancelledReservations)): ?>
                <div style="text-align: center; padding: 60px 20px; color: #999;">
                    <i class="fas fa-inbox" style="font-size: 64px; margin-bottom: 20px; opacity: 0.5;"></i>
                    <h3 style="font-size: 24px; margin-bottom: 10px; color: #c0c0c0;">Chưa có đặt bàn nào bị hủy</h3>
                    <p>Danh sách đặt bàn đã hủy sẽ hiển thị ở đây</p>
                </div>
            <?php else: ?>
                <div class="reservations-grid">
                    <?php foreach ($cancelledReservations as $reservation): ?>
                        <div class="reservation-card cancelled">
                            <div class="reservation-header">
                                <div class="customer-info">
                                    <h3>
                                        <i class="fas fa-user"></i>
                                        <?= htmlspecialchars($reservation['customer_name']) ?>
                                    </h3>
                                    <p>
                                        <i class="fas fa-phone"></i>
                                        <?= htmlspecialchars($reservation['phone']) ?>
                                    </p>
                                </div>
                                <div class="status-badge cancelled">
                                    <i class="fas fa-ban"></i> Đã hủy
                                </div>
                            </div>
                            
                            <div class="reservation-details">
                                <div class="detail-item">
                                    <i class="fas fa-calendar-alt"></i>
                                    <span>Thời gian đặt: <?= date('H:i - d/m/Y', strtotime($reservation['reservation_time'])) ?></span>
                                </div>
                                <div class="detail-item">
                                    <i class="fas fa-users"></i>
                                    <span>Số người: <?= $reservation['people'] ?></span>
                                </div>
                                <?php if ($reservation['table_number']): ?>
                                    <div class="detail-item">
                                        <i class="fas fa-chair"></i>
                                        <span>Bàn số: <?= $reservation['table_number'] ?></span>
                                    </div>
                                <?php endif; ?>
                                <?php if ($reservation['cancelled_at']): ?>
                                    <div class="detail-item">
                                        <i class="fas fa-clock"></i>
                                        <span>Hủy lúc: <?= date('H:i - d/m/Y', strtotime($reservation['cancelled_at'])) ?></span>
                                    </div>
                                <?php endif; ?>
                                <?php if ($reservation['cancel_reason']): ?>
                                    <div class="detail-item reason">
                                        <i class="fas fa-info-circle"></i>
                                        <span>Lý do: <?= htmlspecialchars($reservation['cancel_reason']) ?></span>
                                    </div>
                                <?php endif; ?>
                                <?php if ($reservation['note']): ?>
                                    <div class="detail-item">
                                        <i class="fas fa-sticky-note"></i>
                                        <span>Ghi chú: <?= htmlspecialchars($reservation['note']) ?></span>
                                    </div>
                                <?php endif; ?>
                            </div>
                        </div>
                    <?php endforeach; ?>
                </div>
            <?php endif; ?>
        </main>
    </div>
    
    <style>
        .reservation-card.cancelled {
            opacity: 0.8;
            border-left: 4px solid #ff6b6b;
        }
        
        .status-badge.cancelled {
            background: linear-gradient(135deg, rgba(255, 107, 107, 0.3), rgba(255, 107, 107, 0.2));
            color: #ff6b6b;
            border: 1px solid rgba(255, 107, 107, 0.5);
        }
        
        .detail-item.reason {
            background: rgba(255, 107, 107, 0.1);
            padding: 10px;
            border-radius: 8px;
            border-left: 3px solid #ff6b6b;
        }
        
        .detail-item.reason span {
            color: #ff8787;
            font-weight: 500;
        }
    </style>
    
    <script>
        // Auto-update cancelled reservations every 60 seconds (không reload trang)
        setInterval(() => {
            const scrollPos = window.scrollY;
            fetch(window.location.href)
                .then(res => res.text())
                .then(html => {
                    const parser = new DOMParser();
                    const doc = parser.parseFromString(html, 'text/html');
                    const newContent = doc.querySelector('.reception-content');
                    if (newContent) {
                        document.querySelector('.reception-content').innerHTML = newContent.innerHTML;
                        window.scrollTo(0, scrollPos);
                    }
                })
                .catch(err => console.error('Error updating:', err));
        }, 60000);
    </script>
</body>
</html>
