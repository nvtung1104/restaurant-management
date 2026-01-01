<?php
require_once '../../config/database.php';
require_once '../../config/constants.php';
require_once '../../config/auth.php';
require_once '../../models/User.php';

requireRole(ROLE_MANAGER);
$user = getCurrentUser();
$pageTitle = 'Quản lý nhân viên';

$userModel = new User($conn);
$users = $userModel->getAllUsers();

// Lấy thống kê cho từng nhân viên
$userStats = [];
foreach ($users as $user) {
    $stats = [
        'tables_served' => 0,      // Nhân viên phục vụ
        'tables_paid' => 0,        // Thu ngân
        'dishes_cooked' => 0,      // Bếp
        'reservations_approved' => 0  // Lễ tân
    ];
    
    switch ($user['role_name']) {
        case 'staff':
            // Đếm số bàn nhân viên đã phục vụ (tạo order)
            $stmt = $conn->prepare("SELECT COUNT(DISTINCT table_id) as count FROM orders WHERE staff_id = ?");
            $stmt->execute([$user['id']]);
            $stats['tables_served'] = $stmt->fetch()['count'];
            break;
            
        case 'cashier':
            // Đếm số bàn thu ngân đã thanh toán
            $stmt = $conn->prepare("SELECT COUNT(DISTINCT o.table_id) as count 
                                   FROM payments p 
                                   JOIN orders o ON p.order_id = o.id 
                                   WHERE p.cashier_id = ?");
            $stmt->execute([$user['id']]);
            $stats['tables_paid'] = $stmt->fetch()['count'];
            break;
            
        case 'kitchen':
            // Đếm số món bếp đã nấu (order_items có status done)
            $stmt = $conn->prepare("SELECT COUNT(*) as count 
                                   FROM order_items oi
                                   JOIN orders o ON oi.order_id = o.id
                                   WHERE oi.status IN ('done', 'served')");
            $stmt->execute();
            $stats['dishes_cooked'] = $stmt->fetch()['count'];
            break;
            
        case 'reception':
            // Đếm số đặt bàn lễ tân đã duyệt
            $stmt = $conn->prepare("SELECT COUNT(*) as count 
                                   FROM reservations 
                                   WHERE confirmed_by = ? AND status IN ('confirmed', 'checked_in', 'completed')");
            $stmt->execute([$user['id']]);
            $stats['reservations_approved'] = $stmt->fetch()['count'];
            break;
    }
    
    $userStats[$user['id']] = $stats;
}

include 'header.php';
?>

<style>
    .alert {
        padding: 15px 20px;
        border-radius: 8px;
        margin-bottom: 20px;
        display: flex;
        align-items: center;
        gap: 10px;
    }
    
    .alert-success {
        background: rgba(40, 167, 69, 0.15);
        color: #51cf66;
        border: 1px solid rgba(40, 167, 69, 0.3);
    }
    
    .alert-error {
        background: rgba(220, 53, 69, 0.15);
        color: #ff6b6b;
        border: 1px solid rgba(220, 53, 69, 0.3);
    }
    
    .alert i {
        font-size: 20px;
    }
</style>

<?php if (isset($_GET['success'])): ?>
    <div class="alert alert-success">
        <i class="fas fa-check-circle"></i>
        <span>
        <?php
        switch ($_GET['success']) {
            case 'deleted': echo 'Xóa nhân viên thành công!'; break;
            default: echo 'Thao tác thành công!';
        }
        ?>
        </span>
    </div>
<?php endif; ?>

<?php if (isset($_GET['error'])): ?>
    <div class="alert alert-error">
        <i class="fas fa-exclamation-circle"></i>
        <span>
        <?php
        switch ($_GET['error']) {
            case 'invalid_id': echo 'ID không hợp lệ!'; break;
            case 'cannot_delete_self': echo 'Không thể xóa chính mình!'; break;
            case 'not_found': echo 'Không tìm thấy nhân viên!'; break;
            case 'cannot_delete_manager': echo 'Không thể xóa tài khoản quản lý!'; break;
            case 'delete_failed': echo 'Xóa thất bại!'; break;
            case 'has_relations': echo 'Không thể xóa nhân viên này vì đã có dữ liệu liên quan!'; break;
            default: echo 'Có lỗi xảy ra!';
        }
        ?>
        </span>
    </div>
<?php endif; ?>

<div class="flex-between mb-20">
    <div>
        <p style="color: #a0a0a0;">
            <i class="fas fa-users"></i> Tổng số: <strong style="color: #d4a574;"><?= count($users) ?></strong> nhân viên
        </p>
    </div>
    <a href="user/add.php" class="btn">
        <i class="fas fa-user-plus"></i> Thêm nhân viên
    </a>
</div>

<div class="table-wrapper">
    <table class="data-table">
        <thead>
            <tr>
                <th><i class="fas fa-hashtag"></i> ID</th>
                <th><i class="fas fa-user"></i> Họ tên</th>
                <th><i class="fas fa-id-card"></i> Username</th>
                <th><i class="fas fa-lock"></i> Mật khẩu</th>
                <th><i class="fas fa-user-tag"></i> Vai trò</th>
                <th><i class="fas fa-phone"></i> SĐT</th>
                <th><i class="fas fa-cog"></i> Hành động</th>
            </tr>
        </thead>
        <tbody>
            <?php foreach ($users as $u): ?>
            <tr>
                <td><strong>#<?= $u['id'] ?></strong></td>
                <td>
                    <strong style="color: #fff;"><?= htmlspecialchars($u['fullname']) ?></strong>
                    <?php if ($u['id'] == $user['id']): ?>
                        <span class="badge badge-info" style="margin-left: 8px;">Bạn</span>
                    <?php endif; ?>
                </td>
                <td><code style="color: #d4a574;"><?= htmlspecialchars($u['username']) ?></code></td>
                <td>
                    <?php if ($u['id'] == $user['id']): ?>
                        <!-- Hiển thị mật khẩu của chính mình -->
                        <div style="display: flex; align-items: center; gap: 10px;">
                            <span id="password-<?= $u['id'] ?>" style="font-family: monospace; color: #d4a574;">
                                ••••••••
                            </span>
                            <button onclick="togglePassword(<?= $u['id'] ?>, '<?= htmlspecialchars($u['username']) ?>')" 
                                    class="btn-icon" 
                                    id="toggle-btn-<?= $u['id'] ?>"
                                    title="Hiển thị mật khẩu">
                                <i class="fas fa-eye"></i>
                            </button>
                        </div>
                    <?php elseif ($u['role_name'] == 'manager'): ?>
                        <!-- Admin khác - không được xem -->
                        <span style="font-family: monospace; color: #666;">
                            ••••••••
                        </span>
                        <span style="font-size: 11px; color: #888; margin-left: 8px;">(Bảo mật)</span>
                    <?php else: ?>
                        <!-- Nhân viên khác - được xem -->
                        <div style="display: flex; align-items: center; gap: 10px;">
                            <span id="password-<?= $u['id'] ?>" style="font-family: monospace; color: #d4a574;">
                                ••••••••
                            </span>
                            <button onclick="togglePassword(<?= $u['id'] ?>, '<?= htmlspecialchars($u['username']) ?>')" 
                                    class="btn-icon" 
                                    id="toggle-btn-<?= $u['id'] ?>"
                                    title="Hiển thị mật khẩu">
                                <i class="fas fa-eye"></i>
                            </button>
                        </div>
                    <?php endif; ?>
                </td>
                <td>
                    <?php
                    $roleNames = [
                        'manager' => ['name' => 'Quản lý', 'color' => '#d4a574'],
                        'staff' => ['name' => 'Nhân viên', 'color' => '#42a5f5'],
                        'reception' => ['name' => 'Lễ tân', 'color' => '#66bb6a'],
                        'cashier' => ['name' => 'Thu ngân', 'color' => '#ffc107'],
                        'kitchen' => ['name' => 'Bếp', 'color' => '#ff6b6b']
                    ];
                    $roleInfo = $roleNames[$u['role_name']] ?? ['name' => $u['role_name'], 'color' => '#999'];
                    ?>
                    <span style="color: <?= $roleInfo['color'] ?>; font-weight: 600;">
                        <i class="fas fa-circle" style="font-size: 8px;"></i>
                        <?= $roleInfo['name'] ?>
                    </span>
                </td>
                <td><?= htmlspecialchars($u['phone'] ?? '-') ?></td>
                <td>
                    <div class="flex gap-10">
                        <a href="user/edit.php?id=<?= $u['id'] ?>" class="btn btn-success" style="padding: 6px 12px; font-size: 13px;">
                            <i class="fas fa-edit"></i> Sửa
                        </a>
                        <?php if ($u['role_name'] != 'manager' || $u['id'] == $user['id']): ?>
                        <a href="reset_password.php?user_id=<?= $u['id'] ?>" class="btn btn-warning" style="padding: 6px 12px; font-size: 13px; background: linear-gradient(135deg, #ff9800, #ffb74d); color: #000;">
                            <i class="fas fa-key"></i> Reset MK
                        </a>
                        <?php endif; ?>
                        <?php if ($u['id'] != $user['id']): ?>
                        <a href="user/delete.php?id=<?= $u['id'] ?>" class="btn btn-danger" style="padding: 6px 12px; font-size: 13px;" onclick="return confirm('Bạn có chắc muốn xóa nhân viên <?= htmlspecialchars($u['fullname']) ?>?')">
                            <i class="fas fa-trash"></i> Xóa
                        </a>
                        <?php endif; ?>
                    </div>
                </td>
            </tr>
            <?php endforeach; ?>
        </tbody>
    </table>
</div>

<?php if (empty($users)): ?>
    <div class="empty-state">
        <i class="fas fa-users"></i>
        <h3>Chưa có nhân viên nào</h3>
        <p>Nhấn nút "Thêm nhân viên" để bắt đầu</p>
    </div>
<?php endif; ?>

<script>
// Tự động ẩn alert sau 3 giây
setTimeout(() => {
    const alert = document.querySelector('.alert');
    if (alert) {
        alert.style.opacity = '0';
        alert.style.transition = 'opacity 0.5s';
        setTimeout(() => alert.remove(), 500);
    }
}, 3000);
</script>

<style>
.btn-icon {
    background: rgba(212, 165, 116, 0.1);
    border: 1px solid rgba(212, 165, 116, 0.3);
    color: #d4a574;
    padding: 6px 10px;
    border-radius: 6px;
    cursor: pointer;
    transition: all 0.3s;
    font-size: 14px;
}

.btn-icon:hover {
    background: rgba(212, 165, 116, 0.2);
    border-color: rgba(212, 165, 116, 0.5);
    transform: translateY(-2px);
}

.btn-icon i {
    pointer-events: none;
}
</style>

<script>
const passwordCache = {};

async function togglePassword(userId, username) {
    const passwordSpan = document.getElementById('password-' + userId);
    const toggleBtn = document.getElementById('toggle-btn-' + userId);
    const icon = toggleBtn.querySelector('i');
    
    if (passwordSpan.textContent === '••••••••') {
        // Hiển thị mật khẩu
        if (passwordCache[userId]) {
            passwordSpan.textContent = passwordCache[userId];
            icon.className = 'fas fa-eye-slash';
            toggleBtn.title = 'Ẩn mật khẩu';
        } else {
            // Gọi API để lấy mật khẩu
            try {
                const response = await fetch('/api/get_user_password.php?user_id=' + userId);
                const data = await response.json();
                
                if (data.success) {
                    passwordCache[userId] = data.password;
                    passwordSpan.textContent = data.password;
                    icon.className = 'fas fa-eye-slash';
                    toggleBtn.title = 'Ẩn mật khẩu';
                } else {
                    alert('Không thể lấy mật khẩu: ' + data.message);
                }
            } catch (error) {
                alert('Lỗi khi lấy mật khẩu');
                console.error(error);
            }
        }
    } else {
        // Ẩn mật khẩu
        passwordSpan.textContent = '••••••••';
        icon.className = 'fas fa-eye';
        toggleBtn.title = 'Hiển thị mật khẩu';
    }
}
</script>

<?php include 'footer.php'; ?>
