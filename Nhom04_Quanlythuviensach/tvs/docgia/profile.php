<?php
require_once __DIR__ . '/../auth.php';
require_tvsdocgia_access();
$isAdmin = ($_SESSION['user']['vai_tro'] ?? '') === 'quan_tri';
require_once __DIR__ . '/db_connect.php';

$accountId = (int)($_SESSION['user']['ma_nguoi_dung'] ?? 0);
$reader = null;
$activeLoans = [];
$error = '';
$isVirtual = false;

try {
    $conn->query(
        "CREATE TABLE IF NOT EXISTS nguoi_dung_doc_gia (
            ma_nguoi_dung BIGINT UNSIGNED NOT NULL PRIMARY KEY,
            ma_doc_gia INT NOT NULL UNIQUE
        ) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4"
    );

    $readerStmt = $conn->prepare(
        'SELECT d.ma_doc_gia, d.ma_the, d.ho_ten, d.so_dien_thoai,
                d.dia_chi, d.ngay_het_han, d.trang_thai
         FROM nguoi_dung_doc_gia m
         JOIN doc_gia d ON d.ma_doc_gia = m.ma_doc_gia
         WHERE m.ma_nguoi_dung = ?
         LIMIT 1'
    );
    $readerStmt->bind_param('i', $accountId);
    $readerStmt->execute();
    $reader = $readerStmt->get_result()->fetch_assoc() ?: null;
    $readerStmt->close();

    if ($reader) {
        $readerId = (int)$reader['ma_doc_gia'];
        $loanStmt = $conn->prepare(
            "SELECT p.ma_phieu_muon, p.ngay_muon, p.han_tra,
                    c.ma_sach, s.ten_sach
             FROM phieu_muon p
             JOIN chi_tiet_muon c ON c.ma_phieu_muon = p.ma_phieu_muon
             LEFT JOIN sach s ON s.ma_sach = c.ma_sach
             WHERE p.ma_doc_gia = ? AND c.trang_thai = 'dang_muon'
             ORDER BY p.han_tra ASC, p.ma_phieu_muon DESC"
        );
        $loanStmt->bind_param('i', $readerId);
        $loanStmt->execute();
        $loanResult = $loanStmt->get_result();
        $today = new DateTimeImmutable('today');

        while ($loan = $loanResult->fetch_assoc()) {
            $loan['days_overdue'] = 0;
            if (!empty($loan['han_tra'])) {
                $dueDate = new DateTimeImmutable($loan['han_tra']);
                if ($dueDate < $today) {
                    $loan['days_overdue'] = (int)$dueDate->diff($today)->format('%a');
                }
            }
            $activeLoans[] = $loan;
        }
        $loanStmt->close();
    }

    if (!$reader && $isAdmin) {
        $today = new DateTimeImmutable('today');
        $reader = [
            'ma_doc_gia' => null,
            'ma_the' => 'TVS-MAU-ADMIN',
            'ho_ten' => 'Độc giả mẫu Admin',
            'so_dien_thoai' => '0900000000',
            'dia_chi' => 'Thông tin mô phỏng',
            'ngay_het_han' => $today->modify('+1 year')->format('Y-m-d'),
            'trang_thai' => 'hoat_dong',
        ];
        $activeLoans = [
            [
                'ma_phieu_muon' => null,
                'ma_sach' => null,
                'ten_sach' => 'Những Tấm Lòng Cao Cả',
                'ngay_muon' => $today->modify('-7 days')->format('Y-m-d'),
                'han_tra' => $today->modify('+7 days')->format('Y-m-d'),
                'days_overdue' => 0,
            ],
            [
                'ma_phieu_muon' => null,
                'ma_sach' => null,
                'ten_sach' => 'Đắc Nhân Tâm',
                'ngay_muon' => $today->modify('-18 days')->format('Y-m-d'),
                'han_tra' => $today->modify('-3 days')->format('Y-m-d'),
                'days_overdue' => 3,
            ],
        ];
        $isVirtual = true;
    }
} catch (Throwable $e) {
    error_log('[reader-profile] Không thể tải hồ sơ độc giả: ' . $e->getMessage());
    $error = 'Không thể tải hồ sơ lúc này. Vui lòng thử lại sau.';
}

$overdueCount = count(array_filter(
    $activeLoans,
    static fn (array $loan): bool => (int)$loan['days_overdue'] > 0
));

function readerProfileEscape($value): string
{
    return htmlspecialchars((string)$value, ENT_QUOTES, 'UTF-8');
}

function readerProfileDate($value): string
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
    <?php include __DIR__ . '/partials/head.php'; ?>
    <title><?= $isVirtual ? 'Hồ sơ mẫu Admin' : 'Hồ sơ của tôi' ?> | TVS</title>
    <link rel="stylesheet" href="/tvs/assests/css/pages/docgia-index.css">
    <link
        rel="stylesheet"
        href="/tvs/assests/css/pages/docgia-profile.css?v=<?= filemtime(__DIR__ . '/../assests/css/pages/docgia-profile.css') ?>"
    >
