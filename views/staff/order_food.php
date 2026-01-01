<?php
require_once '../../config/database.php';
require_once '../../config/constants.php';
require_once '../../config/auth.php';
require_once '../../models/Food.php';
require_once '../../models/Order.php';
require_once '../../models/Table.php';

requireRole(ROLE_STAFF);
$user = getCurrentUser();

$table_id = $_GET['table_id'] ?? 0;
$tableModel = new Table($conn);
$table = $tableModel->getTableById($table_id);

if (!$table) {
    header('Location: dashboard.php?error=table_not_found');
    exit;
}

$foodModel = new Food($conn);
$foods = $foodModel->getAllFoods();

// Nhóm món theo danh mục
$categories = [];
foreach ($foods as $food) {
    $cat_name = $food['category_name'] ?? 'Khác';
    if (!isset($categories[$cat_name])) {
        $categories[$cat_name] = [];
    }
    $categories[$cat_name][] = $food;
}

if ($_SERVER['REQUEST_METHOD'] == 'POST') {
    $orderModel = new Order($conn);
    
    // Kiểm tra xem bàn đã có order chưa
    $existingOrder = $orderModel->getOrderByTable($table_id);
    
    if (!$existingOrder) {
        // Tạo order mới
        $order_id = $orderModel->create($table_id, $user['id']);
        // Cập nhật trạng thái bàn
        $tableModel->updateStatus($table_id, 'using');
    } else {
        $order_id = $existingOrder['id'];
    }
    
    // Thêm món vào order
    $added_count = 0;
    foreach ($_POST['foods'] as $food_id => $quantity) {
        if ($quantity > 0) {
            $note = $_POST['notes'][$food_id] ?? '';
            $orderModel->addItem($order_id, $food_id, $quantity, $note);
            $added_count++;
        }
    }
    
    header('Location: dashboard.php?success=order_added&count=' . $added_count);
    exit;
}

