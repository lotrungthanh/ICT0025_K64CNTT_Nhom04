<?php
require_once __DIR__ . '/../auth.php';
require_tvsdocgia_access();

$csrfToken = $_SESSION['csrf_token'] ?? bin2hex(random_bytes(32));
$_SESSION['csrf_token'] = $csrfToken;
$notice = $_SESSION['history_notice'] ?? null;
unset($_SESSION['history_notice']);
$error = '';
$returnRequestTransaction = false;

require_once __DIR__ . '/db_connect.php';
require_once __DIR__ . '/../partials/borrow_request_helpers.php';

try {
    ensureReturnRequestSchema($conn);
    $conn->query(
        "CREATE TABLE IF NOT EXISTS nguoi_dung_doc_gia (
            ma_nguoi_dung BIGINT UNSIGNED NOT NULL PRIMARY KEY,
            ma_doc_gia INT NOT NULL UNIQUE
        ) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4"
    );

    if ($_SERVER['REQUEST_METHOD'] === 'POST') {
        require_docgia();
        $postedToken = $_POST['csrf_token'] ?? '';
        $loanId = filter_var($_POST['ma_phieu_muon'] ?? null, FILTER_VALIDATE_INT);
        $bookId = filter_var($_POST['ma_sach'] ?? null, FILTER_VALIDATE_INT);
        $action = $_POST['action'] ?? '';

        if (!is_string($postedToken) || !hash_equals($csrfToken, $postedToken)) {
            $error = 'Phiên biểu mẫu không hợp lệ. Vui lòng tải lại trang và thử lại.';
        } elseif (!in_array($action, ['extend', 'return'], true) || !$loanId || !$bookId) {
            $error = 'Thông tin gia hạn không hợp lệ.';
        } else {
            $accountId = (int)$_SESSION['user']['ma_nguoi_dung'];
            if ($action === 'return') {
                $readerStmt = $conn->prepare(
                    'SELECT d.ma_doc_gia
                     FROM nguoi_dung_doc_gia m
                     JOIN doc_gia d ON d.ma_doc_gia = m.ma_doc_gia
                     WHERE m.ma_nguoi_dung = ?
                     LIMIT 1'
                );
                $readerStmt->bind_param('i', $accountId);
                $readerStmt->execute();
                $reader = $readerStmt->get_result()->fetch_assoc();
                if (!$reader) {
                    throw new RuntimeException('Tài khoản chưa liên kết với thẻ độc giả.');
                }

                $conn->begin_transaction();
                $returnRequestTransaction = true;
                $loanStmt = $conn->prepare(
                    "SELECT c.trang_thai
                     FROM phieu_muon p
                     JOIN chi_tiet_muon c ON c.ma_phieu_muon = p.ma_phieu_muon
                     WHERE p.ma_doc_gia = ? AND p.ma_phieu_muon = ? AND c.ma_sach = ?
                     FOR UPDATE"
                );
                $loanStmt->bind_param('iii', $reader['ma_doc_gia'], $loanId, $bookId);
                $loanStmt->execute();
                $loan = $loanStmt->get_result()->fetch_assoc();
                if (!$loan || $loan['trang_thai'] !== 'dang_muon') {
                    $conn->rollback();
                    $returnRequestTransaction = false;
                    throw new RuntimeException('Chỉ có thể yêu cầu trả sách đang được mượn.');
                }

                $duplicateStmt = $conn->prepare(
                    "SELECT ma_yc_tra
                     FROM yeu_cau_tra
                     WHERE ma_doc_gia = ? AND ma_phieu_muon = ? AND ma_sach = ?
                       AND trang_thai = 'cho_duyet'
                     LIMIT 1"
                );
                $duplicateStmt->bind_param('iii', $reader['ma_doc_gia'], $loanId, $bookId);
                $duplicateStmt->execute();
                $duplicateStmt->store_result();
                if ($duplicateStmt->num_rows > 0) {
                    $duplicateStmt->close();
                    $conn->rollback();
                    $returnRequestTransaction = false;
                    throw new RuntimeException('Yêu cầu trả cuốn sách này đã được gửi và đang chờ duyệt.');
                }
                $duplicateStmt->close();

                $insert = $conn->prepare(
                    "INSERT INTO yeu_cau_tra
                     (ma_doc_gia, ma_phieu_muon, ma_sach, ngay_tra_yc, trang_thai)
                     VALUES (?, ?, ?, CURDATE(), 'cho_duyet')"
                );
                $insert->bind_param('iii', $reader['ma_doc_gia'], $loanId, $bookId);
                $insert->execute();
                $conn->commit();
                $returnRequestTransaction = false;
                $_SESSION['history_notice'] = [
                    'type' => 'success',
                    'text' => 'Đã gửi yêu cầu trả sách. Thủ thư sẽ xác nhận trạng thái trả.'
                ];
                header('Location: history.php');
                exit;
            }

            $stmt = $conn->prepare(
                "UPDATE phieu_muon p
                 JOIN chi_tiet_muon c ON c.ma_phieu_muon = p.ma_phieu_muon
                 JOIN nguoi_dung_doc_gia m ON m.ma_doc_gia = p.ma_doc_gia
                 JOIN doc_gia d ON d.ma_doc_gia = m.ma_doc_gia
                 SET p.han_tra = DATE_ADD(p.han_tra, INTERVAL 14 DAY)
                 WHERE m.ma_nguoi_dung = ?
                   AND p.ma_phieu_muon = ?
                   AND c.ma_sach = ?
                   AND c.trang_thai = 'dang_muon'
                   AND p.han_tra >= CURDATE()
                   AND d.trang_thai = 'hoat_dong'
                   AND d.ngay_het_han >= CURDATE()"
            );
            $stmt->bind_param('iii', $accountId, $loanId, $bookId);
            $stmt->execute();

            if ($stmt->affected_rows > 0) {
                $_SESSION['history_notice'] = ['type' => 'success', 'text' => 'Đã gia hạn sách thêm 14 ngày.'];
            } else {
                $_SESSION['history_notice'] = [
                    'type' => 'warning',
                    'text' => 'Không thể gia hạn: sách đã trả, quá hạn hoặc không thuộc tài khoản của bạn.'
                ];
            }
            $stmt->close();
            header('Location: history.php');
            exit;
        }
    }

    $accountId = (int)$_SESSION['user']['ma_nguoi_dung'];
    $stmt = $conn->prepare(
        "SELECT p.ma_phieu_muon, p.ngay_muon, p.han_tra,
                c.ma_sach, s.ten_sach, c.ngay_tra, c.tien_phat, c.trang_thai
         FROM nguoi_dung_doc_gia m
         JOIN doc_gia d ON d.ma_doc_gia = m.ma_doc_gia
         JOIN phieu_muon p ON p.ma_doc_gia = d.ma_doc_gia
         JOIN chi_tiet_muon c ON c.ma_phieu_muon = p.ma_phieu_muon
         JOIN sach s ON s.ma_sach = c.ma_sach
         WHERE m.ma_nguoi_dung = ?
         ORDER BY p.ngay_muon DESC, p.ma_phieu_muon DESC"
    );
    $stmt->bind_param('i', $accountId);
    $stmt->execute();
    $loans = $stmt->get_result();
} catch (Throwable $e) {
    if ($returnRequestTransaction) {
        $conn->rollback();
    }
    error_log('[history] Không thể tải lịch sử mượn: ' . $e->getMessage());
    $error = 'Không thể tải lịch sử mượn lúc này. Vui lòng thử lại sau.';
}
?>
<!DOCTYPE html>
<html lang="vi">
<head>
    <?php include "partials/head.php"; ?>
    <title>Lịch sử mượn | Thư viện</title>
    <link
        rel="stylesheet"
        href="/tvs/assests/css/pages/docgia-index.css?v=<?= filemtime(__DIR__ . '/../assests/css/pages/docgia-index.css') ?>"
    >
    <link
        rel="stylesheet"
        href="/tvs/assests/css/pages/docgia-history.css?v=<?= filemtime(__DIR__ . '/../assests/css/pages/docgia-history.css') ?>"
    >
