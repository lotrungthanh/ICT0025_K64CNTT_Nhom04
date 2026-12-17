<?php
require_once __DIR__ . '/auth.php';
require_admin();
?>
<?php
if ($_SERVER["REQUEST_METHOD"] !== "POST") {
    header("Location: books.php");
    exit;
}

$id = filter_input(INPUT_POST, "id", FILTER_VALIDATE_INT);
if (!$id || $id < 1) {
    header("Location: books.php");
    exit;
}

require_once __DIR__ . '/../db_connect.php';
$check = $conn->prepare(
    "SELECT ma_sach FROM chi_tiet_muon WHERE ma_sach=? AND trang_thai='dang_muon' LIMIT 1"
);
$check->bind_param("i", $id);
$check->execute();
$check->store_result();
if ($check->num_rows > 0) {
    $check->close();
    header("Location: books.php?error=book_in_use");
    exit;
}
$check->close();

$delete = $conn->prepare("DELETE FROM sach WHERE ma_sach = ?");
$delete->bind_param("i", $id);
$delete->execute();
header("Location: books.php");
exit;
