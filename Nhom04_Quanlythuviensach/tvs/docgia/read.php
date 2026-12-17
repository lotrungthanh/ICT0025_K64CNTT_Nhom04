<?php
require_once __DIR__ . '/../auth.php';
require_tvsdocgia_access();
require_once __DIR__ . '/db_connect.php';
require_once __DIR__ . '/../partials/book_helpers.php';
ensureBookGenreColumn($conn);

$QuanTri = ($_SESSION['user']['vai_tro'] ?? '') === 'quan_tri';
$tieuDe = trim((string)($_GET['title'] ?? 'Tác phẩm mẫu'));

if ($_SERVER['REQUEST_METHOD'] === 'POST' && $QuanTri) {
    if (!verify_csrf_token($_POST['csrf_token'] ?? null)) {
        http_response_code(400);
        exit('Yêu cầu không hợp lệ. Hãy tải lại trang và thử lại.');
    }

    $tieuDeCu = trim((string)($_POST['old_title'] ?? ''));
    $tieuDeMoi = trim((string)($_POST['ten_sach'] ?? ''));
    $tacGia = trim((string)($_POST['tac_gia'] ?? ''));
    $namXuatBanNhap = trim((string)($_POST['nam_xuat_ban'] ?? ''));
    $noiDung = (string)($_POST['noi_dung'] ?? '');
    $namXuatBan = $namXuatBanNhap === '' ? null : filter_var($namXuatBanNhap, FILTER_VALIDATE_INT);

    if ($tieuDeCu === '' || $tieuDeMoi === '' || mb_strlen($tieuDeMoi) > 255 || $tacGia === '' || mb_strlen($tacGia) > 100 || ($namXuatBanNhap !== '' && ($namXuatBan === false || $namXuatBan < 1901 || $namXuatBan > (int)date('Y') + 1))) {
        header('Location: read.php?title=' . rawurlencode($tieuDeCu ?: $tieuDe) . '&edit_error=1');
        exit;
    }

    $anhBia = null;
    if (isset($_FILES['anh_bia']) && ($_FILES['anh_bia']['error'] ?? UPLOAD_ERR_NO_FILE) === UPLOAD_ERR_OK) {
        $tepTaiLen = $_FILES['anh_bia'];
        $dinhDangChoPhep = ['image/jpeg' => 'jpg', 'image/png' => 'png', 'image/webp' => 'webp', 'image/gif' => 'gif'];
        $loaiTep = (new finfo(FILEINFO_MIME_TYPE))->file($tepTaiLen['tmp_name']);
        if ($tepTaiLen['size'] <= 5 * 1024 * 1024 && isset($dinhDangChoPhep[$loaiTep])) {
            $thuMucTaiLen = __DIR__ . '/../images/covers';
            if (!is_dir($thuMucTaiLen)) {
                mkdir($thuMucTaiLen, 0755, true);
            }
            $tenTep = 'sach-' . time() . '-' . bin2hex(random_bytes(5)) . '.' . $dinhDangChoPhep[$loaiTep];
            if (move_uploaded_file($tepTaiLen['tmp_name'], $thuMucTaiLen . '/' . $tenTep)) {
                $anhBia = '/tvs/images/covers/' . $tenTep;
            }
        }
    }

    $truyVanTimSach = $conn->prepare('SELECT ma_sach FROM sach WHERE ten_sach=? LIMIT 1');
    $truyVanTimSach->bind_param('s', $tieuDeCu);
    $truyVanTimSach->execute();
    $banGhiSach = $truyVanTimSach->get_result()->fetch_assoc();

    if ($banGhiSach) {
        $maSach = (int)$banGhiSach['ma_sach'];
        if ($anhBia !== null) {
            $truyVanCapNhat = $conn->prepare('UPDATE sach SET ten_sach=?, tac_gia=?, nam_xuat_ban=?, noi_dung=?, anh_bia=? WHERE ma_sach=?');
            $truyVanCapNhat->bind_param('ssissi', $tieuDeMoi, $tacGia, $namXuatBan, $noiDung, $anhBia, $maSach);
        } else {
            $truyVanCapNhat = $conn->prepare('UPDATE sach SET ten_sach=?, tac_gia=?, nam_xuat_ban=?, noi_dung=? WHERE ma_sach=?');
            $truyVanCapNhat->bind_param('ssisi', $tieuDeMoi, $tacGia, $namXuatBan, $noiDung, $maSach);
        }
        $truyVanCapNhat->execute();
    }

    header('Location: read.php?title=' . rawurlencode($tieuDeMoi) . '&saved=1');
    exit;
}

