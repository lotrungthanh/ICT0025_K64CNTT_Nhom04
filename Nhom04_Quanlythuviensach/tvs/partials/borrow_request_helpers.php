<?php
class LoanApprovalException extends RuntimeException
{
}

function ensureBorrowRequestSchema(mysqli $conn): void
{
    $conn->query(
        "CREATE TABLE IF NOT EXISTS yeu_cau_muon (
            ma_yc_muon INT UNSIGNED NOT NULL AUTO_INCREMENT,
            ma_doc_gia INT NOT NULL,
            ma_sach INT NOT NULL,
            ngay_yc DATETIME NOT NULL DEFAULT CURRENT_TIMESTAMP,
            han_tra_yc DATE NULL,
            trang_thai VARCHAR(20) NOT NULL DEFAULT 'cho_duyet',
            ma_phieu_muon INT UNSIGNED NULL,
            che_do_duyet VARCHAR(20) NOT NULL DEFAULT 'thu_cong',
            PRIMARY KEY (ma_yc_muon),
            INDEX (ma_doc_gia),
            INDEX (ma_sach)
        ) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4"
    );

    $columns = $conn->query("SHOW COLUMNS FROM yeu_cau_muon LIKE 'ma_phieu_muon'");
    if ($columns->num_rows === 0) {
        $conn->query('ALTER TABLE yeu_cau_muon ADD COLUMN ma_phieu_muon INT UNSIGNED NULL');
    }

    $columns = $conn->query("SHOW COLUMNS FROM yeu_cau_muon LIKE 'che_do_duyet'");
    if ($columns->num_rows === 0) {
        $conn->query("ALTER TABLE yeu_cau_muon ADD COLUMN che_do_duyet VARCHAR(20) NOT NULL DEFAULT 'thu_cong'");
    }
}

