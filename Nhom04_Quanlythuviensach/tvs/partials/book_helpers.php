<?php
function ensureBookGenreColumn(mysqli $conn): void
{
    $columns = $conn->query('SHOW COLUMNS FROM sach');
    while ($column = $columns->fetch_assoc()) {
        if ($column['Field'] === 'ma_the_loai') {
            return;
        }
    }

    $conn->query('ALTER TABLE sach ADD COLUMN ma_the_loai INT NULL');
}
