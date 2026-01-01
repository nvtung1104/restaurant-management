<?php
$pageTitle = "Thông tin đặt bàn";
require_once 'includes/header.php';
require_once 'models/Reservation.php';

$reservationData = null;
$error = '';

// Xử lý khi submit form từ index.php
if ($_SERVER['REQUEST_METHOD'] == 'POST') {
    $data = [
        ':customer_name' => $_POST['customer_name'] ?? '',
        ':phone' => $_POST['phone'] ?? '',
        ':email' => $_POST['email'] ?? '',
        ':reservation_time' => $_POST['reservation_time'] ?? '',
        ':people' => $_POST['people'] ?? 2,
        ':note' => $_POST['note'] ?? ''
    ];
    
    $reservationModel = new Reservation($conn);
    $reservationId = $reservationModel->create($data);
    
    if ($reservationId) {
        // Lấy thông tin đặt bàn vừa tạo
        $stmt = $conn->prepare("SELECT * FROM reservations WHERE id = :id");
        $stmt->execute([':id' => $reservationId]);
        $reservationData = $stmt->fetch(PDO::FETCH_ASSOC);
    } else {
        $error = 'Có lỗi xảy ra khi đặt bàn. Vui lòng thử lại!';
    }
}
// Xử lý khi truy cập với ID
elseif (isset($_GET['id'])) {
    $stmt = $conn->prepare("SELECT * FROM reservations WHERE id = :id");
    $stmt->execute([':id' => $_GET['id']]);
    $reservationData = $stmt->fetch(PDO::FETCH_ASSOC);
    
    if (!$reservationData) {
        $error = 'Không tìm thấy thông tin đặt bàn!';
    }
}
?>

