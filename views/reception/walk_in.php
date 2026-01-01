<?php
require_once '../../config/database.php';
require_once '../../config/constants.php';
require_once '../../config/auth.php';

requireRole(ROLE_RECEPTION);
$user = getCurrentUser();

// Xử lý sắp xếp bàn cho khách walk-in
if ($_SERVER['REQUEST_METHOD'] === 'POST' && isset($_POST['table_id'])) {
    $table_id = (int)$_POST['table_id'];
    $customer_name = trim($_POST['customer_name'] ?? '');
    $phone = trim($_POST['phone'] ?? '');
    $people = (int)($_POST['people'] ?? 1);
    $note = trim($_POST['note'] ?? '');
    
    try {
        $conn->beginTransaction();
        
        // Kiểm tra bàn còn trống
        $stmt = $conn->prepare("SELECT * FROM tables WHERE id = ? AND status = 'available'");
        $stmt->execute([$table_id]);
        $table = $stmt->fetch(PDO::FETCH_ASSOC);
        
        if (!$table) {
            throw new Exception('Bàn không còn trống!');
        }
        
        // Tạo reservation walk-in (không cần duyệt, check-in luôn)
        $stmt = $conn->prepare("
            INSERT INTO reservations 
            (customer_name, phone, reservation_time, people, table_id, note, status, confirmed_at, checked_in_at) 
            VALUES (?, ?, NOW(), ?, ?, ?, 'checked_in', NOW(), NOW())
        ");
        $stmt->execute([
            $customer_name ?: 'Khách vãng lai',
            $phone ?: '',
            $people,
            $table_id,
            $note
        ]);
        
        // Cập nhật trạng thái bàn thành using
        $stmt = $conn->prepare("UPDATE tables SET status = 'using' WHERE id = ?");
        $stmt->execute([$table_id]);
        
        $conn->commit();
        
        header('Location: walk_in.php?success=assigned&table=' . $table['table_number']);
        exit;
        
    } catch (Exception $e) {
        if ($conn->inTransaction()) {
            $conn->rollBack();
        }
        $error = $e->getMessage();
    }
}

// Lấy danh sách bàn trống
$sql = "SELECT * FROM tables WHERE status = 'available' ORDER BY capacity, table_number";
$stmt = $conn->query($sql);
$availableTables = $stmt->fetchAll(PDO::FETCH_ASSOC);

// Thông báo
$message = '';
$messageType = '';
if (isset($_GET['success'])) {
    if ($_GET['success'] === 'assigned') {
        $tableNum = $_GET['table'] ?? '';
        $message = "Đã sắp xếp bàn $tableNum cho khách thành công!";
        $messageType = 'success';
    }
}
if (isset($error)) {
    $message = $error;
    $messageType = 'error';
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
    <title>Khách đến trực tiếp - Lễ tân</title>
    <link rel="stylesheet" href="<?= url('assets/css/dashboard.css') ?>
    <link rel="stylesheet" href="<?= url('assets/css/responsive.css') ?>">">
    <link rel="stylesheet" href="https://cdnjs.cloudflare.com/ajax/libs/font-awesome/6.4.0/css/all.min.css">
    <?php include __DIR__ . '/_shared_styles.php'; ?>
    <style>
        .form-section {
            background: linear-gradient(135deg, #1e1e1e 0%, #252525 100%);
            border-radius: 16px;
            padding: 32px;
            margin-bottom: 30px;
            border: 1px solid rgba(212, 165, 116, 0.2);
            box-shadow: 0 4px 20px rgba(0, 0, 0, 0.3);
            animation: fadeIn 0.6s ease-out;
        }
        
        .form-section h2 {
            color: #d4a574;
            margin: 0 0 25px 0;
            font-size: 22px;
            display: flex;
            align-items: center;
            gap: 12px;
            text-shadow: 0 2px 8px rgba(212, 165, 116, 0.3);
        }
        
        .form-section h2 i {
            filter: drop-shadow(0 2px 6px rgba(212, 165, 116, 0.4));
        }
        
        .form-grid {
            display: grid;
            grid-template-columns: repeat(auto-fit, minmax(280px, 1fr));
            gap: 22px;
            margin-bottom: 22px;
        }
        
        .form-group {
            display: flex;
            flex-direction: column;
            gap: 10px;
        }
        
        .form-group label {
            color: #b0b0b0;
            font-size: 14px;
            font-weight: 600;
            display: flex;
            align-items: center;
            gap: 6px;
        }
        
        .form-group input,
        .form-group textarea {
            background: #2a2a2a;
            border: 1px solid #444;
            border-radius: 10px;
            padding: 14px 16px;
            color: #fff;
            font-size: 15px;
            transition: all 0.3s;
            font-family: inherit;
        }
        
        .form-group input:focus,
        .form-group textarea:focus {
            outline: none;
            border-color: #d4a574;
            box-shadow: 0 0 0 3px rgba(212, 165, 116, 0.15);
            background: #333;
        }
        
        .form-group textarea {
            resize: vertical;
            min-height: 90px;
        }
        
        .tables-grid {
            display: grid;
            grid-template-columns: repeat(auto-fill, minmax(170px, 1fr));
            gap: 18px;
            margin-bottom: 32px;
        }
        
        .table-card {
            background: #2a2a2a;
            border: 2px solid #333;
            border-radius: 14px;
            padding: 22px;
            text-align: center;
            cursor: pointer;
            transition: all 0.4s cubic-bezier(0.4, 0, 0.2, 1);
            position: relative;
            overflow: hidden;
        }
        
        .table-card::before {
            content: '';
            position: absolute;
            top: -50%;
            right: -50%;
            width: 200%;
            height: 200%;
            background: radial-gradient(circle, rgba(212, 165, 116, 0.1) 0%, transparent 70%);
            opacity: 0;
            transition: opacity 0.4s;
        }
        
        .table-card:hover {
            border-color: #d4a574;
            transform: translateY(-5px) scale(1.02);
            box-shadow: 0 8px 25px rgba(212, 165, 116, 0.3);
        }
        
        .table-card:hover::before {
            opacity: 1;
        }
        
        .table-card input[type="radio"] {
            position: absolute;
            opacity: 0;
        }
        
        .table-card input[type="radio"]:checked + .table-content {
            background: linear-gradient(135deg, rgba(212, 165, 116, 0.25) 0%, rgba(212, 165, 116, 0.15) 100%);
            border-radius: 10px;
        }
        
        .table-card input[type="radio"]:checked ~ .check-icon {
            display: flex;
        }
        
        .table-content {
            padding: 16px;
            transition: all 0.3s;
            position: relative;
            z-index: 1;
        }
        
        .table-icon {
            font-size: 42px;
            color: #d4a574;
            margin-bottom: 12px;
            filter: drop-shadow(0 2px 6px rgba(212, 165, 116, 0.4));
        }
        
        .table-number {
            font-size: 22px;
            font-weight: 700;
            color: #fff;
            margin-bottom: 8px;
            text-shadow: 0 2px 6px rgba(0, 0, 0, 0.3);
        }
        
        .table-capacity {
            font-size: 14px;
            color: #999;
            display: flex;
            align-items: center;
            justify-content: center;
            gap: 6px;
        }
        
        .check-icon {
            position: absolute;
            top: 12px;
            right: 12px;
            width: 32px;
            height: 32px;
            background: linear-gradient(135deg, #51cf66, #37b24d);
            border-radius: 50%;
            display: none;
            align-items: center;
            justify-content: center;
            color: white;
            font-size: 16px;
            box-shadow: 0 4px 12px rgba(81, 207, 102, 0.4);
            z-index: 2;
        }
        
        .btn {
            padding: 16px 35px;
            border: none;
            border-radius: 12px;
            font-size: 16px;
            font-weight: 600;
            cursor: pointer;
            transition: all 0.4s cubic-bezier(0.4, 0, 0.2, 1);
            display: inline-flex;
            align-items: center;
            gap: 10px;
            position: relative;
            overflow: hidden;
        }
        
        .btn::before {
            content: '';
            position: absolute;
            top: 50%;
            left: 50%;
            width: 0;
            height: 0;
            border-radius: 50%;
            background: rgba(255, 255, 255, 0.2);
            transform: translate(-50%, -50%);
            transition: width 0.6s, height 0.6s;
        }
        
        .btn:hover::before {
            width: 300px;
            height: 300px;
        }
        
        .btn i, .btn span {
            position: relative;
            z-index: 1;
        }
        
        .btn-primary {
            background: linear-gradient(135deg, #51cf66 0%, #37b24d 100%);
            color: white;
            box-shadow: 0 4px 15px rgba(81, 207, 102, 0.3);
        }
        
        .btn-primary:hover {
            transform: translateY(-3px);
            box-shadow: 0 8px 25px rgba(81, 207, 102, 0.5);
        }
        
        .btn-primary:disabled {
            opacity: 0.5;
            cursor: not-allowed;
            transform: none;
        }
        
        @media (max-width: 1200px) {
            .tables-grid {
                grid-template-columns: repeat(auto-fill, minmax(150px, 1fr));
            }
        }
        
        @media (max-width: 768px) {
            .form-grid {
                grid-template-columns: 1fr;
            }
            
            .tables-grid {
                grid-template-columns: repeat(auto-fill, minmax(130px, 1fr));
            }
        }
        

    </style></head>
<body>    <div class="dashboard">
        <aside class="sidebar">
            <h2><i class="fas fa-concierge-bell"></i> Lễ tân</h2>
            <nav style="display: flex; flex-direction: column; height: calc(100vh - 80px);">
                <div>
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
                    <a href="/views/reception/walk_in.php" class="active">
                        <i class="fas fa-walking"></i>
                        <span>Khách đến trực tiếp</span>
                    </a>
                </div>
                <div style="margin-top: auto; padding-top: 20px; border-top: 1px solid #333;">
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
            <div class="alert <?= $messageType ?>">
                <i class="fas fa-<?= $messageType == 'success' ? 'check-circle' : 'exclamation-circle' ?>" style="font-size: 20px;"></i>
                <span><?= htmlspecialchars($message) ?></span>
            </div>
            <?php endif; ?>
            
            <div class="page-header">
                <h1>
                    <i class="fas fa-walking"></i>
                    Khách đến trực tiếp (Walk-in)
                </h1>
                <p>Xin chào, <strong style="color: #d4a574;"><?= htmlspecialchars($user['fullname']) ?></strong> - Sắp xếp bàn cho khách vãng lai</p>
            </div>
            
            <form method="POST" id="walkInForm">
                <div class="form-section">
                    <h2>
                        <i class="fas fa-user-edit"></i>
                        Thông tin khách hàng (Tùy chọn)
                    </h2>
                    
                    <div class="form-grid">
                        <div class="form-group">
                            <label>Tên khách hàng</label>
                            <input type="text" name="customer_name" placeholder="Nhập tên khách (không bắt buộc)">
                        </div>
                        
                        <div class="form-group">
                            <label>Số điện thoại</label>
                            <input type="tel" name="phone" placeholder="Nhập số điện thoại (không bắt buộc)">
                        </div>
                        
                        <div class="form-group">
                            <label>Số người <span style="color: #ff6b6b;">*</span></label>
                            <input type="number" name="people" min="1" max="20" value="2" required>
                        </div>
                    </div>
                    
                    <div class="form-group">
                        <label>Ghi chú</label>
                        <textarea name="note" placeholder="Ghi chú đặc biệt (nếu có)"></textarea>
                    </div>
                </div>
                
                <div class="form-section">
                    <h2>
                        <i class="fas fa-chair"></i>
                        Chọn bàn trống (<?= count($availableTables) ?> bàn)
                    </h2>
                    
                    <?php if (empty($availableTables)): ?>
                    <div class="empty-state">
                        <i class="fas fa-exclamation-triangle"></i>
                        <h3>Không có bàn trống!</h3>
                        <p>Tất cả các bàn đang được sử dụng hoặc đã được đặt</p>
                    </div>
                    <?php else: ?>
                    <div class="tables-grid">
                        <?php foreach ($availableTables as $table): ?>
                        <label class="table-card">
                            <input type="radio" name="table_id" value="<?= $table['id'] ?>" required>
                            <div class="table-content">
                                <div class="table-icon">
                                    <i class="fas fa-chair"></i>
                                </div>
                                <div class="table-number">Bàn <?= $table['table_number'] ?></div>
                                <div class="table-capacity">
                                    <i class="fas fa-users"></i> <?= $table['capacity'] ?> chỗ
                                </div>
                                <?php if (isset($table['location']) && $table['location']): ?>
                                <div style="font-size: 11px; color: #666; margin-top: 5px;">
                                    <i class="fas fa-map-marker-alt"></i> <?= htmlspecialchars($table['location']) ?>
                                </div>
                                <?php endif; ?>
                            </div>
                            <div class="check-icon">
                                <i class="fas fa-check"></i>
                            </div>
                        </label>
                        <?php endforeach; ?>
                    </div>
                    
                    <div style="text-align: center;">
                        <button type="submit" class="btn btn-primary" id="submitBtn" disabled>
                            <i class="fas fa-check-circle"></i>
                            Sắp xếp bàn cho khách
                        </button>
                    </div>
                    <?php endif; ?>
                </div>
            </form>
        </main>
    </div>
    
    <script>
        // Enable submit button when a table is selected
        const radioButtons = document.querySelectorAll('input[name="table_id"]');
        const submitBtn = document.getElementById('submitBtn');
        
        radioButtons.forEach(radio => {
            radio.addEventListener('change', () => {
                submitBtn.disabled = false;
            });
        });
        
        // Highlight selected table card
        document.querySelectorAll('.table-card').forEach(card => {
            card.addEventListener('click', function() {
                document.querySelectorAll('.table-card').forEach(c => {
                    c.style.borderColor = '#333';
                });
                this.style.borderColor = '#d4a574';
            });
        });
        
        // Auto-suggest table based on number of people
        const peopleInput = document.querySelector('input[name="people"]');
        if (peopleInput) {
            peopleInput.addEventListener('change', function() {
                const people = parseInt(this.value);
                const tables = document.querySelectorAll('.table-card');
                
                tables.forEach(card => {
                    const capacity = parseInt(card.querySelector('.table-capacity').textContent);
                    if (capacity >= people && capacity <= people + 2) {
                        card.style.order = '-1';
                        card.style.borderColor = 'rgba(81, 207, 102, 0.5)';
                    } else {
                        card.style.order = '0';
                        card.style.borderColor = '#333';
                    }
                });
            });
        }
    </script>
</body>
</html>
