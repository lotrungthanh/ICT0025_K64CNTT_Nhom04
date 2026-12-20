<?php
ob_start();
ini_set('display_errors', '0');

require_once __DIR__ . '/../auth.php';
require_thuthu_access();
require_once 'config.php';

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

$action = $_POST['action'] ?? $_GET['action'] ?? '';

if ($action === 'loc_sach') {
    if (!verify_csrf_token($_POST['csrf_token'] ?? null)) {
        send_json(['success' => false, 'message' => 'Phiên biểu mẫu không hợp lệ.'], 403);
    }

    $maTheLoai = (int) ($_POST['ma_the_loai'] ?? 0);

    if ($maTheLoai > 0) {
        $stmt = $conn->prepare(
            "SELECT ma_sach, ten_sach, so_ban_con
             FROM sach
             WHERE so_ban_con > 0 AND ma_the_loai = ?
             ORDER BY ten_sach ASC"
        );
        if (!$stmt) {
            send_json(['success' => false, 'message' => 'Lỗi truy vấn danh sách sách.'], 500);
        }
        $stmt->bind_param('i', $maTheLoai);
    } else {
        $stmt = $conn->prepare(
            "SELECT ma_sach, ten_sach, so_ban_con
             FROM sach
             WHERE so_ban_con > 0
             ORDER BY ten_sach ASC"
        );
        if (!$stmt) {
            send_json(['success' => false, 'message' => 'Lỗi truy vấn danh sách sách.'], 500);
        }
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

    $maDocGiaInput = trim((string) ($_POST['ma_doc_gia'] ?? ''));
    $maSach = (int) ($_POST['ma_sach'] ?? 0);
    $ngayMuon = trim($_POST['ngay_muon'] ?? '');
    $hanTra = trim($_POST['han_tra'] ?? '');

    if ($maDocGiaInput === '' || $maSach <= 0 || $ngayMuon === '' || $hanTra === '') {
        send_json(['success' => false, 'message' => 'Vui lòng nhập đầy đủ thông tin.']);
    }

    if ($hanTra < $ngayMuon) {
        send_json(['success' => false, 'message' => 'Ngày trả không được nhỏ hơn ngày mượn.']);
    }

    $maNguoiDung = (int) ($_SESSION['user']['ma_nguoi_dung'] ?? 0);
    if ($maNguoiDung <= 0) {
        send_json(['success' => false, 'message' => 'Phiên đăng nhập không hợp lệ.'], 401);
    }

    $conn->begin_transaction();

    try {
        if (ctype_digit($maDocGiaInput)) {
            $maDocGiaId = (int) $maDocGiaInput;
            $stmtDocGia = $conn->prepare(
                "SELECT ma_doc_gia, ma_the, trang_thai, ngay_het_han
                 FROM doc_gia
                 WHERE ma_doc_gia = ?
                 LIMIT 1"
            );
            $stmtDocGia->bind_param('i', $maDocGiaId);
        } else {
            $stmtDocGia = $conn->prepare(
                "SELECT ma_doc_gia, ma_the, trang_thai, ngay_het_han
                 FROM doc_gia
                 WHERE ma_the = ?
                 LIMIT 1"
            );
            $stmtDocGia->bind_param('s', $maDocGiaInput);
        }

        $stmtDocGia->execute();
        $docGia = $stmtDocGia->get_result()->fetch_assoc();

        if (!$docGia) {
            throw new Exception('Mã thẻ độc giả không tồn tại.');
        }
        if ($docGia['trang_thai'] !== 'hoat_dong' || $docGia['ngay_het_han'] < date('Y-m-d')) {
            throw new Exception('Thẻ độc giả đã hết hạn hoặc bị khóa.');
        }

        $maDocGia = (int) $docGia['ma_doc_gia'];

        $stmtSach = $conn->prepare("SELECT so_ban_con FROM sach WHERE ma_sach = ? LIMIT 1 FOR UPDATE");
        $stmtSach->bind_param('i', $maSach);
        $stmtSach->execute();
        $sach = $stmtSach->get_result()->fetch_assoc();

        if (!$sach) {
            throw new Exception('Sách không tồn tại.');
        }
        if ((int) $sach['so_ban_con'] <= 0) {
            throw new Exception('Sách hiện đã hết, vui lòng chọn sách khác.');
        }

        $maThe = (string) $docGia['ma_the'];
        $stmtPhieu = $conn->prepare(
            "INSERT INTO phieu_muon (ma_the, ma_doc_gia, ma_nguoi_dung, ngay_muon, han_tra)
             VALUES (?, ?, ?, ?, ?)"
        );
        $stmtPhieu->bind_param('siiss', $maThe, $maDocGia, $maNguoiDung, $ngayMuon, $hanTra);
        $stmtPhieu->execute();
        $maPhieuMuon = $conn->insert_id;

        $trangThai = 'dang_muon';
        $stmtChiTiet = $conn->prepare(
            "INSERT INTO chi_tiet_muon (ma_phieu_muon, ma_sach, ngay_tra, tien_phat, trang_thai)
             VALUES (?, ?, NULL, 0, ?)"
        );
        $stmtChiTiet->bind_param('iis', $maPhieuMuon, $maSach, $trangThai);
        $stmtChiTiet->execute();

        $stmtCapNhat = $conn->prepare(
            "UPDATE sach SET so_ban_con = so_ban_con - 1 WHERE ma_sach = ? AND so_ban_con > 0"
        );
        $stmtCapNhat->bind_param('i', $maSach);
        $stmtCapNhat->execute();

        if ($stmtCapNhat->affected_rows <= 0) {
            throw new Exception('Không thể cập nhật số lượng sách.');
        }

        $conn->commit();

        send_json([
            'success' => true,
            'message' => 'Tạo phiếu mượn thành công!',
            'ma_phieu_muon' => $maPhieuMuon,
        ]);
    } catch (Throwable $e) {
        $conn->rollback();
        send_json(['success' => false, 'message' => $e->getMessage()]);
    }
}

send_json(['success' => false, 'message' => 'Hành động không hợp lệ.']);
