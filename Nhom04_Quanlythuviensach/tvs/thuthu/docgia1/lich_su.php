<?php
require_once __DIR__ . '/../../auth.php';
require_thuthu_access();
require_once 'config.php';

$readerId = filter_input(INPUT_GET, 'id', FILTER_VALIDATE_INT);
$reader = null;
$history = [];
$error = '';
$message = '';
$csrfToken = csrf_token();

if (!$readerId) {
    header('Location: index.php');
    exit;
}

if ($_SERVER['REQUEST_METHOD'] === 'POST') {
    if (!verify_csrf_token($_POST['csrf_token'] ?? null)) {
        $error = 'Phiên biểu mẫu không hợp lệ. Vui lòng tải lại trang.';
    }
    $loanId = filter_input(INPUT_POST, 'ma_phieu_muon', FILTER_VALIDATE_INT);
    $bookId = filter_input(INPUT_POST, 'ma_sach', FILTER_VALIDATE_INT);

    if ($error !== '') {
        // Không xử lý POST thiếu hoặc sai CSRF token.
    } elseif (!$loanId || !$bookId) {
        $error = 'Thông tin phiếu mượn không hợp lệ.';
    } else {
        try {
            $check = $pdo->prepare(
                "SELECT p.han_tra, c.trang_thai
                 FROM phieu_muon p
                 JOIN chi_tiet_muon c ON c.ma_phieu_muon = p.ma_phieu_muon
                 WHERE p.ma_phieu_muon = ? AND p.ma_doc_gia = ? AND c.ma_sach = ?"
            );
            $check->execute([$loanId, $readerId, $bookId]);
            $loan = $check->fetch();

            if (!$loan) {
                $error = 'Không tìm thấy sách trong phiếu mượn của độc giả này.';
            } elseif ($loan['trang_thai'] !== 'dang_muon') {
                $error = 'Chỉ có thể gia hạn sách đang được mượn.';
            } elseif (strtotime($loan['han_tra']) < strtotime(date('Y-m-d'))) {
                $error = 'Không thể gia hạn sách đã quá hạn.';
            } else {
                $extend = $pdo->prepare(
                    "UPDATE phieu_muon
                     SET han_tra = DATE_ADD(han_tra, INTERVAL 14 DAY)
                     WHERE ma_phieu_muon = ? AND ma_doc_gia = ?"
                );
                $extend->execute([$loanId, $readerId]);
                $message = 'Đã gia hạn sách thêm 14 ngày.';
            }
        } catch (PDOException $e) {
            $error = 'Không thể gia hạn sách: ' . $e->getMessage();
        }
    }
}

try {
    $stmt = $pdo->prepare("SELECT * FROM doc_gia WHERE ma_doc_gia = ?");
    $stmt->execute([$readerId]);
    $reader = $stmt->fetch();

    if ($reader) {
        $sql = "SELECT
                    p.ma_phieu_muon,
                    p.ngay_muon,
                    p.han_tra,
                    c.ma_sach,
                    s.ten_sach,
                    c.ngay_tra,
                    c.tien_phat,
                    c.trang_thai
                FROM phieu_muon p
                JOIN chi_tiet_muon c ON c.ma_phieu_muon = p.ma_phieu_muon
                JOIN sach s ON s.ma_sach = c.ma_sach
                WHERE p.ma_doc_gia = ?
                ORDER BY p.ngay_muon DESC, p.ma_phieu_muon DESC";
        $stmt = $pdo->prepare($sql);
        $stmt->execute([$readerId]);
        $history = $stmt->fetchAll();
    }
} catch (PDOException $e) {
    $error = 'Không thể tải lịch sử mượn: ' . $e->getMessage();
}

function escapeHtml($value): string
{
    return htmlspecialchars((string) $value, ENT_QUOTES, 'UTF-8');
}

function formatDate($value): string
{
    if (!$value) {
        return '-';
    }

    $timestamp = strtotime($value);
    return $timestamp ? date('d/m/Y', $timestamp) : escapeHtml($value);
}
?>
<!DOCTYPE html>
<html lang="vi">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title>Lịch sử mượn sách</title>
    <link href="https://cdn.jsdelivr.net/npm/bootstrap@5.3.0/dist/css/bootstrap.min.css" rel="stylesheet">
    <link rel="stylesheet" href="/tvs/assests/css/pages/thuthu-docgia1-lich-su.css">
