<?php
require_once '../../config/database.php';
require_once '../../config/constants.php';
require_once '../../config/auth.php';

requireRole(ROLE_RECEPTION);
$user = getCurrentUser();

// Tự động hủy các đặt bàn quá giờ
include __DIR__ . '/../../cron/auto_cancel_reservations.php';

// Lấy danh sách bàn đã đặt với thông tin đặt bàn
$sql = "SELECT 
            t.id as table_id,
            t.table_number,
            t.capacity,
            t.status,
            r.id as reservation_id,
            r.customer_name,
            r.phone,
            r.email,
            r.reservation_time,
            r.people,
            r.note,
            r.status as reservation_status,
            r.created_at,
            TIMESTAMPDIFF(MINUTE, r.reservation_time, NOW()) as minutes_late
        FROM tables t
        LEFT JOIN reservations r ON t.id = r.table_id AND r.status = 'confirmed'
        WHERE t.status IN ('reserved', 'using')
        ORDER BY t.table_number";

$stmt = $conn->query($sql);
$reservedTables = $stmt->fetchAll(PDO::FETCH_ASSOC);

// Xử lý thông báo
$message = '';
$messageType = '';
if (isset($_GET['success'])) {
    switch ($_GET['success']) {
        case 'checked_in':
            $message = 'Đã xác nhận khách đến. Bàn chuyển sang trạng thái đang dùng.';
            $messageType = 'success';
            break;
    }
}
if (isset($_GET['error'])) {
    switch ($_GET['error']) {
        case 'invalid_id':
            $message = 'ID không hợp lệ!';
            $messageType = 'error';
            break;
        case 'not_found':
            $message = 'Không tìm thấy đặt bàn!';
            $messageType = 'error';
            break;
        case 'check_in_failed':
            $message = 'Xác nhận thất bại!';
            $messageType = 'error';
            break;
    }
}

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
    <title>Bàn đã đặt - Lễ tân</title>
    <link rel="stylesheet" href="/assets/css/dashboard.css">
    <link rel="stylesheet" href="/assets/css/responsive.css">">
    <link rel="stylesheet" href="https://cdnjs.cloudflare.com/ajax/libs/font-awesome/6.4.0/css/all.min.css">
    <?php include __DIR__ . '/_shared_styles.php'; ?>
    <style>
        .tables-grid {
            display: grid;
            grid-template-columns: repeat(auto-fill, minmax(380px, 1fr));
            gap: 25px;
            animation: fadeIn 0.8s ease-out;
        }
        
        .table-card {
            background: linear-gradient(135deg, #1e1e1e 0%, #252525 100%);
            border-radius: 16px;
            padding: 28px;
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
        
        .table-header {
            display: flex;
            justify-content: space-between;
            align-items: center;
            margin-bottom: 22px;
            padding-bottom: 18px;
            border-bottom: 1px solid rgba(212, 165, 116, 0.2);
            position: relative;
            z-index: 1;
        }
        
        .table-number {
            font-size: 26px;
            font-weight: 700;
            color: #fff;
            display: flex;
            align-items: center;
            gap: 12px;
            text-shadow: 0 2px 8px rgba(0, 0, 0, 0.3);
        }
        
        .table-number i {
            color: #d4a574;
            background: rgba(212, 165, 116, 0.15);
            padding: 10px;
            border-radius: 10px;
            filter: drop-shadow(0 2px 6px rgba(212, 165, 116, 0.4));
        }
        
        .table-status {
            padding: 8px 18px;
            border-radius: 25px;
            font-size: 14px;
            font-weight: 600;
            box-shadow: 0 2px 8px rgba(0, 0, 0, 0.2);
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
        
        .reservation-info {
            display: flex;
            flex-direction: column;
            gap: 14px;
            position: relative;
            z-index: 1;
        }
        
        .info-row {
            display: flex;
            align-items: center;
            gap: 12px;
            color: #d0d0d0;
            padding: 8px;
            border-radius: 8px;
            transition: all 0.3s;
        }
        
        .info-row:hover {
            background: rgba(212, 165, 116, 0.08);
            transform: translateX(5px);
        }
        
        .info-row i {
            width: 24px;
            color: #d4a574;
            text-align: center;
            font-size: 16px;
        }
        
        .info-label {
            color: #888;
            font-size: 13px;
            min-width: 80px;
        }
        
        .info-value {
            color: #fff;
            font-weight: 600;
            text-shadow: 0 1px 3px rgba(0, 0, 0, 0.3);
        }
        
        .btn-check-in {
            width: 100%;
            padding: 14px;
            background: linear-gradient(135deg, #51cf66 0%, #37b24d 100%);
            color: white;
            border: none;
            border-radius: 10px;
            font-weight: 600;
            cursor: pointer;
            transition: all 0.4s cubic-bezier(0.4, 0, 0.2, 1);
            display: flex;
            align-items: center;
            justify-content: center;
            gap: 10px;
            font-size: 15px;
            box-shadow: 0 4px 15px rgba(81, 207, 102, 0.3);
        }
        
        .btn-check-in:hover {
            transform: translateY(-3px);
            box-shadow: 0 8px 25px rgba(81, 207, 102, 0.5);
        }
        
        .btn-check-in:active {
            transform: translateY(-1px);
        }
        
        .no-reservation {
            text-align: center;
            padding: 50px 20px;
            color: #666;
        }
        
        .no-reservation i {
            font-size: 52px;
            margin-bottom: 18px;
            opacity: 0.5;
        }
        
        @media (max-width: 1200px) {
            .tables-grid {
                grid-template-columns: repeat(auto-fill, minmax(320px, 1fr));
            }
        }
        
        @media (max-width: 768px) {
            .tables-grid {
                grid-template-columns: 1fr;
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
                <a href="/views/reception/tables_overview.php">
                    <i class="fas fa-th"></i>
                    <span>Xem bàn</span>
                </a>
                <a href="/views/reception/reserved_tables.php" class="active">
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
            <?php if ($message): ?>
            <div style="margin-bottom: 20px; padding: 15px 20px; border-radius: 10px; display: flex; align-items: center; gap: 10px; <?= $messageType == 'success' ? 'background: rgba(81, 207, 102, 0.15); color: #51cf66; border: 1px solid rgba(81, 207, 102, 0.3);' : 'background: rgba(255, 107, 107, 0.15); color: #ff6b6b; border: 1px solid rgba(255, 107, 107, 0.3);' ?>">
                <i class="fas fa-<?= $messageType == 'success' ? 'check-circle' : 'exclamation-circle' ?>" style="font-size: 20px;"></i>
                <span><?= htmlspecialchars($message) ?></span>
            </div>
            <?php endif; ?>
            
            <div class="page-header">
                <h1>
                    <i class="fas fa-chair"></i>
                    Bàn đã được đặt
                </h1>
                <p>Xin chào, <strong style="color: #d4a574;"><?= htmlspecialchars($user['fullname']) ?></strong></p>
            </div>
            
            <?php if (empty($reservedTables)): ?>
            <div class="empty-state">
                <i class="fas fa-check-circle"></i>
                <h3>Tất cả bàn đang trống!</h3>
                <p>Không có bàn nào đang được đặt hoặc sử dụng</p>
            </div>
            <?php else: ?>
            <div class="tables-grid">
                <?php foreach ($reservedTables as $table): ?>
                <div class="table-card <?= $table['status'] ?>">
                    <div class="table-header">
                        <div class="table-number">
                            <i class="fas fa-chair"></i>
                            Bàn <?= $table['table_number'] ?>
                        </div>
                        <div class="table-status <?= $table['status'] ?>">
                            <?= $table['status'] == 'reserved' ? 'Đã đặt' : 'Đang dùng' ?>
                        </div>
                    </div>
                    
                    <?php if ($table['reservation_id']): ?>
                    <div class="reservation-info">
                        <div class="info-row">
                            <i class="fas fa-user"></i>
                            <span class="info-value"><?= htmlspecialchars($table['customer_name']) ?></span>
                        </div>
                        
                        <div class="info-row">
                            <i class="fas fa-phone"></i>
                            <span class="info-value"><?= htmlspecialchars($table['phone']) ?></span>
                        </div>
                        
                        <?php if ($table['email']): ?>
                        <div class="info-row">
                            <i class="fas fa-envelope"></i>
                            <span class="info-value"><?= htmlspecialchars($table['email']) ?></span>
                        </div>
                        <?php endif; ?>
                        
                        <div class="info-row">
                            <i class="fas fa-calendar"></i>
                            <span class="info-value"><?= date('d/m/Y H:i', strtotime($table['reservation_time'])) ?></span>
                        </div>
                        
                        <div class="info-row">
                            <i class="fas fa-users"></i>
                            <span class="info-value"><?= $table['people'] ?> người / <?= $table['capacity'] ?> chỗ</span>
                        </div>
                        
                        <?php if ($table['note']): ?>
                        <div class="info-row" style="align-items: flex-start;">
                            <i class="fas fa-comment"></i>
                            <div style="flex: 1;">
                                <div class="info-label">Ghi chú:</div>
                                <div style="color: #a0a0a0; font-size: 14px; margin-top: 5px;">
                                    <?= nl2br(htmlspecialchars($table['note'])) ?>
                                </div>
                            </div>
                        </div>
                        <?php endif; ?>
                        
                        <?php if ($table['status'] == 'reserved' && $table['reservation_status'] == 'confirmed'): ?>
                        <?php 
                            $minutesLate = (int)$table['minutes_late'];
                            $timeRemaining = 60 - $minutesLate;
                        ?>
                        <div style="margin-top: 15px; padding-top: 15px; border-top: 1px solid #333;">
                            <?php if ($minutesLate >= 0 && $minutesLate < 60): ?>
                            <div style="background: rgba(255, 193, 7, 0.15); padding: 10px; border-radius: 8px; margin-bottom: 12px; border-left: 3px solid #ffc107;">
                                <div style="color: #ffc107; font-size: 13px; font-weight: 600; display: flex; align-items: center; gap: 6px;">
                                    <i class="fas fa-clock"></i>
                                    <?php if ($minutesLate > 0): ?>
                                        Khách trễ <?= $minutesLate ?> phút - Còn <?= $timeRemaining ?> phút sẽ tự động hủy
                                    <?php else: ?>
                                        Chờ khách đến - Tự động hủy sau 1 tiếng
                                    <?php endif; ?>
                                </div>
                            </div>
                            <?php endif; ?>
                            
                            <button onclick="checkInReservation(<?= $table['reservation_id'] ?>)" 
                                    class="btn-check-in"
                                    style="width: 100%; padding: 12px; background: linear-gradient(135deg, #51cf66 0%, #37b24d 100%); color: white; border: none; border-radius: 8px; font-weight: 600; cursor: pointer; transition: all 0.3s; display: flex; align-items: center; justify-content: center; gap: 8px;">
                                <i class="fas fa-check-circle"></i>
                                Xác nhận khách đến
                            </button>
                        </div>
                        <?php endif; ?>
                    </div>
                    <?php else: ?>
                    <div class="no-reservation">
                        <i class="fas fa-utensils"></i>
                        <p>Bàn đang được sử dụng<br>Chưa có thông tin đặt bàn</p>
                    </div>
                    <?php endif; ?>
                </div>
                <?php endforeach; ?>
            </div>
            <?php endif; ?>
        </main>
    </div>
    
    <script>
        function checkInReservation(reservationId) {
            if (!confirm('Xác nhận khách đã đến?\n\nBàn sẽ chuyển sang trạng thái "Đang dùng".')) {
                return;
            }
            
            const btn = event.target.closest('button');
            const originalText = btn.innerHTML;
            btn.disabled = true;
            btn.innerHTML = '<i class="fas fa-spinner fa-spin"></i> Đang xử lý...';
            
            const formData = new FormData();
            formData.append('reservation_id', reservationId);
            
            fetch('/api/check_in_reservation.php', {
                method: 'POST',
                body: formData
            })
            .then(response => response.json())
            .then(data => {
                if (data.success) {
                    window.location.href = 'reserved_tables.php?success=checked_in';
                } else {
                    alert('Lỗi: ' + data.message);
                    btn.disabled = false;
                    btn.innerHTML = originalText;
                }
            })
            .catch(error => {
                alert('Có lỗi xảy ra: ' + error);
                btn.disabled = false;
                btn.innerHTML = originalText;
            });
        }
        
        // Tự động làm mới dữ liệu mỗi 30 giây (không reload trang)
        setInterval(function() {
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
        }, 30000);
    </script>
</body>
</html>
