<?php
$pageTitle = "Trang chủ";
require_once 'includes/header.php';

// Lấy menu items nổi bật
$featuredItems = getMenuItems($conn, null, 6);
$categories = countMenuItemsByCategory($conn);

// Count available tables for reservation section
$availableTablesCount = 0;
$resTbl = $conn->query("SELECT COUNT(*) AS c FROM tables WHERE status = 'available'");
if ($resTbl) {
    $rowTbl = $resTbl->fetch(PDO::FETCH_ASSOC);
    $availableTablesCount = (int)($rowTbl['c'] ?? 0);
}
?>

<!-- Hero Section -->
<section class="hero-section">
    <div class="hero-overlay"></div>
    <div class="hero-content">
        <div class="container">
            <h1 class="hero-title" data-i18n="heroTitle">Chào Mừng Đến Nhà Hàng</h1>
            <p class="hero-subtitle" data-i18n="heroSubtitle">Khám phá hương vị ẩm thực tuyệt vời</p>
            <div class="hero-buttons">
                <a href="#menu" class="btn btn-primary">
                    <i class="fas fa-utensils"></i> <span data-i18n="viewMenu">Xem thực đơn</span>
                </a>
                <a href="#reservation" class="btn btn-secondary">
                    <i class="fas fa-calendar-alt"></i> <span data-i18n="bookNow">Đặt bàn ngay</span>
                </a>
            </div>
        </div>
    </div>
    <div class="scroll-indicator">
        <i class="fas fa-chevron-down"></i>
    </div>
</section>

<!-- Features Section -->
<section class="features-section">
    <div class="container">
        <div class="features-grid">
            <div class="feature-card">
                <div class="feature-icon">
                    <i class="fas fa-clock"></i>
                </div>
                <h3 data-i18n="fastService">Phục vụ nhanh</h3>
                <p data-i18n="fastServiceDesc">Đặt món và thanh toán trực tuyến, tiết kiệm thời gian</p>
            </div> 
            <div class="feature-card">
                <div class="feature-icon">
                    <i class="fas fa-star"></i>
                </div>
                <h3 data-i18n="highQuality">Chất lượng cao</h3>
                <p data-i18n="highQualityDesc">Nguyên liệu tươi ngon, chế biến cẩn thận</p>
            </div>
            <div class="feature-card">
                <div class="feature-icon">
                    <i class="fas fa-headset"></i>
                </div>
                <h3 data-i18n="support247">Hỗ trợ 24/7</h3>
                <p data-i18n="support247Desc">Đội ngũ nhân viên luôn sẵn sàng phục vụ bạn</p>
            </div>
        </div>
    </div>
</section>

