<?php
/**
 * Tạo một phiếu mượn gồm một hoặc nhiều cuốn sách.
 * Hàm kiểm tra độc giả, ngày tháng, số lượng sách và cập nhật kho trong cùng một giao dịch.
 */
function taoPhieuMuon(
    mysqli $conn,
    string $maThe,
    array $danhSachMaSach,
    string $ngayMuon,
    string $hanTra,
    int $maNguoiDung
): int {
    $maThe = trim($maThe);
    $danhSachMaSach = array_map(static function ($maSach): int {
        if (!is_scalar($maSach) || !ctype_digit((string)$maSach)) {
            return 0;
        }
        return (int)$maSach;
    }, $danhSachMaSach);
    $danhSachMaSach = array_values(array_unique($danhSachMaSach));

    if ($maThe === '' || strlen($maThe) > 20) {
        throw new InvalidArgumentException('Vui lòng nhập đúng mã thẻ độc giả.');
    }
    if ($maNguoiDung <= 0) {
        throw new InvalidArgumentException('Phiên đăng nhập không hợp lệ. Vui lòng đăng nhập lại.');
    }
    if (count($danhSachMaSach) === 0) {
        throw new InvalidArgumentException('Vui lòng thêm ít nhất một cuốn sách vào phiếu.');
    }
    if (count($danhSachMaSach) > 10) {
        throw new InvalidArgumentException('Mỗi phiếu chỉ được mượn tối đa 10 đầu sách.');
    }
    foreach ($danhSachMaSach as $maSach) {
        if ($maSach <= 0) {
            throw new InvalidArgumentException('Danh sách sách có mã không hợp lệ.');
        }
    }

    // Kiểm tra ngày nhập đúng định dạng YYYY-MM-DD và ngày hạn không trước ngày mượn.
    $ngayMuonHopLe = DateTime::createFromFormat('!Y-m-d', $ngayMuon);
    $hanTraHopLe = DateTime::createFromFormat('!Y-m-d', $hanTra);
    if (!$ngayMuonHopLe || $ngayMuonHopLe->format('Y-m-d') !== $ngayMuon) {
        throw new InvalidArgumentException('Ngày mượn không hợp lệ.');
    }
    if (!$hanTraHopLe || $hanTraHopLe->format('Y-m-d') !== $hanTra) {
        throw new InvalidArgumentException('Hạn trả không hợp lệ.');
    }
    if ($hanTra < $ngayMuon) {
        throw new InvalidArgumentException('Hạn trả không được trước ngày mượn.');
    }
    if ($ngayMuon > date('Y-m-d')) {
        throw new InvalidArgumentException('Ngày mượn không được ở tương lai.');
    }

    // Khóa dòng độc giả trong giao dịch để trạng thái thẻ không đổi giữa lúc kiểm tra và lập phiếu.
    $cauLenhDocGia = $conn->prepare(
        'SELECT ma_doc_gia, ma_the, trang_thai, ngay_het_han
         FROM doc_gia WHERE ma_the = ? LIMIT 1 FOR UPDATE'
    );
    $cauLenhDocGia->bind_param('s', $maThe);
    $cauLenhDocGia->execute();
    $docGia = $cauLenhDocGia->get_result()->fetch_assoc();

    if (!$docGia) {
        throw new RuntimeException('Không tìm thấy độc giả theo mã thẻ này.');
    }
    if ($docGia['trang_thai'] !== 'hoat_dong') {
        throw new RuntimeException('Thẻ độc giả đang bị khóa.');
    }
    if ($docGia['ngay_het_han'] < date('Y-m-d')) {
        throw new RuntimeException('Thẻ độc giả đã hết hạn.');
    }

    // Sắp xếp mã sách trước khi khóa kho để giảm nguy cơ hai giao dịch chờ nhau.
    sort($danhSachMaSach, SORT_NUMERIC);
    $sachDaKiemTra = [];
    foreach ($danhSachMaSach as $maSach) {
        $cauLenhSach = $conn->prepare(
            'SELECT ten_sach, so_ban_con FROM sach WHERE ma_sach = ? LIMIT 1 FOR UPDATE'
        );
        $cauLenhSach->bind_param('i', $maSach);
        $cauLenhSach->execute();
        $sach = $cauLenhSach->get_result()->fetch_assoc();

        if (!$sach) {
            throw new RuntimeException('Có sách không còn tồn tại trong thư viện.');
        }
        if ((int)$sach['so_ban_con'] < 1) {
            throw new RuntimeException('Sách "' . $sach['ten_sach'] . '" đã hết trong kho.');
        }
        $sachDaKiemTra[] = $maSach;
    }

    // Tạo một phiếu chung cho độc giả, sau đó thêm từng cuốn vào chi tiết phiếu.
    $maDocGia = (int)$docGia['ma_doc_gia'];
    $maTheTrongCSDL = (string)$docGia['ma_the'];
    $cauLenhPhieu = $conn->prepare(
        'INSERT INTO phieu_muon (ma_the, ma_doc_gia, ma_nguoi_dung, ngay_muon, han_tra)
         VALUES (?, ?, ?, ?, ?)'
    );
    $cauLenhPhieu->bind_param('siiss', $maTheTrongCSDL, $maDocGia, $maNguoiDung, $ngayMuon, $hanTra);
    $cauLenhPhieu->execute();
    $maPhieuMuon = (int)$conn->insert_id;

    $trangThai = 'dang_muon';
    $cauLenhChiTiet = $conn->prepare(
        'INSERT INTO chi_tiet_muon (ma_phieu_muon, ma_sach, ngay_tra, tien_phat, trang_thai)
         VALUES (?, ?, NULL, 0, ?)'
    );
    $cauLenhTruKho = $conn->prepare(
        'UPDATE sach SET so_ban_con = so_ban_con - 1
         WHERE ma_sach = ? AND so_ban_con > 0'
    );

    foreach ($sachDaKiemTra as $maSach) {
        $cauLenhChiTiet->bind_param('iis', $maPhieuMuon, $maSach, $trangThai);
        $cauLenhChiTiet->execute();

        $cauLenhTruKho->bind_param('i', $maSach);
        $cauLenhTruKho->execute();
        if ($cauLenhTruKho->affected_rows !== 1) {
            throw new RuntimeException('Không thể cập nhật số lượng sách trong kho.');
        }
    }

    return $maPhieuMuon;
}
