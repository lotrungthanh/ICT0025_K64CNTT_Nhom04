<?php
require_once __DIR__ . '/../auth.php';
require_thuthu_access();

require_once __DIR__ . '/config.php';

$thong_bao = "";
$csrfToken = csrf_token();

// Xử lý POST dự phòng khi JavaScript không hoạt động
if ($_SERVER["REQUEST_METHOD"] === "POST") {
    if (!verify_csrf_token($_POST['csrf_token'] ?? null)) {
        $thong_bao = "<div class='alert error'>Phiên biểu mẫu không hợp lệ. Vui lòng tải lại trang.</div>";
    } else {
        $ma_doc_gia_input = trim((string)($_POST['ma_doc_gia'] ?? ''));
        $ma_sach = (int)($_POST['ma_sach'] ?? 0);
        $ngay_muon = $_POST['ngay_muon'] ?? '';
        $han_tra = $_POST['han_tra'] ?? '';
        $ma_nguoi_dung = (int)$_SESSION['user']['ma_nguoi_dung'];

        if ($ma_doc_gia_input === '' || $ma_sach <= 0 || $ngay_muon === '' || $han_tra === '') {
            $thong_bao = "<div class='alert error'>Vui lòng nhập đầy đủ thông tin.</div>";
        } elseif ($han_tra < $ngay_muon) {
            $thong_bao = "<div class='alert error'>Ngày trả không được nhỏ hơn ngày mượn.</div>";
        } else {
            $conn->begin_transaction();

            try {
                if (ctype_digit($ma_doc_gia_input)) {
                    $stmtReader = $conn->prepare(
                        "SELECT ma_doc_gia, ma_the, ngay_het_han
                         FROM doc_gia WHERE ma_doc_gia = ? LIMIT 1"
                    );
                    $stmtReader->bind_param('i', $ma_doc_gia_input);
                } else {
                    $stmtReader = $conn->prepare(
                        "SELECT ma_doc_gia, ma_the, ngay_het_han
                         FROM doc_gia WHERE ma_the = ? LIMIT 1"
                    );
                    $stmtReader->bind_param('s', $ma_doc_gia_input);
                }

                $stmtReader->execute();
                $reader = $stmtReader->get_result()->fetch_assoc();

                if (!$reader) {
                    throw new Exception('Mã thẻ độc giả không tồn tại.');
                }

                if ($reader['ngay_het_han'] < date('Y-m-d')) {
                    throw new Exception('Thẻ độc giả đã hết hạn.');
                }

                $ma_doc_gia = (int)$reader['ma_doc_gia'];

                $stmtBook = $conn->prepare(
                    "SELECT so_ban_con FROM sach
                     WHERE ma_sach = ? LIMIT 1 FOR UPDATE"
                );
                $stmtBook->bind_param('i', $ma_sach);
                $stmtBook->execute();
                $book = $stmtBook->get_result()->fetch_assoc();

                if (!$book || (int)$book['so_ban_con'] <= 0) {
                    throw new Exception('Sách không tồn tại hoặc đã hết.');
                }

                $readerCard = (string)$reader['ma_the'];

                $stmt = $conn->prepare(
                    "INSERT INTO phieu_muon
                     (ma_the, ma_doc_gia, ma_nguoi_dung, ngay_muon, han_tra)
                     VALUES (?, ?, ?, ?, ?)"
                );
                $stmt->bind_param(
                    'siiss',
                    $readerCard,
                    $ma_doc_gia,
                    $ma_nguoi_dung,
                    $ngay_muon,
                    $han_tra
                );
                $stmt->execute();

                $ma_phieu_muon = $conn->insert_id;
                $trang_thai = 'dang_muon';

                $stmt_ct = $conn->prepare(
                    "INSERT INTO chi_tiet_muon
                     (ma_phieu_muon, ma_sach, ngay_tra, tien_phat, trang_thai)
                     VALUES (?, ?, NULL, 0, ?)"
                );
                $stmt_ct->bind_param('iis', $ma_phieu_muon, $ma_sach, $trang_thai);
                $stmt_ct->execute();

                $stmtStock = $conn->prepare(
                    "UPDATE sach SET so_ban_con = so_ban_con - 1
                     WHERE ma_sach = ? AND so_ban_con > 0"
                );
                $stmtStock->bind_param('i', $ma_sach);
                $stmtStock->execute();

                if ($stmtStock->affected_rows !== 1) {
                    throw new Exception('Sách vừa hết trong kho.');
                }

                $conn->commit();

                $thong_bao = "<div class='alert success'>Tạo phiếu mượn thành công! (Mã phiếu: <strong>" .
                    htmlspecialchars((string)$ma_phieu_muon) .
                    "</strong>)</div>";

            } catch (Throwable $e) {
                $conn->rollback();
                $thong_bao = "<div class='alert error'>" .
                    htmlspecialchars($e->getMessage(), ENT_QUOTES, 'UTF-8') .
                    "</div>";
            }
        }
    }
}