<!-- Menu Section -->
<section id="menu" class="menu-section">
    <div class="container">
        <div class="section-header">
            <h2 class="section-title" data-i18n="featuredMenu">Thực Đơn Nổi Bật</h2>
            <p class="section-subtitle" data-i18n="featuredMenuDesc">Khám phá những món ăn đặc biệt của chúng tôi</p>
        </div>

        <!-- Category Tabs -->
        <?php if (!empty($categories)): ?>
        <div class="category-tabs">
            <button class="tab-btn active" data-category="all" data-i18n="all">Tất cả</button>
            <?php foreach ($categories as $cat): ?>
            <button class="tab-btn" data-category="<?php echo htmlspecialchars($cat['category']); ?>">
                <?php echo htmlspecialchars($cat['category']); ?>
            </button>
            <?php endforeach; ?>
        </div>
        <?php endif; ?>

        <!-- Menu Items Grid -->
        <div class="menu-grid">
            <?php if (!empty($featuredItems)): ?>
            <?php foreach ($featuredItems as $item): ?>
            <?php
            $name = $item['name'] ?? ($item['item_name'] ?? '');
            // Xử lý đường dẫn ảnh
            if (!empty($item['image'])) {
                // Nếu đã có đường dẫn đầy đủ (bắt đầu với assets/)
                if (strpos($item['image'], 'assets/') === 0) {
                    $img = $item['image'];
                } else {
                    // Nếu chỉ có tên file
                    $img = 'assets/uploads/' . $item['image'];
                }
            } else {
                $img = '';
            }
            $shortDesc = isset($item['description']) ? trim($item['description']) : '';
            if (mb_strlen($shortDesc) > 60) {
                $shortDesc = mb_substr($shortDesc, 0, 60) . '...';
            }
            ?>
            <div class="menu-card" data-category="<?php echo htmlspecialchars($item['category_name']); ?>">
                <div class="menu-card-image">
                    <?php if ($img): ?>
                    <img src="/<?php echo htmlspecialchars($img); ?>" alt="<?php echo htmlspecialchars($name); ?>">
                    <?php else: ?>
                    <div class="menu-placeholder">
                        <i class="fas fa-utensils"></i>
                    </div>
                    <?php endif; ?>
                    <div class="menu-overlay">
                        <button class="btn-view-details"
                            data-id="<?php echo (int)$item['id']; ?>"
                            data-name="<?php echo htmlspecialchars($name); ?>"
                            data-category="<?php echo htmlspecialchars($item['category_name']); ?>"
                            data-price="<?php echo (float)$item['price']; ?>"
                            data-desc="<?php echo htmlspecialchars($item['description']); ?>"
                            data-image="<?php echo htmlspecialchars($img); ?>">
                            <i class="fas fa-eye"></i> <span data-i18n="viewDetails">Xem chi tiết</span>
                        </button>
                    </div>
                </div>
                <div class="menu-card-content">
                    <h3 class="menu-item-name"><?php echo htmlspecialchars($name); ?></h3>
                    <p class="menu-item-desc"><?php echo htmlspecialchars($shortDesc); ?></p>
                    <div class="menu-item-footer">
                        <span class="menu-item-price"><?php echo formatMoney($item['price']); ?></span>
                        <span class="menu-item-category"><?php echo htmlspecialchars($item['category_name']); ?></span>
                    </div>
                </div>
            </div>
            <?php endforeach; ?>
            <?php else: ?>
            <div class="no-items">
                <i class="fas fa-inbox"></i>
                <p data-i18n="noItems">Chưa có món ăn nào trong thực đơn</p>
            </div>
            <?php endif; ?>
        </div>

        <div class="section-footer">
            <a href="/views/public/menu.php" class="btn btn-outline">
                <i class="fas fa-list"></i> <span data-i18n="viewFullMenu">Xem toàn bộ thực đơn</span>
            </a>
        </div>
    </div>
</section>

<!-- Modal: Menu Item Details -->
<div id="menuDetailModal" style="position:fixed; inset:0; display:none; align-items:center; justify-content:center; background:rgba(0,0,0,0.85); z-index:1100; padding:16px; backdrop-filter: blur(5px);">
    <div style="background:#1e1e1e; color:#e0e0e0; width:100%; max-width:900px; border-radius:20px; overflow:hidden; box-shadow:0 20px 60px rgba(0,0,0,0.5); border: 1px solid #333;">
        <div style="display:grid; grid-template-columns: 1fr 1fr; gap:0;">
            <div id="mdImageWrap" style="background:#0f0f0f; min-height:280px; display:flex; align-items:center; justify-content:center;">
                <img id="mdImage" alt="image" style="width:100%; height:100%; object-fit:cover; display:none;">
                <div id="mdPlaceholder" style="font-size:42px; color:#666; display:none;">
                    <i class="fas fa-utensils"></i>
                </div>
            </div>
            <div style="padding:30px; background:#1a1a1a;">
                <div style="display:flex; justify-content:space-between; align-items:center; gap:12px; margin-bottom: 15px;">
                    <h3 id="mdName" style="margin:0; font-weight:700; color:#fff; font-size:24px;"></h3>
                    <button id="mdClose" style="border:none; background:transparent; font-size:32px; cursor:pointer; color:#e0e0e0; width:40px; height:40px; display:flex; align-items:center; justify-content:center; border-radius:50%; transition: all 0.3s;">×</button>
                </div>
                <div style="margin-bottom:12px;">
                    <span id="mdCategory" style="display:inline-block; padding:6px 16px; background:#2a2a2a; color:#a0a0a0; border-radius:20px; font-size:14px; font-weight:600; border: 1px solid #333;"></span>
                </div>
                <div style="margin-bottom:15px; font-weight:700; color:#d4a574; font-size:28px;" id="mdPrice"></div>
                <p id="mdDesc" style="margin:0; line-height:1.8; color:#a0a0a0; font-weight:400; font-size:15px;"></p>
            </div>
        </div>
    </div>
</div>