<section class="reservation-page" style="padding: 100px 0 50px; min-height: 100vh; background: linear-gradient(135deg, #1a1410 0%, #0f0f0f 100%); position: relative;">
    <div style="position: absolute; top: 0; left: 0; right: 0; bottom: 0; background: radial-gradient(circle at 50% 30%, rgba(212, 165, 116, 0.1) 0%, transparent 60%); pointer-events: none;"></div>
    <div class="container" style="position: relative; z-index: 1;">
        <div style="max-width: 700px; margin: 0 auto; background: #1e1e1e; padding: 50px; border-radius: 20px; box-shadow: 0 20px 60px rgba(0,0,0,0.5); border: 1px solid #333;">
            
            <?php if ($error): ?>
                <div style="background: #f8d7da; color: #721c24; padding: 20px; border-radius: 12px; margin-bottom: 30px; text-align: center; border-left: 5px solid #dc3545;">
                    <i class="fas fa-exclamation-circle" style="font-size: 24px; margin-bottom: 10px;"></i>
                    <p style="margin: 0; font-weight: 600;"><?= htmlspecialchars($error) ?></p>
                </div>
                <div style="text-align: center;">
                    <a href="<?= url('index.php') ?>" class="btn btn-primary">
                        <i class="fas fa-arrow-left"></i> Quay lại trang chủ
                    </a>
                </div>
            <?php elseif ($reservationData): ?>
                <!-- Hiển thị thông tin đặt bàn thành công -->
                <div style="text-align: center; margin-bottom: 30px;">
                    <div style="width: 80px; height: 80px; background: linear-gradient(135deg, #d4a574 0%, #8b4513 100%); border-radius: 50%; display: inline-flex; align-items: center; justify-content: center; margin-bottom: 20px; box-shadow: 0 4px 15px rgba(212, 165, 116, 0.3);">
                        <i class="fas fa-check" style="color: white; font-size: 40px;"></i>
                    </div>
                    <h2 style="color: #fff; margin-bottom: 10px; font-size: 28px;">
                        Đặt Bàn Thành Công!
                    </h2>
                    <p style="color: #a0a0a0; font-size: 16px;">
                        Cảm ơn bạn đã đặt bàn. Chúng tôi sẽ liên hệ với bạn sớm nhất.
                    </p>
                </div>

                <div style="background: #1a1a1a; padding: 30px; border-radius: 15px; margin-bottom: 30px; border: 1px solid #333;">
                    <h3 style="color: #fff; margin-bottom: 20px; font-size: 20px; border-bottom: 2px solid #d4a574; padding-bottom: 10px; display: flex; align-items: center; gap: 10px;">
                        <i class="fas fa-info-circle" style="color: #d4a574;"></i> Thông Tin Đặt Bàn
                    </h3>
                    
                    <div style="display: grid; gap: 20px;">
                        <div style="display: flex; align-items: start; gap: 15px;">
                            <div style="width: 40px; height: 40px; background: linear-gradient(135deg, #d4a574 0%, #8b4513 100%); border-radius: 10px; display: flex; align-items: center; justify-content: center; flex-shrink: 0;">
                                <i class="fas fa-hashtag" style="color: white;"></i>
                            </div>
                            <div style="flex: 1;">
                                <div style="color: #a0a0a0; font-size: 13px; margin-bottom: 3px;">Mã đặt bàn</div>
                                <div style="color: #e0e0e0; font-weight: 600; font-size: 16px;">#<?= str_pad($reservationData['id'], 6, '0', STR_PAD_LEFT) ?></div>
                            </div>
                        </div>

                        <div style="display: flex; align-items: start; gap: 15px;">
                            <div style="width: 40px; height: 40px; background: linear-gradient(135deg, #d4a574 0%, #8b4513 100%); border-radius: 10px; display: flex; align-items: center; justify-content: center; flex-shrink: 0;">
                                <i class="fas fa-user" style="color: white;"></i>
                            </div>
                            <div style="flex: 1;">
                                <div style="color: #a0a0a0; font-size: 13px; margin-bottom: 3px;">Họ và tên</div>
                                <div style="color: #e0e0e0; font-weight: 600; font-size: 16px;"><?= htmlspecialchars($reservationData['customer_name']) ?></div>
                            </div>
                        </div>

                        <div style="display: flex; align-items: start; gap: 15px;">
                            <div style="width: 40px; height: 40px; background: linear-gradient(135deg, #d4a574 0%, #8b4513 100%); border-radius: 10px; display: flex; align-items: center; justify-content: center; flex-shrink: 0;">
                                <i class="fas fa-phone" style="color: white;"></i>
                            </div>
                            <div style="flex: 1;">
                                <div style="color: #a0a0a0; font-size: 13px; margin-bottom: 3px;">Số điện thoại</div>
                                <div style="color: #e0e0e0; font-weight: 600; font-size: 16px;"><?= htmlspecialchars($reservationData['phone']) ?></div>
                            </div>
                        </div>

                        <?php if (!empty($reservationData['email'])): ?>
                        <div style="display: flex; align-items: start; gap: 15px;">
                            <div style="width: 40px; height: 40px; background: linear-gradient(135deg, #d4a574 0%, #8b4513 100%); border-radius: 10px; display: flex; align-items: center; justify-content: center; flex-shrink: 0;">
                                <i class="fas fa-envelope" style="color: white;"></i>
                            </div>
                            <div style="flex: 1;">
                                <div style="color: #a0a0a0; font-size: 13px; margin-bottom: 3px;">Email</div>
                                <div style="color: #e0e0e0; font-weight: 600; font-size: 16px;"><?= htmlspecialchars($reservationData['email']) ?></div>
                            </div>
                        </div>
                        <?php endif; ?>

                        <div style="display: flex; align-items: start; gap: 15px;">
                            <div style="width: 40px; height: 40px; background: linear-gradient(135deg, #d4a574 0%, #8b4513 100%); border-radius: 10px; display: flex; align-items: center; justify-content: center; flex-shrink: 0;">
                                <i class="fas fa-calendar-alt" style="color: white;"></i>
                            </div>
                            <div style="flex: 1;">
                                <div style="color: #a0a0a0; font-size: 13px; margin-bottom: 3px;">Thời gian đến</div>
                                <div style="color: #e0e0e0; font-weight: 600; font-size: 16px;">
                                    <?php 
                                    $datetime = new DateTime($reservationData['reservation_time']);
                                    echo $datetime->format('d/m/Y - H:i');
                                    ?>
                                </div>
                            </div>
                        </div>

                        <div style="display: flex; align-items: start; gap: 15px;">
                            <div style="width: 40px; height: 40px; background: linear-gradient(135deg, #d4a574 0%, #8b4513 100%); border-radius: 10px; display: flex; align-items: center; justify-content: center; flex-shrink: 0;">
                                <i class="fas fa-users" style="color: white;"></i>
                            </div>
                            <div style="flex: 1;">
                                <div style="color: #a0a0a0; font-size: 13px; margin-bottom: 3px;">Số người</div>
                                <div style="color: #e0e0e0; font-weight: 600; font-size: 16px;"><?= (int)$reservationData['people'] ?> người</div>
                            </div>
                        </div>

                        <?php if (!empty($reservationData['note'])): ?>
                        <div style="display: flex; align-items: start; gap: 15px;">
                            <div style="width: 40px; height: 40px; background: linear-gradient(135deg, #d4a574 0%, #8b4513 100%); border-radius: 10px; display: flex; align-items: center; justify-content: center; flex-shrink: 0;">
                                <i class="fas fa-comment" style="color: white;"></i>
                            </div>
                            <div style="flex: 1;">
                                <div style="color: #a0a0a0; font-size: 13px; margin-bottom: 3px;">Ghi chú</div>
                                <div style="color: #e0e0e0; font-weight: 600; font-size: 16px;"><?= nl2br(htmlspecialchars($reservationData['note'])) ?></div>
                            </div>
                        </div>
                        <?php endif; ?>

                        <div style="display: flex; align-items: start; gap: 15px;">
                            <div style="width: 40px; height: 40px; background: linear-gradient(135deg, #d4a574 0%, #8b4513 100%); border-radius: 10px; display: flex; align-items: center; justify-content: center; flex-shrink: 0;">
                                <i class="fas fa-info-circle" style="color: white;"></i>
                            </div>
                            <div style="flex: 1;">
                                <div style="color: #a0a0a0; font-size: 13px; margin-bottom: 3px;">Trạng thái</div>
                                <div>
                                    <?php
                                    $statusColors = [
                                        'pending' => ['bg' => 'rgba(255, 193, 7, 0.15)', 'text' => '#ffd43b', 'label' => 'Chờ xác nhận', 'border' => 'rgba(255, 193, 7, 0.3)'],
                                        'confirmed' => ['bg' => 'rgba(33, 150, 243, 0.15)', 'text' => '#4dabf7', 'label' => 'Đã xác nhận', 'border' => 'rgba(33, 150, 243, 0.3)'],
                                        'completed' => ['bg' => 'rgba(76, 175, 80, 0.15)', 'text' => '#51cf66', 'label' => 'Hoàn thành', 'border' => 'rgba(76, 175, 80, 0.3)'],
                                        'cancelled' => ['bg' => 'rgba(244, 67, 54, 0.15)', 'text' => '#ff6b6b', 'label' => 'Đã hủy', 'border' => 'rgba(244, 67, 54, 0.3)']
                                    ];
                                    $status = $reservationData['status'] ?? 'pending';
                                    $statusInfo = $statusColors[$status] ?? $statusColors['pending'];
                                    ?>
                                    <span style="display: inline-block; padding: 6px 16px; background: <?= $statusInfo['bg'] ?>; color: <?= $statusInfo['text'] ?>; border-radius: 20px; font-weight: 600; font-size: 14px; border: 1px solid <?= $statusInfo['border'] ?>;">
                                        <?= $statusInfo['label'] ?>
                                    </span>
                                </div>
                            </div>
                        </div>
                    </div>
                </div>

                <div style="background: rgba(212, 165, 116, 0.15); padding: 20px; border-radius: 12px; margin-bottom: 25px; border-left: 4px solid #d4a574; border: 1px solid rgba(212, 165, 116, 0.3); border-left: 4px solid #d4a574;">
                    <p style="margin: 0; color: #e0e0e0; line-height: 1.6;">
                        <i class="fas fa-info-circle" style="color: #d4a574;"></i>
                        <strong>Lưu ý:</strong> Vui lòng đến đúng giờ đã đặt. Nếu có thay đổi, vui lòng liên hệ với chúng tôi qua số điện thoại 
                        <a href="tel:0338944015" style="color: #d4a574; font-weight: 600; text-decoration: none;">0338 944 015</a>
                    </p>
                </div>

                <div style="display: flex; gap: 15px; justify-content: center; flex-wrap: wrap;">
                    <a href="<?= url('index.php') ?>" class="btn btn-primary" style="padding: 12px 30px; font-size: 16px; display: inline-flex; align-items: center; gap: 8px; background: linear-gradient(135deg, #d4a574 0%, #8b4513 100%); color: white; text-decoration: none; border-radius: 10px; font-weight: 600; transition: all 0.3s;">
                        <i class="fas fa-home"></i> <span>Về trang chủ</span>
                    </a>
                    <button onclick="window.print()" class="btn btn-secondary" style="padding: 12px 30px; font-size: 16px; display: inline-flex; align-items: center; gap: 8px; background: #2a2a2a; color: white; border: 1px solid #444; border-radius: 10px; cursor: pointer; font-weight: 600; transition: all 0.3s;">
                        <i class="fas fa-print"></i> <span>In thông tin</span>
                    </button>
                </div>
            <?php else: ?>
                <div style="text-align: center; padding: 40px 0;">
                    <i class="fas fa-exclamation-triangle" style="font-size: 60px; color: #d4a574; margin-bottom: 20px;"></i>
                    <h3 style="color: #fff; margin-bottom: 15px;">Không có thông tin đặt bàn</h3>
                    <p style="color: #a0a0a0; margin-bottom: 25px;">Vui lòng đặt bàn từ trang chủ</p>
                    <a href="<?= url('index.php') ?>" class="btn btn-primary" style="background: linear-gradient(135deg, #d4a574 0%, #8b4513 100%); color: white; text-decoration: none; padding: 12px 30px; border-radius: 10px; font-weight: 600; display: inline-flex; align-items: center; gap: 8px;">
                        <i class="fas fa-arrow-left"></i> Quay lại trang chủ
                    </a>
                </div>
            <?php endif; ?>
        </div>
    </div>
</section>

<style>
@media print {
    body * {
        visibility: hidden;
    }
    .reservation-page, .reservation-page * {
        visibility: visible;
    }
    .reservation-page {
        position: absolute;
        left: 0;
        top: 0;
        background: white !important;
    }
    .btn, button {
        display: none !important;
    }
}
</style>

<?php require_once 'includes/footer.php'; ?>
