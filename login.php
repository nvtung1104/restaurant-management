<?php
require_once 'config/database.php';
require_once 'config/constants.php';
require_once 'config/auth.php';
require_once 'models/User.php';

$error = '';
$success = '';

// Lấy danh sách roles
$roles_query = "SELECT id, role_name FROM roles ORDER BY id";
$roles_result = $conn->query($roles_query);
$roles = [];
if ($roles_result) {
    $roles = $roles_result->fetchAll(PDO::FETCH_ASSOC);
}

// Xử lý đăng nhập
if ($_SERVER['REQUEST_METHOD'] === 'POST') {
    $username = trim($_POST['username'] ?? '');
    $password = trim($_POST['password'] ?? '');
    $selected_role = trim($_POST['role'] ?? '');
    
    if (empty($username) || empty($password)) {
        $error = 'Vui lòng nhập đầy đủ thông tin';
    } elseif (empty($selected_role)) {
        $error = 'Vui lòng chọn vai trò đăng nhập';
    } else {
        $userModel = new User($conn);
        $user = $userModel->login($username, $password);
        
        if ($user) {
            // Kiểm tra role có khớp không
            if ($user['role_id'] == $selected_role) {
                $_SESSION['user_id'] = $user['id'];
                $_SESSION['username'] = $user['username'];
                $_SESSION['fullname'] = $user['fullname'];
                $_SESSION['role_id'] = $user['role_id'];
                $_SESSION['role_name'] = $user['role_name'];
                
                // Chuyển hướng theo vai trò
                switch ($user['role_id']) {
                    case ROLE_MANAGER:
                        header('Location: views/manager/dashboard.php');
                        break;
                    case ROLE_STAFF:
                        header('Location: views/staff/dashboard.php');
                        break;
                    case ROLE_RECEPTION:
                        header('Location: views/reception/dashboard.php');
                        break;
                    case ROLE_CASHIER:
                        header('Location: views/cashier/dashboard.php');
                        break;
                    case ROLE_KITCHEN:
                        header('Location: views/kitchen/dashboard.php');
                        break;
                }
                exit;
            } else {
                $error = 'Vai trò không khớp với tài khoản';
            }
        } else {
            $error = 'Tên đăng nhập hoặc mật khẩu không đúng';
        }
    }
}
?>
<!DOCTYPE html>
<html lang="vi">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title>Đăng nhập - <?= SITE_NAME ?></title>
    <link rel="stylesheet" href="https://cdnjs.cloudflare.com/ajax/libs/font-awesome/6.4.0/css/all.min.css">
    <style>
        * { margin: 0; padding: 0; box-sizing: border-box; }
        body {
            font-family: 'Segoe UI', Tahoma, Geneva, Verdana, sans-serif;
            margin: 0;
            padding: 0;
        }
        .login-container {
            min-height: 100vh;
            display: flex;
            align-items: center;
            justify-content: center;
            padding: 2rem;
            background: linear-gradient(135deg, #0f0f0f 0%, #1a1a1a 100%);
            position: relative;
            overflow: hidden;
        }
        .login-container::before {
            content: '';
            position: absolute;
            top: 0;
            left: 0;
            right: 0;
            bottom: 0;
            background: radial-gradient(circle at 50% 50%, rgba(212, 165, 116, 0.1) 0%, transparent 70%);
            pointer-events: none;
        }
        .login-wrapper {
            display: grid;
            grid-template-columns: 1fr 1fr;
            max-width: 1200px;
            width: 100%;
            background: #1e1e1e;
            border-radius: 20px;
            overflow: hidden;
            box-shadow: 0 20px 60px rgba(0,0,0,0.5);
            border: 1px solid #333;
            position: relative;
            z-index: 1;
        }
        .login-left {
            background: linear-gradient(135deg, #8b6f47 0%, #5a4a3a 100%);
            padding: 3rem;
            display: flex;
            flex-direction: column;
            justify-content: center;
            color: white;
            border-right: 1px solid rgba(212, 165, 116, 0.2);
            position: relative;
            overflow: hidden;
        }
        .login-left::before {
            content: '';
            position: absolute;
            top: 0;
            left: 0;
            right: 0;
            bottom: 0;
            background: radial-gradient(circle at 30% 50%, rgba(212, 165, 116, 0.15) 0%, transparent 60%);
            pointer-events: none;
        }
        .login-left > * {
            position: relative;
            z-index: 1;
        }
        .login-brand {
            text-align: center;
            margin-bottom: 3rem;
        }
        .login-brand i {
            font-size: 4rem;
            margin-bottom: 1rem;
            color: #d4a574;
            filter: drop-shadow(0 4px 8px rgba(212, 165, 116, 0.3));
        }
        .login-brand h1 {
            font-size: 2.5rem;
            margin-bottom: 0.5rem;
        }
        .login-brand p {
            font-size: 1.1rem;
            opacity: 0.9;
        }
        .login-features {
            display: flex;
            flex-direction: column;
            gap: 2rem;
        }
        .login-feature {
            display: flex;
            gap: 1rem;
            align-items: center;
        }
        .login-feature i {
            font-size: 2rem;
            width: 60px;
            height: 60px;
            background: rgba(212, 165, 116, 0.25);
            border-radius: 50%;
            display: flex;
            align-items: center;
            justify-content: center;
            border: 2px solid rgba(212, 165, 116, 0.3);
        }
        .login-feature h3 {
            margin-bottom: 0.3rem;
            font-size: 1.1rem;
        }
        .login-feature p {
            opacity: 0.8;
            font-size: 0.9rem;
        }
        .login-right {
            padding: 3rem;
            display: flex;
            align-items: center;
            justify-content: center;
        }
        .login-form-container {
            width: 100%;
            max-width: 450px;
        }
        .login-header {
            text-align: center;
            margin-bottom: 2rem;
        }
        .login-header h2 {
            font-size: 2rem;
            color: #fff;
            margin-bottom: 0.5rem;
        }
        .login-header p {
            color: #a0a0a0;
        }
        .alert {
            padding: 1rem;
            border-radius: 10px;
            margin-bottom: 1.5rem;
            display: flex;
            align-items: center;
            gap: 0.5rem;
        }
        .alert i {
            font-size: 1.2rem;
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
        .login-form .form-group {
            margin-bottom: 1.5rem;
        }
        .login-form label {
            display: flex;
            align-items: center;
            gap: 0.5rem;
            margin-bottom: 0.5rem;
            font-weight: 600;
            color: #e0e0e0;
        }
        .login-form label i {
            color: #d4a574;
            width: 18px;
        }
        .login-form input,
        .login-form select {
            width: 100%;
            padding: 14px 16px;
            border: 1px solid #333;
            border-radius: 10px;
            font-size: 1rem;
            transition: all 0.3s ease;
            box-sizing: border-box;
            background: #1a1a1a;
            color: #e0e0e0;
            font-family: inherit;
        }
        .login-form input::placeholder {
            color: #666;
        }
        .login-form select {
            cursor: pointer;
            appearance: none;
            background-image: url("data:image/svg+xml,%3Csvg xmlns='http://www.w3.org/2000/svg' width='12' height='12' viewBox='0 0 12 12'%3E%3Cpath fill='%23d4a574' d='M6 9L1 4h10z'/%3E%3C/svg%3E");
            background-repeat: no-repeat;
            background-position: right 16px center;
            padding-right: 40px;
        }
        .login-form select option {
            background: #1a1a1a;
            color: #e0e0e0;
        }
        .login-form input:focus,
        .login-form select:focus {
            outline: none;
            border-color: #d4a574;
            background: #2a2a2a;
            box-shadow: 0 0 0 3px rgba(212, 165, 116, 0.1);
        }
        .password-input-wrapper {
            position: relative;
        }
        .password-toggle {
            position: absolute;
            right: 15px;
            top: 50%;
            transform: translateY(-50%);
            background: none;
            border: none;
            color: #a0a0a0;
            cursor: pointer;
            font-size: 1.1rem;
            padding: 5px;
            transition: all 0.3s;
        }
        .password-toggle:hover {
            color: #d4a574;
        }
        .btn-login-submit {
            width: 100%;
            padding: 16px;
            background: linear-gradient(135deg, #d4a574, #8b4513);
            color: white;
            border: none;
            border-radius: 10px;
            font-size: 1.1rem;
            font-weight: 600;
            cursor: pointer;
            display: flex;
            align-items: center;
            justify-content: center;
            gap: 0.5rem;
            transition: all 0.3s ease;
            margin-bottom: 2rem;
        }
        .btn-login-submit:hover {
            transform: translateY(-2px);
            box-shadow: 0 8px 20px rgba(212, 165, 116, 0.3);
        }
        .btn-login-submit i {
            font-size: 1rem;
        }
        .login-footer {
            text-align: center;
            padding-top: 1.5rem;
            border-top: 1px solid #333;
        }
        .login-footer p {
            color: #a0a0a0;
            margin-bottom: 0.5rem;
        }
        .login-footer a {
            color: #d4a574;
            text-decoration: none;
            font-weight: 600;
            transition: all 0.3s;
        }
        .login-footer a:hover {
            color: #c29563;
        }
        .back-to-home {
            text-align: center;
            margin-top: 1.5rem;
        }
        .back-to-home a {
            color: #a0a0a0;
            text-decoration: none;
            display: inline-flex;
            align-items: center;
            gap: 0.5rem;
            transition: color 0.3s ease;
        }
        .back-to-home a:hover {
            color: #d4a574;
        }
        .back-to-home a i {
            font-size: 0.9rem;
        }
        @media (max-width: 768px) {
            .login-wrapper {
                grid-template-columns: 1fr;
            }
            .login-left {
                display: none;
            }
            .login-right {
                padding: 2rem 1.5rem;
            }
        }
    </style>
</head>
<body>
    <div class="login-container">
        <div class="login-wrapper">
            <div class="login-left">
                <div class="login-brand">
                    <i class="fas fa-utensils"></i>
                    <h1><?= SITE_NAME ?></h1>
                    <p>Chào mừng bạn trở lại!</p>
                </div>
                <div class="login-features">
                    <div class="login-feature">
                        <i class="fas fa-shield-alt"></i>
                        <div>
                            <h3>Đăng nhập an toàn</h3>
                            <p>Bảo mật thông tin của bạn</p>
                        </div>
                    </div>
                    <div class="login-feature">
                        <i class="fas fa-users-cog"></i>
                        <div>
                            <h3>Phân quyền rõ ràng</h3>
                            <p>Quản lý theo vai trò</p>
                        </div>
                    </div>
                    <div class="login-feature">
                        <i class="fas fa-chart-line"></i>
                        <div>
                            <h3>Quản lý hệ thống</h3>
                            <p>Theo dõi và quản lý hiệu quả</p>
                        </div>
                    </div>
                </div>
            </div>
            <div class="login-right">
                <div class="login-form-container">
                    <div class="login-header">
                        <h2>Đăng Nhập</h2>
                        <p>Nhập thông tin để truy cập hệ thống</p>
                    </div>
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
                    <form method="POST" action="" class="login-form">
                        <div class="form-group">
                            <label for="role">
                                <i class="fas fa-user-tag"></i>
                                <span>Chọn vai trò</span>
                            </label>
                            <select id="role" name="role" required>
                                <option value="">-- Chọn vai trò --</option>
                                <?php foreach ($roles as $role): 
                                    $roleDisplayName = '';
                                    switch ($role['role_name']) {
                                        case 'manager': $roleDisplayName = 'Quản lý'; break;
                                        case 'staff': $roleDisplayName = 'Nhân viên phục vụ'; break;
                                        case 'cashier': $roleDisplayName = 'Thu ngân'; break;
                                        case 'kitchen': $roleDisplayName = 'Bếp'; break;
                                        case 'reception': $roleDisplayName = 'Lễ tân'; break;
                                        default: $roleDisplayName = ucfirst($role['role_name']);
                                    }
                                ?>
                                <option value="<?= $role['id'] ?>" <?= (isset($_POST['role']) && $_POST['role'] == $role['id']) ? 'selected' : '' ?>>
                                    <?= htmlspecialchars($roleDisplayName) ?>
                                </option>
                                <?php endforeach; ?>
                            </select>
                        </div>
                        <div class="form-group">
                            <label for="username">
                                <i class="fas fa-user"></i>
                                <span>Tên đăng nhập</span>
                            </label>
                            <input type="text" id="username" name="username" required 
                                   placeholder="Nhập tên đăng nhập"
                                   value="<?= isset($_POST['username']) ? htmlspecialchars($_POST['username']) : '' ?>">
                        </div>
                        <div class="form-group">
                            <label for="password">
                                <i class="fas fa-lock"></i>
                                <span>Mật khẩu</span>
                            </label>
                            <div class="password-input-wrapper">
                                <input type="password" id="password" name="password" required 
                                       placeholder="Nhập mật khẩu">
                                <button type="button" class="password-toggle" id="passwordToggle">
                                    <i class="fas fa-eye"></i>
                                </button>
                            </div>
                        </div>
                        <button type="submit" class="btn-login-submit">
                            <span>Đăng nhập</span>
                            <i class="fas fa-arrow-right"></i>
                        </button>
                    </form>
                    <div class="login-footer">
                        <p>Chưa có tài khoản?</p>
                        <a href="register_manager.php">Đăng ký quản lý</a>
                    </div>
                    <div class="back-to-home">
                        <a href="index.php">
                            <i class="fas fa-arrow-left"></i>
                            <span>Về trang chủ</span>
                        </a>
                    </div>
                </div>
            </div>
        </div>
    </div>
    <script>
        // Toggle password visibility
        document.getElementById('passwordToggle').addEventListener('click', function() {
            const passwordInput = document.getElementById('password');
            const icon = this.querySelector('i');
            
            if (passwordInput.type === 'password') {
                passwordInput.type = 'text';
                icon.classList.remove('fa-eye');
                icon.classList.add('fa-eye-slash');
            } else {
                passwordInput.type = 'password';
                icon.classList.remove('fa-eye-slash');
                icon.classList.add('fa-eye');
            }
        });
    </script>
</body>
</html>
