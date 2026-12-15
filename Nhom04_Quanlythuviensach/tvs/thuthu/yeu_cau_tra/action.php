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
$requestId = filter_input(INPUT_POST, 'ma_yc_tra', FILTER_VALIDATE_INT);
$action = $_POST['action'] ?? '';

if (!is_string($csrfToken) || empty($_SESSION['csrf_return_queue']) || !hash_equals($_SESSION['csrf_return_queue'], $csrfToken)) {
    $_SESSION['return_queue_notice'] = ['type' => 'danger', 'text' => 'Phiên thao tác hết hạn.'];
    header('Location: index.php');
    exit;
}

ensureReturnRequestSchema($conn);
try {
    if ($action === 'approve') {
        if (!$requestId) {
            throw new LoanApprovalException('Mã yêu cầu trả không hợp lệ.');
        }
        approveReturnRequest($conn, $requestId, (int)$_SESSION['user']['ma_nguoi_dung']);
        $_SESSION['return_queue_notice'] = ['type' => 'success', 'text' => 'Đã xác nhận trả sách, cộng tồn kho và ghi tiền phạt nếu quá hạn.'];
    } elseif ($action === 'reject') {
        $stmt = $conn->prepare(
            "UPDATE yeu_cau_tra SET trang_thai = 'tu_choi'
             WHERE ma_yc_tra = ? AND trang_thai = 'cho_duyet'"
        );
        $stmt->bind_param('i', $requestId);
        $stmt->execute();
        if ($stmt->affected_rows !== 1) {
            throw new LoanApprovalException('Yêu cầu trả không còn ở trạng thái chờ duyệt.');
        }
        $_SESSION['return_queue_notice'] = ['type' => 'success', 'text' => 'Đã từ chối yêu cầu trả.'];
    } else {
        throw new LoanApprovalException('Hành động không hợp lệ.');
    }
} catch (Throwable $e) {
    error_log('[return-approval] ' . $e->getMessage());
    $_SESSION['return_queue_notice'] = [
        'type' => 'danger',
        'text' => $e instanceof LoanApprovalException
            ? $e->getMessage()
            : 'Không thể xử lý yêu cầu trả do lỗi cơ sở dữ liệu.'
    ];
}

header('Location: index.php');
exit;
