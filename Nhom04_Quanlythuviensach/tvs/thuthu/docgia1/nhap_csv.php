<?php
/**
 * Hàm xử lý nhập danh sách độc giả từ file CSV vào bảng `doc_gia`.
 * Được gọi từ /tvs/thuthu/nhap_csv.php.
 */

// Nếu người dùng mở trực tiếp file này trên trình duyệt thì đưa về trang báo cáo
if (realpath(__FILE__) === realpath($_SERVER['SCRIPT_FILENAME'] ?? '')) {
    header('Location: /tvs/thuthu/baocao.php');
    exit;
}

/**
 * Chuyển chuỗi ngày tháng (YYYY-MM-DD hoặc DD/MM/YYYY) về chuẩn YYYY-MM-DD của MySQL.
 * Trả về null nếu ngày không hợp lệ.
 */
function parseCsvDate(string $rawDate): ?string
{
    $formats = ['!Y-m-d', '!d/m/Y', '!j/n/Y'];
    foreach ($formats as $format) {
        $date = DateTimeImmutable::createFromFormat($format, $rawDate);
        if ($date !== false && $date->format(ltrim($format, '!')) === $rawDate) {
            return $date->format('Y-m-d');
        }
    }

    return null;
}

/**
 * Đọc từng dòng từ file CSV đang mở ($handle) và thêm độc giả mới vào CSDL.
 */
function importReadersFromCsv(mysqli $conn, $handle, string $delimiter, array $colMap): array
{
    // Bước 1: Tải sẵn danh sách mã thẻ đã tồn tại để kiểm tra trùng nhanh
    $existingCards = [];
    $cardQuery = $conn->query('SELECT ma_the FROM doc_gia WHERE ma_the IS NOT NULL');
    while ($r = $cardQuery->fetch_assoc()) {
        $cardKey = mb_strtolower(trim((string)$r['ma_the']), 'UTF-8');
        if ($cardKey !== '') {
            $existingCards[$cardKey] = true;
        }
    }

    // Bước 2: Chuẩn bị câu lệnh INSERT (Prepared Statement) bằng MySQLi
    $insertStmt = $conn->prepare(
        'INSERT INTO doc_gia (ma_the, ho_ten, so_dien_thoai, dia_chi, ngay_het_han, trang_thai)
         VALUES (?, ?, ?, ?, ?, ?)'
    );

    $insertedCount = 0;
    $skippedCount = 0;
    $errorCount = 0;
    $notes = [];
    $maxNotes = 10;
    $defaultExpiry = date('Y-m-d', strtotime('+1 year'));
    $lineNumber = 1; // Dòng 1 là tiêu đề, dữ liệu bắt đầu từ dòng 2

    $getCell = static function (array $row, string $colName) use ($colMap): string {
        if (!isset($colMap[$colName])) {
            return '';
        }
        return csv_clean_cell($row[$colMap[$colName]] ?? '');
    };

    // Bước 3: Đọc từng dòng dữ liệu và lưu vào bảng doc_gia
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

        $maThe = $getCell($row, 'ma_the');
        $hoTen = $getCell($row, 'ho_ten');
        $sdt = $getCell($row, 'so_dien_thoai');
        $diaChi = $getCell($row, 'dia_chi');
        $ngayHetHanRaw = $getCell($row, 'ngay_het_han');
        $trangThaiRaw = $getCell($row, 'trang_thai');

        // Kiểm tra các trường bắt buộc và giới hạn độ dài cột
        if ($maThe === '' || $hoTen === '') {
            $errorCount++;
            if (count($notes) < $maxNotes) {
                $notes[] = "Dòng {$lineNumber}: Thiếu mã thẻ hoặc họ tên.";
            }
            continue;
        }
        if (mb_strlen($maThe, 'UTF-8') > 20 || mb_strlen($hoTen, 'UTF-8') > 100) {
            $errorCount++;
            if (count($notes) < $maxNotes) {
                $notes[] = "Dòng {$lineNumber}: Mã thẻ tối đa 20 ký tự, họ tên tối đa 100 ký tự.";
            }
            continue;
        }
        if (mb_strlen($sdt, 'UTF-8') > 15 || mb_strlen($diaChi, 'UTF-8') > 255) {
            $errorCount++;
            if (count($notes) < $maxNotes) {
                $notes[] = "Dòng {$lineNumber}: Số điện thoại tối đa 15 ký tự, địa chỉ tối đa 255 ký tự.";
            }
            continue;
        }

        // Kiểm tra ngày hết hạn (mặc định +1 năm nếu để trống)
        $ngayHetHan = $defaultExpiry;
        if ($ngayHetHanRaw !== '') {
            $parsedDate = parseCsvDate($ngayHetHanRaw);
            if ($parsedDate === null) {
                $errorCount++;
                if (count($notes) < $maxNotes) {
                    $notes[] = "Dòng {$lineNumber}: Ngày hết hạn \"{$ngayHetHanRaw}\" không hợp lệ (dùng YYYY-MM-DD hoặc DD/MM/YYYY).";
                }
                continue;
            }
            $ngayHetHan = $parsedDate;
        }

        // Chuẩn hóa trạng thái độc giả
        $statusLower = mb_strtolower(str_replace([' ', '-'], '_', $trangThaiRaw), 'UTF-8');
        if ($statusLower === '' || $statusLower === 'da_tra' || $statusLower === 'đã_trả') {
            $trangThai = 'da_tra';
        } elseif ($statusLower === 'dang_muon' || $statusLower === 'đang_mượn') {
            $trangThai = 'dang_muon';
        } else {
            $errorCount++;
            if (count($notes) < $maxNotes) {
                $notes[] = "Dòng {$lineNumber}: Trạng thái \"{$trangThaiRaw}\" không hợp lệ (chỉ nhận dang_muon hoặc da_tra).";
            }
            continue;
        }

        // Kiểm tra trùng mã thẻ
        $cardKey = mb_strtolower($maThe, 'UTF-8');
        if (isset($existingCards[$cardKey])) {
            $skippedCount++;
            if (count($notes) < $maxNotes) {
                $notes[] = "Dòng {$lineNumber}: Bỏ qua vì mã thẻ \"{$maThe}\" đã tồn tại.";
            }
            continue;
        }

        $sdtValue = $sdt !== '' ? $sdt : null;
        $diaChiValue = $diaChi !== '' ? $diaChi : null;

        // Bước 4: Lưu độc giả mới vào CSDL
        $insertStmt->bind_param(
            'ssssss',
            $maThe,
            $hoTen,
            $sdtValue,
            $diaChiValue,
            $ngayHetHan,
            $trangThai
        );
        $insertStmt->execute();

        $existingCards[$cardKey] = true;
        $insertedCount++;
    }

    return [
        'ok' => $errorCount === 0,
        'message' => "Hoàn tất nhập CSV Độc giả: Thêm mới {$insertedCount} độc giả, bỏ qua {$skippedCount} mã thẻ trùng, {$errorCount} dòng lỗi.",
        'notes' => $notes,
    ];
}
