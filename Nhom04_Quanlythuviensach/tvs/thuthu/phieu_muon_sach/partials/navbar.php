<?php
require_once __DIR__ . '/../../auth.php';
?>
<nav class="navbar navbar-expand-sm navbar-dark navbar-custom">
    <div class="container-fluid">
        <a class="navbar-brand" href="/tvs/thuthu/index.php">← Trang chủ thủ thư</a>
        <button class="navbar-toggler" type="button" data-bs-toggle="collapse" data-bs-target="#collapsibleNavbar" aria-controls="collapsibleNavbar" aria-expanded="false" aria-label="Mở menu">
            <span class="navbar-toggler-icon"></span>
        </button>
        <div class="collapse navbar-collapse" id="collapsibleNavbar">
            <ul class="navbar-nav">
                <?php if (($_SESSION['user']['vai_tro'] ?? '') === 'quan_tri'): ?>
                <li class="nav-item"><a class="nav-link" href="/tvs/admin/books.php">Quản lý sách</a></li>
                <li class="nav-item"><a class="nav-link" href="/tvs/admin/the_loai/index.php">Quản lý thể loại</a></li>
                <?php endif; ?>
                <li class="nav-item"><a class="nav-link" href="/tvs/thuthu/docgia1/index.php">Quản lý độc giả</a></li>
                <li class="nav-item"><a class="nav-link" href="/tvs/thuthu/phieu_muon_sach/index.php">Lập phiếu mượn</a></li>
                <li class="nav-item"><a class="nav-link" href="/tvs/thuthu/yeu_cau_muon/index.php">Duyệt yêu cầu</a></li>
                <li class="nav-item"><a class="nav-link" href="/tvs/thuthu/yeu_cau_tra/index.php">Duyệt trả sách</a></li>
                <?php if (($_SESSION['user']['vai_tro'] ?? '') === 'quan_tri'): ?>
                <li class="nav-item"><a class="nav-link" href="/tvs/docgia/index.php">Khu vực độc giả</a></li>
                <?php endif; ?>
                <li class="nav-item"><a class="nav-link" href="/tvs/logout.php">Đăng xuất</a></li>
            </ul>
        </div>
    </div>
</nav>
