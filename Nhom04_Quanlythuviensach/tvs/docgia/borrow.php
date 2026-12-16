<?php
require_once __DIR__ . '/../auth.php';
require_docgia();
require_once __DIR__ . '/../partials/borrow_request_helpers.php';

class BorrowRequestException extends RuntimeException
{
}

$isAjax = isset($_SERVER['HTTP_ACCEPT'])
    && strpos($_SERVER['HTTP_ACCEPT'], 'application/json') !== false;

if ($_SERVER['REQUEST_METHOD'] !== 'POST') {
    if ($isAjax) {
        http_response_code(405);
        header('Content-Type: application/json; charset=utf-8');
        echo json_encode(['success' => false, 'message' => 'Phương thức gửi không hợp lệ.'], JSON_UNESCAPED_UNICODE);
        exit;
    }
    header('Location: index.php');
    exit;
}

$keywordInput = $_POST['keyword'] ?? '';
$keyword = is_string($keywordInput) ? trim($keywordInput) : '';
$returnGenreInput = $_POST['return_genre_id'] ?? '';
$returnGenreId = filter_var($returnGenreInput, FILTER_VALIDATE_INT);
$message = '';
$messageType = 'danger';
$requestId = null;
$phoneInput = $_POST['so_dien_thoai'] ?? '';
$addressInput = $_POST['dia_chi'] ?? '';
$rawPhone = is_string($phoneInput) ? trim($phoneInput) : '';
$phone = preg_replace('/[\s().-]/', '', $rawPhone);
$phone = is_string($phone) ? ltrim($phone, '+') : '';
$address = is_string($addressInput) ? trim($addressInput) : '';

