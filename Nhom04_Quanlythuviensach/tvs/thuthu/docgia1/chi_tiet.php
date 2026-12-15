<?php
require_once __DIR__ . '/../auth.php';
require_thuthu_access();
require_once __DIR__ . '/config.php';

$readerId = filter_input(INPUT_GET, 'id', FILTER_VALIDATE_INT);
if (!$readerId || $readerId < 1) {
    header('Location: index.php');
    exit;
}

$reader = null;
$activeLoans = [];
$error = '';

try {
    $readerStmt = $pdo->prepare(
        'SELECT ma_doc_gia, ma_the, ho_ten, so_dien_thoai, dia_chi, ngay_het_han, trang_thai
         FROM doc_gia
         WHERE ma_doc_gia = ?'
    );
    $readerStmt->execute([$readerId]);
    $reader = $readerStmt->fetch();

    if ($reader) {
        $loansStmt = $pdo->prepare(
            "SELECT p.ma_phieu_muon, p.ngay_muon, p.han_tra,
                    c.ma_sach, s.ten_sach
             FROM phieu_muon p
             JOIN chi_tiet_muon c ON c.ma_phieu_muon = p.ma_phieu_muon
             LEFT JOIN sach s ON s.ma_sach = c.ma_sach
             WHERE p.ma_doc_gia = ? AND c.trang_thai = 'dang_muon'
             ORDER BY p.han_tra ASC, p.ma_phieu_muon DESC"
        );
        $loansStmt->execute([$readerId]);
        $activeLoans = $loansStmt->fetchAll();

        $today = new DateTimeImmutable('today');
        foreach ($activeLoans as &$loan) {
            $loan['days_overdue'] = 0;
            if (!empty($loan['han_tra'])) {
                $dueDate = new DateTimeImmutable($loan['han_tra']);
                if ($dueDate < $today) {
                    $loan['days_overdue'] = (int)$dueDate->diff($today)->format('%a');
                }
            }
        }
        unset($loan);
    }
} catch (PDOException $e) {
    error_log('[reader-detail] Không thể tải hồ sơ độc giả: ' . $e->getMessage());
    $error = 'Không thể tải thông tin độc giả lúc này. Vui lòng thử lại sau.';
}

$overdueCount = count(array_filter(
    $activeLoans,
    static fn (array $loan): bool => (int)$loan['days_overdue'] > 0
));
$isAdmin = ($_SESSION['user']['vai_tro'] ?? '') === 'quan_tri';

function readerDetailEscape($value): string
{
    return htmlspecialchars((string)$value, ENT_QUOTES, 'UTF-8');
}

function readerDetailDate($value): string
{
    if (!$value) {
        return '-';
    }

    $timestamp = strtotime((string)$value);
    return $timestamp === false ? '-' : date('d/m/Y', $timestamp);
}
?>
<!doctype html>
<html lang="vi">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title>Hồ sơ độc giả | Thư viện</title>
    <link href="https://cdn.jsdelivr.net/npm/bootstrap@5.3.0/dist/css/bootstrap.min.css" rel="stylesheet">
    <link
        rel="stylesheet"
        href="/tvs/assests/css/pages/thuthu-docgia1-chi-tiet.css?v=<?= filemtime(__DIR__ . '/../../assests/css/pages/thuthu-docgia1-chi-tiet.css') ?>"
    >
