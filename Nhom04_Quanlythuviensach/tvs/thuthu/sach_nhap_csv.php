<?php
/**
 * Hàm xử lý nhập danh sách sách từ file CSV vào bảng `sach`.
 * Được gọi từ /tvs/thuthu/nhap_csv.php.
 */

// Nếu người dùng mở trực tiếp file này trên trình duyệt thì đưa về trang báo cáo
if (realpath(__FILE__) === realpath($_SERVER['SCRIPT_FILENAME'] ?? '')) {
    header('Location: /tvs/thuthu/baocao.php');
    exit;
}

/**
 * Đọc từng dòng từ file CSV đang mở ($handle) và thêm sách mới vào CSDL.
 */
function importBooksFromCsv(mysqli $conn, $handle, string $delimiter, array $colMap): array
{
    // Bước 1: Tải sẵn danh sách thể loại và sách hiện có để kiểm tra nhanh, tránh trùng lặp
    $genreMap = [];
    $genreQuery = $conn->query('SELECT ma_the_loai, ten_the_loai FROM the_loai');
    while ($g = $genreQuery->fetch_assoc()) {
        $key = mb_strtolower(trim((string)$g['ten_the_loai']), 'UTF-8');
        $genreMap[$key] = (int)$g['ma_the_loai'];
    }

    $existingIds = [];
    $existingBooks = [];
    $bookQuery = $conn->query('SELECT ma_sach, ten_sach, tac_gia FROM sach');
    while ($b = $bookQuery->fetch_assoc()) {
        $existingIds[(int)$b['ma_sach']] = true;
        $bookKey = mb_strtolower(trim((string)$b['ten_sach']), 'UTF-8') . '|' . mb_strtolower(trim((string)$b['tac_gia']), 'UTF-8');
        $existingBooks[$bookKey] = true;
    }

    // Bước 2: Chuẩn bị câu lệnh SQL (Prepared Statement) để dùng lại cho từng dòng
    $insertGenreStmt = $conn->prepare('INSERT INTO the_loai (ten_the_loai) VALUES (?)');
    $insertBookStmt = $conn->prepare(
        'INSERT INTO sach (ten_sach, tac_gia, nam_xuat_ban, ma_the_loai, tong_so_ban, so_ban_con, vi_tri_ke)
         VALUES (?, ?, ?, ?, ?, ?, ?)'
    );

    $insertedCount = 0;
    $skippedCount = 0;
    $errorCount = 0;
    $notes = [];
    $maxNotes = 10;
    $maxYear = (int)date('Y') + 1;
    $lineNumber = 1; // Dòng 1 là tiêu đề, dữ liệu bắt đầu từ dòng 2

    $getCell = static function (array $row, string $colName) use ($colMap): string {
        if (!isset($colMap[$colName])) {
            return '';
        }
        return csv_clean_cell($row[$colMap[$colName]] ?? '');
    };

    // Bước 3: Đọc lần lượt từng dòng dữ liệu trong file CSV
    while (($row = fgetcsv($handle, 0, $delimiter, '"', '')) !== false) {
        $lineNumber++;

        if (csv_is_empty_row($row)) {
            continue;
        }

        if (!mb_check_encoding(implode('', $row), 'UTF-8')) {
            $errorCount++;
            if (count($notes) < $maxNotes) {
                $notes[] = "Dòng {$lineNumber}: File không đúng chuẩn UTF-8 (hãy lưu lại dạng CSV UTF-8 trong Excel).";
            }
            continue;
        }

        $maSachRaw = $getCell($row, 'ma_sach');
        $tenSach = $getCell($row, 'ten_sach');
        $tacGia = $getCell($row, 'tac_gia');
        $namRaw = $getCell($row, 'nam_xuat_ban');
        $tenTheLoai = $getCell($row, 'ten_the_loai');
        $tongRaw = $getCell($row, 'tong_so_ban');
        $conRaw = $getCell($row, 'so_ban_con');
        $viTriKe = $getCell($row, 'vi_tri_ke');

        // Kiểm tra tên sách và tác giả (bắt buộc)
        if ($tenSach === '' || $tacGia === '') {
            $errorCount++;
            if (count($notes) < $maxNotes) {
                $notes[] = "Dòng {$lineNumber}: Thiếu tên sách hoặc tác giả.";
            }
            continue;
        }
        if (mb_strlen($tenSach, 'UTF-8') > 255 || mb_strlen($tacGia, 'UTF-8') > 100) {
            $errorCount++;
            if (count($notes) < $maxNotes) {
                $notes[] = "Dòng {$lineNumber}: Tên sách tối đa 255 ký tự, tác giả tối đa 100 ký tự.";
            }
            continue;
        }

        // Kiểm tra năm xuất bản (MySQL kiểu YEAR nhận từ 1901 đến năm hiện tại + 1)
        $namXuatBan = null;
        if ($namRaw !== '') {
            $namInt = filter_var($namRaw, FILTER_VALIDATE_INT);
            if ($namInt === false || $namInt < 1901 || $namInt > $maxYear) {
                $errorCount++;
                if (count($notes) < $maxNotes) {
                    $notes[] = "Dòng {$lineNumber}: Năm xuất bản \"{$namRaw}\" không hợp lệ (1901–{$maxYear}).";
                }
                continue;
            }
            $namXuatBan = $namInt;
        }

        // Kiểm tra tổng số bản (mặc định 1 nếu để trống)
        $tongSoBan = 1;
        if ($tongRaw !== '') {
            $tongInt = filter_var($tongRaw, FILTER_VALIDATE_INT);
            if ($tongInt === false || $tongInt < 1 || $tongInt > 65535) {
                $errorCount++;
                if (count($notes) < $maxNotes) {
                    $notes[] = "Dòng {$lineNumber}: Tổng số bản \"{$tongRaw}\" phải là số nguyên >= 1.";
                }
                continue;
            }
            $tongSoBan = $tongInt;
        }

        // Kiểm tra số bản còn (mặc định bằng tổng số bản nếu để trống)
        $soBanCon = $tongSoBan;
        if ($conRaw !== '') {
            $conInt = filter_var($conRaw, FILTER_VALIDATE_INT);
            if ($conInt === false || $conInt < 0 || $conInt > $tongSoBan) {
                $errorCount++;
                if (count($notes) < $maxNotes) {
                    $notes[] = "Dòng {$lineNumber}: Số bản còn \"{$conRaw}\" phải từ 0 đến {$tongSoBan}.";
                }
                continue;
            }
            $soBanCon = $conInt;
        }

        // Kiểm tra vị trí kệ và tên thể loại
        $viTriKeValue = $viTriKe === '' ? null : $viTriKe;
        if ($viTriKeValue !== null && mb_strlen($viTriKeValue, 'UTF-8') > 50) {
            $errorCount++;
            if (count($notes) < $maxNotes) {
                $notes[] = "Dòng {$lineNumber}: Vị trí kệ tối đa 50 ký tự.";
            }
            continue;
        }
        if ($tenTheLoai !== '' && mb_strlen($tenTheLoai, 'UTF-8') > 100) {
            $errorCount++;
            if (count($notes) < $maxNotes) {
                $notes[] = "Dòng {$lineNumber}: Tên thể loại tối đa 100 ký tự.";
            }
            continue;
        }

        // Kiểm tra trùng mã sách (nếu file có cột ma_sach)
        if ($maSachRaw !== '') {
            $maSachInt = filter_var($maSachRaw, FILTER_VALIDATE_INT);
            if ($maSachInt === false || $maSachInt < 1) {
                $errorCount++;
                if (count($notes) < $maxNotes) {
                    $notes[] = "Dòng {$lineNumber}: Mã sách \"{$maSachRaw}\" không hợp lệ (hãy để trống khi thêm mới).";
                }
                continue;
            }
            if (isset($existingIds[$maSachInt])) {
                $skippedCount++;
                if (count($notes) < $maxNotes) {
                    $notes[] = "Dòng {$lineNumber}: Bỏ qua vì mã sách #{$maSachInt} đã tồn tại.";
                }
                continue;
            }
        }

        // Kiểm tra trùng theo cặp (ten_sach + tac_gia)
        $bookKey = mb_strtolower($tenSach, 'UTF-8') . '|' . mb_strtolower($tacGia, 'UTF-8');
        if (isset($existingBooks[$bookKey])) {
            $skippedCount++;
            if (count($notes) < $maxNotes) {
                $notes[] = "Dòng {$lineNumber}: Bỏ qua vì sách \"{$tenSach}\" ({$tacGia}) đã có trong thư viện.";
            }
            continue;
        }

        // Tìm hoặc tự động tạo thể loại mới nếu chưa tồn tại
        $maTheLoai = null;
        if ($tenTheLoai !== '') {
            $genreKey = mb_strtolower($tenTheLoai, 'UTF-8');
            if (isset($genreMap[$genreKey])) {
                $maTheLoai = $genreMap[$genreKey];
            } else {
                $insertGenreStmt->bind_param('s', $tenTheLoai);
                $insertGenreStmt->execute();
                $maTheLoai = (int)$conn->insert_id;
                $genreMap[$genreKey] = $maTheLoai;
            }
        }

        // Bước 4: Lưu sách mới vào CSDL
        $insertBookStmt->bind_param(
            'ssiiiis',
            $tenSach,
            $tacGia,
            $namXuatBan,
            $maTheLoai,
            $tongSoBan,
            $soBanCon,
            $viTriKeValue
        );
        $insertBookStmt->execute();

        $existingBooks[$bookKey] = true;
        $insertedCount++;
    }

    return [
        'ok' => $errorCount === 0,
        'message' => "Hoàn tất nhập CSV Sách: Thêm mới {$insertedCount} sách, bỏ qua {$skippedCount} sách trùng, {$errorCount} dòng lỗi.",
        'notes' => $notes,
    ];
}
