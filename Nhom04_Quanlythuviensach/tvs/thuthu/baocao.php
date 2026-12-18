<?php
require_once __DIR__ . '/auth.php';
require_thuthu_access();
require_once __DIR__ . '/../db_connect.php';
require_once __DIR__ . '/../partials/csv_helpers.php';

$totalBooks = 0;
$availableBooks = 0;
$borrowedCopies = 0;
$borrowingReaders = 0;

if ($row = $conn->query('SELECT COALESCE(SUM(tong_so_ban),0) AS total_quantity, COALESCE(SUM(so_ban_con),0) AS available_quantity FROM sach')->fetch_assoc()) {
    $totalBooks = (int)$row['total_quantity'];
    $availableBooks = (int)$row['available_quantity'];
}
if ($row = $conn->query("SELECT COUNT(*) AS borrowed_quantity, COUNT(DISTINCT ma_doc_gia) AS reader_quantity FROM chi_tiet_muon c JOIN phieu_muon p ON p.ma_phieu_muon=c.ma_phieu_muon WHERE c.trang_thai='dang_muon'")->fetch_assoc()) {
    $borrowedCopies = (int)$row['borrowed_quantity'];
    $borrowingReaders = (int)$row['reader_quantity'];
}

$topBooks = $conn->query(
    "SELECT s.ma_sach, s.ten_sach, s.tac_gia, s.tong_so_ban, s.so_ban_con,
            COUNT(c.ma_sach) AS luot_dang_muon
     FROM sach s
     LEFT JOIN chi_tiet_muon c ON c.ma_sach=s.ma_sach AND c.trang_thai='dang_muon'
     GROUP BY s.ma_sach, s.ten_sach, s.tac_gia, s.tong_so_ban, s.so_ban_con
     ORDER BY luot_dang_muon DESC, s.ten_sach ASC
     LIMIT 10"
);

$activeReaders = $conn->query(
    "SELECT d.ma_doc_gia, d.ma_the, d.ho_ten, COUNT(c.ma_sach) AS dang_muon
     FROM doc_gia d
     JOIN phieu_muon p ON p.ma_doc_gia=d.ma_doc_gia
     JOIN chi_tiet_muon c ON c.ma_phieu_muon=p.ma_phieu_muon AND c.trang_thai='dang_muon'
     GROUP BY d.ma_doc_gia, d.ma_the, d.ho_ten
     ORDER BY dang_muon DESC, d.ho_ten ASC
     LIMIT 20"
);

function reportEscape($value): string
{
    return htmlspecialchars((string)$value, ENT_QUOTES, 'UTF-8');
}
?>
<!doctype html>
<html lang="vi">
<head>
    <?php include __DIR__ . '/../partials/head.php'; ?>
    <title>Thống kê và báo cáo | TVS</title>
    <link rel="stylesheet" href="/tvs/assests/css/pages/thuthu-index.css?v=<?= filemtime(__DIR__ . '/../assests/css/pages/thuthu-index.css') ?>">
</head>
<body class="librarian-home">
<main class="librarian-shell librarian-books-page">
    <header class="librarian-topbar">
        <a class="librarian-brand" href="<?= (($_SESSION['user']['vai_tro'] ?? '') === 'quan_tri') ? '/tvs/admin/index.php' : '/tvs/thuthu/index.php' ?>"><span class="brand-mark">TVS</span><span>THƯ VIỆN</span></a>
        <div class="librarian-account"><a class="librarian-logout" href="<?= (($_SESSION['user']['vai_tro'] ?? '') === 'quan_tri') ? '/tvs/admin/index.php' : '/tvs/thuthu/index.php' ?>">Trang điều khiển</a><a class="librarian-logout" href="/tvs/logout.php">Đăng xuất</a></div>
    </header>

    <section class="books-panel">
        <div class="books-heading">
            <div><p class="section-kicker">BÁO CÁO THƯ VIỆN</p><h1>Thống kê tổng quan</h1><p>Số liệu cập nhật theo tình trạng mượn hiện tại.</p></div>
        </div>

        <?php csv_render_notice('csv_import_result', 'books'); ?>

        <div class="report-stats">
            <article><span>Tổng số sách</span><strong><?= $totalBooks ?></strong><small>toàn bộ bản trong kho</small></article>
            <article><span>Sách còn</span><strong><?= $availableBooks ?></strong><small>đang có thể cho mượn</small></article>
            <article><span>Độc giả đang mượn</span><strong><?= $borrowingReaders ?></strong><small>người đang giữ sách</small></article>
            <article><span>Bản đang được mượn</span><strong><?= $borrowedCopies ?></strong><small>cuốn/bản đang lưu hành</small></article>
        </div>

        <section class="report-csv" aria-label="Nhập và xuất dữ liệu CSV">
            <div>
                <h2>Nhập / Xuất dữ liệu CSV (Sách &amp; Độc giả)</h2>
                <p>Xuất danh sách ra file CSV để lưu trữ hoặc chỉnh sửa bằng Excel (CSV UTF-8), sau đó tải lên để nhập hàng loạt vào hệ thống.</p>
                <div class="report-csv-links">
                    <a href="/tvs/thuthu/sach_xuat_csv.php">Xuất CSV Sách</a>
                    <a href="/tvs/thuthu/sach_xuat_csv.php?mau=1">Tải mẫu CSV Sách</a>
                    <a href="/tvs/thuthu/docgia1/xuat_csv.php">Xuất CSV Độc giả</a>
                    <a href="/tvs/thuthu/docgia1/xuat_csv.php?mau=1">Tải mẫu CSV Độc giả</a>
                </div>
            </div>

            <form class="report-csv-form" method="post" action="/tvs/thuthu/nhap_csv.php" enctype="multipart/form-data">
                <input type="hidden" name="csrf_token" value="<?= reportEscape(csrf_token()) ?>">
                <label for="report_csv_file">Chọn file CSV để nhập (tự động nhận diện Sách hoặc Độc giả theo tiêu đề cột)</label>
                <div>
                    <input id="report_csv_file" type="file" name="csv_file" accept=".csv,text/csv" required>
                    <button type="submit">Nhập file CSV</button>
                </div>
            </form>
        </section>

        <div class="report-grid">
            <section><h2>Sách đang được mượn nhiều</h2><div class="book-table-wrap"><table class="book-management-table"><thead><tr><th>Tên sách</th><th>Tác giả</th><th>Đang mượn</th><th>Còn / Tổng</th></tr></thead><tbody>
                <?php while ($book = $topBooks->fetch_assoc()): ?><tr><td><?= reportEscape($book['ten_sach']) ?></td><td><?= reportEscape($book['tac_gia']) ?></td><td><?= (int)$book['luot_dang_muon'] ?></td><td><?= (int)$book['so_ban_con'] ?> / <?= (int)$book['tong_so_ban'] ?></td></tr><?php endwhile; ?>
            </tbody></table></div></section>

            <section><h2>Danh sách độc giả đang mượn</h2><div class="book-table-wrap"><table class="book-management-table"><thead><tr><th>Mã độc giả</th><th>Mã thẻ</th><th>Họ tên</th><th>Đang mượn</th></tr></thead><tbody>
                <?php while ($reader = $activeReaders->fetch_assoc()): ?><tr><td><?= (int)$reader['ma_doc_gia'] ?></td><td><?= reportEscape($reader['ma_the']) ?></td><td><?= reportEscape($reader['ho_ten']) ?></td><td><?= (int)$reader['dang_muon'] ?></td></tr><?php endwhile; ?>
            </tbody></table></div></section>
        </div>
    </section>
</main>
</body>
</html>
