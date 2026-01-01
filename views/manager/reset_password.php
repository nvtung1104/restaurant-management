<?php
require_once '../../config/database.php';
require_once '../../config/constants.php';
require_once '../../config/auth.php';
require_once '../../models/User.php';

requireRole(ROLE_MANAGER);
$user = getCurrentUser();

$error = '';
$success = '';
$targetUser = null;

// Lấy thông tin user cần reset
if (isset($_GET['user_id'])) {
    $userId = (int)$_GET['user_id'];
    
    $stmt = $conn->prepare("SELECT u.*, r.role_name FROM users u JOIN roles r ON u.role_id = r.id WHERE u.id = ?");
    $stmt->execute([$userId]);
    $targetUser = $stmt->fetch(PDO::FETCH_ASSOC);
    
    if (!$targetUser) {
        $error = 'Không tìm thấy user!';
    } elseif ($targetUser['role_name'] == 'manager' && $targetUser['id'] != $user['id']) {
        $error = 'Không thể reset mật khẩu của quản lý khác!';
        $targetUser = null;
    }
}

// Xử lý reset mật khẩu
if ($_SERVER['REQUEST_METHOD'] == 'POST' && isset($_POST['user_id'])) {
    $userId = (int)$_POST['user_id'];
    $newPassword = $_POST['new_password'] ?? '';
    $confirmPassword = $_POST['confirm_password'] ?? '';
    
    if (empty($newPassword)) {
        $error = 'Vui lòng nhập mật khẩu mới!';
    } elseif (strlen($newPassword) < 6) {
        $error = 'Mật khẩu phải có ít nhất 6 ký tự!';
    } elseif ($newPassword !== $confirmPassword) {
        $error = 'Mật khẩu xác nhận không khớp!';
    } else {
        $userModel = new User($conn);
        if ($userModel->updatePassword($userId, $newPassword)) {
            $success = 'Đã reset mật khẩu thành công!';
            
            // Refresh target user info
            $stmt = $conn->prepare("SELECT u.*, r.role_name FROM users u JOIN roles r ON u.role_id = r.id WHERE u.id = ?");
            $stmt->execute([$userId]);
            $targetUser = $stmt->fetch(PDO::FETCH_ASSOC);
        } else {
            $error = 'Có lỗi xảy ra khi reset mật khẩu!';
        }
    }
}

$pageTitle = 'Reset mật khẩu';
include 'header.php';
?>

<div class="manager-content">
    <div class="page-header">
        <h1><i class="fas fa-key"></i> Reset mật khẩu</h1>
    </div>
    
    <?php if ($error): ?>
        <div class="alert alert-danger">
            <i class="fas fa-exclamation-circle"></i> <?= $error ?>
        </div>
    <?php endif; ?>
    
    <?php if ($success): ?>
        <div class="alert alert-success">
            <i class="fas fa-check-circle"></i> <?= $success ?>
        </div>
    <?php endif; ?>
    
    <?php if ($targetUser): ?>
        <div class="reset-password-card">
            <div class="user-info-section">
                <h3><i class="fas fa-user"></i> Thông tin người dùng</h3>
                <div class="info-grid">
                    <div class="info-item">
                        <label>Họ tên:</label>
                        <span><?= htmlspecialchars($targetUser['fullname']) ?></span>
                    </div>
                    <div class="info-item">
                        <label>Username:</label>
                        <span><?= htmlspecialchars($targetUser['username']) ?></span>
                    </div>
                    <div class="info-item">
                        <label>Vai trò:</label>
                        <span class="role-badge role-<?= $targetUser['role_name'] ?>">
                            <?= ucfirst($targetUser['role_name']) ?>
                        </span>
                    </div>
                </div>
            </div>
            
            <div class="reset-form-section">
                <h3><i class="fas fa-lock"></i> Đặt mật khẩu mới</h3>
                <form method="POST" onsubmit="return confirmReset()">
                    <input type="hidden" name="user_id" value="<?= $targetUser['id'] ?>">
                    
                    <div class="form-group">
                        <label>Mật khẩu mới *</label>
                        <div class="password-input-wrapper">
                            <input type="password" name="new_password" id="newPassword" required 
                                   minlength="6" placeholder="Nhập mật khẩu mới (tối thiểu 6 ký tự)">
                            <button type="button" class="toggle-password" onclick="togglePassword('newPassword')">
                                <i class="fas fa-eye"></i>
                            </button>
                        </div>
                    </div>
                    
                    <div class="form-group">
                        <label>Xác nhận mật khẩu *</label>
                        <div class="password-input-wrapper">
                            <input type="password" name="confirm_password" id="confirmPassword" required 
                                   minlength="6" placeholder="Nhập lại mật khẩu mới">
                            <button type="button" class="toggle-password" onclick="togglePassword('confirmPassword')">
                                <i class="fas fa-eye"></i>
                            </button>
                        </div>
                    </div>
                    
                    <div class="password-strength" id="passwordStrength"></div>
                    
                    <div class="form-actions">
                        <button type="submit" class="btn-reset">
                            <i class="fas fa-key"></i> Reset mật khẩu
                        </button>
                        <a href="user_list.php" class="btn-cancel">
                            <i class="fas fa-times"></i> Hủy
                        </a>
                    </div>
                </form>
            </div>
            
            <div class="warning-section">
                <i class="fas fa-exclamation-triangle"></i>
                <div>
                    <strong>Lưu ý:</strong>
                    <ul>
                        <li>Mật khẩu mới sẽ được lưu an toàn (hash + encryption)</li>
                        <li>Bạn có thể xem lại mật khẩu này từ danh sách user</li>
                        <li>Nhớ thông báo mật khẩu mới cho người dùng</li>
                    </ul>
                </div>
            </div>
        </div>
    <?php endif; ?>
