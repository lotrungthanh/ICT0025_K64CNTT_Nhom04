<?php
ob_start();
ini_set('display_errors', '0');

require_once __DIR__ . '/../auth.php';
require_thuthu_access();
require_once __DIR__ . '/config.php';
require_once __DIR__ . '/borrow_helpers.php';

// Trả dữ liệu JSON cho JavaScript, sau đó dừng xử lý trang.
function send_json(array $payload, int $statusCode = 200): void
{
    if (ob_get_length() !== false) {
        ob_clean();
    }
    http_response_code($statusCode);
    header('Content-Type: application/json; charset=utf-8');
    echo json_encode($payload, JSON_UNESCAPED_UNICODE);
    exit;
}

$hanhDong = $_POST['action'] ?? $_GET['action'] ?? '';

if (!verify_csrf_token($_POST['csrf_token'] ?? null)) {
    send_json(['success' => false, 'message' => 'Phiên biểu mẫu không hợp lệ. Hãy tải lại trang.'], 403);
}

// Lấy sách còn trong kho, có thể lọc theo thể loại.
if ($hanhDong === 'loc_sach') {
    $maTheLoai = (int)($_POST['ma_the_loai'] ?? 0);

    if ($maTheLoai > 0) {
        $cauLenh = $conn->prepare(
            'SELECT ma_sach, ten_sach, so_ban_con
             FROM sach WHERE so_ban_con > 0 AND ma_the_loai = ?
             ORDER BY ten_sach ASC'
        );
        $cauLenh->bind_param('i', $maTheLoai);
    } else {
        $cauLenh = $conn->prepare(
            'SELECT ma_sach, ten_sach, so_ban_con
             FROM sach WHERE so_ban_con > 0
             ORDER BY ten_sach ASC'
        );
    }

    $cauLenh->execute();
    $ketQua = $cauLenh->get_result();
    $danhSachSach = [];
    while ($sach = $ketQua->fetch_assoc()) {
        $danhSachSach[] = $sach;
    }

    send_json(['success' => true, 'data' => $danhSachSach]);
}

// Tạo một phiếu có thể chứa nhiều cuốn sách.
if ($hanhDong === 'tao_phieu') {
    $maThe = trim((string)($_POST['ma_doc_gia'] ?? ''));
    $danhSachMaSach = $_POST['ma_sach'] ?? [];
    if (!is_array($danhSachMaSach)) {
        $danhSachMaSach = [$danhSachMaSach];
    }
    $ngayMuon = trim((string)($_POST['ngay_muon'] ?? ''));
    $hanTra = trim((string)($_POST['han_tra'] ?? ''));
    $maNguoiDung = (int)($_SESSION['user']['ma_nguoi_dung'] ?? 0);

    try {
        $conn->begin_transaction();
        $maPhieuMuon = taoPhieuMuon(
            $conn,
            $maThe,
            $danhSachMaSach,
            $ngayMuon,
            $hanTra,
            $maNguoiDung
        );
        $conn->commit();

        send_json([
            'success' => true,
            'message' => 'Lập phiếu mượn thành công.',
            'ma_phieu_muon' => $maPhieuMuon,
            'so_dau_sach' => count(array_unique(array_map('intval', $danhSachMaSach))),
        ]);
    } catch (Throwable $loi) {
        $conn->rollback();
        error_log('[lap_phieu_muon] ' . $loi->getMessage());

        if ($loi instanceof InvalidArgumentException || $loi instanceof RuntimeException) {
            send_json(['success' => false, 'message' => $loi->getMessage()], 422);
        }
        send_json(['success' => false, 'message' => 'Không thể lập phiếu lúc này. Vui lòng thử lại.'], 500);
    }
}

send_json(['success' => false, 'message' => 'Thao tác không hợp lệ.'], 400);