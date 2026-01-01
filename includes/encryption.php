<?php
/**
 * Encryption Helper Functions
 * Mã hóa và giải mã mật khẩu sử dụng AES-256-CBC
 */

// Khóa mã hóa - NÊN LƯU TRONG BIẾN MÔI TRƯỜNG
// Trong production, đặt khóa này vào file .env hoặc biến môi trường
define('ENCRYPTION_KEY', 'your-secret-encryption-key-32-chars!!'); // 32 ký tự
define('ENCRYPTION_METHOD', 'AES-256-CBC');

/**
 * Mã hóa mật khẩu (có thể giải mã)
 */
function encryptPassword($plainPassword) {
    $key = hash('sha256', ENCRYPTION_KEY);
    $iv = openssl_random_pseudo_bytes(openssl_cipher_iv_length(ENCRYPTION_METHOD));
    
    $encrypted = openssl_encrypt($plainPassword, ENCRYPTION_METHOD, $key, 0, $iv);
    
    // Kết hợp IV và encrypted data
    return base64_encode($iv . $encrypted);
}

/**
 * Giải mã mật khẩu
 */
function decryptPassword($encryptedPassword) {
    if (empty($encryptedPassword)) {
        return null;
    }
    
    $key = hash('sha256', ENCRYPTION_KEY);
    $data = base64_decode($encryptedPassword);
    
    $ivLength = openssl_cipher_iv_length(ENCRYPTION_METHOD);
    $iv = substr($data, 0, $ivLength);
    $encrypted = substr($data, $ivLength);
    
    return openssl_decrypt($encrypted, ENCRYPTION_METHOD, $key, 0, $iv);
}

/**
 * Lưu mật khẩu vào database (cả hash và encrypted)
 */
function saveUserPassword($conn, $userId, $plainPassword) {
    $hashedPassword = password_hash($plainPassword, PASSWORD_DEFAULT);
    $encryptedPassword = encryptPassword($plainPassword);
    
    $stmt = $conn->prepare("UPDATE users SET password = ?, encrypted_password = ? WHERE id = ?");
    return $stmt->execute([$hashedPassword, $encryptedPassword, $userId]);
}
