<?php
require_once __DIR__ . '/../auth.php';
require_admin();
?>
<?php
require_once __DIR__ . '/../../db_connect.php';
$id = (int)$_GET['id'];
$check = $conn->prepare("SELECT ma_sach FROM sach WHERE ma_the_loai=? LIMIT 1");
$check->bind_param('i', $id);
$check->execute();
$check->store_result();
if ($check->num_rows > 0) {
    $check->close();
    header("Location: index.php?error=genre_in_use");
    exit;
}
$check->close();
$delete = $conn->prepare("DELETE FROM the_loai WHERE ma_the_loai=?");
$delete->bind_param('i', $id);
$delete->execute();
header("Location: index.php");
exit;
?>