</head>
<body class="reader-shell">
    <?php include __DIR__ . '/partials/navbar.php'; ?>
    <main class="reader-profile-main">
        <header class="reader-profile-heading">
            <div>
                <p class="reader-kicker">THÔNG TIN TÀI KHOẢN</p>
                <h1><?= $isVirtual ? 'Hồ sơ mẫu Admin' : 'Hồ sơ của tôi' ?></h1>
                <p><?= $isVirtual ? 'Thông tin minh họa để xem thử khu vực độc giả.' : 'Thông tin thẻ và tình trạng mượn sách của bạn.' ?></p>
            </div>
            <?php if ($reader && !$isVirtual): ?>
                <a class="reader-history-link" href="/tvs/docgia/history.php">Xem lịch sử mượn</a>
            <?php endif; ?>
        </header>

        <?php if ($isVirtual): ?>
            <div class="reader-profile-message is-demo" role="status">
                <strong>DỮ LIỆU MÔ PHỎNG</strong>
                <span>Hồ sơ và các khoản mượn bên dưới chỉ để minh họa, không tạo thẻ thật và không được lưu vào cơ sở dữ liệu.</span>
            </div>
        <?php endif; ?>

        <?php if ($error !== ''): ?>
            <div class="reader-profile-message is-error" role="alert"><?= readerProfileEscape($error) ?></div>
        <?php elseif (!$reader): ?>
            <section class="reader-profile-empty">
                <h2>Tài khoản chưa có hồ sơ độc giả</h2>
                <p>Vui lòng liên hệ thư viện để kiểm tra liên kết thẻ của bạn.</p>
            </section>
        <?php else: ?>
            <section class="reader-profile-card" aria-labelledby="readerProfileName">
                <div class="profile-card-top">
                    <div>
                        <p class="reader-kicker">THẺ THƯ VIỆN</p>
                        <h2 id="readerProfileName"><?= readerProfileEscape($reader['ho_ten']) ?></h2>
                    </div>
                    <span class="reader-card-status <?= $reader['trang_thai'] === 'hoat_dong' ? 'is-active' : 'is-locked' ?>">
                        <?= $reader['trang_thai'] === 'hoat_dong' ? 'Đang hoạt động' : 'Bị khóa' ?>
                    </span>
                </div>
                <div class="reader-card-code">
                    <span>Mã thẻ</span>
                    <strong><?= readerProfileEscape($reader['ma_the']) ?></strong>
                </div>
                <div class="reader-profile-fields">
                    <div><span>Mã độc giả</span><strong><?= $isVirtual ? 'Hồ sơ mẫu' : '#' . (int)$reader['ma_doc_gia'] ?></strong></div>
                    <div><span>Số điện thoại</span><strong><?= readerProfileEscape($reader['so_dien_thoai'] ?: 'Chưa cập nhật') ?></strong></div>
                    <div><span>Địa chỉ</span><strong><?= readerProfileEscape($reader['dia_chi'] ?: 'Chưa cập nhật') ?></strong></div>
                    <div><span>Thẻ hết hạn</span><strong><?= readerProfileDate($reader['ngay_het_han']) ?></strong></div>
                </div>
            </section>

            <section class="reader-profile-stats" aria-label="Tình trạng mượn sách">
                <article class="reader-profile-stat">
                    <span>Đang mượn</span>
                    <strong><?= count($activeLoans) ?></strong>
                    <small>cuốn sách</small>
                </article>
                <article class="reader-profile-stat <?= $overdueCount > 0 ? 'is-overdue' : '' ?>">
                    <span>Quá hạn</span>
                    <strong><?= $overdueCount ?></strong>
                    <small>cuốn sách</small>
                </article>
            </section>

            <section class="reader-profile-loans" aria-labelledby="myLoansTitle">
                <div class="profile-loans-heading">
                    <div>
                        <p class="reader-kicker">THEO DÕI MƯỢN TRẢ</p>
                        <h2 id="myLoansTitle">Sách tôi đang mượn</h2>
                    </div>
                    <?php if ($overdueCount > 0): ?>
                        <span class="profile-overdue-notice"><?= $overdueCount ?> sách đã quá hạn</span>
                    <?php endif; ?>
                </div>
                <?php if ($activeLoans): ?>
                    <div class="profile-loan-list">
                        <?php foreach ($activeLoans as $loan): ?>
                            <article class="profile-loan-item <?= (int)$loan['days_overdue'] > 0 ? 'is-overdue' : '' ?>">
                                <div class="profile-loan-book">
                                    <span class="profile-book-mark" aria-hidden="true">TVS</span>
                                    <div>
                                        <strong><?= readerProfileEscape($loan['ten_sach'] ?: 'Sách không còn trong danh mục') ?></strong>
                                        <small>
                                            <?php if ($isVirtual): ?>
                                                Khoản mượn minh họa
                                            <?php else: ?>
                                                Mã sách <?= (int)$loan['ma_sach'] ?> · Phiếu #<?= (int)$loan['ma_phieu_muon'] ?>
                                            <?php endif; ?>
                                        </small>
                                    </div>
                                </div>
                                <div class="profile-loan-date">
                                    <span>Ngày mượn</span>
                                    <strong><?= readerProfileDate($loan['ngay_muon']) ?></strong>
                                </div>
                                <div class="profile-loan-date">
                                    <span>Hạn trả</span>
                                    <strong><?= readerProfileDate($loan['han_tra']) ?></strong>
                                </div>
                                <div class="profile-loan-state">
                                    <?php if ((int)$loan['days_overdue'] > 0): ?>
                                        <span class="profile-overdue"><?= (int)$loan['days_overdue'] ?> ngày quá hạn</span>
                                    <?php else: ?>
                                        <span class="profile-current">Đang mượn</span>
                                    <?php endif; ?>
                                </div>
                            </article>
                        <?php endforeach; ?>
                    </div>
                <?php else: ?>
                    <p class="reader-profile-empty-loans">Bạn hiện không có sách đang mượn.</p>
                <?php endif; ?>
            </section>
        <?php endif; ?>
    </main>
</body>
</html>