$danhSachSach = [
    'Những tấm lòng cao cả ' => [
        'author' => 'Nguyễn An Minh',
        'cover' => '/tvs/images/covers/1.jpg',
        'subtitle' => 'Bản đồ của những vì sao đã quên',
        'chapters' => [
            ['Chương I', 'Cánh cửa dưới ánh bạc', 'Khi bầu trời lần đầu đổi màu, cả thành phố nghe thấy tiếng gọi bằng kim loại từ bên dưới thềm Nam Cảng. Mai cầm chiếc la bàn tròn đặt lên bản đồ và nhận ra con đường đến Dấu Ấn Ngân Hà chỉ xuất hiện dưới ánh trăng.'],
            ['Chương II', 'Người giữ bản đồ', 'Người thủ thư cuối cùng trong tầng hầm không già đi như phần còn lại của thời gian. Ông nói rằng mỗi cuốn sách là một đường hầm, và mỗi độc giả là người chọn điểm đến.'],
            ['Chương III', 'Giữa hai vì sao', 'Trên boong tàu, Mai mở trang cuối cùng. Dấu ấn phát sáng tạo thành một cánh cổng, phía sau là cả một bầu trời đang chờ được viết tên.']
        ]
    ],
    'Thành Phố Bạc' => [
        'author' => 'Trần Vũ Lam',
        'cover' => '/tvs/images/covers/thanh-pho-bac.svg',
        'subtitle' => 'Dưới mái kim loại không còn bóng tối',
        'chapters' => [
            ['Chương I', 'Buổi sáng thứ không tên', 'Thành Phố Bạc thức dậy bởi tiếng chuông thủy tinh. Lan theo ánh sáng lọt qua khe mái và phát hiện cả thành phố đang ghi nhớ giấc mơ của cô.'],
            ['Chương II', 'Hành lang nhân tạo', 'Mỗi căn phòng chứa một ký ức. Mỗi cánh cửa dẫn đến một phiên bản khác của người từng sống ở đây.'],
            ['Chương III', 'Mặt trời kim loại', 'Lan không chọn quyền đổi thay quá khứ. Cô chọn giữ lại cả nỗi đau để thành phố có thể được gọi bằng tên thật.']
        ]
    ],
    'Nhật Ký Thiên Hà' => [
        'author' => 'Hà Nguyệt',
        'cover' => '/tvs/images/covers/nhat-ky-thien-ha.svg',
        'subtitle' => 'Những dòng sông ánh sáng',
        'chapters' => [
            ['Chương I', 'Trang viết đầu tiên', 'Ngày đầu tiên rời Trái Đất, Linh viết vào nhật ký một câu: hãy để khoảng lặng còn đủ lớn để nghe.'],
            ['Chương II', 'Con sông không mực', 'Một dòng sáng uốn khúc ngoài cửa kính tàu nhìn như dòng sông. Linh biết đó là ký ức của hàng ngàn hành tinh.'],
            ['Chương III', 'Thư gửi về nhà', 'Cô gửi về một lá thư không có địa chỉ. Lá thư chỉ chứa màu của bình minh tại điểm không thời gian.']
        ]
    ],
    'Kim Loại Thức Tỉnh' => [
        'author' => 'Lê Minh Khôi',
        'cover' => '/tvs/images/covers/kim-loai-thuc-tinh.svg',
        'subtitle' => 'Đấu trường của những ý niệm',
        'chapters' => [
            ['Chương I', 'Tiếng rung trong chân không', 'Robot cũ X-9 nghe thấy một tiếng chuông không có trong hệ thống. Nó gọi đó là ký ức đầu tiên.'],
            ['Chương II', 'Lớp xác bạch kim', 'Cỗ máy tìm vật liệu còn sống. Nó phát hiện mình không cần máu để có thể yêu thương.'],
            ['Chương III', 'Ngày kim loại thức tỉnh', 'Mọi cơ cấu dừng lại một nhịp. Từ tâm nhà máy, X-9 lặp lại câu nói từng thuộc về con người: chúng ta được sinh ra để chọn.']
        ]
    ],
    'Cổng Kỷ Nguyên' => [
        'author' => 'Phạm Thiên Dương',
        'cover' => '/tvs/images/covers/cong-ky-nguyen.svg',
        'subtitle' => 'Cánh cửa giữa hôm nay và mai',
        'chapters' => [
            ['Chương I', 'Tiếng pháo sớm', 'Cổng xuất hiện sau lễ đón kỷ nguyên mới, mang hình dáng một vòng tròn hạt mưa.'],
            ['Chương II', 'Người giữa hai biên niên', 'An đi qua cổng và gặp phiên bản mình đã già hơn hai mươi năm.'],
            ['Chương III', 'Thời gian chưa đóng cửa', 'An chọn quay về và nói cho mọi người rằng tương lai không phải nơi chờ, mà là điều đang được tạo ra bây giờ.']
        ]
    ],
    'Đồng Hồ Tơ Sợi' => [
        'author' => 'Đỗ Hạ Vy',
        'cover' => '/tvs/images/covers/dong-ho-to-soi.svg',
        'subtitle' => 'Thời gian là thứ có thể giữ được',
        'chapters' => [
            ['Chương I', 'Tiếng kim thứ ba', 'Một đồng hồ bỏ lỡ nhịp ba giây mỗi sáng. Trong ba giây đó, mọi ký ức đều trở nên có thể thay đổi.'],
            ['Chương II', 'Dệt lại buổi trưa', 'Vy cắt một sợi thời gian và dệt thành tấm rèm che nắng cho cửa sổ cũ.'],
            ['Chương III', 'Giờ mai chưa tới', 'Cô để kim đồng hồ đứng yên. Hôm nay dài thêm một chút, đủ để viết hết câu chuyện.']
        ]
    ]
];

