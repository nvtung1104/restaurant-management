<?php
require_once '../../config/database.php';
require_once '../../config/constants.php';
require_once '../../config/auth.php';

requireRole(ROLE_MANAGER);
$user = getCurrentUser();
$pageTitle = 'Quản lý bàn';

// Xử lý thêm/sửa/xóa bàn
if ($_SERVER['REQUEST_METHOD'] == 'POST') {
    if (isset($_POST['action'])) {
        switch ($_POST['action']) {
            case 'add':
                $table_number = (int)$_POST['table_number'];
                $capacity = (int)$_POST['capacity'];
                $stmt = $conn->prepare("INSERT INTO tables (table_number, capacity, status) VALUES (?, ?, 'available')");
                $stmt->execute([$table_number, $capacity]);
                header('Location: table_list.php?msg=added');
                exit;
            
            case 'update':
                $id = (int)$_POST['id'];
                $table_number = (int)$_POST['table_number'];
                $capacity = (int)$_POST['capacity'];
                $status = $_POST['status'];
                $stmt = $conn->prepare("UPDATE tables SET table_number = ?, capacity = ?, status = ? WHERE id = ?");
                $stmt->execute([$table_number, $capacity, $status, $id]);
                header('Location: table_list.php?msg=updated');
                exit;
            
            case 'delete':
                $id = (int)$_POST['id'];
                $stmt = $conn->prepare("DELETE FROM tables WHERE id = ?");
                $stmt->execute([$id]);
                header('Location: table_list.php?msg=deleted');
                exit;
        }
    }
}

// Lấy danh sách bàn
$stmt = $conn->query("SELECT * FROM tables ORDER BY table_number");
$tables = $stmt->fetchAll(PDO::FETCH_ASSOC);

// Thống kê
$available = count(array_filter($tables, fn($t) => $t['status'] == 'available'));
$using = count(array_filter($tables, fn($t) => $t['status'] == 'using'));
$reserved = count(array_filter($tables, fn($t) => $t['status'] == 'reserved'));

include 'header.php';
?>

