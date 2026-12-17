<?php
if ($_SERVER["REQUEST_METHOD"] !== "POST") {
    header("Location: index.php");
    exit;
}

$id = filter_input(INPUT_POST, "id", FILTER_VALIDATE_INT);
if (!$id || $id < 1) {
    header("Location: index.php");
    exit;
}

include "db_connect.php";
$stmt = $conn->prepare("DELETE FROM sach WHERE ma_sach = ?");
$stmt->bind_param("i", $id);
$stmt->execute();
header("Location: index.php");
exit;
