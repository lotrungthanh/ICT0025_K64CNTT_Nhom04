<?php
require_once __DIR__ . '/auth.php';
require_thuthu_access();
require_once __DIR__ . '/../db_connect.php';
require_once __DIR__ . '/../partials/book_helpers.php';
ensureBookGenreColumn($conn);

function bookRedirect(string $query = ''): void
{
    header('Location: /tvs/thuthu/sach.php' . ($query !== '' ? '?' . $query : ''));
    exit;
}

function uploadBookCover(mysqli $conn, ?int $bookId = null): ?string
{
    if (!isset($_FILES['anh_bia']) || ($_FILES['anh_bia']['error'] ?? UPLOAD_ERR_NO_FILE) === UPLOAD_ERR_NO_FILE) {
        return null;
    }

    if ($_FILES['anh_bia']['error'] !== UPLOAD_ERR_OK) {
        return null;
    }

    $file = $_FILES['anh_bia'];
    if ($file['size'] > 5 * 1024 * 1024) {
        return null;
    }

    $allowed = [
        'image/jpeg' => 'jpg',
        'image/png' => 'png',
        'image/webp' => 'webp',
        'image/gif' => 'gif'
    ];
    $finfo = new finfo(FILEINFO_MIME_TYPE);
    $mime = $finfo->file($file['tmp_name']);
    if (!isset($allowed[$mime])) {
        return null;
    }

    $extension = $allowed[$mime];
    $uploadDir = __DIR__ . '/../images/covers';
    if (!is_dir($uploadDir)) {
        mkdir($uploadDir, 0755, true);
    }

    $prefix = $bookId ? 'sach-' . $bookId . '-' : 'sach-' . bin2hex(random_bytes(5));
    $fileName = $prefix . '-' . time() . '.' . $extension;
    if (!move_uploaded_file($file['tmp_name'], $uploadDir . '/' . $fileName)) {
        return null;
    }

    return '/tvs/images/covers/' . $fileName;
}

if ($_SERVER['REQUEST_METHOD'] === 'POST') {
    if (!verify_csrf_token($_POST['csrf_token'] ?? null)) {
        http_response_code(400);
        exit('Yêu cầu không hợp lệ. Hãy tải lại trang và thử lại.');
    }
    $action = $_POST['action'] ?? '';
    $id = filter_var($_POST['id'] ?? null, FILTER_VALIDATE_INT);
    if ($action === 'delete') {
        if (!$id || $id < 1) bookRedirect('error=invalid');
        $check = $conn->prepare("SELECT ma_sach FROM chi_tiet_muon WHERE ma_sach=? AND trang_thai='dang_muon' LIMIT 1");
        $check->bind_param('i', $id);
        $check->execute();
        $check->store_result();
        if ($check->num_rows > 0) bookRedirect('error=book_in_use');
        $delete = $conn->prepare('DELETE FROM sach WHERE ma_sach=?');
        $delete->bind_param('i', $id);
        $delete->execute();
        bookRedirect('success=deleted');
    }

    $name = trim($_POST['ten_sach'] ?? '');
    $author = trim($_POST['tac_gia'] ?? '');
    $yearRaw = trim($_POST['nam_xuat_ban'] ?? '');
    $year = $yearRaw === '' ? null : filter_var($yearRaw, FILTER_VALIDATE_INT);
    $genreRaw = trim($_POST['ma_the_loai'] ?? '');
    $genre = $genreRaw === '' ? null : filter_var($genreRaw, FILTER_VALIDATE_INT);
    $total = filter_var($_POST['tong_so_ban'] ?? null, FILTER_VALIDATE_INT);
    $available = $action === 'update' ? filter_var($_POST['so_ban_con'] ?? null, FILTER_VALIDATE_INT) : $total;
    $content = trim((string)($_POST['noi_dung'] ?? ''));
    if (!in_array($action, ['create', 'update'], true) || ($action === 'update' && (!$id || $id < 1)) || $name === '' || mb_strlen($name) > 255 || $author === '' || mb_strlen($author) > 100 || !$total || $total < 1 || $available === false || $available < 0 || $available > $total || ($yearRaw !== '' && ($year === false || $year < 1901 || $year > (int)date('Y') + 1)) || ($genreRaw !== '' && (!$genre || $genre < 1))) {
        bookRedirect('error=invalid');
    }
    if ($genre !== null) {
        $genreCheck = $conn->prepare('SELECT ma_the_loai FROM the_loai WHERE ma_the_loai=?');
        $genreCheck->bind_param('i', $genre);
        $genreCheck->execute();
        $genreCheck->store_result();
        if ($genreCheck->num_rows === 0) bookRedirect('error=invalid');
    }
    if ($action === 'create') {
        $cover = uploadBookCover($conn);
        $stmt = $conn->prepare('INSERT INTO sach (ten_sach,tac_gia,nam_xuat_ban,ma_the_loai,tong_so_ban,so_ban_con,anh_bia,noi_dung) VALUES (?,?,?,?,?,?,?,?)');
        $stmt->bind_param('ssiiiiss', $name, $author, $year, $genre, $total, $available, $cover, $content);
        $stmt->execute();
        bookRedirect('success=created');
    }
    $cover = uploadBookCover($conn, $id);
    if ($cover !== null) {
        $stmt = $conn->prepare('UPDATE sach SET ten_sach=?,tac_gia=?,nam_xuat_ban=?,ma_the_loai=?,tong_so_ban=?,so_ban_con=?,anh_bia=?,noi_dung=? WHERE ma_sach=?');
        $stmt->bind_param('ssiiiissi', $name, $author, $year, $genre, $total, $available, $cover, $content, $id);
    } else {
        $stmt = $conn->prepare('UPDATE sach SET ten_sach=?,tac_gia=?,nam_xuat_ban=?,ma_the_loai=?,tong_so_ban=?,so_ban_con=?,noi_dung=? WHERE ma_sach=?');
        $stmt->bind_param('ssiiiisi', $name, $author, $year, $genre, $total, $available, $content, $id);
    }
    $stmt->execute();
    bookRedirect('success=updated');
}

