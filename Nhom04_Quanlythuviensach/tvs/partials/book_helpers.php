<?php
function ensureBookGenreColumn(mysqli $conn): void
{
    $columns = $conn->query('SHOW COLUMNS FROM sach');
    $hasGenre = false;
    $hasCover = false;
    $hasContent = false;
    while ($column = $columns->fetch_assoc()) {
        if ($column['Field'] === 'ma_the_loai') {
            $hasGenre = true;
        }
        if ($column['Field'] === 'anh_bia') {
            $hasCover = true;
        }
        if ($column['Field'] === 'noi_dung') {
            $hasContent = true;
        }
    }

    if (!$hasGenre) {
        $conn->query('ALTER TABLE sach ADD COLUMN ma_the_loai INT NULL');
    }
    if (!$hasCover) {
        $conn->query('ALTER TABLE sach ADD COLUMN anh_bia VARCHAR(255) NULL');
    }
    if (!$hasContent) {
        $conn->query('ALTER TABLE sach ADD COLUMN noi_dung LONGTEXT NULL');
    }
}
