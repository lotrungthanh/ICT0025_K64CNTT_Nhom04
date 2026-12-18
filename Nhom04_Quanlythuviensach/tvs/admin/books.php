<?php
require_once __DIR__ . '/auth.php';
require_admin();
?>
<!DOCTYPE html>
<html lang="vi">
<head>
    <?php include "partials/head.php"; ?>
    <title>Quản lý sách | Thư viện</title>
    <link rel="stylesheet" href="/tvs/assests/css/pages/admin-index.css">
</head>
<body>
    <div class="container">
        <?php include "partials/navbar.php"; ?>
        <?php if (isset($_GET['error'])): ?>
            <div class="alert alert-danger mt-3" role="alert">
                <?= $_GET['error'] === 'book_in_use'
                    ? 'Không thể xóa sách đang có bản được mượn.'
                    : 'Không thể xóa sách lúc này.' ?>
            </div>
        <?php endif; ?>
        <?php
            require_once __DIR__ . '/../db_connect.php';
            require_once __DIR__ . '/../partials/book_helpers.php';
            ensureBookGenreColumn($conn);
              $keyword = trim((string)($_GET['keyword'] ?? ''));
              $genreFilter = filter_input(INPUT_GET, 'genre', FILTER_VALIDATE_INT);
              $genreValue = ($genreFilter && $genreFilter > 0) ? $genreFilter : 0;
              $stmt = $conn->prepare(
                "SELECT s.ma_sach, s.ten_sach, s.tac_gia, s.nam_xuat_ban, s.tong_so_ban, s.so_ban_con, t.ten_the_loai
                 FROM sach s
                 LEFT JOIN the_loai t ON t.ma_the_loai = s.ma_the_loai
                  WHERE (? = '' OR s.ten_sach LIKE ? OR s.tac_gia LIKE ?)
                    AND (? = 0 OR s.ma_the_loai = ?)
                 ORDER BY s.ma_sach ASC"
            );
              $like = '%' . $keyword . '%';
              $stmt->bind_param('sssii', $keyword, $like, $like, $genreValue, $genreValue);
              $stmt->execute();
              $result = $stmt->get_result();
              $genreOptions = $conn->query("SELECT ma_the_loai, ten_the_loai FROM the_loai ORDER BY ten_the_loai");
        ?>
        <div class="d-flex justify-content-between align-items-center mt-3 mb-2">
            <h2 class="text-primary mb-0">Danh sách sách</h2>
            <a href="add.php" class="btn btn-success">Thêm sách</a>
        </div>
        <?php if (isset($_GET['imported']) || isset($_GET['import_errors'])): ?>
            <div class="alert alert-info" role="status">
                Đã nhập <?= (int)($_GET['imported'] ?? 0) ?> dòng.
                <?php if (isset($_GET['import_errors'])): ?>Có <?= (int)$_GET['import_errors'] ?> dòng lỗi. <a class="alert-link" href="csv.php?action=results">Xem chi tiết</a><?php endif; ?>
            </div>
        <?php endif; ?>
        <form method="get" class="row g-2 mb-3" role="search">
            <div class="col-md-5">
                <label class="form-label" for="keyword">Tìm sách hoặc tác giả</label>
                <input class="form-control" id="keyword" name="keyword" value="<?= htmlspecialchars($keyword, ENT_QUOTES, 'UTF-8') ?>" maxlength="100">
            </div>
            <div class="col-md-4">
                <label class="form-label" for="genre">Lọc theo thể loại</label>
                <select class="form-select" id="genre" name="genre">
                    <option value="">Tất cả thể loại</option>
                    <?php while ($genreOption = $genreOptions->fetch_assoc()): ?>
                        <option value="<?= (int)$genreOption['ma_the_loai'] ?>" <?= $genreValue === (int)$genreOption['ma_the_loai'] ? 'selected' : '' ?>><?= htmlspecialchars($genreOption['ten_the_loai'], ENT_QUOTES, 'UTF-8') ?></option>
                    <?php endwhile; ?>
                </select>
            </div>
            <div class="col-auto align-self-end">
                <button type="submit" class="btn btn-primary">Tìm / lọc</button>
                <a href="books.php" class="btn btn-outline-secondary">Xóa lọc</a>
            </div>
        </form>
        <section class="card mb-3" aria-labelledby="csv-title">
            <div class="card-body">
                <h3 id="csv-title" class="h5">Nhập / xuất danh sách sách (CSV UTF-8)</h3>
                <p class="mb-2"><a href="csv.php?action=template">Tải tệp CSV mẫu</a> · <a href="csv.php?action=export">Xuất toàn bộ sách</a></p>
                <p class="small text-secondary">Mẫu 5 cột chỉ thêm sách mới. Tệp xuất 7 cột có thể nhập lại để cập nhật năm, thể loại và tồn kho cho sách cùng mã, tên, tác giả; số bản đang mượn phải khớp phiếu mượn. Nhập CSV không xóa sách vắng mặt.</p>
                <form action="csv.php" method="post" enctype="multipart/form-data" class="row g-2 align-items-end">
                    <input type="hidden" name="csrf_token" value="<?= htmlspecialchars(csrf_token(), ENT_QUOTES, 'UTF-8') ?>">
                    <div class="col-md-7">
                        <label for="csv_file" class="form-label">Tệp CSV UTF-8 (tối đa 2 MB, 1.000 dòng)</label>
                        <input type="file" id="csv_file" name="csv_file" class="form-control" accept=".csv,text/csv" required>
                    </div>
                    <div class="col-auto"><button type="submit" class="btn btn-outline-primary">Nhập CSV</button></div>
                </form>
            </div>
        </section>
        <?php if ($result->num_rows > 0): ?>
            <div class="table-responsive">
                <table class="table table-bordered table-hover align-middle">
                    <thead><tr class="table-primary">
                        <th class="text-center">Mã sách</th><th>Tên sách</th><th>Tác giả</th>
                        <th class="text-center">Năm xuất bản</th><th>Thể loại</th><th class="text-center">Tồn kho</th><th class="text-center">Thao tác</th>
                    </tr></thead>
                    <tbody>
                    <?php while ($book = $result->fetch_assoc()): ?>
                        <tr>
                            <td class="text-center"><?php echo (int)$book["ma_sach"]; ?></td>
                            <td><?php echo htmlspecialchars($book["ten_sach"], ENT_QUOTES, "UTF-8"); ?></td>
                            <td><?php echo htmlspecialchars($book["tac_gia"], ENT_QUOTES, "UTF-8"); ?></td>
                            <td class="text-center"><?php echo $book["nam_xuat_ban"] === null ? "—" : (int)$book["nam_xuat_ban"]; ?></td>
                            <td><?php echo htmlspecialchars($book["ten_the_loai"] ?? "Chưa phân loại", ENT_QUOTES, "UTF-8"); ?></td>
                            <td class="text-center"><?= (int)$book['so_ban_con'] ?> / <?= (int)$book['tong_so_ban'] ?></td>
                            <td class="text-center text-nowrap">
                                <a href="edit.php?id=<?php echo (int)$book["ma_sach"]; ?>" class="btn btn-sm btn-warning">Sửa</a>
                                <form action="delete.php" method="post" class="d-inline" onsubmit="return confirm('Bạn có chắc chắn muốn xóa sách này không?')">
                                    <input type="hidden" name="csrf_token" value="<?= htmlspecialchars(csrf_token(), ENT_QUOTES, 'UTF-8') ?>">
                                    <input type="hidden" name="id" value="<?php echo (int)$book["ma_sach"]; ?>">
                                    <button type="submit" class="btn btn-sm btn-danger">Xóa</button>
                                </form>
                            </td>
                        </tr>
                    <?php endwhile; ?>
                    </tbody>
                </table>
            </div>
        <?php else: ?>
            <p class="text-secondary">Chưa có sách nào trong thư viện.</p>
        <?php endif; ?>
        <?php include "partials/footer.php"; ?>
        
    </div>
    <script src="https://cdn.jsdelivr.net/npm/bootstrap@5.3.8/dist/js/bootstrap.bundle.min.js" integrity="sha384-FKyoEForCGlyvwx9Hj09JcYn3nv7wiPVlz7YYwJrWVcXK/BmnVDxM+D2scQbITxI" crossorigin="anonymous"></script>
</body>
</html>

