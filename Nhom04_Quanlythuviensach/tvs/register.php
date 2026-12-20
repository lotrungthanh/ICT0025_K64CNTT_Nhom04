<?php
require_once __DIR__ . '/auth.php';
require_once __DIR__ . '/db_connect.php';

if (current_user()) {
    header('Location: /tvs/index.php');
    exit;
}

if (empty($_SESSION['csrf_register'])) {
    $_SESSION['csrf_register'] = bin2hex(random_bytes(32));
}

$error = '';
$username = '';
$fullName = '';
if ($_SERVER['REQUEST_METHOD'] === 'POST') {
    $username = trim($_POST['ten_dang_nhap'] ?? '');
    $fullName = trim($_POST['ho_ten'] ?? '');
    $password = (string)($_POST['mat_khau' ?? '']);
    $confirmPassword = (string)($_POST['xac_nhan_mat_khau' ?? '']);
    $csrf = (string)($_POST['csrf_token' ?? '']);

    if (!hash_equals($_SESSION['csrf_register'], $csrf)) {
        $error = 'Phiên đăng ký hết hạn. Vui lòng tải lại trang và thử lại.';
    } elseif (!preg_match('/^[A-Za-z0-9_]{4,30}$/', $username)) {
        $error = 'Tên đăng nhập phải dài 4–30 ký tự, chỉ gồm chữ không dấu, số và dấu gạch dưới.';
    } elseif ($fullName === '' || !preg_match('/^.{1,100}$/us', $fullName)) {
        $error = 'Vui lòng nhập họ tên không quá 100 ký tự.';
    } elseif (strlen($password) < 8 || strlen($password) > 72) {
        $error = 'Mật khẩu phải có từ 8 đến 72 byte.';
    } elseif ($password !== $confirmPassword) {
        $error = 'Mật khẩu xác nhận không khớp.';
    } else {
        $stmt = $conn->prepare('SELECT ma_nguoi_dung FROM nguoi_dung WHERE ten_dang_nhap = ? LIMIT 1');
        $stmt->bind_param('s', $username);
        $stmt->execute();
        if ($stmt->get_result()->fetch_assoc()) {
            $error = 'Tên đăng nhập này đã được sử dụng.';
        } else {
            $hash = password_hash($password, PASSWORD_DEFAULT);
            $role = 'doc_gia';
            $active = 1;
            $cardCollisionSuffix = strtoupper(bin2hex(random_bytes(2)));
            $transactionStarted = false;
            try {
                $insert = $conn->prepare('INSERT INTO nguoi_dung (ten_dang_nhap, mat_khau_ma_hoa, ho_ten, vai_tro, trang_thai) VALUES (?, ?, ?, ?, ?)');
                $insert->bind_param('ssssi', $username, $hash, $fullName, $role, $active);

                $conn->query(
                    "CREATE TABLE IF NOT EXISTS nguoi_dung_doc_gia (
                        ma_nguoi_dung BIGINT UNSIGNED NOT NULL PRIMARY KEY,
                        ma_doc_gia INT NOT NULL UNIQUE
                    ) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4"
                );

                $conn->begin_transaction();
                $transactionStarted = true;
                $insert->execute();
                $accountId = (int)$conn->insert_id;

                $cardCode = 'TV' . date('Y') . str_pad((string)$accountId, 3, '0', STR_PAD_LEFT);
                $cardCheck = $conn->prepare('SELECT ma_doc_gia FROM doc_gia WHERE ma_the = ? LIMIT 1');
                $cardCheck->bind_param('s', $cardCode);
                $cardCheck->execute();
                $cardCheck->store_result();
                if ($cardCheck->num_rows > 0) {
                    $cardCode .= $cardCollisionSuffix;
                }
                $cardCheck->close();

                $expiryDate = date('Y-m-d', strtotime('+1 year'));
                // Tài khoản độc giả mới bắt đầu ở trạng thái hoạt động.
                $readerStatus = 'hoat_dong';
                $phone = '';
                $address = '';
                $readerInsert = $conn->prepare(
                    'INSERT INTO doc_gia (ma_the, ho_ten, so_dien_thoai, dia_chi, ngay_het_han, trang_thai)
                     VALUES (?, ?, ?, ?, ?, ?)'
                );
                $readerInsert->bind_param('ssssss', $cardCode, $fullName, $phone, $address, $expiryDate, $readerStatus);
                $readerInsert->execute();
                $readerId = (int)$conn->insert_id;

                $link = $conn->prepare(
                    'INSERT INTO nguoi_dung_doc_gia (ma_nguoi_dung, ma_doc_gia) VALUES (?, ?)'
                );
                $link->bind_param('ii', $accountId, $readerId);
                $link->execute();

                $conn->commit();
                $transactionStarted = false;
                session_regenerate_id(true);
                unset($_SESSION['csrf_register'], $_SESSION['csrf_token']);
                $_SESSION['user'] = [
                    'ma_nguoi_dung' => $accountId,
                    'ten_dang_nhap' => $username,
                    'ho_ten' => $fullName,
                    'vai_tro' => $role,
                ];
                $_SESSION['registered_card'] = $cardCode;
                header('Location: /tvs/docgia/index.php?registered=1');
                exit;
            } catch (Throwable $e) {
                if ($transactionStarted) {
                    $conn->rollback();
                }
                if ($e instanceof mysqli_sql_exception && $e->getCode() === 1062) {
                    $error = 'Tên đăng nhập hoặc mã thẻ đã tồn tại. Vui lòng thử lại.';
                } else {
                    error_log('[register] Không thể tạo tài khoản và thẻ độc giả: ' . $e->getMessage());
                    $error = 'Không thể hoàn tất đăng ký lúc này. Vui lòng thử lại hoặc báo quản trị viên.';
                }
            }
        }
    }
}
?>
<!doctype html>
<html lang="vi">
<head>
    <meta charset="utf-8">
    <meta name="viewport" content="width=device-width, initial-scale=1">
    <title>Đăng ký độc giả | Thư viện</title>
    <link rel="stylesheet" href="/tvs/assests/css/pages/register.css">
