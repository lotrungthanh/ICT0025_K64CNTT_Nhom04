<?php
require_once __DIR__ . '/auth.php';
require_admin();
?>
<?php
if ($_SERVER["REQUEST_METHOD"] !== "POST") {
    header("Location: add.php");
    exit;
}
require_post_csrf();

$name = trim($_POST["ten_sach"] ?? "");
$author = trim($_POST["tac_gia"] ?? "");
$yearInput = trim($_POST["nam_xuat_ban"] ?? "");
$year = $yearInput === "" ? null : filter_var($yearInput, FILTER_VALIDATE_INT);
$genreInput = trim($_POST["ma_the_loai"] ?? "");
$genreId = $genreInput === "" ? null : filter_var($genreInput, FILTER_VALIDATE_INT);
$totalCopies = filter_var($_POST["tong_so_ban"] ?? null, FILTER_VALIDATE_INT);
if ($name === "" || mb_strlen($name, 'UTF-8') > 255 || $author === "" || mb_strlen($author, 'UTF-8') > 100 || ($yearInput !== "" && ($year === false || $year < 1901 || $year > (int)date("Y") + 1))) {
    exit("Vui lòng nhập tên sách, tác giả và năm xuất bản hợp lệ.");
}
if ($genreInput !== "" && (!$genreId || $genreId < 1)) {
    exit("Vui lòng chọn thể loại hợp lệ.");
}
if (!$totalCopies || $totalCopies < 1) {
    exit("Vui lòng nhập tổng số bản hợp lệ.");
}

require_once __DIR__ . '/../db_connect.php';
require_once __DIR__ . '/../partials/book_helpers.php';
ensureBookGenreColumn($conn);
if ($genreId !== null) {
    $genreStmt = $conn->prepare("SELECT ma_the_loai FROM the_loai WHERE ma_the_loai = ?");
    $genreStmt->bind_param("i", $genreId);
    $genreStmt->execute();
    $genreStmt->store_result();
    if ($genreStmt->num_rows === 0) {
        exit("Không tìm thấy thể loại đã chọn.");
    }
}
$stmt = $conn->prepare(
    "INSERT INTO sach (ten_sach, tac_gia, nam_xuat_ban, ma_the_loai, tong_so_ban, so_ban_con)
     VALUES (?, ?, ?, ?, ?, ?)"
);
$availableCopies = $totalCopies;
$stmt->bind_param("ssiiii", $name, $author, $year, $genreId, $totalCopies, $availableCopies);
$stmt->execute();
header("Location: books.php");
exit;