</head>
<body class="reader-shell">
    <div class="container">
        <?php include "partials/navbar.php"; ?>
        <div class="d-flex justify-content-between align-items-center mt-3 mb-3">
            <h2 class="text-primary mb-0">Lịch sử mượn sách</h2>
            <a href="index.php" class="btn btn-outline-secondary">Quay lại tìm sách</a>
        </div>

        <?php if ($notice): ?>
            <div class="alert alert-<?= htmlspecialchars($notice['type'], ENT_QUOTES, 'UTF-8') ?>" role="alert">
                <?= htmlspecialchars($notice['text'], ENT_QUOTES, 'UTF-8') ?>
            </div>
        <?php endif; ?>
        <?php if ($error !== ''): ?>
            <div class="alert alert-danger" role="alert"><?= htmlspecialchars($error, ENT_QUOTES, 'UTF-8') ?></div>
        <?php endif; ?>

        <?php if ($error === '' && $loans->num_rows > 0): ?>
            <div class="table-responsive">
                <table class="table table-bordered table-hover align-middle">
                    <thead class="table-primary">
                        <tr>
                            <th>Mã phiếu</th>
                            <th>Sách</th>
                            <th>Ngày mượn</th>
                            <th>Hạn trả</th>
                            <th>Ngày trả</th>
                            <th>Tiền phạt</th>
                            <th>Trạng thái</th>
                            <th>Thao tác</th>
                        </tr>
                    </thead>
                    <tbody>
                        <?php while ($loan = $loans->fetch_assoc()): ?>
                            <?php
                            $isActive = $loan['trang_thai'] === 'dang_muon';
                            $isOverdue = $isActive && strtotime($loan['han_tra']) < strtotime(date('Y-m-d'));
                            ?>
                            <tr>
                                <td><?= (int)$loan['ma_phieu_muon'] ?></td>
                                <td><?= htmlspecialchars($loan['ten_sach'], ENT_QUOTES, 'UTF-8') ?></td>
                                <td><?= $loan['ngay_muon'] ? date('d/m/Y', strtotime($loan['ngay_muon'])) : '-' ?></td>
                                <td><?= $loan['han_tra'] ? date('d/m/Y', strtotime($loan['han_tra'])) : '-' ?></td>
                                <td><?= $loan['ngay_tra'] ? date('d/m/Y', strtotime($loan['ngay_tra'])) : '-' ?></td>
                                <td><?= number_format((int)$loan['tien_phat'], 0, ',', '.') ?> VND</td>
                                <td>
                                    <?php if ($loan['trang_thai'] === 'da_tra'): ?>
                                        <span class="badge bg-success">Đã trả</span>
                                    <?php elseif ($isOverdue): ?>
                                        <span class="badge bg-danger">Quá hạn</span>
                                    <?php else: ?>
                                        <span class="badge bg-warning text-dark">Đang mượn</span>
                                    <?php endif; ?>
                                </td>
                                <td class="text-nowrap">
                                    <?php if ($isActive && !$isOverdue): ?>
                                        <form method="post" class="d-inline">
                                            <input type="hidden" name="csrf_token" value="<?= htmlspecialchars($csrfToken, ENT_QUOTES, 'UTF-8') ?>">
                                            <input type="hidden" name="action" value="extend">
                                            <input type="hidden" name="ma_phieu_muon" value="<?= (int)$loan['ma_phieu_muon'] ?>">
                                            <input type="hidden" name="ma_sach" value="<?= (int)$loan['ma_sach'] ?>">
                                            <button type="submit" class="btn btn-sm btn-primary">Gia hạn 14 ngày</button>
                                        </form>
                                    <?php endif; ?>
                                    <?php if ($isActive): ?>
                                        <form method="post" class="d-inline" onsubmit="return confirm('Gửi yêu cầu trả cuốn sách này?')">
                                            <input type="hidden" name="csrf_token" value="<?= htmlspecialchars($csrfToken, ENT_QUOTES, 'UTF-8') ?>">
                                            <input type="hidden" name="action" value="return">
                                            <input type="hidden" name="ma_phieu_muon" value="<?= (int)$loan['ma_phieu_muon'] ?>">
                                            <input type="hidden" name="ma_sach" value="<?= (int)$loan['ma_sach'] ?>">
                                            <button type="submit" class="btn btn-sm btn-warning">Yêu cầu trả</button>
                                        </form>
                                    <?php endif; ?>
                                    <?php if (!$isActive): ?>
                                        <span class="text-muted">-</span>
                                    <?php endif; ?>
                                </td>
                            </tr>
                        <?php endwhile; ?>
                    </tbody>
                </table>
            </div>
        <?php elseif ($error === ''): ?>
            <p class="text-secondary">Bạn chưa có lịch sử mượn sách.</p>
        <?php endif; ?>
    </div>
</body>
</html>

