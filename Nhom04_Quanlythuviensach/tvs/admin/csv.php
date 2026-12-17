<?php
require_once __DIR__ . '/auth.php';
require_admin();
require_once __DIR__ . '/../db_connect.php';
require_once __DIR__ . '/../partials/book_helpers.php';
ensureBookGenreColumn($conn);

function csv_safe_cell($value): string
{
    $value = (string)($value ?? '');
    return preg_match('/^[\s]*[=+@-]/u', $value) ? "'" . $value : $value;
}

function csv_send_rows(string $filename, array $header, iterable $rows): void
{
    header('Content-Type: text/csv; charset=UTF-8');
    header('Content-Disposition: attachment; filename="' . $filename . '"');
    header('X-Content-Type-Options: nosniff');
    $output = fopen('php://output', 'wb');
    fwrite($output, "\xEF\xBB\xBF");
    fputcsv($output, $header, ',', '"', '');
    foreach ($rows as $row) {
        fputcsv($output, array_map('csv_safe_cell', $row), ',', '"', '');
    }
    fclose($output);
    exit;
}

$action = (string)($_GET['action'] ?? '');
$headers = ['ten_sach', 'tac_gia', 'nam_xuat_ban', 'the_loai', 'tong_so_ban'];
if ($action === 'template') {
    csv_send_rows('mau_sach_utf8.csv', $headers, []);
}
if ($action === 'export') {
    $result = $conn->query(
        'SELECT s.ten_sach, s.tac_gia, s.nam_xuat_ban, t.ten_the_loai, s.tong_so_ban
         FROM sach s LEFT JOIN the_loai t ON t.ma_the_loai = s.ma_the_loai
         ORDER BY s.ma_sach ASC'
    );
    $rows = [];
    while ($book = $result->fetch_assoc()) {
        $rows[] = [$book['ten_sach'], $book['tac_gia'], $book['nam_xuat_ban'], $book['ten_the_loai'], $book['tong_so_ban']];
    }
    csv_send_rows('danh_sach_sach.csv', $headers, $rows);
}

if ($action === 'results') {
    $report = $_SESSION['csv_import_report'] ?? ['imported' => 0, 'errors' => []];
    unset($_SESSION['csv_import_report']);
    ?>
    <!doctype html><html lang="vi"><head><meta charset="utf-8"><meta name="viewport" content="width=device-width, initial-scale=1"><title>Kết quả nhập CSV</title><link href="https://cdn.jsdelivr.net/npm/bootstrap@5.3.0/dist/css/bootstrap.min.css" rel="stylesheet"></head>
    <body class="bg-light"><main class="container py-4"><h1 class="h3">Kết quả nhập danh sách sách</h1>
    <div class="alert alert-info">Đã thêm <?= (int)$report['imported'] ?> sách thành công.</div>
    <?php if (!$report['errors']): ?><p>Không phát hiện dòng lỗi.</p><?php else: ?>
    <div class="alert alert-warning">Có <?= count($report['errors']) ?> dòng bị bỏ qua:</div>
    <ul class="list-group mb-3"><?php foreach ($report['errors'] as $message): ?><li class="list-group-item"><?= htmlspecialchars($message, ENT_QUOTES, 'UTF-8') ?></li><?php endforeach; ?></ul>
    <?php endif; ?><a class="btn btn-primary" href="books.php">Quay lại quản lý sách</a></main></body></html>
    <?php
    exit;
}

if (($_SERVER['REQUEST_METHOD'] ?? '') !== 'POST') {
    http_response_code(405);
    header('Allow: POST');
    exit('Phương thức không được hỗ trợ.');
}
require_post_csrf();

