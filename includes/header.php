<?php
require_once __DIR__ . '/../config/database.php';
require_once __DIR__ . '/../config/constants.php';
require_once __DIR__ . '/../config/auth.php';
require_once __DIR__ . '/functions.php';

$isLoggedIn = isLoggedIn();
$currentUser = $isLoggedIn ? getCurrentUser() : null;
?>
<!DOCTYPE html>
<html lang="vi">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title><?php echo isset($pageTitle) ? $pageTitle . ' - ' : ''; ?><?= SITE_NAME ?></title>
    <link rel="stylesheet" href="/assets/css/style.css">
    <link rel="stylesheet" href="https://cdnjs.cloudflare.com/ajax/libs/font-awesome/6.4.0/css/all.min.css">
</head>
<body>
    <header class="main-header">
        <nav class="navbar">
            <div class="container">
                <div class="nav-brand">
                    <a href="/index.php">
                        <i class="fas fa-utensils"></i>
                        <span><?= SITE_NAME ?></span>
                    </a>
                </div>
                <ul class="nav-menu">
                    <li><a href="/index.php" class="nav-link">Trang chủ</a></li>
                    <li><a href="/index.php#menu" class="nav-link">Thực đơn</a></li>
                    <li><a href="/index.php#reservation" class="nav-link">Đặt bàn</a></li>
                    <li><a href="/index.php#about" class="nav-link">Giới thiệu</a></li>
                    <li><a href="/index.php#contact" class="nav-link">Liên hệ</a></li>
                    <li class="nav-actions">
                        <?php if ($isLoggedIn && $currentUser): ?>
                        <div class="user-menu">
                            <div class="user-info">
                                <i class="fas fa-user-circle"></i>
                                <div>
                                    <div class="user-name"><?php echo htmlspecialchars($currentUser['fullname'] ?: $currentUser['username']); ?></div>
                                    <div class="user-role"><?php echo htmlspecialchars($currentUser['role_name'] ?? 'staff'); ?></div>
                                </div>
                            </div>
                            <div class="user-dropdown">
                                <?php
                                $dashboardUrl = 'views/staff/dashboard.php';
                                switch ($currentUser['role_id']) {
                                    case ROLE_MANAGER: $dashboardUrl = 'views/manager/dashboard.php'; break;
                                    case ROLE_STAFF: $dashboardUrl = 'views/staff/dashboard.php'; break;
                                    case ROLE_RECEPTION: $dashboardUrl = 'views/reception/dashboard.php'; break;
                                    case ROLE_CASHIER: $dashboardUrl = 'views/cashier/dashboard.php'; break;
                                    case ROLE_KITCHEN: $dashboardUrl = 'views/kitchen/dashboard.php'; break;
                                }
                                ?>
                                <a href="/<?php echo $dashboardUrl; ?>">
                                    <i class="fas fa-tachometer-alt"></i> Dashboard
                                </a>
                                <a href="/logout.php">
                                    <i class="fas fa-sign-out-alt"></i> Đăng xuất
                                </a>
                            </div>
                        </div>
                        <?php else: ?>
                        <a href="/login.php" class="nav-link btn-login">
                            <i class="fas fa-sign-in-alt"></i> Đăng nhập
                        </a>
                        <?php endif; ?>
                    </li>
                </ul>
                <div class="hamburger">
                    <span></span>
                    <span></span>
                    <span></span>
                </div>
            </div>
        </nav>
    </header>
    <main>
