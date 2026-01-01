<?php
require_once '../../config/database.php';
require_once '../../config/constants.php';
require_once '../../config/auth.php';
require_once '../../models/Order.php';
require_once '../../models/Payment.php';
require_once '../../models/Table.php';

requireRole(ROLE_CASHIER);
$user = getCurrentUser();

$order_id = $_GET['order_id'] ?? 0;
$orderModel = new Order($conn);
$paymentModel = new Payment($conn);

$order = $conn->query("SELECT o.*, t.table_number FROM orders o JOIN tables t ON o.table_id = t.id WHERE o.id = $order_id")->fetch();
$items = $orderModel->getOrderDetails($order_id);
$total = $paymentModel->calculateTotal($order_id);

if ($_SERVER['REQUEST_METHOD'] == 'POST') {
    $payment_method = $_POST['payment_method'];
    
    // Tạo thanh toán
    $paymentModel->create($order_id, $user['id'], $total, $payment_method);
    
    // Cập nhật trạng thái order
    $orderModel->updateStatus($order_id, 'paid');
    
    // Cập nhật trạng thái bàn
    $tableModel = new Table($conn);
    $tableModel->updateStatus($order['table_id'], 'available');
    
    header('Location: dashboard.php');
    exit;
}
?>
<!DOCTYPE html>
<html lang="vi">
<head>
    <meta charset="UTF-8">
    <title>Thanh toán</title>
    <?php
    // Đảm bảo functions.php đã được load
    if (!function_exists('url')) {
        require_once __DIR__ . '/../../includes/functions.php';
    }
    ?>
    <link rel="stylesheet" href="<?= url('assets/css/dashboard.css') ?>">
    <link rel="stylesheet" href="https://cdnjs.cloudflare.com/ajax/libs/font-awesome/6.4.0/css/all.min.css">
</head>
<body>
    <div class="dashboard">
        <aside class="sidebar">
            <h2><i class="fas fa-cash-register"></i> Thu ngân</h2>
            <nav>
                <a href="dashboard.php"><i class="fas fa-receipt"></i> Thanh toán</a>
                <div class="nav-bottom">
                    <a href="<?= url('index.php') ?>"><i class="fas fa-home"></i> Trang chủ</a>
                    <a href="<?= url('logout.php') ?>"><i class="fas fa-sign-out-alt"></i> Đăng xuất</a>
                </div>
            </nav>
        </aside>
        <main class="content">
            <header>
                <h1>Thanh toán - Bàn <?= $order['table_number'] ?></h1>
            </header>
            <table class="data-table">
                <thead>
                    <tr>
                        <th>Món</th>
                        <th>Giá</th>
                        <th>SL</th>
                        <th>Thành tiền</th>
                    </tr>
                </thead>
                <tbody>
                    <?php foreach ($items as $item): ?>
                    <tr>
                        <td><?= $item['name'] ?></td>
                        <td><?= number_format($item['price']) ?>đ</td>
                        <td><?= $item['quantity'] ?></td>
                        <td><?= number_format($item['price'] * $item['quantity']) ?>đ</td>
                    </tr>
                    <?php endforeach; ?>
                    <tr>
                        <td colspan="3" style="text-align:right"><strong>Tổng cộng:</strong></td>
                        <td><strong><?= number_format($total) ?>đ</strong></td>
                    </tr>
                </tbody>
            </table>
            <form method="POST" style="margin-top:30px">
                <label>Phương thức thanh toán:</label>
                <select name="payment_method" style="padding:10px; margin:10px 0">
                    <option value="cash">Tiền mặt</option>
                    <option value="card">Thẻ</option>
                    <option value="transfer">Chuyển khoản</option>
                </select>
                <button type="submit" class="btn btn-success">Xác nhận thanh toán</button>
            </form>
        </main>
    </div>
</body>
</html>
