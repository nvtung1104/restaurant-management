<?php
require_once 'config/database.php';
require_once 'config/constants.php';
require_once 'models/User.php';

$error = '';
$success = '';

if ($_SERVER['REQUEST_METHOD'] == 'POST') {
    $register_key = $_POST['register_key'] ?? '';
    
    if ($register_key !== MANAGER_REGISTER_KEY) {
        $error = 'Khóa đăng ký không đúng!';
    } else {
        $username = trim($_POST['username'] ?? '');
        $fullname = trim($_POST['fullname'] ?? '');
        $password = $_POST['password'] ?? '';
        
        // Validate
        if (empty($username) || empty($fullname) || empty($password)) {
            $error = 'Vui lòng điền đầy đủ thông tin bắt buộc!';
        } else {
            $userModel = new User($conn);
            
            // Kiểm tra username đã tồn tại
            if ($userModel->usernameExists($username)) {
                $error = "Tên đăng nhập '$username' đã tồn tại! Vui lòng chọn tên khác.";
            } else {
                $data = [
                    'fullname' => $fullname,
                    'username' => $username,
                    'password' => $password,
                    'email' => trim($_POST['email'] ?? ''),
                    'phone' => trim($_POST['phone'] ?? ''),
                    'register_key' => $register_key
                ];
                
                if ($userModel->registerManager($data)) {
                    $success = 'Đăng ký thành công! Bạn có thể đăng nhập ngay.';
                    // Clear form
                    $_POST = [];
                } else {
                    $error = 'Đăng ký thất bại! Vui lòng thử lại.';
                }
            }
        }
    }
}
?>
<!DOCTYPE html>
<html lang="vi">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title>Đăng ký Quản lý - <?= SITE_NAME ?></title>
    <link rel="stylesheet" href="https://cdnjs.cloudflare.com/ajax/libs/font-awesome/6.4.0/css/all.min.css">
    <style>
        * { margin: 0; padding: 0; box-sizing: border-box; }
        body { 
            font-family: 'Segoe UI', Tahoma, Geneva, Verdana, sans-serif; 
            background: linear-gradient(135deg, #1a1410 0%, #0f0f0f 100%); 
            min-height: 100vh; 
            display: flex; 
            align-items: center; 
            justify-content: center; 
            padding: 40px 20px;
            position: relative;
        }
        body::before {
            content: '';
            position: absolute;
            top: 0;
            left: 0;
            right: 0;
            bottom: 0;
            background: radial-gradient(circle at 50% 30%, rgba(212, 165, 116, 0.15) 0%, transparent 60%);
            pointer-events: none;
        }
        .register-container { 
            background: linear-gradient(135deg, #1e1e1e 0%, #1a1a1a 100%); 
            padding: 40px; 
            border-radius: 20px; 
            box-shadow: 0 20px 60px rgba(0,0,0,0.5), 0 0 0 1px rgba(212, 165, 116, 0.1); 
            width: 100%; 
            max-width: 500px;
            border: 1px solid rgba(212, 165, 116, 0.2);
            position: relative;
            z-index: 1;
            margin: auto;
        }
        .register-container::before {
            content: '';
            position: absolute;
            top: 0;
            left: 0;
            right: 0;
            height: 4px;
            background: linear-gradient(90deg, #d4a574 0%, #8b4513 100%);
            border-radius: 20px 20px 0 0;
        }
        h2 { 
            text-align: center; 
            color: #fff; 
            margin-bottom: 10px;
            margin-top: 10px;
            font-size: 28px;
            display: flex;
            align-items: center;
            justify-content: center;
            gap: 10px;
        }
        h2::before {
            content: '👑';
            font-size: 32px;
            filter: drop-shadow(0 2px 4px rgba(212, 165, 116, 0.3));
        }
        .subtitle {
            text-align: center;
            color: #a0a0a0;
            margin-bottom: 25px;
            font-size: 14px;
        }
        .form-group { margin-bottom: 20px; }
        label { 
            display: flex;
            align-items: center;
            gap: 8px;
            margin-bottom: 8px; 
            color: #e0e0e0; 
            font-weight: 600;
            font-size: 14px;
        }
        label i {
            color: #d4a574;
            width: 16px;
        }
        input { 
            width: 100%; 
            padding: 14px 16px; 
            border: 1px solid #333; 
            border-radius: 10px; 
            font-size: 15px;
            background: #1a1a1a;
            color: #e0e0e0;
            transition: all 0.3s;
        }
        input:focus { 
            outline: none; 
            border-color: #d4a574;
            background: #2a2a2a;
            box-shadow: 0 0 0 3px rgba(212, 165, 116, 0.1);
        }
        input::placeholder {
            color: #666;
        }
        .btn { 
            width: 100%; 
            padding: 14px; 
            background: linear-gradient(135deg, #d4a574 0%, #8b4513 100%); 
            color: white; 
            border: none; 
            border-radius: 10px; 
            font-size: 16px; 
            cursor: pointer; 
            font-weight: 600;
            transition: all 0.3s;
            margin-top: 10px;
        }
        .btn:hover { 
            transform: translateY(-2px);
            box-shadow: 0 8px 20px rgba(212, 165, 116, 0.3);
        }
        .error { 
            background: rgba(220, 53, 69, 0.15); 
            color: #ff6b6b; 
            padding: 12px; 
            border-radius: 10px; 
            margin-bottom: 20px; 
            text-align: center;
            border: 1px solid rgba(220, 53, 69, 0.3);
        }
        .success { 
            background: rgba(40, 167, 69, 0.15); 
            color: #51cf66; 
            padding: 12px; 
            border-radius: 10px; 
            margin-bottom: 20px; 
            text-align: center;
            border: 1px solid rgba(40, 167, 69, 0.3);
        }
        .links { 
            text-align: center; 
            margin-top: 20px; 
        }
        .links a { 
            color: #d4a574; 
            text-decoration: none;
            font-weight: 500;
            transition: all 0.3s;
        }
        .links a:hover {
            color: #c29563;
        }
        .note { 
            background: rgba(212, 165, 116, 0.15); 
            padding: 12px; 
            border-radius: 10px; 
            margin-bottom: 20px; 
            font-size: 13px; 
            color: #d4a574;
            border: 1px solid rgba(212, 165, 116, 0.3);
            display: flex;
            align-items: start;
            gap: 8px;
        }
    </style>
</head>
<body>
    <div class="register-container">
        <h2>Đăng ký Quản lý</h2>
        <p class="subtitle">Tạo tài khoản quản lý hệ thống nhà hàng</p>
        <div class="note">
            <span>⚠️</span>
            <span>Chỉ người có khóa đăng ký mới có thể tạo tài khoản quản lý!</span>
        </div>
        <?php if ($error): ?>
            <div class="error"><?= $error ?></div>
        <?php endif; ?>
        <?php if ($success): ?>
            <div class="success"><?= $success ?></div>
        <?php endif; ?>
        <form method="POST">
            <div class="form-group">
                <label><i class="fas fa-key"></i> Khóa đăng ký *</label>
                <input type="text" name="register_key" required placeholder="Nhập khóa đăng ký">
            </div>
            <div class="form-group">
                <label><i class="fas fa-user"></i> Họ tên *</label>
                <input type="text" name="fullname" required placeholder="Nhập họ và tên">
            </div>
            <div class="form-group">
                <label><i class="fas fa-user-circle"></i> Tên đăng nhập *</label>
                <input type="text" name="username" required placeholder="Nhập tên đăng nhập">
            </div>
            <div class="form-group">
                <label><i class="fas fa-lock"></i> Mật khẩu *</label>
                <input type="password" name="password" required placeholder="Nhập mật khẩu">
            </div>
            <div class="form-group">
                <label><i class="fas fa-envelope"></i> Email</label>
                <input type="email" name="email" placeholder="email@example.com">
            </div>
            <div class="form-group">
                <label><i class="fas fa-phone"></i> Số điện thoại</label>
                <input type="text" name="phone" placeholder="0123 456 789">
            </div>
            <button type="submit" class="btn">
                <i class="fas fa-user-plus"></i> Đăng ký
            </button>
        </form>
        <div class="links">
            <a href="login.php">← Đã có tài khoản? Đăng nhập</a>
            <span style="margin: 0 10px; color: #666;">|</span>
            <a href="index.php">Về trang chủ</a>
        </div>
    </div>
</body>
</html>