</head>
<body class="bg-light">
    <?php include "partials/navbar.php"; ?>
    <div class="container mt-4">
        <div class="d-flex justify-content-between align-items-center mb-3">
            <div>
                <h2 class="mb-1">Lịch sử mượn sách</h2>
                <?php if ($reader): ?>
                    <p class="text-muted mb-0">
                        <?= escapeHtml($reader['ho_ten']) ?> -
                        Mã thẻ: <strong><?= escapeHtml($reader['ma_the']) ?></strong>
                    </p>
                <?php endif; ?>
            </div>
            <a href="index.php" class="btn btn-secondary">Quay lại danh sách</a>
        </div>

        <?php if ($error): ?>
            <div class="alert alert-danger"><?= escapeHtml($error) ?></div>
        <?php endif; ?>

        <?php if ($message): ?>
            <div class="alert alert-success"><?= escapeHtml($message) ?></div>
        <?php endif; ?>

        <?php if (!$reader): ?>
            <div class="alert alert-warning">Không tìm thấy độc giả.</div>
        <?php else: ?>
            <div class="card shadow-sm">
                <div class="table-responsive">
                    <table class="table table-hover table-bordered mb-0 align-middle">
                        <thead class="table-dark">
                            <tr>
                                <th>Mã phiếu</th>
                                <th>Tên sách</th>
                                <th>Mã sách</th>
                                <th>Ngày mượn</th>
                                <th>Hạn trả</th>
                                <th>Ngày trả</th>
                                <th>Tiền phạt</th>
                                <th>Trạng thái</th>
                                <th>Thao tác</th>
                            </tr>
                        </thead>
                        <tbody>
                            <?php if (count($history) > 0): ?>
                                <?php foreach ($history as $row): ?>
                                    <?php
                                    $isOverdue = $row['trang_thai'] === 'dang_muon'
                                        && !empty($row['han_tra'])
                                        && strtotime($row['han_tra']) < strtotime(date('Y-m-d'));
                                    ?>
                                    <tr>
                                        <td><?= (int) $row['ma_phieu_muon'] ?></td>
                                        <td><?= escapeHtml($row['ten_sach']) ?></td>
                                        <td><?= (int) $row['ma_sach'] ?></td>
                                        <td><?= formatDate($row['ngay_muon']) ?></td>
                                        <td><?= formatDate($row['han_tra']) ?></td>
                                        <td><?= formatDate($row['ngay_tra']) ?></td>
                                        <td><?= number_format((int) $row['tien_phat'], 0, ',', '.') ?> VND</td>
                                        <td>
                                            <?php if ($row['trang_thai'] === 'da_tra'): ?>
                                                <span class="badge bg-success">Đã trả</span>
                                            <?php elseif ($isOverdue): ?>
                                                <span class="badge bg-danger">Quá hạn</span>
                                            <?php else: ?>
                                                <span class="badge bg-warning text-dark">Đang mượn</span>
                                            <?php endif; ?>
                                        </td>
                                        <td>
                                            <?php if ($row['trang_thai'] === 'dang_muon'): ?>
                                                <?php if (!$isOverdue): ?>
                                                    <form method="post" class="d-inline"
                                                          onsubmit="return confirm('Gia hạn sách này thêm 14 ngày?');">
                                                        <input type="hidden" name="csrf_token" value="<?= escapeHtml($csrfToken) ?>">
                                                        <input type="hidden" name="ma_phieu_muon" value="<?= (int) $row['ma_phieu_muon'] ?>">
                                                        <input type="hidden" name="ma_sach" value="<?= (int) $row['ma_sach'] ?>">
                                                        <button type="submit" class="btn btn-sm btn-primary">Gia hạn 14 ngày</button>
                                                    </form>
                                                <?php else: ?>
                                                    <span class="text-muted">Không thể gia hạn</span>
                                                <?php endif; ?>
                                            <?php else: ?>
                                                <span class="text-muted">-</span>
                                            <?php endif; ?>
                                        </td>
                                    </tr>
                                <?php endforeach; ?>
                            <?php else: ?>
                                <tr>
                                    <td colspan="9" class="text-center text-muted py-3">
                                        Độc giả này chưa có lịch sử mượn sách.
                                    </td>
                                </tr>
                            <?php endif; ?>
                        </tbody>
                    </table>
                </div>
            </div>
        <?php endif; ?>
    </div>
    <script src="https://cdn.jsdelivr.net/npm/bootstrap@5.3.0/dist/js/bootstrap.bundle.min.js"></script>
</body>
</html>

