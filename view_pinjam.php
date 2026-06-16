<?php
require_once __DIR__ . '/helpers.php';
$user = require_login();
if ($user['role'] !== 'anggota') {
    redirect_with_message('buku.php', 'warning', 'Fitur pinjam langsung hanya untuk anggota.');
}
$id_buku = (int)($_GET['id'] ?? 0);
if ($id_buku <= 0) redirect_with_message('daftar_buku.php', 'danger', 'ID buku tidak valid.');
$stmt = mysqli_prepare($conn, "SELECT * FROM buku WHERE id_buku=? LIMIT 1");
mysqli_stmt_bind_param($stmt, 'i', $id_buku);
mysqli_stmt_execute($stmt);
$res = mysqli_stmt_get_result($stmt);
$buku = mysqli_fetch_assoc($res);
mysqli_stmt_close($stmt);
if (!$buku) redirect_with_message('daftar_buku.php', 'danger', 'Buku tidak ditemukan.');

if ($_SERVER['REQUEST_METHOD'] === 'POST') {
    if ((int)$buku['jumlah_tersedia'] <= 0) redirect_with_message('daftar_buku.php', 'warning', 'Stok buku sudah habis.');
    $id_pengguna = (int)$user['id_pengguna'];
    $cek = mysqli_prepare($conn, "SELECT id_pinjam FROM pinjam WHERE id_pengguna=? AND id_buku=? AND status='dipinjam' LIMIT 1");
    mysqli_stmt_bind_param($cek, 'ii', $id_pengguna, $id_buku);
    mysqli_stmt_execute($cek);
    mysqli_stmt_store_result($cek);
    if (mysqli_stmt_num_rows($cek) > 0) {
        mysqli_stmt_close($cek);
        redirect_with_message('buku_pinjam.php', 'warning', 'Buku ini sudah Anda pinjam dan belum dikembalikan.');
    }
    mysqli_stmt_close($cek);
    $tgl_pinjam = date('Y-m-d');
    $tgl_kembali = date('Y-m-d', strtotime('+7 days'));
    mysqli_begin_transaction($conn);
    try {
        $stmt = mysqli_prepare($conn, "INSERT INTO pinjam (id_pengguna, id_buku, tanggal_pinjam, tanggal_kembali, status) VALUES (?, ?, ?, ?, 'dipinjam')");
        mysqli_stmt_bind_param($stmt, 'iiss', $id_pengguna, $id_buku, $tgl_pinjam, $tgl_kembali);
        if (!mysqli_stmt_execute($stmt)) throw new Exception(mysqli_error($conn));
        mysqli_stmt_close($stmt);
        $stmt = mysqli_prepare($conn, "UPDATE buku SET jumlah_tersedia=jumlah_tersedia-1 WHERE id_buku=? AND jumlah_tersedia>0");
        mysqli_stmt_bind_param($stmt, 'i', $id_buku);
        if (!mysqli_stmt_execute($stmt)) throw new Exception(mysqli_error($conn));
        mysqli_stmt_close($stmt);
        mysqli_commit($conn);
        log_activity('Meminjam buku: ' . $buku['judul']);
        redirect_with_message('buku_pinjam.php', 'success', 'Peminjaman berhasil. Batas kembali: ' . date('d M Y', strtotime($tgl_kembali)) . '.');
    } catch (Exception $e) {
        mysqli_rollback($conn);
        redirect_with_message('view_pinjam.php?id='.$id_buku, 'danger', 'Gagal meminjam buku: ' . $e->getMessage());
    }
}
render_app_start('Konfirmasi Peminjaman', 'Pastikan data buku sudah benar sebelum meminjam', 'katalog');
?>
<div class="row g-4">
    <div class="col-lg-4"><div class="app-card text-center"><?php $cover=cover_path($buku['cover_buku']); if($cover && file_exists($cover)): ?><img src="<?= e($cover) ?>" class="cover-lg" alt="Cover"><?php else: ?><div class="placeholder-cover"><i class="fa fa-book fa-5x"></i></div><?php endif; ?></div></div>
    <div class="col-lg-8"><div class="app-card">
        <div class="card-header-soft"><h5 class="mb-0"><?= e($buku['judul']) ?></h5><a href="daftar_buku.php" class="btn btn-outline-pink"><i class="fa fa-arrow-left me-1"></i>Kembali</a></div>
        <div class="row g-3 mb-4">
            <div class="col-md-6"><div class="p-3 rounded bg-light"><small class="text-muted">Pengarang</small><br><strong><?= e($buku['pengarang']) ?></strong></div></div>
            <div class="col-md-6"><div class="p-3 rounded bg-light"><small class="text-muted">Kategori</small><br><span class="badge badge-soft"><?= e($buku['kategori']) ?></span></div></div>
            <div class="col-md-6"><div class="p-3 rounded bg-light"><small class="text-muted">Stok Tersedia</small><br><strong><?= (int)$buku['jumlah_tersedia'] ?> Buku</strong></div></div>
            <div class="col-md-6"><div class="p-3 rounded bg-light"><small class="text-muted">Batas Kembali</small><br><strong><?= e(date('d M Y', strtotime('+7 days'))) ?></strong></div></div>
        </div>
        <div class="alert alert-info app-alert"><i class="fa fa-info-circle me-2"></i>Dengan meminjam, Anda wajib mengembalikan buku sesuai tanggal kembali.</div>
        <form method="POST">
            <?php if ((int)$buku['jumlah_tersedia'] > 0): ?><button class="btn btn-pink px-4 py-2"><i class="fa fa-check-circle me-1"></i>Setujui & Pinjam Buku</button><?php else: ?><button class="btn btn-secondary" disabled>Stok Tidak Tersedia</button><?php endif; ?>
        </form>
    </div></div>
</div>
<?php render_app_end(); ?>
