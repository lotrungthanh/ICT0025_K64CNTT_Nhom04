<?php
require_once __DIR__ . '/auth.php';





































































break;
    default:
        deny_forbidden_access();
        exit;
}

header('Location: ' . $destination);
exit;