<?php
require_once __DIR__ . '/../../auth.php';
require_tvsdocgia_access();
require_once __DIR__ . '/../db_connect.php';
require_once __DIR__ . '/../../partials/book_helpers.php';
ensureBookGenreColumn($conn);
$result = mysqli_query($conn, "SELECT ma_the_loai, ten_the_loai FROM the_loai ORDER BY ma_the_loai DESC");
?>
<!DOCTYPE html>
<html lang="vi">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title>Thể loại sách</title>
    <link href="https://cdn.jsdelivr.net/npm/bootstrap@5.3.0/dist/css/bootstrap.min.css" rel="stylesheet">
    <link rel="stylesheet" href="/tvs/assests/css/pages/docgia-the-loai-index.css">
</head>
<body class="bg-light">
    <?php include "partials/navbar.php"; ?>
<div class="container mt-5">
    <div class="card shadow-sm">
        <div class="card-header bg-primary text-white d-flex justify-content-between align-items-center">
            <h4 class="mb-0">Thể loại sách</h4>
            <div>
                <a href="../index.php" class="btn btn-outline-light btn-sm ms-2">Quản lý Sách →</a>
            </div>
        </div>
        <div class="card-body">
            <table class="table table-hover table-bordered align-middle">
                <thead class="table-dark">
                    <tr>
                        <th width="80">Mã thể loại</th>
                        <th>Tên thể loại</th>
                    </tr>
                </thead>
                <tbody>
                    <?php while ($row = mysqli_fetch_assoc($result)): ?>
                    <tr>
                        <td><span class="badge bg-secondary">#<?= (int)$row['ma_the_loai'] ?></span></td>
                        <td>
                            <a class="fw-bold text-primary text-decoration-none"
                               href="sach.php?id=<?= (int)$row['ma_the_loai'] ?>">
                                <?= htmlspecialchars($row['ten_the_loai'], ENT_QUOTES, 'UTF-8') ?>
                            </a>
                        </td>
                    </tr>
                    <?php endwhile; ?>
                    <?php if (mysqli_num_rows($result) === 0): ?>
                    <tr><td colspan="2" class="text-center text-muted">Chưa có thể loại sách.</td></tr>
                    <?php endif; ?>
                </tbody>
            </table>
        </div>
    </div>
</div>
</body>
</html>
