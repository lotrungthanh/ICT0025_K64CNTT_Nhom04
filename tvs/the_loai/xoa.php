<?php
require_once '../config/db.php';
$id = (int)$_GET['id'];
mysqli_query($conn, "DELETE FROM the_loai WHERE ma_the_loai=$id");
header("Location: index.php");
exit;
?>