<?php
require_once __DIR__ . '/../auth.php';
?>
<nav class="navbar navbar-expand-sm navbar-dark navbar-custom">
    <div class="container-fluid">
        <button class="navbar-toggler" type="button" data-bs-toggle="collapse" data-bs-target="#adminNavbar" aria-controls="adminNavbar" aria-expanded="false" aria-label="Mở menu">
            <span class="navbar-toggler-icon"></span>
        </button>
        <div class="collapse navbar-collapse" id="adminNavbar">
            <ul class="navbar-nav">
                <li class="nav-item"><a class="nav-link" href="/tvs/admin/index.php">Trang quản trị</a></li>
                <li class="nav-item"><a class="nav-link" href="/tvs/admin/books.php">Quản lý sách</a></li>
                <li class="nav-item"><a class="nav-link" href="/tvs/admin/the_loai/index.php">Thể loại</a></li>
                <li class="nav-item"><a class="nav-link" href="/tvs/admin/phan_quyen.php">Phân quyền</a></li>
                <li class="nav-item"><a class="nav-link" href="/tvs/thuthu/index.php">Khu vực thủ thư</a></li>
                <li class="nav-item"><a class="nav-link" href="/tvs/thuthu/sach.php">Xem và sửa sách</a></li>
                <li class="nav-item"><a class="nav-link" href="/tvs/thuthu/baocao.php">Thống kê và báo cáo</a></li>
                <li class="nav-item">
                    <form method="post" action="/tvs/logout.php" class="d-inline">
                        <input type="hidden" name="csrf_token" value="<?= htmlspecialchars(csrf_token(), ENT_QUOTES, 'UTF-8') ?>">
                        <button type="submit" class="nav-link border-0 bg-transparent">Đăng xuất</button>
                    </form>
                </li>
            </ul>
        </div>
    </div>
</nav>
