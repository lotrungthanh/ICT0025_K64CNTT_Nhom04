<?php
require_once __DIR__ . '/../auth.php';
require_thuthu_access();
require_once __DIR__ . '/../../db_connect.php';
require_once __DIR__ . '/../../partials/borrow_request_helpers.php';

ensureBorrowRequestSchema($conn);

$csrfToken = $_SESSION['csrf_request_queue'] ?? bin2hex(random_bytes(32));
$_SESSION['csrf_request_queue'] = $csrfToken;
$notice = $_SESSION['borrow_queue_notice'] ?? null;
unset($_SESSION['borrow_queue_notice']);

$requests = $conn->query(
    "SELECT r.ma_yc_muon, r.ma_doc_gia, r.ma_sach, r.ngay_yc, r.han_tra_yc,
            r.trang_thai, r.che_do_duyet, r.ma_phieu_muon,
            d.ma_the, d.ho_ten, s.ten_sach, s.so_ban_con
     FROM yeu_cau_muon r
     LEFT JOIN doc_gia d ON d.ma_doc_gia = r.ma_doc_gia
     LEFT JOIN sach s ON s.ma_sach = r.ma_sach
     ORDER BY FIELD(r.trang_thai, 'cho_duyet', 'da_duyet', 'tu_choi'),
              r.ngay_yc ASC, r.ma_yc_muon ASC"
);
$statusLabels = [
    'cho_duyet' => ['warning text-dark', 'Chờ duyệt'],
    'da_duyet' => ['success', 'Đã duyệt'],
    'tu_choi' => ['danger', 'Từ chối'],
];
$isAdmin = ($_SESSION['user']['vai_tro'] ?? '') === 'quan_tri';
?>
<!doctype html>
<html lang="vi">
<head>
    <?php include __DIR__ . '/../phieu_muon_sach/partials/head.php'; ?>
    <title>Duyệt yêu cầu mượn | Thư viện</title>
    <link
        rel="stylesheet"
        href="/tvs/assests/css/pages/thuthu-yeu-cau-muon-index.css?v=<?= filemtime(__DIR__ . '/../../assests/css/pages/thuthu-yeu-cau-muon-index.css') ?>"
    >
</head>
<body class="borrow-queue-page">
    <main class="borrow-queue-shell">
        <header class="queue-topbar">
            <a class="queue-brand" href="<?= $isAdmin ? '/tvs/admin/index.php' : '/tvs/thuthu/index.php' ?>">
                <span class="queue-brand-mark">TVS</span>
                <span>THƯ VIỆN</span>
            </a>
            <div class="queue-account">
                <span class="queue-role"><?= $isAdmin ? 'QUẢN TRỊ' : 'THỦ THƯ' ?></span>
                <a class="queue-home-link" href="<?= $isAdmin ? '/tvs/admin/index.php' : '/tvs/thuthu/index.php' ?>"><?= $isAdmin ? 'Trang quản trị' : 'Trang chủ thủ thư' ?></a>
                <a class="queue-logout" href="/tvs/logout.php">Đăng xuất</a>
            </div>
        </header>

        <section class="queue-heading">
            <p class="queue-eyebrow">QUẢN LÝ MƯỢN SÁCH</p>
            <h1>Yêu cầu mượn sách</h1>
            <p>Duyệt từng yêu cầu hoặc xử lý cùng lúc các yêu cầu đang chờ có sách trong kho.</p>
        </section>

        <form action="action.php" method="post" class="queue-bulk-action" onsubmit="return confirm('Tự động duyệt tất cả yêu cầu đang chờ có sách trong kho?')">
            <input type="hidden" name="csrf_token" value="<?= htmlspecialchars($csrfToken, ENT_QUOTES, 'UTF-8') ?>">
            <input type="hidden" name="action" value="auto_approve_available">
            <button type="submit" class="queue-button queue-auto">Tự động duyệt yêu cầu còn sách</button>
        </form>

        <?php if ($notice): ?>
            <div class="queue-notice queue-notice-<?= htmlspecialchars($notice['type'], ENT_QUOTES, 'UTF-8') ?>" role="alert">
                <?= htmlspecialchars($notice['text'], ENT_QUOTES, 'UTF-8') ?>
            </div>
        <?php endif; ?>

        <?php if ($requests->num_rows > 0): ?>
            <section class="queue-card" aria-label="Danh sách yêu cầu mượn">
                <div class="queue-table-wrap">
                    <table class="table table-hover align-middle queue-table">
                        <thead>
                            <tr>
                                <th>Mã yêu cầu</th>
                                <th>Độc giả</th>
                                <th>Sách</th>
                                <th>Ngày yêu cầu</th>
                                <th>Tồn kho</th>
                                <th>Trạng thái</th>
                                <th>Phiếu mượn</th>
                                <th>Thao tác</th>
                            </tr>
                        </thead>
                        <tbody>
                            <?php while ($request = $requests->fetch_assoc()): ?>
                                <?php
                                $status = $statusLabels[$request['trang_thai']] ?? ['secondary', $request['trang_thai']];
                                ?>
                                <tr>
                                    <td class="request-id">#<?= (int)$request['ma_yc_muon'] ?></td>
                                    <td>
                                        <strong><?= htmlspecialchars($request['ho_ten'] ?? 'Không tìm thấy độc giả', ENT_QUOTES, 'UTF-8') ?></strong>
                                        <?php if ($request['ma_the']): ?>
                                            <br><small><?= htmlspecialchars($request['ma_the'], ENT_QUOTES, 'UTF-8') ?></small>
                                        <?php endif; ?>
                                    </td>
                                    <td><?= htmlspecialchars($request['ten_sach'] ?? 'Không tìm thấy sách', ENT_QUOTES, 'UTF-8') ?></td>
                                    <td><?= $request['ngay_yc'] ? date('d/m/Y H:i', strtotime($request['ngay_yc'])) : '-' ?></td>
                                    <td><?= $request['so_ban_con'] === null ? '-' : (int)$request['so_ban_con'] ?></td>
                                    <td><span class="badge bg-<?= $status[0] ?>"><?= htmlspecialchars($status[1], ENT_QUOTES, 'UTF-8') ?></span></td>
                                    <td><?= $request['ma_phieu_muon'] ? '#' . (int)$request['ma_phieu_muon'] : '-' ?></td>
                                    <td>
                                        <?php if ($request['trang_thai'] === 'cho_duyet'): ?>
                                            <form action="action.php" method="post" class="queue-actions">
                                                <input type="hidden" name="csrf_token" value="<?= htmlspecialchars($csrfToken, ENT_QUOTES, 'UTF-8') ?>">
                                                <input type="hidden" name="ma_yc_muon" value="<?= (int)$request['ma_yc_muon'] ?>">
                                                <button class="queue-button queue-approve" name="action" value="approve">Duyệt</button>
                                                <button class="queue-button queue-reject" name="action" value="reject" onclick="return confirm('Từ chối yêu cầu này?')">Từ chối</button>
                                            </form>
                                        <?php else: ?>
                                            <span class="queue-processed">Đã xử lý</span>
                                        <?php endif; ?>
                                    </td>
                                </tr>
                            <?php endwhile; ?>
                        </tbody>
                    </table>
                </div>
            </section>
        <?php else: ?>
            <section class="queue-card queue-empty">
                <span class="empty-mark" aria-hidden="true">✓</span>
                <h2>Chưa có yêu cầu mượn</h2>
                <p>Các yêu cầu mới sẽ xuất hiện tại đây để bạn xử lý.</p>
            </section>
        <?php endif; ?>
    </main>
</body>
</html>

