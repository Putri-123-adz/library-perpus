<?php
require_once __DIR__ . '/helpers.php';
$user = require_login();
$id_pinjam = (int)($_GET['id_pinjam'] ?? 0);
$id_buku = (int)($_GET['id_buku'] ?? 0);
if ($id_pinjam <= 0 || $id_buku <= 0) redirect_with_message(is_admin_like($user['role'])?'pinjam.php':'buku_pinjam.php', 'danger', 'Data pengembalian tidak valid.');

$whereOwner = is_admin_like($user['role']) ? '' : ' AND id_pengguna=' . (int)$user['id_pengguna'];
$cek = mysqli_query($conn, "SELECT * FROM pinjam WHERE id_pinjam=$id_pinjam AND id_buku=$id_buku AND status='dipinjam' $whereOwner LIMIT 1");
if (!$cek || mysqli_num_rows($cek) === 0) redirect_with_message(is_admin_like($user['role'])?'pinjam.php':'buku_pinjam.php', 'warning', 'Peminjaman tidak ditemukan atau sudah dikembalikan.');

mysqli_begin_transaction($conn);
try {
    $stmt = mysqli_prepare($conn, "UPDATE pinjam SET status='dikembalikan' WHERE id_pinjam=?");
    mysqli_stmt_bind_param($stmt, 'i', $id_pinjam);
    if (!mysqli_stmt_execute($stmt)) throw new Exception(mysqli_error($conn));
    mysqli_stmt_close($stmt);
    $stmt = mysqli_prepare($conn, "UPDATE buku SET jumlah_tersedia=jumlah_tersedia+1 WHERE id_buku=?");
    mysqli_stmt_bind_param($stmt, 'i', $id_buku);
    if (!mysqli_stmt_execute($stmt)) throw new Exception(mysqli_error($conn));
    mysqli_stmt_close($stmt);
    mysqli_commit($conn);
    log_activity('Mengembalikan buku ID ' . $id_buku);
    redirect_with_message(is_admin_like($user['role'])?'pinjam.php':'buku_pinjam.php', 'success', 'Buku berhasil dikembalikan.');
} catch (Exception $e) {
    mysqli_rollback($conn);
    redirect_with_message(is_admin_like($user['role'])?'pinjam.php':'buku_pinjam.php', 'danger', 'Gagal memproses pengembalian: ' . $e->getMessage());
}
?>
