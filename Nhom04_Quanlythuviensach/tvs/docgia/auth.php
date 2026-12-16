<?php
require_once __DIR__ . '/../auth.php';

if (!current_user()) {
    header('Location: /tvs/login.php?next=' . rawurlencode('/tvs/docgia/index.php'));
    exit;
}

require_tvsdocgia_access();
header('Location: /tvs/docgia/index.php');
exit;
