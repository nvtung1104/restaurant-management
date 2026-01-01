<?php
require_once '../../../config/database.php';
require_once '../../../config/constants.php';
require_once '../../../config/auth.php';
require_once '../../../models/User.php';

requireRole(ROLE_MANAGER);
$user = getCurrentUser();
$pageTitle = 'Sửa thông tin nhân viên';

$error = '';
$success = '';

$id = (int)($_GET['id'] ?? 0);

if ($id == 0) {
    header('Location: ../user_list.php');
    exit;
}

// Lấy thông tin nhân viên
$stmt = $conn->prepare("SELECT * FROM users WHERE id = ?");
$stmt->execute([$id]);
$employee = $stmt->fetch(PDO::FETCH_ASSOC);

if (!$employee) {
    header('Location: ../user_list.php');
    exit;
}

// Không cho phép sửa tài khoản manager
if ($employee['role_id'] == ROLE_MANAGER) {
    header('Location: ../user_list.php');
    exit;
}

// Lấy danh sách roles (trừ manager)
$roles_query = "SELECT id, role_name FROM roles WHERE id != 1 ORDER BY id";
$roles_result = $conn->query($roles_query);
$roles = $roles_result->fetchAll(PDO::FETCH_ASSOC);

if ($_SERVER['REQUEST_METHOD'] === 'POST') {
    $username = trim($_POST['username'] ?? '');
    $password = trim($_POST['password'] ?? '');
    $fullname = trim($_POST['fullname'] ?? '');
    $phone = trim($_POST['phone'] ?? '');
    $role_id = (int)($_POST['role_id'] ?? 0);
    
    if (empty($username) || empty($fullname) || $role_id == 0) {
        $error = 'Vui lòng điền đầy đủ thông tin';
    } else {
        // Kiểm tra username đã tồn tại chưa (trừ user hiện tại)
        $checkStmt = $conn->prepare("SELECT id FROM users WHERE username = ? AND id != ?");
        $checkStmt->execute([$username, $id]);
        
        if ($checkStmt->fetch()) {
            $error = 'Tên đăng nhập đã tồn tại';
        } else {
            // Cập nhật thông tin
            if (!empty($password)) {
                // Nếu có đổi mật khẩu
                $hashedPassword = password_hash($password, PASSWORD_DEFAULT);
                $stmt = $conn->prepare("UPDATE users SET username = ?, password = ?, fullname = ?, phone = ?, role_id = ? WHERE id = ?");
                $result = $stmt->execute([$username, $hashedPassword, $fullname, $phone, $role_id, $id]);
            } else {
                // Không đổi mật khẩu
                $stmt = $conn->prepare("UPDATE users SET username = ?, fullname = ?, phone = ?, role_id = ? WHERE id = ?");
                $result = $stmt->execute([$username, $fullname, $phone, $role_id, $id]);
            }
            
            if ($result) {
                $success = 'Cập nhật thông tin thành công!';
                // Reload thông tin nhân viên
                $stmt = $conn->prepare("SELECT * FROM users WHERE id = ?");
                $stmt->execute([$id]);
                $employee = $stmt->fetch(PDO::FETCH_ASSOC);
            } else {
                $error = 'Có lỗi xảy ra, vui lòng thử lại';
            }
        }
    }
}

include '../header.php';
?>

