<?php
require_once __DIR__ . '/auth.php';
?>
<!doctype html>
<html lang="vi">
<head>
    <?php include __DIR__ . '/../partials/head.php'; ?>
    <title>Trang Chủ | Thư viện</title>
    <link
        rel="stylesheet"
        href="/tvs/assests/css/pages/thuthu-index.css?v=<?= filemtime(__DIR__ . '/../assests/css/pages/thuthu-index.css') ?>"
    >
</head>
<body class="librarian-home">
    <main class="librarian-shell">
        <header class="librarian-topbar">
            <a class="librarian-brand" href="/tvs/thuthu/index.php">
                <span class="brand-mark">TVS</span>
                <span>THƯ VIỆN</span>
            </a>
            <div class="librarian-account">
                <span class="role-label">THỦ THƯ</span>
                <a class="librarian-logout" href="/tvs/logout.php">Đăng xuất</a>
            </div>
        </header>

        <section class="librarian-hero" aria-labelledby="librarianWelcome">
            <div class="hero-copy">
                <p class="hero-kicker">BẢNG ĐIỀU KHIỂN · TVS</p>
                <h1 id="librarianWelcome">Mỗi cuốn sách<br><span>đều có câu chuyện.</span></h1>
                <p class="hero-description">Quản lý độc giả, phiếu mượn và yêu cầu trả sách trong một không gian gọn gàng.</p>
                <a class="hero-link" href="/tvs/thuthu/yeu_cau_muon/index.php">
                    Xem yêu cầu mượn <span aria-hidden="true">→</span>
                </a>
            </div>
        </section>

        <section class="librarian-work" aria-labelledby="workTitle">
            <div class="work-heading">
                <div>
                    <p class="section-kicker">THAO TÁC NHANH</p>
                    <h2 id="workTitle">Công việc thư viện</h2>
                </div>
                <p>Chọn một mục để tiếp tục</p>
            </div>
            <nav class="librarian-actions" aria-label="Chức năng thủ thư">
                <a class="librarian-action" href="/tvs/thuthu/sach.php">
                    <span class="action-number">01</span>
                    <span class="action-copy"><strong>Quản lý sách</strong><small>Thêm, sửa và xóa đầu sách</small></span>
                    <span class="action-arrow" aria-hidden="true">↗</span>
                </a>
                <a class="librarian-action" href="/tvs/thuthu/docgia1/index.php">
                    <span class="action-number">02</span>
                    <span class="action-copy"><strong>Quản lý độc giả</strong><small>Tra cứu và cập nhật hồ sơ</small></span>
                    <span class="action-arrow" aria-hidden="true">↗</span>
                </a>
                <a class="librarian-action" href="/tvs/thuthu/phieu_muon_sach/index.php">
                    <span class="action-number">03</span>
                    <span class="action-copy"><strong>Lập phiếu mượn</strong><small>Tạo phiếu mượn sách mới</small></span>
                    <span class="action-arrow" aria-hidden="true">↗</span>
                </a>
                <a class="librarian-action" href="/tvs/thuthu/yeu_cau_muon/index.php">
                    <span class="action-number">04</span>
                    <span class="action-copy"><strong>Duyệt yêu cầu mượn</strong><small>Xem các yêu cầu đang chờ</small></span>
                    <span class="action-arrow" aria-hidden="true">↗</span>
                </a>
                <a class="librarian-action" href="/tvs/thuthu/yeu_cau_tra/index.php">
                    <span class="action-number">05</span>
                    <span class="action-copy"><strong>Duyệt yêu cầu trả</strong><small>Xác nhận sách được hoàn trả</small></span>
                    <span class="action-arrow" aria-hidden="true">↗</span>
                </a>
                <a class="librarian-action" href="/tvs/thuthu/baocao.php">
                    <span class="action-number">06</span>
                    <span class="action-copy"><strong>Thống kê và báo cáo</strong><small>Xem tổng sách và độc giả đang mượn</small></span>
                    <span class="action-arrow" aria-hidden="true">↗</span>
                </a>
            </nav>
        </section>

        <footer class="librarian-footer">TVS · Hệ thống quản lý thư viện</footer>
    </main>
</body>
</html>

