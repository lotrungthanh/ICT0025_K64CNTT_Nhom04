<?php
require_once __DIR__ . '/auth.php';

if (!current_user()) {
    header('Location: /tvs/login.php');
    exit;
}

switch ($_SESSION['user']['vai_tro'] ?? '') {
    case 'doc_gia':
        $destination = '/tvs/docgia/index.php';
        break;
    case 'thu_thu':
        $destination = '/tvs/thuthu/docgia1/index.php';
        break;
    case 'quan_tri':
        $destination = '/tvs/admin/books.php';
        break;
    default:
        deny_forbidden_access();
        exit;
}

header('Location: ' . $destination);
exit;
