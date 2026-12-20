<?php
require_once __DIR__ . '/auth.php';
require_admin();
require_once __DIR__ . '/../db_connect.php';

// Chỉ cho phép quản trị viên gửi các thao tác thay đổi bằng POST có mã CSRF hợp lệ.
if ($_SERVER['REQUEST_METHOD'] === 'POST') {
    require_post_csrf();

    $accountId = filter_input(INPUT_POST, 'ma_nguoi_dung', FILTER_VALIDATE_INT);
    $action = $_POST['action'] ?? '';
    $myAccountId = (int)(current_user()['ma_nguoi_dung'] ?? 0);
    $result = 'error';

    if ($accountId && $accountId > 0) {
        if ($action === 'promote') {
            // Chỉ nâng tài khoản độc giả đang hoạt động thành thủ thư.
            $stmt = $conn->prepare(
                "UPDATE nguoi_dung SET vai_tro = 'thu_thu'
                 WHERE ma_nguoi_dung = ? AND vai_tro = 'doc_gia' AND trang_thai = 1"
            );
            $stmt->bind_param('i', $accountId);
            $stmt->execute();
            $result = $stmt->affected_rows === 1 ? 'promoted' : 'error';
        } elseif ($action === 'lock' && $accountId !== $myAccountId) {
            // Không cho khóa chính tài khoản đang đăng nhập.
            $target = $conn->prepare('SELECT vai_tro FROM nguoi_dung WHERE ma_nguoi_dung = ? LIMIT 1');
            $target->bind_param('i', $accountId);
            $target->execute();
            $targetAccount = $target->get_result()->fetch_assoc();

            // Luôn giữ ít nhất một quản trị viên đang hoạt động để không mất quyền quản lý.
            $canLock = true;
            if ($targetAccount && $targetAccount['vai_tro'] === 'quan_tri') {
                $activeAdmins = $conn->query(
                    "SELECT COUNT(*) AS total FROM nguoi_dung WHERE vai_tro = 'quan_tri' AND trang_thai = 1"
                )->fetch_assoc();
                $canLock = (int)$activeAdmins['total'] > 1;
            }

            if ($targetAccount && $canLock) {
                $stmt = $conn->prepare('UPDATE nguoi_dung SET trang_thai = 0 WHERE ma_nguoi_dung = ? AND trang_thai = 1');
                $stmt->bind_param('i', $accountId);
                $stmt->execute();
                $result = $stmt->affected_rows === 1 ? 'locked' : 'error';
            }
        } elseif ($action === 'unlock') {
            // Mở khóa tài khoản để người dùng có thể đăng nhập lại.
            $stmt = $conn->prepare('UPDATE nguoi_dung SET trang_thai = 1 WHERE ma_nguoi_dung = ? AND trang_thai = 0');
            $stmt->bind_param('i', $accountId);
            $stmt->execute();
            $result = $stmt->affected_rows === 1 ? 'unlocked' : 'error';
        }
    }

    // Chuyển hướng sau khi lưu để tải lại trang không gửi lại biểu mẫu.
    header('Location: /tvs/admin/phan_quyen.php?result=' . rawurlencode($result));
    exit;
}

// Lấy danh sách toàn bộ tài khoản, không lấy cột mật khẩu để tránh hiển thị dữ liệu nhạy cảm.
$accounts = $conn->query(
    'SELECT ma_nguoi_dung, ten_dang_nhap, ho_ten, vai_tro, trang_thai
     FROM nguoi_dung ORDER BY ma_nguoi_dung DESC'
);

