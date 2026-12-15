<?php
require_once __DIR__ . '/../../auth.php';
require_thuthu_access();
require_once 'config.php';

$readerId = filter_input(INPUT_GET, 'id', FILTER_VALIDATE_INT);
$reader = null;
$books = [];
$borrowRequests = [];
$returnRequests = [];
$error = '';
$message = '';
$csrfToken = csrf_token();

if (!$readerId) {
    header('Location: index.php');
    exit;
}

function escapeHtml($value): string
{
    return htmlspecialchars((string) $value, ENT_QUOTES, 'UTF-8');
}

try {
    $pdo->exec(
        "CREATE TABLE IF NOT EXISTS yeu_cau_muon (
            ma_yc_muon INT UNSIGNED NOT NULL AUTO_INCREMENT,
            ma_doc_gia INT NOT NULL,
            ma_sach INT NOT NULL,
            ngay_yc DATETIME NOT NULL DEFAULT CURRENT_TIMESTAMP,
            han_tra_yc DATE NULL,
            trang_thai VARCHAR(20) NOT NULL DEFAULT 'cho_duyet',
            PRIMARY KEY (ma_yc_muon),
            INDEX (ma_doc_gia),
            INDEX (ma_sach)
        ) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4"
    );
    $pdo->exec(
        "CREATE TABLE IF NOT EXISTS yeu_cau_tra (
            ma_yc_tra INT UNSIGNED NOT NULL AUTO_INCREMENT,
            ma_doc_gia INT NOT NULL,
            ma_phieu_muon INT NOT NULL,
            ma_sach INT NOT NULL,
            ngay_yc DATETIME NOT NULL DEFAULT CURRENT_TIMESTAMP,
            ngay_tra_yc DATE NULL,
            trang_thai VARCHAR(20) NOT NULL DEFAULT 'cho_duyet',
            PRIMARY KEY (ma_yc_tra),
            INDEX (ma_doc_gia),
            INDEX (ma_phieu_muon),
            INDEX (ma_sach)
        ) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4"
    );

    $stmt = $pdo->prepare("SELECT * FROM doc_gia WHERE ma_doc_gia = ?");
    $stmt->execute([$readerId]);
    $reader = $stmt->fetch();

    if ($_SERVER['REQUEST_METHOD'] === 'POST' && $reader) {
        $action = $_POST['action'] ?? '';

        if (!verify_csrf_token($_POST['csrf_token'] ?? null)) {
            throw new RuntimeException('Phiên biểu mẫu không hợp lệ. Vui lòng tải lại trang.');
        }

        if ($action === 'borrow') {
            $bookId = filter_input(INPUT_POST, 'ma_sach', FILTER_VALIDATE_INT);
            $dueDate = trim($_POST['han_tra_yc'] ?? '');

            if (!$bookId) {
                $error = 'Vui lòng chọn sách cần mượn.';
            } elseif (!$dueDate || strtotime($dueDate) < strtotime(date('Y-m-d'))) {
                $error = 'Ngày hẹn trả không hợp lệ.';
            } else {
                $pdo->beginTransaction();
                $checkReader = $pdo->prepare("SELECT trang_thai, ngay_het_han FROM doc_gia WHERE ma_doc_gia = ? FOR UPDATE");
                $checkReader->execute([$readerId]);
                $currentReader = $checkReader->fetch();
                $checkBook = $pdo->prepare("SELECT so_ban_con FROM sach WHERE ma_sach = ? FOR UPDATE");
                $checkBook->execute([$bookId]);
                $bookAvailability = $checkBook->fetch();
                $duplicate = $pdo->prepare(
                    "SELECT ma_yc_muon FROM yeu_cau_muon
                     WHERE ma_doc_gia = ? AND ma_sach = ? AND trang_thai = 'cho_duyet'"
                );
                $duplicate->execute([$readerId, $bookId]);

                if (!$currentReader || $currentReader['trang_thai'] !== 'hoat_dong' || $currentReader['ngay_het_han'] < date('Y-m-d')) {
                    $pdo->rollBack();
                    $error = 'Thẻ độc giả đã hết hạn hoặc bị khóa.';
                } elseif (!$bookAvailability) {
                    $pdo->rollBack();
                    $error = 'Sách không tồn tại.';
                } elseif ((int)$bookAvailability['so_ban_con'] <= 0) {
                    $pdo->rollBack();
                    $error = 'Sách hiện đã hết.';
                } elseif ($duplicate->fetch()) {
                    $pdo->rollBack();
                    $error = 'Bạn đã có yêu cầu mượn cuốn sách này đang chờ duyệt.';
                } else {
                    $insert = $pdo->prepare(
                        "INSERT INTO yeu_cau_muon (ma_doc_gia, ma_sach, han_tra_yc)
                         VALUES (?, ?, ?)"
                    );
                    $insert->execute([$readerId, $bookId, $dueDate]);
                    $pdo->commit();
                    $message = 'Đã gửi yêu cầu mượn sách.';
                }
            }
        } elseif ($action === 'return') {
            $loanId = filter_input(INPUT_POST, 'ma_phieu_muon', FILTER_VALIDATE_INT);
            $bookId = filter_input(INPUT_POST, 'ma_sach', FILTER_VALIDATE_INT);

            if (!$loanId || !$bookId) {
                $error = 'Thông tin sách cần trả không hợp lệ.';
            } else {
                $check = $pdo->prepare(
                    "SELECT c.trang_thai
                     FROM phieu_muon p
                     JOIN chi_tiet_muon c ON c.ma_phieu_muon = p.ma_phieu_muon
                     WHERE p.ma_phieu_muon = ? AND p.ma_doc_gia = ? AND c.ma_sach = ?"
                );
                $check->execute([$loanId, $readerId, $bookId]);
                $loan = $check->fetch();
                $duplicate = $pdo->prepare(
                    "SELECT ma_yc_tra FROM yeu_cau_tra
                     WHERE ma_doc_gia = ? AND ma_phieu_muon = ? AND ma_sach = ?
                     AND trang_thai = 'cho_duyet'"
                );
                $duplicate->execute([$readerId, $loanId, $bookId]);

                if (!$loan || $loan['trang_thai'] !== 'dang_muon') {
                    $error = 'Chỉ có thể yêu cầu trả sách đang được mượn.';
                } elseif ($duplicate->fetch()) {
                    $error = 'Yêu cầu trả cuốn sách này đang chờ duyệt.';
                } else {
                    $insert = $pdo->prepare(
                        "INSERT INTO yeu_cau_tra (ma_doc_gia, ma_phieu_muon, ma_sach, ngay_tra_yc)
                         VALUES (?, ?, ?, CURDATE())"
                    );
                    $insert->execute([$readerId, $loanId, $bookId]);
                    $message = 'Đã gửi yêu cầu trả sách.';
                }
            }
        }
    }

    if ($reader) {
        $books = $pdo->query(
            "SELECT ma_sach, ten_sach FROM sach ORDER BY ten_sach"
        )->fetchAll();

        $stmt = $pdo->prepare(
            "SELECT y.*, s.ten_sach
             FROM yeu_cau_muon y
             JOIN sach s ON s.ma_sach = y.ma_sach
             WHERE y.ma_doc_gia = ?
             ORDER BY y.ngay_yc DESC"
        );
        $stmt->execute([$readerId]);
        $borrowRequests = $stmt->fetchAll();

        $stmt = $pdo->prepare(
            "SELECT y.*, s.ten_sach
             FROM yeu_cau_tra y
             JOIN sach s ON s.ma_sach = y.ma_sach
             WHERE y.ma_doc_gia = ?
             ORDER BY y.ngay_yc DESC"
        );
        $stmt->execute([$readerId]);
        $returnRequests = $stmt->fetchAll();
    }
} catch (Throwable $e) {
    if ($pdo->inTransaction()) {
        $pdo->rollBack();
    }
    $error = 'Không thể xử lý yêu cầu: ' . $e->getMessage();
}

