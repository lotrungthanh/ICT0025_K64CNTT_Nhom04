<!DOCTYPE html>
<html lang="vi">
<head>
    <?php include "partials/head.php"; ?>
    <title>Thêm sách | Thư viện</title>
</head>
<body>
    <div class="container">
        <?php include "partials/navbar.php"; ?>
        <h2 class="mt-3">Thêm sách mới</h2>
        <form action="insert.php" method="post">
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
            <button type="submit" class="btn btn-success">Thêm sách</button>
            <a href="index.php" class="btn btn-secondary">Quay lại</a>
        </form>
        <?php include "partials/footer.php"; ?>
    </div>
    <script src="https://cdn.jsdelivr.net/npm/bootstrap@5.3.8/dist/js/bootstrap.bundle.min.js" integrity="sha384-FKyoEForCGlyvwx9Hj09JcYn3nv7wiPVlz7YYwJrWVcXK/BmnVDxM+D2scQbITxI" crossorigin="anonymous"></script>
</body>
</html>
