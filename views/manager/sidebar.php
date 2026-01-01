<?php
// Đảm bảo functions.php đã được load
if (!function_exists('url')) {
    require_once __DIR__ . '/../../includes/functions.php';
}

$currentPage = basename($_SERVER['PHP_SELF']);
?>

<style>
/* Manager Sidebar Styles */
@keyframes slideIn {
    from { transform: translateX(-100%); }
    to { transform: translateX(0); }
}

@keyframes pulse {
    0%, 100% { transform: scale(1); }
    50% { transform: scale(1.05); }
}

.manager-sidebar {
    width: 280px;
    background: linear-gradient(180deg, #1a1410 0%, #0f0f0f 100%);
    color: white;
    border-right: 1px solid rgba(212, 165, 116, 0.2);
    position: fixed;
    top: 0;
    left: 0;
    height: 100vh;
    overflow-y: auto;
    overflow-x: hidden;
    z-index: 1000;
    display: flex;
    flex-direction: column;
    box-shadow: 4px 0 20px rgba(0, 0, 0, 0.5);
    animation: slideIn 0.5s ease-out;
}

.manager-sidebar::-webkit-scrollbar {
    width: 0;
    display: none;
}

.manager-sidebar::before {
    content: '';
    position: absolute;
    top: 0;
    left: 0;
    right: 0;
    bottom: 0;
    background: radial-gradient(circle at 50% 20%, rgba(212, 165, 116, 0.15) 0%, transparent 60%);
    pointer-events: none;
    animation: pulse 4s ease-in-out infinite;
}

.manager-sidebar-header {
    padding: 30px 25px;
    border-bottom: 2px solid rgba(212, 165, 116, 0.3);
    position: relative;
    z-index: 1;
}

.manager-sidebar-header h2 {
    font-size: 26px;
    background: linear-gradient(135deg, #d4a574 0%, #f4c794 100%);
    -webkit-background-clip: text;
    -webkit-text-fill-color: transparent;
    background-clip: text;
    display: flex;
    align-items: center;
    gap: 15px;
    margin: 0;
    text-shadow: 0 2px 10px rgba(212, 165, 116, 0.3);
}

.manager-sidebar-header h2 i {
    -webkit-text-fill-color: #d4a574;
    font-size: 28px;
    filter: drop-shadow(0 2px 8px rgba(212, 165, 116, 0.5));
}

.manager-sidebar-menu {
    flex: 1;
    padding: 20px;
    position: relative;
    z-index: 1;
    display: flex;
    flex-direction: column;
    overflow-y: auto;
}

.manager-menu-section {
    margin-bottom: 30px;
}

.manager-menu-section-title {
    font-size: 11px;
    text-transform: uppercase;
    letter-spacing: 1.5px;
    color: #666;
    margin-bottom: 12px;
    padding: 0 15px;
    font-weight: 700;
    display: flex;
    align-items: center;
    gap: 8px;
}

.manager-menu-section-title::before {
    content: '';
    width: 3px;
    height: 12px;
    background: #d4a574;
    border-radius: 2px;
}

.manager-menu-items {
    display: flex;
    flex-direction: column;
    gap: 4px;
}

.manager-menu-items a {
    display: flex;
    align-items: center;
    gap: 15px;
    color: #c0c0c0;
    text-decoration: none;
    padding: 16px 18px;
    border-radius: 12px;
    transition: all 0.4s cubic-bezier(0.4, 0, 0.2, 1);
    border: 1px solid transparent;
    font-size: 15px;
    font-weight: 500;
    position: relative;
    overflow: hidden;
}

.manager-menu-items a::before {
    content: '';
    position: absolute;
    top: 0;
    left: -100%;
    width: 100%;
    height: 100%;
    background: linear-gradient(90deg, transparent, rgba(212, 165, 116, 0.1), transparent);
    transition: left 0.5s;
}

.manager-menu-items a:hover::before {
    left: 100%;
}

.manager-menu-items a:hover {
    background: rgba(212, 165, 116, 0.15);
    border-color: rgba(212, 165, 116, 0.4);
    color: #f4c794;
    transform: translateX(5px);
    box-shadow: 0 4px 15px rgba(212, 165, 116, 0.2);
}

.manager-menu-items a.active {
    background: linear-gradient(135deg, rgba(212, 165, 116, 0.3) 0%, rgba(212, 165, 116, 0.15) 100%);
    border-color: #d4a574;
    color: #f4c794;
    box-shadow: 0 6px 20px rgba(212, 165, 116, 0.3), inset 0 1px 0 rgba(255, 255, 255, 0.1);
    font-weight: 600;
}

.manager-menu-items a.active::after {
    content: '';
    position: absolute;
    left: 0;
    top: 50%;
    transform: translateY(-50%);
    width: 4px;
    height: 60%;
    background: linear-gradient(180deg, #d4a574, #f4c794);
    border-radius: 0 4px 4px 0;
    box-shadow: 0 0 10px rgba(212, 165, 116, 0.5);
}

.manager-menu-items a i {
    width: 24px;
    text-align: center;
    font-size: 18px;
    position: relative;
    z-index: 1;
    transition: transform 0.3s;
}

.manager-menu-items a:hover i {
    transform: scale(1.2) rotate(5deg);
}

.manager-sidebar-footer {
    padding: 20px;
    border-top: 2px solid rgba(212, 165, 116, 0.2);
    position: relative;
    z-index: 1;
}

.manager-sidebar-footer .manager-menu-items {
    gap: 8px;
}

.manager-sidebar-footer a {
    background: rgba(0, 0, 0, 0.4);
}

.manager-sidebar-footer a:hover {
    background: rgba(212, 165, 116, 0.2);
}

/* Adjust content margin for wider sidebar */
.content {
    margin-left: 280px !important;
}

/* Scrollbar */
.manager-sidebar::-webkit-scrollbar,
.manager-sidebar-menu::-webkit-scrollbar {
    width: 6px;
}

.manager-sidebar::-webkit-scrollbar-track,
.manager-sidebar-menu::-webkit-scrollbar-track {
    background: rgba(0, 0, 0, 0.2);
}

.manager-sidebar::-webkit-scrollbar-thumb,
.manager-sidebar-menu::-webkit-scrollbar-thumb {
    background: rgba(212, 165, 116, 0.3);
    border-radius: 3px;
}

.manager-sidebar::-webkit-scrollbar-thumb:hover,
.manager-sidebar-menu::-webkit-scrollbar-thumb:hover {
    background: rgba(212, 165, 116, 0.5);
}

/* Badge for notifications */
.menu-badge {
    background: #dc3545;
    color: #fff;
    font-size: 10px;
    padding: 2px 6px;
    border-radius: 10px;
    margin-left: auto;
    font-weight: 700;
}
</style>

<aside class="manager-sidebar">
    <!-- Header -->
    <div class="manager-sidebar-header">
        <h2>
            <i class="fas fa-crown"></i>
            <span>Quản lý</span>
        </h2>
    </div>

    <!-- Menu chính -->
    <div class="manager-sidebar-menu" style="display: flex; flex-direction: column; height: calc(100vh - 80px);">
        <div>
            <!-- Tổng quan -->
            <div class="manager-menu-section">
                <div class="manager-menu-section-title">
                    Tổng quan
                </div>
                <div class="manager-menu-items">
                    <a href="dashboard.php" class="<?= $currentPage == 'dashboard.php' ? 'active' : '' ?>">
                        <i class="fas fa-chart-pie"></i>
                        <span>Dashboard</span>
                    </a>
                    <a href="revenue.php" class="<?= $currentPage == 'revenue.php' ? 'active' : '' ?>">
                        <i class="fas fa-chart-line"></i>
                        <span>Doanh thu</span>
                    </a>
                </div>
            </div>

            <!-- Quản lý -->
            <div class="manager-menu-section">
                <div class="manager-menu-section-title">
                    Quản lý
                </div>
                <div class="manager-menu-items">
                    <a href="food_list.php" class="<?= $currentPage == 'food_list.php' ? 'active' : '' ?>">
                        <i class="fas fa-utensils"></i>
                        <span>Món ăn</span>
                    </a>
                    <a href="table_list.php" class="<?= $currentPage == 'table_list.php' ? 'active' : '' ?>">
                        <i class="fas fa-chair"></i>
                        <span>Bàn</span>
                    </a>
                    <a href="user_list.php" class="<?= in_array($currentPage, ['user_list.php', 'add_user.php', 'edit_user.php']) ? 'active' : '' ?>">
                        <i class="fas fa-users-cog"></i>
                        <span>Nhân viên</span>
                    </a>
                    <a href="staff_activity.php" class="<?= $currentPage == 'staff_activity.php' ? 'active' : '' ?>">
                        <i class="fas fa-chart-line"></i>
                        <span>Hoạt động NV</span>
                    </a>
                </div>
            </div>
        </div>
        
        <!-- Footer -->
        <div style="margin-top: auto; padding-top: 20px; border-top: 1px solid #333;">
            <div class="manager-menu-items">
                <a href="/index.php">
                    <i class="fas fa-home"></i>
                    <span>Trang chủ</span>
                </a>
                <a href="/logout.php">
                    <i class="fas fa-sign-out-alt"></i>
                <span>Đăng xuất</span>
            </a>
        </div>
    </div>
</aside>
