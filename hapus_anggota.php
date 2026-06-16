<?php
require_once __DIR__ . '/helpers.php';
$user = require_admin();
$id = (int)($_GET['id'] ?? 0);
if ($id <= 0) redirect_with_message('anggota.php', 'danger', 'ID anggota tidak valid.');
if ($id === (int)$user['id_pengguna']) redirect_with_message('anggota.php', 'warning', 'Akun sendiri tidak bisa dihapus.');
$stmt = mysqli_prepare($conn, "DELETE FROM pengguna WHERE id_pengguna=? AND role='anggota'");
mysqli_stmt_bind_param($stmt, 'i', $id);
mysqli_stmt_execute($stmt);
mysqli_stmt_close($stmt);
log_activity('Menghapus anggota ID ' . $id);
redirect_with_message('anggota.php', 'success', 'Anggota berhasil dihapus.');
?>
