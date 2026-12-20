<?php
// Tệp này chứa các hàm dùng chung để quản lý phiên đăng nhập và kiểm tra quyền.
// Đặt múi giờ Việt Nam để các ngày giờ trong ứng dụng hiển thị đúng.
date_default_timezone_set('Asia/Ho_Chi_Minh');

// Chỉ tạo phiên mới nếu trang hiện tại chưa có phiên đăng nhập.
if (session_status() !== PHP_SESSION_ACTIVE) {
    // Cấu hình cookie phiên an toàn hơn: chỉ dùng cookie, không cho JavaScript đọc cookie.
    ini_set('session.use_strict_mode', '1');
    ini_set('session.use_only_cookies', '1');
    ini_set('session.cookie_httponly', '1');
    ini_set('session.cookie_samesite', 'Lax');
    $https = isset($_SERVER['HTTPS']) && $_SERVER['HTTPS'] !== 'off';
    session_set_cookie_params([
        // Phiên kết thúc khi đóng trình duyệt; cookie chỉ dùng trong thư mục /tvs/.
        'lifetime' => 0,
        'path' => '/tvs/',
        'secure' => $https,
        'httponly' => true,
        'samesite' => 'Lax',
    ]);
    session_start();
}

// Lấy thông tin người đang đăng nhập đã lưu trong phiên.
// Nếu chưa đăng nhập thì trả về null.
function current_user(): ?array
{
    return $_SESSION['user'] ?? null;
}

// Tạo mã CSRF ngẫu nhiên để xác nhận biểu mẫu được gửi từ chính trang của ứng dụng.
function csrf_token(): string
{
    if (empty($_SESSION['csrf_token']) || !is_string($_SESSION['csrf_token'])) {
        // Lưu mã trong phiên để lát nữa so sánh với mã gửi lên từ biểu mẫu.
        $_SESSION['csrf_token'] = bin2hex(random_bytes(32));
    }
    return $_SESSION['csrf_token'];
}

// Kiểm tra mã CSRF nhận được có khớp mã đang lưu trong phiên hay không.
function verify_csrf_token($token): bool
{
    return is_string($token) && hash_equals(csrf_token(), $token);
}

// Chỉ cho phép xử lý biểu mẫu POST nếu mã CSRF hợp lệ.
function require_post_csrf(): void
{
    if (($_SERVER['REQUEST_METHOD'] ?? '') !== 'POST' || !verify_csrf_token($_POST['csrf_token'] ?? null)) {
        http_response_code(400);
        exit('Yêu cầu không hợp lệ hoặc phiên làm việc đã hết hạn. Vui lòng tải lại trang.');
    }
}

// Bắt buộc người dùng đăng nhập trước khi xem trang được bảo vệ.
function require_login(): void
{
    if (!current_user()) {
        // Ghi nhớ địa chỉ đang muốn mở để có thể quay lại sau khi đăng nhập.
        $next = $_SERVER['REQUEST_URI'] ?? '/tvs/index.php';
        header('Location: /tvs/login.php?next=' . rawurlencode($next));
        exit;
    }

    // Đọc lại vai trò và trạng thái từ cơ sở dữ liệu ở mỗi lần truy cập.
    // Nhờ vậy, khóa tài khoản hoặc đổi quyền sẽ có hiệu lực cả với phiên đang mở.
    global $conn;
    require_once __DIR__ . '/db_connect.php';
    $accountId = (int)($_SESSION['user']['ma_nguoi_dung'] ?? 0);
    if ($accountId < 1) {
        // ID không hợp lệ nghĩa là tài khoản không tồn tại.
        $account = null;
    } else {
        // Dấu ? là chỗ trống; bind_param gắn ID vào truy vấn an toàn.
        $stmt = $conn->prepare(
            'SELECT ma_nguoi_dung, ten_dang_nhap, ho_ten, vai_tro, trang_thai
             FROM nguoi_dung WHERE ma_nguoi_dung = ? LIMIT 1'
        );
        $stmt->bind_param('i', $accountId);
        $stmt->execute();
        // Lấy thông tin tài khoản vừa tìm được dưới dạng mảng.
        $account = $stmt->get_result()->fetch_assoc();
    }

    // Không tìm thấy tài khoản hoặc tài khoản bị khóa: xóa phiên và yêu cầu đăng nhập lại.
    if (!$account || (int)$account['trang_thai'] !== 1) {
        $_SESSION = [];
        session_destroy();
        header('Location: /tvs/login.php?account=unavailable');
        exit;
    }

    // Chỉ chấp nhận ba vai trò được hệ thống hỗ trợ.
    if (!in_array($account['vai_tro'], ['quan_tri', 'thu_thu', 'doc_gia'], true)) {
        $_SESSION = [];
        session_destroy();
        header('Location: /tvs/login.php?account=unavailable');
        exit;
    }

    // Cập nhật thông tin mới nhất vào phiên để các hàm kiểm tra quyền dùng dữ liệu đúng.
    $_SESSION['user'] = [
        'ma_nguoi_dung' => (int)$account['ma_nguoi_dung'],
        'ten_dang_nhap' => $account['ten_dang_nhap'],
        'ho_ten' => $account['ho_ten'],
        'vai_tro' => $account['vai_tro'],
    ];
}

