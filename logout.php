<?php
// Bắt đầu session nếu chưa có
if (session_status() === PHP_SESSION_NONE) {
    session_start();
}

require_once 'config/constants.php';
require_once 'config/auth.php';

logout();
?>