// Lấy danh sách thể loại và sách
$ds_the_loai = $conn->query(
    "SELECT * FROM the_loai ORDER BY ten_the_loai ASC"
);

$ds_sach = $conn->query(
    "SELECT * FROM sach
     WHERE so_ban_con > 0
     ORDER BY ten_sach ASC"
);
?>

<!DOCTYPE html>
<html lang="vi">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title>Phiếu Mượn Sách</title>

    <link href="https://cdn.jsdelivr.net/npm/bootstrap@5.3.3/dist/css/bootstrap.min.css" rel="stylesheet">
    <link rel="stylesheet" href="/tvs/assests/css/pages/thuthu-phieu-muon-sach-index.css">
</head>

<body class="borrow-form-page">

<?php include "partials/navbar.php"; ?>

<div class="container">
    <h2>PHIẾU MƯỢN SÁCH</h2>

    <?php echo $thong_bao; ?>

    <div id="thong-bao"></div>

    <form method="POST" action="" id="form-muon-sach">

        <input
            type="hidden"
            name="csrf_token"
            value="<?= htmlspecialchars($csrfToken, ENT_QUOTES, 'UTF-8') ?>"
        >

        <div class="form-group">
            <label for="ma_doc_gia">Mã thẻ (Mã độc giả):</label>
            <input
                type="text"
                id="ma_doc_gia"
                name="ma_doc_gia"
                maxlength="20"
                placeholder="Nhập mã thẻ độc giả..."
                required
            >
        </div>

        <div class="form-group">
            <label for="the_loai">Thể loại sách muốn mượn:</label>

            <select id="the_loai" onchange="locSach()">
                <option value="">-- Tất cả thể loại --</option>

                <?php if ($ds_the_loai && $ds_the_loai->num_rows > 0): ?>
                    <?php while ($tl = $ds_the_loai->fetch_assoc()): ?>
                        <option value="<?= (int)$tl['ma_the_loai'] ?>">
                            <?= htmlspecialchars($tl['ten_the_loai'], ENT_QUOTES, 'UTF-8') ?>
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
                    <?php while ($s = $ds_sach->fetch_assoc()): ?>
                        <option
                            value="<?= (int)$s['ma_sach'] ?>"
                            data-theloai="<?= (int)$s['ma_the_loai'] ?>"
                        >
                            <?= htmlspecialchars($s['ten_sach'], ENT_QUOTES, 'UTF-8') ?>
                            (Còn lại: <?= (int)$s['so_ban_con'] ?>)
                        </option>
                    <?php endwhile; ?>
                <?php endif; ?>
            </select>
        </div>

        <div class="form-group">
            <label for="ngay_muon">Ngày mượn:</label>
            <input
                type="date"
                id="ngay_muon"
                name="ngay_muon"
                value="<?= date('Y-m-d') ?>"
                required
            >
        </div>

        <div class="form-group">
            <label for="han_tra">Ngày trả (Hạn trả):</label>
            <input type="date" id="han_tra" name="han_tra" required>
        </div>

        <button type="submit">Xác nhận mượn sách</button>

    </form>
