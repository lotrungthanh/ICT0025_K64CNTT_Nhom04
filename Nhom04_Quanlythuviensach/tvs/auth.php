<?php
// Dùng chung cho đăng nhập và kiểm tra quyền trong toàn bộ ứng dụng.
date_default_timezone_set('Asia/Ho_Chi_Minh');
if (session_status() !== PHP_SESSION_ACTIVE) {
    ini_set('session.use_strict_mode', '1');
    ini_set('session.use_only_cookies', '1');
    ini_set('session.cookie_httponly', '1');
    ini_set('session.cookie_samesite', 'Lax');
    $https = isset($_SERVER['HTTPS']) && $_SERVER['HTTPS'] !== 'off';
    session_set_cookie_params([
        'lifetime' => 0,
        'path' => '/tvs/',
        'secure' => $https,
        'httponly' => true,
        'samesite' => 'Lax',
    ]);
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

function require_post_csrf(): void
{
    if (($_SERVER['REQUEST_METHOD'] ?? '') !== 'POST' || !verify_csrf_token($_POST['csrf_token'] ?? null)) {
        http_response_code(400);
        exit('Yêu cầu không hợp lệ hoặc phiên làm việc đã hết hạn. Vui lòng tải lại trang.');
    }
}

function require_login(): void
{
    if (!current_user()) {
        $next = $_SERVER['REQUEST_URI'] ?? '/tvs/index.php';
        header('Location: /tvs/login.php?next=' . rawurlencode($next));
        exit;
    }

    // Re-read the current role and status so locks and role changes apply to existing sessions too.
    global $conn;
    require_once __DIR__ . '/db_connect.php';
    $accountId = (int)($_SESSION['user']['ma_nguoi_dung'] ?? 0);
    if ($accountId < 1) {
        $account = null;
    } else {
        $stmt = $conn->prepare(
            'SELECT ma_nguoi_dung, ten_dang_nhap, ho_ten, vai_tro, trang_thai
             FROM nguoi_dung WHERE ma_nguoi_dung = ? LIMIT 1'
        );
        $stmt->bind_param('i', $accountId);
        $stmt->execute();
        $account = $stmt->get_result()->fetch_assoc();
    }

    if (!$account || (int)$account['trang_thai'] !== 1) {
        $_SESSION = [];
        session_destroy();
        header('Location: /tvs/login.php?account=unavailable');
        exit;
    }

    if (!in_array($account['vai_tro'], ['quan_tri', 'thu_thu', 'doc_gia'], true)) {
        $_SESSION = [];
        session_destroy();
        header('Location: /tvs/login.php?account=unavailable');
        exit;
    }

    // Update cached identity and permissions before any role-specific guard runs.
    $_SESSION['user'] = [
        'ma_nguoi_dung' => (int)$account['ma_nguoi_dung'],
        'ten_dang_nhap' => $account['ten_dang_nhap'],
        'ho_ten' => $account['ho_ten'],
        'vai_tro' => $account['vai_tro'],
    ];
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

function database_error_message(Throwable $error, string $context = 'database'): string
{
    error_log('[' . $context . '] ' . $error->getMessage());

    if ($error instanceof mysqli_sql_exception || $error instanceof PDOException) {
        return 'Không thể xử lý dữ liệu lúc này. Vui lòng thử lại sau.';
    }

    return 'Đã xảy ra lỗi hệ thống. Vui lòng thử lại sau.';
}

set_exception_handler(function (Throwable $error): void {
    $message = database_error_message($error, 'uncaught_exception');
    $accept = $_SERVER['HTTP_ACCEPT'] ?? '';

    if (str_contains((string)$accept, 'application/json') || str_contains($_SERVER['REQUEST_URI'] ?? '', '/ajax.php')) {
        http_response_code(500);
        header('Content-Type: application/json; charset=UTF-8');
        echo json_encode(['success' => false, 'message' => $message], JSON_UNESCAPED_UNICODE);
        return;
    }

    http_response_code(500);
    echo '<!doctype html><html lang="vi"><meta charset="utf-8"><title>Lỗi hệ thống</title>'
        . '<main style="max-width:640px;margin:80px auto;font-family:system-ui;padding:24px">'
        . '<h1>Không thể hoàn tất yêu cầu</h1>'
        . '<p>' . htmlspecialchars($message, ENT_QUOTES, 'UTF-8') . '</p>'
        . '<a href="/tvs/index.php">Quay về trang chủ</a></main></html>';
});

