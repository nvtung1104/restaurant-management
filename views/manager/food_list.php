<?php
require_once '../../config/database.php';
require_once '../../config/constants.php';
require_once '../../config/auth.php';
require_once '../../models/Food.php';

requireRole(ROLE_MANAGER);
$user = getCurrentUser();
$pageTitle = 'Quản lý món ăn';

$foodModel = new Food($conn);
$foods = $foodModel->getAllFoods();

// Lấy danh sách categories
$categories = $conn->query("SELECT * FROM categories ORDER BY id")->fetchAll(PDO::FETCH_ASSOC);

// Nhóm món theo danh mục
$foodsByCategory = [];
foreach ($foods as $food) {
    $foodsByCategory[$food['category_name']][] = $food;
}

include 'header.php';
?>

<style>
    .food-image {
        width: 60px;
        height: 60px;
        object-fit: cover;
        border-radius: 8px;
        border: 2px solid #333;
    }
    
    .food-image-placeholder {
        width: 60px;
        height: 60px;
        background: #2a2a2a;
        border-radius: 8px;
        display: flex;
        align-items: center;
        justify-content: center;
        color: #666;
        border: 2px solid #333;
    }
    
    .category-header {
        background: linear-gradient(135deg, rgba(212, 165, 116, 0.2) 0%, rgba(212, 165, 116, 0.1) 100%);
        padding: 15px 20px;
        border-radius: 8px;
        margin: 30px 0 15px 0;
        border-left: 4px solid #d4a574;
    }
    
    .category-header h3 {
        color: #d4a574;
        font-size: 18px;
        margin: 0;
        display: flex;
        align-items: center;
        gap: 10px;
    }
    
    .food-name-cell {
        display: flex;
        align-items: center;
        gap: 15px;
    }
    
    .food-info {
        flex: 1;
    }
    
    .food-info strong {
        color: #fff;
        font-size: 15px;
        display: block;
        margin-bottom: 4px;
    }
    
    .food-info small {
        color: #666;
        font-size: 12px;
    }
</style>

<style>
    .search-box {
        background: #1e1e1e;
        border-radius: 12px;
        padding: 20px;
        margin-bottom: 25px;
        border: 1px solid #333;
    }
    
    .search-input-wrapper {
        position: relative;
        max-width: 500px;
    }
    
    .search-input-wrapper i {
        position: absolute;
        left: 15px;
        top: 50%;
        transform: translateY(-50%);
        color: #666;
    }
    
    .search-input {
        width: 100%;
        padding: 12px 15px 12px 45px;
        background: #1a1a1a;
        border: 1px solid #333;
        border-radius: 8px;
        color: #e0e0e0;
        font-size: 14px;
        transition: all 0.3s;
    }
    
    .search-input:focus {
        outline: none;
        border-color: #d4a574;
        box-shadow: 0 0 0 3px rgba(212, 165, 116, 0.1);
        background: #2a2a2a;
    }
    
    .search-input::placeholder {
        color: #666;
    }
    
    .search-stats {
        display: flex;
        gap: 20px;
        margin-top: 15px;
        padding-top: 15px;
        border-top: 1px solid #333;
    }
    
    .search-stat {
        display: flex;
        align-items: center;
        gap: 8px;
        color: #a0a0a0;
        font-size: 14px;
    }
    
    .search-stat i {
        color: #d4a574;
    }
    
    .search-stat strong {
        color: #d4a574;
    }
    
    .no-results {
        text-align: center;
        padding: 60px 20px;
        color: #666;
        background: #1e1e1e;
        border-radius: 12px;
        border: 1px solid #333;
    }
    
    .no-results i {
        font-size: 48px;
        margin-bottom: 15px;
        opacity: 0.5;
    }
    
    .modal {
        display: none;
        position: fixed;
        top: 0;
        left: 0;
        width: 100%;
        height: 100%;
        background: rgba(0, 0, 0, 0.85);
        z-index: 2000;
        align-items: center;
        justify-content: center;
    }
    
    .modal.active {
        display: flex;
    }
    
    .modal-content {
        background: #1e1e1e;
        border-radius: 12px;
        padding: 30px;
        max-width: 600px;
        width: 90%;
        max-height: 90vh;
        overflow-y: auto;
        border: 1px solid #333;
    }
    
    .modal-header {
        display: flex;
        justify-content: space-between;
        align-items: center;
        margin-bottom: 25px;
        padding-bottom: 15px;
        border-bottom: 1px solid #333;
    }
    
    .modal-header h2 {
        color: #d4a574;
        font-size: 22px;
        margin: 0;
    }
    
    .close-modal {
        background: none;
        border: none;
        color: #a0a0a0;
        font-size: 28px;
        cursor: pointer;
        transition: all 0.3s;
        padding: 0;
        width: 32px;
        height: 32px;
        display: flex;
        align-items: center;
        justify-content: center;
    }
    
    .close-modal:hover {
        color: #d4a574;
        transform: rotate(90deg);
    }
    
    .form-group {
        margin-bottom: 20px;
    }
    
    .form-group label {
        display: block;
        margin-bottom: 8px;
        font-weight: 600;
        color: #e0e0e0;
        font-size: 14px;
    }
    
    .form-group label i {
        color: #d4a574;
        margin-right: 6px;
    }
    
    .form-group input,
    .form-group select,
    .form-group textarea {
        width: 100%;
        padding: 12px 14px;
        border: 1px solid #333;
        border-radius: 8px;
        background: #1a1a1a;
        color: #e0e0e0;
        transition: all 0.3s;
    }
    
    .form-group textarea {
        min-height: 80px;
        resize: vertical;
    }
    
    .form-group input:focus,
    .form-group select:focus,
    .form-group textarea:focus {
        border-color: #d4a574;
        outline: none;
        box-shadow: 0 0 0 3px rgba(212, 165, 116, 0.1);
        background: #2a2a2a;
    }
    
    .image-preview {
        margin-top: 10px;
        max-width: 200px;
        border-radius: 8px;
        display: none;
        border: 2px solid #333;
    }
