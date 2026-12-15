<?php
require_once __DIR__ . '/../../../auth.php';
require_admin();
?>
<nav class="navbar navbar-expand-sm navbar-dark navbar-custom">
    <div class="container-fluid">
            <button class="navbar-toggler" type="button" data-bs-toggle="collapse" data-bs-target="#collapsibleNavbar" aria-controls="collapsibleNavbar" aria-expanded="false" aria-label="Mở menu">
            <span class="navbar-toggler-icon"></span>
        </button>
        <div class="collapse navbar-collapse" id="collapsibleNavbar">
            <ul class="navbar-nav">
                <li class="nav-item"><a class="nav-link" href="/tvs/admin/index.php">Trang quản trị</a></li>
                <li class="nav-item"><a class="nav-link" href="/tvs/admin/books.php">Quản lý sách</a></li>
                <li class="nav-item"><a class="nav-link" href="/tvs/admin/the_loai/index.php">Thể loại</a></li>
                <li class="nav-item"><a class="nav-link" href="/tvs/thuthu/index.php">Khu vực thủ thư</a></li>
            </ul>
        </div>
    </div>
</nav>
