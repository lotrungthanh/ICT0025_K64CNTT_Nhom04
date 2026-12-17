<?php
if ($_SERVER["REQUEST_METHOD"] !== "POST") {
    header("Location: index.php");
    exit;
}

$id = filter_input(INPUT_POST, "id", FILTER_VALIDATE_INT);
$name = trim($_POST["ten_sach"] ?? "");
$author = trim($_POST["tac_gia"] ?? "");
$yearInput = trim($_POST["nam_xuat_ban"] ?? "");
$year = $yearInput === "" ? null : filter_var($yearInput, FILTER_VALIDATE_INT);
if (!$id || $name === "" || $author === "" || strlen($author) > 100 || ($yearInput !== "" && ($year === false || $year < 1901 || $year > (int)date("Y") + 1))) {
    exit("Vui lòng nhập tên sách, tác giả và năm xuất bản hợp lệ.");
}

include "db_connect.php";
$stmt = $conn->prepare("UPDATE sach SET ten_sach = ?, tac_gia = ?, nam_xuat_ban = ? WHERE ma_sach = ?");
$stmt->bind_param("ssii", $name, $author, $year, $id);
$stmt->execute();
header("Location: index.php");
exit;