</style>

<?php if (isset($_GET['msg'])): ?>
    <div class="alert alert-success">
        <i class="fas fa-check-circle"></i>
        <?php
        switch ($_GET['msg']) {
            case 'added': echo 'Thêm món ăn thành công!'; break;
            case 'updated': echo 'Cập nhật món ăn thành công!'; break;
            case 'deleted': echo 'Xóa món ăn thành công!'; break;
        }
        ?>
    </div>
<?php endif; ?>

<div class="search-box">
    <div class="flex-between" style="margin-bottom: 15px;">
        <div class="search-input-wrapper">
            <i class="fas fa-search"></i>
            <input type="text" 
                   id="searchInput" 
                   class="search-input" 
                   placeholder="Tìm kiếm món ăn theo tên, danh mục..."
                   onkeyup="searchFood()">
        </div>
        <button class="btn" onclick="openAddModal()">
            <i class="fas fa-plus"></i> Thêm món mới
        </button>
    </div>
    
    <div class="search-stats">
        <div class="search-stat">
            <i class="fas fa-utensils"></i>
            Tổng số: <strong id="totalCount"><?= count($foods) ?></strong> món
        </div>
        <div class="search-stat" id="searchResult" style="display: none;">
            <i class="fas fa-filter"></i>
            Tìm thấy: <strong id="foundCount">0</strong> kết quả
        </div>
    </div>
</div>

<?php foreach ($foodsByCategory as $categoryName => $categoryFoods): ?>
    <?php
    // Xác định icon và text phù hợp với danh mục
    $categoryIcons = [
        'Món khai vị' => ['icon' => 'fa-leaf', 'text' => 'món'],
        'Món chính' => ['icon' => 'fa-drumstick-bite', 'text' => 'món'],
        'Món tráng miệng' => ['icon' => 'fa-ice-cream', 'text' => 'món'],
        'Đồ uống' => ['icon' => 'fa-glass-cheers', 'text' => 'đồ uống']
    ];
    
    $categoryInfo = $categoryIcons[$categoryName] ?? ['icon' => 'fa-utensils', 'text' => 'món'];
    $isFood = $categoryInfo['text'] === 'món';
    ?>
    
    <div class="category-header">
        <h3>
            <i class="fas <?= $categoryInfo['icon'] ?>"></i>
            <?= htmlspecialchars($categoryName) ?>
            <span style="font-size: 14px; color: #a0a0a0; font-weight: normal;">
                (<?= count($categoryFoods) ?> <?= $categoryInfo['text'] ?>)
            </span>
        </h3>
    </div>
    
    <div class="table-wrapper">
        <table class="data-table">
            <thead>
                <tr>
                    <th style="width: 80px;"><i class="fas fa-hashtag"></i> ID</th>
                    <th>
                        <i class="fas <?= $isFood ? 'fa-utensils' : 'fa-glass-martini-alt' ?>"></i> 
                        <?= $isFood ? 'Món ăn' : 'Đồ uống' ?>
                    </th>
                    <th style="width: 150px;"><i class="fas fa-dollar-sign"></i> Giá</th>
                    <th style="width: 200px;"><i class="fas fa-cog"></i> Hành động</th>
                </tr>
            </thead>
            <tbody>
                <?php foreach ($categoryFoods as $food): ?>
                <tr>
                    <td><strong>#<?= $food['id'] ?></strong></td>
                    <td>
                        <div class="food-name-cell">
                            <?php if ($food['image']): ?>
                                <img src="/<?= $food['image'] ?>" 
                                     alt="<?= htmlspecialchars($food['name']) ?>" 
                                     class="food-image"
                                     onerror="this.style.display='none'; this.nextElementSibling.style.display='flex';">
                                <div class="food-image-placeholder" style="display: none;">
                                    <i class="fas fa-image"></i>
                                </div>
                            <?php else: ?>
                                <div class="food-image-placeholder">
                                    <i class="fas fa-image"></i>
                                </div>
                            <?php endif; ?>
                            
                            <div class="food-info">
                                <strong><?= htmlspecialchars($food['name']) ?></strong>
                                <?php if ($food['description']): ?>
                                    <small><?= htmlspecialchars(mb_substr($food['description'], 0, 50)) ?><?= mb_strlen($food['description']) > 50 ? '...' : '' ?></small>
                                <?php endif; ?>
                            </div>
                        </div>
                    </td>
                    <td>
                        <strong style="color: #d4a574; font-size: 16px;">
                            <?= number_format($food['price']) ?>đ
                        </strong>
                    </td>
                    <td>
                        <div class="flex gap-10">
                            <button class="btn btn-success" style="padding: 6px 12px; font-size: 13px;" onclick='editFood(<?= json_encode($food) ?>)'>
                                <i class="fas fa-edit"></i> Sửa
                            </button>
                            <button class="btn btn-danger" style="padding: 6px 12px; font-size: 13px;" onclick="deleteFood(<?= $food['id'] ?>, '<?= htmlspecialchars($food['name']) ?>')">
                                <i class="fas fa-trash"></i> Xóa
                            </button>
                        </div>
                    </td>
                </tr>
                <?php endforeach; ?>
            </tbody>
        </table>
    </div>
