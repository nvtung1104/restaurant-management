<?php
require_once '../../config/database.php';
require_once '../../config/constants.php';
require_once '../../config/auth.php';
require_once '../../models/Order.php';
require_once '../../models/Payment.php';

requireRole(ROLE_CASHIER);
$user = getCurrentUser();

$order_id = $_GET['order_id'] ?? 0;

// Lấy thông tin đầy đủ
$sql = "SELECT o.*, t.table_number, t.capacity, u.fullname as staff_name,
        r.customer_name, r.phone, r.people, r.email,
        TIMESTAMPDIFF(MINUTE, o.created_at, NOW()) as duration_minutes
        FROM orders o 
        JOIN tables t ON o.table_id = t.id 
        JOIN users u ON o.staff_id = u.id
        LEFT JOIN reservations r ON o.reservation_id = r.id
        WHERE o.id = ?";
$stmt = $conn->prepare($sql);
$stmt->execute([$order_id]);
$order = $stmt->fetch();

$orderModel = new Order($conn);
$items = $orderModel->getOrderDetails($order_id);

$paymentModel = new Payment($conn);
$total = $paymentModel->calculateTotal($order_id);

$hours = floor($order['duration_minutes'] / 60);
$minutes = $order['duration_minutes'] % 60;
$start_time = new DateTime($order['created_at']);
$end_time = new DateTime();
?>

