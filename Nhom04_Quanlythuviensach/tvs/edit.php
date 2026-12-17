<?php
$id = filter_input(INPUT_GET, "id", FILTER_VALIDATE_INT);
if (!$id || $id < 1) { header("Location: index.php"); exit; }
include "db_connect.php";
$stmt = $conn->prepare("SELECT ma_sach, ten_sach, tac_gia, nam_xuat_ban FROM sach WHERE ma_sach = ?");
$stmt->bind_param("i", $id);
$stmt->execute();
$book = $stmt->get_result()->fetch_assoc();
if (!$book) { header("Location: index.php"); exit; }
?>
<!DOCTYPE html>
<html lang="vi">
<head>
    <?php include "partials/head.php"; ?>
    <title>Sửa sách | Thư viện</title>
</head>
<body>
    <div class="container">
        <?php include "partials/navbar.php"; ?>
        <h2 class="mt-3">Sửa thông tin sách</h2>
        <form action="update.php" method="post">
            <input type="hidden" name="id" value="<?php echo (int)$book["ma_sach"]; ?>">
            <div class="mb-3 mt-3">
                <label for="ten_sach" class="form-label">Tên sách <span class="text-danger">*</span></label>
                <input type="text" class="form-control" id="ten_sach" name="ten_sach" maxlength="255" value="<?php echo htmlspecialchars($book["ten_sach"], ENT_QUOTES, "UTF-8"); ?>" required>
            </div>
            <div class="mb-3">
                <label for="tac_gia" class="form-label">Tác giả <span class="text-danger">*</span></label>
                <input type="text" class="form-control" id="tac_gia" name="tac_gia" maxlength="100" value="<?php echo htmlspecialchars($book["tac_gia"], ENT_QUOTES, "UTF-8"); ?>" required>
            </div>
            <div class="mb-3">
                <label for="nam_xuat_ban" class="form-label">Năm xuất bản</label>
                <input type="number" class="form-control" id="nam_xuat_ban" name="nam_xuat_ban" min="1901" max="<?php echo (int)date("Y") + 1; ?>" value="<?php echo $book["nam_xuat_ban"] === null ? "" : (int)$book["nam_xuat_ban"]; ?>">
            </div>
            <button type="submit" class="btn btn-success">Lưu thay đổi</button>
            <a href="index.php" class="btn btn-secondary">Hủy</a>
        </form>
        <?php include "partials/footer.php"; ?>
    </div>
    <script src="https://cdn.jsdelivr.net/npm/bootstrap@5.3.8/dist/js/bootstrap.bundle.min.js" integrity="sha384-FKyoEForCGlyvwx9Hj09JcYn3nv7wiPVlz7YYwJrWVcXK/BmnVDxM+D2scQbITxI" crossorigin="anonymous"></script>
</body>
</html>