function approveBorrowRequest(mysqli $conn, int $requestId, int $staffId, bool $automatic): ?int
{
    $conn->begin_transaction();

    try {
        $stmt = $conn->prepare(
            'SELECT ma_doc_gia, ma_sach, trang_thai
             FROM yeu_cau_muon
             WHERE ma_yc_muon = ?
             FOR UPDATE'
        );
        $stmt->bind_param('i', $requestId);
        $stmt->execute();
        $request = $stmt->get_result()->fetch_assoc();

        if (!$request) {
            throw new LoanApprovalException('Không tìm thấy yêu cầu mượn.');
        }
        if ($request['trang_thai'] !== 'cho_duyet') {
            throw new LoanApprovalException('Yêu cầu này đã được xử lý trước đó.');
        }

        $readerId = (int)$request['ma_doc_gia'];
        $bookId = (int)$request['ma_sach'];
        $readerStmt = $conn->prepare(
            'SELECT ma_the, trang_thai, ngay_het_han
             FROM doc_gia
             WHERE ma_doc_gia = ?
             FOR UPDATE'
        );
        $readerStmt->bind_param('i', $readerId);
        $readerStmt->execute();
        $reader = $readerStmt->get_result()->fetch_assoc();
        if (!$reader || $reader['trang_thai'] !== 'hoat_dong' || $reader['ngay_het_han'] < date('Y-m-d')) {
            throw new LoanApprovalException('Thẻ độc giả không tồn tại, đã bị khóa hoặc hết hạn.');
        }

        $bookStmt = $conn->prepare(
            'SELECT so_ban_con
             FROM sach
             WHERE ma_sach = ?
             FOR UPDATE'
        );
        $bookStmt->bind_param('i', $bookId);
        $bookStmt->execute();
        $book = $bookStmt->get_result()->fetch_assoc();
        if (!$book) {
            throw new LoanApprovalException('Sách trong yêu cầu không còn tồn tại.');
        }

        $mode = $automatic ? 'tu_dong' : 'thu_cong';
        if ((int)$book['so_ban_con'] <= 0) {
            $modeStmt = $conn->prepare(
                "UPDATE yeu_cau_muon SET che_do_duyet = ? WHERE ma_yc_muon = ? AND trang_thai = 'cho_duyet'"
            );
            $modeStmt->bind_param('si', $mode, $requestId);
            $modeStmt->execute();
            $conn->commit();
            return null;
        }

        $loanDate = date('Y-m-d');
        $dueDate = date('Y-m-d', strtotime('+14 days'));
        $readerCard = (string)$reader['ma_the'];
        $loanStmt = $conn->prepare(
            'INSERT INTO phieu_muon (ma_the, ma_doc_gia, ma_nguoi_dung, ngay_muon, han_tra)
             VALUES (?, ?, ?, ?, ?)'
        );
        $loanStmt->bind_param('siiss', $readerCard, $readerId, $staffId, $loanDate, $dueDate);
        $loanStmt->execute();
        $loanId = (int)$conn->insert_id;

        $loanStatus = 'dang_muon';
        $detailStmt = $conn->prepare(
            "INSERT INTO chi_tiet_muon (ma_phieu_muon, ma_sach, ngay_tra, tien_phat, trang_thai)
             VALUES (?, ?, NULL, 0, ?)"
        );
        $detailStmt->bind_param('iis', $loanId, $bookId, $loanStatus);
        $detailStmt->execute();

        $stockStmt = $conn->prepare(
            'UPDATE sach SET so_ban_con = so_ban_con - 1
             WHERE ma_sach = ? AND so_ban_con > 0'
        );
        $stockStmt->bind_param('i', $bookId);
        $stockStmt->execute();
        if ($stockStmt->affected_rows !== 1) {
            throw new LoanApprovalException('Sách vừa hết. Yêu cầu vẫn đang chờ xử lý.');
        }

        $requestStmt = $conn->prepare(
            "UPDATE yeu_cau_muon
             SET trang_thai = 'da_duyet', ma_phieu_muon = ?, che_do_duyet = ?
             WHERE ma_yc_muon = ? AND trang_thai = 'cho_duyet'"
        );
        $requestStmt->bind_param('isi', $loanId, $mode, $requestId);
        $requestStmt->execute();
        if ($requestStmt->affected_rows !== 1) {
            throw new LoanApprovalException('Yêu cầu đã được xử lý bởi tài khoản khác.');
        }

        $conn->commit();
        return $loanId;
    } catch (Throwable $e) {
        $conn->rollback();
        throw $e;
    }
}

function processAvailableBorrowRequests(mysqli $conn, int $staffId): int
{
    $result = $conn->query(
        "SELECT r.ma_yc_muon
         FROM yeu_cau_muon r
         JOIN sach s ON s.ma_sach = r.ma_sach
         WHERE r.trang_thai = 'cho_duyet' AND s.so_ban_con > 0
         ORDER BY r.ngay_yc ASC, r.ma_yc_muon ASC"
    );
    $requestIds = [];
    while ($row = $result->fetch_assoc()) {
        $requestIds[] = (int)$row['ma_yc_muon'];
    }

    $approvedCount = 0;
    foreach ($requestIds as $requestId) {
        try {
            if (approveBorrowRequest($conn, $requestId, $staffId, true) !== null) {
                $approvedCount++;
            }
        } catch (LoanApprovalException $e) {
            error_log('[auto-loan-approval] ' . $e->getMessage());
        }
    }

    return $approvedCount;
}

function ensureReturnRequestSchema(mysqli $conn): void
{
    $conn->query(
        "CREATE TABLE IF NOT EXISTS yeu_cau_tra (
            ma_yc_tra INT UNSIGNED NOT NULL AUTO_INCREMENT,
            ma_doc_gia INT NOT NULL,
            ma_phieu_muon INT NOT NULL,
            ma_sach INT NOT NULL,
            ngay_yc DATETIME NOT NULL DEFAULT CURRENT_TIMESTAMP,
            ngay_tra_yc DATE NULL,
            trang_thai VARCHAR(20) NOT NULL DEFAULT 'cho_duyet',
            PRIMARY KEY (ma_yc_tra),
            INDEX (ma_doc_gia),
            INDEX (ma_phieu_muon),
            INDEX (ma_sach)
        ) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4"
    );
}

