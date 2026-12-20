<?php
require_once __DIR__ . '/auth.php';
require_admin();
require_once __DIR__ . '/../db_connect.php';

// Chỉ cho phép quản trị viên gửi các thao tác thay đổi bằng POST có mã CSRF hợp lệ.
if ($_SERVER['REQUEST_METHOD'] === 'POST') {
    require_post_csrf();

    $maNguoiDung = filter_input(INPUT_POST, 'ma_nguoi_dung', FILTER_VALIDATE_INT);
    $hanhDong = $_POST['action'] ?? '';
    $maTaiKhoanDangNhap = (int)(current_user()['ma_nguoi_dung'] ?? 0);
    $ketQua = 'error';

    if ($maNguoiDung && $maNguoiDung > 0) {
        if ($hanhDong === 'promote') {
            // Cho phép quản trị viên nâng độc giả đang hoạt động lên một trong hai vai trò.
            $vaiTroMoi = $_POST['vai_tro_moi'] ?? '';
            $vaiTroHopLe = ['thu_thu', 'quan_tri'];

            if (in_array($vaiTroMoi, $vaiTroHopLe, true)) {
                $cauLenh = $conn->prepare(
                    'UPDATE nguoi_dung SET vai_tro = ?
                     WHERE ma_nguoi_dung = ? AND vai_tro = \'doc_gia\' AND trang_thai = 1'
                );
                $cauLenh->bind_param('si', $vaiTroMoi, $maNguoiDung);
                $cauLenh->execute();

                if ($cauLenh->affected_rows === 1) {
                    $ketQua = $vaiTroMoi === 'quan_tri' ? 'promoted_admin' : 'promoted_librarian';
                }
            }
        } elseif ($hanhDong === 'lock' && $maNguoiDung !== $maTaiKhoanDangNhap) {
            // Không cho khóa chính tài khoản đang đăng nhập.
            $cauLenh = $conn->prepare('SELECT vai_tro FROM nguoi_dung WHERE ma_nguoi_dung = ? LIMIT 1');
            $cauLenh->bind_param('i', $maNguoiDung);
            $cauLenh->execute();
            $taiKhoan = $cauLenh->get_result()->fetch_assoc();

            // Luôn giữ ít nhất một quản trị viên đang hoạt động để không mất quyền quản lý.
            $duocPhepKhoa = true;
            if ($taiKhoan && $taiKhoan['vai_tro'] === 'quan_tri') {
                $soQuanTriVien = $conn->query(
                    "SELECT COUNT(*) AS total FROM nguoi_dung WHERE vai_tro = 'quan_tri' AND trang_thai = 1"
                )->fetch_assoc();
                $duocPhepKhoa = (int)$soQuanTriVien['total'] > 1;
            }

            if ($taiKhoan && $duocPhepKhoa) {
                $cauLenh = $conn->prepare('UPDATE nguoi_dung SET trang_thai = 0 WHERE ma_nguoi_dung = ? AND trang_thai = 1');
                $cauLenh->bind_param('i', $maNguoiDung);
                $cauLenh->execute();
                $ketQua = $cauLenh->affected_rows === 1 ? 'locked' : 'error';
            }
        } elseif ($hanhDong === 'unlock') {
            // Mở khóa tài khoản để người dùng có thể đăng nhập lại.
            $cauLenh = $conn->prepare('UPDATE nguoi_dung SET trang_thai = 1 WHERE ma_nguoi_dung = ? AND trang_thai = 0');
            $cauLenh->bind_param('i', $maNguoiDung);
            $cauLenh->execute();
            $ketQua = $cauLenh->affected_rows === 1 ? 'unlocked' : 'error';
        }
    }

    // Chuyển hướng sau khi lưu để tải lại trang không gửi lại biểu mẫu.
    header('Location: /tvs/admin/phan_quyen.php?result=' . rawurlencode($ketQua));
    exit;
}

// Lấy danh sách tài khoản, tuyệt đối không truy vấn trường mật khẩu/hash.
$accounts = $conn->query(
    'SELECT ma_nguoi_dung, ten_dang_nhap, ho_ten, vai_tro, trang_thai
     FROM nguoi_dung ORDER BY ma_nguoi_dung DESC'
);

