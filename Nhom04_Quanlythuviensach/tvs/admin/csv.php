<?php
require_once __DIR__ . '/../auth.php';
require_thuthu_access();
require_once __DIR__ . '/../db_connect.php';
require_once __DIR__ . '/../partials/book_helpers.php';
require_once __DIR__ . '/../partials/csv_helpers.php';
ensureBookGenreColumn($conn);

$action = (string)($_GET['action'] ?? '');
$newBookHeaders = ['ten_sach', 'tac_gia', 'nam_xuat_ban', 'the_loai', 'tong_so_ban'];
$snapshotHeaders = ['ma_sach', 'ten_sach', 'tac_gia', 'nam_xuat_ban', 'the_loai', 'tong_so_ban', 'so_ban_con'];
if ($action === 'template') {
    csv_send_rows('mau_sach_utf8.csv', $newBookHeaders, []);
}
if ($action === 'export') {
    $result = $conn->query(
        'SELECT s.ma_sach, s.ten_sach, s.tac_gia, s.nam_xuat_ban, t.ten_the_loai, s.tong_so_ban, s.so_ban_con
         FROM sach s LEFT JOIN the_loai t ON t.ma_the_loai = s.ma_the_loai
         ORDER BY s.ma_sach ASC'
    );
    $rows = csv_rows_from_result($result, static fn(array $book): array => [
        $book['ma_sach'], $book['ten_sach'], $book['tac_gia'], $book['nam_xuat_ban'],
        $book['ten_the_loai'], $book['tong_so_ban'], $book['so_ban_con'],
    ]);
    csv_send_rows('danh_sach_sach.csv', $snapshotHeaders, $rows);
}

