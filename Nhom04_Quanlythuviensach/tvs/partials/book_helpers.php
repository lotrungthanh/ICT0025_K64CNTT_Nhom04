<?php
// Đảm bảo bảng sách có cột liên kết thể loại.
function ensureBookGenreColumn(mysqli $conn): void
{
    $danhSachCot = $conn->query('SHOW COLUMNS FROM sach');

    while ($cot = $danhSachCot->fetch_assoc()) {
        if ($cot['Field'] === 'ma_the_loai') {
            return;
        }
    }

    $conn->query('ALTER TABLE sach ADD COLUMN ma_the_loai INT NULL');
}
