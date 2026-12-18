<?php
/**
 * Các hàm dùng chung để xuất (Export) và nhập (Import) file CSV.
 * Viết theo hướng đơn giản, rõ ràng và có chú thích chi tiết cho người mới học PHP.
 */

/**
 * Gửi header HTTP để trình duyệt tải xuống file .csv
 * và ghi sẵn BOM UTF-8 giúp Excel hiển thị đúng tiếng Việt có dấu.
 */
function csv_start_download(string $filename): void
{
    // Xóa bộ đệm đầu ra nếu có, tránh ký tự thừa làm hỏng file CSV
    if (ob_get_level() > 0) {
        ob_end_clean();
    }

    // Gửi thông tin cho trình duyệt biết đây là file CSV cần tải về
    header('Content-Type: text/csv; charset=UTF-8');
    header('Content-Disposition: attachment; filename="' . $filename . '"');
    header('Pragma: no-cache');
    header('Expires: 0');

    // Ghi 3 byte UTF-8 BOM ở đầu file để Excel trên Windows không bị lỗi font tiếng Việt
    echo "\xEF\xBB\xBF";
}

/**
 * Ghi một dòng dữ liệu ra file CSV.
 * Dùng dấu chấm phẩy (;) để Excel trên Windows (định dạng Việt Nam) tự tách
 * đúng từng cột A, B, C... thay vì gộp tất cả vào cột A.
 */
function csv_write_row($handle, array $row): void
{
    // Truyền đủ 5 tham số (';', '"', '') để tương thích PHP 8.4+ và chuẩn Excel
    fputcsv($handle, $row, ';', '"', '');
}

/**
 * Làm sạch giá trị trước khi ghi vào ô CSV.
 * Nếu ô bắt đầu bằng ký tự công thức (=, +, -, @, tab, xuống dòng),
 * thêm dấu nháy đơn (') phía trước để Excel không tự chạy công thức gây mất an toàn.
 */
function csv_safe_cell($value): string
{
    $text = (string)($value ?? '');
    if ($text !== '' && in_array($text[0], ['=', '+', '-', '@', "\t", "\r"], true)) {
        return "'" . $text;
    }

    return $text;
}

/**
 * Làm sạch giá trị đọc từ một ô CSV khi nhập vào hệ thống.
 * Cắt khoảng trắng thừa hai đầu và gỡ dấu nháy đơn bảo vệ công thức (nếu có khi xuất file).
 */
function csv_clean_cell($value): string
{
    $text = trim((string)($value ?? ''));

    // Nếu chuỗi bắt đầu bằng dấu ' đi kèm ký tự công thức (=, +, -, @) do hàm csv_safe_cell thêm vào
    // thì bỏ dấu ' đi để giữ nguyên dữ liệu gốc (ví dụ số điện thoại +84...)
    if (strlen($text) >= 2 && $text[0] === "'" && in_array($text[1], ['=', '+', '-', '@'], true)) {
        $text = substr($text, 1);
    }

    return $text;
}

/**
 * Xóa ký tự UTF-8 BOM (\xEF\xBB\xBF) ở đầu chuỗi nếu file CSV được lưu từ Excel.
 */
function csv_strip_bom(string $text): string
{
    if (str_starts_with($text, "\xEF\xBB\xBF")) {
        return substr($text, 3);
    }

    return $text;
}

/**
 * Tự động nhận biết file CSV dùng dấu phẩy (,) hay dấu chấm phẩy (;).
 * Lý do: Excel ở máy cài vùng Việt Nam/Châu Âu thường xuất CSV ngăn cách bằng dấu (;).
 */
function csv_detect_delimiter(string $filePath): string
{
    $handle = fopen($filePath, 'r');
    if ($handle === false) {
        return ',';
    }

    // Đọc dòng đầu tiên (dòng tiêu đề) để đếm số lượng dấu ; và dấu ,
    $firstLine = fgets($handle);
    fclose($handle);

    if ($firstLine === false) {
        return ',';
    }

    $commaCount = substr_count($firstLine, ',');
    $semicolonCount = substr_count($firstLine, ';');

    // Nếu số dấu chấm phẩy nhiều hơn dấu phẩy thì file đang dùng (;)
    if ($semicolonCount > $commaCount) {
        return ';';
    }

    return ',';
}

