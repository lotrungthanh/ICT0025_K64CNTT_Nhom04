<?php
require_once __DIR__ . '/auth.php';
require_once __DIR__ . '/db_connect.php';

if (current_user()) {
    header('Location: /tvs/index.php');
    exit;
}

$error = '';
$username = '';
if (($_GET['registered'] ?? '') === '1') {
    $error = 'Đăng ký thành công. Bạn có thể đăng nhập ngay.';
    $registeredCard = $_SESSION['registered_card'] ?? null;
    unset($_SESSION['registered_card']);
    if (is_string($registeredCard) && $registeredCard !== '') {
        $error .= ' Mã thẻ thư viện của bạn: ' . $registeredCard . '. Hãy lưu lại để gửi yêu cầu mượn sách.';
    }
}
if ($_SERVER['REQUEST_METHOD'] === 'POST') {
    $username = trim($_POST['ten_dang_nhap'] ?? '');
    $password = (string)($_POST['mat_khau'] ?? '');

    if ($username === '' || $password === '') {
        $error = 'Vui lòng nhập tên đăng nhập và mật khẩu.';
    } else {
        $stmt = $conn->prepare('SELECT ma_nguoi_dung, ten_dang_nhap, mat_khau_ma_hoa, ho_ten, vai_tro, trang_thai FROM nguoi_dung WHERE ten_dang_nhap = ? LIMIT 1');
        $stmt->bind_param('s', $username);
        $stmt->execute();
        $user = $stmt->get_result()->fetch_assoc();
        $stored = (string)($user['mat_khau_ma_hoa'] ?? '');
        $passwordOk = $user && (password_verify($password, $stored) || hash_equals($stored, $password));

        if (!$user || !$passwordOk || (int)$user['trang_thai'] !== 1) {
            $error = 'Thông tin đăng nhập không đúng hoặc tài khoản đã bị khóa.';
        } elseif (!in_array($user['vai_tro'], ['quan_tri', 'thu_thu', 'doc_gia'], true)) {
            $error = 'Tài khoản chưa được gán vai trò hợp lệ.';
        } else {
            // Tự nâng cấp mật khẩu dạng chữ cũ sang password_hash sau lần đăng nhập đầu tiên.
            if (!password_get_info($stored)['algo']) {
                $hash = password_hash($password, PASSWORD_DEFAULT);
                $update = $conn->prepare('UPDATE nguoi_dung SET mat_khau_ma_hoa = ? WHERE ma_nguoi_dung = ?');
                $update->bind_param('si', $hash, $user['ma_nguoi_dung']);
                $update->execute();
            }
            session_regenerate_id(true);
            $_SESSION['user'] = [
                'ma_nguoi_dung' => (int)$user['ma_nguoi_dung'],
                'ten_dang_nhap' => $user['ten_dang_nhap'],
                'ho_ten' => $user['ho_ten'],
                'vai_tro' => $user['vai_tro'],
            ];
            $next = $_POST['next'] ?? '';
            if (!is_string($next) || !str_starts_with($next, '/tvs/') || str_starts_with($next, '//')) {
                $next = '';
            }
            if ($next === '') {
                $next = match ($user['vai_tro']) {
                    'doc_gia' => '/tvs/docgia/index.php',
                    'thu_thu' => '/tvs/thuthu/index.php',
                    default => '/tvs/admin/index.php',
                };
            }
            header('Location: ' . $next);
            exit;
        }
    }
}
$next = $_GET['next'] ?? '';
if (!is_string($next) || !str_starts_with($next, '/tvs/') || str_starts_with($next, '//')) $next = '';
?>
<!doctype html>
<html lang="vi">
<head>
    <meta charset="utf-8">
    <meta name="viewport" content="width=device-width, initial-scale=1">
    <title>Đăng nhập | Thư viện</title>
    <link rel="stylesheet" href="/tvs/assests/css/pages/login.css">
</head>
<body class="login-page">
<main class="login-card">
    <h1>Đăng nhập</h1>
    <p class="sub-title">Hệ thống quản lý thư viện TVS</p>

    <?php if ($error): ?>
        <div class="<?= (($_GET['registered'] ?? '') === '1' && $_SERVER['REQUEST_METHOD'] !== 'POST') ? 'login-success' : 'login-error' ?>" role="alert">
            <?= htmlspecialchars($error, ENT_QUOTES, 'UTF-8') ?>
        </div>
    <?php endif; ?>

    <form method="post" autocomplete="on">
        <input type="hidden" name="next" value="<?= htmlspecialchars($next, ENT_QUOTES, 'UTF-8') ?>">

        <label for="ten_dang_nhap">Tên đăng nhập</label>
        <input id="ten_dang_nhap" name="ten_dang_nhap"
               value="<?= htmlspecialchars($username, ENT_QUOTES, 'UTF-8') ?>"
               required autofocus autocomplete="username">

        <label for="mat_khau">Mật khẩu</label>
        <input type="password" id="mat_khau" name="mat_khau"
               required autocomplete="current-password">

        <button type="submit">Đăng nhập</button>
        <a class="home-link" href="/tvs/register.php">Đăng ký tài khoản độc giả</a>
        <a class="home-link" href="/tvs/index.php">Quay về trang chủ</a>
    </form>
</main>
</body>
</html>

