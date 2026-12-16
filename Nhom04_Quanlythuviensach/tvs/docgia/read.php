<?php
require_once __DIR__ . '/../auth.php';
require_tvsdocgia_access();

$title = trim((string)($_GET['title'] ?? 'Tác phẩm mẫu'));
$books = [
    'Những Tấm Lòng Cao Cả' => [
        'author' => 'Nguyễn An Minh',
        'cover' => '/tvs/images/covers/nhung-tam-long-cao-ca.png',
        'subtitle' => 'Bản đồ của những vì sao đã quên',
        'chapters' => [
            ['Chương I', 'Cánh cửa dưới ánh bạc', 'Khi bầu trời lần đầu đổi màu, cả thành phố nghe thấy tiếng gọi bằng kim loại từ bên dưới thềm Nam Cảng. Mai cầm chiếc la bàn tròn đặt lên bản đồ và nhận ra con đường đến Những Tấm Lòng Cao Cả chỉ xuất hiện dưới ánh trăng.'],
            ['Chương II', 'Người giữ bản đồ', 'Người thủ thư cuối cùng trong tầng hầm không già đi như phần còn lại của thời gian. Ông nói rằng mỗi cuốn sách là một đường hầm, và mỗi độc giả là người chọn điểm đến.'],
            ['Chương III', 'Giữa hai vì sao', 'Trên boong tàu, Mai mở trang cuối cùng. Dấu ấn phát sáng tạo thành một cánh cổng, phía sau là cả một bầu trời đang chờ được viết tên.']
        ]
    ],
    'Đắc Nhân Tâm' => [
        'author' => 'Trần Vũ Lam',
        'cover' => '/tvs/images/covers/dac-nhan-tam.png',
        'subtitle' => 'Dưới mái kim loại không còn bóng tối',
        'chapters' => [
            ['Chương I', 'Buổi sáng thứ không tên', 'Đắc Nhân Tâm thức dậy bởi tiếng chuông thủy tinh. Lan theo ánh sáng lọt qua khe mái và phát hiện cả thành phố đang ghi nhớ giấc mơ của cô.'],
            ['Chương II', 'Hành lang nhân tạo', 'Mỗi căn phòng chứa một ký ức. Mỗi cánh cửa dẫn đến một phiên bản khác của người từng sống ở đây.'],
            ['Chương III', 'Mặt trời kim loại', 'Lan không chọn quyền đổi thay quá khứ. Cô chọn giữ lại cả nỗi đau để thành phố có thể được gọi bằng tên thật.']
        ]
    ],
    'Mặc Kệ Thiên Hạ' => [
        'author' => 'Hà Nguyệt',
        'cover' => '/tvs/images/covers/mac-ke-thien-ha.jpg',
        'subtitle' => 'Những dòng sông ánh sáng',
        'chapters' => [
            ['Chương I', 'Trang viết đầu tiên', 'Ngày đầu tiên rời Trái Đất, Linh viết vào nhật ký một câu: hãy để khoảng lặng còn đủ lớn để nghe.'],
            ['Chương II', 'Con sông không mực', 'Một dòng sáng uốn khúc ngoài cửa kính tàu nhìn như dòng sông. Linh biết đó là ký ức của hàng ngàn hành tinh.'],
            ['Chương III', 'Thư gửi về nhà', 'Cô gửi về một lá thư không có địa chỉ. Lá thư chỉ chứa màu của bình minh tại điểm không thời gian.']
        ]
    ],
    'Nhà Giả Kim' => [
        'author' => 'Lê Minh Khôi',
        'cover' => '/tvs/images/covers/nha-gia-kim.jpg',
        'subtitle' => 'Đấu trường của những ý niệm',
        'chapters' => [
            ['Chương I', 'Tiếng rung trong chân không', 'Robot cũ X-9 nghe thấy một tiếng chuông không có trong hệ thống. Nó gọi đó là ký ức đầu tiên.'],
            ['Chương II', 'Lớp xác bạch kim', 'Cỗ máy tìm vật liệu còn sống. Nó phát hiện mình không cần máu để có thể yêu thương.'],
            ['Chương III', 'Ngày kim loại thức tỉnh', 'Mọi cơ cấu dừng lại một nhịp. Từ tâm nhà máy, X-9 lặp lại câu nói từng thuộc về con người: chúng ta được sinh ra để chọn.']
        ]
    ],
    'Lạc Khỏi Ngân Hà' => [
        'author' => 'Phạm Thiên Dương',
        'cover' => '/tvs/images/covers/lac-khoi-ngan-ha.jpg',
        'subtitle' => 'Cánh cửa giữa hôm nay và mai',
        'chapters' => [
            ['Chương I', 'Tiếng pháo sớm', 'Cổng xuất hiện sau lễ đón kỷ nguyên mới, mang hình dáng một vòng tròn hạt mưa.'],
            ['Chương II', 'Người giữa hai biên niên', 'An đi qua cổng và gặp phiên bản mình đã già hơn hai mươi năm.'],
            ['Chương III', 'Thời gian chưa đóng cửa', 'An chọn quay về và nói cho mọi người rằng tương lai không phải nơi chờ, mà là điều đang được tạo ra bây giờ.']
        ]
    ],
    'Dế Mèn Phiêu Lưu Ký' => [
        'author' => 'Đỗ Hạ Vy',
        'cover' => '/tvs/images/covers/de-men-phieu-luu-ky.png',
        'subtitle' => 'Thời gian là thứ có thể giữ được',
        'chapters' => [
            ['Chương I', 'Tiếng kim thứ ba', 'Một đồng hồ bỏ lỡ nhịp ba giây mỗi sáng. Trong ba giây đó, mọi ký ức đều trở nên có thể thay đổi.'],
            ['Chương II', 'Dệt lại buổi trưa', 'Vy cắt một sợi thời gian và dệt thành tấm rèm che nắng cho cửa sổ cũ.'],
            ['Chương III', 'Giờ mai chưa tới', 'Cô để kim đồng hồ đứng yên. Hôm nay dài thêm một chút, đủ để viết hết câu chuyện.']
        ]
    ]
];

