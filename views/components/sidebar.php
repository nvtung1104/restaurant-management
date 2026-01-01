<?php
// Sidebar component - Menu điều hướng theo role
$currentUser = getCurrentUser();
$role = $currentUser['role_name'] ?? 'staff';
$currentPage = basename($_SERVER['PHP_SELF']);
?>
<aside class="sidebar">
    <!-- Header -->
    <div class="sidebar-header">
        <h2>
            <?php
            switch ($role) {
                case 'manager': echo '<i class="fas fa-crown"></i> Quản lý'; break;
                case 'staff': echo '<i class="fas fa-user-tie"></i> Nhân viên'; break;
                case 'reception': echo '<i class="fas fa-concierge-bell"></i> Lễ tân'; break;
                case 'cashier': echo '<i class="fas fa-cash-register"></i> Thu ngân'; break;
                case 'kitchen': echo '<i class="fas fa-hat-chef"></i> Bếp'; break;
                default: echo '<i class="fas fa-tachometer-alt"></i> Dashboard';
            }
            ?>
        </h2>
    </div>

    <!-- Menu chính -->
    <div class="sidebar-menu">
        <?php if ($role == 'manager'): ?>
            <!-- Tổng quan -->
            <div class="menu-section">
                <div class="menu-section-title">Tổng quan</div>
                <div class="menu-items">
                    <a href="dashboard.php" class="<?= $currentPage == 'dashboard.php' ? 'active' : '' ?>">
                        <i class="fas fa-chart-pie"></i> Dashboard
                    </a>
                    <a href="revenue.php" class="<?= $currentPage == 'revenue.php' ? 'active' : '' ?>">
                        <i class="fas fa-dollar-sign"></i> Doanh thu
                    </a>
                </div>
            </div>

            <!-- Quản lý -->
            <div class="menu-section">
                <div class="menu-section-title">Quản lý</div>
                <div class="menu-items">
                    <a href="food_list.php" class="<?= $currentPage == 'food_list.php' ? 'active' : '' ?>">
                        <i class="fas fa-utensils"></i> Món ăn
                    </a>
                    <a href="table_list.php" class="<?= $currentPage == 'table_list.php' ? 'active' : '' ?>">
                        <i class="fas fa-chair"></i> Bàn
                    </a>
                    <a href="user_list.php" class="<?= in_array($currentPage, ['user_list.php', 'add_user.php', 'edit_user.php']) ? 'active' : '' ?>">
                        <i class="fas fa-users-cog"></i> Nhân viên
                    </a>
                </div>
            </div>

        <?php elseif ($role == 'staff'): ?>
            <div class="menu-section">
                <div class="menu-section-title">Phục vụ</div>
                <div class="menu-items">
                    <a href="dashboard.php" class="<?= $currentPage == 'dashboard.php' ? 'active' : '' ?>">
                        <i class="fas fa-table"></i> Chọn bàn
                    </a>
                    <a href="order_food.php" class="<?= $currentPage == 'order_food.php' ? 'active' : '' ?>">
                        <i class="fas fa-utensils"></i> Gọi món
                    </a>
                </div>
            </div>

        <?php elseif ($role == 'reception'): ?>
            <div class="menu-section">
                <div class="menu-section-title">Lễ tân</div>
                <div class="menu-items">
                    <a href="dashboard.php" class="<?= $currentPage == 'dashboard.php' ? 'active' : '' ?>">
                        <i class="fas fa-calendar-check"></i> Đặt bàn
                    </a>
                    <a href="reservation_list.php" class="<?= $currentPage == 'reservation_list.php' ? 'active' : '' ?>">
                        <i class="fas fa-list"></i> Danh sách đặt bàn
                    </a>
                </div>
            </div>

        <?php elseif ($role == 'cashier'): ?>
            <div class="menu-section">
                <div class="menu-section-title">Thu ngân</div>
                <div class="menu-items">
                    <a href="dashboard.php" class="<?= $currentPage == 'dashboard.php' ? 'active' : '' ?>">
                        <i class="fas fa-receipt"></i> Thanh toán
                    </a>
                    <a href="checkout.php" class="<?= $currentPage == 'checkout.php' ? 'active' : '' ?>">
                        <i class="fas fa-cash-register"></i> Thu tiền
                    </a>
                </div>
            </div>

        <?php elseif ($role == 'kitchen'): ?>
            <div class="menu-section">
                <div class="menu-section-title">Bếp</div>
                <div class="menu-items">
                    <a href="dashboard.php" class="<?= $currentPage == 'dashboard.php' ? 'active' : '' ?>">
                        <i class="fas fa-fire"></i> Món cần nấu
                    </a>
                    <a href="completed.php" class="<?= $currentPage == 'completed.php' ? 'active' : '' ?>">
                        <i class="fas fa-check-circle"></i> Đã hoàn thành
                    </a>
                </div>
            </div>
        <?php endif; ?>
    </div>

    <!-- Footer -->
    <div class="sidebar-footer">
        <div class="menu-items">
            <a href="<?= BASE_URL ?>index.php">
                <i class="fas fa-home"></i> Trang chủ
            </a>
            <a href="<?= BASE_URL ?>logout.php">
                <i class="fas fa-sign-out-alt"></i> Đăng xuất
            </a>
        </div>
    </div>
</aside>
