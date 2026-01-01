<?php
require_once __DIR__ . '/../config/database.php';
require_once __DIR__ . '/../models/Reservation.php';
require_once __DIR__ . '/../models/Table.php';

class ReceptionController {
    private $conn;
    private $reservationModel;
    private $tableModel;
    
    public function __construct($db) {
        $this->conn = $db;
        $this->reservationModel = new Reservation($db);
        $this->tableModel = new Table($db);
    }
    
    // Lấy danh sách đặt bàn
    public function getAllReservations($status = null) {
        return $this->reservationModel->getAll($status);
    }
    
    // Xác nhận đặt bàn
    public function confirmReservation($id) {
        return $this->reservationModel->updateStatus($id, 'confirmed');
    }
    
    // Từ chối đặt bàn
    public function cancelReservation($id) {
        return $this->reservationModel->updateStatus($id, 'canceled');
    }
    
    // Lấy bàn trống
    public function getAvailableTables() {
        return $this->tableModel->getAvailableTables();
    }
}
?>
