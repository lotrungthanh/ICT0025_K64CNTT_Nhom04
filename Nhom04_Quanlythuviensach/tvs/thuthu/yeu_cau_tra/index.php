<?php
require_once __DIR__ . '/../auth.php';
require_thuthu_access();
require_once __DIR__ . '/../../db_connect.php';
require_once __DIR__ . '/../../partials/borrow_request_helpers.php';

ensureReturnRequestSchema($conn);
$csrfToken = $_SESSION['csrf_return_queue'] ?? bin2hex(random_bytes(32));
$_SESSION['csrf_return_queue'] = $csrfToken;
$notice = $_SESSION['return_queue_notice'] ?? null;
unset($_SESSION['return_queue_notice']);

$requests = $conn->query(
    "SELECT r.ma_yc_tra, r.ma_doc_gia, r.ma_phieu_muon, r.ma_sach,
            r.ngay_yc, r.ngay_tra_yc, r.trang_thai,
            d.ma_the, d.ho_ten, s.ten_sach,
            p.han_tra
     FROM yeu_cau_tra r
     LEFT JOIN doc_gia d ON d.ma_doc_gia = r.ma_doc_gia
     LEFT JOIN sach s ON s.ma_sach = r.ma_sach
     LEFT JOIN phieu_muon p ON p.ma_phieu_muon = r.ma_phieu_muon
     ORDER BY FIELD(r.trang_thai, 'cho_duyet', 'da_duyet', 'tu_choi'),
              r.ngay_yc ASC, r.ma_yc_tra ASC"
);
$labels = [
    'cho_duyet' => ['warning text-dark', 'Chờ duyệt'],
    'da_duyet' => ['success', 'Đã duyệt'],
    'tu_choi' => ['danger', 'Từ chối'],
];
?>
<!doctype html>
<html lang="vi">
<head>
    <?php include __DIR__ . '/../phieu_muon_sach/partials/head.php'; ?>
    <title>Duyệt yêu cầu trả | Thư viện</title>
    <link href="https://cdn.jsdelivr.net/npm/bootstrap@5.3.3/dist/css/bootstrap.min.css" rel="stylesheet">
    <link
        rel="stylesheet"
        href="/tvs/assests/css/pages/thuthu-yeu-cau-tra-index.css?v=<?= filemtime(__DIR__ . '/../../assests/css/pages/thuthu-yeu-cau-tra-index.css') ?>"
    >
</head>
<body class="return-request-page">
    <div class="container">
        <?php include __DIR__ . '/../phieu_muon_sach/partials/navbar.php'; ?>
        <main class="mt-4">
            <h1 class="h3 mb-3">Yêu cầu trả sách</h1>
            <?php if ($notice): ?>
                <div class="alert alert-<?= htmlspecialchars($notice['type'], ENT_QUOTES, 'UTF-8') ?>" role="alert">
                    <?= htmlspecialchars($notice['text'], ENT_QUOTES, 'UTF-8') ?>
                </div>
            <?php endif; ?>
            <?php if ($requests->num_rows > 0): ?>
                <div class="table-responsive">
                    <table class="table table-bordered table-hover align-middle">
                        <thead class="table-primary">
                            <tr>
                                <th>Mã yêu cầu</th>
                                <th>Độc giả</th>
                                <th>Phiếu mượn</th>
                                <th>Sách</th>
                                <th>Hạn trả</th>
                                <th>Ngày gửi</th>
                                <th>Trạng thái</th>
                                <th>Thao tác</th>
                            </tr>
                        </thead>
                        <tbody>
                            <?php while ($request = $requests->fetch_assoc()):
                                $status = $labels[$request['trang_thai']] ?? ['secondary', $request['trang_thai']];
                            ?>
                            <tr>
                                <td><?= (int)$request['ma_yc_tra'] ?></td>
                                <td><?= htmlspecialchars($request['ho_ten'] ?? '-', ENT_QUOTES, 'UTF-8') ?>
                                    <?php if ($request['ma_the']): ?><br><small><?= htmlspecialchars($request['ma_the'], ENT_QUOTES, 'UTF-8') ?></small><?php endif; ?>
                                </td>
                                <td><?= (int)$request['ma_phieu_muon'] ?></td>
                                <td><?= htmlspecialchars($request['ten_sach'] ?? '-', ENT_QUOTES, 'UTF-8') ?></td>
                                <td><?= $request['han_tra'] ? date('d/m/Y', strtotime($request['han_tra'])) : '-' ?></td>
                                <td><?= date('d/m/Y H:i', strtotime($request['ngay_yc'])) ?></td>
                                <td><span class="badge bg-<?= $status[0] ?>"><?= htmlspecialchars($status[1], ENT_QUOTES, 'UTF-8') ?></span></td>
                                <td>
                                    <?php if ($request['trang_thai'] === 'cho_duyet'): ?>
                                        <form action="action.php" method="post" class="d-inline" onsubmit="return confirm('Xác nhận đã nhận sách trả?')">
                                            <input type="hidden" name="csrf_token" value="<?= htmlspecialchars($csrfToken, ENT_QUOTES, 'UTF-8') ?>">
                                            <input type="hidden" name="ma_yc_tra" value="<?= (int)$request['ma_yc_tra'] ?>">
                                            <button type="submit" name="action" value="approve" class="btn btn-sm btn-success">Xác nhận trả</button>
                                            <button type="submit" name="action" value="reject" class="btn btn-sm btn-outline-danger" onclick="return confirm('Từ chối yêu cầu trả này?')">Từ chối</button>
                                        </form>
                                    <?php else: ?>
                                        <span class="text-muted">Đã xử lý</span>
                                    <?php endif; ?>
                                </td>
                            </tr>
                            <?php endwhile; ?>
                        </tbody>
                    </table>
                </div>
            <?php else: ?>
                <p class="text-secondary">Chưa có yêu cầu trả sách.</p>
            <?php endif; ?>
        </main>
    </div>
    <script src="https://cdn.jsdelivr.net/npm/bootstrap@5.3.3/dist/js/bootstrap.bundle.min.js"></script>
</body>
</html>