$postedToken = $_POST['csrf_token'] ?? '';
$bookId = filter_var($_POST['ma_sach'] ?? null, FILTER_VALIDATE_INT);
if (!is_string($postedToken) || empty($_SESSION['csrf_token']) || !hash_equals($_SESSION['csrf_token'], $postedToken)) {
    $message = 'Phiên biểu mẫu không hợp lệ. Vui lòng tải lại trang và thử lại.';
} elseif (!$bookId || $bookId < 1) {
    $message = 'Không tìm thấy sách bạn đã chọn.';
} elseif (!preg_match('/^[0-9]{9,15}$/', $phone)) {
    $message = 'Vui lòng nhập số điện thoại hợp lệ (từ 9 đến 15 chữ số).';
} elseif (!preg_match('/^.{1,255}$/us', $address)) {
    $message = 'Vui lòng nhập địa chỉ hợp lệ (tối đa 255 ký tự).';
} else {
    require_once __DIR__ . '/db_connect.php';

    $transactionStarted = false;
    try {
        ensureBorrowRequestSchema($conn);
        $conn->query(
            "CREATE TABLE IF NOT EXISTS nguoi_dung_doc_gia (
                ma_nguoi_dung BIGINT UNSIGNED NOT NULL PRIMARY KEY,
                ma_doc_gia INT NOT NULL UNIQUE
            ) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4"
        );

        $conn->begin_transaction();
        $transactionStarted = true;
        $accountId = (int)$_SESSION['user']['ma_nguoi_dung'];

        $readerStmt = $conn->prepare(
            'SELECT d.ma_doc_gia, d.trang_thai, d.ngay_het_han
             FROM nguoi_dung_doc_gia m
             JOIN doc_gia d ON d.ma_doc_gia = m.ma_doc_gia
             WHERE m.ma_nguoi_dung = ?
             LIMIT 1
             FOR UPDATE'
        );
        $readerStmt->bind_param('i', $accountId);
        $readerStmt->execute();
        $reader = $readerStmt->get_result()->fetch_assoc();
        $readerStmt->close();
        if (!$reader) {
            throw new BorrowRequestException('Tài khoản chưa được liên kết với thẻ độc giả. Vui lòng liên hệ thủ thư.');
        }
        if ($reader['trang_thai'] !== 'hoat_dong' || $reader['ngay_het_han'] < date('Y-m-d')) {
            throw new BorrowRequestException('Thẻ độc giả đã hết hạn hoặc bị khóa. Vui lòng liên hệ thủ thư.');
        }
        $readerId = (int)$reader['ma_doc_gia'];

        $updateReader = $conn->prepare(
            'UPDATE doc_gia SET so_dien_thoai = ?, dia_chi = ? WHERE ma_doc_gia = ?'
        );
        $updateReader->bind_param('ssi', $phone, $address, $readerId);
        $updateReader->execute();
        $updateReader->close();

        $bookStmt = $conn->prepare('SELECT so_ban_con FROM sach WHERE ma_sach = ? FOR UPDATE');
        $bookStmt->bind_param('i', $bookId);
        $bookStmt->execute();
        $book = $bookStmt->get_result()->fetch_assoc();
        $bookStmt->close();
        if (!$book) {
            throw new BorrowRequestException('Không tìm thấy sách bạn đã chọn.');
        }
        if ((int)$book['so_ban_con'] <= 0) {
            throw new BorrowRequestException('Sách hiện đã hết. Vui lòng chọn sách khác.');
        }

        $duplicateStmt = $conn->prepare(
            "SELECT ma_yc_muon FROM yeu_cau_muon
             WHERE ma_doc_gia = ? AND ma_sach = ? AND trang_thai = 'cho_duyet'
             LIMIT 1"
        );
        $duplicateStmt->bind_param('ii', $readerId, $bookId);
        $duplicateStmt->execute();
        $duplicateStmt->store_result();
        $hasPendingRequest = $duplicateStmt->num_rows > 0;
        $duplicateStmt->close();
        if ($hasPendingRequest) {
            throw new BorrowRequestException('Bạn đã có yêu cầu mượn cuốn sách này đang chờ duyệt.');
        }

        $activeLoanStmt = $conn->prepare(
            "SELECT c.ma_sach
             FROM phieu_muon p
             JOIN chi_tiet_muon c ON c.ma_phieu_muon = p.ma_phieu_muon
             WHERE p.ma_doc_gia = ? AND c.ma_sach = ? AND c.trang_thai = 'dang_muon'
             LIMIT 1"
        );
        $activeLoanStmt->bind_param('ii', $readerId, $bookId);
        $activeLoanStmt->execute();
        $activeLoanStmt->store_result();
        $alreadyBorrowed = $activeLoanStmt->num_rows > 0;
        $activeLoanStmt->close();
        if ($alreadyBorrowed) {
            throw new BorrowRequestException('Bạn đang mượn cuốn sách này. Vui lòng trả trước khi gửi yêu cầu mới.');
        }

        $dueDate = date('Y-m-d', strtotime('+14 days'));
        $requestStmt = $conn->prepare(
            'INSERT INTO yeu_cau_muon (ma_doc_gia, ma_sach, han_tra_yc) VALUES (?, ?, ?)'
        );
        $requestStmt->bind_param('iis', $readerId, $bookId, $dueDate);
        $requestStmt->execute();
        $requestId = (int)$conn->insert_id;
        $requestStmt->close();

        $conn->commit();
        $transactionStarted = false;
        $_SESSION['borrow_receipt_id'] = $requestId;
        if ($isAjax) {
            header('Content-Type: application/json; charset=utf-8');
            echo json_encode([
                'success' => true,
                'message' => 'Đã gửi yêu cầu mượn sách thành công.',
                'request_id' => $requestId
            ], JSON_UNESCAPED_UNICODE);
            exit;
        }
        header('Location: requests.php');
        exit;
    } catch (BorrowRequestException $e) {
        if ($transactionStarted) {
            $conn->rollback();
        }
        $message = $e->getMessage();
    } catch (Throwable $e) {
        if ($transactionStarted) {
            $conn->rollback();
        }
        error_log('[borrow] Không thể tạo yêu cầu mượn: ' . $e->getMessage());
        $message = 'Không thể gửi yêu cầu mượn lúc này. Vui lòng thử lại sau.';
    }
}

if ($isAjax) {
    http_response_code(
        !is_string($postedToken)
        || empty($_SESSION['csrf_token'])
        || !hash_equals($_SESSION['csrf_token'], $postedToken)
            ? 403
            : 422
    );
    header('Content-Type: application/json; charset=utf-8');
    echo json_encode(['success' => false, 'message' => $message], JSON_UNESCAPED_UNICODE);
    exit;
}

$_SESSION['borrow_message'] = ['text' => $message, 'type' => $messageType];
$redirect = 'index.php';
if ($returnGenreId && $returnGenreId > 0) {
    $redirect = 'the_loai/sach.php?id=' . $returnGenreId;
} elseif ($keyword !== '') {
    $redirect .= '?keyword=' . rawurlencode($keyword);
}
header('Location: ' . $redirect);
exit;