<style>
#mdClose:hover {
    background: #2a2a2a !important;
    color: #d4a574 !important;
}
@media (max-width: 768px) {
    #menuDetailModal > div > div {
        grid-template-columns: 1fr !important;
    }
    #mdImageWrap {
        min-height: 250px !important;
    }
}
</style>

<!-- Reservation Section -->
<section id="reservation" class="reservation-section">
    <div class="container">
        <div class="reservation-wrapper">
            <div class="reservation-content">
                <h2 class="section-title" data-i18n="onlineReservation">Đặt Bàn Trực Tuyến</h2>
                <p class="section-subtitle" data-i18n="reservationDesc">Đặt bàn ngay để trải nghiệm dịch vụ tốt nhất</p>
                <div style="margin:8px 0 16px 0; color:var(--white); font-weight:600;">
                    Còn <?php echo (int)$availableTablesCount; ?> bàn trống
                </div>
                <form action="<?php echo url('order_table.php'); ?>" method="POST" class="reservation-form">
                    <div class="form-row">
                        <div class="form-group">
                            <label for="customer_name">
                                <i class="fas fa-user"></i> <span data-i18n="fullName">Họ và tên</span>
                            </label>
                            <input type="text" id="customer_name" name="customer_name" required data-i18n-placeholder="fullNamePlaceholder" placeholder="Nhập họ và tên của bạn">
                        </div>
                        <div class="form-group">
                            <label for="phone">
                                <i class="fas fa-phone"></i> <span data-i18n="phone">Số điện thoại</span>
                            </label>
                            <input type="tel" id="phone" name="phone" required data-i18n-placeholder="phonePlaceholder" placeholder="0123 456 789">
                        </div>
                    </div>
                    <div class="form-row">
                        <div class="form-group">
                            <label for="email">
                                <i class="fas fa-envelope"></i> <span data-i18n="email">Email</span>
                            </label>
                            <input type="email" id="email" name="email" data-i18n-placeholder="emailPlaceholder" placeholder="email@example.com">
                        </div>
                        <div class="form-group">
                            <label for="people">
                                <i class="fas fa-users"></i> <span data-i18n="numberOfPeople">Số người</span>
                            </label>
                            <select id="people" name="people" required>
                                <option value="1" data-i18n="people1">1 người</option>
                                <option value="2" selected data-i18n="people2">2 người</option>
                                <option value="3" data-i18n="people3">3 người</option>
                                <option value="4" data-i18n="people4">4 người</option>
                                <option value="5" data-i18n="people5">5 người</option>
                                <option value="6" data-i18n="people6">6 người</option>
                                <option value="7" data-i18n="people7">7+ người</option>
                            </select>
                        </div>
                    </div>
                    <div class="form-row">
                        <div class="form-group">
                            <label for="reservation_time">
                                <i class="fas fa-calendar-alt"></i> <span data-i18n="dateTime">Ngày và giờ</span>
                            </label>
                            <input type="datetime-local" id="reservation_time" name="reservation_time" required>
                        </div>
                    </div>
                    <div class="form-group">
                        <label for="note">
                            <i class="fas fa-comment"></i> <span data-i18n="note">Ghi chú (tùy chọn)</span>
                        </label>
                        <textarea id="note" name="note" rows="3" data-i18n-placeholder="notePlaceholder" placeholder="Yêu cầu đặc biệt, dịp kỷ niệm..."></textarea>
                    </div>
                    <button type="submit" class="btn btn-primary btn-block">
                        <i class="fas fa-check"></i> <span data-i18n="bookTable">Đặt bàn ngay</span>
                    </button>
                </form>
            </div>
            <div class="reservation-image">
                <div class="reservation-stats">
                    <div class="stat-item">
                        <i class="fas fa-utensils"></i>
                        <h3>50+</h3>
                        <p data-i18n="dishes">Món ăn</p>
                    </div>
                    <div class="stat-item">
                        <i class="fas fa-users"></i>
                        <h3>1000+</h3>
                        <p data-i18n="customers">Khách hàng</p>
                    </div>
                    <div class="stat-item">
                        <i class="fas fa-star"></i>
                        <h3>4.8</h3>
                        <p data-i18n="rating">Đánh giá</p>
                    </div>
                </div>
            </div>
        </div>
    </div>