</head>
<body class="register-page">
<main class="register-card">
    <h1>Đăng ký tài khoản độc giả</h1>
    <p class="sub-title">Tạo tài khoản và thẻ thư viện tự động</p>
    <?php if ($error): ?><div class="register-message" role="alert"><?= htmlspecialchars($error, ENT_QUOTES, 'UTF-8') ?></div><?php endif; ?>
    <form method="post" autocomplete="on">
        <input type="hidden" name="csrf_token" value="<?= htmlspecialchars($_SESSION['csrf_register'], ENT_QUOTES, 'UTF-8') ?>">
        <label for="ho_ten">Họ và tên</label>
        <input id="ho_ten" name="ho_ten" value="<?= htmlspecialchars($fullName, ENT_QUOTES, 'UTF-8') ?>" maxlength="100" required autocomplete="name">
        <label for="ten_dang_nhap">Tên đăng nhập</label>
        <input id="ten_dang_nhap" name="ten_dang_nhap" value="<?= htmlspecialchars($username, ENT_QUOTES, 'UTF-8') ?>" minlength="4" maxlength="30" pattern="[A-Za-z0-9_]+" required autocomplete="username">
        <label for="mat_khau">Mật khẩu (ít nhất 8 ký tự)</label>
        <input type="password" id="mat_khau" name="mat_khau" minlength="8" maxlength="72" required autocomplete="new-password">
        <label for="xac_nhan_mat_khau">Nhập lại mật khẩu</label>
        <input type="password" id="xac_nhan_mat_khau" name="xac_nhan_mat_khau" minlength="8" maxlength="72" required autocomplete="new-password">
        <button type="submit">Tạo tài khoản độc giả</button>
        <a class="link" href="/tvs/login.php">Đã có tài khoản? Đăng nhập</a>
    </form>
</main>
</body>
</html>

