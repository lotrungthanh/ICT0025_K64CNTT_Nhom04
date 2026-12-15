<?php
require_once __DIR__ . '/../../auth.php';
require_tvsdocgia_access();
?>
<nav class="reader-nav">
    <div class="reader-nav-inner">
        <a class="reader-brand" href="/tvs/docgia/index.php">
            <span class="reader-brand-mark">TV</span>
            <span>THƯ VIỆN ÁNH BẠC</span>
        </a>
        <button class="reader-menu-toggle" type="button" aria-expanded="false" aria-controls="readerNavLinks">Menu</button>
        <div class="reader-nav-links" id="readerNavLinks">
            <a href="/tvs/docgia/index.php">Kho sách</a>
            <a href="/tvs/docgia/the_loai/index.php">Thể loại</a>
            <?php if (($_SESSION['user']['vai_tro'] ?? '') === 'doc_gia'): ?>
                <a href="/tvs/docgia/requests.php">Yêu cầu</a>
                <a href="/tvs/docgia/history.php">Lịch sử</a>
                <a href="/tvs/docgia/profile.php">Hồ sơ của tôi</a>
            <?php elseif (($_SESSION['user']['vai_tro'] ?? '') === 'quan_tri'): ?>
                <a href="/tvs/docgia/profile.php">Hồ sơ mẫu</a>
            <?php endif; ?>
            <a class="reader-logout" href="/tvs/logout.php">Đăng xuất</a>
        </div>
    </div>
</nav>
<script>
    document.querySelector('.reader-menu-toggle')?.addEventListener('click', function () {
        const links = document.getElementById('readerNavLinks');
        const open = links.classList.toggle('is-open');
        this.setAttribute('aria-expanded', open ? 'true' : 'false');
    });
</script>