$messages = [
    'promoted' => ['success', 'Đã cấp quyền thủ thư cho tài khoản.'],
    'locked' => ['warning', 'Đã khóa tài khoản. Phiên đăng nhập của tài khoản đó sẽ bị kết thúc khi truy cập trang tiếp theo.'],
    'unlocked' => ['success', 'Đã mở khóa tài khoản.'],
    'error' => ['danger', 'Không thể thực hiện thao tác. Tài khoản có thể đã thay đổi hoặc bạn đang thử khóa quản trị viên cuối cùng.'],
];
$resultCode = $_GET['result'] ?? '';
$message = $messages[$resultCode] ?? null;
?>
<!doctype html>
<html lang="vi">
<head>
    <?php include __DIR__ . '/partials/head.php'; ?>
    <title>Phân quyền tài khoản | Thư viện</title>
    <style>
        /* Một vài kiểu đơn giản giúp bảng dễ đọc trên màn hình nhỏ. */
        .permission-page { max-width: 1150px; margin: 28px auto; padding: 0 16px; }
        .permission-card { padding: 24px; border: 1px solid #dce5e8; border-radius: 16px; background: #fff; box-shadow: 0 8px 24px #173b4a12; }
        .permission-card h1 { color: #155e63; }
        .permission-actions { display: flex; flex-wrap: wrap; gap: 6px; }
        @media (max-width: 600px) { .permission-card { padding: 16px; } }
    </style>
</head>
<body class="bg-light">
    <main class="permission-page">
        <?php include __DIR__ . '/partials/navbar.php'; ?>

        <section class="permission-card mt-4">
            <h1 class="h3">Phân quyền tài khoản</h1>
            <p class="text-secondary">Xem tất cả tài khoản đã đăng ký, cấp quyền thủ thư hoặc khóa/mở khóa tài khoản.</p>

            <?php if ($message): ?>
                <div class="alert alert-<?= htmlspecialchars($message[0], ENT_QUOTES, 'UTF-8') ?>" role="status">
                    <?= htmlspecialchars($message[1], ENT_QUOTES, 'UTF-8') ?>
                </div>
            <?php endif; ?>

            <div class="table-responsive">
                <table class="table table-bordered table-hover align-middle">
                    <thead class="table-success">
                        <tr>
                            <th>Mã</th>
                            <th>Tên đăng nhập</th>
                            <th>Họ tên</th>
                            <th>Vai trò</th>
                            <th>Trạng thái</th>
                            <th>Thao tác</th>
                        </tr>
                    </thead>
                    <tbody>
                        <?php while ($account = $accounts->fetch_assoc()): ?>
                            <?php
                            // Chuyển tên vai trò trong CSDL thành chữ dễ hiểu trên giao diện.
                            $roleNames = [
                                'quan_tri' => 'Quản trị viên',
                                'thu_thu' => 'Thủ thư',
                                'doc_gia' => 'Độc giả',
                            ];
                            $accountId = (int)$account['ma_nguoi_dung'];
                            $isActive = (int)$account['trang_thai'] === 1;
                            ?>
                            <tr>
                                <td><?= $accountId ?></td>
                                <td><?= htmlspecialchars($account['ten_dang_nhap'], ENT_QUOTES, 'UTF-8') ?></td>
                                <td><?= htmlspecialchars($account['ho_ten'], ENT_QUOTES, 'UTF-8') ?></td>
                                <td><?= htmlspecialchars($roleNames[$account['vai_tro']] ?? 'Chưa rõ', ENT_QUOTES, 'UTF-8') ?></td>
                                <td>
                                    <span class="badge text-bg-<?= $isActive ? 'success' : 'secondary' ?>">
                                        <?= $isActive ? 'Đang hoạt động' : 'Đã khóa' ?>
                                    </span>
                                </td>
                                <td>
                                    <div class="permission-actions">
                                        <?php if ($account['vai_tro'] === 'doc_gia' && $isActive): ?>
                                            <form method="post" onsubmit="return confirm('Cấp quyền thủ thư cho tài khoản này?')">
                                                <input type="hidden" name="csrf_token" value="<?= htmlspecialchars(csrf_token(), ENT_QUOTES, 'UTF-8') ?>">
                                                <input type="hidden" name="ma_nguoi_dung" value="<?= $accountId ?>">
                                                <input type="hidden" name="action" value="promote">
                                                <button class="btn btn-sm btn-primary" type="submit">Cấp quyền thủ thư</button>
                                            </form>
                                        <?php endif; ?>

                                        <?php if ($accountId !== (int)(current_user()['ma_nguoi_dung'] ?? 0)): ?>
                                            <form method="post" onsubmit="return confirm('Bạn có chắc muốn <?= $isActive ? 'khóa' : 'mở khóa' ?> tài khoản này?')">
                                                <input type="hidden" name="csrf_token" value="<?= htmlspecialchars(csrf_token(), ENT_QUOTES, 'UTF-8') ?>">
                                                <input type="hidden" name="ma_nguoi_dung" value="<?= $accountId ?>">
                                                <input type="hidden" name="action" value="<?= $isActive ? 'lock' : 'unlock' ?>">
                                                <button class="btn btn-sm btn-<?= $isActive ? 'outline-danger' : 'outline-success' ?>" type="submit">
                                                    <?= $isActive ? 'Khóa tài khoản' : 'Mở khóa' ?>
                                                </button>
                                            </form>
                                        <?php else: ?>
                                            <span class="text-secondary small">Tài khoản của bạn</span>
                                        <?php endif; ?>
                                    </div>
                                </td>
                            </tr>
                        <?php endwhile; ?>
                    </tbody>
                </table>
            </div>
        </section>
    </main>
    <script src="https://cdn.jsdelivr.net/npm/bootstrap@5.3.3/dist/js/bootstrap.bundle.min.js"></script>
</body>
</html>
