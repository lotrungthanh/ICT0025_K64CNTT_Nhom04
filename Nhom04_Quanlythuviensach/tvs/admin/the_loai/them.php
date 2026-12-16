<?php
require_once __DIR__ . '/../auth.php';
require_admin();
?>
<?php
require_once __DIR__ . '/../../db_connect.php';
$error = '';
if ($_SERVER['REQUEST_METHOD'] == 'POST') {
    require_post_csrf();
    $ten = trim((string)($_POST['ten_the_loai'] ?? ''));
    if ($ten === '' || mb_strlen($ten) > 100) {
        $error = 'Tên thể loại không hợp lệ.';
    } else {
        $stmt = $conn->prepare("INSERT INTO the_loai (ten_the_loai) VALUES (?)");
        $stmt->bind_param('s', $ten);
        $stmt->execute();
        header("Location: index.php");
        exit;
    }
}
?>
<!DOCTYPE html>
<html lang="vi">
<head>
    <meta charset="UTF-8">
    <title>Thêm Thể loại</title>
    <link href="https://cdn.jsdelivr.net/npm/bootstrap@5.3.0/dist/css/bootstrap.min.css" rel="stylesheet">
    <link rel="stylesheet" href="/tvs/assests/css/pages/admin-the-loai-them.css">
</head>
<body class="bg-light">
<div class="container mt-5 form-container-narrow">
    <?php if (!empty($error)): ?>
        <div class="alert alert-danger"><?= htmlspecialchars($error, ENT_QUOTES, 'UTF-8') ?></div>
    <?php endif; ?>
    <div class="card shadow-sm">
        <div class="card-header bg-success text-white">
            <h5 class="mb-0">Thêm Thể loại mới</h5>
        </div>
        <div class="card-body">
            <form method="POST">
                <input type="hidden" name="csrf_token" value="<?= htmlspecialchars(csrf_token(), ENT_QUOTES, 'UTF-8') ?>">
                <div class="mb-3">
                    <label class="form-label fw-bold">Tên thể loại</label>
                    <input type="text" name="ten_the_loai" class="form-control" placeholder="Ví dụ: Công nghệ thông tin" required>
                </div>
                <button type="submit" class="btn btn-success">Lưu thể loại</button>
                <a href="index.php" class="btn btn-secondary">Quay lại</a>
            </form>
        </div>
    </div>
</div>
</body>
</html>

