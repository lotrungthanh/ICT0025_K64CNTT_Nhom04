<?php

/**
 * Các hàm xuất CSV dùng chung: UTF-8 có BOM, dấu chấm phẩy cho Excel tiếng Việt
 * và escape ô bắt đầu bằng ký tự có thể bị bảng tính hiểu là công thức.
 */
function csv_protect_cell($value): string
{
    $value = (string)($value ?? '');

    // Nhân đôi dấu nháy đơn thật để lúc nhập snapshot phân biệt được với dấu
    // nháy đơn được thêm bên dưới nhằm ngăn bảng tính chạy công thức.
    if ($value !== '' && $value[0] === "'") {
        return "'" . $value;
    }

    return preg_match('/^[\s]*[=+@-]/u', $value) ? "'" . $value : $value;
}

/** Gỡ đúng tiền tố an toàn do csv_protect_cell() thêm khi nhập snapshot. */
function csv_restore_exported_cell(string $value): string
{
    if (str_starts_with($value, "''")) {
        return substr($value, 1);
    }

    return preg_match("/^'[\\s]*[=+@-]/u", $value) ? substr($value, 1) : $value;
}

/** Gửi CSV theo luồng để không phải giữ toàn bộ dòng xuất trong bộ nhớ. */
function csv_send_rows(string $filename, array $headers, iterable $rows, string $delimiter = ';'): void
{
    header('Content-Type: text/csv; charset=UTF-8');
    header('Content-Disposition: attachment; filename="' . $filename . '"');
    header('X-Content-Type-Options: nosniff');

    $output = fopen('php://output', 'wb');
    if ($output === false) {
        throw new RuntimeException('Cannot open CSV output stream.');
    }

    fwrite($output, "\xEF\xBB\xBF");
    fputcsv($output, $headers, $delimiter, '"', '');
    foreach ($rows as $row) {
        fputcsv($output, array_map('csv_protect_cell', $row), $delimiter, '"', '');
    }
    fclose($output);
    exit;
}

/** Chuyển kết quả mysqli thành các dòng phát sinh dần khi xuất tệp lớn. */
function csv_rows_from_result(mysqli_result $result, callable $map): Generator
{
    while ($row = $result->fetch_assoc()) {
        yield $map($row);
    }
}
