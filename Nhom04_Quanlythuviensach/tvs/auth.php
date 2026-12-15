<?php
// Dùng chung cho đăng nhập và kiểm tra quyền trong toàn bộ ứng dụng.
if (session_status() !== PHP_SESSION_ACTIVE) {
    session_start();
}

function current_user(): ?array
{
    return $_SESSION['user'] ?? null;
}

function csrf_token(): string
{
    if (empty($_SESSION['csrf_token']) || !is_string($_SESSION['csrf_token'])) {
        $_SESSION['csrf_token'] = bin2hex(random_bytes(32));
    }
    return $_SESSION['csrf_token'];
}

function verify_csrf_token($token): bool
{
    return is_string($token) && hash_equals(csrf_token(), $token);
}

function require_login(): void
{
    if (!current_user()) {
        $next = $_SERVER['REQUEST_URI'] ?? '/tvs/index.php';
        header('Location: /tvs/login.php?next=' . rawurlencode($next));
        exit;
    }
}

function require_admin(): void
{
    require_login();
    if (($_SESSION['user']['vai_tro'] ?? '') !== 'quan_tri') {
        deny_forbidden_access();
    }
}

function require_tvsdocgia_access(): void
{
    require_login();
    if (!in_array($_SESSION['user']['vai_tro'] ?? '', ['doc_gia', 'quan_tri'], true)) {
        deny_forbidden_access();
    }
}

function require_docgia(): void
{
    require_login();
    if (($_SESSION['user']['vai_tro'] ?? '') !== 'doc_gia') {
        deny_forbidden_access();
    }
}

function require_tvsdocgia_admin(): void
{
    require_login();
    if (($_SESSION['user']['vai_tro'] ?? '') !== 'quan_tri') {
        deny_forbidden_access();
    }
}

function require_thuthu_access(): void
{
    require_login();
    if (!in_array($_SESSION['user']['vai_tro'] ?? '', ['thu_thu', 'quan_tri'], true)) {
        deny_forbidden_access();
    }
}

function deny_forbidden_access(): void
{
    http_response_code(403);
    echo '<!doctype html><html lang="vi"><meta charset="utf-8"><title>Không có quyền</title>'
        . '<div class="access-denied-message"><h1>Không có quyền truy cập</h1>'
        . '<p>Tài khoản hiện tại không được phép truy cập chức năng này.</p>'
        . '<a href="/tvs/index.php">Quay về trang chủ</a></div></html>';
    exit;
}