$editId = filter_input(INPUT_GET, 'edit', FILTER_VALIDATE_INT);
$editing = null;
if ($editId) {
    $stmt = $conn->prepare('SELECT ma_sach,ten_sach,tac_gia,nam_xuat_ban,ma_the_loai,tong_so_ban,so_ban_con,anh_bia,noi_dung FROM sach WHERE ma_sach=?');
    $stmt->bind_param('i', $editId);
    $stmt->execute();
    $editing = $stmt->get_result()->fetch_assoc();
}
$genres = $conn->query('SELECT ma_the_loai,ten_the_loai FROM the_loai ORDER BY ten_the_loai');
$books = $conn->query('SELECT s.ma_sach,s.ten_sach,s.tac_gia,s.nam_xuat_ban,s.tong_so_ban,s.so_ban_con,s.anh_bia,t.ten_the_loai FROM sach s LEFT JOIN the_loai t ON t.ma_the_loai=s.ma_the_loai ORDER BY s.ma_sach DESC');
$csrf = csrf_token();
function h($value): string
{
    return htmlspecialchars((string)$value, ENT_QUOTES, 'UTF-8');
}
?>
<!doctype html>
<html lang="vi">

<head>
    <?php include __DIR__ . '/../partials/head.php'; ?>
    <title>Quản lý sách | TVS</title>
    <link rel="stylesheet" href="/tvs/assests/css/pages/thuthu-index.css?v=<?= filemtime(__DIR__ . '/../assests/css/pages/thuthu-index.css') ?>">
</head>

