<?php
$pageTitle = "Thực đơn";
require_once '../../includes/header.php';
require_once '../../models/Food.php';
require_once '../../models/Category.php';

$foodModel = new Food($conn);
$categoryModel = new Category($conn);

$foods = $foodModel->getAllFoods();
$categories = $categoryModel->getAllCategories();

// Debug: Kiểm tra dữ liệu
// echo "Số món ăn: " . count($foods) . "<br>";
// echo "Số danh mục: " . count($categories) . "<br>";
?>

<section style="padding: 100px 0 50px; min-height: 100vh;">
    <div class="container">
        <h1 style="text-align: center; margin-bottom: 40px;">Thực Đơn</h1>
        
        <!-- Category Filter -->
        <div class="category-tabs">
            <button class="tab-btn active" data-category="all">Tất cả</button>
            <?php foreach ($categories as $cat): ?>
            <button class="tab-btn" data-category="<?= $cat['id'] ?>">
                <?= htmlspecialchars($cat['name']) ?>
            </button>
            <?php endforeach; ?>
        </div>
        
        <!-- Menu Grid -->
        <div class="menu-grid">
            <?php if (empty($foods)): ?>
            <div style="text-align: center; padding: 60px 20px; grid-column: 1/-1;">
                <i class="fas fa-utensils" style="font-size: 64px; color: #d4a574; margin-bottom: 20px;"></i>
                <h3 style="color: #fff; margin-bottom: 10px;">Chưa có món ăn nào</h3>
                <p style="color: #888;">Vui lòng import database hoặc thêm món ăn mới</p>
                <a href="<?= url('config/csdl.sql') ?>" style="display: inline-block; margin-top: 20px; padding: 12px 24px; background: #d4a574; color: #000; text-decoration: none; border-radius: 8px; font-weight: 600;">
                    Tải file csdl.sql
                </a>
            </div>
            <?php else: ?>
                <?php foreach ($foods as $food): ?>
                <div class="menu-card" data-category="<?= $food['category_id'] ?>">
                    <div class="menu-card-image">
                        <?php if ($food['image']): ?>
                        <img src="/<?= $food['image'] ?>" alt="<?= htmlspecialchars($food['name']) ?>" onerror="this.parentElement.innerHTML='<div class=\'menu-placeholder\'><i class=\'fas fa-utensils\'></i></div>'">
                        <?php else: ?>
                        <div class="menu-placeholder">
                            <i class="fas fa-utensils"></i>
                        </div>
                        <?php endif; ?>
                    </div>
                    <div class="menu-card-content">
                        <h3><?= htmlspecialchars($food['name']) ?></h3>
                        <p><?= htmlspecialchars($food['description'] ?? '') ?></p>
                        <div class="menu-item-footer">
                            <span class="menu-item-price"><?= number_format($food['price'], 0, ',', '.') ?>đ</span>
                        </div>
                    </div>
                </div>
                <?php endforeach; ?>
            <?php endif; ?>
        </div>
    </div>
</section>

<script>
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
</script>

<?php require_once '../../includes/footer.php'; ?>
