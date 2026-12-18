<?php
require_once __DIR__ . '/../auth.php';
require_thuthu_access();

$host = 'localhost';
$dbname = 'thuvien1';
$username = 'root'; // Thay đổi nếu cấu hình máy bạn khác
$password = '';     // Thay đổi nếu có mật khẩu

try {
    $pdo = new PDO("mysql:host=$host;dbname=$dbname;charset=utf8mb4", $username, $password, [
        PDO::ATTR_ERRMODE => PDO::ERRMODE_EXCEPTION,
        PDO::ATTR_DEFAULT_FETCH_MODE => PDO::FETCH_ASSOC,
        PDO::ATTR_EMULATE_PREPARES => false,
    ]);
} catch (PDOException $e) {
    error_log('[reader_db_connect] ' . $e->getMessage());
    http_response_code(500);
    exit('Không thể kết nối cơ sở dữ liệu. Vui lòng thử lại sau.');
}
?>
