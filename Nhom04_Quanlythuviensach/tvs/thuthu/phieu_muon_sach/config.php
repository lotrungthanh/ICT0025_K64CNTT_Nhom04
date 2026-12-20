<?php
require_once __DIR__ . '/../auth.php';

$host = "localhost";
$user = "root";
$pass = "";
$db   = "thuvien1";

$conn = new mysqli($host, $user, $pass, $db);
$conn->set_charset("utf8mb4");

if ($conn->connect_error) {
    die("Kết nối cơ sở dữ liệu thất bại: " . $conn->connect_error);
}
?>
