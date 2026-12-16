<?php
require_once __DIR__ . '/../auth.php';
require_admin();
?>
<?php
require_once __DIR__ . '/../../db_connect.php';
$result = mysqli_query($conn, "SELECT ma_the_loai, ten_the_loai FROM the_loai ORDER BY ma_the_loai DESC");
?>
<!DOCTYPE html>
<html lang="vi">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title>Quản lý Thể loại</title>
    <link href="https://cdn.jsdelivr.net/npm/bootstrap@5.3.0/dist/css/bootstrap.min.css" rel="stylesheet">
    <link rel="stylesheet" href="/tvs/assests/css/pages/admin-the-loai-index.css">
</head>
<body class="bg-light">
    <?php if (isset($_GET['error'])): ?>
        <div class="container mt-3">
            <div class="alert alert-danger" role="alert">
                <?= $_GET['error'] === 'genre_in_use'
                    ? 'Không thể xóa thể loại đang được gán cho sách.'
                    : 'Không thể xóa thể loại lúc này.' ?>
            </div>
        </div>
    <?php endif; ?>
    <?php include "partials/navbar.php"; ?>
<div class="container mt-5">
    <div class="card shadow-sm">
        <div class="card-header bg-primary text-white d-flex justify-content-between align-items-center">
            <h4 class="mb-0">Quản lý Thể loại Sách</h4>
            <div>
                <a href="them.php" class="btn btn-light btn-sm fw-bold">+ Thêm thể loại</a>
                <a href="../books.php" class="btn btn-outline-light btn-sm ms-2">Quản lý Sách →</a>
            </div>
        </div>
        <div class="card-body">
            <table class="table table-hover table-bordered align-middle">
                <thead class="table-dark">
                    <tr>
                        <th width="80">Mã thể loại</th>
                        <th>Tên thể loại</th>
                        <th width="160" class="text-center">Hành động</th>
                    </tr>
                </thead>
                <tbody>
                    <?php while ($row = mysqli_fetch_assoc($result)): ?>
                    <tr>
                        <td><span class="badge bg-secondary">#<?= (int)$row['ma_the_loai'] ?></span></td>
                        <td class="fw-bold text-primary"><?= htmlspecialchars($row['ten_the_loai'], ENT_QUOTES, 'UTF-8') ?></td>
                        <td class="text-center">
                            <a href="sua.php?id=<?= (int)$row['ma_the_loai'] ?>" class="btn btn-warning btn-sm">Sửa</a>
                            <form action="xoa.php" method="post" class="d-inline" onsubmit="return confirm('Xóa thể loại này?')">
                                <input type="hidden" name="csrf_token" value="<?= htmlspecialchars(csrf_token(), ENT_QUOTES, 'UTF-8') ?>">
                                <input type="hidden" name="id" value="<?= (int)$row['ma_the_loai'] ?>">
                                <button type="submit" class="btn btn-danger btn-sm">Xóa</button>
                            </form>
                        </td>
                    </tr>
                    <?php endwhile; ?>
                </tbody>
            </table>
        </div>
    </div>
</div>
</body>
</html>
