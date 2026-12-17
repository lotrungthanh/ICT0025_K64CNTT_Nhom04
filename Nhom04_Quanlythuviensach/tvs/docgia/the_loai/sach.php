<?php
require_once __DIR__ . '/../../auth.php';
require_tvsdocgia_access();

$isAdmin = ($_SESSION['user']['vai_tro'] ?? '') === 'quan_tri';
$csrfToken = '';
if (!$isAdmin) {
    $csrfToken = $_SESSION['csrf_token'] ?? bin2hex(random_bytes(32));
    $_SESSION['csrf_token'] = $csrfToken;
}
$borrowNotice = $_SESSION['borrow_message'] ?? null;
unset($_SESSION['borrow_message']);

require_once __DIR__ . '/../db_connect.php';
require_once __DIR__ . '/../../partials/book_helpers.php';
ensureBookGenreColumn($conn);

$accountId = (int)($_SESSION['user']['ma_nguoi_dung'] ?? 0);
$readerStmt = $conn->prepare(
    'SELECT d.ma_the, d.ho_ten, d.so_dien_thoai, d.dia_chi,
            d.trang_thai, d.ngay_het_han
     FROM nguoi_dung_doc_gia m
     JOIN doc_gia d ON d.ma_doc_gia = m.ma_doc_gia
     WHERE m.ma_nguoi_dung = ?
     LIMIT 1'
);
$readerStmt->bind_param('i', $accountId);
$readerStmt->execute();
$readerProfile = $readerStmt->get_result()->fetch_assoc() ?: [];
$canBorrow = !$isAdmin
    && !empty($readerProfile['ma_the'])
    && ($readerProfile['trang_thai'] ?? '') === 'hoat_dong'
    && ($readerProfile['ngay_het_han'] ?? '') >= date('Y-m-d');

$genreId = filter_input(INPUT_GET, 'id', FILTER_VALIDATE_INT);
if (!$genreId || $genreId < 1) {
    header('Location: index.php');
    exit;
}

$genreStmt = $conn->prepare('SELECT ten_the_loai FROM the_loai WHERE ma_the_loai = ?');
$genreStmt->bind_param('i', $genreId);
$genreStmt->execute();
$genre = $genreStmt->get_result()->fetch_assoc();

if (!$genre) {
    http_response_code(404);
    $books = null;
} else {
    $bookStmt = $conn->prepare(
        'SELECT ma_sach, ten_sach, tac_gia, nam_xuat_ban
         FROM sach
         WHERE ma_the_loai = ?
         ORDER BY ten_sach ASC'
    );
    $bookStmt->bind_param('i', $genreId);
    $bookStmt->execute();
    $books = $bookStmt->get_result();
}
?>
<!DOCTYPE html>
<html lang="vi">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title>Sách theo thể loại | Thư viện</title>
    <link href="https://cdn.jsdelivr.net/npm/bootstrap@5.3.0/dist/css/bootstrap.min.css" rel="stylesheet">
    <link rel="stylesheet" href="/tvs/assests/css/pages/docgia-the-loai-sach.css">