</section>

    <!-- About Section -->
    <section id="about" class="about-section">
        <div class="container">
            <div class="about-wrapper">
                <div class="about-image">
                    <img src="/assets/uploads/me.jpg" alt="Về chúng tôi" style="width: 100%; height: 100%; object-fit: cover; border-radius: 16px;">
                </div>
                <div class="about-content">
                    <h2 class="section-title">Về Chúng Tôi</h2>
                    <p class="about-text">
                        Chúng tôi tự hào là nhà hàng mang đến những trải nghiệm ẩm thực tuyệt vời với không gian ấm cúng và dịch vụ chuyên nghiệp. Menu đa dạng với các món ăn được chế biến từ nguyên liệu tươi ngon, đảm bảo chất lượng và hương vị đặc trưng.
                    </p>
                    <p class="about-text">
                        Với đội ngũ nhân viên nhiệt tình và hệ thống quản lý hiện đại, chúng tôi cam kết mang đến cho khách hàng những bữa ăn ngon miệng và đáng nhớ.
                    </p>
                    <div class="about-features">
                        <div class="about-feature">
                            <i class="fas fa-check-circle"></i>
                            <span>Nguyên liệu tươi ngon</span>
                        </div>
                        <div class="about-feature">
                            <i class="fas fa-check-circle"></i>
                            <span>Đầu bếp chuyên nghiệp</span>
                        </div>
                        <div class="about-feature">
                            <i class="fas fa-check-circle"></i>
                            <span>Không gian sang trọng</span>
                        </div>
                        <div class="about-feature">
                            <i class="fas fa-check-circle"></i>
                            <span>Dịch vụ tận tâm</span>
                        </div>
                    </div>
                </div>
            </div>
        </div>
    </section>

<!-- Contact Section -->
<section id="contact" class="contact-section">
    <div class="container">
        <div class="section-header">
            <h2 class="section-title" data-i18n="contactUs">Liên Hệ Với Chúng Tôi</h2>
            <p class="section-subtitle" data-i18n="contactDesc">Chúng tôi luôn sẵn sàng lắng nghe và phục vụ bạn</p>
        </div>
        <div class="contact-grid">
            <div class="contact-card">
                <div class="contact-icon">
                    <i class="fas fa-map-marker-alt"></i>
                </div>
                <h3 data-i18n="address">Địa chỉ</h3>
                <p>123 Đường ABC, Quận 1, TP.HCM</p>
            </div>
            <div class="contact-card">
                <div class="contact-icon">
                    <i class="fas fa-phone"></i>
                </div>
                <h3 data-i18n="phoneLabel">Điện thoại</h3>
                <p><a href="tel:0338944015">0338 944 015</a></p>
            </div>
            <div class="contact-card">
                <div class="contact-icon">
                    <i class="fas fa-envelope"></i>
                </div>
                <h3 data-i18n="emailLabel">Email</h3>
                <p><a href="mailto:ngvantung1104@gmail.com">ngvantung1104@gmail.com</a></p>
            </div>
            <div class="contact-card">
                <div class="contact-icon">
                    <i class="fas fa-clock"></i>
                </div>
                <h3 data-i18n="openingHours">Giờ mở cửa</h3>
                <p>10:00 - 22:00<br>Hàng ngày</p>
            </div>
        </div>
    </div>
</section>

<!-- Back to Top Button -->
<button id="backToTop" style="position: fixed; bottom: 20px; right: 20px; width: 60px; height: 60px; background: linear-gradient(135deg, #d4a574 0%, #8b4513 100%); color: white; border: none; border-radius: 50%; cursor: pointer; box-shadow: 0 4px 15px rgba(212, 165, 116, 0.4); z-index: 999; display: flex; align-items: center; justify-content: center; font-size: 24px; transition: all 0.3s; opacity: 0; visibility: hidden;">
    <i class="fas fa-arrow-up"></i>
</button>

<!-- Find Reservation Button -->
<button id="findReservationBtn" style="position: fixed; bottom: 90px; right: 20px; width: 60px; height: 60px; background: linear-gradient(135deg, #d4a574 0%, #8b4513 100%); color: white; border: none; border-radius: 50%; cursor: pointer; box-shadow: 0 4px 15px rgba(212, 165, 116, 0.4); z-index: 999; display: flex; align-items: center; justify-content: center; font-size: 24px; transition: all 0.3s;">
    <i class="fas fa-search"></i>
