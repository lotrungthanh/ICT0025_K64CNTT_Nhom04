<?php
if ($_SERVER["REQUEST_METHOD"] !== "POST") {
    header("Location: add.php");
    exit;
}

$name = trim($_POST["ten_sach"] ?? "");
$author = trim($_POST["tac_gia"] ?? "");
$yearInput = trim($_POST["nam_xuat_ban"] ?? "");
$year = $yearInput === "" ? null : filter_var($yearInput, FILTER_VALIDATE_INT);
if ($name === "" || $author === "" || strlen($author) > 100 || ($yearInput !== "" && ($year === false || $year < 1901 || $year > (int)date("Y") + 1))) {
    exit("Vui lòng nhập tên sách, tác giả và năm xuất bản hợp lệ.");
}

include "db_connect.php";
$stmt = $conn->prepare("INSERT INTO sach (ten_sach, tac_gia, nam_xuat_ban) VALUES (?, ?, ?)");
$stmt->bind_param("ssi", $name, $author, $year);
$stmt->execute();
header("Location: index.php");
exit;