<?php endforeach; ?>

<?php if (empty($foods)): ?>
    <div class="empty-state">
        <i class="fas fa-utensils"></i>
        <h3>Chưa có món ăn nào</h3>
        <p>Nhấn nút "Thêm món mới" để bắt đầu</p>
    </div>
<?php endif; ?>

<div id="noResults" class="no-results" style="display: none;">
    <i class="fas fa-search"></i>
    <h3>Không tìm thấy kết quả</h3>
    <p>Thử tìm kiếm với từ khóa khác</p>
</div>

<script>
function searchFood() {
    const searchTerm = document.getElementById('searchInput').value.toLowerCase().trim();
    const categories = document.querySelectorAll('.category-header');
    const tables = document.querySelectorAll('.table-wrapper');
    const searchResult = document.getElementById('searchResult');
    const foundCount = document.getElementById('foundCount');
    const noResults = document.getElementById('noResults');
    
    let totalFound = 0;
    let hasVisibleCategory = false;
    
    if (searchTerm === '') {
        // Hiện tất cả
        categories.forEach(cat => cat.style.display = 'block');
        tables.forEach(table => table.style.display = 'block');
        searchResult.style.display = 'none';
        noResults.style.display = 'none';
        return;
    }
    
    // Tìm kiếm
    categories.forEach((category, index) => {
        const table = tables[index];
        const rows = table.querySelectorAll('tbody tr');
        let categoryHasMatch = false;
        
        rows.forEach(row => {
            const foodName = row.querySelector('.food-info strong').textContent.toLowerCase();
            const foodDesc = row.querySelector('.food-info small')?.textContent.toLowerCase() || '';
            const categoryName = category.textContent.toLowerCase();
            
            if (foodName.includes(searchTerm) || 
                foodDesc.includes(searchTerm) || 
                categoryName.includes(searchTerm)) {
                row.style.display = '';
                categoryHasMatch = true;
                totalFound++;
            } else {
                row.style.display = 'none';
            }
        });
        
        if (categoryHasMatch) {
            category.style.display = 'block';
            table.style.display = 'block';
            hasVisibleCategory = true;
        } else {
            category.style.display = 'none';
            table.style.display = 'none';
        }
    });
    
    // Hiển thị kết quả
    if (totalFound > 0) {
        searchResult.style.display = 'flex';
        foundCount.textContent = totalFound;
        noResults.style.display = 'none';
    } else {
        searchResult.style.display = 'none';
        noResults.style.display = 'block';
    }
}

// Clear search on Escape
document.getElementById('searchInput').addEventListener('keydown', function(e) {
    if (e.key === 'Escape') {
        this.value = '';
        searchFood();
        this.blur();
    }
});

// Highlight search term
function highlightText(text, term) {
    if (!term) return text;
    const regex = new RegExp(`(${term})`, 'gi');
    return text.replace(regex, '<mark style="background: rgba(212, 165, 116, 0.3); color: #d4a574; padding: 2px 4px; border-radius: 3px;">$1</mark>');
}
</script>