$thongBaoTheoKetQua = [
    'promoted_librarian' => ['success', 'Đã cấp quyền thủ thư cho tài khoản.'],
    'promoted_admin' => ['success', 'Đã cấp quyền quản trị viên cho tài khoản.'],
    'locked' => ['warning', 'Đã khóa tài khoản. Phiên đăng nhập của tài khoản đó sẽ bị kết thúc khi truy cập trang tiếp theo.'],
    'unlocked' => ['success', 'Đã mở khóa tài khoản.'],
    'error' => ['danger', 'Không thể thực hiện thao tác. Tài khoản có thể đã thay đổi hoặc bạn đang thử khóa quản trị viên cuối cùng.'],
];
$maKetQua = $_GET['result'] ?? '';
$thongBao = $thongBaoTheoKetQua[$maKetQua] ?? null;
?>
<!doctype html>
<html lang="vi">
<head>
    <?php include __DIR__ . '/partials/head.php'; ?>
    <title>Phân quyền tài khoản | Thư viện</title>
    <style>
        /* Một vài kiểu đơn giản giúp bảng dễ đọc trên màn hình nhỏ. */
        .permission-page { max-width: 1150px; margin: 28px auto; padding: 0 16px; }
        .navbar-custom { margin-bottom: 20px; padding: 8px 14px; border-radius: 12px; background: #155e63; }
        .navbar-custom .nav-link { color: #fff !important; opacity: 1; }
        .navbar-custom .nav-link:hover { color: #d7f3ed !important; }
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
            <a class="btn btn-outline-secondary mb-3" href="/tvs/admin/index.php">← Quay về trang quản trị</a>
            <h1 class="h3">Phân quyền tài khoản</h1>
            <p class="text-secondary">Cấp quyền thủ thư hoặc quản trị viên, khóa/mở khóa tài khoản. Mật khẩu được mã hóa nên không thể xem mật khẩu gốc.</p>

            <?php if ($thongBao): ?>
                <div class="alert alert-<?= htmlspecialchars($thongBao[0], ENT_QUOTES, 'UTF-8') ?>" role="status">
                    <?= htmlspecialchars($thongBao[1], ENT_QUOTES, 'UTF-8') ?>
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
                        <?php while ($taiKhoan = $accounts->fetch_assoc()): ?>
                            <?php
                            // Chuyển tên vai trò trong CSDL thành chữ dễ hiểu trên giao diện.
                            $tenVaiTro = [
                                'quan_tri' => 'Quản trị viên',
                                'thu_thu' => 'Thủ thư',
                                'doc_gia' => 'Độc giả',
                            ];
                            $maNguoiDung = (int)$taiKhoan['ma_nguoi_dung'];
                            $dangHoatDong = (int)$taiKhoan['trang_thai'] === 1;
                            ?>
                            <tr>
                                <td><?= $maNguoiDung ?></td>
                                <td><?= htmlspecialchars($taiKhoan['ten_dang_nhap'], ENT_QUOTES, 'UTF-8') ?></td>
                                <td><?= htmlspecialchars($taiKhoan['ho_ten'], ENT_QUOTES, 'UTF-8') ?></td>
                                <td><?= htmlspecialchars($tenVaiTro[$taiKhoan['vai_tro']] ?? 'Chưa rõ', ENT_QUOTES, 'UTF-8') ?></td>
                                <td>
                                    <span class="badge text-bg-<?= $dangHoatDong ? 'success' : 'secondary' ?>">
                                        <?= $dangHoatDong ? 'Đang hoạt động' : 'Đã khóa' ?>
                                    </span>
                                </td>
                                <td>
                                    <div class="permission-actions">
                                        <?php if ($taiKhoan['vai_tro'] === 'doc_gia' && $dangHoatDong): ?>
                                            <form method="post" onsubmit="return confirm('Cấp quyền thủ thư cho tài khoản này?')">
                                                <input type="hidden" name="csrf_token" value="<?= htmlspecialchars(csrf_token(), ENT_QUOTES, 'UTF-8') ?>">
                                                <input type="hidden" name="ma_nguoi_dung" value="<?= $maNguoiDung ?>">
                                                <input type="hidden" name="action" value="promote">
                                                <input type="hidden" name="vai_tro_moi" value="thu_thu">
                                                <button class="btn btn-sm btn-primary" type="submit">Cấp quyền thủ thư</button>
                                            </form>
                                            <form method="post" onsubmit="return confirm('Cấp quyền quản trị viên cho tài khoản này?')">
                                                <input type="hidden" name="csrf_token" value="<?= htmlspecialchars(csrf_token(), ENT_QUOTES, 'UTF-8') ?>">
                                                <input type="hidden" name="ma_nguoi_dung" value="<?= $maNguoiDung ?>">
                                                <input type="hidden" name="action" value="promote">
                                                <input type="hidden" name="vai_tro_moi" value="quan_tri">
                                                <button class="btn btn-sm btn-warning" type="submit">Cấp quyền quản trị viên</button>
                                            </form>
                                        <?php endif; ?>

                                        <?php if ($maNguoiDung !== (int)(current_user()['ma_nguoi_dung'] ?? 0)): ?>
                                            <form method="post" onsubmit="return confirm('Bạn có chắc muốn <?= $dangHoatDong ? 'khóa' : 'mở khóa' ?> tài khoản này?')">
                                                <input type="hidden" name="csrf_token" value="<?= htmlspecialchars(csrf_token(), ENT_QUOTES, 'UTF-8') ?>">
                                                <input type="hidden" name="ma_nguoi_dung" value="<?= $maNguoiDung ?>">
                                                <input type="hidden" name="action" value="<?= $dangHoatDong ? 'lock' : 'unlock' ?>">
                                                <button class="btn btn-sm btn-<?= $dangHoatDong ? 'outline-danger' : 'outline-success' ?>" type="submit">
                                                    <?= $dangHoatDong ? 'Khóa tài khoản' : 'Mở khóa' ?>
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
