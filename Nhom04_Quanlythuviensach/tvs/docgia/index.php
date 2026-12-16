<?php
require_once __DIR__ . '/../auth.php';
require_tvsdocgia_access();

$isAdmin = ($_SESSION['user']['vai_tro'] ?? '') === 'quan_tri';
$csrfToken = '';
if (!$isAdmin) {
    $csrfToken = $_SESSION['csrf_token'] ?? bin2hex(random_bytes(32));
    $_SESSION['csrf_token'] = $csrfToken;
}
$keyword = isset($_GET['keyword']) ? trim((string)$_GET['keyword']) : '';
$borrowNotice = $isAdmin ? null : ($_SESSION['borrow_message'] ?? null);
if (!$isAdmin) {
    unset($_SESSION['borrow_message']);
}

require_once __DIR__ . '/db_connect.php';

$accountId = (int)$_SESSION['user']['ma_nguoi_dung'];
$readerStmt = $conn->prepare(
    'SELECT d.ma_doc_gia, d.ma_the, d.ho_ten, d.so_dien_thoai, d.dia_chi,
            d.trang_thai, d.ngay_het_han
     FROM nguoi_dung_doc_gia m
     JOIN doc_gia d ON d.ma_doc_gia = m.ma_doc_gia
     WHERE m.ma_nguoi_dung = ?
     LIMIT 1'
);
$readerStmt->bind_param('i', $accountId);
$readerStmt->execute();
$readerProfile = $readerStmt->get_result()->fetch_assoc() ?: [];
$canBorrow = !$isAdmin
    && !empty($readerProfile['ma_the'])
    && ($readerProfile['trang_thai'] ?? '') === 'hoat_dong'
    && ($readerProfile['ngay_het_han'] ?? '') >= date('Y-m-d');

if ($keyword !== '') {
    $stmt = $conn->prepare(
        "SELECT ma_sach, ten_sach, tac_gia, nam_xuat_ban, tong_so_ban, so_ban_con
         FROM sach
         WHERE ten_sach LIKE ? OR tac_gia LIKE ?
         ORDER BY ma_sach ASC"
    );
    $searchTerm = '%' . $keyword . '%';
    $stmt->bind_param('ss', $searchTerm, $searchTerm);
    $stmt->execute();
    $result = $stmt->get_result();
} else {
    $result = $conn->query(
        "SELECT ma_sach, ten_sach, tac_gia, nam_xuat_ban, tong_so_ban, so_ban_con
         FROM sach
         ORDER BY ma_sach ASC"
    );
}

$sampleTitles = [
    'Những Tấm Lòng Cao Cả',
    'Đắc Nhân Tâm',
    'Mặc Kệ Thiên Hạ',
    'Nhà Giả Kim',
    'Lạc Khỏi Ngân Hà',
    'Dế Mèn Phiêu Lưu Ký'
];

$coverMap = [
    'Những Tấm Lòng Cao Cả' => '/tvs/images/covers/nhung-tam-long-cao-ca.png',
    'Đắc Nhân Tâm' => '/tvs/images/covers/dac-nhan-tam.png',
    'Mặc Kệ Thiên Hạ' => '/tvs/images/covers/mac-ke-thien-ha.jpg',
    'Nhà Giả Kim' => '/tvs/images/covers/nha-gia-kim.jpg',
    'Lạc Khỏi Ngân Hà' => '/tvs/images/covers/lac-khoi-ngan-ha.jpg',
    'Dế Mèn Phiêu Lưu Ký' => '/tvs/images/covers/de-men-phieu-luu-ky.png'
];

function readerCover(string $title, array $coverMap): string
{
    return $coverMap[$title] ?? '/tvs/images/covers/default-future.svg';
}
?>
<!DOCTYPE html>
<html lang="vi">
<head>
    <?php include "partials/head.php"; ?>
    <title>Kho sách tương lai | TVS</title>
    <link
        rel="stylesheet"
        href="/tvs/assests/css/pages/docgia-index.css?v=<?= filemtime(__DIR__ . '/../assests/css/pages/docgia-index.css') ?>"
    >