</button>

<!-- Find Reservation Modal -->
<div id="findReservationModal" style="position: fixed; inset: 0; display: none; align-items: center; justify-content: center; background: rgba(0,0,0,0.85); backdrop-filter: blur(5px); z-index: 1100; padding: 16px;">
    <div style="background: #1e1e1e; width: 100%; max-width: 500px; border-radius: 20px; overflow: hidden; box-shadow: 0 20px 60px rgba(0,0,0,0.5); border: 1px solid #333;">
        <div style="background: linear-gradient(135deg, #d4a574 0%, #8b4513 100%); padding: 25px; color: white;">
            <div style="display: flex; justify-content: space-between; align-items: center;">
                <h3 style="margin: 0; font-size: 22px;">
                    <i class="fas fa-search"></i> Tìm Bàn Đã Đặt
                </h3>
                <button id="closeFindModal" style="background: rgba(255,255,255,0.2); border: none; color: white; font-size: 24px; cursor: pointer; padding: 0; width: 36px; height: 36px; border-radius: 50%; transition: all 0.3s;">×</button>
            </div>
            <p style="margin: 10px 0 0 0; opacity: 0.9; font-size: 14px;">Nhập số điện thoại hoặc email để tra cứu</p>
        </div>
        <form id="findReservationForm" style="padding: 30px; background: #1a1a1a;">
            <div style="margin-bottom: 20px;">
                <label style="display: flex; align-items: center; gap: 8px; margin-bottom: 8px; font-weight: 600; color: #e0e0e0;">
                    <i class="fas fa-phone" style="color: #d4a574;"></i> Số điện thoại
                </label>
                <input type="tel" id="searchPhone" name="phone" placeholder="Nhập số điện thoại" style="width: 100%; padding: 12px; border: 1px solid #333; border-radius: 10px; font-size: 15px; transition: all 0.3s; background: #1e1e1e; color: #e0e0e0;">
            </div>
            <div style="margin-bottom: 20px;">
                <label style="display: flex; align-items: center; gap: 8px; margin-bottom: 8px; font-weight: 600; color: #e0e0e0;">
                    <i class="fas fa-envelope" style="color: #d4a574;"></i> Email
                </label>
                <input type="email" id="searchEmail" name="email" placeholder="Nhập email" style="width: 100%; padding: 12px; border: 1px solid #333; border-radius: 10px; font-size: 15px; transition: all 0.3s; background: #1e1e1e; color: #e0e0e0;">
            </div>
            <div id="searchError" style="display: none; background: rgba(220, 53, 69, 0.15); color: #ff6b6b; padding: 12px; border-radius: 10px; margin-bottom: 15px; font-size: 14px; border: 1px solid rgba(220, 53, 69, 0.3);">
                <i class="fas fa-exclamation-circle"></i> <span id="searchErrorMsg"></span>
            </div>
            <div id="searchResult" style="display: none; margin-bottom: 15px;"></div>
            <button type="submit" style="width: 100%; padding: 14px; background: linear-gradient(135deg, #d4a574 0%, #8b4513 100%); color: white; border: none; border-radius: 10px; font-size: 16px; font-weight: 600; cursor: pointer; transition: all 0.3s; display: flex; align-items: center; justify-content: center; gap: 8px;">
                <i class="fas fa-search"></i> <span>Tìm kiếm</span>
            </button>
        </form>
    </div>
