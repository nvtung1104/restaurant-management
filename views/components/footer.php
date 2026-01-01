    </main>
    
    <footer class="main-footer">
        <div class="container">
            <div class="footer-content">
                <div class="footer-section">
                    <h3>
                        <i class="fas fa-utensils"></i> <?= SITE_NAME ?>
                    </h3>
                    <p>Phục vụ những món ăn ngon nhất với chất lượng tốt nhất</p>
                    <div class="social-links">
                        <a href="#" title="Facebook"><i class="fab fa-facebook"></i></a>
                        <a href="#" title="Instagram"><i class="fab fa-instagram"></i></a>
                        <a href="#" title="YouTube"><i class="fab fa-youtube"></i></a>
                        <a href="#" title="TikTok"><i class="fab fa-tiktok"></i></a>
                    </div>
                </div>
                
                <div class="footer-section">
                    <h4>Liên kết nhanh</h4>
                    <ul>
                        <li><a href="<?= url('index.php') ?>">Trang chủ</a></li>
                        <li><a href="<?= url('index.php#menu') ?>">Thực đơn</a></li>
                        <li><a href="<?= url('index.php#reservation') ?>">Đặt bàn</a></li>
                        <li><a href="<?= url('index.php#about') ?>">Giới thiệu</a></li>
                    </ul>
                </div>
                
                <div class="footer-section">
                    <h4>Thông tin</h4>
                    <ul>
                        <li><i class="fas fa-map-marker-alt"></i> 123 Đường ABC, Quận 1, TP.HCM</li>
                        <li><i class="fas fa-phone"></i> 0123 456 789</li>
                        <li><i class="fas fa-envelope"></i> info@restaurant.com</li>
                        <li><i class="fas fa-clock"></i> 10:00 - 22:00 (Hàng ngày)</li>
                    </ul>
                </div>
                
                <div class="footer-section">
                    <h4>Đăng ký nhận tin</h4>
                    <p>Nhận thông tin về khuyến mãi và sự kiện mới nhất</p>
                    <form class="newsletter-form" onsubmit="return false;">
                        <input type="email" placeholder="Email của bạn" required>
                        <button type="submit">
                            <i class="fas fa-paper-plane"></i>
                        </button>
                    </form>
                </div>
            </div>
            
            <div class="footer-bottom">
                <p>&copy; <?php echo date('Y'); ?> <?= SITE_NAME ?>. All rights reserved.</p>
            </div>
        </div>
    </footer>
    
    <!-- Back to Top Button -->
    <button id="backToTop" class="back-to-top">
        <i class="fas fa-arrow-up"></i>
    </button>
    
    <script>
        // Mobile Menu Toggle
        document.querySelector('.hamburger').addEventListener('click', function() {
            document.querySelector('.nav-menu').classList.toggle('active');
        });
        
        // Back to Top
        const backToTop = document.getElementById('backToTop');
        window.addEventListener('scroll', () => {
            if (window.pageYOffset > 300) {
                backToTop.classList.add('show');
            } else {
                backToTop.classList.remove('show');
            }
        });
        
        backToTop.addEventListener('click', () => {
            window.scrollTo({ top: 0, behavior: 'smooth' });
        });
        
        // Smooth Scroll
        document.querySelectorAll('a[href^="#"]').forEach(anchor => {
            anchor.addEventListener('click', function (e) {
                e.preventDefault();
                const target = document.querySelector(this.getAttribute('href'));
                if (target) {
                    target.scrollIntoView({ behavior: 'smooth', block: 'start' });
                    // Close mobile menu if open
                    document.querySelector('.nav-menu').classList.remove('active');
                }
            });
        });
    </script>
</body>
</html>