</head>
<body class="bg-light">
    <?php include "partials/navbar.php"; ?>
    <main class="container mt-4">
        <div class="d-flex justify-content-between align-items-center mb-3">
            <div>
                <a href="index.php" class="text-decoration-none">&larr; Danh sách thể loại</a>
                <?php if ($genre): ?>
                    <h1 class="h3 mt-2 mb-0"><?= htmlspecialchars($genre['ten_the_loai'], ENT_QUOTES, 'UTF-8') ?></h1>
                <?php endif; ?>
            </div>
            <a href="../index.php" class="btn btn-outline-secondary">Trang chủ</a>
        </div>

        <?php if (is_array($borrowNotice) && !empty($borrowNotice['text'])): ?>
            <?php $noticeType = in_array($borrowNotice['type'] ?? '', ['success', 'danger'], true) ? $borrowNotice['type'] : 'info'; ?>
            <div class="alert alert-<?= htmlspecialchars($noticeType, ENT_QUOTES, 'UTF-8') ?>" role="alert">
                <?= htmlspecialchars($borrowNotice['text'], ENT_QUOTES, 'UTF-8') ?>
            </div>
        <?php endif; ?>
        <?php if (!$isAdmin && !$canBorrow): ?>
            <div class="alert alert-warning" role="alert">
                Tài khoản chưa có thẻ thư viện đang hoạt động. Vui lòng liên hệ thủ thư để liên kết hoặc kiểm tra thẻ.
            </div>
        <?php endif; ?>

        <?php if (!$genre): ?>
            <div class="alert alert-warning">Không tìm thấy thể loại này.</div>
        <?php elseif ($books->num_rows > 0): ?>
            <div class="table-responsive card shadow-sm">
                <table class="table table-hover table-bordered align-middle mb-0">
                    <thead class="table-dark">
                        <tr>
                            <th class="text-center">Mã sách</th>
                            <th>Tên sách</th>
                            <th>Tác giả</th>
                            <th class="text-center">Năm xuất bản</th>
                            <th class="text-center">Thao tác</th>
                        </tr>
                    </thead>
                    <tbody>
                        <?php while ($book = $books->fetch_assoc()): ?>
                            <tr>
                                <td class="text-center"><?= (int)$book['ma_sach'] ?></td>
                                <td><?= htmlspecialchars($book['ten_sach'], ENT_QUOTES, 'UTF-8') ?></td>
                                <td><?= htmlspecialchars($book['tac_gia'], ENT_QUOTES, 'UTF-8') ?></td>
                                <td class="text-center"><?= $book['nam_xuat_ban'] === null ? '—' : (int)$book['nam_xuat_ban'] ?></td>
                                <td class="text-center">
                                    <?php if ($canBorrow): ?>
                                        <button
                                            type="button"
                                            class="btn btn-sm btn-success"
                                            data-bs-toggle="modal"
                                            data-bs-target="#borrowModal"
                                            data-book-id="<?= (int)$book['ma_sach'] ?>"
                                            data-book-title="<?= htmlspecialchars($book['ten_sach'], ENT_QUOTES, 'UTF-8') ?>"
                                        >Mượn sách</button>
                                    <?php else: ?>
                                        <button type="button" class="btn btn-sm btn-secondary" disabled><?= $isAdmin ? 'Xem thử' : 'Cần thẻ' ?></button>
                                    <?php endif; ?>
                                </td>
                            </tr>
                        <?php endwhile; ?>
                    </tbody>
                </table>
            </div>
        <?php else: ?>
            <p class="text-secondary">Chưa có sách nào thuộc thể loại này.</p>
        <?php endif; ?>
    </main>
    <?php if ($genre && $canBorrow): ?>
        <div class="modal fade" id="borrowModal" tabindex="-1" aria-labelledby="borrowModalTitle" aria-hidden="true">
            <div class="modal-dialog">
                <div class="modal-content">
                    <form method="post" action="../borrow.php">
                        <div class="modal-header">
                            <h2 class="modal-title fs-5" id="borrowModalTitle">Thông tin mượn sách</h2>
                            <button type="button" class="btn-close" data-bs-dismiss="modal" aria-label="Đóng"></button>
                        </div>
                        <div class="modal-body">
                            <p class="text-secondary">Sách: <strong id="borrowBookTitle"></strong></p>
                            <p class="text-secondary">Mã thẻ chỉ xem; vui lòng nhập số điện thoại và địa chỉ để gửi yêu cầu.</p>
                            <input type="hidden" name="csrf_token" value="<?= htmlspecialchars($csrfToken, ENT_QUOTES, 'UTF-8') ?>">
                            <input type="hidden" name="ma_sach" id="borrowBookId">
                            <input type="hidden" name="return_genre_id" value="<?= (int)$genreId ?>">
                            <div class="mb-3">
                                <label class="form-label" for="borrowName">Họ tên</label>
                                <input class="form-control" id="borrowName" value="<?= htmlspecialchars($readerProfile['ho_ten'] ?? '', ENT_QUOTES, 'UTF-8') ?>" readonly>
                            </div>
                            <div class="mb-3">
                                <label class="form-label" for="borrowCard">Mã thẻ thư viện</label>
                                <input class="form-control" id="borrowCard" value="<?= htmlspecialchars($readerProfile['ma_the'] ?? '', ENT_QUOTES, 'UTF-8') ?>" readonly>
                            </div>
                            <div class="mb-3">
                                <label class="form-label" for="borrowPhone">Số điện thoại</label>
                                <input class="form-control" id="borrowPhone" name="so_dien_thoai" type="tel" value="<?= htmlspecialchars($readerProfile['so_dien_thoai'] ?? '', ENT_QUOTES, 'UTF-8') ?>" maxlength="20" required>
                            </div>
                            <div class="mb-3">
                                <label class="form-label" for="borrowAddress">Địa chỉ</label>
                                <input class="form-control" id="borrowAddress" name="dia_chi" value="<?= htmlspecialchars($readerProfile['dia_chi'] ?? '', ENT_QUOTES, 'UTF-8') ?>" maxlength="255" required>
                            </div>
                        </div>
                        <div class="modal-footer">
                            <button type="button" class="btn btn-outline-secondary" data-bs-dismiss="modal">Hủy</button>
                            <button type="submit" class="btn btn-success">Gửi yêu cầu và xem phiếu</button>
                        </div>
                    </form>
                </div>
            </div>
        </div>
    <?php endif; ?>
    <script>
        const borrowModal = document.getElementById("borrowModal");
        if (borrowModal) {
            borrowModal.addEventListener("show.bs.modal", function (event) {
                const button = event.relatedTarget;
                document.getElementById("borrowBookId").value = button.getAttribute("data-book-id");
                document.getElementById("borrowBookTitle").textContent = button.getAttribute("data-book-title");
            });
        }
    </script>
    <script src="https://cdn.jsdelivr.net/npm/bootstrap@5.3.0/dist/js/bootstrap.bundle.min.js"></script>
</body>
</html>

