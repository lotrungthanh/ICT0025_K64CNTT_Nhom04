<?php
require_once __DIR__ . '/auth.php';
require_admin();
require_once __DIR__ . '/../db_connect.php';
require_once __DIR__ . '/../partials/book_helpers.php';
ensureBookGenreColumn($conn);
$genres = $conn->query("SELECT ma_the_loai, ten_the_loai FROM the_loai ORDER BY ten_the_loai");
?>
<!DOCTYPE html>
<html lang="vi">
<head>
    <?php include "partials/head.php"; ?>
    <title>Thêm sách | Thư viện</title>
    <link rel="stylesheet" href="/tvs/assests/css/pages/admin-add.css">
</head>
<body>
    <div class="container">
        <?php include "partials/navbar.php"; ?>
        <h2 class="mt-3">Thêm sách mới</h2>
        <form action="insert.php" method="post">
            <input type="hidden" name="csrf_token" value="<?= htmlspecialchars(csrf_token(), ENT_QUOTES, 'UTF-8') ?>">
            <div class="mb-3 mt-3">
                <label for="ten_sach" class="form-label">Tên sách <span class="text-danger">*</span></label>
                <input type="text" class="form-control" id="ten_sach" name="ten_sach" maxlength="255" required>
            </div>
            <div class="mb-3">
                <label for="tac_gia" class="form-label">Tác giả <span class="text-danger">*</span></label>
                <input type="text" class="form-control" id="tac_gia" name="tac_gia" maxlength="100" required>
            </div>
            <div class="mb-3">
                <label for="nam_xuat_ban" class="form-label">Năm xuất bản</label>
                <input type="number" class="form-control" id="nam_xuat_ban" name="nam_xuat_ban" min="1901" max="<?php echo (int)date("Y") + 1; ?>">
            </div>
            <div class="mb-3">
                <label for="tong_so_ban" class="form-label">Tổng số bản</label>
                <input type="number" class="form-control" id="tong_so_ban" name="tong_so_ban" min="1" value="1" required>
            </div>
            <div class="mb-3">
                <label for="ma_the_loai" class="form-label">Thể loại</label>
                <select class="form-select" id="ma_the_loai" name="ma_the_loai">
                    <option value="">Chưa phân loại</option>
                    <?php while ($genre = $genres->fetch_assoc()): ?>
                        <option value="<?= (int)$genre['ma_the_loai'] ?>"><?= htmlspecialchars($genre['ten_the_loai'], ENT_QUOTES, 'UTF-8') ?></option>
                    <?php endwhile; ?>
                </select>
            </div>
            <button type="submit" class="btn btn-success">Thêm sách</button>
            <a href="books.php" class="btn btn-secondary">Quay lại</a>
        </form>
        <?php include "partials/footer.php"; ?>
    </div>
    <script src="https://cdn.jsdelivr.net/npm/bootstrap@5.3.8/dist/js/bootstrap.bundle.min.js" integrity="sha384-FKyoEForCGlyvwx9Hj09JcYn3nv7wiPVlz7YYwJrWVcXK/BmnVDxM+D2scQbITxI" crossorigin="anonymous"></script>
</body>
</html>