</div>

    <script>
        // Menu Detail Modal
        (function(){
            const modal = document.getElementById('menuDetailModal');
            const mdImage = document.getElementById('mdImage');
            const mdPlaceholder = document.getElementById('mdPlaceholder');
            const mdName = document.getElementById('mdName');
            const mdCategory = document.getElementById('mdCategory');
            const mdPrice = document.getElementById('mdPrice');
            const mdDesc = document.getElementById('mdDesc');
            const mdClose = document.getElementById('mdClose');
            
            function openModal(data){
                mdName.textContent = data.name || '';
                mdCategory.textContent = data.category || '';
                mdPrice.textContent = data.priceFormatted || '';
                mdDesc.textContent = data.desc || '';
                
                if (data.image){
                    mdImage.src = data.image;
                    mdImage.style.display = 'block';
                    mdPlaceholder.style.display = 'none';
                } else {
                    mdImage.style.display = 'none';
                    mdPlaceholder.style.display = 'flex';
                }
                modal.style.display = 'flex';
            }
            
            function closeModal(){
                modal.style.display = 'none';
            }
            
            document.addEventListener('click', (e)=>{
                const btn = e.target.closest('.btn-view-details');
                if (!btn) return;
                
                const price = parseFloat(btn.dataset.price || '0');
                const formatter = new Intl.NumberFormat('vi-VN');
                
                openModal({
                    name: btn.dataset.name,
                    category: btn.dataset.category,
                    priceFormatted: formatter.format(price) + ' đ',
                    desc: btn.dataset.desc || '',
                    image: btn.dataset.image || ''
                });
            });
            
            mdClose.addEventListener('click', closeModal);
            modal.addEventListener('click', (e)=>{
                if (e.target === modal) closeModal();
            });
        })();

        // Category Filter
        document.querySelectorAll('.tab-btn').forEach(btn => {
            btn.addEventListener('click', function() {
                document.querySelectorAll('.tab-btn').forEach(b => b.classList.remove('active'));
                this.classList.add('active');
                
                const category = this.dataset.category;
                document.querySelectorAll('.menu-card').forEach(card => {
                    if (category === 'all' || card.dataset.category === category) {
                        card.style.display = 'block';
                    } else {
                        card.style.display = 'none';
                    }
                });
            });
        });

        // Back to Top Button
        (function(){
            const backToTopBtn = document.getElementById('backToTop');
            
            window.addEventListener('scroll', function() {
                if (window.pageYOffset > 300) {
                    backToTopBtn.style.opacity = '1';
                    backToTopBtn.style.visibility = 'visible';
                } else {
                    backToTopBtn.style.opacity = '0';
                    backToTopBtn.style.visibility = 'hidden';
                }
            });
            
            backToTopBtn.addEventListener('click', function() {
                window.scrollTo({
                    top: 0,
                    behavior: 'smooth'
                });
            });

            // Hover effect
            backToTopBtn.addEventListener('mouseenter', function() {
                this.style.transform = 'scale(1.1)';
                this.style.boxShadow = '0 6px 20px rgba(212, 165, 116, 0.6)';
            });
            backToTopBtn.addEventListener('mouseleave', function() {
                this.style.transform = 'scale(1)';
                this.style.boxShadow = '0 4px 15px rgba(212, 165, 116, 0.4)';
            });
        })();

        // Find Reservation Modal
        (function(){
            const findBtn = document.getElementById('findReservationBtn');
            const modal = document.getElementById('findReservationModal');
            const closeBtn = document.getElementById('closeFindModal');
            const form = document.getElementById('findReservationForm');
            const searchError = document.getElementById('searchError');
            const searchErrorMsg = document.getElementById('searchErrorMsg');
            const searchResult = document.getElementById('searchResult');
            const searchPhone = document.getElementById('searchPhone');
            const searchEmail = document.getElementById('searchEmail');

            // Hover effect for button
            findBtn.addEventListener('mouseenter', function() {
                this.style.transform = 'scale(1.1)';
                this.style.boxShadow = '0 6px 20px rgba(212, 165, 116, 0.6)';
            });
            findBtn.addEventListener('mouseleave', function() {
                this.style.transform = 'scale(1)';
                this.style.boxShadow = '0 4px 15px rgba(212, 165, 116, 0.4)';
            });

            // Focus effect for inputs
            [searchPhone, searchEmail].forEach(input => {
                input.addEventListener('focus', function() {
                    this.style.borderColor = '#d4a574';
                    this.style.boxShadow = '0 0 0 3px rgba(212, 165, 116, 0.1)';
                });
                input.addEventListener('blur', function() {
                    this.style.borderColor = '#e2e8f0';
                    this.style.boxShadow = 'none';
                });
            });

            findBtn.addEventListener('click', function() {
                modal.style.display = 'flex';
                searchError.style.display = 'none';
                searchResult.style.display = 'none';
            });

            closeBtn.addEventListener('click', function() {
                modal.style.display = 'none';
                form.reset();
                searchError.style.display = 'none';
                searchResult.style.display = 'none';
            });

            modal.addEventListener('click', function(e) {
                if (e.target === modal) {
                    modal.style.display = 'none';
                    form.reset();
                    searchError.style.display = 'none';
                    searchResult.style.display = 'none';
                }
            });

            form.addEventListener('submit', async function(e) {
                e.preventDefault();
                
                const phone = searchPhone.value.trim();
                const email = searchEmail.value.trim();

                if (!phone && !email) {
                    searchErrorMsg.textContent = 'Vui lòng nhập số điện thoại hoặc email';
                    searchError.style.display = 'block';
                    searchResult.style.display = 'none';
                    return;
                }

                try {
                    const response = await fetch('api/find_reservation.php', {
                        method: 'POST',
                        headers: {
                            'Content-Type': 'application/json'
                        },
                        body: JSON.stringify({ phone, email })
                    });

                    const data = await response.json();

                    if (data.success && data.reservations && data.reservations.length > 0) {
                        searchError.style.display = 'none';
                        searchResult.style.display = 'block';
                        
                        let html = '<div style="max-height: 300px; overflow-y: auto; padding-right: 5px;">';
                        html += '<h4 style="margin: 0 0 15px 0; color: #e0e0e0;">Tìm thấy ' + data.reservations.length + ' đặt bàn:</h4>';
                        
                        data.reservations.forEach(res => {
                            const statusColors = {
                                'pending': { bg: 'rgba(255, 193, 7, 0.15)', text: '#ffd43b', label: 'Chờ xác nhận', border: 'rgba(255, 193, 7, 0.3)' },
                                'confirmed': { bg: 'rgba(33, 150, 243, 0.15)', text: '#4dabf7', label: 'Đã xác nhận', border: 'rgba(33, 150, 243, 0.3)' },
                                'completed': { bg: 'rgba(76, 175, 80, 0.15)', text: '#51cf66', label: 'Hoàn thành', border: 'rgba(76, 175, 80, 0.3)' },
                                'cancelled': { bg: 'rgba(244, 67, 54, 0.15)', text: '#ff6b6b', label: 'Đã hủy', border: 'rgba(244, 67, 54, 0.3)' }
                            };
                            const status = statusColors[res.status] || statusColors['pending'];
                            const date = new Date(res.reservation_time);
                            const dateStr = date.toLocaleDateString('vi-VN') + ' - ' + date.toLocaleTimeString('vi-VN', {hour: '2-digit', minute: '2-digit'});
                            
                            html += '<div style="background: #2a2a2a; padding: 15px; border-radius: 10px; margin-bottom: 10px; border-left: 4px solid #d4a574; border: 1px solid #333; border-left: 4px solid #d4a574;">';
                            html += '<div style="display: flex; justify-content: space-between; align-items: start; margin-bottom: 8px;">';
                            html += '<strong style="color: #fff;">Mã: #' + String(res.id).padStart(6, '0') + '</strong>';
                            html += '<span style="padding: 4px 12px; background: ' + status.bg + '; color: ' + status.text + '; border-radius: 12px; font-size: 12px; font-weight: 600; border: 1px solid ' + status.border + ';">' + status.label + '</span>';
                            html += '</div>';
                            html += '<div style="color: #a0a0a0; font-size: 14px; line-height: 1.8;">';
                            html += '<div><i class="fas fa-user" style="color: #d4a574; width: 16px;"></i> ' + res.customer_name + '</div>';
                            html += '<div><i class="fas fa-calendar" style="color: #d4a574; width: 16px;"></i> ' + dateStr + '</div>';
                            html += '<div><i class="fas fa-users" style="color: #d4a574; width: 16px;"></i> ' + res.people + ' người</div>';
                            html += '</div>';
                            html += '<a href="order_table.php?id=' + res.id + '" style="display: inline-block; margin-top: 10px; color: #d4a574; font-weight: 600; text-decoration: none; transition: all 0.3s;">Xem chi tiết →</a>';
                            html += '</div>';
                        });
                        
                        html += '</div>';
                        searchResult.innerHTML = html;
                    } else {
                        searchResult.style.display = 'none';
                        searchErrorMsg.textContent = 'Không tìm thấy đặt bàn nào với thông tin này';
                        searchError.style.display = 'block';
                    }
                } catch (error) {
                    searchResult.style.display = 'none';
                    searchErrorMsg.textContent = 'Có lỗi xảy ra. Vui lòng thử lại!';
                    searchError.style.display = 'block';
                }
            });
        })();
    </script>

<?php require_once 'includes/footer.php'; ?>
