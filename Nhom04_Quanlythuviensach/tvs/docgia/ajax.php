<?php
require_once __DIR__ . '/../auth.php';
require_tvsdocgia_access();

header('Content-Type: application/json; charset=utf-8');

$action = $_GET['action'] ?? '';
if ($_SERVER['REQUEST_METHOD'] !== 'GET' || $action !== 'search_books') {
    http_response_code(400);
    echo json_encode(['success' => false, 'message' => 'Thao tác không hợp lệ.'], JSON_UNESCAPED_UNICODE);
    exit;
}

$keywordInput = $_GET['keyword'] ?? '';
$keyword = is_string($keywordInput) ? trim($keywordInput) : '';
if (strlen($keyword) > 200) {
    http_response_code(422);
    echo json_encode(['success' => false, 'message' => 'Từ khóa tìm kiếm quá dài.'], JSON_UNESCAPED_UNICODE);
    exit;
}

require_once __DIR__ . '/db_connect.php';

try {
    if ($keyword !== '') {
        $stmt = $conn->prepare(
            'SELECT ma_sach, ten_sach, tac_gia, nam_xuat_ban, tong_so_ban, so_ban_con
             FROM sach
             WHERE ten_sach LIKE ? OR tac_gia LIKE ?
             ORDER BY ma_sach ASC'
        );
        $searchTerm = '%' . $keyword . '%';
        $stmt->bind_param('ss', $searchTerm, $searchTerm);
        $stmt->execute();
        $result = $stmt->get_result();
    } else {
        $result = $conn->query(
            'SELECT ma_sach, ten_sach, tac_gia, nam_xuat_ban, tong_so_ban, so_ban_con
             FROM sach
             ORDER BY ma_sach ASC'
        );
    }

    $books = [];
    while ($book = $result->fetch_assoc()) {
        $books[] = [
            'ma_sach' => (int)$book['ma_sach'],
            'ten_sach' => (string)$book['ten_sach'],
            'tac_gia' => (string)$book['tac_gia'],
            'nam_xuat_ban' => $book['nam_xuat_ban'],
            'tong_so_ban' => (int)$book['tong_so_ban'],
            'so_ban_con' => (int)$book['so_ban_con'],
        ];
    }

    echo json_encode(['success' => true, 'data' => $books], JSON_UNESCAPED_UNICODE);
} catch (Throwable $e) {
    error_log('[docgia-ajax] Không thể tìm sách: ' . $e->getMessage());
    http_response_code(500);
    echo json_encode(['success' => false, 'message' => 'Không thể tìm sách lúc này. Vui lòng thử lại sau.'], JSON_UNESCAPED_UNICODE);
}
