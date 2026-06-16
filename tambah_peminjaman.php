<?php
require_once __DIR__ . '/helpers.php';
$user = require_admin();

$anggota = mysqli_query($conn, "SELECT id_pengguna, nama, email FROM pengguna WHERE role='anggota' AND status='aktif' ORDER BY nama ASC");
$buku = mysqli_query($conn, "SELECT id_buku, judul, jumlah_tersedia FROM buku WHERE jumlah_tersedia > 0 ORDER BY judul ASC");

if ($_SERVER['REQUEST_METHOD'] === 'POST') {
    $id_pengguna = (int)($_POST['id_pengguna'] ?? 0);
    $id_buku = (int)($_POST['id_buku'] ?? 0);
    $tanggal_pinjam = $_POST['tanggal_pinjam'] ?? date('Y-m-d');
    $tanggal_kembali = $_POST['tanggal_kembali'] ?? date('Y-m-d', strtotime('+7 days'));
    if ($id_pengguna <= 0 || $id_buku <= 0) redirect_with_message('tambah_peminjaman.php', 'danger', 'Anggota dan buku wajib dipilih.');
    if ($tanggal_kembali < $tanggal_pinjam) redirect_with_message('tambah_peminjaman.php', 'danger', 'Tanggal kembali tidak boleh lebih awal dari tanggal pinjam.');

    mysqli_begin_transaction($conn);
    try {
        $cek = mysqli_prepare($conn, "SELECT jumlah_tersedia, judul FROM buku WHERE id_buku=? FOR UPDATE");
        mysqli_stmt_bind_param($cek, 'i', $id_buku);
        mysqli_stmt_execute($cek);
        $res = mysqli_stmt_get_result($cek);
        $book = mysqli_fetch_assoc($res);
        mysqli_stmt_close($cek);
        if (!$book || (int)$book['jumlah_tersedia'] <= 0) throw new Exception('Stok buku tidak tersedia.');
        $stmt = mysqli_prepare($conn, "INSERT INTO pinjam (id_pengguna, id_buku, tanggal_pinjam, tanggal_kembali, status) VALUES (?, ?, ?, ?, 'dipinjam')");
        mysqli_stmt_bind_param($stmt, 'iiss', $id_pengguna, $id_buku, $tanggal_pinjam, $tanggal_kembali);
        if (!mysqli_stmt_execute($stmt)) throw new Exception(mysqli_error($conn));
        mysqli_stmt_close($stmt);
        $stmt = mysqli_prepare($conn, "UPDATE buku SET jumlah_tersedia=jumlah_tersedia-1 WHERE id_buku=?");
        mysqli_stmt_bind_param($stmt, 'i', $id_buku);
        if (!mysqli_stmt_execute($stmt)) throw new Exception(mysqli_error($conn));
        mysqli_stmt_close($stmt);
        mysqli_commit($conn);
        log_activity('Menambahkan peminjaman buku: ' . $book['judul']);
        redirect_with_message('pinjam.php', 'success', 'Peminjaman berhasil ditambahkan.');
    } catch (Exception $e) {
        mysqli_rollback($conn);
        redirect_with_message('tambah_peminjaman.php', 'danger', $e->getMessage());
    }
}

render_app_start('Tambah Peminjaman', 'Input peminjaman buku oleh admin', 'pinjam');
?>
<div class="app-card" style="max-width:840px;">
    <div class="card-header-soft"><h5 class="mb-0"><i class="fa fa-plus me-2"></i>Form Peminjaman</h5><a href="pinjam.php" class="btn btn-outline-pink"><i class="fa fa-arrow-left me-1"></i>Kembali</a></div>
    <form method="POST">
        <div class="row g-3">
            <div class="col-md-6"><label class="form-label">Anggota</label><select class="form-select" name="id_pengguna" required><option value="">Pilih anggota</option><?php while($a=mysqli_fetch_assoc($anggota)): ?><option value="<?= (int)$a['id_pengguna'] ?>"><?= e($a['nama']) ?> — <?= e($a['email']) ?></option><?php endwhile; ?></select></div>
            <div class="col-md-6"><label class="form-label">Buku</label><select class="form-select" name="id_buku" required><option value="">Pilih buku</option><?php while($b=mysqli_fetch_assoc($buku)): ?><option value="<?= (int)$b['id_buku'] ?>"><?= e($b['judul']) ?> (stok <?= (int)$b['jumlah_tersedia'] ?>)</option><?php endwhile; ?></select></div>
            <div class="col-md-6"><label class="form-label">Tanggal Pinjam</label><input type="date" class="form-control" name="tanggal_pinjam" value="<?= date('Y-m-d') ?>" required></div>
            <div class="col-md-6"><label class="form-label">Tanggal Kembali</label><input type="date" class="form-control" name="tanggal_kembali" value="<?= date('Y-m-d', strtotime('+7 days')) ?>" required></div>
        </div>
        <div class="mt-4"><button class="btn btn-pink"><i class="fa fa-save me-2"></i>Simpan Peminjaman</button></div>
    </form>
</div>
<?php render_app_end(); ?>
