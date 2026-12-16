<?php
require_once __DIR__ . '/../auth.php';
require_thuthu_access();
require_post_csrf();
require_once __DIR__ . '/config.php';

$id = filter_input(INPUT_POST, 'id', FILTER_VALIDATE_INT);
if (!$id) {
    header("Location: index.php");
    exit;
}

try {
    $stmt = $pdo->prepare("DELETE FROM doc_gia WHERE ma_doc_gia = :id");
    $stmt->execute(['id' => $id]);
    header("Location: index.php?msg=deleted");
    exit;
} catch (PDOException $e) {
    // Mã lỗi 23000: Vi phạm ràng buộc khóa ngoại (độc giả đã có phiếu mượn)
    if ($e->getCode() == 23000) {
        header("Location: index.php?err=fk_error");
        exit;
    }
    error_log('[reader delete] ' . $e->getMessage());
    http_response_code(500);
    exit('Không thể xóa độc giả lúc này.');
}
?>