</div>

<style>
.manager-content {
    padding: 30px;
    background: linear-gradient(135deg, #0a0a0a 0%, #1a1410 50%, #0f0f0f 100%);
    min-height: 100vh;
}

.page-header {
    margin-bottom: 30px;
    padding: 25px;
    background: linear-gradient(135deg, #1a1410, #2a2420);
    border-radius: 16px;
    border: 1px solid rgba(212, 165, 116, 0.3);
}

.page-header h1 {
    color: #d4a574;
    font-size: 28px;
    margin: 0;
    display: flex;
    align-items: center;
    gap: 12px;
}



.alert {
    padding: 15px 20px;
    border-radius: 12px;
    margin-bottom: 25px;
    display: flex;
    align-items: center;
    gap: 12px;
    font-size: 15px;
}

.alert-danger {
    background: rgba(220, 53, 69, 0.15);
    color: #ff6b6b;
    border: 1px solid rgba(220, 53, 69, 0.3);
}

.alert-success {
    background: rgba(40, 167, 69, 0.15);
    color: #51cf66;
    border: 1px solid rgba(40, 167, 69, 0.3);
}

.reset-password-card {
    background: linear-gradient(135deg, #1a1410, #0f0f0f);
    border: 1px solid rgba(212, 165, 116, 0.2);
    border-radius: 16px;
    overflow: hidden;
}

.user-info-section, .reset-form-section {
    padding: 30px;
    border-bottom: 1px solid rgba(212, 165, 116, 0.1);
}

.user-info-section h3, .reset-form-section h3 {
    color: #d4a574;
    font-size: 20px;
    margin: 0 0 20px 0;
    display: flex;
    align-items: center;
    gap: 10px;
}

.info-grid {
    display: grid;
    grid-template-columns: repeat(auto-fit, minmax(250px, 1fr));
    gap: 20px;
}

.info-item {
    display: flex;
    flex-direction: column;
    gap: 8px;
}

.info-item label {
    color: #999;
    font-size: 13px;
    font-weight: 600;
}

.info-item span {
    color: #fff;
    font-size: 15px;
}

.role-badge {
    display: inline-block;
    padding: 6px 12px;
    border-radius: 6px;
    font-size: 13px;
    font-weight: 600;
}

.role-manager {
    background: rgba(212, 165, 116, 0.2);
    color: #d4a574;
}

.role-staff, .role-reception, .role-cashier, .role-kitchen {
    background: rgba(33, 150, 243, 0.2);
    color: #2196f3;
}

.form-group {
    margin-bottom: 20px;
}

.form-group label {
    display: block;
    color: #e0e0e0;
    margin-bottom: 8px;
    font-weight: 600;
    font-size: 14px;
}

.password-input-wrapper {
    position: relative;
}

.password-input-wrapper input {
    width: 100%;
    padding: 14px 50px 14px 16px;
    background: rgba(212, 165, 116, 0.05);
    border: 1px solid rgba(212, 165, 116, 0.2);
    border-radius: 10px;
    color: #fff;
    font-size: 15px;
    transition: all 0.3s;
}

.password-input-wrapper input:focus {
    outline: none;
    border-color: #d4a574;
    background: rgba(212, 165, 116, 0.1);
    box-shadow: 0 0 0 3px rgba(212, 165, 116, 0.1);
}

.toggle-password {
    position: absolute;
    right: 12px;
    top: 50%;
    transform: translateY(-50%);
    background: none;
    border: none;
    color: #999;
    cursor: pointer;
    padding: 8px;
    transition: color 0.3s;
}

.toggle-password:hover {
    color: #d4a574;
}

.password-strength {
    margin-top: 10px;
    font-size: 13px;
    min-height: 20px;
}

.form-actions {
    display: flex;
    gap: 15px;
    margin-top: 30px;
}

.btn-reset, .btn-cancel {
    padding: 14px 28px;
    border-radius: 10px;
    font-size: 15px;
    font-weight: 600;
    cursor: pointer;
    transition: all 0.3s;
    border: none;
    display: flex;
    align-items: center;
    gap: 8px;
    text-decoration: none;
}

.btn-reset {
    background: linear-gradient(135deg, #d4a574, #f4c794);
    color: #000;
    flex: 1;
}

.btn-reset:hover {
    transform: translateY(-2px);
    box-shadow: 0 6px 20px rgba(212, 165, 116, 0.4);
}

.btn-cancel {
    background: rgba(255, 255, 255, 0.1);
    color: #999;
    border: 1px solid rgba(255, 255, 255, 0.1);
}

.btn-cancel:hover {
    background: rgba(255, 255, 255, 0.15);
    color: #fff;
}

.warning-section {
    padding: 25px 30px;
    background: rgba(255, 152, 0, 0.1);
    border-top: 2px solid rgba(255, 152, 0, 0.3);
    display: flex;
    gap: 15px;
    color: #ff9800;
}

.warning-section i {
    font-size: 24px;
    margin-top: 3px;
}

.warning-section strong {
    display: block;
    margin-bottom: 8px;
    font-size: 15px;
}

.warning-section ul {
    margin: 0;
    padding-left: 20px;
    color: #ffb74d;
}

.warning-section li {
    margin-bottom: 5px;
    font-size: 14px;
}
</style>

<script>
function togglePassword(inputId) {
    const input = document.getElementById(inputId);
    const button = input.nextElementSibling;
    const icon = button.querySelector('i');
    
    if (input.type === 'password') {
        input.type = 'text';
        icon.classList.remove('fa-eye');
        icon.classList.add('fa-eye-slash');
    } else {
        input.type = 'password';
        icon.classList.remove('fa-eye-slash');
        icon.classList.add('fa-eye');
    }
}

function confirmReset() {
    const newPassword = document.getElementById('newPassword').value;
    const confirmPassword = document.getElementById('confirmPassword').value;
    
    if (newPassword !== confirmPassword) {
        alert('Mật khẩu xác nhận không khớp!');
        return false;
    }
    
    return confirm('Bạn có chắc chắn muốn reset mật khẩu cho user này?');
}

// Password strength indicator
document.getElementById('newPassword').addEventListener('input', function() {
    const password = this.value;
    const strengthDiv = document.getElementById('passwordStrength');
    
    if (password.length === 0) {
        strengthDiv.innerHTML = '';
        return;
    }
    
    let strength = 0;
    let message = '';
    let color = '';
    
    if (password.length >= 6) strength++;
    if (password.length >= 10) strength++;
    if (/[a-z]/.test(password) && /[A-Z]/.test(password)) strength++;
    if (/\d/.test(password)) strength++;
    if (/[^a-zA-Z\d]/.test(password)) strength++;
    
    if (strength <= 2) {
        message = 'Yếu';
        color = '#f44336';
    } else if (strength <= 3) {
        message = 'Trung bình';
        color = '#ff9800';
    } else if (strength <= 4) {
        message = 'Khá';
        color = '#2196f3';
    } else {
        message = 'Mạnh';
        color = '#4caf50';
    }
    
    strengthDiv.innerHTML = `<span style="color: ${color}">Độ mạnh: ${message}</span>`;
});
</script>

<?php include 'footer.php'; ?>
