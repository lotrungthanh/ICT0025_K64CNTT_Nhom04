<?php
/**
 * Điểm xử lý chung khi nhập file CSV từ trang Thống kê và báo cáo (/tvs/thuthu/baocao.php).
 * Tự động nhận diện file là danh sách Sách hay danh sách Độc giả dựa vào dòng tiêu đề cột.
 */
require_once __DIR__ . '/auth.php';
require_thuthu_access();

require_once __DIR__ . '/../db_connect.php';
require_once __DIR__ . '/../partials/book_helpers.php';
require_once __DIR__ . '/../partials/csv_helpers.php';
require_once __DIR__ . '/sach_nhap_csv.php';
require_once __DIR__ . '/docgia1/nhap_csv.php';

$returnTo = '/tvs/thuthu/baocao.php';

// Chỉ nhận yêu cầu gửi từ form bằng phương thức POST
if ($_SERVER['REQUEST_METHOD'] !== 'POST') {
    header('Location: ' . $returnTo);
    exit;
}

// Kiểm tra mã bảo mật CSRF
require_post_csrf();

// Hàm lưu kết quả nhập CSV vào session rồi quay lại trang Thống kê và báo cáo
function redirectWithCsvResult(string $returnTo, array $result): void
{
    $_SESSION['csv_import_result'] = $result;
    header('Location: ' . $returnTo);
    exit;
}

// Bước 1: Kiểm tra file CSV tải lên có hợp lệ không
$uploadError = csv_validate_upload($_FILES['csv_file'] ?? null);
if ($uploadError !== null) {
    redirectWithCsvResult($returnTo, [
        'ok' => false,
        'message' => $uploadError,
    ]);
}

$tmpPath = $_FILES['csv_file']['tmp_name'];
$delimiter = csv_detect_delimiter($tmpPath);
$handle = fopen($tmpPath, 'r');
if ($handle === false) {
    redirectWithCsvResult($returnTo, [
        'ok' => false,
        'message' => 'Không thể mở file CSV vừa tải lên.',
    ]);
}

// Bước 2: Đọc dòng đầu tiên làm dòng tiêu đề cột
$rawHeader = fgetcsv($handle, 0, $delimiter, '"', '');
if ($rawHeader === false || csv_is_empty_row($rawHeader)) {
    fclose($handle);
    redirectWithCsvResult($returnTo, [
        'ok' => false,
        'message' => 'File CSV không có dòng tiêu đề.',
    ]);
}

$header = csv_normalize_header($rawHeader);
$colMap = array_flip($header);

// Bước 3: Tự động nhận diện loại dữ liệu dựa trên tên các cột tiêu đề
if (isset($colMap['ten_sach'], $colMap['tac_gia'])) {
    // Đây là file CSV Sách
    ensureBookGenreColumn($conn);
    $result = importBooksFromCsv($conn, $handle, $delimiter, $colMap);
} elseif (isset($colMap['ma_the'], $colMap['ho_ten'])) {
    // Đây là file CSV Độc giả
    $result = importReadersFromCsv($conn, $handle, $delimiter, $colMap);
} else {
    $result = [
        'ok' => false,
        'message' => 'Không nhận diện được loại dữ liệu CSV. File Sách cần có cột "ten_sach", "tac_gia"; file Độc giả cần có cột "ma_the", "ho_ten".',
    ];
}

fclose($handle);
redirectWithCsvResult($returnTo, $result);
