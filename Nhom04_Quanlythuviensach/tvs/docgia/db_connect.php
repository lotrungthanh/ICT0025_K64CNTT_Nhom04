<?php
require_once __DIR__ . '/../auth.php';
require_tvsdocgia_access();

// Kết nối chung đã được tạo trong require_login() và dùng lại qua biến $conn.
require_once __DIR__ . '/../db_connect.php';