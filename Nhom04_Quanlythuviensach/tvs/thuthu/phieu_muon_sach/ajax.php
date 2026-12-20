
<?php
ob_start();

require_once __DIR__ . '/../auth.php';
require_thuthu_access();

require_once __DIR__ . '/config.php';

header('Content-Type: application/json; charset=utf-8');

function tra_json($data, $status = 200)
{
    http_response_code($status);

    // Xóa nội dung thừa trước khi trả JSON
    while (ob_get_level() > 0) {
        ob_end_clean();
    }

    header('Content-Type: application/json; charset=utf-8');

    echo json_encode(
        $data,
        JSON_UNESCAPED_UNICODE | JSON_INVALID_UTF8_SUBSTITUTE
    );
    exit;
}

try {
    $action = $_POST['action'] ?? $_GET['action'] ?? '';

    if (!in_array($action, ['loc_sach', 'tao_phieu'], true)) {
        tra_json([
            'success' => false,
            'message' => 'Hành động không hợp lệ.'
        ], 400);
    }

    if (!verify_csrf_token($_POST['csrf_token'] ?? null)) {
        tra_json([
            'success' => false,
            'message' => 'Phiên biểu mẫu không hợp lệ. Vui lòng tải lại trang.'
        ], 403);
    }

    // LỌC DANH SÁCH SÁCH
    if ($action === 'loc_sach') {
        $maTheLoai = (int)($_POST['ma_the_loai'] ?? 0);

        if ($maTheLoai > 0) {
            $stmt = $conn->prepare(
                "SELECT ma_sach, ten_sach, so_ban_con
                 FROM sach
                 WHERE so_ban_con > 0 AND ma_the_loai = ?
                 ORDER BY ten_sach ASC"
            );
            $stmt->bind_param('i', $maTheLoai);
        } else {
            $stmt = $conn->prepare(
                "SELECT ma_sach, ten_sach, so_ban_con
                 FROM sach
                 WHERE so_ban_con > 0
                 ORDER BY ten_sach ASC"
            );
        }

        $stmt->execute();
        $result = $stmt->get_result();

        $danhSach = [];

        while ($row = $result->fetch_assoc()) {
            $danhSach[] = $row;
        }

        tra_json([
            'success' => true,
            'data' => $danhSach
        ]);
    }

    // TẠO PHIẾU MƯỢN
    if ($action === 'tao_phieu') {
        $maDocGiaInput = trim((string)($_POST['ma_doc_gia'] ?? ''));
        $maSach = (int)($_POST['ma_sach'] ?? 0);
        $ngayMuon = trim($_POST['ngay_muon'] ?? '');
        $hanTra = trim($_POST['han_tra'] ?? '');

        if (
            $maDocGiaInput === '' ||
            $maSach <= 0 ||
            $ngayMuon === '' ||
            $hanTra === ''
        ) {
            tra_json([
                'success' => false,
                'message' => 'Vui lòng nhập đầy đủ thông tin.'
            ], 400);
        }

        if ($hanTra < $ngayMuon) {
            tra_json([
                'success' => false,
                'message' => 'Ngày trả không được nhỏ hơn ngày mượn.'
            ], 400);
        }

        $conn->begin_transaction();

        try {
            if (ctype_digit($maDocGiaInput)) {
                $stmtDocGia = $conn->prepare(
                    "SELECT ma_doc_gia, ma_the, ngay_het_han
                     FROM doc_gia
                     WHERE ma_doc_gia = ?
                     LIMIT 1"
                );
                $stmtDocGia->bind_param('i', $maDocGiaInput);
            } else {
                $stmtDocGia = $conn->prepare(
                    "SELECT ma_doc_gia, ma_the, ngay_het_han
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

            if ($docGia['ngay_het_han'] < date('Y-m-d')) {
                throw new Exception('Thẻ độc giả đã hết hạn.');
            }

            $maDocGia = (int)$docGia['ma_doc_gia'];

            $stmtSach = $conn->prepare(
                "SELECT so_ban_con
                 FROM sach
                 WHERE ma_sach = ?
                 LIMIT 1
                 FOR UPDATE"
            );
            $stmtSach->bind_param('i', $maSach);
            $stmtSach->execute();

            $sach = $stmtSach->get_result()->fetch_assoc();

            if (!$sach || (int)$sach['so_ban_con'] <= 0) {
                throw new Exception('Sách không tồn tại hoặc đã hết.');
            }

            $maNguoiDung = (int)$_SESSION['user']['ma_nguoi_dung'];
            $maThe = (string)$docGia['ma_the'];

            $stmtPhieu = $conn->prepare(
                "INSERT INTO phieu_muon
                 (ma_the, ma_doc_gia, ma_nguoi_dung, ngay_muon, han_tra)
                 VALUES (?, ?, ?, ?, ?)"
            );
            $stmtPhieu->bind_param(
                'siiss',
                $maThe,
                $maDocGia,
                $maNguoiDung,
                $ngayMuon,
                $hanTra
            );
            $stmtPhieu->execute();

            $maPhieuMuon = $conn->insert_id;

            $trangThai = 'dang_muon';

            $stmtChiTiet = $conn->prepare(
                "INSERT INTO chi_tiet_muon
                 (ma_phieu_muon, ma_sach, ngay_tra, tien_phat, trang_thai)
                 VALUES (?, ?, NULL, 0, ?)"
            );
            $stmtChiTiet->bind_param(
                'iis',
                $maPhieuMuon,
                $maSach,
                $trangThai
            );
            $stmtChiTiet->execute();

            $stmtCapNhat = $conn->prepare(
                "UPDATE sach
                 SET so_ban_con = so_ban_con - 1
                 WHERE ma_sach = ? AND so_ban_con > 0"
            );
            $stmtCapNhat->bind_param('i', $maSach);
            $stmtCapNhat->execute();

            if ($stmtCapNhat->affected_rows !== 1) {
                throw new Exception('Sách vừa hết trong kho.');
            }

            $conn->commit();

            tra_json([
                'success' => true,
                'message' => 'Tạo phiếu mượn thành công!',
                'ma_phieu_muon' => $maPhieuMuon
            ]);

        } catch (Throwable $e) {
            $conn->rollback();
            throw $e;
        }
    }

} catch (Throwable $e) {
    error_log('[ajax_phieu_muon] ' . $e->getMessage());

    tra_json([
        'success' => false,
        'message' => 'Đã xảy ra lỗi khi xử lý yêu cầu. Vui lòng kiểm tra lại.'
    ], 500);
}
