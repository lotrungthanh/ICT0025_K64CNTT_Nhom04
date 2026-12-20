<?php
ob_start();
require_once __DIR__ . '/../auth.php';
$user = current_user();
$role = $user['vai_tro'] ?? '';
if (!in_array($role, ['quan_tri', 'thu_thu'], true)) {
    http_response_code(403); exit('Không có quyền truy cập.');
}
require_once __DIR__ . '/../db_connect.php';
require_once __DIR__ . '/book_helpers.php';
ensureBookGenreColumn($conn);

function jsonOut($data, int $status = 200): void {
    if(ob_get_length())ob_clean();
    http_response_code($status);
    header('Content-Type: application/json; charset=utf-8');
    echo json_encode($data, JSON_UNESCAPED_UNICODE); exit;
}
function bookInput(mysqli $conn, array $d): array {
    $name = trim($d['ten_sach'] ?? '');
    $author = trim($d['tac_gia'] ?? '');
    $yr = trim((string)($d['nam_xuat_ban'] ?? ''));
    $year = $yr === '' ? null : filter_var($yr, FILTER_VALIDATE_INT);
    $g = trim((string)($d['ma_the_loai'] ?? ''));
    $genre = $g === '' ? null : filter_var($g, FILTER_VALIDATE_INT);
    $total = filter_var($d['tong_so_ban'] ?? null, FILTER_VALIDATE_INT);
    $available = filter_var($d['so_ban_con'] ?? $total, FILTER_VALIDATE_INT);
    if ($name === '' || mb_strlen($name) > 255 || $author === '' || mb_strlen($author) > 100 ||
        !$total || $total < 1 || $available === false || $available < 0 || $available > $total ||
        ($yr !== '' && ($year === false || $year < 1901 || $year > (int)date('Y') + 1)) ||
        ($g !== '' && (!$genre || $genre < 1))) throw new Exception('Dữ liệu sách không hợp lệ.');
    if ($genre !== null) {
        $q=$conn->prepare('SELECT ma_the_loai FROM the_loai WHERE ma_the_loai=?');
        $q->bind_param('i',$genre); $q->execute(); $q->store_result();
        if (!$q->num_rows) throw new Exception('Thể loại không tồn tại.');
    }
    return [$name,$author,$year,$genre,$total,$available];
}
$action = $_GET['action'] ?? $_POST['action'] ?? '';
if ($action === 'export') {
    header('Content-Type: text/csv; charset=utf-8');
    header('Content-Disposition: attachment; filename="danh_sach_sach.csv"');
    $out=fopen('php://output','w'); fwrite($out, "\xEF\xBB\xBF");
    fputcsv($out,['ma_sach','ten_sach','tac_gia','nam_xuat_ban','ma_the_loai','tong_so_ban','so_ban_con']);
    $r=$conn->query('SELECT ma_sach,ten_sach,tac_gia,nam_xuat_ban,ma_the_loai,tong_so_ban,so_ban_con FROM sach ORDER BY ma_sach');
    while($row=$r->fetch_assoc()) fputcsv($out,$row);
    fclose($out); exit;
}
if ($action === 'import') {
    if (!verify_csrf_token($_POST['csrf_token'] ?? null)) jsonOut(['ok'=>false,'message'=>'CSRF không hợp lệ.'],400);
    if (empty($_FILES['csv_file']['tmp_name'])) jsonOut(['ok'=>false,'message'=>'Vui lòng chọn file CSV.'],400);
    $f=fopen($_FILES['csv_file']['tmp_name'],'r');
    if (!$f) jsonOut(['ok'=>false,'message'=>'Không đọc được file CSV.'],400);
    $first=fgetcsv($f); $count=0; $errors=[];
    if (!$first) jsonOut(['ok'=>false,'message'=>'File CSV trống.'],400);
    // Chấp nhận file xuất từ hệ thống (có tiêu đề) hoặc dữ liệu bắt đầu ngay dòng đầu.
    $hasHeader = isset($first[0]) && in_array(strtolower(trim($first[0], "\xEF\xBB\xBF ")), ['ma_sach','ten_sach','tên sách'], true);
    $rows = $hasHeader ? [] : [$first];
while (($r = fgetcsv($f)) !== false) { $rows[] = $r; }
    foreach($rows as $i=>$row) {
        if(count($row)<6) { $errors[]='Dòng '.($i+($hasHeader?2:1)).': thiếu cột.'; continue; }
        // Thứ tự nhập: ten_sach,tac_gia,nam_xuat_ban,ma_the_loai,tong_so_ban,so_ban_con
        $offset = count($row)>=7 ? 1 : 0;
        $d=['ten_sach'=>$row[$offset]??'','tac_gia'=>$row[$offset+1]??'','nam_xuat_ban'=>$row[$offset+2]??'',
            'ma_the_loai'=>$row[$offset+3]??'','tong_so_ban'=>$row[$offset+4]??'','so_ban_con'=>$row[$offset+5]??($row[$offset+4]??'')];
        try {
            [$n,$a,$y,$g,$t,$v]=bookInput($conn,$d);
            $s=$conn->prepare('INSERT INTO sach(ten_sach,tac_gia,nam_xuat_ban,ma_the_loai,tong_so_ban,so_ban_con) VALUES(?,?,?,?,?,?)');
            $s->bind_param('ssiiii',$n,$a,$y,$g,$t,$v); $s->execute(); $count++;
        } catch(Throwable $e) { $errors[]='Dòng '.($i+($hasHeader?2:1)).': '.$e->getMessage(); }
    }
    fclose($f); jsonOut(['ok'=>true,'message'=>"Đã nhập $count sách.",'imported'=>$count,'errors'=>array_slice($errors,0,10)]);
}
if ($_SERVER['REQUEST_METHOD'] !== 'POST') jsonOut(['ok'=>false,'message'=>'Yêu cầu không hợp lệ.'],405);
if (!verify_csrf_token($_POST['csrf_token'] ?? null)) jsonOut(['ok'=>false,'message'=>'Phiên làm việc hết hạn, hãy tải lại trang.'],400);
try {
    if ($action === 'list') {
        $q=trim($_POST['q']??''); $like='%'.$q.'%';
        $s=$conn->prepare("SELECT s.ma_sach,s.ten_sach,s.tac_gia,s.nam_xuat_ban,s.tong_so_ban,s.so_ban_con,t.ten_the_loai FROM sach s LEFT JOIN the_loai t ON t.ma_the_loai=s.ma_the_loai WHERE s.ten_sach LIKE ? OR s.tac_gia LIKE ? ORDER BY s.ma_sach DESC");
        $s->bind_param('ss',$like,$like); $s->execute(); $r=$s->get_result(); $books=$r->fetch_all(MYSQLI_ASSOC);
        $tot=$conn->query('SELECT COUNT(*) AS dau_sach, COALESCE(SUM(tong_so_ban),0) AS tong_ban, COALESCE(SUM(so_ban_con),0) AS ban_con FROM sach')->fetch_assoc();
        jsonOut(['ok'=>true,'books'=>$books,'totals'=>$tot]);
    }
    if ($action === 'delete') {
        $id=filter_var($_POST['id']??null,FILTER_VALIDATE_INT);
        if(!$id || $id<1) throw new Exception('Mã sách không hợp lệ.');
        $c=$conn->prepare("SELECT ma_sach FROM chi_tiet_muon WHERE ma_sach=? AND trang_thai='dang_muon' LIMIT 1");
        $c->bind_param('i',$id);$c->execute();$c->store_result();
        if($c->num_rows) throw new Exception('Không thể xóa sách đang được mượn.');
        $s=$conn->prepare('DELETE FROM sach WHERE ma_sach=?');$s->bind_param('i',$id);$s->execute();
        jsonOut(['ok'=>true,'message'=>'Đã xóa sách.']);
    }
    if ($action === 'create' || $action === 'update') {
        [$n,$a,$y,$g,$t,$v]=bookInput($conn,$_POST);
        if($action==='create') {
            $s=$conn->prepare('INSERT INTO sach(ten_sach,tac_gia,nam_xuat_ban,ma_the_loai,tong_so_ban,so_ban_con) VALUES(?,?,?,?,?,?)');
            $s->bind_param('ssiiii',$n,$a,$y,$g,$t,$v);$s->execute();
        } else {
            $id=filter_var($_POST['id']??null,FILTER_VALIDATE_INT); if(!$id || $id<1) throw new Exception('Mã sách không hợp lệ.');
            $s=$conn->prepare('UPDATE sach SET ten_sach=?,tac_gia=?,nam_xuat_ban=?,ma_the_loai=?,tong_so_ban=?,so_ban_con=? WHERE ma_sach=?');
            $s->bind_param('ssiiiii',$n,$a,$y,$g,$t,$v,$id);$s->execute();
        }
        jsonOut(['ok'=>true,'message'=>$action==='create'?'Đã thêm sách.':'Đã cập nhật sách.']);
    }
    throw new Exception('Thao tác không được hỗ trợ.');
} catch(Throwable $e) { jsonOut(['ok'=>false,'message'=>$e->getMessage()],400); }