<style>
    @keyframes fadeIn {
        from { opacity: 0; transform: translateY(20px); }
        to { opacity: 1; transform: translateY(0); }
    }
    
    .checkout-container {
        animation: fadeIn 0.6s ease-out;
    }
    
    .checkout-header {
        display: flex;
        justify-content: space-between;
        align-items: center;
        background: linear-gradient(135deg, #1a1410, #2a2420);
        padding: 25px 30px;
        border-radius: 16px;
        margin-bottom: 30px;
        border: 1px solid rgba(212, 165, 116, 0.3);
        box-shadow: 0 8px 32px rgba(0, 0, 0, 0.4);
    }
    
    .checkout-header h1 {
        color: #d4a574;
        font-size: 28px;
        margin: 0;
        display: flex;
        align-items: center;
        gap: 15px;
    }
    
    .btn-back {
        background: linear-gradient(135deg, #333, #444);
        color: #fff;
        border: 1px solid rgba(212, 165, 116, 0.3);
        padding: 12px 24px;
        border-radius: 8px;
        cursor: pointer;
        transition: all 0.3s;
        display: flex;
        align-items: center;
        gap: 10px;
    }
    
    .btn-back:hover {
        background: linear-gradient(135deg, #444, #555);
        transform: translateY(-2px);
        box-shadow: 0 4px 15px rgba(212, 165, 116, 0.3);
    }
    
    .checkout-grid {
        display: grid;
        grid-template-columns: 1fr 1fr;
        gap: 25px;
        margin-bottom: 25px;
    }
    
    .info-card {
        background: linear-gradient(135deg, #1e1e1e, #252525);
        border: 1px solid rgba(212, 165, 116, 0.2);
        border-radius: 16px;
        padding: 25px;
        box-shadow: 0 4px 20px rgba(0, 0, 0, 0.3);
    }
    
    .info-card-header {
        color: #d4a574;
        font-size: 18px;
        font-weight: bold;
        margin-bottom: 20px;
        display: flex;
        align-items: center;
        gap: 10px;
        padding-bottom: 15px;
        border-bottom: 1px solid rgba(212, 165, 116, 0.2);
    }
    
    .info-card-body {
        display: flex;
        flex-direction: column;
        gap: 12px;
    }
    
    .info-row {
        display: flex;
        justify-content: space-between;
        padding: 10px;
        border-radius: 8px;
        transition: all 0.3s;
    }
    
    .info-row:hover {
        background: rgba(212, 165, 116, 0.08);
    }
    
    .info-label {
        color: #999;
    }
    
    .info-value {
        color: #fff;
        font-weight: 600;
    }
    
    .items-section {
        background: linear-gradient(135deg, #1e1e1e, #252525);
        border: 1px solid rgba(212, 165, 116, 0.2);
        border-radius: 16px;
        padding: 25px;
        margin-bottom: 25px;
        box-shadow: 0 4px 20px rgba(0, 0, 0, 0.3);
    }
    
    .section-header {
        color: #d4a574;
        font-size: 20px;
        font-weight: bold;
        margin-bottom: 20px;
        display: flex;
        align-items: center;
        gap: 10px;
        padding-bottom: 15px;
        border-bottom: 1px solid rgba(212, 165, 116, 0.2);
    }
    
    .items-table {
        width: 100%;
        border-collapse: collapse;
    }
    
    .items-table thead {
        background: rgba(212, 165, 116, 0.2);
    }
    
    .items-table th {
        color: #d4a574;
        padding: 15px;
        text-align: left;
        font-weight: 600;
    }
    
    .items-table td {
        padding: 15px;
        border-bottom: 1px solid rgba(255, 255, 255, 0.05);
        color: #e0e0e0;
    }
    
    .items-table tbody tr:hover {
        background: rgba(212, 165, 116, 0.05);
    }
    
    .items-table tfoot {
        background: rgba(212, 165, 116, 0.15);
    }
    
    .items-table tfoot td {
        padding: 20px 15px;
        font-size: 18px;
        border: none;
    }
    
    .total-amount {
        color: #d4a574;
        font-size: 24px;
    }
    
    .payment-section {
        background: linear-gradient(135deg, #1e1e1e, #252525);
        border: 1px solid rgba(212, 165, 116, 0.2);
        border-radius: 16px;
        padding: 25px;
        box-shadow: 0 4px 20px rgba(0, 0, 0, 0.3);
    }
    
    .payment-methods {
        display: grid;
        grid-template-columns: repeat(4, 1fr);
        gap: 15px;
        margin-bottom: 20px;
    }
    
    .payment-option {
        cursor: pointer;
    }
    
    .payment-option input[type="radio"] {
        display: none;
    }
    
    .option-card {
        background: rgba(255, 255, 255, 0.05);
        border: 2px solid rgba(212, 165, 116, 0.2);
        border-radius: 12px;
        padding: 20px;
        text-align: center;
        transition: all 0.3s;
    }
    
    .payment-option:hover .option-card {
        background: rgba(212, 165, 116, 0.1);
        border-color: rgba(212, 165, 116, 0.4);
    }
    
    .payment-option input[type="radio"]:checked + .option-card {
        background: linear-gradient(135deg, #d4a574, #f4c794);
        color: #000;
        border-color: #d4a574;
        box-shadow: 0 4px 20px rgba(212, 165, 116, 0.4);
    }
    
    .option-card i {
        font-size: 32px;
        margin-bottom: 10px;
        display: block;
    }
    
    .option-card span {
        font-weight: 600;
    }
    
    .qr-section {
        background: linear-gradient(135deg, rgba(212, 165, 116, 0.15), rgba(212, 165, 116, 0.05));
        border: 2px solid #d4a574;
        border-radius: 12px;
        padding: 25px;
        margin: 20px 0;
        text-align: center;
        animation: fadeIn 0.4s ease-out;
    }
    
    .qr-section h3 {
        color: #d4a574;
        margin-bottom: 20px;
        font-size: 20px;
    }
    
    .qr-section img {
        max-width: 280px;
        width: 100%;
        background: white;
        padding: 15px;
        border-radius: 8px;
        margin: 15px auto;
        display: block;
        box-shadow: 0 4px 15px rgba(0, 0, 0, 0.3);
    }
    
    .qr-info {
        margin-top: 20px;
    }
    
    .qr-info p {
        color: #e0e0e0;
        font-size: 16px;
        margin: 10px 0;
    }
    
    .qr-info strong {
        color: #d4a574;
        font-size: 20px;
    }
    
    .btn-submit {
        width: 100%;
        background: linear-gradient(135deg, #d4a574, #f4c794);
        color: #000;
        border: none;
        padding: 18px;
        border-radius: 12px;
        font-size: 18px;
        font-weight: bold;
        cursor: pointer;
        margin-top: 20px;
        transition: all 0.3s;
        display: flex;
        align-items: center;
        justify-content: center;
        gap: 10px;
    }
    
    .btn-submit:hover {
        transform: translateY(-2px);
        box-shadow: 0 6px 25px rgba(212, 165, 116, 0.5);
    }
    
    @media (max-width: 768px) {
        .checkout-grid {
            grid-template-columns: 1fr;
        }
        
        .payment-methods {
            grid-template-columns: repeat(2, 1fr);
        }
    }
    
</style>

<div class="checkout-container">
    <div class="checkout-header">
        <h1><i class="fas fa-receipt"></i> Thanh toán - Bàn <?= $order['table_number'] ?></h1>
        <button class="btn-back" onclick="window.location.hash = ''">
            <i class="fas fa-arrow-left"></i> Quay lại
        </button>
    </div>

    <div class="checkout-grid">
        <div class="info-card">
            <div class="info-card-header">
                <i class="fas fa-user-circle"></i> Thông tin khách hàng
            </div>
            <div class="info-card-body">
                <?php if ($order['customer_name']): ?>
                <div class="info-row">
                    <span class="info-label">Tên khách:</span>
                    <span class="info-value"><?= htmlspecialchars($order['customer_name']) ?></span>
                </div>
                <?php endif; ?>
                
                <?php if ($order['phone']): ?>
                <div class="info-row">
                    <span class="info-label">Số điện thoại:</span>
                    <span class="info-value"><?= htmlspecialchars($order['phone']) ?></span>
                </div>
                <?php endif; ?>
                
                <div class="info-row">
                    <span class="info-label">Số người:</span>
                    <span class="info-value"><?= $order['people'] ?? $order['capacity'] ?></span>
                </div>
            </div>
        </div>

        <div class="info-card">
            <div class="info-card-header">
                <i class="fas fa-clock"></i> Thời gian
            </div>
            <div class="info-card-body">
                <div class="info-row">
                    <span class="info-label">Thời gian sử dụng:</span>
                    <span class="info-value">
                        <?= $hours > 0 ? "$hours giờ $minutes phút" : "$minutes phút" ?>
                    </span>
                </div>
                
                <div class="info-row">
                    <span class="info-label">Ngày:</span>
                    <span class="info-value"><?= $start_time->format('d/m/Y') ?></span>
                </div>
                
                <div class="info-row">
                    <span class="info-label">Giờ vào:</span>
                    <span class="info-value"><?= $start_time->format('H:i') ?></span>
                </div>
                
                <div class="info-row">
                    <span class="info-label">Giờ ra:</span>
                    <span class="info-value"><?= $end_time->format('H:i') ?></span>
                </div>
            </div>
        </div>
    </div>

    <div class="items-section">
        <div class="section-header">
            <i class="fas fa-utensils"></i> Danh sách món ăn
        </div>
        <table class="items-table">
            <thead>
                <tr>
                    <th>Món ăn</th>
                    <th>Đơn giá</th>
                    <th>Số lượng</th>
                    <th>Thành tiền</th>
                </tr>
            </thead>
            <tbody>
                <?php foreach ($items as $item): ?>
                <tr>
                    <td><?= htmlspecialchars($item['name']) ?></td>
                    <td><?= number_format($item['price']) ?> VNĐ</td>
                    <td>x<?= $item['quantity'] ?></td>
                    <td><?= number_format($item['subtotal']) ?> VNĐ</td>
                </tr>
                <?php endforeach; ?>
            </tbody>
            <tfoot>
                <tr>
                    <td colspan="3"><strong>TỔNG CỘNG:</strong></td>
                    <td><strong class="total-amount"><?= number_format($total) ?> VNĐ</strong></td>
                </tr>
            </tfoot>
        </table>
        
        <div id="qrCodeSection" style="display: none; background: linear-gradient(135deg, rgba(212, 165, 116, 0.15), rgba(212, 165, 116, 0.05)); border: 2px solid #d4a574; border-radius: 12px; padding: 25px; margin: 20px 0; text-align: center;">
            <h3 style="color: #d4a574; margin-bottom: 20px; font-size: 20px;">
                <i class="fas fa-qrcode"></i> Quét mã QR để thanh toán
            </h3>
            <img src="../../assets/uploads/QRPay/QR_cropped.jpg" alt="QR Code" 
                 onerror="this.src='../../assets/uploads/QRPay/QR.jpg'"
                 style="max-width: 280px; width: 100%; background: white; padding: 15px; border-radius: 8px; margin: 15px auto; display: block; box-shadow: 0 4px 15px rgba(0, 0, 0, 0.3);">
            <div style="margin-top: 20px;">
                <p style="color: #e0e0e0; font-size: 16px; margin: 10px 0;">
                    Số tiền: <strong style="color: #d4a574; font-size: 20px;"><?= number_format($total) ?> VNĐ</strong>
                </p>
                <p style="color: #e0e0e0; font-size: 16px; margin: 10px 0;">
                    Nội dung chuyển khoản: <strong style="color: #d4a574; font-size: 20px;">DH<?= $order_id ?></strong>
                </p>
            </div>
        </div>
    </div>

    <script>
    function toggleQR(show) {
        var qr = document.getElementById('qrCodeSection');
        if (qr) {
            qr.style.display = show ? 'block' : 'none';
        }
    }
    </script>

    <div class="payment-section">
        <div class="section-header">
            <i class="fas fa-credit-card"></i> Phương thức thanh toán
        </div>
        <form id="paymentForm" data-order-id="<?= $order_id ?>" data-total="<?= $total ?>">
            <div class="payment-methods">
                <label class="payment-option">
                    <input type="radio" name="payment_method" value="cash" id="payment_cash" onclick="toggleQR(false)">
                    <div class="option-card">
                        <i class="fas fa-money-bill-wave"></i>
                        <span>Tiền mặt</span>
                    </div>
                </label>
                
                <label class="payment-option">
                    <input type="radio" name="payment_method" value="card" id="payment_card" onclick="toggleQR(false)">
                    <div class="option-card">
                        <i class="fas fa-credit-card"></i>
                        <span>Thẻ</span>
                    </div>
                </label>
                
                <label class="payment-option">
                    <input type="radio" name="payment_method" value="transfer" id="payment_transfer" onclick="toggleQR(true)">
                    <div class="option-card">
                        <i class="fas fa-exchange-alt"></i>
                        <span>Chuyển khoản</span>
                    </div>
                </label>
                
                <label class="payment-option">
                    <input type="radio" name="payment_method" value="momo" id="payment_momo" onclick="toggleQR(false)">
                    <div class="option-card">
                        <i class="fas fa-mobile-alt"></i>
                        <span>MoMo</span>
                    </div>
                </label>
            </div>
            
            <button type="submit" class="btn-submit">
                <i class="fas fa-check-circle"></i>
                Xác nhận thanh toán <?= number_format($total) ?> VNĐ
            </button>
        </form>
    </div>
</div>

