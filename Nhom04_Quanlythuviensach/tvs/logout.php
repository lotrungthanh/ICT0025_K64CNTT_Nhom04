<?php
require_once __DIR__ . '/auth.php';
require_login();
if (($_SERVER['REQUEST_METHOD'] ?? '') !== 'POST') {
    ?>
    <!doctype html>
    <html lang="vi">
        <head>
            <meta charset="utf-8">
            <meta name="viewport" content="width=device-width, initial-scale=1">
            <link rel="stylesheet" href="dangxuat.css">
            <title>Đăng xuất</title>
        </head>
    <body>
        <main class="card">
            <h1>Xác nhận đăng xuất</h1>
            <p>Bạn có muốn kết thúc phiên làm việc hiện tại?</p>
            <form method="post">
                <input type="hidden" name="csrf_token" value="<?= htmlspecialchars(csrf_token(), ENT_QUOTES, 'UTF-8') ?>">
                <button type="submit">Đăng xuất</button> 
    <a href="javascript:history.back()">Quay lại</a></form></main></body></html>

    <?php
    exit;
}
require_post_csrf();
$_SESSION = [];
if (ini_get('session.use_cookies')) {
    $params = session_get_cookie_params();
    setcookie(session_name(), '', [
        'expires' => time() - 42000,
        'path' => $params['path'],
        'domain' => $params['domain'],
        'secure' => $params['secure'],
        'httponly' => $params['httponly'],
        'samesite' => $params['samesite'] ?? 'Lax',
    ]);
}
session_destroy();
header('Location: /tvs/login.php');
exit;
