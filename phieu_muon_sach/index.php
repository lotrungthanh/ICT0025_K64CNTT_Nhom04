<?php
require_once 'config.php';

$thong_bao = "";

if ($_SERVER["REQUEST_METHOD"] == "POST") {
    $ma_doc_gia    = $_POST['ma_doc_gia'];
    $ma_sach       = $_POST['ma_sach'];
    $ngay_muon     = $_POST['ngay_muon'];
    $han_tra       = $_POST['han_tra'];
    $ma_nguoi_dung = 1; // ID thủ thư/người dùng đang đăng nhập

    $sql_phieu = "INSERT INTO phieu_muon (ma_doc_gia, ma_nguoi_dung, ngay_muon, han_tra) 
                  VALUES ('$ma_doc_gia', '$ma_nguoi_dung', '$ngay_muon', '$han_tra')";

    if ($conn->query($sql_phieu) === TRUE) {
        $ma_phieu_muon = $conn->insert_id;

        $sql_ct = "INSERT INTO chi_tiet_muon (ma_phieu_muon, ma_sach, ngay_tra, tien_phat, trang_thai) 
                   VALUES ('$ma_phieu_muon', '$ma_sach', NULL, 0, 'dang_muon')";

        if ($conn->query($sql_ct) === TRUE) {
            $conn->query("UPDATE sach SET so_ban_con = so_ban_con - 1 WHERE ma_sach = '$ma_sach'");
            $thong_bao = "<div class='alert success'>Tạo phiếu mượn thành công! (Mã phiếu: <strong>$ma_phieu_muon</strong>)</div>";
        } else {
            $thong_bao = "<div class='alert error'>Lỗi chi tiết mượn: " . $conn->error . "</div>";
        }
    } else {
        $thong_bao = "<div class='alert error'>Lỗi tạo phiếu mượn (Kiểm tra lại Mã thẻ độc giả): " . $conn->error . "</div>";
    }
}

$ds_the_loai = $conn->query("SELECT * FROM the_loai ORDER BY ten_the_loai ASC");
$ds_sach     = $conn->query("SELECT * FROM sach WHERE so_ban_con > 0 ORDER BY ten_sach ASC");
?>

<!DOCTYPE html>
<html lang="vi">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title>Phiếu Mượn Sách</title>
    <link rel="stylesheet" href="style.css">
</head>
<body>

<div class="container">
    <h2>PHIẾU MƯỢN SÁCH</h2>

    <?php echo $thong_bao; ?>

    <form method="POST" action="">
        <!-- 1. Mã thẻ -->
        <div class="form-group">
            <label for="ma_doc_gia">Mã thẻ (Mã độc giả):</label>
            <input type="number" id="ma_doc_gia" name="ma_doc_gia" placeholder="Nhập mã thẻ độc giả..." required>
        </div>

        <!-- 2. Thể loại sách muốn mượn -->
        <div class="form-group">
            <label for="the_loai">Thể loại sách muốn mượn:</label>
            <select id="the_loai" onchange="locSach()">
                <option value="">-- Tất cả thể loại --</option>
                <?php if ($ds_the_loai && $ds_the_loai->num_rows > 0): ?>
                    <?php while($tl = $ds_the_loai->fetch_assoc()): ?>
                        <option value="<?php echo $tl['ma_the_loai']; ?>">
                            <?php echo htmlspecialchars($tl['ten_the_loai']); ?>
                        </option>
                    <?php endwhile; ?>
                <?php endif; ?>
            </select>
        </div>

        <div class="form-group">
            <label for="danh_sach_sach">Chọn sách muốn mượn:</label>
            <select id="danh_sach_sach" name="ma_sach" required>
                <option value="">-- Chọn sách --</option>
                <?php if ($ds_sach && $ds_sach->num_rows > 0): ?>
                    <?php while($s = $ds_sach->fetch_assoc()): ?>
                        <option value="<?php echo $s['ma_sach']; ?>" data-theloai="<?php echo $s['ma_the_loai']; ?>">
                            <?php echo htmlspecialchars($s['ten_sach']) . " (Còn lại: " . $s['so_ban_con'] . ")"; ?>
                        </option>
                    <?php endwhile; ?>
                <?php endif; ?>
            </select>
        </div>

        <!-- 3. Ngày mượn, ngày trả -->
        <div class="form-group">
            <label for="ngay_muon">Ngày mượn:</label>
            <input type="date" id="ngay_muon" name="ngay_muon" value="<?php echo date('Y-m-d'); ?>" required>
        </div>

        <div class="form-group">
            <label for="han_tra">Ngày trả (Hạn trả):</label>
            <input type="date" id="han_tra" name="han_tra" required>
        </div>

        <button type="submit">Xác nhận mượn sách</button>
    </form>
</div>

<script>
    function locSach() {
        var maTheLoai = document.getElementById("the_loai").value;
        var selectSach = document.getElementById("danh_sach_sach");
        var options = selectSach.options;

        for (var i = 1; i < options.length; i++) {
            var tlSach = options[i].getAttribute("data-theloai");
            options[i].style.display = (maTheLoai === "" || tlSach === maTheLoai) ? "block" : "none";
        }
        selectSach.value = "";
    }
</script>

</body>
</html>
