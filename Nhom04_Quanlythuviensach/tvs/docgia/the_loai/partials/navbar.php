<?php
require_once __DIR__ . '/../../../auth.php';
require_tvsdocgia_access();
?>
<nav class="navbar navbar-expand-sm bg-success navbar-dark">
    <div class="container-fluid">
            <button class="navbar-toggler" type="button" data-bs-toggle="collapse" data-bs-target="#collapsibleNavbar" aria-controls="collapsibleNavbar" aria-expanded="false" aria-label="Mở menu">
            <span class="navbar-toggler-icon"></span>
        </button>
        <div class="collapse navbar-collapse" id="collapsibleNavbar">
            <ul class="navbar-nav">
                <li class="nav-item"><a class="nav-link" href="/tvs/docgia/index.php">Trang chủ</a></li>
                <li class="nav-item"><a class="nav-link" href="/tvs/docgia/history.php">Lịch sử mượn</a></li>
                <li class="nav-item"><a class="nav-link" href="/tvs/docgia/the_loai/index.php">Thể loại</a></li>
                <li class="nav-item"><a class="nav-link" href="/tvs/logout.php">Đăng xuất</a></li>
              
            </ul>
        </div>
    </div>
</nav>
