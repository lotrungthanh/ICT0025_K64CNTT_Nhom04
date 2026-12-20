<?php
require_once __DIR__ . '/auth.php';
require_admin();
?>
<!doctype html>
<html lang="vi">
<head>
    <?php include __DIR__ . '/partials/head.php'; ?>
    <title>Quản trị | Thư viện</title>
    <link rel="stylesheet" href="/tvs/assests/css/pages/admin-dashboard.css">
</head>
<body class="admin-dashboard">
    <main class="dashboard">
        <header class="dashboard-header">
            <div>
                <p class="dashboard-eyebrow">THƯ VIỆN TVS</p>
                <h1>Trang quản trị</h1>
                <p>Chọn khu vực bạn muốn truy cập.</p>
            </div>
        </header>

        <nav class="dashboard-actions" aria-label="Các khu vực truy cập">
            <a class="dashboard-action" href="/tvs/docgia/index.php">
                <span class="action-title">Độc giả</span>
            </a>
            <a class="dashboard-action" href="/tvs/thuthu/index.php">
                <span class="action-title">Thủ thư</span>
            </a>
            <a class="dashboard-action" href="/tvs/thuthu/baocao.php">
                <span class="action-title">Thống kê và báo cáo</span>
            </a>
            <a class="dashboard-action" href="/tvs/admin/phan_quyen.php">
                <span class="action-title">Phân quyền tài khoản</span>
            </a>
            <a class="dashboard-action dashboard-logout" href="/tvs/logout.php">
                <span class="action-title">Đăng xuất</span>
            </a>
        </nav>
    </main>
</body>
</html>