</head>
<body class="reader-detail-page">
    <main class="reader-detail-shell">
        <header class="reader-detail-topbar">
            <a class="reader-detail-brand" href="<?= $isAdmin ? '/tvs/admin/index.php' : '/tvs/thuthu/index.php' ?>">
                <span class="reader-detail-mark">TVS</span>
                <span>THƯ VIỆN</span>
            </a>
            <a class="reader-detail-logout" href="/tvs/logout.php">Đăng xuất</a>
        </header>

        <div class="reader-detail-navigation">
            <a href="<?= $isAdmin ? '/tvs/admin/index.php' : '/tvs/thuthu/index.php' ?>">&larr; <?= $isAdmin ? 'Trang quản trị' : 'Trang chủ thủ thư' ?></a>
            <a href="index.php">&larr; Danh sách độc giả</a>
            <?php if ($reader): ?>
                <a href="lich_su.php?id=<?= (int)$reader['ma_doc_gia'] ?>">Lịch sử mượn</a>
            <?php endif; ?>
        </div>

        <?php if ($error !== ''): ?>
            <div class="alert alert-danger" role="alert"><?= readerDetailEscape($error) ?></div>
        <?php elseif (!$reader): ?>
            <section class="reader-detail-empty">
                <h1>Không tìm thấy độc giả</h1>
                <p>Hồ sơ này không tồn tại hoặc đã được gỡ khỏi hệ thống.</p>
                <a class="reader-detail-button" href="index.php">Quay lại danh sách</a>
            </section>
        <?php else: ?>
            <section class="reader-profile" aria-labelledby="readerName">
                <div class="reader-profile-heading">
                    <p class="reader-detail-eyebrow">HỒ SƠ ĐỘC GIẢ</p>
                    <span class="reader-status <?= $reader['trang_thai'] === 'hoat_dong' ? 'is-active' : 'is-locked' ?>">
                        <?= $reader['trang_thai'] === 'hoat_dong' ? 'Hoạt động' : 'Bị khóa' ?>
                    </span>
                </div>
                <h1 id="readerName"><?= readerDetailEscape($reader['ho_ten']) ?></h1>
                <p class="reader-card-number">Thẻ thư viện <strong><?= readerDetailEscape($reader['ma_the']) ?></strong></p>

                <div class="reader-profile-details">
                    <div><span>Mã độc giả</span><strong>#<?= (int)$reader['ma_doc_gia'] ?></strong></div>
                    <div><span>Số điện thoại</span><strong><?= readerDetailEscape($reader['so_dien_thoai'] ?: 'Chưa cập nhật') ?></strong></div>
                    <div><span>Địa chỉ</span><strong><?= readerDetailEscape($reader['dia_chi'] ?: 'Chưa cập nhật') ?></strong></div>
                    <div><span>Thẻ hết hạn</span><strong><?= readerDetailDate($reader['ngay_het_han']) ?></strong></div>
                </div>
            </section>

            <section class="reader-loan-summary" aria-label="Tóm tắt tình trạng mượn">
                <article class="summary-card">
                    <span>Đang mượn</span>
                    <strong><?= count($activeLoans) ?></strong>
                    <small>cuốn sách</small>
                </article>
                <article class="summary-card <?= $overdueCount > 0 ? 'summary-overdue' : '' ?>">
                    <span>Quá hạn</span>
                    <strong><?= $overdueCount ?></strong>
                    <small>cuốn sách</small>
                </article>
            </section>

            <section class="reader-active-loans" aria-labelledby="activeLoansTitle">
                <div class="reader-section-heading">
                    <div>
                        <p class="reader-detail-eyebrow">THEO DÕI MƯỢN TRẢ</p>
                        <h2 id="activeLoansTitle">Sách đang mượn</h2>
                    </div>
                    <?php if ($overdueCount > 0): ?>
                        <span class="overdue-notice"><?= $overdueCount ?> sách cần xử lý quá hạn</span>
                    <?php endif; ?>
                </div>

                <?php if ($activeLoans): ?>
                    <div class="active-loan-list">
                        <?php foreach ($activeLoans as $loan): ?>
                            <article class="active-loan-item <?= (int)$loan['days_overdue'] > 0 ? 'is-overdue' : '' ?>">
                                <div class="active-loan-book">
                                    <span class="loan-book-mark" aria-hidden="true">S</span>
                                    <div>
                                        <strong><?= readerDetailEscape($loan['ten_sach'] ?: 'Sách không còn trong danh mục') ?></strong>
                                        <small>Mã sách <?= (int)$loan['ma_sach'] ?> · Phiếu #<?= (int)$loan['ma_phieu_muon'] ?></small>
                                    </div>
                                </div>
                                <div class="loan-date">
                                    <span>Ngày mượn</span>
                                    <strong><?= readerDetailDate($loan['ngay_muon']) ?></strong>
                                </div>
                                <div class="loan-date">
                                    <span>Hạn trả</span>
                                    <strong><?= readerDetailDate($loan['han_tra']) ?></strong>
                                </div>
                                <div class="loan-state">
                                    <?php if ((int)$loan['days_overdue'] > 0): ?>
                                        <span class="loan-overdue"><?= (int)$loan['days_overdue'] ?> ngày quá hạn</span>
                                    <?php else: ?>
                                        <span class="loan-current">Đang mượn</span>
                                    <?php endif; ?>
                                </div>
                            </article>
                        <?php endforeach; ?>
                    </div>
                <?php else: ?>
                    <div class="reader-no-loans">Độc giả hiện không có sách đang mượn.</div>
                <?php endif; ?>
            </section>
        <?php endif; ?>
    </main>
</body>
</html>
