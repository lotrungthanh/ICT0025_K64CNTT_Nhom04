<?php
require_once __DIR__ . '/../auth.php';
require_admin();
?>
<?php
require_once __DIR__ . '/../../db_connect.php';
$id = filter_input(INPUT_GET, 'id', FILTER_VALIDATE_INT) ?: filter_input(INPUT_POST, 'id', FILTER_VALIDATE_INT);
if (!$id || $id < 1) {
    header('Location: index.php');
    exit;
}
$error = '';
if ($_SERVER['REQUEST_METHOD'] == 'POST') {
    require_post_csrf();
    $ten = trim((string)($_POST['ten_the_loai'] ?? ''));
    if ($ten === '' || mb_strlen($ten) > 100) {
        $error = 'Tên thể loại không hợp lệ.';
    } else {
        $stmt = $conn->prepare("UPDATE the_loai SET ten_the_loai=? WHERE ma_the_loai=?");
        $stmt->bind_param('si', $ten, $id);
        $stmt->execute();
        header("Location: index.php");
        exit;
    }
}
$stmt = $conn->prepare("SELECT * FROM the_loai WHERE ma_the_loai=?");
$stmt->bind_param('i', $id);
$stmt->execute();
$row = $stmt->get_result()->fetch_assoc();
?>
<!DOCTYPE html>
<html lang="vi">
<head>
    <meta charset="UTF-8">
    <title>Sửa Thể loại</title>
    <link href="https://cdn.jsdelivr.net/npm/bootstrap@5.3.0/dist/css/bootstrap.min.css" rel="stylesheet">
    <link rel="stylesheet" href="/tvs/assests/css/pages/admin-the-loai-sua.css">
</head>
<body class="bg-light">
<div class="container mt-5 form-container-narrow">
    <?php if (!empty($error)): ?>
        <div class="alert alert-danger"><?= htmlspecialchars($error, ENT_QUOTES, 'UTF-8') ?></div>
    <?php endif; ?>
    <div class="card shadow-sm">
        <div class="card-header bg-warning">
            <h5 class="mb-0">Cập nhật Thể loại</h5>
        </div>
        <div class="card-body">
            <form method="POST">
                <input type="hidden" name="csrf_token" value="<?= htmlspecialchars(csrf_token(), ENT_QUOTES, 'UTF-8') ?>">
                <input type="hidden" name="id" value="<?= (int)$id ?>">
                <div class="mb-3">
                    <label class="form-label fw-bold">Tên thể loại</label>
                    <input type="text" name="ten_the_loai" class="form-control" value="<?= htmlspecialchars($row['ten_the_loai'], ENT_QUOTES, 'UTF-8') ?>" required>
                </div>
                <button type="submit" class="btn btn-warning">Cập nhật</button>
                <a href="index.php" class="btn btn-secondary">Quay lại</a>
            </form>
        </div>
    </div>
</div>
</body>
</html>