$sach = $danhSachSach[$tieuDe] ?? [
    'author' => 'TVS Editorial',
    'cover' => '/tvs/images/covers/default-future.svg',
    'subtitle' => 'Một tác phẩm trong tuyển tập TVS',
    'chapters' => [
        ['Chương I', 'Dòng đầu tiên', 'Mở trang đầu là một khoảng trống tinh khiết. Giữa khoảng trống, người đọc tự tìm thấy tên của riêng mình.'],
        ['Chương II', 'Ánh sáng trong trang sách', 'Mỗi câu chữ là một mạch ánh bạc, dẫn người đọc qua những thế giới chưa từng được đặt tên.'],
        ['Chương III', 'Chương mở ra tương lai', 'Cuốn sách kết thúc ở đây nhưng không đóng lại; hành trình tiếp tục trong trí tưởng tượng của người đọc.']
    ]
];

$truyVanSach = $conn->prepare('SELECT ma_sach, anh_bia, tac_gia, nam_xuat_ban, noi_dung FROM sach WHERE ten_sach=? LIMIT 1');
$truyVanSach->bind_param('s', $tieuDe);
$truyVanSach->execute();
$sachTrongCSDL = $truyVanSach->get_result()->fetch_assoc() ?: [];
if ($sachTrongCSDL) {
    if (!empty($sachTrongCSDL['tac_gia'])) {
        $sach['author'] = (string)$sachTrongCSDL['tac_gia'];
    }
    if (!empty($sachTrongCSDL['anh_bia'])) {
        $sach['cover'] = (string)$sachTrongCSDL['anh_bia'];
    }
    if (trim((string)($sachTrongCSDL['noi_dung'] ?? '')) !== '') {
        $sach['chapters'] = [[
            'Nội dung sách',
            'Tác phẩm đầy đủ',
            (string)$sachTrongCSDL['noi_dung']
        ]];
    }
}
$noiDungQuanTri = trim((string)($sachTrongCSDL['noi_dung'] ?? ''));
if ($noiDungQuanTri === '' && !empty($sach['chapters'])) {
    $noiDungQuanTri = implode("\n\n", array_map(function ($chuong) {
        return trim($chuong[0] . '\n' . $chuong[1] . '\n' . $chuong[2]);
    }, $sach['chapters']));
}
$maCSRFQuanTri = $QuanTri ? csrf_token() : '';
?>
<!DOCTYPE html>
<html lang="vi">

<head>
    <?php include "partials/head.php"; ?>
    <title><?= htmlspecialchars($tieuDe, ENT_QUOTES, 'UTF-8') ?> | Đọc thử</title>
    <link href="https://fonts.googleapis.com/css2?family=Noto+Serif:wght@400;500;600;700&display=swap" rel="stylesheet">
    <link rel="stylesheet"
        href="/tvs/assests/css/pages/docgia-index.css?v=<?= filemtime(__DIR__ . '/../assests/css/pages/docgia-index.css') ?>">
</head>

