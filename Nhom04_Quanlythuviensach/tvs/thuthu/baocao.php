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

$export = (string)($_GET['export'] ?? '');
if ($export === 'summary') {
    csv_send_rows('thong_ke_thu_vien.csv', ['chi_tieu', 'gia_tri'], [
        ['Tổng số sách', $totalBooks],
        ['Sách còn', $availableBooks],
        ['Độc giả đang mượn', $borrowingReaders],
        ['Bản đang được mượn', $borrowedCopies],
    ]);
}
if ($export === 'books') {
    $result = $conn->query(
        'SELECT s.ma_sach, s.ten_sach, s.tac_gia, s.nam_xuat_ban, t.ten_the_loai, s.tong_so_ban, s.so_ban_con
         FROM sach s LEFT JOIN the_loai t ON t.ma_the_loai = s.ma_the_loai ORDER BY s.ma_sach ASC'
    );
    $rows = csv_rows_from_result($result, static fn(array $book): array => [
        $book['ma_sach'], $book['ten_sach'], $book['tac_gia'], $book['nam_xuat_ban'],
        $book['ten_the_loai'], $book['tong_so_ban'], $book['so_ban_con'],
    ]);
    csv_send_rows(
        'danh_sach_sach.csv',
        ['ma_sach', 'ten_sach', 'tac_gia', 'nam_xuat_ban', 'the_loai', 'tong_so_ban', 'so_ban_con'],
        $rows
    );
}
if ($export === 'top_books') {
    $result = $conn->query(
        "SELECT s.ma_sach, s.ten_sach, s.tac_gia, COUNT(c.ma_sach) AS luot_dang_muon
         FROM sach s LEFT JOIN chi_tiet_muon c ON c.ma_sach=s.ma_sach AND c.trang_thai='dang_muon'
         GROUP BY s.ma_sach, s.ten_sach, s.tac_gia ORDER BY luot_dang_muon DESC, s.ten_sach ASC LIMIT 10"
    );
    $rows = csv_rows_from_result($result, static fn(array $book): array => [
        $book['ma_sach'], $book['ten_sach'], $book['tac_gia'], $book['luot_dang_muon'],
    ]);
    csv_send_rows('sach_dang_muon_nhieu.csv', ['ma_sach', 'ten_sach', 'tac_gia', 'luot_dang_muon'], $rows);
}
if ($export === 'readers') {
    $result = $conn->query(
        "SELECT d.ma_doc_gia, d.ma_the, d.ho_ten, COUNT(c.ma_sach) AS dang_muon
         FROM doc_gia d JOIN phieu_muon p ON p.ma_doc_gia=d.ma_doc_gia
         JOIN chi_tiet_muon c ON c.ma_phieu_muon=p.ma_phieu_muon AND c.trang_thai='dang_muon'
         GROUP BY d.ma_doc_gia, d.ma_the, d.ho_ten ORDER BY dang_muon DESC, d.ho_ten ASC"
    );
    $rows = csv_rows_from_result($result, static fn(array $reader): array => [
        $reader['ma_doc_gia'], $reader['ma_the'], $reader['ho_ten'], $reader['dang_muon'],
    ]);
    csv_send_rows('doc_gia_dang_muon.csv', ['ma_doc_gia', 'ma_the', 'ho_ten', 'dang_muon'], $rows);
}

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

        <div class="report-stats">
            <article><span>Tổng số sách</span><strong><?= $totalBooks ?></strong><small>toàn bộ bản trong kho</small></article>
            <article><span>Sách còn</span><strong><?= $availableBooks ?></strong><small>đang có thể cho mượn</small></article>
            <article><span>Độc giả đang mượn</span><strong><?= $borrowingReaders ?></strong><small>người đang giữ sách</small></article>
            <article><span>Bản đang được mượn</span><strong><?= $borrowedCopies ?></strong><small>cuốn/bản đang lưu hành</small></article>
        </div>

        <section class="report-csv" aria-labelledby="csvTitle">
            <div>
                <h2 id="csvTitle">Nhập / xuất CSV</h2>
                <p>Tải báo cáo hoặc nhập CSV UTF-8. Mẫu 5 cột chỉ thêm sách mới; tệp xuất 7 cột có thể nhập lại để cập nhật tồn kho cho sách cùng mã, tên, tác giả. Số bản đang mượn phải khớp phiếu mượn; tệp nhập không xóa sách vắng mặt.</p>
                <nav class="report-csv-links" aria-label="Tải báo cáo CSV">
                    <a href="?export=summary">Xuất thống kê tổng quan</a>
                    <a href="?export=books">Xuất danh sách sách</a>
                    <a href="?export=top_books">Xuất sách đang mượn nhiều</a>
                    <a href="?export=readers">Xuất độc giả đang mượn</a>
                    <a href="/tvs/admin/csv.php?action=template">Tải CSV mẫu nhập sách</a>
                </nav>
            </div>
            <form action="/tvs/admin/csv.php" method="post" enctype="multipart/form-data" class="report-csv-form">
                <input type="hidden" name="csrf_token" value="<?= htmlspecialchars(csrf_token(), ENT_QUOTES, 'UTF-8') ?>">
                <label for="csv_file">Chọn tệp CSV (tối đa 2 MB, 1.000 dòng)</label>
                <div><input type="file" id="csv_file" name="csv_file" accept=".csv,text/csv" required>
                    <button type="submit">Nhập danh sách sách</button></div>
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