</div>

<script>
async function docJSON(response) {
    const raw = await response.text();
    const noiDung = raw.replace(/^\uFEFF/, '').trim();

    try {
        return JSON.parse(noiDung);
    } catch (error) {
        console.error('Phản hồi máy chủ:', raw);
        throw new Error(
            'Dữ liệu máy chủ không hợp lệ. Vui lòng kiểm tra ajax.php.'
        );
    }
}

async function locSach() {
    const maTheLoai = document.getElementById('the_loai').value;
    const selectSach = document.getElementById('danh_sach_sach');

    selectSach.innerHTML =
        '<option value="">Đang tải danh sách sách...</option>';

    try {
        const formData = new FormData();

        formData.append('action', 'loc_sach');
        formData.append('ma_the_loai', maTheLoai);
        formData.append(
            'csrf_token',
            '<?= htmlspecialchars($csrfToken, ENT_QUOTES, 'UTF-8') ?>'
        );

        const response = await fetch('ajax.php', {
            method: 'POST',
            body: formData
        });

        const raw = await response.text();
const clean = raw.replace(/^\uFEFF/, '').trim();
const ketQua = JSON.parse(clean);

        if (!response.ok || !ketQua.success) {
            throw new Error(
                ketQua.message || 'Không thể tải danh sách sách.'
            );
        }

        selectSach.innerHTML =
            '<option value="">-- Chọn sách --</option>';

        if (!Array.isArray(ketQua.data) || ketQua.data.length === 0) {
            selectSach.innerHTML =
                '<option value="">-- Không có sách phù hợp --</option>';
            return;
        }

        ketQua.data.forEach(function(sach) {
            const option = document.createElement('option');

            option.value = sach.ma_sach;
            option.textContent =
                sach.ten_sach + ' (Còn lại: ' + sach.so_ban_con + ')';

            selectSach.appendChild(option);
        });

    } catch (error) {
        console.error(error);

        selectSach.innerHTML =
            '<option value="">-- Không thể tải sách --</option>';

        hienThongBao(error.message, 'error');
    }
}

function hienThongBao(message, type) {
    const khuVuc = document.getElementById('thong-bao');

    khuVuc.innerHTML = '';

    const alert = document.createElement('div');
    alert.className = 'alert ' + type;
    alert.textContent = message;

    khuVuc.appendChild(alert);
}

document.getElementById('form-muon-sach').addEventListener(
    'submit',
    async function(event) {
        event.preventDefault();

        const form = this;
        const nutGui = form.querySelector('button[type="submit"]');

        const formData = new FormData(form);
        formData.append('action', 'tao_phieu');

        nutGui.disabled = true;
        nutGui.textContent = 'Đang xử lý...';

        try {
            const response = await fetch('ajax.php', {
                method: 'POST',
                body: formData
            });

            const raw = await response.text();
const clean = raw.replace(/^\uFEFF/, '').trim();
const ketQua = JSON.parse(clean);

            if (!response.ok || !ketQua.success) {
                throw new Error(
                    ketQua.message || 'Không thể tạo phiếu mượn.'
                );
            }

            hienThongBao(
                ketQua.message + ' (Mã phiếu: ' +
                ketQua.ma_phieu_muon + ')',
                'success'
            );

            form.reset();

            document.getElementById('ngay_muon').value =
                '<?= date('Y-m-d') ?>';

            await locSach();

        } catch (error) {
            console.error(error);
            hienThongBao(error.message, 'error');

        } finally {
            nutGui.disabled = false;
            nutGui.textContent = 'Xác nhận mượn sách';
        }
    }
);
</script>

<script src="https://cdn.jsdelivr.net/npm/bootstrap@5.3.3/dist/js/bootstrap.bundle.min.js"></script>

</body>
</html>