<!-- Modal Thêm/Sửa món -->
<div id="foodModal" class="modal">
    <div class="modal-content">
        <div class="modal-header">
            <h2 id="modalTitle">Thêm món mới</h2>
            <button class="close-modal" onclick="closeModal()">&times;</button>
        </div>
        
        <form id="foodForm" method="POST" enctype="multipart/form-data" action="">
            <input type="hidden" name="id" id="foodId">
            <input type="hidden" name="current_image" id="currentImage">
            
            <div class="form-group">
                <label><i class="fas fa-list"></i> Danh mục</label>
                <select name="category_id" id="categoryId" required>
                    <option value="">-- Chọn danh mục --</option>
                    <?php foreach ($categories as $cat): ?>
                        <option value="<?= $cat['id'] ?>"><?= htmlspecialchars($cat['name']) ?></option>
                    <?php endforeach; ?>
                </select>
            </div>
            
            <div class="form-group">
                <label><i class="fas fa-utensils"></i> Tên món</label>
                <input type="text" name="name" id="foodName" required placeholder="Nhập tên món ăn">
            </div>
            
            <div class="form-group">
                <label><i class="fas fa-dollar-sign"></i> Giá (VNĐ)</label>
                <input type="number" name="price" id="foodPrice" required placeholder="Nhập giá" min="0" step="1000">
            </div>
            
            <div class="form-group">
                <label><i class="fas fa-align-left"></i> Mô tả</label>
                <textarea name="description" id="foodDescription" placeholder="Nhập mô tả món ăn (tùy chọn)"></textarea>
            </div>
            
            <div class="form-group">
                <label><i class="fas fa-image"></i> Hình ảnh</label>
                <input type="file" name="image" id="foodImage" accept="image/*" onchange="previewImage(this)">
                <img id="imagePreview" class="image-preview">
            </div>
            
            <div class="btn-group">
                <button type="button" class="btn btn-secondary" onclick="closeModal()">
                    <i class="fas fa-times"></i> Hủy
                </button>
                <button type="submit" class="btn">
                    <i class="fas fa-save"></i> Lưu
                </button>
            </div>
        </form>
    </div>
</div>

<!-- Form xóa ẩn -->
<form id="deleteForm" method="POST" action="food/delete.php" style="display: none;">
    <input type="hidden" name="id" id="deleteId">
</form>

<script>
// Modal functions
function openAddModal() {
    document.getElementById('modalTitle').textContent = 'Thêm món mới';
    document.getElementById('foodForm').action = 'food/add.php';
    document.getElementById('foodForm').reset();
    document.getElementById('foodId').value = '';
    document.getElementById('currentImage').value = '';
    document.getElementById('imagePreview').style.display = 'none';
    document.getElementById('foodModal').classList.add('active');
}

function editFood(food) {
    document.getElementById('modalTitle').textContent = 'Sửa món ăn';
    document.getElementById('foodForm').action = 'food/edit.php';
    document.getElementById('foodId').value = food.id;
    document.getElementById('categoryId').value = food.category_id;
    document.getElementById('foodName').value = food.name;
    document.getElementById('foodPrice').value = food.price;
    document.getElementById('foodDescription').value = food.description || '';
    document.getElementById('currentImage').value = food.image || '';
    
    const preview = document.getElementById('imagePreview');
    if (food.image) {
        preview.src = '<?= url('') ?>/' + food.image;
        preview.style.display = 'block';
    } else {
        preview.style.display = 'none';
    }
    
    document.getElementById('foodModal').classList.add('active');
}

function closeModal() {
    document.getElementById('foodModal').classList.remove('active');
}

function deleteFood(id, name) {
    if (confirm('Bạn có chắc muốn xóa món "' + name + '"?')) {
        document.getElementById('deleteId').value = id;
        document.getElementById('deleteForm').submit();
    }
}

function previewImage(input) {
    const preview = document.getElementById('imagePreview');
    if (input.files && input.files[0]) {
        const reader = new FileReader();
        reader.onload = function(e) {
            preview.src = e.target.result;
            preview.style.display = 'block';
        }
        reader.readAsDataURL(input.files[0]);
    }
}

// Đóng modal khi click bên ngoài
document.getElementById('foodModal').addEventListener('click', function(e) {
    if (e.target === this) {
        closeModal();
    }
});

// Tự động ẩn alert sau 3 giây
setTimeout(() => {
    const alert = document.querySelector('.alert');
    if (alert) {
        alert.style.opacity = '0';
        alert.style.transition = 'opacity 0.5s';
        setTimeout(() => alert.remove(), 500);
    }
}, 3000);
</script>

<?php include 'footer.php'; ?>
