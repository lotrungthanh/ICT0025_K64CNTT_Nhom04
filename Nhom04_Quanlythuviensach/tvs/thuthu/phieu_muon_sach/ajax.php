<?php
ob_start();
ini_set('display_errors', '0');
function send_json(array $payload, int $status = 200): void
{
    if (ob_get_length()) {
        ob_clean();
    }
    http_response_code($status);
    header('Content-Type: application/json; charset=utf-8');
    echo json_encode($payload, JSON_UNESCAPED_UNICODE);
    exit;
}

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
    send_json(['success' => false, 'message' => 'Không tìm thấy auth.php.'], 500);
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
    send_json(['success' => false, 'message' => 'Không tìm thấy config.php.'], 500);
}

$dbConfig = require $configPath;
if (!is_array($dbConfig)) {
    send_json(['success' => false, 'message' => 'Cấu hình CSDL không hợp lệ.'], 500);
}

$conn = new mysqli(
    $dbConfig['host'] ?? 'localhost',
    $dbConfig['username'] ?? 'root',
    $dbConfig['password'] ?? '',
    $dbConfig['database'] ?? 'thuvien1'
);
if ($conn->connect_error) {
    send_json(['success' => false, 'message' => 'Kết nối CSDL thất bại.'], 500);
}
$conn->set_charset('utf8mb4');

$action = $_POST['action'] ?? $_GET['action'] ?? '';

if ($action === 'loc_sach') {
    if (!verify_csrf_token($_POST['csrf_token'] ?? null)) {
        send_json(['success' => false, 'message' => 'Phiên biểu mẫu không hợp lệ.'], 403);
    }

    $maTheLoai = (int)($_POST['ma_the_loai'] ?? 0);
    if ($maTheLoai > 0) {
        $stmt = $conn->prepare("SELECT ma_sach, ten_sach, so_ban_con FROM sach WHERE so_ban_con > 0 AND ma_the_loai = ? ORDER BY ten_sach ASC");
        $stmt->bind_param('i', $maTheLoai);
    } else {
        $stmt = $conn->prepare("SELECT ma_sach, ten_sach, so_ban_con FROM sach WHERE so_ban_con > 0 ORDER BY ten_sach ASC");
    }
    $stmt->execute();
    $result = $stmt->get_result();

    $danhSach = [];
    while ($row = $result->fetch_assoc()) {
        $danhSach[] = $row;
    }
    send_json(['success' => true, 'data' => $danhSach]);
}

if ($action === 'tao_phieu') {
    if (!verify_csrf_token($_POST['csrf_token'] ?? null)) {
        send_json(['success' => false, 'message' => 'Phiên biểu mẫu không hợp lệ.'], 403);
    }

    $maNguoiDung = (int)($_SESSION['user']['ma_nguoi_dung'] ?? 0);
    if ($maNguoiDung <= 0) {
        send_json(['success' => false, 'message' => 'Phiên đăng nhập thủ thư không hợp lệ.'], 401);
    }

    $maDocGiaInput = trim((string)($_POST['ma_doc_gia'] ?? ''));
    $maSach        = (int)($_POST['ma_sach'] ?? 0);
'ma_phieu_muon' => $maPhieuMuon
        ]);
    } catch (Throwable $e) {
        $conn->rollback();
        send_json(['success' => false, 'message' => $e->getMessage()]);
    }
}

send_json(['success' => false, 'message' => 'Hành động không hợp lệ.']);
$ngayMuon      = trim((string)($_POST['ngay_muon'] ?? ''));
    $hanTra        = trim((string)($_POST['han_tra'] ?? ''));

    if ($maDocGiaInput === '' || $maSach <= 0 || $ngayMuon === '' || $hanTra === '') {
        send_json(['success' => false, 'message' => 'Vui lòng nhập đầy đủ thông tin.']);
    }
    if ($hanTra < $ngayMuon) {
        send_json(['success' => false, 'message' => 'Ngày trả không được nhỏ hơn ngày mượn.']);
    }

    $conn->begin_transaction();
    try {
        if (ctype_digit($maDocGiaInput)) {
            $stmtDocGia = $conn->prepare("SELECT ma_doc_gia, ma_the, trang_thai, ngay_het_han FROM doc_gia WHERE ma_doc_gia = ? LIMIT 1");
            $stmtDocGia->bind_param('i', $maDocGiaInput);
        } else {
            $stmtDocGia = $conn->prepare("SELECT ma_doc_gia, ma_the, trang_thai, ngay_het_han FROM doc_gia WHERE ma_the = ? LIMIT 1");
            $stmtDocGia->bind_param('s', $maDocGiaInput);
        }
        $stmtDocGia->execute();
        $docGia = $stmtDocGia->get_result()->fetch_assoc();

        if (!$docGia) {
            throw new Exception('Mã thẻ độc giả không tồn tại.');
        }
        if (!empty($docGia['ngay_het_han']) && $docGia['ngay_het_han'] < date('Y-m-d')) {
            throw new Exception('Thẻ độc giả đã hết hạn.');
        }

        $maDocGia = (int)$docGia['ma_doc_gia'];
        $maThe    = (string)$docGia['ma_the'];

        $stmtSach = $conn->prepare("SELECT so_ban_con FROM sach WHERE ma_sach = ? LIMIT 1 FOR UPDATE");
        $stmtSach->bind_param('i', $maSach);
        $stmtSach->execute();
        $sach = $stmtSach->get_result()->fetch_assoc();

        if (!$sach) {
            throw new Exception('Sách không tồn tại.');
        }
        if ((int)$sach['so_ban_con'] <= 0) {
            throw new Exception('Sách hiện đã hết, vui lòng chọn sách khác.');
        }

        $stmtPhieu = $conn->prepare("INSERT INTO phieu_muon (ma_the, ma_doc_gia, ma_nguoi_dung, ngay_muon, han_tra) VALUES (?, ?, ?, ?, ?)");
        $stmtPhieu->bind_param('siiss', $maThe, $maDocGia, $maNguoiDung, $ngayMuon, $hanTra);
        $stmtPhieu->execute();
        $maPhieuMuon = $conn->insert_id;

        $trangThai = 'dang_muon';
        $stmtChiTiet = $conn->prepare("INSERT INTO chi_tiet_muon (ma_phieu_muon, ma_sach, ngay_tra, tien_phat, trang_thai) VALUES (?, ?, NULL, 0, ?)");
        $stmtChiTiet->bind_param('iis', $maPhieuMuon, $maSach, $trangThai);
        $stmtChiTiet->execute();

        $stmtCapNhat = $conn->prepare("UPDATE sach SET so_ban_con = so_ban_con - 1 WHERE ma_sach = ? AND so_ban_con > 0");
        $stmtCapNhat->bind_param('i', $maSach);
        $stmtCapNhat->execute();
        if ($stmtCapNhat->affected_rows !== 1) {
            throw new Exception('Sách vừa hết trong kho.');
        }

        $conn->commit();
        send_json([
            'success' => true,
            'message' => 'Tạo phiếu mượn thành công!',