<style>
    .form-container {
        max-width: 800px;
        margin: 0 auto;
        background: #1e1e1e;
        border-radius: 12px;
        padding: 30px;
        border: 1px solid #333;
    }
    
    .form-group {
        margin-bottom: 20px;
    }
    
    .form-group label {
        display: block;
        margin-bottom: 8px;
        color: #e0e0e0;
        font-weight: 600;
        display: flex;
        align-items: center;
        gap: 8px;
    }
    
    .form-group label i {
        color: #d4a574;
        width: 20px;
    }
    
    .form-group input,
    .form-group select {
        width: 100%;
        padding: 12px 16px;
        background: #2a2a2a;
        border: 1px solid #444;
        border-radius: 8px;
        color: #e0e0e0;
        font-size: 15px;
        transition: all 0.3s;
    }
    
    .form-group input:focus,
    .form-group select:focus {
        outline: none;
        border-color: #d4a574;
        background: #333;
    }
    
    .form-note {
        font-size: 13px;
        color: #888;
        margin-top: 5px;
    }
    
    .form-actions {
        display: flex;
        gap: 15px;
        margin-top: 30px;
    }
    
    .btn {
        padding: 12px 24px;
        border: none;
        border-radius: 8px;
        font-size: 15px;
        font-weight: 600;
        cursor: pointer;
        transition: all 0.3s;
        display: inline-flex;
        align-items: center;
        gap: 8px;
        text-decoration: none;
    }
    
    .btn-primary {
        background: linear-gradient(135deg, #d4a574 0%, #8b4513 100%);
        color: white;
    }
    
    .btn-primary:hover {
        transform: translateY(-2px);
        box-shadow: 0 4px 12px rgba(212, 165, 116, 0.3);
    }
    
    .btn-secondary {
        background: #2a2a2a;
        color: #e0e0e0;
        border: 1px solid #444;
    }
    
    .btn-secondary:hover {
        background: #333;
        border-color: #555;
    }
    
    .alert {
        padding: 15px 20px;
        border-radius: 8px;
        margin-bottom: 20px;
        display: flex;
        align-items: center;
        gap: 10px;
    }
    
    .alert-error {
        background: rgba(220, 53, 69, 0.15);
        color: #ff6b6b;
        border: 1px solid rgba(220, 53, 69, 0.3);
    }
    
    .alert-success {
        background: rgba(40, 167, 69, 0.15);
        color: #51cf66;
        border: 1px solid rgba(40, 167, 69, 0.3);
    }
    
    .alert i {
        font-size: 20px;
    }
</style>

<?php if ($error): ?>
<div class="alert alert-error">
    <i class="fas fa-exclamation-circle"></i>
    <span><?= htmlspecialchars($error) ?></span>
</div>
<?php endif; ?>

<?php if ($success): ?>
<div class="alert alert-success">
    <i class="fas fa-check-circle"></i>
    <span><?= htmlspecialchars($success) ?></span>
</div>
<?php endif; ?>

<div class="form-container">
    <form method="POST" action="">
        <div class="form-group">
            <label for="username">
                <i class="fas fa-user"></i>
                Tên đăng nhập
            </label>
            <input type="text" id="username" name="username" required 
                   value="<?= htmlspecialchars($employee['username']) ?>"
                   placeholder="Nhập tên đăng nhập">
        </div>
        
        <div class="form-group">
            <label for="password">
                <i class="fas fa-lock"></i>
                Mật khẩu mới
            </label>
            <input type="password" id="password" name="password" 
                   placeholder="Để trống nếu không đổi mật khẩu">
            <div class="form-note">
                <i class="fas fa-info-circle"></i> Để trống nếu không muốn thay đổi mật khẩu
            </div>
        </div>
        
        <div class="form-group">
            <label for="fullname">
                <i class="fas fa-id-card"></i>
                Họ và tên
            </label>
            <input type="text" id="fullname" name="fullname" required 
                   value="<?= htmlspecialchars($employee['fullname']) ?>"
                   placeholder="Nhập họ và tên">
        </div>
        
        <div class="form-group">
            <label for="phone">
                <i class="fas fa-phone"></i>
                Số điện thoại
            </label>
            <input type="tel" id="phone" name="phone" 
                   value="<?= htmlspecialchars($employee['phone'] ?? '') ?>"
                   placeholder="Nhập số điện thoại (tùy chọn)">
        </div>
        
        <div class="form-group">
            <label for="role_id">
                <i class="fas fa-user-tag"></i>
                Vai trò
            </label>
            <select id="role_id" name="role_id" required>
                <option value="">-- Chọn vai trò --</option>
                <?php foreach ($roles as $role): 
                    $roleDisplayName = '';
                    switch ($role['role_name']) {
                        case 'staff': $roleDisplayName = 'Nhân viên phục vụ'; break;
                        case 'cashier': $roleDisplayName = 'Thu ngân'; break;
                        case 'kitchen': $roleDisplayName = 'Bếp'; break;
                        case 'reception': $roleDisplayName = 'Lễ tân'; break;
                        default: $roleDisplayName = ucfirst($role['role_name']);
                    }
                ?>
                <option value="<?= $role['id'] ?>" <?= $employee['role_id'] == $role['id'] ? 'selected' : '' ?>>
                    <?= htmlspecialchars($roleDisplayName) ?>
                </option>
                <?php endforeach; ?>
            </select>
        </div>
        
        <div class="form-actions">
            <button type="submit" class="btn btn-primary">
                <i class="fas fa-save"></i>
                Cập nhật
            </button>
            <a href="../user_list.php" class="btn btn-secondary">
                <i class="fas fa-times"></i>
                Hủy
            </a>
        </div>
    </form>
</div>

<?php include '../footer.php'; ?>
