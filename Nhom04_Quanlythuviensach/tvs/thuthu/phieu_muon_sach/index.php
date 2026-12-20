<?php
$authCandidates = [
    __DIR__ . '/../../auth.php',
    __DIR__ . '/../../../auth.php',
    $_SERVER['DOCUMENT_ROOT'] . '/tvs/auth.php',
];
$authPath = null;
foreach ($authCandidates as $p) {
    if (is_file($p)) {
        $authPath = $p;
        break;
    }
}
if (!$authPath) {
    die('Không tìm thấy auth.php của hệ thống.');
}
require_once $authPath;
require_thuthu_access();
require_once __DIR__ . '/config.php';
require_once __DIR__ . '/borrow_helpers.php';

$thongBao = null;
$maCSRF = csrf_token();
$ngayHomNay = date('Y-m-d');
$hanTraMacDinh = date('Y-m-d', strtotime('+14 days'));

// Xử lý gửi biểu mẫu theo cách thông thường nếu trình duyệt không chạy JavaScript.
if ($_SERVER['REQUEST_METHOD'] === 'POST') {
    if (!verify_csrf_token($_POST['csrf_token'] ?? null)) {
        $thongBao = ['loai' => 'error', 'noi_dung' => 'Phiên biểu mẫu hết hạn. Hãy tải lại trang.'];
    } else {
        $danhSachMaSach = $_POST['ma_sach'] ?? [];
        if (!is_array($danhSachMaSach)) {
            $danhSachMaSach = [$danhSachMaSach];
        }

        try {
            $conn->begin_transaction();
            $maPhieuMuon = taoPhieuMuon(
                $conn,
                trim((string)($_POST['ma_doc_gia'] ?? '')),
                $danhSachMaSach,
                trim((string)($_POST['ngay_muon'] ?? '')),
                trim((string)($_POST['han_tra'] ?? '')),
                (int)$_SESSION['user']['ma_nguoi_dung']
            );
            $conn->commit();
            $thongBao = ['loai' => 'success', 'noi_dung' => 'Lập phiếu thành công. Mã phiếu: ' . $maPhieuMuon];
        } catch (Throwable $loi) {
            $conn->rollback();
            error_log('[lap_phieu_muon] ' . $loi->getMessage());
            $noiDungLoi = $loi instanceof InvalidArgumentException || $loi instanceof RuntimeException
                ? $loi->getMessage()
                : 'Không thể lập phiếu lúc này. Vui lòng thử lại.';
            $thongBao = ['loai' => 'error', 'noi_dung' => $noiDungLoi];
        }
    }
}

// Lấy dữ liệu để hiển thị thể loại và những sách hiện còn trong kho.
$danhSachTheLoai = $conn->query('SELECT ma_the_loai, ten_the_loai FROM the_loai ORDER BY ten_the_loai');
$danhSachSach = $conn->query(
    'SELECT ma_sach, ten_sach, so_ban_con, ma_the_loai
     FROM sach WHERE so_ban_con > 0 ORDER BY ten_sach'
);
?>
<!doctype html>
<html lang="vi">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1">
    <title>Lập phiếu mượn sách</title>
    <link href="https://cdn.jsdelivr.net/npm/bootstrap@5.3.3/dist/css/bootstrap.min.css" rel="stylesheet">
    <link rel="stylesheet" href="/tvs/assests/css/pages/thuthu-phieu-muon-sach-index.css">