if (!function_exists('url')) {
    require_once __DIR__ . '/../../includes/functions.php';
}
?>
<!DOCTYPE html>
<html lang="vi">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title>Gọi món - Bàn <?= $table['table_number'] ?></title>
    <link rel="stylesheet" href="/assets/css/dashboard.css">
    <link rel="stylesheet" href="https://cdnjs.cloudflare.com/ajax/libs/font-awesome/6.4.0/css/all.min.css">
    <style>
        body {
            background: #0f0f0f;
            color: #e0e0e0;
            margin: 0;
            font-family: 'Segoe UI', Tahoma, Geneva, Verdana, sans-serif;
        }
        
        .dashboard {
            display: flex;
            min-height: 100vh;
        }
        
        .sidebar {
            width: 250px;
            background: linear-gradient(135deg, #1a1410 0%, #0f0f0f 100%);
            color: white;
            border-right: 1px solid #333;
            position: fixed;
            top: 0;
            left: 0;
            height: 100vh;
            overflow-y: auto;
            z-index: 1000;
        }
        
        .sidebar h2 {
            padding: 25px 20px;
            border-bottom: 1px solid #333;
            font-size: 24px;
            color: #d4a574;
            display: flex;
            align-items: center;
            gap: 12px;
            margin: 0;
        }
        
        .sidebar nav {
            padding: 20px;
            display: flex;
            flex-direction: column;
            height: calc(100vh - 80px);
        }
        
        .sidebar nav a {
            display: flex;
            align-items: center;
            gap: 12px;
            color: #e0e0e0;
            text-decoration: none;
            padding: 13px 15px;
            border-radius: 10px;
            transition: all 0.3s ease;
            margin-bottom: 8px;
        }
        
        .sidebar nav a:hover {
            background: rgba(212, 165, 116, 0.1);
            color: #d4a574;
        }
        
        .nav-badge {
            background: #ff6b6b;
            color: white;
            font-size: 11px;
            padding: 3px 8px;
            border-radius: 10px;
            margin-left: auto;
            font-weight: 700;
            animation: bounce 2s ease-in-out infinite;
        }
        
        @keyframes bounce {
            0%, 100% { transform: translateY(0); }
            50% { transform: translateY(-5px); }
        }
        
        .nav-bottom {
            margin-top: 20px;
            padding-top: 20px;
            border-top: 1px solid #333;
        }
        
        .content {
            flex: 1;
            margin-left: 250px;
            padding: 30px;
        }
        
        .page-header {
            background: linear-gradient(135deg, #1a1410 0%, #2a2420 100%);
            border-radius: 12px;
            padding: 25px 30px;
            margin-bottom: 30px;
            border: 1px solid #333;
            display: flex;
            justify-content: space-between;
            align-items: center;
        }
        
        .page-header h1 {
            font-size: 28px;
            color: #fff;
            margin: 0;
            display: flex;
            align-items: center;
            gap: 12px;
        }
        
        .page-header h1 i {
            color: #d4a574;
        }
        
        .table-info {
            background: rgba(212, 165, 116, 0.15);
            padding: 10px 20px;
            border-radius: 8px;
            border: 1px solid rgba(212, 165, 116, 0.3);
        }
        
        .table-info .table-number {
            font-size: 24px;
            font-weight: 700;
            color: #d4a574;
        }
        
        .category-tabs {
            display: flex;
            gap: 10px;
            margin-bottom: 30px;
            flex-wrap: wrap;
        }
        
        .category-tab {
            padding: 12px 24px;
            background: #1e1e1e;
            border: 1px solid #333;
            border-radius: 10px;
            color: #e0e0e0;
            cursor: pointer;
            transition: all 0.3s;
            font-weight: 600;
        }
        
        .category-tab:hover {
            background: rgba(212, 165, 116, 0.1);
            border-color: #d4a574;
            color: #d4a574;
        }
        
        .category-tab.active {
            background: linear-gradient(135deg, rgba(212, 165, 116, 0.25) 0%, rgba(212, 165, 116, 0.15) 100%);
            border-color: #d4a574;
            color: #d4a574;
        }
        
        .menu-grid {
            display: grid;
            grid-template-columns: repeat(auto-fill, minmax(300px, 1fr));
            gap: 20px;
            margin-bottom: 30px;
        }
        
        .food-card {
            background: #1e1e1e;
            border-radius: 12px;
            padding: 20px;
            border: 1px solid #333;
            transition: all 0.3s;
        }
        
        .food-card:hover {
            transform: translateY(-3px);
            box-shadow: 0 6px 20px rgba(0,0,0,0.4);
            border-color: #d4a574;
        }
        
        .food-card .food-name {
            font-size: 18px;
            font-weight: 700;
            color: #fff;
            margin-bottom: 8px;
        }
        
        .food-card .food-price {
            font-size: 20px;
            color: #d4a574;
            font-weight: 700;
            margin-bottom: 15px;
        }
        
        .food-card .quantity-control {
            display: flex;
            align-items: center;
            gap: 10px;
            margin-bottom: 15px;
        }
        
        .quantity-control button {
            width: 40px;
            height: 40px;
            border-radius: 8px;
            border: 1px solid #444;
            background: #2a2a2a;
            color: #d4a574;
            font-size: 18px;
            cursor: pointer;
            transition: all 0.3s;
        }
        
        .quantity-control button:hover {
            background: #d4a574;
            color: #000;
        }
        
        .quantity-control input {
            width: 60px;
            height: 40px;
            text-align: center;
            background: #2a2a2a;
            border: 1px solid #444;
            border-radius: 8px;
            color: #fff;
            font-size: 16px;
            font-weight: 700;
        }
        
        .food-card .note-input {
            width: 100%;
            padding: 10px;
            background: #2a2a2a;
            border: 1px solid #444;
            border-radius: 8px;
            color: #fff;
            font-size: 14px;
        }
        
        .food-card .note-input:focus {
            outline: none;
            border-color: #d4a574;
        }
        
        .order-summary {
            position: fixed;
            bottom: 0;
            left: 250px;
            right: 0;
            background: linear-gradient(135deg, #1a1410 0%, #2a2420 100%);
            border-top: 2px solid #d4a574;
            padding: 20px 30px;
            display: flex;
            justify-content: space-between;
            align-items: center;
            z-index: 100;
        }
        
        .order-summary .summary-info {
            display: flex;
            gap: 30px;
            align-items: center;
        }
        
        .order-summary .summary-item {
            display: flex;
            flex-direction: column;
        }
        
        .order-summary .summary-label {
            font-size: 12px;
            color: #888;
            margin-bottom: 3px;
        }
        
        .order-summary .summary-value {
            font-size: 20px;
            font-weight: 700;
            color: #d4a574;
        }
        
        .btn-submit-order {
            padding: 15px 40px;
            background: linear-gradient(135deg, #51cf66 0%, #37b24d 100%);
            color: white;
            border: none;
            border-radius: 10px;
            font-size: 18px;
            font-weight: 700;
            cursor: pointer;
            transition: all 0.3s;
            display: flex;
            align-items: center;
            gap: 10px;
        }
        
        .btn-submit-order:hover {
            transform: translateY(-2px);
            box-shadow: 0 6px 20px rgba(81, 207, 102, 0.4);
        }
        
        .btn-submit-order:disabled {
            opacity: 0.5;
            cursor: not-allowed;
            transform: none;
        }
        
        .empty-state {
            text-align: center;
            padding: 60px 20px;
            color: #666;
        }
        
        .empty-state i {
            font-size: 64px;
            margin-bottom: 20px;
            opacity: 0.5;
        }
        
        /* Animation */
        @keyframes pulse {
            0% { transform: scale(1); }
            50% { transform: scale(1.05); }
            100% { transform: scale(1); }
        }
        
        /* Mobile Menu Button */
        .mobile-menu-btn {
            display: none;
            position: fixed;
            top: 20px;
            left: 20px;
            z-index: 1001;
            width: 50px;
            height: 50px;
            background: linear-gradient(135deg, #d4a574 0%, #8b4513 100%);
            border: none;
            border-radius: 12px;
            color: white;
            font-size: 20px;
            cursor: pointer;
            box-shadow: 0 4px 12px rgba(0,0,0,0.3);
            transition: all 0.3s;
        }
        
        .mobile-menu-btn:active {
            transform: scale(0.95);
        }
        
        .mobile-overlay {
            display: none;
            position: fixed;
            top: 0;
            left: 0;
            right: 0;
            bottom: 0;
            background: rgba(0,0,0,0.7);
            z-index: 999;
        }
        
        /* Responsive Design */
        @media (max-width: 768px) {
            .mobile-menu-btn {
                display: flex;
                align-items: center;
                justify-content: center;
            }
            
            .sidebar {
                transform: translateX(-100%);
                transition: transform 0.3s ease;
                z-index: 1000;
            }
            
            .sidebar.active {
                transform: translateX(0);
            }
            
            .mobile-overlay.active {
                display: block;
            }
            
            .content {
                margin-left: 0;
                padding: 90px 15px 140px 15px;
            }
            
            .page-header {
                flex-direction: column;
                gap: 15px;
                text-align: center;
                padding: 20px;
            }
            
            .page-header h1 {
                font-size: 22px;
            }
            
            .category-tabs {
                overflow-x: auto;
                flex-wrap: nowrap;
                padding-bottom: 10px;
                -webkit-overflow-scrolling: touch;
            }
            
            .category-tabs::-webkit-scrollbar {
                height: 4px;
            }
            
            .category-tabs::-webkit-scrollbar-thumb {
                background: #d4a574;
                border-radius: 2px;
            }
            
            .category-tab {
                white-space: nowrap;
                flex-shrink: 0;
                padding: 10px 20px;
                font-size: 14px;
            }
            
            .menu-grid {
                grid-template-columns: 1fr;
                gap: 15px;
            }
            
            .food-card {
                padding: 15px;
            }
            
            .order-summary {
                left: 0;
                flex-direction: column;
                gap: 12px;
                padding: 15px;
            }
            
            .order-summary .summary-info {
                width: 100%;
                justify-content: space-around;
                gap: 20px;
            }
            
            .order-summary .summary-value {
                font-size: 18px;
            }
            
            .btn-submit-order {
                width: 100%;
                padding: 12px 30px;
                font-size: 16px;
            }
        }
        
        @media (max-width: 480px) {
            .page-header h1 {
                font-size: 20px;
            }
            
            .table-info .table-number {
                font-size: 20px;
            }
            
            .food-card .food-name {
                font-size: 16px;
            }
            
            .food-card .food-price {
                font-size: 18px;
            }
            
            .category-tab {
                padding: 8px 16px;
                font-size: 13px;
            }
        }
    </style>
</head>
<body>
    <!-- Mobile Menu Button -->
    <button class="mobile-menu-btn" onclick="toggleMobileMenu()">
        <i class="fas fa-bars"></i>
    </button>
    
    <!-- Mobile Overlay -->
    <div class="mobile-overlay" onclick="toggleMobileMenu()"></div>
    
    <div class="dashboard">
        <aside class="sidebar" id="sidebar">
            <h2><i class="fas fa-user-tie"></i> Nhân viên</h2>
            <nav style="display: flex; flex-direction: column; height: calc(100vh - 80px);">
                <div>
                    <a href="/views/staff/dashboard.php">
                        <i class="fas fa-table"></i>
                        <span>Chọn bàn</span>
                    </a>
                    <a href="/views/staff/table_orders.php">
                        <i class="fas fa-list-alt"></i>
                        <span>Danh sách bàn</span>
                    </a>
                    <a href="/views/staff/my_orders.php">
                        <i class="fas fa-clipboard-list"></i>
                        <span>Món đã order</span>
                        <span class="nav-badge" id="doneItemsBadge" style="display: none;">0</span>
                    </a>
                </div>
                <div style="margin-top: auto; padding-top: 20px; border-top: 1px solid #333;">
                    <a href="/index.php">
                        <i class="fas fa-home"></i>
                        <span>Trang chủ</span>
                    </a>
                    <a href="/logout.php">
                        <i class="fas fa-sign-out-alt"></i>
                        <span>Đăng xuất</span>
                    </a>
                </div>
            </nav>
        </aside>
        
        <main class="content" style="padding-bottom: 120px;">
            <div class="page-header">
                <h1>
                    <i class="fas fa-utensils"></i>
                    Gọi món
                </h1>
                <div class="table-info">
                    <div style="font-size: 12px; color: #888; margin-bottom: 3px;">Bàn số</div>
                    <div class="table-number"><?= $table['table_number'] ?></div>
                </div>
            </div>
            
            <!-- Search Box -->
            <div style="background: #1e1e1e; border-radius: 12px; padding: 20px; margin-bottom: 20px; border: 1px solid #333;">
                <div style="position: relative;">
                    <i class="fas fa-search" style="position: absolute; left: 15px; top: 50%; transform: translateY(-50%); color: #888;"></i>
                    <input type="text" 
                           id="searchInput" 
                           placeholder="Tìm kiếm món ăn..." 
                           style="width: 100%; padding: 14px 14px 14px 45px; background: #2a2a2a; border: 1px solid #444; border-radius: 10px; color: #fff; font-size: 16px;"
                           onkeyup="searchFood()">
                    <button type="button" 
                            id="clearSearch" 
                            onclick="clearSearch()" 
                            style="position: absolute; right: 15px; top: 50%; transform: translateY(-50%); background: none; border: none; color: #888; cursor: pointer; display: none; font-size: 18px;">
                        <i class="fas fa-times-circle"></i>
                    </button>
                </div>
                <div id="searchResults" style="margin-top: 10px; font-size: 14px; color: #888;"></div>
            </div>
            
            <!-- Category Tabs -->
            <div class="category-tabs">
                <button class="category-tab active" onclick="filterCategory('all')">
                    <i class="fas fa-th"></i> Tất cả
                </button>
                <?php foreach (array_keys($categories) as $cat_name): ?>
                <button class="category-tab" onclick="filterCategory('<?= htmlspecialchars($cat_name) ?>')">
                    <?= htmlspecialchars($cat_name) ?>
                </button>
                <?php endforeach; ?>
            </div>
            
            <form method="POST" id="orderForm">
                <?php if (empty($foods)): ?>
                <div class="empty-state">
                    <i class="fas fa-utensils"></i>
                    <h3>Chưa có món ăn nào</h3>
                    <p>Vui lòng liên hệ quản lý để thêm món ăn</p>
                </div>
                <?php else: ?>
                    <?php foreach ($categories as $cat_name => $cat_foods): ?>
                    <div class="category-section" data-category="<?= htmlspecialchars($cat_name) ?>">
                        <h2 style="color: #d4a574; margin-bottom: 20px; font-size: 24px;">
                            <?= htmlspecialchars($cat_name) ?>
                        </h2>
                        <div class="menu-grid">
                            <?php foreach ($cat_foods as $food): ?>
                            <div class="food-card">
                                <div class="food-name"><?= htmlspecialchars($food['name']) ?></div>
                                <div class="food-price"><?= number_format($food['price'], 0, ',', '.') ?>đ</div>
                                
                                <div class="quantity-control">
                                    <button type="button" onclick="decreaseQuantity(<?= $food['id'] ?>)">
                                        <i class="fas fa-minus"></i>
                                    </button>
                                    <input type="number" 
                                           id="qty-<?= $food['id'] ?>" 
                                           name="foods[<?= $food['id'] ?>]" 
                                           value="0" 
                                           min="0" 
                                           max="99"
                                           onchange="updateSummary()"
                                           data-price="<?= $food['price'] ?>">
                                    <button type="button" onclick="increaseQuantity(<?= $food['id'] ?>)">
                                        <i class="fas fa-plus"></i>
                                    </button>
                                </div>
                                
                                <input type="text" 
                                       name="notes[<?= $food['id'] ?>]" 
                                       class="note-input" 
                                       placeholder="Ghi chú (không cay, ít đường...)">
                            </div>
                            <?php endforeach; ?>
                        </div>
                    </div>
                    <?php endforeach; ?>
                <?php endif; ?>
                
                <div class="order-summary">
                    <div class="summary-info">
                        <div class="summary-item">
                            <div class="summary-label">Số món</div>
                            <div class="summary-value" id="totalItems">0</div>
                        </div>
                        <div class="summary-item">
                            <div class="summary-label">Tổng tiền</div>
                            <div class="summary-value" id="totalPrice">0đ</div>
                        </div>
                    </div>
                    <button type="submit" class="btn-submit-order" id="submitBtn" disabled>
                        <i class="fas fa-paper-plane"></i>
                        <span>Gửi order</span>
                    </button>
                </div>
            </form>
        </main>
    </div>
    
    <script>
        function decreaseQuantity(foodId) {
            const input = document.getElementById('qty-' + foodId);
            if (input.value > 0) {
                input.value = parseInt(input.value) - 1;
                updateSummary();
            }
        }
        
        function increaseQuantity(foodId) {
            const input = document.getElementById('qty-' + foodId);
            if (input.value < 99) {
                input.value = parseInt(input.value) + 1;
                updateSummary();
            }
        }
        
        function updateSummary() {
            let totalItems = 0;
            let totalPrice = 0;
            
            document.querySelectorAll('input[type="number"][name^="foods"]').forEach(input => {
                const qty = parseInt(input.value) || 0;
                const price = parseFloat(input.dataset.price) || 0;
                
                totalItems += qty;
                totalPrice += qty * price;
            });
            
            document.getElementById('totalItems').textContent = totalItems;
            document.getElementById('totalPrice').textContent = totalPrice.toLocaleString('vi-VN') + 'đ';
            document.getElementById('submitBtn').disabled = totalItems === 0;
        }
        
        function filterCategory(category) {
            // Clear search
            document.getElementById('searchInput').value = '';
            document.getElementById('clearSearch').style.display = 'none';
            document.getElementById('searchResults').textContent = '';
            
            // Update active tab
            document.querySelectorAll('.category-tab').forEach(tab => {
                tab.classList.remove('active');
            });
            event.target.classList.add('active');
            
            // Show/hide categories
            document.querySelectorAll('.category-section').forEach(section => {
                if (category === 'all' || section.dataset.category === category) {
                    section.style.display = 'block';
                } else {
                    section.style.display = 'none';
                }
            });
            
            // Show all food cards
            document.querySelectorAll('.food-card').forEach(card => {
                card.style.display = 'block';
            });
        }
        
        function searchFood() {
            const searchTerm = document.getElementById('searchInput').value.toLowerCase().trim();
            const clearBtn = document.getElementById('clearSearch');
            const searchResults = document.getElementById('searchResults');
            
            // Show/hide clear button
            clearBtn.style.display = searchTerm ? 'block' : 'none';
            
            if (!searchTerm) {
                // Reset to show all
                document.querySelectorAll('.category-section').forEach(section => {
                    section.style.display = 'block';
                });
                document.querySelectorAll('.food-card').forEach(card => {
                    card.style.display = 'block';
                });
                searchResults.textContent = '';
                return;
            }
            
            // Deactivate all category tabs
            document.querySelectorAll('.category-tab').forEach(tab => {
                tab.classList.remove('active');
            });
            
            let foundCount = 0;
            let visibleSections = new Set();
            
            // Search in food cards
            document.querySelectorAll('.food-card').forEach(card => {
                const foodName = card.querySelector('.food-name').textContent.toLowerCase();
                const section = card.closest('.category-section');
                
                if (foodName.includes(searchTerm)) {
                    card.style.display = 'block';
                    visibleSections.add(section);
                    foundCount++;
                } else {
                    card.style.display = 'none';
                }
            });
            
            // Show/hide sections
            document.querySelectorAll('.category-section').forEach(section => {
                if (visibleSections.has(section)) {
                    section.style.display = 'block';
                } else {
                    section.style.display = 'none';
                }
            });
            
            // Update search results
            if (foundCount > 0) {
                searchResults.innerHTML = '<i class="fas fa-check-circle" style="color: #51cf66;"></i> Tìm thấy ' + foundCount + ' món';
            } else {
                searchResults.innerHTML = '<i class="fas fa-exclamation-circle" style="color: #ff6b6b;"></i> Không tìm thấy món nào';
            }
        }
        
        function clearSearch() {
            document.getElementById('searchInput').value = '';
            document.getElementById('clearSearch').style.display = 'none';
            document.getElementById('searchResults').textContent = '';
            
            // Show all
            document.querySelectorAll('.category-section').forEach(section => {
                section.style.display = 'block';
            });
            document.querySelectorAll('.food-card').forEach(card => {
                card.style.display = 'block';
            });
            
            // Activate "Tất cả" tab
            document.querySelectorAll('.category-tab').forEach((tab, index) => {
                if (index === 0) {
                    tab.classList.add('active');
                } else {
                    tab.classList.remove('active');
                }
            });
        }
        
        // Toggle mobile menu
        function toggleMobileMenu() {
            const sidebar = document.getElementById('sidebar');
            const overlay = document.querySelector('.mobile-overlay');
            const menuBtn = document.querySelector('.mobile-menu-btn');
            
            sidebar.classList.toggle('active');
            overlay.classList.toggle('active');
            
            // Change icon
            const icon = menuBtn.querySelector('i');
            if (sidebar.classList.contains('active')) {
                icon.classList.remove('fa-bars');
                icon.classList.add('fa-times');
            } else {
                icon.classList.remove('fa-times');
                icon.classList.add('fa-bars');
            }
        }
        
        // Close menu when clicking a link
        document.querySelectorAll('.sidebar a').forEach(link => {
            link.addEventListener('click', () => {
                if (window.innerWidth <= 768) {
                    toggleMobileMenu();
                }
            });
        });
        
        // Initialize
        updateSummary();
        
        // Kiểm tra món đã xong
        async function checkDoneItems() {
            try {
                const response = await fetch('../../api/check_done_items.php');
                const data = await response.json();
                
                if (data.success && data.done_count > 0) {
                    const badge = document.getElementById('doneItemsBadge');
                    if (badge) {
                        badge.textContent = data.done_count;
                        badge.style.display = 'inline-block';
                    }
                } else {
                    const badge = document.getElementById('doneItemsBadge');
                    if (badge) {
                        badge.style.display = 'none';
                    }
                }
            } catch (error) {
                console.error('Error checking done items:', error);
            }
        }
        
        // Kiểm tra ngay khi load trang
        checkDoneItems();
        
        // Kiểm tra mỗi 10 giây
        setInterval(checkDoneItems, 10000);
    </script>
</body>
</html>
