<!DOCTYPE html>
<html lang="vi">
<head>
    <?php include "partials/head.php"; ?>
    <title>Quản lý sách | Thư viện</title>
</head>
<body>
    <div class="container">
        <?php include "partials/navbar.php"; ?>
        <?php
            include "db_connect.php";
            $result = $conn->query("SELECT ma_sach, ten_sach, tac_gia, nam_xuat_ban FROM sach ORDER BY ma_sach ASC");
        ?>
        <div class="d-flex justify-content-between align-items-center mt-3 mb-2">
            <h2 class="text-primary mb-0">Danh sách sách</h2>
            <a href="add.php" class="btn btn-success">Thêm sách</a>
        </div>
        <?php if ($result->num_rows > 0): ?>
            <div class="table-responsive">
                <table class="table table-bordered table-hover align-middle">
                    <thead><tr class="table-primary">
                        <th class="text-center">Mã sách</th><th>Tên sách</th><th>Tác giả</th>
                        <th class="text-center">Năm xuất bản</th><th class="text-center">Thao tác</th>
                    </tr></thead>
                    <tbody>
                    <?php while ($book = $result->fetch_assoc()): ?>
                        <tr>
                            <td class="text-center"><?php echo (int)$book["ma_sach"]; ?></td>
                            <td><?php echo htmlspecialchars($book["ten_sach"], ENT_QUOTES, "UTF-8"); ?></td>
                            <td><?php echo htmlspecialchars($book["tac_gia"], ENT_QUOTES, "UTF-8"); ?></td>
                            <td class="text-center"><?php echo $book["nam_xuat_ban"] === null ? "—" : (int)$book["nam_xuat_ban"]; ?></td>
                            <td class="text-center text-nowrap">
                                <a href="edit.php?id=<?php echo (int)$book["ma_sach"]; ?>" class="btn btn-sm btn-warning">Sửa</a>
                                <form action="delete.php" method="post" class="d-inline" onsubmit="return confirm('Bạn có chắc chắn muốn xóa sách này không?')">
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