</head>
<body class="borrow-form-page">
    <?php include __DIR__ . '/partials/navbar.php'; ?>

    <main class="container">
        <h2>LẬP PHIẾU MƯỢN SÁCH</h2>

        <?php if ($thongBao): ?>
            <div class="alert <?= $thongBao['loai'] === 'success' ? 'success' : 'error' ?>" role="status">
                <?= htmlspecialchars($thongBao['noi_dung'], ENT_QUOTES, 'UTF-8') ?>
            </div>
        <?php endif; ?>
        <div id="thong-bao" aria-live="polite"></div>

        <form method="post" id="form-muon-sach">
            <input type="hidden" name="csrf_token" value="<?= htmlspecialchars($maCSRF, ENT_QUOTES, 'UTF-8') ?>">

            <div class="form-group">
                <label for="ma_doc_gia">Mã thẻ độc giả:</label>
                <input type="text" id="ma_doc_gia" name="ma_doc_gia" maxlength="20" placeholder="Ví dụ: TV2026001" required>
            </div>

            <div class="form-group">
                <label for="the_loai">Lọc sách theo thể loại:</label>
                <select id="the_loai" onchange="locSach()">
                    <option value="">-- Tất cả thể loại --</option>
                    <?php while ($theLoai = $danhSachTheLoai->fetch_assoc()): ?>
                        <option value="<?= (int)$theLoai['ma_the_loai'] ?>">
                            <?= htmlspecialchars($theLoai['ten_the_loai'], ENT_QUOTES, 'UTF-8') ?>
                        </option>
                    <?php endwhile; ?>
                </select>
            </div>

            <div class="form-group">
                <label for="danh_sach_sach">Chọn sách muốn mượn:</label>
                <select id="danh_sach_sach" name="ma_sach[]" multiple size="6">
                    <?php while ($sach = $danhSachSach->fetch_assoc()): ?>
                        <option
                            value="<?= (int)$sach['ma_sach'] ?>"
                            data-ten-sach="<?= htmlspecialchars($sach['ten_sach'], ENT_QUOTES, 'UTF-8') ?>"
                            data-so-ban-con="<?= (int)$sach['so_ban_con'] ?>"
                        ><?= htmlspecialchars($sach['ten_sach'], ENT_QUOTES, 'UTF-8') ?> (Còn <?= (int)$sach['so_ban_con'] ?> cuốn)</option>
                    <?php endwhile; ?>
                </select>
                <button type="button" id="nut-them-sach" class="btn btn-outline-primary mt-2">Thêm sách vào phiếu</button>
                <small class="text-secondary d-block">Có thể lập một phiếu gồm nhiều đầu sách, tối đa 10 đầu sách khác nhau.</small>
            </div>

            <div class="form-group">
                <label>Sách đã chọn: <span id="so-dau-sach">0</span>/10</label>
                <div class="table-responsive">
                    <table class="table table-sm table-bordered align-middle mb-0">
                        <thead><tr><th>Tên sách</th><th>Còn trong kho</th><th>Thao tác</th></tr></thead>
                        <tbody id="danh-sach-da-chon">
                            <tr><td colspan="3" class="text-center text-secondary">Chưa thêm sách vào phiếu.</td></tr>
                        </tbody>
                    </table>
                </div>
            </div>

            <div class="form-group">
                <label for="ngay_muon">Ngày mượn:</label>
                <input type="date" id="ngay_muon" name="ngay_muon" value="<?= $ngayHomNay ?>" max="<?= $ngayHomNay ?>" required>
            </div>
            <div class="form-group">
                <label for="han_tra">Hạn trả dự kiến:</label>
                <input type="date" id="han_tra" name="han_tra" value="<?= $hanTraMacDinh ?>" min="<?= $ngayHomNay ?>" required>
                <small class="text-secondary">Mặc định 14 ngày kể từ ngày mượn; có thể điều chỉnh theo quy định thư viện.</small>
            </div>

            <button type="submit" id="nut-lap-phieu">Xác nhận lập phiếu</button>
        </form>
    </main>

    <script>
    // Lưu sách đã chọn theo mã sách để tránh đưa cùng một sách vào phiếu hai lần.
    const sachDaChon = new Map();
    const maCSRF = <?= json_encode($maCSRF) ?>;
    const ngayHomNay = <?= json_encode($ngayHomNay) ?>;
    const hanTraMacDinh = <?= json_encode($hanTraMacDinh) ?>;

    async function docPhanHoi(response) {
        const noiDung = (await response.text()).replace(/^\uFEFF/, '').trim();
        try {
            return JSON.parse(noiDung);
        } catch (loi) {
            throw new Error('Máy chủ trả dữ liệu không đúng định dạng. Hãy thử tải lại trang.');
        }
    }

    function hienThongBao(noiDung, loai) {
        const vungThongBao = document.getElementById('thong-bao');
        vungThongBao.innerHTML = '';
        const thongBao = document.createElement('div');
        thongBao.className = 'alert ' + loai;
        thongBao.textContent = noiDung;
        vungThongBao.appendChild(thongBao);
    }

    function veDanhSachSach() {
        const bang = document.getElementById('danh-sach-da-chon');
        bang.innerHTML = '';
        document.getElementById('so-dau-sach').textContent = sachDaChon.size;

        if (sachDaChon.size === 0) {
            const dongTrong = document.createElement('tr');
            dongTrong.innerHTML = '<td colspan="3" class="text-center text-secondary">Chưa thêm sách vào phiếu.</td>';
            bang.appendChild(dongTrong);
            return;
        }

        sachDaChon.forEach(function(sach, maSach) {
            const dong = document.createElement('tr');
            const oTen = document.createElement('td');
            const oKho = document.createElement('td');
            const oThaoTac = document.createElement('td');
            const nutBo = document.createElement('button');
            const maSachAn = document.createElement('input');

            oTen.textContent = sach.ten;
            oKho.textContent = sach.soBanCon;
            nutBo.type = 'button';
            nutBo.className = 'btn btn-sm btn-outline-danger';
            nutBo.textContent = 'Bỏ sách';
            nutBo.addEventListener('click', function() {
                sachDaChon.delete(maSach);
                veDanhSachSach();
            });
            maSachAn.type = 'hidden';
            maSachAn.name = 'ma_sach[]';
            maSachAn.value = maSach;
            oThaoTac.append(nutBo, maSachAn);
            dong.append(oTen, oKho, oThaoTac);
            bang.appendChild(dong);
        });
    }

    document.getElementById('nut-them-sach').addEventListener('click', function() {
        const chonSach = document.getElementById('danh_sach_sach');
        const sachDuocChon = Array.from(chonSach.selectedOptions);

        if (sachDuocChon.length === 0) {
            hienThongBao('Hãy chọn một hoặc nhiều cuốn sách trước.', 'error');
            return;
        }
        const soSachMoi = sachDuocChon.filter(function(sach) {
            return !sachDaChon.has(sach.value);
        }).length;
        if (sachDaChon.size + soSachMoi > 10) {
            hienThongBao('Mỗi phiếu chỉ được có tối đa 10 đầu sách khác nhau.', 'error');
            return;
        }

        sachDuocChon.forEach(function(luaChon) {
            if (!sachDaChon.has(luaChon.value)) {
                sachDaChon.set(luaChon.value, {
                    ten: luaChon.dataset.tenSach || luaChon.textContent,
                    soBanCon: luaChon.dataset.soBanCon || '-'
                });
            }
            luaChon.selected = false;
        });
        veDanhSachSach();
        hienThongBao('Đã thêm sách vào phiếu.', 'success');
    });

    async function locSach() {
        const chonSach = document.getElementById('danh_sach_sach');
        const duLieu = new FormData();
        duLieu.append('action', 'loc_sach');
        duLieu.append('ma_the_loai', document.getElementById('the_loai').value);
        duLieu.append('csrf_token', maCSRF);
        chonSach.innerHTML = '';

        try {
            const phanHoi = await fetch('ajax.php', {method: 'POST', body: duLieu});
            const ketQua = await docPhanHoi(phanHoi);
            if (!phanHoi.ok || !ketQua.success) {
                throw new Error(ketQua.message || 'Không thể tải danh sách sách.');
            }
            if (ketQua.data.length === 0) {
                const luaChonTrong = document.createElement('option');
                luaChonTrong.textContent = '-- Không có sách còn trong kho --';
                chonSach.appendChild(luaChonTrong);
                return;
            }
            ketQua.data.forEach(function(sach) {
                const luaChon = document.createElement('option');
                luaChon.value = sach.ma_sach;
                luaChon.textContent = sach.ten_sach + ' (Còn ' + sach.so_ban_con + ' cuốn)';
                luaChon.dataset.tenSach = sach.ten_sach;
                luaChon.dataset.soBanCon = sach.so_ban_con;
                chonSach.appendChild(luaChon);
            });
        } catch (loi) {
            hienThongBao(loi.message, 'error');
        }
    }

    document.getElementById('ngay_muon').addEventListener('change', function() {
        const hanTra = document.getElementById('han_tra');
        hanTra.min = this.value;
        if (hanTra.value < this.value) {
            const ngayMoi = new Date(this.value + 'T00:00:00');
            ngayMoi.setDate(ngayMoi.getDate() + 14);
            hanTra.value = ngayMoi.toISOString().slice(0, 10);
        }
    });

    document.getElementById('form-muon-sach').addEventListener('submit', async function(suKien) {
        suKien.preventDefault();
        if (sachDaChon.size === 0) {
            hienThongBao('Hãy thêm ít nhất một cuốn sách vào phiếu.', 'error');
            return;
        }

        const nutLapPhieu = document.getElementById('nut-lap-phieu');
        nutLapPhieu.disabled = true;
        nutLapPhieu.textContent = 'Đang lưu phiếu...';

        try {
            const duLieu = new FormData(this);
            duLieu.append('action', 'tao_phieu');
            const phanHoi = await fetch('ajax.php', {method: 'POST', body: duLieu});
            const ketQua = await docPhanHoi(phanHoi);
            if (!phanHoi.ok || !ketQua.success) {
                throw new Error(ketQua.message || 'Không thể lập phiếu.');
            }

            hienThongBao(ketQua.message + ' Mã phiếu: ' + ketQua.ma_phieu_muon +
                '. Số đầu sách: ' + ketQua.so_dau_sach + '.', 'success');
            this.reset();
            sachDaChon.clear();
            veDanhSachSach();
            document.getElementById('ngay_muon').value = ngayHomNay;
            document.getElementById('ngay_muon').max = ngayHomNay;
            document.getElementById('han_tra').value = hanTraMacDinh;
            document.getElementById('han_tra').min = ngayHomNay;
            document.getElementById('ma_doc_gia').focus();
            await locSach();
        } catch (loi) {
            hienThongBao(loi.message, 'error');
        } finally {
            nutLapPhieu.disabled = false;
            nutLapPhieu.textContent = 'Xác nhận lập phiếu';
        }
    });
    </script>
    <script src="https://cdn.jsdelivr.net/npm/bootstrap@5.3.3/dist/js/bootstrap.bundle.min.js"></script>
</body>
</html>
