
<?php
ob_start();

function tra_json($data, $status = 200) {
    while (ob_get_level() > 0) {
        ob_end_clean();
    }

    http_response_code($status);
    header('Content-Type: application/json; charset=utf-8');

    echo json_encode($data, JSON_UNESCAPED_UNICODE);
    exit;
}

try {
    require_once __DIR__ . '/../auth.php';
    require_thuthu_access();

    require_once __DIR__ . '/config.php';

    $action = $_POST['action'] ?? $_GET['action'] ?? '';

    // 1. Lọc sách theo thể loại
    if ($action === 'loc_sach') {

        if (!verify_csrf_token($_POST['csrf_token'] ?? null)) {
            tra_json([
                'success' => false,
                'message' => 'Phiên biểu mẫu không hợp lệ.'
            ], 403);
        }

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

    // 2. Tạo phiếu mượn
    if ($action === 'tao_phieu') {

        if (!verify_csrf_token($_POST['csrf_token'] ?? null)) {
            tra_json([
                'success' => false,
                'message' => 'Phiên biểu mẫu không hợp lệ.'
            ], 403);
        }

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
            ]);
        }

        if ($hanTra < $ngayMuon) {
            tra_json([
                'success' => false,
                'message' => 'Ngày trả không được nhỏ hơn ngày mượn.'
            ]);
        }

        $conn->begin_transaction();

        try {

            // Kiểm tra độc giả
            if (ctype_digit($maDocGiaInput)) {

                $stmt = $conn->prepare(
                    "SELECT ma_doc_gia, ma_the, trang_thai, ngay_het_han
                     FROM doc_gia
                     WHERE ma_doc_gia = ?
                     LIMIT 1"
                );

                $stmt->bind_param('i', $maDocGiaInput);

            } else {

                $stmt = $conn->prepare(
                    "SELECT ma_doc_gia, ma_the, trang_thai, ngay_het_han
                     FROM doc_gia
                     WHERE ma_the = ?
                     LIMIT 1"
                );

                $stmt->bind_param('s', $maDocGiaInput);
            }

            $stmt->execute();
            $docGia = $stmt->get_result()->fetch_assoc();

            if (!$docGia) {
                throw new Exception('Mã thẻ độc giả không tồn tại.');
            }

            if ($docGia['ngay_het_han'] < date('Y-m-d')) {
                throw new Exception('Thẻ độc giả đã hết hạn.');
            }

            $maDocGia = (int)$docGia['ma_doc_gia'];

            // Kiểm tra sách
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

            // Tạo phiếu mượn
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

            // Thêm chi tiết mượn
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

            // Cập nhật số lượng sách
            $stmtCapNhat = $conn->prepare(
                "UPDATE sach
                 SET so_ban_con = so_ban_con - 1
                 WHERE ma_sach = ? AND so_ban_con > 0"
            );

            $stmtCapNhat->bind_param('i', $maSach);
            $stmtCapNhat->execute();

            if ($stmtCapNhat->affected_rows !== 1) {
                throw new Exception('Không thể cập nhật số lượng sách.');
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

    tra_json([
        'success' => false,
        'message' => 'Hành động không hợp lệ.'
    ]);

} catch (Throwable $e) {

    error_log('[ajax_muon_sach] ' . $e->getMessage());

    tra_json([
        'success' => false,
        'message' => 'Có lỗi xảy ra khi xử lý. Vui lòng kiểm tra lại dữ liệu hoặc liên hệ quản trị viên.'
    ], 500);
}