/**
 * Kiểm tra file CSV do người dùng tải lên form có hợp lệ hay không.
 * Trả về thông báo lỗi (string) nếu không hợp lệ, hoặc null nếu hợp lệ.
 */
function csv_validate_upload(?array $file, int $maxBytes = 5242880): ?string
{
    // 1. Kiểm tra người dùng đã chọn file chưa
    if (!$file || ($file['error'] ?? UPLOAD_ERR_NO_FILE) === UPLOAD_ERR_NO_FILE) {
        return 'Vui lòng chọn một file CSV để nhập dữ liệu.';
    }

    // 2. Kiểm tra quá trình upload lên máy chủ có bị lỗi không
    if (($file['error'] ?? UPLOAD_ERR_OK) !== UPLOAD_ERR_OK) {
        return 'Tải file lên không thành công. Vui lòng thử lại.';
    }

    // 3. Kiểm tra dung lượng file (mặc định tối đa 5MB)
    $size = (int)($file['size'] ?? 0);
    if ($size <= 0) {
        return 'File CSV đang trống, không có dữ liệu.';
    }
    if ($size > $maxBytes) {
        return 'File CSV vượt quá dung lượng cho phép (tối đa 5MB).';
    }

    // 4. Kiểm tra phần mở rộng của tên file phải là .csv
    $extension = strtolower(pathinfo((string)($file['name'] ?? ''), PATHINFO_EXTENSION));
    if ($extension !== 'csv') {
        return 'Chỉ hỗ trợ nhập từ file có định dạng .csv.';
    }

    return null;
}

/**
 * Chuẩn hóa dòng tiêu đề CSV:
 * xóa BOM ở cột đầu, cắt khoảng trắng và chuyển sang chữ thường để dễ so khớp tên cột.
 */
function csv_normalize_header(array $headerRow): array
{
    $normalized = [];
    foreach ($headerRow as $index => $columnName) {
        $name = (string)$columnName;
        if ($index === 0) {
            $name = csv_strip_bom($name);
        }
        $normalized[] = strtolower(trim($name));
    }

    return $normalized;
}

/**
 * Kiểm tra một dòng đọc từ fgetcsv() có hoàn toàn trống hay không
 * (hay gặp ở các dòng trắng cuối file khi lưu từ Excel).
 */
function csv_is_empty_row(array $row): bool
{
    foreach ($row as $cell) {
        if (trim((string)$cell) !== '') {
            return false;
        }
    }

    return true;
}

/**
 * Hiển thị thông báo kết quả nhập CSV lưu trong $_SESSION rồi xóa khỏi session
 * để khi tải lại trang (F5) thông báo không bị lặp lại.
 */
function csv_render_notice(string $sessionKey, string $style = 'bootstrap'): void
{
    if (empty($_SESSION[$sessionKey]) || !is_array($_SESSION[$sessionKey])) {
        return;
    }

    $result = $_SESSION[$sessionKey];
    unset($_SESSION[$sessionKey]);

    $ok = !empty($result['ok']);
    $message = htmlspecialchars((string)($result['message'] ?? ''), ENT_QUOTES, 'UTF-8');
    $notes = is_array($result['notes'] ?? null) ? $result['notes'] : [];

    if ($style === 'books') {
        $cssClass = $ok ? 'books-notice success' : 'books-notice error';
    } else {
        $cssClass = $ok ? 'alert alert-success mt-3' : 'alert alert-warning mt-3';
    }

    echo '<div class="' . $cssClass . '" role="status">';
    echo '<strong>' . $message . '</strong>';
    if ($notes !== []) {
        echo '<ul class="mb-0 mt-2">';
        foreach ($notes as $note) {
            echo '<li>' . htmlspecialchars((string)$note, ENT_QUOTES, 'UTF-8') . '</li>';
        }
        echo '</ul>';
    }
    echo '</div>';
}
