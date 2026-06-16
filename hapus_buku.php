<?php
require_once __DIR__ . '/helpers.php';
$user = require_admin();
$id = (int)($_GET['id'] ?? 0);
if ($id <= 0) redirect_with_message('buku.php', 'danger', 'ID buku tidak valid.');
$cek = mysqli_query($conn, "SELECT COUNT(*) AS total FROM pinjam WHERE id_buku=$id AND status='dipinjam'");
$active = (int)(mysqli_fetch_assoc($cek)['total'] ?? 0);
if ($active > 0) redirect_with_message('buku.php', 'warning', 'Buku tidak bisa dihapus karena masih dipinjam.');
$stmt = mysqli_prepare($conn, "DELETE FROM buku WHERE id_buku=?");
mysqli_stmt_bind_param($stmt, 'i', $id);
mysqli_stmt_execute($stmt);
mysqli_stmt_close($stmt);
log_activity('Menghapus buku ID ' . $id);
redirect_with_message('buku.php', 'success', 'Buku berhasil dihapus.');
?>