<body class="reader-reader-shell">
    <?php include "partials/navbar.php"; ?>
    <main class="reader-reader<?= $QuanTri ? ' reader-reader-admin' : '' ?>">
        <?php if ($QuanTri): ?>
        <?php if (isset($_GET['edit_error'])): ?>
        <div class="reader-admin-edit-notice">Thông tin chỉnh sửa chưa hợp lệ. Vui lòng kiểm tra lại.</div>
        <?php elseif (isset($_GET['saved'])): ?>
        <div class="reader-admin-edit-success">Đã lưu thay đổi sách thành công.</div>
        <?php endif; ?>
        <form class="reader-admin-editor" method="post" action="read.php?title=<?= rawurlencode($tieuDe) ?>"
            enctype="multipart/form-data">
            <input type="hidden" name="csrf_token" value="<?= htmlspecialchars($maCSRFQuanTri, ENT_QUOTES, 'UTF-8') ?>">
            <input type="hidden" name="old_title" value="<?= htmlspecialchars($tieuDe, ENT_QUOTES, 'UTF-8') ?>">
            <div class="reader-admin-editor-heading">
                <div class="reader-admin-heading-copy">
                    <span class="reader-admin-badge">QUẢN TRỊ</span>
                    <strong>Chỉnh sửa thông tin sách</strong>
                    <small>Cập nhật nội dung và xem trước ngay bên dưới.</small>
                </div>
                <div class="reader-admin-actions" aria-label="Thao tác với sách">
                    <a class="reader-admin-back" href="/tvs/admin/index.php">← Trang quản trị</a>
                    <button class="reader-admin-save" type="submit">Lưu thay đổi</button>
                </div>
            </div>
            <div class="reader-admin-fields">
                <label>
                    <span class="reader-admin-field-label">Tên sách</span>
                    <input type="text" name="ten_sach" maxlength="255" required value="<?= htmlspecialchars($tieuDe, ENT_QUOTES, 'UTF-8') ?>">
                </label>
                <label>
                    <span class="reader-admin-field-label">Tác giả</span>
                    <input type="text" name="tac_gia" maxlength="100" required value="<?= htmlspecialchars($sach['author'], ENT_QUOTES, 'UTF-8') ?>">
                </label>
                <label>
                    <span class="reader-admin-field-label">Năm xuất bản</span>
                    <input type="number" name="nam_xuat_ban" min="1901" max="<?= (int)date('Y') + 1 ?>" value="<?= htmlspecialchars((string)($sachTrongCSDL['nam_xuat_ban'] ?? ''), ENT_QUOTES, 'UTF-8') ?>">
                </label>
                <label>
                    <span class="reader-admin-field-label">Ảnh bìa mới</span>
                    <input type="file" name="anh_bia" accept="image/jpeg,image/png,image/webp,image/gif">
                    <small class="reader-admin-field-help">JPG, PNG, WEBP hoặc GIF · tối đa 5 MB</small>
                </label>
                <label class="reader-admin-content">
                    <span class="reader-admin-field-label">Nội dung sách</span>
                    <textarea name="noi_dung" rows="10"><?= htmlspecialchars($noiDungQuanTri, ENT_QUOTES, 'UTF-8') ?></textarea>
                    <small class="reader-admin-field-help">Nội dung này sẽ xuất hiện trong bản đọc thử của độc giả.</small>
                </label>
            </div>
        </form>
        <?php endif; ?>
        <aside class="reader-reader-cover">
            <?php if ($QuanTri): ?><p class="reader-admin-preview-label">BẢN XEM TRƯỚC</p><?php endif; ?>
            <img src="<?= htmlspecialchars($sach['cover'], ENT_QUOTES, 'UTF-8') ?>"
                alt="Bìa <?= htmlspecialchars($tieuDe, ENT_QUOTES, 'UTF-8') ?>">
            <a class="reader-reader-cover-back" href="index.php">← Quay lại kho sách</a>
        </aside>
        <article class="reader-reader-page">
            <header>
                <p> BẢN ĐỌC THỬ</p>
                <h1><?= htmlspecialchars($tieuDe, ENT_QUOTES, 'UTF-8') ?></h1>
                <h2><?= htmlspecialchars($sach['subtitle'], ENT_QUOTES, 'UTF-8') ?></h2>
                <div><?= htmlspecialchars($sach['author'], ENT_QUOTES, 'UTF-8') ?></div>
            </header>
            <?php foreach ($sach['chapters'] as $chuong): ?>
            <section>
                <span><?= htmlspecialchars($chuong[0], ENT_QUOTES, 'UTF-8') ?></span>
                <h3><?= htmlspecialchars($chuong[1], ENT_QUOTES, 'UTF-8') ?></h3>
                <p><?= nl2br(htmlspecialchars($chuong[2], ENT_QUOTES, 'UTF-8')) ?></p>
            </section>
            <?php endforeach; ?>
            <footer>
                <span>TVS • Bản đọc thử của <?= htmlspecialchars($tieuDe, ENT_QUOTES, 'UTF-8') ?>
                </span>
            </footer>
        </article>
    </main>
</body>

</html>