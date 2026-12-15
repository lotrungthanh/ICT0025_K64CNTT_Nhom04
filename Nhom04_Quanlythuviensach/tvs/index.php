<?php
require_once __DIR__ . '/auth.php';
require_login();

switch ($_SESSION['user']['vai_tro'] ?? '') {
    case 'doc_gia':
        $destination = '/tvs/docgia/index.php';
        break;
    case 'thu_thu':
        $destination = '/tvs/thuthu/index.php';
        break;
    case 'quan_tri':
        $destination = '/tvs/admin/index.php';
        break;
    default:
        deny_forbidden_access();
        exit;
}

header('Location: ' . $destination);
exit;
