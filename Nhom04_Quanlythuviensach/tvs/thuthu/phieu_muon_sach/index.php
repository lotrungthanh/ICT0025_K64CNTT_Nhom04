<?php
$authCandidates = [
    __DIR__ . '/../../auth.php',
    __DIR__ . '/../../../auth.php',
    $_SERVER['DOCUMENT_ROOT'] . '/tvs/auth.php',
];
$authPath = null;
foreach ($authCandidates as $p) {
    if (is_file($p)) {
        $authPath = $p;
        break;
    }
}
if (!$authPath) {
    die('Không tìm thấy auth.php của hệ thống.');
}
require_once $authPath;
require_thuthu_access();

$configCandidates = [
    __DIR__ . '/../../config.php',
    __DIR__ . '/../../../config.php',
    $_SERVER['DOCUMENT_ROOT'] . '/tvs/config.php',
];
$configPath = null;
foreach ($configCandidates as $p) {
    if (is_file($p)) {
        $configPath = $p;
        break;
    }
}
if (!$configPath) {
    die('Không tìm thấy config.php của hệ thống.');
}

$dbConfig = require $configPath;
if (!is_array($dbConfig)) {
    die('Cấu hình CSDL không hợp lệ.');
}

$conn = new mysqli(
    $dbConfig['host'] ?? 'localhost',
    $dbConfig['username'] ?? 'root',
    $dbConfig['password'] ?? '',
    $dbConfig['database'] ?? 'thuvien1'
);
if ($conn->connect_error) {
    die('Kết nối CSDL thất bại: ' . $conn->connect_error);
}
$conn->set_charset('utf8mb4');

$thong_bao = '';
$csrfToken = csrf_token();
$maNguoiDungSession = (int)($_SESSION['user']['ma_nguoi_dung'] ?? 0);
if ($_SERVER['REQUEST_METHOD'] === 'POST') {
    if (!verify_csrf_token($_POST['csrf_token'] ?? null)) {
        $thong_bao = "<div class='alert error'>Phiên biểu mẫu không hợp lệ. Vui lòng tải lại trang.</div>";
    } elseif ($maNguoiDungSession <= 0) {
        $thong_bao = "<div class='alert error'>Phiên đăng nhập thủ thư không hợp lệ.</div>";
    } else {
        $ma_doc_gia_input = trim((string)($_POST['ma_doc_gia'] ?? ''));
        $ma_sach          = (int)($_POST['ma_sach'] ?? 0);
        $ngay_muon        = trim((string)($_POST['ngay_muon'] ?? ''));
        $han_tra          = trim((string)($_POST['han_tra'] ?? ''));

        $conn->begin_transaction();
        try {
            if ($ma_doc_gia_input === '' || $ma_sach <= 0 || $ngay_muon === '' || $han_tra === '') {
                throw new Exception('Vui lòng nhập đầy đủ thông tin.');
            }
            if ($han_tra < $ngay_muon) {
                throw new Exception('Ngày trả không được nhỏ hơn ngày mượn.');
            }

            if (ctype_digit($ma_doc_gia_input)) {
                $stmtReader = $conn->prepare("SELECT ma_doc_gia, ma_the, trang_thai, ngay_het_han FROM doc_gia WHERE ma_doc_gia = ? LIMIT 1");
                $stmtReader->bind_param('i', $ma_doc_gia_input);
            } else {
$stmtReader = $conn->prepare("SELECT ma_doc_gia, ma_the, trang_thai, ngay_het_han FROM doc_gia WHERE ma_the = ? LIMIT 1");
                $stmtReader->bind_param('s', $ma_doc_gia_input);
            }
            $stmtReader->execute();
            $reader = $stmtReader->get_result()->fetch_assoc();
            if (!$reader) {
                throw new Exception('Mã thẻ độc giả không tồn tại.');
            }
            if (!empty($reader['ngay_het_han']) && $reader['ngay_het_han'] < date('Y-m-d')) {
                throw new Exception('Thẻ độc giả đã hết hạn.');
            }

            $ma_doc_gia = (int)$reader['ma_doc_gia'];
            $readerCard = (string)$reader['ma_the'];

            $stmtBook = $conn->prepare("SELECT so_ban_con FROM sach WHERE ma_sach = ? LIMIT 1 FOR UPDATE");
            $stmtBook->bind_param('i', $ma_sach);
            $stmtBook->execute();
            $book = $stmtBook->get_result()->fetch_assoc();
            if (!$book) {
                throw new Exception('Sách không tồn tại.');
            }
            if ((int)$book['so_ban_con'] <= 0) {
                throw new Exception('Sách hiện đã hết.');
            }

            $stmt = $conn->prepare("INSERT INTO phieu_muon (ma_the, ma_doc_gia, ma_nguoi_dung, ngay_muon, han_tra) VALUES (?, ?, ?, ?, ?)");
            $stmt->bind_param('siiss', $readerCard, $ma_doc_gia, $maNguoiDungSession, $ngay_muon, $han_tra);
            $stmt->execute();
            $ma_phieu_muon = $conn->insert_id;

            $trang_thai = 'dang_muon';
            $stmt_ct = $conn->prepare("INSERT INTO chi_tiet_muon (ma_phieu_muon, ma_sach, ngay_tra, tien_phat, trang_thai) VALUES (?, ?, NULL, 0, ?)");
            $stmt_ct->bind_param('iis', $ma_phieu_muon, $ma_sach, $trang_thai);
            $stmt_ct->execute();

            $stmtStock = $conn->prepare("UPDATE sach SET so_ban_con = so_ban_con - 1 WHERE ma_sach = ? AND so_ban_con > 0");
            $stmtStock->bind_param('i', $ma_sach);
            $stmtStock->execute();
            if ($stmtStock->affected_rows !== 1) {
                throw new Exception('Sách vừa hết trong kho.');
            }

            $conn->commit();
            $thong_bao = "<div class='alert success'>Tạo phiếu mượn thành công! (Mã phiếu: <strong>$ma_phieu_muon</strong>)</div>";
        } catch (Throwable $e) {
            $conn->rollback();
            $thong_bao = "<div class='alert error'>" . htmlspecialchars($e->getMessage()) . "</div>";
        }
    }
}

