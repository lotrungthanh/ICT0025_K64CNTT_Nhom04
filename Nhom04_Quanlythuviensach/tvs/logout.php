<?php
require_once __DIR__ . '/auth.php';
require_login();
if (($_SERVER['REQUEST_METHOD'] ?? '') !== 'POST') {
    ?>
    <!doctype html><html lang="vi"><head><meta charset="utf-8"><meta name="viewport" content="width=device-width, initial-scale=1"><title>Đăng xuất</title><style>body{font:16px system-ui,sans-serif;background:#f4f6fb;display:grid;min-height:100vh;place-items:center;margin:0}.card{background:#fff;padding:2rem;border-radius:1rem;box-shadow:0 10px 35px #1b2b4a1a;max-width:28rem;width:calc(100% - 3rem)}button,a{display:inline-block;padding:.65rem 1rem;border-radius:.5rem;text-decoration:none}button{border:0;background:#175cd3;color:#fff;cursor:pointer}a{color:#344054}</style></head>
    <body><main class="card"><h1>Xác nhận đăng xuất</h1><p>Bạn có muốn kết thúc phiên làm việc hiện tại?</p><form method="post"><input type="hidden" name="csrf_token" value="<?= htmlspecialchars(csrf_token(), ENT_QUOTES, 'UTF-8') ?>"><button type="submit">Đăng xuất</button> <a href="javascript:history.back()">Quay lại</a></form></main></body></html>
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