<body class="librarian-home">
    <main class="librarian-shell librarian-books-page">
        <header class="librarian-topbar">
            <a class="librarian-brand" href="/tvs/thuthu/index.php"><span class="brand-mark">TVS</span><span>THƯ
                    VIỆN</span></a>
            <div class="librarian-account"><a class="librarian-logout" href="/tvs/thuthu/index.php">Trang thủ thư</a><a
                    class="librarian-logout" href="/tvs/logout.php">Đăng xuất</a></div>
        </header>
        <section class="books-panel">
            <div class="books-heading">
                <div>
                    <p class="section-kicker">KHO SÁCH TVS</p>
                    <h1>Quản lý sách</h1>
                    <p>Thêm sách mới, cập nhật thông tin và theo dõi số lượng trong thư viện.</p>
                </div><a class="books-back" href="/tvs/thuthu/index.php">Quay lại </a>
            </div>
            <?php if (isset($_GET['success'])): ?>
                <p class="books-notice success" role="status">
                <?= ['created' => 'Đã thêm sách.', 'updated' => 'Đã lưu thay đổi.', 'deleted' => 'Đã xóa sách.'][$_GET['success']] ?? 'Đã hoàn tất.' ?>
            </p><?php endif; ?>
            <?php if (isset($_GET['error'])): ?><p class="books-notice error" role="alert">
                <?= $_GET['error'] === 'book_in_use' ? 'Không thể xóa sách đang được mượn.' : 'Thông tin chưa hợp lệ hoặc thể loại không tồn tại.' ?>
            </p><?php endif; ?>
            <form class="book-edit-form" method="post" action="/tvs/thuthu/sach.php" enctype="multipart/form-data">
                <input type="hidden" name="csrf_token" value="<?= h($csrf) ?>"><input type="hidden" name="action"
                    value="<?= $editing ? 'update' : 'create' ?>">
                <?php if ($editing): ?><input type="hidden" name="id"
                    value="<?= (int)$editing['ma_sach'] ?>"><?php endif; ?>
                <h2><?= $editing ? 'Sửa thông tin sách' : 'Thêm sách mới' ?></h2>
                <div class="book-form-grid">
                    <label>Tên sách<input name="ten_sach" maxlength="255" required
                            value="<?= h($editing['ten_sach'] ?? '') ?>"></label>
                    <label>Tác giả<input name="tac_gia" maxlength="100" required
                            value="<?= h($editing['tac_gia'] ?? '') ?>"></label>
                    <label>Năm xuất bản<input type="number" name="nam_xuat_ban" min="1901"
                            max="<?= (int)date('Y') + 1 ?>" value="<?= h($editing['nam_xuat_ban'] ?? '') ?>"></label>
                    <label>Thể loại<select name="ma_the_loai">
                            <option value="">Chưa phân loại</option><?php while ($genre = $genres->fetch_assoc()): ?>
                            <option value="<?= (int)$genre['ma_the_loai'] ?>"
                                <?= isset($editing['ma_the_loai']) && (int)$editing['ma_the_loai'] === (int)$genre['ma_the_loai'] ? 'selected' : '' ?>>
                                <?= h($genre['ten_the_loai']) ?></option><?php endwhile; ?>
                        </select></label>
                    <label>Tổng số bản<input type="number" name="tong_so_ban" min="1" required
                            value="<?= (int)($editing['tong_so_ban'] ?? 1) ?>"></label>
                    <?php if ($editing): ?><label>Số bản còn<input type="number" name="so_ban_con" min="0"
                            max="<?= (int)$editing['tong_so_ban'] ?>" required
                            value="<?= (int)$editing['so_ban_con'] ?>"></label><?php endif; ?>
                    <label>
                        Ảnh bìa
                        <input type="file" name="anh_bia" accept="image/jpeg,image/png,image/webp,image/gif">
                    </label>
                </div>
                <div class="book-form-actions"><button class="book-primary"
                        type="submit"><?= $editing ? 'Lưu thay đổi' : 'Thêm sách' ?></button><?php if ($editing): ?><a
                        class="book-secondary" href="/tvs/thuthu/sach.php">Hủy sửa</a><?php endif; ?></div>
            </form>
            <div class="book-list-heading">
                <h2>Danh sách sách</h2><span><?= $books->num_rows ?> đầu sách</span>
            </div>
            <div class="book-table-wrap">
                <table class="book-management-table">
                    <thead>
                        <tr>
                            <th>Mã</th>
                            <th>Ảnh bìa</th>
                            <th>Tên sách</th>
                            <th>Tác giả</th>
                            <th>Năm</th>
                            <th>Thể loại</th>
                            <th>Còn / tổng</th>
                            <th>Thao tác</th>
                        </tr>
                    </thead>
                    <tbody>
                        <?php while ($book = $books->fetch_assoc()): ?><tr>
                            <td><?= (int)$book['ma_sach'] ?></td>
                            <td><?php $coverUrl = trim((string)($book['anh_bia'] ?? '')); if ($coverUrl !== ''): ?><img
                                    src="<?= h($coverUrl) ?>" alt="" class="book-cover-thumb"><?php else: ?><span
                                    class="book-cover-empty">Không có</span><?php endif; ?></td>
                            <td><?= h($book['ten_sach']) ?></td>
                            <td><?= h($book['tac_gia']) ?></td>
                            <td><?= $book['nam_xuat_ban'] ? (int)$book['nam_xuat_ban'] : '—' ?></td>
                            <td><?= h($book['ten_the_loai'] ?? 'Chưa phân loại') ?></td>
                            <td><?= (int)$book['so_ban_con'] ?> / <?= (int)$book['tong_so_ban'] ?></td>
                            <td class="book-row-actions"><a
                                    href="/tvs/thuthu/sach.php?edit=<?= (int)$book['ma_sach'] ?>">Sửa</a>
                                <form method="post" action="/tvs/thuthu/sach.php"
                                    onsubmit="return confirm('Bạn có chắc muốn xóa sách này?')"><input type="hidden"
                                        name="csrf_token" value="<?= h($csrf) ?>"><input type="hidden" name="action"
                                        value="delete"><input type="hidden" name="id"
                                        value="<?= (int)$book['ma_sach'] ?>"><button type="submit">Xóa</button></form>
                            </td>
                        </tr><?php endwhile; ?>
                    </tbody>
                </table>
            </div>
        </section>
        <footer class="librarian-footer">TVS · Hệ thống quản lý thư viện</footer>
    </main>
</body>

</html>