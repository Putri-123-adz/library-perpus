<?php
require_once __DIR__ . '/helpers.php';
if (!empty($_SESSION['user'])) {
    log_activity('Logout dari sistem', (int)$_SESSION['user']['id_pengguna']);
}
session_unset();
session_destroy();
header('Location: index.php#login');
exit;
?>