$ds_the_loai = $conn->query("SELECT * FROM the_loai ORDER BY ten_the_loai ASC");
$ds_sach     = $conn->query("SELECT * FROM sach WHERE so_ban_con > 0 ORDER BY ten_sach ASC");
?>
<!DOCTYPE html>
<html lang="vi">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title>Phiếu Mượn Sách</title>
selectSach.innerHTML = '<option value="">Đang tải danh sách sách...</option>';

    try {
        const formData = new FormData();
        formData.append('action', 'loc_sach');
        formData.append('ma_the_loai', maTheLoai);
        formData.append('csrf_token', CSRF_TOKEN);

        const response = await fetch('ajax.php', { method: 'POST', body: formData });
        const ketQua = await response.json();

        selectSach.innerHTML = '<option value="">-- Chọn sách --</option>';
        if (!ketQua.success) {
            throw new Error(ketQua.message || 'Không thể tải danh sách sách.');
        }

        ketQua.data.forEach(sach => {
            const option = document.createElement('option');
            option.value = sach.ma_sach;
            option.textContent = sach.ten_sach + ' (Còn lại: ' + sach.so_ban_con + ')';
            selectSach.appendChild(option);
        });

        if (ketQua.data.length === 0) {
            selectSach.innerHTML = '<option value="">-- Không có sách phù hợp --</option>';
        }
    } catch (error) {
        selectSach.innerHTML = '<option value="">-- Không thể tải sách --</option>';
        hienThongBao(error.message, 'error');
    }
}

function hienThongBao(message, type) {
    document.getElementById('thong-bao').innerHTML =
        '<div class="alert ' + type + '">' + message + '</div>';
}

document.getElementById('form-muon-sach').addEventListener('submit', async function(event) {
    event.preventDefault();
    const nutGui = this.querySelector('button[type="submit"]');
<link href="https://cdn.jsdelivr.net/npm/bootstrap@5.3.3/dist/css/bootstrap.min.css" rel="stylesheet">
    <link rel="stylesheet" href="/tvs/assests/css/pages/thuthu-phieu-muon-sach-index.css">
</head>
<body class="borrow-form-page">
<?php include __DIR__ . '/partials/navbar.php'; ?>
<div class="container">
    <h2>PHIẾU MƯỢN SÁCH</h2>

    <?php echo $thong_bao; ?>
    <div id="thong-bao"></div>

    <form method="POST" action="" id="form-muon-sach">
        <input type="hidden" name="csrf_token" value="<?= htmlspecialchars($csrfToken, ENT_QUOTES, 'UTF-8') ?>">

        <div class="form-group">
            <label for="ma_doc_gia">Mã thẻ (Mã độc giả):</label>
            <input type="text" id="ma_doc_gia" name="ma_doc_gia" maxlength="20" placeholder="Nhập mã thẻ độc giả..." required>
        </div>

        <div class="form-group">
            <label for="the_loai">Thể loại sách muốn mượn:</label>
            <select id="the_loai" onchange="locSach()">
                <option value="">-- Tất cả thể loại --</option>
                <?php if ($ds_the_loai && $ds_the_loai->num_rows > 0): ?>
                    <?php while ($tl = $ds_the_loai->fetch_assoc()): ?>
                        <option value="<?= (int)$tl['ma_the_loai']; ?>">
                            <?= htmlspecialchars($tl['ten_the_loai']); ?>
                        </option>
                    <?php endwhile; ?>
                <?php endif; ?>
            </select>
        </div>

        <div class="form-group">
            <label for="danh_sach_sach">Chọn sách muốn mượn:</label>
            <select id="danh_sach_sach" name="ma_sach" required>
                <option value="">-- Chọn sách --</option>
                <?php if ($ds_sach && $ds_sach->num_rows > 0): ?>
                    <?php while ($s = $ds_sach->fetch_assoc()): ?>
                        <option value="<?= (int)$s['ma_sach']; ?>" data-theloai="<?= (int)$s['ma_the_loai']; ?>">
                            <?= htmlspecialchars($s['ten_sach']) . " (Còn lại: " . (int)$s['so_ban_con'] . ")"; ?>
                        </option>
                    <?php endwhile; ?>
                <?php endif; ?>
            </select>
        </div>

        <div class="form-group">
            <label for="ngay_muon">Ngày mượn:</label>
            <input type="date" id="ngay_muon" name="ngay_muon" value="<?= date('Y-m-d'); ?>" required>
        </div>

        <div class="form-group">
            <label for="han_tra">Ngày trả (Hạn trả):</label>
            <input type="date" id="han_tra" name="han_tra" required>
        </div>

        <button type="submit">Xác nhận mượn sách</button>
    </form>
</div>
<script>
const CSRF_TOKEN = <?= json_encode($csrfToken, JSON_UNESCAPED_UNICODE); ?>;

async function locSach() {
    const maTheLoai = document.getElementById('the_loai').value;
    const selectSach = document.getElementById('danh_sach_sach');