function approveReturnRequest(mysqli $conn, int $requestId, int $staffId): bool
{
    $conn->begin_transaction();

    try {
        $stmt = $conn->prepare(
            'SELECT ma_doc_gia, ma_phieu_muon, ma_sach, trang_thai
             FROM yeu_cau_tra
             WHERE ma_yc_tra = ?
             FOR UPDATE'
        );
        $stmt->bind_param('i', $requestId);
        $stmt->execute();
        $request = $stmt->get_result()->fetch_assoc();
        if (!$request) {
            throw new LoanApprovalException('Không tìm thấy yêu cầu trả.');
        }
        if ($request['trang_thai'] !== 'cho_duyet') {
            throw new LoanApprovalException('Yêu cầu trả đã được xử lý trước đó.');
        }

        $detailStmt = $conn->prepare(
            "SELECT trang_thai
             FROM chi_tiet_muon
             WHERE ma_phieu_muon = ? AND ma_sach = ?
             FOR UPDATE"
        );
        $detailStmt->bind_param('ii', $request['ma_phieu_muon'], $request['ma_sach']);
        $detailStmt->execute();
        $detail = $detailStmt->get_result()->fetch_assoc();
        if (!$detail || $detail['trang_thai'] !== 'dang_muon') {
            throw new LoanApprovalException('Sách không còn ở trạng thái đang mượn.');
        }

        $returnDate = date('Y-m-d');
        $fine = 0;
        $dueStmt = $conn->prepare(
            'SELECT han_tra FROM phieu_muon WHERE ma_phieu_muon = ? AND ma_doc_gia = ?'
        );
        $dueStmt->bind_param('ii', $request['ma_phieu_muon'], $request['ma_doc_gia']);
        $dueStmt->execute();
        $due = $dueStmt->get_result()->fetch_assoc();
        if ($due && $returnDate > $due['han_tra']) {
            $daysLate = (int)((strtotime($returnDate) - strtotime($due['han_tra'])) / 86400);
            $fine = $daysLate * 5000;
        }

        $updateDetail = $conn->prepare(
            "UPDATE chi_tiet_muon
             SET ngay_tra = ?, tien_phat = ?, trang_thai = 'da_tra'
             WHERE ma_phieu_muon = ? AND ma_sach = ? AND trang_thai = 'dang_muon'"
        );
        $updateDetail->bind_param('siii', $returnDate, $fine, $request['ma_phieu_muon'], $request['ma_sach']);
        $updateDetail->execute();
        if ($updateDetail->affected_rows !== 1) {
            throw new LoanApprovalException('Không thể cập nhật trạng thái sách đang mượn.');
        }

        $stockStmt = $conn->prepare(
            'UPDATE sach SET so_ban_con = LEAST(tong_so_ban, so_ban_con + 1)
             WHERE ma_sach = ?'
        );
        $stockStmt->bind_param('i', $request['ma_sach']);
        $stockStmt->execute();

        $updateRequest = $conn->prepare(
            "UPDATE yeu_cau_tra
             SET trang_thai = 'da_duyet', ngay_tra_yc = ?
             WHERE ma_yc_tra = ? AND trang_thai = 'cho_duyet'"
        );
        $updateRequest->bind_param('si', $returnDate, $requestId);
        $updateRequest->execute();
        if ($updateRequest->affected_rows !== 1) {
            throw new LoanApprovalException('Yêu cầu trả đã được xử lý bởi tài khoản khác.');
        }

        $conn->commit();
        return true;
    } catch (Throwable $e) {
        $conn->rollback();
        throw $e;
    }
}