</head>
<body class="reader-shell">
    <?php include "partials/navbar.php"; ?>
    <main class="reader-main">
        <section class="reader-hero">
            <div class="reader-hero-copy">
                <p class="reader-kicker">THƯ VIỆN KỶ NGUYÊN MỚI</p>
                <h1>Đọc gần hơn.<br><span>Khám phá xa hơn.</span></h1>
                <p>Danh mục trí tuệ được tuyển chọn trong không gian bạc hiện đại.</p>
            </div>
            <div class="reader-orbit" aria-hidden="true">
                <div class="reader-orbit-ring ring-one"></div>
                <div class="reader-orbit-ring ring-two"></div>
                <div class="reader-orbit-core">TVS</div>
            </div>
        </section>

        <?php if ($isAdmin): ?>
            <div class="reader-notice reader-notice-info" role="status">
                Chế độ xem thử dành cho Admin: có thể xem kho sách và hồ sơ mẫu; các giao dịch mượn, trả và yêu cầu cá nhân đã tắt.
            </div>
        <?php elseif (!$canBorrow): ?>
            <div class="reader-notice reader-notice-danger" role="alert">
                Tài khoản chưa có thẻ thư viện đang hoạt động. Vui lòng liên hệ thủ thư để liên kết hoặc kiểm tra thẻ.
            </div>
        <?php endif; ?>

        <?php if (is_array($borrowNotice) && ($borrowNotice['text'] ?? '') !== ''): ?>
            <?php $noticeType = in_array($borrowNotice['type'] ?? '', ['success', 'danger'], true) ? $borrowNotice['type'] : 'info'; ?>
            <div class="reader-notice reader-notice-<?= htmlspecialchars($noticeType) ?>">
                <?= htmlspecialchars($borrowNotice['text'], ENT_QUOTES, 'UTF-8') ?>
            </div>
        <?php endif; ?>

        <div id="readerAjaxNotice" aria-live="polite"></div>
        <section class="reader-catalog">
            <div class="reader-section-heading">
                <div>
                    <p class="reader-kicker">TUYỂN TẬP TRƯNG BÀY</p>
                    <h2>Kho sách ánh bạc</h2>
                </div>
                <form method="get" action="index.php" class="reader-search" role="search" id="readerSearchForm">
                    <label for="book-search" class="sr-only">Tìm kiếm sách</label>
                    <input id="book-search" name="keyword" type="search" value="<?= htmlspecialchars($keyword, ENT_QUOTES, 'UTF-8') ?>" placeholder="Tên sách hoặc tác giả">
                    <button type="submit">Tìm</button>
                </form>
            </div>

            <div id="readerBookResults">
                <?php if ($result->num_rows > 0): ?>
                    <div class="reader-book-grid">
                    <?php while ($book = $result->fetch_assoc()):
                        $title = (string)$book['ten_sach'];
                        $cover = readerCover($title, $coverMap);
                        $available = (int)$book['so_ban_con'];
                        $total = (int)$book['tong_so_ban'];
                    ?>
                        <article class="reader-book-card">
                            <a class="reader-cover-link" href="read.php?title=<?= rawurlencode($title) ?>">
                                <img src="<?= htmlspecialchars($cover, ENT_QUOTES, 'UTF-8') ?>" alt="Bìa sách <?= htmlspecialchars($title, ENT_QUOTES, 'UTF-8') ?>">
                                <span class="reader-read-ribbon">Đọc thử</span>
                            </a>
                            <div class="reader-book-meta">
                                <p><?= htmlspecialchars($book['tac_gia'], ENT_QUOTES, 'UTF-8') ?></p>
                                <h3><?= htmlspecialchars($title, ENT_QUOTES, 'UTF-8') ?></h3>
                                <div class="reader-card-footer">
                                    <span class="<?= $available > 0 ? 'reader-stock' : 'reader-stock reader-stock-empty' ?>">
                                        <?= $available > 0 ? "Còn {$available}/{$total}" : 'Hết bản' ?>
                                    </span>
                                    <div class="reader-actions">
                                        <a class="reader-read-button" href="read.php?title=<?= rawurlencode($title) ?>">Đọc</a>
                                        <?php if ($isAdmin): ?>
                                            <span class="reader-demo-badge">Xem thử</span>
                                        <?php elseif (!$canBorrow): ?>
                                            <button type="button" class="reader-borrow-button" disabled>Cần thẻ</button>
                                        <?php else: ?>
                                            <button type="button" class="reader-borrow-button" data-bs-toggle="modal" data-bs-target="#borrowModal" data-book-id="<?= (int)$book['ma_sach'] ?>" data-book-title="<?= htmlspecialchars($title, ENT_QUOTES, 'UTF-8') ?>" <?= $available <= 0 ? 'disabled' : '' ?>>
                                                <?= $available > 0 ? 'Mượn' : 'Hết' ?>
                                            </button>
                                        <?php endif; ?>
                                    </div>
                                </div>
                            </div>
                        </article>
                    <?php endwhile; ?>
                    </div>
                <?php else: ?>
                    <div class="reader-empty">
                        <h3>Không tìm thấy tác phẩm</h3>
                        <p>Thử tên sách hoặc tên tác giả khác.</p>
                        <a href="index.php">Xem toàn bộ kho sách</a>
                    </div>
                <?php endif; ?>
            </div>
        </section>
    </main>

    <?php if ($canBorrow): ?>
    <div class="modal fade" id="borrowModal" tabindex="-1" aria-labelledby="borrowModalTitle" aria-hidden="true">
        <div class="modal-dialog modal-dialog-centered">
            <div class="modal-content reader-modal">
                <form method="post" action="borrow.php" id="borrowForm">
                    <div class="modal-header border-0">
                        <div>
                            <p class="reader-kicker mb-1">YÊU CẦU MƯỢN</p>
                            <h2 class="modal-title fs-4" id="borrowModalTitle">Thông tin mượn sách</h2>
                            <p class="reader-selected-book mb-0">Mã thẻ chỉ xem; vui lòng nhập số điện thoại và địa chỉ để gửi yêu cầu.</p>
                        </div>
                        <button type="button" class="btn-close" data-bs-dismiss="modal" aria-label="Đóng"></button>
                    </div>
                    <div class="modal-body">
                        <div id="borrowFormNotice" class="reader-notice" role="alert" hidden></div>
                        <p class="reader-selected-book">Sách: <strong id="borrowBookTitle"></strong></p>
                        <input type="hidden" name="csrf_token" value="<?= htmlspecialchars($csrfToken, ENT_QUOTES, 'UTF-8') ?>">
                        <input type="hidden" name="ma_sach" id="borrowBookId">
                        <input type="hidden" name="keyword" value="<?= htmlspecialchars($keyword, ENT_QUOTES, 'UTF-8') ?>">
                        <div class="reader-form-grid">
                            <label>Họ tên<input value="<?= htmlspecialchars($readerProfile['ho_ten'] ?? '', ENT_QUOTES, 'UTF-8') ?>" readonly></label>
                            <label>Mã thẻ thư viện<input value="<?= htmlspecialchars($readerProfile['ma_the'] ?? '', ENT_QUOTES, 'UTF-8') ?>" readonly></label>
                            <label>Số điện thoại<input name="so_dien_thoai" type="tel" value="<?= htmlspecialchars($readerProfile['so_dien_thoai'] ?? '', ENT_QUOTES, 'UTF-8') ?>" maxlength="20" required></label>
                            <label>Địa chỉ<input name="dia_chi" value="<?= htmlspecialchars($readerProfile['dia_chi'] ?? '', ENT_QUOTES, 'UTF-8') ?>" maxlength="255" required></label>
                        </div>
                    </div>
                    <div class="modal-footer border-0">
                        <button type="button" class="reader-modal-secondary" data-bs-dismiss="modal">Hủy</button>
                        <button type="submit" class="reader-modal-primary">Gửi yêu cầu và xem phiếu</button>
                    </div>
                </form>
            </div>
        </div>
    </div>

    <?php endif; ?>
    <script>
        const readerCoverMap = <?= json_encode($coverMap, JSON_HEX_TAG | JSON_HEX_APOS | JSON_HEX_AMP | JSON_HEX_QUOT) ?>;
        const readerCanBorrow = <?= $canBorrow ? 'true' : 'false' ?>;
        const readerIsAdmin = <?= $isAdmin ? 'true' : 'false' ?>;
        const bookResults = document.getElementById('readerBookResults');
        const searchForm = document.getElementById('readerSearchForm');
        const searchInput = document.getElementById('book-search');
        const ajaxNotice = document.getElementById('readerAjaxNotice');
        let searchController = null;
        let searchTimer = null;

        function showCatalogNotice(message, type, linkText, linkHref) {
            ajaxNotice.replaceChildren();
            if (!message) {
                ajaxNotice.removeAttribute('class');
                return;
            }
            ajaxNotice.className = 'reader-notice reader-notice-' + type;
            ajaxNotice.appendChild(document.createTextNode(message));
            if (linkText && linkHref) {
                const link = document.createElement('a');
                link.href = linkHref;
                link.textContent = linkText;
                ajaxNotice.appendChild(document.createTextNode(' '));
                ajaxNotice.appendChild(link);
            }
        }

        async function readJsonResponse(response) {
            const contentType = response.headers.get('content-type') || '';
            if (!contentType.includes('application/json')) {
                throw new Error('Máy chủ không trả dữ liệu hợp lệ. Vui lòng tải lại trang.');
            }
            return response.json();
        }

        function createBookCard(book) {
            const title = String(book.ten_sach || '');
            const article = document.createElement('article');
            article.className = 'reader-book-card';

            const coverLink = document.createElement('a');
            coverLink.className = 'reader-cover-link';
            coverLink.href = 'read.php?title=' + encodeURIComponent(title);
            const image = document.createElement('img');
            image.src = readerCoverMap[title] || '/tvs/images/covers/default-future.svg';
            image.alt = 'Bìa sách ' + title;
            coverLink.appendChild(image);
            const ribbon = document.createElement('span');
            ribbon.className = 'reader-read-ribbon';
            ribbon.textContent = 'Đọc thử';
            coverLink.appendChild(ribbon);
            article.appendChild(coverLink);

            const meta = document.createElement('div');
            meta.className = 'reader-book-meta';
            const author = document.createElement('p');
            author.textContent = String(book.tac_gia || '');
            meta.appendChild(author);
            const heading = document.createElement('h3');
            heading.textContent = title;
            meta.appendChild(heading);

            const footer = document.createElement('div');
            footer.className = 'reader-card-footer';
            const available = Number(book.so_ban_con) || 0;
            const total = Number(book.tong_so_ban) || 0;
            const stock = document.createElement('span');
            stock.className = available > 0 ? 'reader-stock' : 'reader-stock reader-stock-empty';
            stock.textContent = available > 0 ? 'Còn ' + available + '/' + total : 'Hết bản';
            footer.appendChild(stock);

            const actions = document.createElement('div');
            actions.className = 'reader-actions';
            const readLink = document.createElement('a');
            readLink.className = 'reader-read-button';
            readLink.href = coverLink.href;
            readLink.textContent = 'Đọc';
            actions.appendChild(readLink);

            if (readerIsAdmin) {
                const badge = document.createElement('span');
                badge.className = 'reader-demo-badge';
                badge.textContent = 'Xem thử';
                actions.appendChild(badge);
            } else {
                const borrowButton = document.createElement('button');
                borrowButton.type = 'button';
                borrowButton.className = 'reader-borrow-button';
                if (!readerCanBorrow) {
                    borrowButton.disabled = true;
                    borrowButton.textContent = 'Cần thẻ';
                } else {
                    borrowButton.dataset.bsToggle = 'modal';
                    borrowButton.dataset.bsTarget = '#borrowModal';
                    borrowButton.dataset.bookId = String(book.ma_sach);
                    borrowButton.dataset.bookTitle = title;
                    borrowButton.disabled = available <= 0;
                    borrowButton.textContent = available > 0 ? 'Mượn' : 'Hết';
                }
                actions.appendChild(borrowButton);
            }

            footer.appendChild(actions);
            meta.appendChild(footer);
            article.appendChild(meta);
            return article;
        }

        function renderBooks(books) {
            bookResults.replaceChildren();
            if (books.length === 0) {
                const empty = document.createElement('div');
                empty.className = 'reader-empty';
                const heading = document.createElement('h3');
                heading.textContent = 'Không tìm thấy tác phẩm';
                const message = document.createElement('p');
                message.textContent = 'Thử tên sách hoặc tên tác giả khác.';
                const link = document.createElement('a');
                link.href = 'index.php';
                link.textContent = 'Xem toàn bộ kho sách';
                empty.append(heading, message, link);
                bookResults.appendChild(empty);
                return;
            }

            const grid = document.createElement('div');
            grid.className = 'reader-book-grid';
            books.forEach(function (book) {
                grid.appendChild(createBookCard(book));
            });
            bookResults.appendChild(grid);
        }

        async function searchBooks(keyword) {
            if (searchController) {
                searchController.abort();
            }
            searchController = new AbortController();
            const url = new URL('ajax.php', window.location.href);
            url.searchParams.set('action', 'search_books');
            url.searchParams.set('keyword', keyword);

            const response = await fetch(url, {
                headers: { 'Accept': 'application/json' },
                signal: searchController.signal
            });
            const result = await readJsonResponse(response);
            if (!response.ok || !result.success) {
                throw new Error(result.message || 'Không thể tìm sách lúc này.');
            }

            renderBooks(result.data);
            showCatalogNotice('', 'info');
            const currentUrl = new URL(window.location.href);
            if (keyword) {
                currentUrl.searchParams.set('keyword', keyword);
            } else {
                currentUrl.searchParams.delete('keyword');
            }
            window.history.replaceState(null, '', currentUrl);
        }

        searchInput.addEventListener('input', function () {
            window.clearTimeout(searchTimer);
            searchTimer = window.setTimeout(function () {
                searchBooks(searchInput.value.trim()).catch(function (error) {
                    if (error.name !== 'AbortError') {
                        const message = error.name === 'TypeError'
                            ? 'Không thể kết nối máy chủ. Vui lòng thử lại.'
                            : error.message;
                        showCatalogNotice(message, 'danger');
                    }
                });
            }, 250);
        });

        searchForm.addEventListener('submit', function (event) {
            event.preventDefault();
            window.clearTimeout(searchTimer);
            searchBooks(searchInput.value.trim()).catch(function () {
                const fallbackUrl = new URL('index.php', window.location.href);
                if (searchInput.value.trim()) {
                    fallbackUrl.searchParams.set('keyword', searchInput.value.trim());
                }
                window.location.assign(fallbackUrl);
            });
        });

        document.getElementById('borrowModal')?.addEventListener('show.bs.modal', function (event) {
            const button = event.relatedTarget;
            if (!button) {
                return;
            }
            document.getElementById('borrowBookId').value = button.getAttribute('data-book-id');
            document.getElementById('borrowBookTitle').textContent = button.getAttribute('data-book-title');
            const formNotice = document.getElementById('borrowFormNotice');
            formNotice.hidden = true;
            formNotice.textContent = '';
        });

        document.getElementById('borrowForm')?.addEventListener('submit', async function (event) {
            event.preventDefault();
            const form = event.currentTarget;
            const submitButton = form.querySelector('button[type="submit"]');
            const formNotice = document.getElementById('borrowFormNotice');
            submitButton.disabled = true;
            submitButton.textContent = 'Đang gửi...';

            try {
                const response = await fetch(form.action, {
                    method: 'POST',
                    body: new FormData(form),
                    headers: { 'Accept': 'application/json' }
                });
                const result = await readJsonResponse(response);
                if (!response.ok || !result.success) {
                    throw new Error(result.message || 'Không thể gửi yêu cầu lúc này.');
                }

                formNotice.hidden = true;
                showCatalogNotice(result.message, 'success', 'Xem phiếu yêu cầu', 'requests.php');
                bootstrap.Modal.getOrCreateInstance(document.getElementById('borrowModal')).hide();
            } catch (error) {
                formNotice.className = 'reader-notice reader-notice-danger';
                formNotice.textContent = error.name === 'TypeError'
                    ? 'Không thể kết nối máy chủ. Vui lòng thử lại.'
                    : error.message;
                formNotice.hidden = false;
            } finally {
                submitButton.disabled = false;
                submitButton.textContent = 'Gửi yêu cầu và xem phiếu';
            }
        });
    </script>
    <script src="https://cdn.jsdelivr.net/npm/bootstrap@5.3.8/dist/js/bootstrap.bundle.min.js"></script>
</body>
</html>
