<?php
/**
 * Xuất danh sách độc giả ra file CSV (hoặc tải file CSV mẫu nếu có tham số ?mau=1).
 * Quyền truy cập: Thủ thư hoặc Quản trị viên.
 */
require_once __DIR__ . '/config.php';
require_once __DIR__ . '/../../partials/csv_helpers.php';

// Bước 1: Định nghĩa dòng tiêu đề chuẩn cho file CSV độc giả
$headers = [
    'ma_the',
    'ho_ten',
    'so_dien_thoai',
    'dia_chi',
    'ngay_het_han',
    'trang_thai',
];

// Trường hợp người dùng bấm "Tải file mẫu (.csv)"
if (($_GET['mau'] ?? '') === '1') {
    csv_start_download('doc_gia_mau.csv');

    $output = fopen('php://output', 'w');
    csv_write_row($output, $headers);

    // Ghi 2 dòng ví dụ minh họa (ngày hết hạn YYYY-MM-DD, trạng thái: hoat_dong hoặc bi_khoa)
    csv_write_row($output, ['TV2026101', 'Nguyễn Văn An', '0912345678', 'Hà Nội', '2027-12-31', 'hoat_dong']);
    csv_write_row($output, ['TV2026102', 'Trần Thị Bình', '0987654321', 'Đà Nẵng', '2027-12-31', 'hoat_dong']);

    fclose($output);
    exit;
}

// Bước 2: Hỗ trợ lọc theo từ khóa tìm kiếm giống trang danh sách độc giả
$keyword = trim((string)($_GET['keyword'] ?? ''));
if ($keyword !== '') {
    $sql = "SELECT ma_the, ho_ten, so_dien_thoai, dia_chi, ngay_het_han, trang_thai
            FROM doc_gia
            WHERE ma_the LIKE :kw OR ho_ten LIKE :kw OR so_dien_thoai LIKE :kw
            ORDER BY ma_doc_gia ASC";
    $stmt = $pdo->prepare($sql);
    $stmt->execute(['kw' => '%' . $keyword . '%']);
} else {
    $stmt = $pdo->query(
        'SELECT ma_the, ho_ten, so_dien_thoai, dia_chi, ngay_het_han, trang_thai
         FROM doc_gia
         ORDER BY ma_doc_gia ASC'
    );
}

// Bước 3: Gửi header tải xuống file CSV và ghi từng dòng dữ liệu
$filename = 'danh_sach_doc_gia_' . date('Y-m-d') . '.csv';
csv_start_download($filename);

$output = fopen('php://output', 'w');
csv_write_row($output, $headers);

while ($dg = $stmt->fetch()) {
    $row = [
        csv_safe_cell($dg['ma_the'] ?? ''),
        csv_safe_cell($dg['ho_ten'] ?? ''),
        csv_safe_cell($dg['so_dien_thoai'] ?? ''),
        csv_safe_cell($dg['dia_chi'] ?? ''),
        csv_safe_cell($dg['ngay_het_han'] ?? ''),
        csv_safe_cell($dg['trang_thai'] ?? 'hoat_dong'),
    ];
    csv_write_row($output, $row);
}

fclose($output);
exit;