<style>
    .stats-summary {
        display: grid;
        grid-template-columns: repeat(auto-fit, minmax(200px, 1fr));
        gap: 20px;
        margin-bottom: 30px;
    }
    
    .stat-box {
        background: #1e1e1e;
        padding: 25px;
        border-radius: 12px;
        border: 1px solid #333;
        text-align: center;
        transition: all 0.3s;
    }
    
    .stat-box:hover {
        transform: translateY(-3px);
        box-shadow: 0 4px 12px rgba(0,0,0,0.3);
    }
    
    .stat-box h3 {
        color: #a0a0a0;
        font-size: 13px;
        margin-bottom: 12px;
        text-transform: uppercase;
        letter-spacing: 0.5px;
    }
    
    .stat-box .number {
        font-size: 42px;
        font-weight: 700;
        margin-bottom: 5px;
    }
    
    .stat-box.total .number { color: #d4a574; }
    .stat-box.available .number { color: #51cf66; }
    .stat-box.using .number { color: #ffd43b; }
    .stat-box.reserved .number { color: #ff6b6b; }
    
    .page-actions {
        display: flex;
        justify-content: space-between;
        align-items: center;
        margin-bottom: 25px;
    }
    
    .btn-add {
        background: linear-gradient(135deg, #d4a574 0%, #8b4513 100%);
        color: white;
        padding: 12px 24px;
        border: none;
        border-radius: 8px;
        font-weight: 600;
        cursor: pointer;
        display: inline-flex;
        align-items: center;
        gap: 8px;
        transition: all 0.3s;
    }
    
    .btn-add:hover {
        transform: translateY(-2px);
        box-shadow: 0 4px 12px rgba(212, 165, 116, 0.3);
    }
    
    .table-grid {
        display: grid;
        grid-template-columns: repeat(auto-fill, minmax(240px, 1fr));
        gap: 20px;
    }
    
    .table-card {
        background: #1e1e1e;
        border-radius: 12px;
        padding: 25px;
        text-align: center;
        border: 1px solid #333;
        transition: all 0.3s;
        position: relative;
        overflow: hidden;
    }
    
    .table-card::before {
        content: '';
        position: absolute;
        top: 0;
        left: 0;
        width: 4px;
        height: 100%;
    }
    
    .table-card.available::before { background: #51cf66; }
    .table-card.using::before { background: #ffd43b; }
    .table-card.reserved::before { background: #ff6b6b; }
    
    .table-card:hover {
        transform: translateY(-3px);
        box-shadow: 0 6px 20px rgba(0,0,0,0.4);
    }
    
    .table-icon {
        font-size: 48px;
        color: #d4a574;
        margin-bottom: 15px;
    }
    
    .table-number {
        font-size: 32px;
        font-weight: 700;
        color: #fff;
        margin-bottom: 8px;
    }
    
    .table-capacity {
        display: inline-flex;
        align-items: center;
        gap: 6px;
        background: rgba(212, 165, 116, 0.15);
        padding: 6px 14px;
        border-radius: 20px;
        color: #d4a574;
        font-weight: 600;
        font-size: 14px;
        margin-bottom: 12px;
        border: 1px solid rgba(212, 165, 116, 0.3);
    }
    
    .table-status {
        display: inline-block;
        padding: 6px 16px;
        border-radius: 20px;
        font-size: 13px;
        font-weight: 600;
        margin-bottom: 15px;
    }
    
    .table-status.available {
        background: rgba(81, 207, 102, 0.15);
        color: #51cf66;
        border: 1px solid rgba(81, 207, 102, 0.3);
    }
    
    .table-status.using {
        background: rgba(255, 212, 59, 0.15);
        color: #ffd43b;
        border: 1px solid rgba(255, 212, 59, 0.3);
    }
    
    .table-status.reserved {
        background: rgba(255, 107, 107, 0.15);
        color: #ff6b6b;
        border: 1px solid rgba(255, 107, 107, 0.3);
    }
    
    .table-actions {
        display: flex;
        gap: 8px;
        justify-content: center;
    }
    
    .table-actions .btn {
        flex: 1;
        padding: 8px 16px;
        font-size: 13px;
        border-radius: 6px;
        border: none;
        cursor: pointer;
        font-weight: 600;
        transition: all 0.3s;
        display: inline-flex;
        align-items: center;
        justify-content: center;
        gap: 6px;
    }
    
    .btn-edit {
        background: linear-gradient(135deg, #4dabf7 0%, #339af0 100%);
        color: white;
    }
    
    .btn-edit:hover {
        transform: translateY(-2px);
        box-shadow: 0 3px 10px rgba(77, 171, 247, 0.3);
    }
    
    .btn-delete {
        background: linear-gradient(135deg, #ff6b6b 0%, #fa5252 100%);
        color: white;
    }
    
    .btn-delete:hover {
        transform: translateY(-2px);
        box-shadow: 0 3px 10px rgba(255, 107, 107, 0.3);
    }
    
    /* Modal */
    .modal {
        display: none;
        position: fixed;
        top: 0;
        left: 0;
        width: 100%;
        height: 100%;
        background: rgba(0, 0, 0, 0.85);
        backdrop-filter: blur(5px);
        z-index: 2000;
        align-items: center;
        justify-content: center;
        padding: 20px;
    }
    
    .modal.active {
        display: flex;
    }
    
    .modal-content {
        background: #1e1e1e;
        border-radius: 12px;
        padding: 30px;
        max-width: 500px;
        width: 100%;
        border: 1px solid #333;
        max-height: 90vh;
        overflow-y: auto;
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
        display: flex;
        align-items: center;
        gap: 10px;
    }
    
    .close-modal {
        background: none;
        border: none;
        color: #a0a0a0;
        font-size: 28px;
        cursor: pointer;
        transition: all 0.3s;
        width: 36px;
        height: 36px;
        display: flex;
        align-items: center;
        justify-content: center;
        border-radius: 50%;
    }
    
    .close-modal:hover {
        background: #2a2a2a;
        color: #d4a574;
    }
    
    .form-group {
        margin-bottom: 20px;
    }
    
    .form-group label {
        display: block;
        margin-bottom: 8px;
        color: #e0e0e0;
        font-weight: 600;
        display: flex;
        align-items: center;
        gap: 8px;
    }
    
    .form-group label i {
        color: #d4a574;
        width: 18px;
    }
    
    .form-group input,
    .form-group select {
        width: 100%;
        padding: 12px 16px;
        background: #2a2a2a;
        border: 1px solid #444;
        border-radius: 8px;
        color: #e0e0e0;
        font-size: 15px;
        transition: all 0.3s;
    }
    
    .form-group input:focus,
    .form-group select:focus {
        outline: none;
        border-color: #d4a574;
        background: #333;
    }
    
    .btn-group {
        display: flex;
        gap: 10px;
        justify-content: flex-end;
        margin-top: 25px;
    }
    
    .btn-primary {
        background: linear-gradient(135deg, #d4a574 0%, #8b4513 100%);
        color: white;
        padding: 12px 24px;
        border: none;
        border-radius: 8px;
        font-weight: 600;
        cursor: pointer;
        transition: all 0.3s;
        display: inline-flex;
        align-items: center;
        gap: 8px;
    }
    
    .btn-primary:hover {
        transform: translateY(-2px);
        box-shadow: 0 4px 12px rgba(212, 165, 116, 0.3);
    }
    
    .btn-secondary {
        background: #2a2a2a;
        color: #e0e0e0;
        padding: 12px 24px;
        border: 1px solid #444;
        border-radius: 8px;
        font-weight: 600;
        cursor: pointer;
        transition: all 0.3s;
    }
    
    .btn-secondary:hover {
        background: #333;
        border-color: #555;
    }
    
    .alert {
        padding: 15px 20px;
        border-radius: 10px;
        margin-bottom: 20px;
        display: flex;
        align-items: center;
        gap: 10px;
    }
    
    .alert-success {
        background: rgba(81, 207, 102, 0.15);
        border: 1px solid rgba(81, 207, 102, 0.3);
        color: #51cf66;
    }
    
    .alert i {
        font-size: 20px;
    }
</style>

<?php if (isset($_GET['msg'])): ?>
<div class="alert alert-success">
    <i class="fas fa-check-circle"></i>
    <span>
    <?php
    switch ($_GET['msg']) {
        case 'added': echo 'Thêm bàn thành công!'; break;
        case 'updated': echo 'Cập nhật bàn thành công!'; break;
        case 'deleted': echo 'Xóa bàn thành công!'; break;
    }
    ?>
    </span>
</div>
<?php endif; ?>

<!-- Stats Summary -->
<div class="stats-summary">
    <div class="stat-box total">
        <h3>Tổng số bàn</h3>
        <div class="number"><?= count($tables) ?></div>
    </div>
    <div class="stat-box available">
        <h3>Bàn trống</h3>
        <div class="number"><?= $available ?></div>
    </div>
    <div class="stat-box using">
        <h3>Đang sử dụng</h3>
        <div class="number"><?= $using ?></div>
    </div>
    <div class="stat-box reserved">
        <h3>Đã đặt</h3>
        <div class="number"><?= $reserved ?></div>
    </div>
</div>

<!-- Page Actions -->
<div class="page-actions">
    <div></div>
    <button class="btn-add" onclick="openAddModal()">
        <i class="fas fa-plus"></i>
        Thêm bàn mới
    </button>
</div>

<!-- Tables Grid -->
<div class="table-grid">
    <?php foreach ($tables as $table): ?>
    <div class="table-card <?= $table['status'] ?>">
        <div class="table-icon">
            <i class="fas fa-chair"></i>
        </div>
        <div class="table-number">Bàn <?= $table['table_number'] ?></div>
        <div class="table-capacity">
            <i class="fas fa-users"></i>
            <?= $table['capacity'] ?? 4 ?> chỗ
        </div>
        <div class="table-status <?= $table['status'] ?>">
            <?php
            switch ($table['status']) {
                case 'available': echo 'Trống'; break;
                case 'using': echo 'Đang dùng'; break;
                case 'reserved': echo 'Đã đặt'; break;
            }
            ?>
        </div>
        <div class="table-actions">
            <button class="btn btn-edit" onclick='editTable(<?= json_encode($table) ?>)'>
                <i class="fas fa-edit"></i>
                Sửa
            </button>
            <button class="btn btn-delete" onclick="deleteTable(<?= $table['id'] ?>, <?= $table['table_number'] ?>)">
                <i class="fas fa-trash"></i>
                Xóa
            </button>
        </div>
    </div>
    <?php endforeach; ?>
</div>

<!-- Add Modal -->
<div id="addModal" class="modal">
    <div class="modal-content">
        <div class="modal-header">
            <h2>
                <i class="fas fa-plus-circle"></i>
                Thêm bàn mới
            </h2>
            <button class="close-modal" onclick="closeAddModal()">×</button>
        </div>
        <form method="POST">
            <input type="hidden" name="action" value="add">
            <div class="form-group">
                <label for="add_table_number">
                    <i class="fas fa-hashtag"></i>
                    Số bàn
                </label>
                <input type="number" id="add_table_number" name="table_number" required min="1">
            </div>
            <div class="form-group">
                <label for="add_capacity">
                    <i class="fas fa-users"></i>
                    Sức chứa (số người)
                </label>
                <select id="add_capacity" name="capacity" required>
                    <option value="2">2 người</option>
                    <option value="4" selected>4 người</option>
                    <option value="6">6 người</option>
                    <option value="8">8 người</option>
                    <option value="10">10 người</option>
                    <option value="12">12 người</option>
                </select>
            </div>
            <div class="btn-group">
                <button type="button" class="btn-secondary" onclick="closeAddModal()">Hủy</button>
                <button type="submit" class="btn-primary">
                    <i class="fas fa-save"></i>
                    Thêm bàn
                </button>
            </div>
        </form>
    </div>
</div>

<!-- Edit Modal -->
<div id="editModal" class="modal">
    <div class="modal-content">
        <div class="modal-header">
            <h2>
                <i class="fas fa-edit"></i>
                Sửa thông tin bàn
            </h2>
            <button class="close-modal" onclick="closeEditModal()">×</button>
        </div>
        <form method="POST">
            <input type="hidden" name="action" value="update">
            <input type="hidden" name="id" id="edit_id">
            <div class="form-group">
                <label for="edit_table_number">
                    <i class="fas fa-hashtag"></i>
                    Số bàn
                </label>
                <input type="number" id="edit_table_number" name="table_number" required min="1">
            </div>
            <div class="form-group">
                <label for="edit_capacity">
                    <i class="fas fa-users"></i>
                    Sức chứa (số người)
                </label>
                <select id="edit_capacity" name="capacity" required>
                    <option value="2">2 người</option>
                    <option value="4">4 người</option>
                    <option value="6">6 người</option>
                    <option value="8">8 người</option>
                    <option value="10">10 người</option>
                    <option value="12">12 người</option>
                </select>
            </div>
            <div class="form-group">
                <label for="edit_status">
                    <i class="fas fa-info-circle"></i>
                    Trạng thái
                </label>
                <select id="edit_status" name="status" required>
                    <option value="available">Trống</option>
                    <option value="using">Đang dùng</option>
                    <option value="reserved">Đã đặt</option>
                </select>
            </div>
            <div class="btn-group">
                <button type="button" class="btn-secondary" onclick="closeEditModal()">Hủy</button>
                <button type="submit" class="btn-primary">
                    <i class="fas fa-save"></i>
                    Cập nhật
                </button>
            </div>
        </form>
    </div>
</div>

<!-- Delete Form -->
<form id="deleteForm" method="POST" style="display: none;">
    <input type="hidden" name="action" value="delete">
    <input type="hidden" name="id" id="delete_id">
</form>

<script>
function openAddModal() {
    document.getElementById('addModal').classList.add('active');
}

function closeAddModal() {
    document.getElementById('addModal').classList.remove('active');
}

function editTable(table) {
    document.getElementById('edit_id').value = table.id;
    document.getElementById('edit_table_number').value = table.table_number;
    document.getElementById('edit_capacity').value = table.capacity || 4;
    document.getElementById('edit_status').value = table.status;
    document.getElementById('editModal').classList.add('active');
}

function closeEditModal() {
    document.getElementById('editModal').classList.remove('active');
}

function deleteTable(id, tableNumber) {
    if (confirm(`Bạn có chắc muốn xóa Bàn ${tableNumber}?`)) {
        document.getElementById('delete_id').value = id;
        document.getElementById('deleteForm').submit();
    }
}

// Close modal when clicking outside
document.querySelectorAll('.modal').forEach(modal => {
    modal.addEventListener('click', function(e) {
        if (e.target === this) {
            this.classList.remove('active');
        }
    });
});
</script>

<?php include 'footer.php'; ?>