if ($action === 'results') {
    $report = $_SESSION['csv_import_report'] ?? ['inserted' => 0, 'updated' => 0, 'error_count' => 0, 'errors' => []];
    unset($_SESSION['csv_import_report']);
    $report['errors'] = is_array($report['errors'] ?? null) ? $report['errors'] : [];
    ?>
<!doctype html>
<html lang="vi">

<head>
    <meta charset="utf-8">
    <meta name="viewport" content="width=device-width, initial-scale=1">
    <title>Kết quả nhập CSV</title>
    <link href="https://cdn.jsdelivr.net/npm/bootstrap@5.3.0/dist/css/bootstrap.min.css" rel="stylesheet">
</head>

<body class="bg-light">
    <main class="container py-4">
        <h1 class="h3">Kết quả nhập danh sách sách</h1>
        <div class="alert alert-info">Đã thêm <?= (int)($report['inserted'] ?? 0) ?> sách mới; cập nhật <?= (int)($report['updated'] ?? 0) ?> sách hiện có.</div>
        <?php if ((int)($report['error_count'] ?? count($report['errors'])) === 0): ?><p>Không phát hiện dòng lỗi.</p><?php else: ?>
        <div class="alert alert-warning">Có <?= (int)($report['error_count'] ?? count($report['errors'])) ?> dòng bị bỏ qua.</div>
        <?php if (count($report['errors']) < (int)($report['error_count'] ?? count($report['errors']))): ?><p>Hiển thị tối đa 100 lỗi đầu tiên.</p><?php endif; ?>
        <ul class="list-group mb-3"><?php foreach ($report['errors'] as $message): ?><li class="list-group-item">
                <?= htmlspecialchars($message, ENT_QUOTES, 'UTF-8') ?></li><?php endforeach; ?></ul>
        <?php endif; ?><a class="btn btn-primary"
            href="<?= (($_SESSION['user']['vai_tro'] ?? '') === 'quan_tri') ? '/tvs/admin/books.php' : '/tvs/thuthu/baocao.php' ?>">Quay
            lại</a>
    </main>
</body>

</html>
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
$uploadError = is_array($file) ? (int)($file['error'] ?? UPLOAD_ERR_NO_FILE) : UPLOAD_ERR_NO_FILE;
if ($uploadError === UPLOAD_ERR_NO_FILE) {
    $errors[] = 'Hãy chọn một tệp CSV để nhập.';
} elseif ($uploadError === UPLOAD_ERR_INI_SIZE || $uploadError === UPLOAD_ERR_FORM_SIZE) {
    $errors[] = 'Tệp vượt quá giới hạn tải lên của máy chủ.';
} elseif (!is_array($file) || $uploadError !== UPLOAD_ERR_OK || !is_uploaded_file((string)($file['tmp_name'] ?? ''))) {
    $errors[] = 'Không nhận được tệp tải lên hợp lệ.';
} elseif (($file['size'] ?? 0) <= 0 || $file['size'] > $maxBytes) {
    $errors[] = 'Tệp phải có dung lượng lớn hơn 0 và không vượt quá 2 MB.';
} elseif (strtolower(pathinfo((string)($file['name'] ?? ''), PATHINFO_EXTENSION)) !== 'csv') {
    $errors[] = 'Chỉ chấp nhận tệp có phần mở rộng .csv.';
} elseif (($csvContents = file_get_contents($file['tmp_name'])) === false) {
    $errors[] = 'Không thể đọc tệp CSV.';
} elseif (!mb_check_encoding($csvContents, 'UTF-8')) {
    $errors[] = 'Tệp không phải mã hóa UTF-8. Hãy lưu lại tệp với mã hóa UTF-8 rồi nhập lại.';
} else {
    $handle = fopen($file['tmp_name'], 'rb');
    if ($handle === false) {
        $errors[] = 'Không thể đọc tệp CSV.';
    } else {
        // Mẫu 5 cột chỉ thêm sách mới; snapshot 7 cột cập nhật sách theo mã,
        // đồng thời kiểm tra tồn kho khớp với các phiếu mượn đang mở.
        $importSchemas = [
            'new' => $newBookHeaders,
            'snapshot' => $snapshotHeaders,
        ];
        $delimiter = ',';
        $header = fgetcsv($handle, 0, $delimiter, '"', '');
        if (!is_array($header) || !$header) {
            $errors[] = 'Tệp CSV rỗng hoặc thiếu dòng tiêu đề.';
        } else {
            $header[0] = preg_replace('/^\xEF\xBB\xBF/', '', (string)$header[0]);
            $importMode = array_search($header, $importSchemas, true);
            if ($importMode === false) {
                rewind($handle);
                $semicolonHeader = fgetcsv($handle, 0, ';', '"', '');
                if (is_array($semicolonHeader) && $semicolonHeader) {
                    $semicolonHeader[0] = preg_replace('/^\xEF\xBB\xBF/', '', (string)$semicolonHeader[0]);
                }
                $importMode = is_array($semicolonHeader)
                    ? array_search($semicolonHeader, $importSchemas, true)
                    : false;
                if ($importMode !== false) {
                    $delimiter = ';';
                } else {
                    $errors[] = 'Tiêu đề cột không đúng. Hãy dùng mẫu 5 cột hoặc tệp xuất danh sách sách 7 cột.';
                }
            }
        }
        $recordNumber = 1;
        $dataRows = 0;
        $seen = [];
        if (!$errors) {
            $genreLookup = $conn->prepare('SELECT ma_the_loai FROM the_loai WHERE ten_the_loai = ? LIMIT 1');
            while (($row = fgetcsv($handle, 0, $delimiter, '"', '')) !== false) {
                $recordNumber++;
                if (count($row) === 1 && trim((string)$row[0]) === '') {
                    continue;
                }
                $dataRows++;
                if ($dataRows > $maxRows) {
                    $errors[] = 'Đã vượt giới hạn 1.000 dòng dữ liệu; các dòng sau không được xử lý.';
                    break;
                }
                $expectedColumnCount = count($importSchemas[$importMode]);
                if (count($row) !== $expectedColumnCount) {
                    $errors[] = "Bản ghi {$recordNumber}: số cột không đúng.";
                    continue;
                }

                $sourceId = null;
                if ($importMode === 'snapshot') {
                    $sourceId = filter_var(trim((string)$row[0]), FILTER_VALIDATE_INT);
                    $title = csv_restore_exported_cell((string)$row[1]);
                    $author = csv_restore_exported_cell((string)$row[2]);
                    $yearText = trim((string)$row[3]);
                    $genreName = csv_restore_exported_cell((string)$row[4]);
                    $copiesText = trim((string)$row[5]);
                    $availableText = trim((string)$row[6]);
                } else {
                    [$title, $author, $yearText, $genreName, $copiesText] = array_map(
                        static fn($value) => trim((string)$value),
                        $row
                    );
                    $availableText = $copiesText;
                }

                if ($importMode === 'snapshot' && ($sourceId === false || $sourceId < 1 || $sourceId > 4294967295)) {
                    $errors[] = "Bản ghi {$recordNumber}: mã sách không hợp lệ.";
                    continue;
                }
                if (trim($title) === '' || mb_strlen($title, 'UTF-8') > 255 || trim($author) === '' || mb_strlen($author, 'UTF-8') > 100) {
                    $errors[] = "Bản ghi {$recordNumber}: tên sách/tác giả bị trống hoặc vượt giới hạn ký tự.";
                    continue;
                }
                $year = null;
                if ($yearText !== '') {
                    $year = filter_var($yearText, FILTER_VALIDATE_INT);
                    if ($year === false || $year < 1901 || $year > (int)date('Y') + 1) {
                        $errors[] = "Bản ghi {$recordNumber}: năm xuất bản không hợp lệ.";
                        continue;
                    }
                }
                $copies = filter_var($copiesText, FILTER_VALIDATE_INT);
                if ($copies === false || $copies < 1 || $copies > 65535) {
                    $errors[] = "Bản ghi {$recordNumber}: tổng số bản phải từ 1 đến 65.535.";
                    continue;
                }
                $available = filter_var($availableText, FILTER_VALIDATE_INT);
                if ($available === false || $available < 0 || $available > $copies) {
                    $errors[] = "Bản ghi {$recordNumber}: số bản còn phải từ 0 đến tổng số bản.";
                    continue;
                }
                $key = mb_strtolower($title . "\0" . $author, 'UTF-8');
                if (isset($seen['book:' . $key]) || ($sourceId !== null && isset($seen['id:' . $sourceId]))) {
                    $errors[] = "Bản ghi {$recordNumber}: sách trùng với một bản ghi khác trong tệp.";
                    continue;
                }

                $genreId = null;
                if (trim($genreName) !== '') {
                    $genreLookup->bind_param('s', $genreName);
                    $genreLookup->execute();
                    $genre = $genreLookup->get_result()->fetch_assoc();
                    if (!$genre) {
                        $errors[] = "Bản ghi {$recordNumber}: không tìm thấy thể loại '{$genreName}'.";
                        continue;
                    }
                    $genreId = (int)$genre['ma_the_loai'];
                }

                $seen['book:' . $key] = true;
                if ($sourceId !== null) {
                    $seen['id:' . $sourceId] = true;
                }
                $validRows[] = [
                    'record' => $recordNumber,
                    'mode' => $importMode,
                    'source_id' => $sourceId,
                    'title' => $title,
                    'author' => $author,
                    'year' => $year,
                    'genre_id' => $genreId,
                    'copies' => $copies,
                    'available' => $available,
                ];
            }
            $genreLookup->close();
        }
        fclose($handle);
        if ($dataRows === 0 && !$errors) {
            $errors[] = 'Tệp không có dòng dữ liệu.';
        }
    }
}

$inserted = 0;
$updated = 0;
if ($validRows) {
    $transactionStarted = false;
    try {
        $conn->begin_transaction();
        $transactionStarted = true;
        $insert = $conn->prepare(
            'INSERT INTO sach (ten_sach, tac_gia, nam_xuat_ban, ma_the_loai, tong_so_ban, so_ban_con)
             VALUES (?, ?, ?, ?, ?, ?)'
        );
        $update = $conn->prepare(
            'UPDATE sach SET nam_xuat_ban = ?, ma_the_loai = ?, tong_so_ban = ?, so_ban_con = ? WHERE ma_sach = ?'
        );
        $findById = $conn->prepare('SELECT ma_sach, ten_sach, tac_gia FROM sach WHERE ma_sach = ? FOR UPDATE');
        $findByTitleAuthor = $conn->prepare(
            'SELECT ma_sach, ten_sach, tac_gia FROM sach WHERE ten_sach = ? AND tac_gia = ? LIMIT 1 FOR UPDATE'
        );
        $findDifferentId = $conn->prepare(
            'SELECT ma_sach FROM sach WHERE ten_sach = ? AND tac_gia = ? AND ma_sach <> ? LIMIT 1 FOR UPDATE'
        );
        $activeLoanCount = $conn->prepare(
            "SELECT COUNT(*) AS borrowed FROM chi_tiet_muon WHERE ma_sach = ? AND trang_thai = 'dang_muon'"
        );

        foreach ($validRows as $row) {
            $recordNumber = (int)$row['record'];
            $title = $row['title'];
            $author = $row['author'];
            $year = $row['year'];
            $genreId = $row['genre_id'];
            $copies = (int)$row['copies'];
            $available = (int)$row['available'];

            if ($row['mode'] === 'new') {
                $findByTitleAuthor->bind_param('ss', $title, $author);
                $findByTitleAuthor->execute();
                if ($findByTitleAuthor->get_result()->fetch_assoc()) {
                    $errors[] = "Bản ghi {$recordNumber}: sách đã tồn tại (trùng tên và tác giả); mẫu 5 cột chỉ thêm sách mới.";
                    continue;
                }
                $insert->bind_param('ssiiii', $title, $author, $year, $genreId, $copies, $available);
                $insert->execute();
                $inserted++;
                continue;
            }

            $sourceId = (int)$row['source_id'];
            $findById->bind_param('i', $sourceId);
            $findById->execute();
            $existing = $findById->get_result()->fetch_assoc();
            if ($existing) {
                // Không cho snapshot có mã trùng ghi đè nhầm một đầu sách khác.
                if ($existing['ten_sach'] !== $title || $existing['tac_gia'] !== $author) {
                    $errors[] = "Bản ghi {$recordNumber}: mã sách {$sourceId} hiện thuộc một sách khác.";
                    continue;
                }

                $findDifferentId->bind_param('ssi', $title, $author, $sourceId);
                $findDifferentId->execute();
                if ($findDifferentId->get_result()->fetch_assoc()) {
                    $errors[] = "Bản ghi {$recordNumber}: tên sách/tác giả đã thuộc một mã sách khác.";
                    continue;
                }

                $activeLoanCount->bind_param('i', $sourceId);
                $activeLoanCount->execute();
                $borrowed = (int)$activeLoanCount->get_result()->fetch_assoc()['borrowed'];
                if ($copies - $available !== $borrowed) {
                    $errors[] = "Bản ghi {$recordNumber}: số bản còn không khớp {$borrowed} bản đang được mượn.";
                    continue;
                }

                $update->bind_param('iiiii', $year, $genreId, $copies, $available, $sourceId);
                $update->execute();
                $updated++;
                continue;
            }

            // CSV sách không chứa lịch sử mượn. Chỉ thêm sách snapshot chưa có mã
            // khi mọi bản đều còn; mã tự tăng vẫn thuộc về CSDL đích.
            $findByTitleAuthor->bind_param('ss', $title, $author);
            $findByTitleAuthor->execute();
            if ($findByTitleAuthor->get_result()->fetch_assoc()) {
                $errors[] = "Bản ghi {$recordNumber}: sách đã tồn tại dưới mã sách khác.";
                continue;
            }
            if ($available !== $copies) {
                $errors[] = "Bản ghi {$recordNumber}: không thể nhập sách đang được mượn nếu thiếu phiếu mượn tương ứng.";
                continue;
            }
            $insert->bind_param('ssiiii', $title, $author, $year, $genreId, $copies, $available);
            $insert->execute();
            $inserted++;
        }
        $conn->commit();
    } catch (Throwable $e) {
        if ($transactionStarted) {
            $conn->rollback();
        }
        error_log('[book CSV import] ' . $e->getMessage());
        $inserted = 0;
        $updated = 0;
        $errors[] = 'Không thể hoàn tất giao dịch CSDL. Các thay đổi trong lượt nhập này đã được hoàn tác.';
    }
}

$_SESSION['csv_import_report'] = [
    'inserted' => $inserted,
    'updated' => $updated,
    'error_count' => count($errors),
    'errors' => array_slice($errors, 0, 100),
];
header('Location: csv.php?action=results');
exit;
