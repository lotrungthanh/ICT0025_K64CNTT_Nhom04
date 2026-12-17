<?php require_once __DIR__ . '/../auth.php'; ?>
<nav class="navbar navbar-expand-sm navbar-dark navbar-custom">
    <div class="container-fluid">
        <button class="navbar-toggler" type="button" data-bs-toggle="collapse" data-bs-target="#collapsibleNavbar"
            aria-controls="collapsibleNavbar" aria-expanded="false" aria-label="Mở menu">
            <span class="navbar-toggler-icon"></span>
        </button>
        <div class="collapse navbar-collapse" id="collapsibleNavbar">
            <ul class="navbar-nav">
                <li class="nav-item"><a class="nav-link" href="/tvs/index.php">Trang chủ</a></li>
                <?php if (in_array($_SESSION['user']['vai_tro'] ?? '', ['doc_gia', 'quan_tri'], true)): ?>
                <li class="nav-item"><a class="nav-link" href="/tvs/docgia/index.php">Khu vực độc giả</a></li>
                <?php endif; ?>
                <?php if (in_array($_SESSION['user']['vai_tro'] ?? '', ['quan_tri', 'thu_thu'], true)): ?>
                <?php if (($_SESSION['user']['vai_tro'] ?? '') === 'quan_tri'): ?>
                <li class="nav-item"><a class="nav-link" href="/tvs/admin/books.php">Quản lý sách</a></li>
                <li class="nav-item"><a class="nav-link" href="/tvs/admin/the_loai/index.php">Quản lý thể loại</a></li>
                <?php endif; ?>
                <li class="nav-item"><a class="nav-link" href="/tvs/thuthu/docgia1/index.php">Quản lý độc giả</a></li>
                <li class="nav-item"><a class="nav-link" href="/tvs/thuthu/phieu_muon_sach/index.php">Phiếu mượn
                        sách</a></li>
                <li class="nav-item"><a class="nav-link" href="/tvs/thuthu/yeu_cau_muon/index.php">Duyệt yêu cầu
                        mượn</a></li>
                <li class="nav-item"><a class="nav-link" href="/tvs/thuthu/yeu_cau_tra/index.php">Duyệt yêu cầu trả</a>
                </li>
                <?php endif; ?>
                <li class="nav-item"><span
                        class="nav-link"><?= htmlspecialchars($_SESSION['user']['ho_ten'] ?: $_SESSION['user']['ten_dang_nhap'], ENT_QUOTES, 'UTF-8') ?>
                        (<?= htmlspecialchars($_SESSION['user']['vai_tro'], ENT_QUOTES, 'UTF-8') ?>)</span></li>
                <li class="nav-item">
                    <form method="post" action="/tvs/logout.php" class="d-inline">
                        <input type="hidden" name="csrf_token"
                            value="<?= htmlspecialchars(csrf_token(), ENT_QUOTES, 'UTF-8') ?>">
                        <button type="submit" class="nav-link border-0 bg-transparent">Đăng xuất</button>
                    </form>
                </li>
            </ul>
        </div>
    </div>
</nav>