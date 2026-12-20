<?php
require_once __DIR__ . '/../auth.php';
require_thuthu_access();
require_once __DIR__ . '/../../db_connect.php';
require_once __DIR__ . '/../../partials/borrow_request_helpers.php';

if ($_SERVER['REQUEST_METHOD'] !== 'POST') {
    http_response_code(405);
    exit('Phương thức không được hỗ trợ.');
}

$csrfToken = $_POST['csrf_token'] ?? '';
$requestId = filter_input(INPUT_POST, 'ma_yc_muon', FILTER_VALIDATE_INT);
$action = $_POST['action'] ?? '';

if (!is_string($csrfToken) || empty($_SESSION['csrf_request_queue']) || !hash_equals($_SESSION['csrf_request_queue'], $csrfToken)) {
    $_SESSION['borrow_queue_notice'] = ['type' => 'danger', 'text' => 'Phiên thao tác hết hạn. Vui lòng tải lại trang.'];
    header('Location: index.php');
    exit;
}

if (!is_string($action) || !in_array($action, ['approve', 'reject', 'auto_approve_available'], true)
    || ($action !== 'auto_approve_available' && !$requestId)) {
    $_SESSION['borrow_queue_notice'] = ['type' => 'danger', 'text' => 'Thông tin xử lý yêu cầu không hợp lệ.'];
    header('Location: index.php');
    exit;
}

ensureBorrowRequestSchema($conn);
try {
    if ($action === 'auto_approve_available') {
        $count = processAvailableBorrowRequests($conn, (int)$_SESSION['user']['ma_nguoi_dung']);
        $_SESSION['borrow_queue_notice'] = $count > 0
            ? ['type' => 'success', 'text' => "Đã tự động duyệt {$count} yêu cầu có sách trong kho."]
            : ['type' => 'info', 'text' => 'Không có yêu cầu đang chờ nào có sách trong kho để duyệt.'];
    } elseif ($action === 'reject') {
        $stmt = $conn->prepare(
            "UPDATE yeu_cau_muon
             SET trang_thai = 'tu_choi', che_do_duyet = 'thu_cong'
             WHERE ma_yc_muon = ? AND trang_thai = 'cho_duyet'"
        );
        $stmt->bind_param('i', $requestId);
        $stmt->execute();
        if ($stmt->affected_rows !== 1) {
            throw new LoanApprovalException('Yêu cầu không còn ở trạng thái chờ duyệt.');
        }
        $_SESSION['borrow_queue_notice'] = ['type' => 'success', 'text' => 'Đã từ chối yêu cầu mượn.'];
    } else {
        $loanId = approveBorrowRequest(
            $conn,
            $requestId,
            (int)$_SESSION['user']['ma_nguoi_dung'],
            false
        );
        if ($loanId === null) {
            $_SESSION['borrow_queue_notice'] = [
                'type' => 'warning',
                'text' => 'Kho hiện không còn sách này. Yêu cầu vẫn đang chờ duyệt.'
            ];
        } else {
            $_SESSION['borrow_queue_notice'] = [
                'type' => 'success',
                'text' => "Đã duyệt yêu cầu và tạo phiếu mượn #{$loanId}."
            ];
        }
    }
} catch (LoanApprovalException $e) {
    $_SESSION['borrow_queue_notice'] = ['type' => 'danger', 'text' => $e->getMessage()];
} catch (mysqli_sql_exception $e) {
    error_log('[borrow-approval] ' . $e->getMessage());
    $_SESSION['borrow_queue_notice'] = [
        'type' => 'danger',
        'text' => 'Không thể xử lý yêu cầu do lỗi cơ sở dữ liệu. Vui lòng thử lại.'
    ];
}

header('Location: index.php');
exit;