$book = $books[$title] ?? [
    'author' => 'TVS Editorial',
    'cover' => '/tvs/images/covers/default-future.svg',
    'subtitle' => 'Một tác phẩm trong tuyển tập TVS',
    'chapters' => [
        ['Chương I', 'Dòng đầu tiên', 'Mở trang đầu là một khoảng trống tinh khiết. Giữa khoảng trống, người đọc tự tìm thấy tên của riêng mình.'],
        ['Chương II', 'Ánh sáng trong trang sách', 'Mỗi câu chữ là một mạch ánh bạc, dẫn người đọc qua những thế giới chưa từng được đặt tên.'],
        ['Chương III', 'Chương mở ra tương lai', 'Cuốn sách kết thúc ở đây nhưng không đóng lại; hành trình tiếp tục trong trí tưởng tượng của người đọc.']
    ]
];
?>
<!DOCTYPE html>
<html lang="vi">
<head>
    <?php include "partials/head.php"; ?>
    <title><?= htmlspecialchars($title, ENT_QUOTES, 'UTF-8') ?> | Đọc thử</title>
    <link rel="stylesheet" href="/tvs/assests/css/pages/docgia-index.css">
</head>
<body class="reader-reader-shell">
    <?php include "partials/navbar.php"; ?>
    <main class="reader-reader">
        <aside class="reader-reader-cover">
            <img src="<?= htmlspecialchars($book['cover'], ENT_QUOTES, 'UTF-8') ?>" alt="Bìa <?= htmlspecialchars($title, ENT_QUOTES, 'UTF-8') ?>">
            <a href="index.php">← Kho sách</a>
        </aside>
        <article class="reader-reader-page">
            <header>
                <p>TVS • BẢN ĐỌC THỬ</p>
                <h1><?= htmlspecialchars($title, ENT_QUOTES, 'UTF-8') ?></h1>
                <h2><?= htmlspecialchars($book['subtitle'], ENT_QUOTES, 'UTF-8') ?></h2>
                <div><?= htmlspecialchars($book['author'], ENT_QUOTES, 'UTF-8') ?></div>
            </header>
            <?php foreach ($book['chapters'] as $chapter): ?>
                <section>
                    <span><?= htmlspecialchars($chapter[0], ENT_QUOTES, 'UTF-8') ?></span>
                    <h3><?= htmlspecialchars($chapter[1], ENT_QUOTES, 'UTF-8') ?></h3>
                    <p><?= htmlspecialchars($chapter[2], ENT_QUOTES, 'UTF-8') ?></p>
                </section>
            <?php endforeach; ?>
            <footer>
                <span>TVS ARCHIVE</span>
                <button type="button" onclick="window.print()">In trang đọc thử</button>
            </footer>
        </article>
    </main>
</body>
</html>