$errors = [];
$validRows = [];
$maxBytes = 2 * 1024 * 1024;
$maxRows = 1000;
$file = $_FILES['csv_file'] ?? null;
if (!is_array($file) || ($file['error'] ?? UPLOAD_ERR_NO_FILE) !== UPLOAD_ERR_OK || !is_uploaded_file($file['tmp_name'] ?? '')) {
    $errors[] = 'Không nhận được tệp tải lên hợp lệ.';
} elseif (($file['size'] ?? 0) <= 0 || $file['size'] > $maxBytes) {
    $errors[] = 'Tệp phải có dung lượng lớn hơn 0 và không vượt quá 2 MB.';
} elseif (strtolower(pathinfo((string)($file['name'] ?? ''), PATHINFO_EXTENSION)) !== 'csv') {
    $errors[] = 'Chỉ chấp nhận tệp có phần mở rộng .csv.';
} elseif (!mb_check_encoding(file_get_contents($file['tmp_name']), 'UTF-8')) {
    $errors[] = 'Tệp không phải mã hóa UTF-8. Hãy lưu lại tệp với mã hóa UTF-8 rồi nhập lại.';
} else {
    $handle = fopen($file['tmp_name'], 'rb');
    if ($handle === false) {
        $errors[] = 'Không thể đọc tệp CSV.';
    } else {
        $header = fgetcsv($handle, 10000, ',', '"', '');
        if (!$header) {
            $errors[] = 'Tệp CSV rỗng hoặc thiếu dòng tiêu đề.';
        } else {
            $header[0] = preg_replace('/^\xEF\xBB\xBF/', '', (string)$header[0]);
            if ($header !== $headers) {
                $errors[] = 'Tiêu đề cột không đúng. Hãy tải và dùng tệp CSV mẫu.';
            }
        }
        $line = 1;
        $seen = [];
        if (!$errors) {
            while (($row = fgetcsv($handle, 10000, ',', '"', '')) !== false) {
                $line++;
                if (count($row) === 1 && trim((string)$row[0]) === '') {
                    continue;
                }
                if ($line > $maxRows + 1) {
                    $errors[] = 'Đã vượt giới hạn 1.000 dòng dữ liệu; các dòng sau không được xử lý.';
                    break;
                }
                if (count($row) !== count($headers)) {
                    $errors[] = "Dòng {$line}: số cột không đúng.";
                    continue;
                }
                [$title, $author, $yearText, $genreName, $copiesText] = array_map(static fn($v) => trim((string)$v), $row);
                if ($title === '' || mb_strlen($title, 'UTF-8') > 255 || $author === '' || mb_strlen($author, 'UTF-8') > 100) {
                    $errors[] = "Dòng {$line}: tên sách/tác giả bị trống hoặc vượt giới hạn ký tự.";
                    continue;
                }
                $year = null;
                if ($yearText !== '') {
                    $year = filter_var($yearText, FILTER_VALIDATE_INT);
                    if ($year === false || $year < 1901 || $year > (int)date('Y') + 1) {
                        $errors[] = "Dòng {$line}: năm xuất bản không hợp lệ.";
                        continue;
                    }
                }
                $copies = filter_var($copiesText, FILTER_VALIDATE_INT);
                if ($copies === false || $copies < 1 || $copies > 100000) {
                    $errors[] = "Dòng {$line}: tổng số bản phải từ 1 đến 100.000.";
                    continue;
                }
                $key = mb_strtolower($title . "\0" . $author, 'UTF-8');
                if (isset($seen[$key])) {
                    $errors[] = "Dòng {$line}: sách trùng với một dòng khác trong tệp.";
                    continue;
                }
                $genreId = null;
                if ($genreName !== '') {
                    $genreStmt = $conn->prepare('SELECT ma_the_loai FROM the_loai WHERE ten_the_loai = ? LIMIT 1');
                    $genreStmt->bind_param('s', $genreName);
                    $genreStmt->execute();
                    $genre = $genreStmt->get_result()->fetch_assoc();
                    $genreStmt->close();
                    if (!$genre) {
                        $errors[] = "Dòng {$line}: không tìm thấy thể loại '{$genreName}'.";
                        continue;
                    }
                    $genreId = (int)$genre['ma_the_loai'];
                }
                $duplicate = $conn->prepare('SELECT ma_sach FROM sach WHERE ten_sach = ? AND tac_gia = ? LIMIT 1');
                $duplicate->bind_param('ss', $title, $author);
                $duplicate->execute();
                $duplicate->store_result();
                $exists = $duplicate->num_rows > 0;
                $duplicate->close();
                if ($exists) {
                    $errors[] = "Dòng {$line}: sách đã tồn tại trong thư viện (trùng tên và tác giả).";
                    continue;
                }
                $seen[$key] = true;
                $validRows[] = [$line, $title, $author, $year, $genreId, $copies];
            }
        }
        fclose($handle);
        if ($line <= 1 && !$errors) {
            $errors[] = 'Tệp không có dòng dữ liệu.';
        }
    }
}

$imported = 0;
if ($validRows) {
    try {
        $conn->begin_transaction();
        $insert = $conn->prepare(
            'INSERT INTO sach (ten_sach, tac_gia, nam_xuat_ban, ma_the_loai, tong_so_ban, so_ban_con)
             VALUES (?, ?, ?, ?, ?, ?)'
        );
        foreach ($validRows as [, $title, $author, $year, $genreId, $copies]) {
            $available = $copies;
            $insert->bind_param('ssiiii', $title, $author, $year, $genreId, $copies, $available);
            $insert->execute();
            $imported++;
        }
        $conn->commit();
    } catch (Throwable $e) {
        $conn->rollback();
        error_log('[book CSV import] ' . $e->getMessage());
        $imported = 0;
        $errors[] = 'Không thể hoàn tất nhập dữ liệu do lỗi cơ sở dữ liệu. Không có dòng nào được lưu.';
    }
}

$_SESSION['csv_import_report'] = ['imported' => $imported, 'errors' => array_slice($errors, 0, 100)];
header('Location: csv.php?action=results');
exit;