function statusBadge(string $status): string
{
    $labels = [
        'cho_duyet' => ['badge bg-warning text-dark', 'Chờ duyệt'],
        'da_duyet' => ['badge bg-success', 'Đã duyệt'],
        'tu_choi' => ['badge bg-danger', 'Từ chối'],
    ];
    [$class, $label] = $labels[$status] ?? ['badge bg-secondary', escapeHtml($status)];
    return '<span class="' . $class . '">' . $label . '</span>';
}
?>
<!DOCTYPE html>
<html lang="vi">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title>Yêu cầu mượn - trả sách</title>
    <link href="https://cdn.jsdelivr.net/npm/bootstrap@5.3.0/dist/css/bootstrap.min.css" rel="stylesheet">
    <link rel="stylesheet" href="/tvs/assests/css/pages/thuthu-docgia1-yeu-cau.css">
</head>
<body class="bg-light">
    <?php include "partials/navbar.php"; ?>
    <div class="container mt-4">
        <div class="d-flex justify-content-between align-items-center mb-3">
            <h2 class="mb-0">Yêu cầu mượn - trả sách</h2>
            <a href="index.php" class="btn btn-secondary">Quay lại độc giả</a>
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
            <div class="card shadow-sm mb-4">
                <div class="card-body">
                    <h5 class="card-title">Yêu cầu mượn sách</h5>
                    <p class="text-muted">
                        Độc giả: <strong><?= escapeHtml($reader['ho_ten']) ?></strong>
                        - Mã thẻ: <strong><?= escapeHtml($reader['ma_the']) ?></strong>
                    </p>
                    <form method="post" class="row g-3">
                        <input type="hidden" name="csrf_token" value="<?= escapeHtml($csrfToken) ?>">
                        <input type="hidden" name="action" value="borrow">
                        <div class="col-md-6">
                            <label class="form-label">Chọn sách</label>
                            <select name="ma_sach" class="form-select" required>
                                <option value="">-- Chọn sách --</option>
                                <?php foreach ($books as $book): ?>
                                    <option value="<?= (int) $book['ma_sach'] ?>">
                                        <?= escapeHtml($book['ten_sach']) ?> (Mã <?= (int) $book['ma_sach'] ?>)
                                    </option>
                                <?php endforeach; ?>
                            </select>
                        </div>
                        <div class="col-md-3">
                            <label class="form-label">Ngày hẹn trả</label>
                            <input type="date" name="han_tra_yc" class="form-control"
                                   min="<?= date('Y-m-d') ?>"
                                   value="<?= date('Y-m-d', strtotime('+14 days')) ?>" required>
                        </div>
                        <div class="col-md-3 d-flex align-items-end">
                            <button type="submit" class="btn btn-primary w-100">Gửi yêu cầu mượn</button>
                        </div>
                    </form>
                </div>
            </div>

            <div class="card shadow-sm mb-4">
                <div class="card-header fw-bold">Yêu cầu trả sách</div>
                <div class="card-body">
                    <?php
                    $borrowing = $pdo->prepare(
                        "SELECT p.ma_phieu_muon, c.ma_sach, s.ten_sach, p.han_tra
                         FROM phieu_muon p
                         JOIN chi_tiet_muon c ON c.ma_phieu_muon = p.ma_phieu_muon
                         JOIN sach s ON s.ma_sach = c.ma_sach
                         WHERE p.ma_doc_gia = ? AND c.trang_thai = 'dang_muon'
                         ORDER BY p.han_tra"
                    );
                    $borrowing->execute([$readerId]);
                    $borrowingBooks = $borrowing->fetchAll();
                    ?>
                    <?php if ($borrowingBooks): ?>
                        <div class="table-responsive">
                            <table class="table table-bordered align-middle mb-0">
                                <thead class="table-dark">
                                    <tr>
                                        <th>Phiếu</th>
                                        <th>Sách</th>
                                        <th>Hạn trả</th>
                                        <th>Thao tác</th>
                                    </tr>
                                </thead>
                                <tbody>
                                    <?php foreach ($borrowingBooks as $book): ?>
                                        <tr>
                                            <td><?= (int) $book['ma_phieu_muon'] ?></td>
                                            <td><?= escapeHtml($book['ten_sach']) ?></td>
                                            <td><?= date('d/m/Y', strtotime($book['han_tra'])) ?></td>
                                            <td>
                                                <form method="post" class="d-inline"
                                                      onsubmit="return confirm('Gửi yêu cầu trả cuốn sách này?');">
                                                    <input type="hidden" name="csrf_token" value="<?= escapeHtml($csrfToken) ?>">
                                                    <input type="hidden" name="action" value="return">
                                                    <input type="hidden" name="ma_phieu_muon" value="<?= (int) $book['ma_phieu_muon'] ?>">
                                                    <input type="hidden" name="ma_sach" value="<?= (int) $book['ma_sach'] ?>">
                                                    <button type="submit" class="btn btn-sm btn-warning">Yêu cầu trả</button>
                                                </form>
                                            </td>
                                        </tr>
                                    <?php endforeach; ?>
                                </tbody>
                            </table>
                        </div>
                    <?php else: ?>
                        <p class="text-muted mb-0">Độc giả không có sách đang mượn.</p>
                    <?php endif; ?>
                </div>
            </div>

            <div class="card shadow-sm mb-4">
                <div class="card-header fw-bold">Danh sách yêu cầu mượn</div>
                <div class="table-responsive">
                    <table class="table table-bordered table-hover mb-0">
                        <thead class="table-light">
                            <tr><th>Mã yêu cầu</th><th>Sách</th><th>Ngày yêu cầu</th><th>Hẹn trả</th><th>Trạng thái</th></tr>
                        </thead>
                        <tbody>
                            <?php foreach ($borrowRequests as $request): ?>
                                <tr>
                                    <td><?= (int) $request['ma_yc_muon'] ?></td>
                                    <td><?= escapeHtml($request['ten_sach']) ?></td>
                                    <td><?= date('d/m/Y H:i', strtotime($request['ngay_yc'])) ?></td>
                                    <td><?= $request['han_tra_yc'] ? date('d/m/Y', strtotime($request['han_tra_yc'])) : '-' ?></td>
                                    <td><?= statusBadge($request['trang_thai']) ?></td>
                                </tr>
                            <?php endforeach; ?>
                            <?php if (!$borrowRequests): ?>
                                <tr><td colspan="5" class="text-center text-muted">Chưa có yêu cầu mượn.</td></tr>
                            <?php endif; ?>
                        </tbody>
                    </table>
                </div>
            </div>

            <div class="card shadow-sm mb-4">
                <div class="card-header fw-bold">Danh sách yêu cầu trả</div>
                <div class="table-responsive">
                    <table class="table table-bordered table-hover mb-0">
                        <thead class="table-light">
                            <tr><th>Mã yêu cầu</th><th>Phiếu</th><th>Sách</th><th>Ngày yêu cầu</th><th>Trạng thái</th></tr>
                        </thead>
                        <tbody>
                            <?php foreach ($returnRequests as $request): ?>
                                <tr>
                                    <td><?= (int) $request['ma_yc_tra'] ?></td>
                                    <td><?= (int) $request['ma_phieu_muon'] ?></td>
                                    <td><?= escapeHtml($request['ten_sach']) ?></td>
                                    <td><?= date('d/m/Y H:i', strtotime($request['ngay_yc'])) ?></td>
                                    <td><?= statusBadge($request['trang_thai']) ?></td>
                                </tr>
                            <?php endforeach; ?>
                            <?php if (!$returnRequests): ?>
                                <tr><td colspan="5" class="text-center text-muted">Chưa có yêu cầu trả.</td></tr>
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

