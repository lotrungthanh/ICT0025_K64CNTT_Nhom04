<?php
require_once __DIR__ . '/../auth.php';
require_tvsdocgia_access();
require_once __DIR__ . '/db_connect.php';
require_once __DIR__ . '/../partials/borrow_request_helpers.php';

ensureBorrowRequestSchema($conn);
$conn->query(
    "CREATE TABLE IF NOT EXISTS nguoi_dung_doc_gia (
        ma_nguoi_dung BIGINT UNSIGNED NOT NULL PRIMARY KEY,
        ma_doc_gia INT NOT NULL UNIQUE
    ) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4"
);

$accountId = (int)$_SESSION['user']['ma_nguoi_dung'];
$receiptInput = $_SESSION['borrow_receipt_id'] ?? null;
unset($_SESSION['borrow_receipt_id']);
$receiptId = filter_var($receiptInput, FILTER_VALIDATE_INT);
$receipt = null;
if ($receiptId) {
    $receiptStmt = $conn->prepare(
        'SELECT r.ma_yc_muon, r.ngay_yc, r.han_tra_yc, r.trang_thai,
                d.ho_ten, d.ma_the, s.ten_sach
         FROM nguoi_dung_doc_gia m
         JOIN yeu_cau_muon r ON r.ma_doc_gia = m.ma_doc_gia
         JOIN doc_gia d ON d.ma_doc_gia = m.ma_doc_gia
         LEFT JOIN sach s ON s.ma_sach = r.ma_sach
         WHERE m.ma_nguoi_dung = ? AND r.ma_yc_muon = ?
         LIMIT 1'
    );
    $receiptStmt->bind_param('ii', $accountId, $receiptId);
    $receiptStmt->execute();
    $receipt = $receiptStmt->get_result()->fetch_assoc() ?: null;
    $receiptStmt->close();
}

$stmt = $conn->prepare(
    'SELECT r.ma_yc_muon, r.ma_sach, r.ngay_yc, r.han_tra_yc, r.trang_thai,
            r.ma_phieu_muon, s.ten_sach
     FROM nguoi_dung_doc_gia m
     JOIN yeu_cau_muon r ON r.ma_doc_gia = m.ma_doc_gia
     LEFT JOIN sach s ON s.ma_sach = r.ma_sach
     WHERE m.ma_nguoi_dung = ?
     ORDER BY r.ngay_yc DESC, r.ma_yc_muon DESC'
);
$stmt->bind_param('i', $accountId);
$stmt->execute();
$requests = $stmt->get_result();
$statusLabels = [
    'cho_duyet' => ['warning text-dark', 'Đang chờ duyệt'],
    'da_duyet' => ['success', 'Đã duyệt'],
    'tu_choi' => ['danger', 'Đã từ chối'],
];
?>
<!doctype html>
<html lang="vi">
<head>
    <?php include __DIR__ . '/partials/head.php'; ?>
    <title>Yêu cầu mượn sách | Thư viện</title>
    <link
        rel="stylesheet"
        href="/tvs/assests/css/pages/docgia-index.css?v=<?= filemtime(__DIR__ . '/../assests/css/pages/docgia-index.css') ?>"
    >
    <link
        rel="stylesheet"
        href="/tvs/assests/css/pages/docgia-requests.css?v=<?= filemtime(__DIR__ . '/../assests/css/pages/docgia-requests.css') ?>"
    >
</head>
<body class="reader-shell">
    <div class="container">
        <?php include __DIR__ . '/partials/navbar.php'; ?>
        <main class="mt-4">
            <div class="d-flex justify-content-between align-items-center mb-3">
                <h1 class="h3 mb-0">Yêu cầu mượn của tôi</h1>
                <a class="btn btn-outline-primary" href="index.php">Tìm sách</a>
            </div>
            <?php if ($receipt): ?>
                <?php $receiptStatus = $statusLabels[$receipt['trang_thai']] ?? ['secondary', $receipt['trang_thai']]; ?>
                <section class="reader-request-receipt" aria-labelledby="requestReceiptTitle">
                    <div class="reader-request-receipt-heading">
                        <div>
                            <p class="reader-kicker">ĐÃ TIẾP NHẬN</p>
                            <h2 id="requestReceiptTitle">Phiếu yêu cầu #<?= (int)$receipt['ma_yc_muon'] ?></h2>
                        </div>
                        <span class="badge bg-<?= $receiptStatus[0] ?>"><?= htmlspecialchars($receiptStatus[1], ENT_QUOTES, 'UTF-8') ?></span>
                    </div>
                    <dl>
                        <div><dt>Độc giả</dt><dd><?= htmlspecialchars($receipt['ho_ten'], ENT_QUOTES, 'UTF-8') ?></dd></div>
                        <div><dt>Thẻ thư viện</dt><dd><?= htmlspecialchars($receipt['ma_the'], ENT_QUOTES, 'UTF-8') ?></dd></div>
                        <div><dt>Sách</dt><dd><?= htmlspecialchars($receipt['ten_sach'] ?? 'Không tìm thấy sách', ENT_QUOTES, 'UTF-8') ?></dd></div>
                        <div><dt>Ngày gửi</dt><dd><?= $receipt['ngay_yc'] ? date('d/m/Y H:i', strtotime($receipt['ngay_yc'])) : '-' ?></dd></div>
                        <div><dt>Hạn trả dự kiến</dt><dd><?= $receipt['han_tra_yc'] ? date('d/m/Y', strtotime($receipt['han_tra_yc'])) : '-' ?></dd></div>
                    </dl>
                    <p>Đây là phiếu yêu cầu, chưa phải phiếu mượn chính thức. Phiếu mượn sẽ được tạo sau khi thủ thư duyệt.</p>
                </section>
            <?php endif; ?>
            <?php if ($requests->num_rows > 0): ?>
                <div class="table-responsive">
                    <table class="table table-bordered table-hover align-middle">
                        <thead class="table-primary">
                            <tr>
                                <th>Mã yêu cầu</th>
                                <th>Sách</th>
                                <th>Ngày gửi</th>
                                <th>Hạn trả dự kiến</th>
                                <th>Trạng thái</th>
                                <th>Mã phiếu mượn</th>
                            </tr>
                        </thead>
                        <tbody>
                            <?php while ($request = $requests->fetch_assoc()): ?>
                                <?php $status = $statusLabels[$request['trang_thai']] ?? ['secondary', $request['trang_thai']]; ?>
                                <tr>
                                    <td><?= (int)$request['ma_yc_muon'] ?></td>
                                    <td><?= htmlspecialchars($request['ten_sach'] ?? 'Không tìm thấy sách', ENT_QUOTES, 'UTF-8') ?></td>
                                    <td><?= $request['ngay_yc'] ? date('d/m/Y H:i', strtotime($request['ngay_yc'])) : '-' ?></td>
                                    <td><?= $request['han_tra_yc'] ? date('d/m/Y', strtotime($request['han_tra_yc'])) : '-' ?></td>
                                    <td><span class="badge bg-<?= $status[0] ?>"><?= htmlspecialchars($status[1], ENT_QUOTES, 'UTF-8') ?></span></td>
                                    <td><?= $request['ma_phieu_muon'] ? (int)$request['ma_phieu_muon'] : '-' ?></td>
                                </tr>
                            <?php endwhile; ?>
                        </tbody>
                    </table>
                </div>
            <?php else: ?>
                <p class="text-secondary">Bạn chưa gửi yêu cầu mượn sách nào.</p>
            <?php endif; ?>
        </main>
    </div>
</body>
</html>

