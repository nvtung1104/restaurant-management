<?php
class Report {
    private $conn;
    
    public function __construct($db) {
        $this->conn = $db;
    }
    
    // Lấy doanh thu theo ngày
    public function getDailyRevenue($date) {
        $sql = "SELECT * FROM reports WHERE date = :date";
        $stmt = $this->conn->prepare($sql);
        $stmt->execute([':date' => $date]);
        return $stmt->fetch(PDO::FETCH_ASSOC);
    }
    
    // Cập nhật doanh thu
    public function updateRevenue($date, $amount, $orders = 1) {
        $existing = $this->getDailyRevenue($date);
        
        if ($existing) {
            $sql = "UPDATE reports 
                    SET total_revenue = total_revenue + :amount,
                        total_orders = total_orders + :orders
                    WHERE date = :date";
        } else {
            $sql = "INSERT INTO reports (date, total_revenue, total_orders) 
                    VALUES (:date, :amount, :orders)";
        }
        
        $stmt = $this->conn->prepare($sql);
        return $stmt->execute([
            ':date' => $date,
            ':amount' => $amount,
            ':orders' => $orders
        ]);
    }
    
    // Lấy doanh thu theo khoảng thời gian
    public function getRevenueByDateRange($start_date, $end_date) {
        $sql = "SELECT * FROM reports 
                WHERE date BETWEEN :start_date AND :end_date 
                ORDER BY date DESC";
        $stmt = $this->conn->prepare($sql);
        $stmt->execute([
            ':start_date' => $start_date,
            ':end_date' => $end_date
        ]);
        return $stmt->fetchAll(PDO::FETCH_ASSOC);
    }
    
    // Lấy tổng doanh thu
    public function getTotalRevenue() {
        $sql = "SELECT SUM(total_revenue) as total FROM reports";
        $result = $this->conn->query($sql)->fetch(PDO::FETCH_ASSOC);
        return $result['total'] ?? 0;
    }
}
?>