// Chỉ quản trị viên mới được tiếp tục; người khác nhận thông báo không có quyền.
function require_admin(): void
{
    require_login();
    if (($_SESSION['user']['vai_tro'] ?? '') !== 'quan_tri') {
        deny_forbidden_access();
    }
}

// Khu vực này cho phép độc giả và quản trị viên truy cập.
function require_tvsdocgia_access(): void
{
    require_login();
    if (!in_array($_SESSION['user']['vai_tro'] ?? '', ['doc_gia', 'quan_tri'], true)) {
        deny_forbidden_access();
    }
}

// Chỉ tài khoản có vai trò độc giả mới được thực hiện thao tác dành riêng cho độc giả.
function require_docgia(): void
{
    require_login();
    if (($_SESSION['user']['vai_tro'] ?? '') !== 'doc_gia') {
        deny_forbidden_access();
    }
}


// Thủ thư và quản trị viên được vào khu vực làm việc của thủ thư.
function require_thuthu_access(): void
{
    require_login();
    if (!in_array($_SESSION['user']['vai_tro'] ?? '', ['thu_thu', 'quan_tri'], true)) {
        deny_forbidden_access();
    }
}

// Hiển thị trang báo lỗi 403 khi người dùng không có quyền truy cập.
function deny_forbidden_access(): void
{
    http_response_code(403);
    echo '<!doctype html><html lang="vi"><meta charset="utf-8"><title>Không có quyền</title>'
        . '<div class="access-denied-message"><h1>Không có quyền truy cập</h1>'
        . '<p>Tài khoản hiện tại không được phép truy cập chức năng này.</p>'
        . '<a href="/tvs/index.php">Quay về trang chủ</a></div></html>';
    exit;
}

// Ghi chi tiết lỗi vào nhật ký máy chủ, nhưng chỉ trả thông báo chung cho người dùng.
function database_error_message(Throwable $error, string $context = 'database'): string
{
    error_log('[' . $context . '] ' . $error->getMessage());

    if ($error instanceof mysqli_sql_exception || $error instanceof PDOException) {
        return 'Không thể xử lý dữ liệu lúc này. Vui lòng thử lại sau.';
    }

    return 'Đã xảy ra lỗi hệ thống. Vui lòng thử lại sau.';
}

// Bắt lỗi chưa được xử lý ở các trang để không làm lộ thông tin nhạy cảm ra trình duyệt.
set_exception_handler(function (Throwable $error): void {
    $message = database_error_message($error, 'uncaught_exception');
    $accept = $_SERVER['HTTP_ACCEPT'] ?? '';

    if (str_contains((string)$accept, 'application/json') || str_contains($_SERVER['REQUEST_URI'] ?? '', '/ajax.php')) {
        // Các yêu cầu AJAX cần nhận lỗi ở định dạng JSON để JavaScript xử lý.
        http_response_code(500);
        header('Content-Type: application/json; charset=UTF-8');
        echo json_encode(['success' => false, 'message' => $message], JSON_UNESCAPED_UNICODE);
        return;
    }

    // Các trang bình thường nhận một thông báo lỗi HTML đơn giản.
    http_response_code(500);
    echo '<!doctype html><html lang="vi"><meta charset="utf-8"><title>Lỗi hệ thống</title>'
        . '<main style="max-width:640px;margin:80px auto;font-family:system-ui;padding:24px">'
        . '<h1>Không thể hoàn tất yêu cầu</h1>'
        . '<p>' . htmlspecialchars($message, ENT_QUOTES, 'UTF-8') . '</p>'
        . '<a href="/tvs/index.php">Quay về trang chủ</a></main></html>';
});

