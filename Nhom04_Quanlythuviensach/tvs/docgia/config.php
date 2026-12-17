<?php
require_once __DIR__ . '/../auth.php';
require_tvsdocgia_access();

// Sao chép tệp này thành config.php rồi điền thông tin MySQL trên máy của bạn.
return [
    'host' => 'localhost',
    'username' => 'root',
    'password' => '',
    'database' => 'thuvien1',
];
