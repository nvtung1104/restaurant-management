-- =====================================================
-- RESTAURANT MANAGEMENT SYSTEM - DATABASE SCHEMA
-- =====================================================
-- Hệ thống quản lý nhà hàng
-- Phiên bản: 2.1 - Cập nhật đầy đủ
-- Ngày cập nhật: 2024
-- Bao gồm: Check-in, Walk-in, Auto-cancel
-- =====================================================

-- Xóa database cũ nếu tồn tại (cẩn thận!)
-- DROP DATABASE IF EXISTS restaurant_management;

-- Tạo database
CREATE DATABASE IF NOT EXISTS restaurant_management
CHARACTER SET utf8mb4
COLLATE utf8mb4_unicode_ci;

USE restaurant_management;

-- =====================================================
-- BẢNG: roles - Vai trò người dùng
-- =====================================================
CREATE TABLE IF NOT EXISTS roles (
    id INT AUTO_INCREMENT PRIMARY KEY,
    role_name VARCHAR(50) NOT NULL UNIQUE,
    description VARCHAR(255) NULL,
    created_at TIMESTAMP DEFAULT CURRENT_TIMESTAMP
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;

-- Dữ liệu mẫu roles
INSERT INTO roles (role_name, description) VALUES
('manager', 'Quản lý nhà hàng'),
('staff', 'Nhân viên phục vụ'),
('reception', 'Lễ tân'),
('cashier', 'Thu ngân'),
('kitchen', 'Bếp')
ON DUPLICATE KEY UPDATE description = VALUES(description);

-- =====================================================
-- BẢNG: users - Người dùng hệ thống
-- =====================================================
CREATE TABLE IF NOT EXISTS users (
    id INT AUTO_INCREMENT PRIMARY KEY,
    fullname VARCHAR(255) NOT NULL,
    username VARCHAR(100) NOT NULL UNIQUE,
    password VARCHAR(255) NOT NULL COMMENT 'Hash bcrypt cho đăng nhập',
    encrypted_password VARCHAR(500) NULL COMMENT 'Mật khẩu mã hóa AES (có thể giải mã)',
    email VARCHAR(255) NULL,
    phone VARCHAR(20) NULL,
    role_id INT NOT NULL,
    register_key VARCHAR(255) NULL COMMENT 'Mã đăng ký cho manager',
    is_active TINYINT(1) DEFAULT 1 COMMENT 'Trạng thái hoạt động',
    last_login DATETIME NULL COMMENT 'Lần đăng nhập cuối',
    created_at TIMESTAMP DEFAULT CURRENT_TIMESTAMP,
    updated_at TIMESTAMP DEFAULT CURRENT_TIMESTAMP ON UPDATE CURRENT_TIMESTAMP,
    
    FOREIGN KEY (role_id) REFERENCES roles(id) ON DELETE RESTRICT,
    INDEX idx_username (username),
    INDEX idx_role (role_id)
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;

-- Dữ liệu mẫu users
INSERT INTO users (fullname, username, password, email, phone, role_id, register_key) VALUES
('Admin', 'admin', '$2y$10$XjcJEo4KTJXhvCtHrvt.XuGJ34Aix9n5tk7Nl./5g7cg5EApXqg36', 'admin@example.com', '0123456789', 1, 'ABC123')
ON DUPLICATE KEY UPDATE email = VALUES(email);
-- Mật khẩu: 123456

-- =====================================================
-- BẢNG: categories - Danh mục món ăn
-- =====================================================
CREATE TABLE IF NOT EXISTS categories (
    id INT AUTO_INCREMENT PRIMARY KEY,
    name VARCHAR(255) NOT NULL,
    description TEXT NULL,
    display_order INT DEFAULT 0 COMMENT 'Thứ tự hiển thị',
    is_active TINYINT(1) DEFAULT 1,
    created_at TIMESTAMP DEFAULT CURRENT_TIMESTAMP,
    updated_at TIMESTAMP DEFAULT CURRENT_TIMESTAMP ON UPDATE CURRENT_TIMESTAMP,
    
    INDEX idx_display_order (display_order)
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;

-- Dữ liệu mẫu categories
INSERT INTO categories (name, description, display_order) VALUES
('Món khai vị', 'Các món ăn khai vị', 1),
('Món chính', 'Các món ăn chính', 2),
('Món tráng miệng', 'Các món tráng miệng', 3),
('Đồ uống', 'Các loại đồ uống', 4)
ON DUPLICATE KEY UPDATE description = VALUES(description);

-- =====================================================
-- BẢNG: foods - Món ăn
-- =====================================================
CREATE TABLE IF NOT EXISTS foods (
    id INT AUTO_INCREMENT PRIMARY KEY,
    category_id INT NOT NULL,
    name VARCHAR(255) NOT NULL,
    price DECIMAL(10,2) NOT NULL,
    description TEXT NULL,
    image VARCHAR(255) NULL COMMENT 'Đường dẫn ảnh món ăn',
    available TINYINT(1) DEFAULT 1 COMMENT 'Còn hàng hay không',
    is_featured TINYINT(1) DEFAULT 0 COMMENT 'Món nổi bật',
    created_at TIMESTAMP DEFAULT CURRENT_TIMESTAMP,
    updated_at TIMESTAMP DEFAULT CURRENT_TIMESTAMP ON UPDATE CURRENT_TIMESTAMP,
    
    FOREIGN KEY (category_id) REFERENCES categories(id) ON DELETE RESTRICT,
    INDEX idx_category (category_id),
    INDEX idx_available (available),
    INDEX idx_featured (is_featured)
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;

-- Dữ liệu mẫu foods
INSERT INTO foods (category_id, name, price, description, image, is_featured) VALUES
(1, 'Gỏi cuốn', 35000, 'Món khai vị tươi mát với tôm, thịt và rau sống', 'assets/uploads/goicuon.jpg', 0),
(1, 'Chả giò', 40000, 'Chả giò giòn rụm với nhân thịt và rau củ', 'assets/uploads/chagio.jpg', 0),
(2, 'Bò lúc lắc', 89000, 'Món chính nổi bật với thịt bò mềm', 'assets/uploads/boluclac.jpg', 1),
(2, 'Cơm chiên hải sản', 69000, 'Hải sản tươi ngon với cơm chiên thơm', 'assets/uploads/comchien.jpg', 1),
(2, 'Phở bò', 55000, 'Phở bò truyền thống Hà Nội', 'assets/uploads/phobo.jpg', 0),
(2, 'Bún chả', 50000, 'Bún chả Hà Nội đặc trưng', 'assets/uploads/buncha.jpg', 0),
(3, 'Kem vani', 25000, 'Tráng miệng mát lạnh', 'assets/uploads/kem.jpg', 0),
(3, 'Chè ba màu', 30000, 'Chè ba màu truyền thống', 'assets/uploads/che.jpg', 0),
(4, 'Trà đào', 30000, 'Đồ uống được ưa thích', 'assets/uploads/tradao.jpg', 1),
(4, 'Cà phê sữa đá', 25000, 'Cà phê sữa đá truyền thống', 'assets/uploads/caphe.jpg', 0),
(4, 'Nước chanh', 20000, 'Nước chanh tươi mát', 'assets/uploads/chanh.jpg', 0)
ON DUPLICATE KEY UPDATE price = VALUES(price);

-- =====================================================
-- BẢNG: tables - Bàn ăn
-- =====================================================
CREATE TABLE IF NOT EXISTS tables (
    id INT AUTO_INCREMENT PRIMARY KEY,
    table_number INT NOT NULL UNIQUE,
    capacity INT NOT NULL DEFAULT 4 COMMENT 'Sức chứa (số người)',
    status ENUM('available', 'reserved', 'using') DEFAULT 'available',
    location VARCHAR(100) NULL COMMENT 'Vị trí bàn (tầng 1, tầng 2, VIP...)',
    created_at TIMESTAMP DEFAULT CURRENT_TIMESTAMP,
    updated_at TIMESTAMP DEFAULT CURRENT_TIMESTAMP ON UPDATE CURRENT_TIMESTAMP,
    
    INDEX idx_status (status),
    INDEX idx_capacity (capacity)
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;

-- Dữ liệu mẫu tables
INSERT INTO tables (table_number, capacity, location) VALUES
(1, 2, 'Tầng 1'),
(2, 2, 'Tầng 1'),
(3, 4, 'Tầng 1'),
(4, 4, 'Tầng 1'),
(5, 4, 'Tầng 1'),
(6, 4, 'Tầng 2'),
(7, 6, 'Tầng 2'),
(8, 6, 'Tầng 2'),
(9, 8, 'VIP'),
(10, 8, 'VIP'),
(11, 10, 'VIP'),
(12, 12, 'VIP')
ON DUPLICATE KEY UPDATE capacity = VALUES(capacity), location = VALUES(location);

-- =====================================================
-- BẢNG: reservations - Đặt bàn
-- =====================================================
CREATE TABLE IF NOT EXISTS reservations (
    id INT AUTO_INCREMENT PRIMARY KEY,
    customer_name VARCHAR(255) NOT NULL,
    phone VARCHAR(20) NOT NULL,
    email VARCHAR(255) NULL,
    reservation_time DATETIME NOT NULL COMMENT 'Thời gian đặt bàn',
    people INT DEFAULT 1 COMMENT 'Số người',
    table_id INT NULL COMMENT 'Bàn được sắp xếp',
    note TEXT NULL COMMENT 'Ghi chú của khách',
    
    -- Trạng thái đặt bàn
    status ENUM('pending','confirmed','checked_in','completed','cancelled') DEFAULT 'pending',
    
    -- Theo dõi thời gian
    confirmed_at DATETIME NULL COMMENT 'Thời gian lễ tân duyệt đặt bàn',
    checked_in_at DATETIME NULL COMMENT 'Thời gian khách check-in (đến nhà hàng)',
    cancelled_at DATETIME NULL COMMENT 'Thời gian hủy đặt bàn',
    cancel_reason VARCHAR(255) NULL COMMENT 'Lý do hủy (auto/manual)',
    
    -- Thông tin người xử lý (tùy chọn)
    confirmed_by INT NULL COMMENT 'ID nhân viên duyệt',
    checked_in_by INT NULL COMMENT 'ID nhân viên check-in',
    
    created_at TIMESTAMP DEFAULT CURRENT_TIMESTAMP,
    updated_at TIMESTAMP DEFAULT CURRENT_TIMESTAMP ON UPDATE CURRENT_TIMESTAMP,
    
    FOREIGN KEY (table_id) REFERENCES tables(id) ON DELETE SET NULL,
    FOREIGN KEY (confirmed_by) REFERENCES users(id) ON DELETE SET NULL,
    FOREIGN KEY (checked_in_by) REFERENCES users(id) ON DELETE SET NULL,
    
    INDEX idx_status (status),
    INDEX idx_reservation_time (reservation_time),
    INDEX idx_phone (phone),
    INDEX idx_table (table_id)
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;

-- =====================================================
-- BẢNG: orders - Đơn hàng
-- =====================================================
CREATE TABLE IF NOT EXISTS orders (
    id INT AUTO_INCREMENT PRIMARY KEY,
    table_id INT NOT NULL,
    staff_id INT NOT NULL COMMENT 'Nhân viên tạo đơn',
    reservation_id INT NULL COMMENT 'Liên kết với đặt bàn (nếu có)',
    
    status ENUM('pending','preparing','done','paid') DEFAULT 'pending',
    
    subtotal DECIMAL(10,2) DEFAULT 0 COMMENT 'Tổng tiền món ăn',
    discount DECIMAL(10,2) DEFAULT 0 COMMENT 'Giảm giá',
    tax DECIMAL(10,2) DEFAULT 0 COMMENT 'Thuế',
    total DECIMAL(10,2) DEFAULT 0 COMMENT 'Tổng cộng',
    
    note TEXT NULL COMMENT 'Ghi chú đơn hàng',
    
    created_at TIMESTAMP DEFAULT CURRENT_TIMESTAMP,
    updated_at TIMESTAMP DEFAULT CURRENT_TIMESTAMP ON UPDATE CURRENT_TIMESTAMP,
    
    FOREIGN KEY (table_id) REFERENCES tables(id) ON DELETE RESTRICT,
    FOREIGN KEY (staff_id) REFERENCES users(id) ON DELETE RESTRICT,
    FOREIGN KEY (reservation_id) REFERENCES reservations(id) ON DELETE SET NULL,
    
    INDEX idx_status (status),
    INDEX idx_table (table_id),
    INDEX idx_created (created_at)
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;

-- =====================================================
-- BẢNG: order_items - Chi tiết đơn hàng
-- =====================================================
CREATE TABLE IF NOT EXISTS order_items (
    id INT AUTO_INCREMENT PRIMARY KEY,
    order_id INT NOT NULL,
    food_id INT NOT NULL,
    quantity INT NOT NULL DEFAULT 1,
    price DECIMAL(10,2) NOT NULL COMMENT 'Giá tại thời điểm đặt',
    subtotal DECIMAL(10,2) NOT NULL COMMENT 'Thành tiền',
    note TEXT NULL COMMENT 'Ghi chú món ăn',
    
    status ENUM('pending','cooking','done','served','cancelled') DEFAULT 'pending',
    
    created_at TIMESTAMP DEFAULT CURRENT_TIMESTAMP,
    updated_at TIMESTAMP DEFAULT CURRENT_TIMESTAMP ON UPDATE CURRENT_TIMESTAMP,
    
    FOREIGN KEY (order_id) REFERENCES orders(id) ON DELETE CASCADE,
    FOREIGN KEY (food_id) REFERENCES foods(id) ON DELETE RESTRICT,
    
    INDEX idx_order (order_id),
    INDEX idx_status (status)
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;

-- =====================================================
-- BẢNG: payments - Thanh toán
-- =====================================================
CREATE TABLE IF NOT EXISTS payments (
    id INT AUTO_INCREMENT PRIMARY KEY,
    order_id INT NOT NULL,
    cashier_id INT NOT NULL COMMENT 'Thu ngân xử lý',
    
    total_amount DECIMAL(10,2) NOT NULL,
    payment_method ENUM('cash', 'card', 'transfer', 'momo', 'zalopay') DEFAULT 'cash',
    
    amount_paid DECIMAL(10,2) NOT NULL COMMENT 'Số tiền khách đưa',
    change_amount DECIMAL(10,2) DEFAULT 0 COMMENT 'Tiền thừa trả lại',
    
    transaction_id VARCHAR(100) NULL COMMENT 'Mã giao dịch (cho thanh toán online)',
    note TEXT NULL,
    
    payment_time TIMESTAMP DEFAULT CURRENT_TIMESTAMP,
    
    FOREIGN KEY (order_id) REFERENCES orders(id) ON DELETE RESTRICT,
    FOREIGN KEY (cashier_id) REFERENCES users(id) ON DELETE RESTRICT,
    
    INDEX idx_order (order_id),
    INDEX idx_payment_time (payment_time),
    INDEX idx_payment_method (payment_method)
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;

-- =====================================================
-- BẢNG: reports - Báo cáo doanh thu
-- =====================================================
CREATE TABLE IF NOT EXISTS reports (
    id INT AUTO_INCREMENT PRIMARY KEY,
    date DATE NOT NULL UNIQUE,
    total_revenue DECIMAL(12,2) NOT NULL DEFAULT 0 COMMENT 'Tổng doanh thu',
    total_orders INT DEFAULT 0 COMMENT 'Tổng số đơn',
    total_customers INT DEFAULT 0 COMMENT 'Tổng số khách',
    total_reservations INT DEFAULT 0 COMMENT 'Tổng số đặt bàn',
    
    cash_revenue DECIMAL(12,2) DEFAULT 0 COMMENT 'Doanh thu tiền mặt',
    card_revenue DECIMAL(12,2) DEFAULT 0 COMMENT 'Doanh thu thẻ',
    online_revenue DECIMAL(12,2) DEFAULT 0 COMMENT 'Doanh thu online',
    
    created_at TIMESTAMP DEFAULT CURRENT_TIMESTAMP,
    updated_at TIMESTAMP DEFAULT CURRENT_TIMESTAMP ON UPDATE CURRENT_TIMESTAMP,
    
    INDEX idx_date (date)
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;

-- =====================================================
-- BẢNG: activity_logs - Nhật ký hoạt động
-- =====================================================
CREATE TABLE IF NOT EXISTS activity_logs (
    id INT AUTO_INCREMENT PRIMARY KEY,
    user_id INT NULL,
    action VARCHAR(100) NOT NULL COMMENT 'Hành động (login, create_order, cancel_reservation...)',
    table_name VARCHAR(50) NULL COMMENT 'Bảng liên quan',
    record_id INT NULL COMMENT 'ID bản ghi liên quan',
    description TEXT NULL,
    ip_address VARCHAR(45) NULL,
    user_agent TEXT NULL,
    created_at TIMESTAMP DEFAULT CURRENT_TIMESTAMP,
    
    FOREIGN KEY (user_id) REFERENCES users(id) ON DELETE SET NULL,
    
    INDEX idx_user (user_id),
    INDEX idx_action (action),
    INDEX idx_created (created_at)
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;

-- =====================================================
-- VIEWS - Các view hữu ích
-- =====================================================

-- View: Thống kê bàn
CREATE OR REPLACE VIEW view_table_statistics AS
SELECT 
    status,
    COUNT(*) as count,
    SUM(capacity) as total_capacity
FROM tables
GROUP BY status;

-- View: Đơn hàng hôm nay
CREATE OR REPLACE VIEW view_today_orders AS
SELECT 
    o.*,
    t.table_number,
    u.fullname as staff_name,
    COUNT(oi.id) as item_count
FROM orders o
JOIN tables t ON o.table_id = t.id
JOIN users u ON o.staff_id = u.id
LEFT JOIN order_items oi ON o.id = oi.order_id
WHERE DATE(o.created_at) = CURDATE()
GROUP BY o.id;

-- View: Đặt bàn hôm nay
CREATE OR REPLACE VIEW view_today_reservations AS
SELECT 
    r.*,
    t.table_number,
    t.capacity,
    CASE 
        WHEN r.status = 'confirmed' AND r.reservation_time < DATE_SUB(NOW(), INTERVAL 1 HOUR) THEN 'expired'
        ELSE r.status
    END as current_status
FROM reservations r
LEFT JOIN tables t ON r.table_id = t.id
WHERE DATE(r.reservation_time) = CURDATE();

-- =====================================================
-- TRIGGERS - Tự động cập nhật
-- =====================================================

DELIMITER //

-- Trigger: Tự động tính tổng tiền order_items
DROP TRIGGER IF EXISTS before_order_item_insert//
CREATE TRIGGER before_order_item_insert
BEFORE INSERT ON order_items
FOR EACH ROW
BEGIN
    SET NEW.subtotal = NEW.quantity * NEW.price;
END//

DROP TRIGGER IF EXISTS before_order_item_update//
CREATE TRIGGER before_order_item_update
BEFORE UPDATE ON order_items
FOR EACH ROW
BEGIN
    SET NEW.subtotal = NEW.quantity * NEW.price;
END//

-- Trigger: Cập nhật tổng tiền order khi thêm/sửa order_items
DROP TRIGGER IF EXISTS after_order_item_change//
CREATE TRIGGER after_order_item_change
AFTER INSERT ON order_items
FOR EACH ROW
BEGIN
    UPDATE orders 
    SET subtotal = (SELECT COALESCE(SUM(subtotal), 0) FROM order_items WHERE order_id = NEW.order_id),
        total = subtotal - discount + tax
    WHERE id = NEW.order_id;
END//

DROP TRIGGER IF EXISTS after_order_item_update//
CREATE TRIGGER after_order_item_update
AFTER UPDATE ON order_items
FOR EACH ROW
BEGIN
    UPDATE orders 
    SET subtotal = (SELECT COALESCE(SUM(subtotal), 0) FROM order_items WHERE order_id = NEW.order_id),
        total = subtotal - discount + tax
    WHERE id = NEW.order_id;
END//

DELIMITER ;

-- =====================================================
-- STORED PROCEDURES - Các thủ tục hữu ích
-- =====================================================

DELIMITER //

-- Procedure: Tạo báo cáo ngày
DROP PROCEDURE IF EXISTS generate_daily_report//
CREATE PROCEDURE generate_daily_report(IN report_date DATE)
BEGIN
    INSERT INTO reports (date, total_revenue, total_orders, total_customers, total_reservations,
                        cash_revenue, card_revenue, online_revenue)
    SELECT 
        report_date,
        COALESCE(SUM(p.total_amount), 0),
        COUNT(DISTINCT o.id),
        COALESCE(SUM(o.table_id), 0),
        (SELECT COUNT(*) FROM reservations WHERE DATE(reservation_time) = report_date),
        COALESCE(SUM(CASE WHEN p.payment_method = 'cash' THEN p.total_amount ELSE 0 END), 0),
        COALESCE(SUM(CASE WHEN p.payment_method = 'card' THEN p.total_amount ELSE 0 END), 0),
        COALESCE(SUM(CASE WHEN p.payment_method IN ('transfer', 'momo', 'zalopay') THEN p.total_amount ELSE 0 END), 0)
    FROM orders o
    LEFT JOIN payments p ON o.id = p.order_id
    WHERE DATE(o.created_at) = report_date
    ON DUPLICATE KEY UPDATE
        total_revenue = VALUES(total_revenue),
        total_orders = VALUES(total_orders),
        total_customers = VALUES(total_customers),
        cash_revenue = VALUES(cash_revenue),
        card_revenue = VALUES(card_revenue),
        online_revenue = VALUES(online_revenue);
END//

DELIMITER ;

-- =====================================================
-- HOÀN TẤT
-- =====================================================

SELECT '========================================' as '';
SELECT 'Database restaurant_management đã được tạo thành công!' as message;
SELECT '========================================' as '';
SELECT 'Thống kê:' as info;
SELECT COUNT(*) as 'Tổng số bảng' FROM information_schema.tables WHERE table_schema = 'restaurant_management' AND table_type = 'BASE TABLE';
SELECT COUNT(*) as 'Tổng số view' FROM information_schema.views WHERE table_schema = 'restaurant_management';
SELECT COUNT(*) as 'Tổng số trigger' FROM information_schema.triggers WHERE trigger_schema = 'restaurant_management';
SELECT COUNT(*) as 'Tổng số procedure' FROM information_schema.routines WHERE routine_schema = 'restaurant_management' AND routine_type = 'PROCEDURE';
SELECT '========================================' as '';
SELECT 'Tính năng đã bao gồm:' as '';
SELECT '✓ Quản lý đặt bàn với check-in' as feature;
SELECT '✓ Walk-in (khách đến trực tiếp)' as feature;
SELECT '✓ Tự động hủy đặt bàn quá 1 tiếng' as feature;
SELECT '✓ Theo dõi thời gian và nhân viên xử lý' as feature;
SELECT '✓ Báo cáo và thống kê' as feature;
SELECT '========================================' as '';
