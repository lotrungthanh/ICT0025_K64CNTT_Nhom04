<?php
/**
 * Xuất danh sách sách ra file CSV (hoặc tải file CSV mẫu nếu có tham số ?mau=1).
 * Quyền truy cập: Thủ thư hoặc Quản trị viên.
 */
require_once __DIR__ . '/auth.php';
require_thuthu_access();

require_once __DIR__ . '/../db_connect.php';
require_once __DIR__ . '/../partials/book_helpers.php';
require_once __DIR__ . '/../partials/csv_helpers.php';

// Đảm bảo bảng sach đã có đầy đủ cột (ma_the_loai, ...)
ensureBookGenreColumn($conn);

// Bước 1: Định nghĩa dòng tiêu đề chuẩn cho file CSV sách
$headers = [
    'ma_sach',
    'ten_sach',
    'tac_gia',
    'nam_xuat_ban',
    'ten_the_loai',
    'tong_so_ban',
    'so_ban_con',
    'vi_tri_ke',
];

// Trường hợp người dùng bấm "Tải file mẫu (.csv)"
if (($_GET['mau'] ?? '') === '1') {
    csv_start_download('sach_mau.csv');

    // Mở luồng ghi trực tiếp ra trình duyệt (php://output)
    $output = fopen('php://output', 'w');

    // Ghi dòng tiêu đề và 2 dòng ví dụ minh họa (để trống ma_sach khi muốn thêm sách mới)
    csv_write_row($output, $headers);
    csv_write_row($output, ['', 'Dế Mèn Phiêu Lưu Ký', 'Tô Hoài', '1941', 'Thiếu nhi', '5', '5', 'A1-01']);
    csv_write_row($output, ['', 'Lập trình PHP cơ bản', 'Nguyễn Văn A', '2025', 'Công nghệ thông tin', '3', '3', 'B2-04']);

    fclose($output);
    exit;
}

// Bước 2: Đọc bộ lọc nếu người dùng đang lọc ở trang quản lý sách (không bắt buộc)
$keyword = trim((string)($_GET['keyword'] ?? ''));
$genreFilter = filter_input(INPUT_GET, 'genre', FILTER_VALIDATE_INT);
$genreValue = ($genreFilter && $genreFilter > 0) ? $genreFilter : 0;

// Bước 3: Truy vấn danh sách sách kèm tên thể loại từ bảng the_loai
$sql = "SELECT s.ma_sach, s.ten_sach, s.tac_gia, s.nam_xuat_ban,
               t.ten_the_loai, s.tong_so_ban, s.so_ban_con, s.vi_tri_ke
        FROM sach s
        LEFT JOIN the_loai t ON t.ma_the_loai = s.ma_the_loai
        WHERE (? = '' OR s.ten_sach LIKE ? OR s.tac_gia LIKE ?)
          AND (? = 0 OR s.ma_the_loai = ?)
        ORDER BY s.ma_sach ASC";

$stmt = $conn->prepare($sql);
$like = '%' . $keyword . '%';
$stmt->bind_param('sssii', $keyword, $like, $like, $genreValue, $genreValue);
$stmt->execute();
$result = $stmt->get_result();

// Bước 4: Gửi header tải file CSV và xuất từng dòng dữ liệu
$filename = 'danh_sach_sach_' . date('Y-m-d') . '.csv';
csv_start_download($filename);

$output = fopen('php://output', 'w');
csv_write_row($output, $headers);

while ($book = $result->fetch_assoc()) {
    $row = [
        (int)$book['ma_sach'],
        csv_safe_cell($book['ten_sach']),
        csv_safe_cell($book['tac_gia']),
        $book['nam_xuat_ban'] === null ? '' : (int)$book['nam_xuat_ban'],
        csv_safe_cell($book['ten_the_loai'] ?? ''),
        (int)$book['tong_so_ban'],
        (int)$book['so_ban_con'],
        csv_safe_cell($book['vi_tri_ke'] ?? ''),
    ];
    csv_write_row($output, $row);
}

fclose($output);
exit;
