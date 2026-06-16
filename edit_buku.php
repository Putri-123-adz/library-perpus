<?php
require_once __DIR__ . '/helpers.php';
$user = require_admin();
$id = (int)($_GET['id'] ?? 0);
if ($id <= 0) redirect_with_message('buku.php', 'danger', 'ID buku tidak valid.');
$stmt = mysqli_prepare($conn, "SELECT * FROM buku WHERE id_buku=? LIMIT 1");
mysqli_stmt_bind_param($stmt, 'i', $id);
mysqli_stmt_execute($stmt);
$res = mysqli_stmt_get_result($stmt);
$data = mysqli_fetch_assoc($res);
mysqli_stmt_close($stmt);
if (!$data) redirect_with_message('buku.php', 'danger', 'Buku tidak ditemukan.');

if ($_SERVER['REQUEST_METHOD'] === 'POST') {
    try {
        $isbn = trim($_POST['isbn'] ?? '');
        $judul = trim($_POST['judul'] ?? '');
        $pengarang = trim($_POST['pengarang'] ?? '');
        $penerbit = trim($_POST['penerbit'] ?? '');
        $tahun = trim($_POST['tahun_terbit'] ?? '');
        $kategori = trim($_POST['kategori'] ?? '');
        $jumlah_total = max(0, (int)($_POST['jumlah_total'] ?? 0));
        $jumlah_tersedia = max(0, (int)($_POST['jumlah_tersedia'] ?? 0));
        if ($judul === '' || $jumlah_total < $jumlah_tersedia) {
            throw new Exception('Judul wajib diisi dan jumlah tersedia tidak boleh lebih besar dari total.');
        }
        $cover = upload_file('cover_buku', __DIR__ . '/uploads/cover', ['jpg','jpeg','png','webp'], $data['cover_buku']);
        $pdf = upload_file('file_pdf', __DIR__ . '/uploads/pdf', ['pdf'], $data['file_pdf']);
        $stmt = mysqli_prepare($conn, "UPDATE buku SET isbn=?, judul=?, pengarang=?, penerbit=?, tahun_terbit=?, kategori=?, jumlah_total=?, jumlah_tersedia=?, file_pdf=?, cover_buku=?, created_at=NOW() WHERE id_buku=?");
        mysqli_stmt_bind_param($stmt, 'ssssssiissi', $isbn, $judul, $pengarang, $penerbit, $tahun, $kategori, $jumlah_total, $jumlah_tersedia, $pdf, $cover, $id);
        if (!mysqli_stmt_execute($stmt)) throw new Exception(mysqli_error($conn));
        mysqli_stmt_close($stmt);
        log_activity('Mengedit buku: ' . $judul);
        redirect_with_message('buku.php', 'success', 'Buku berhasil diperbarui.');
    } catch (Exception $e) {
        redirect_with_message('edit_buku.php?id='.$id, 'danger', $e->getMessage());
    }
}

render_app_start('Edit Buku', 'Perbarui data koleksi buku', 'buku');
?>
<div class="app-card" style="max-width:980px;">
    <div class="card-header-soft"><h5 class="mb-0"><i class="fa fa-edit me-2"></i>Edit Buku</h5><a href="buku.php" class="btn btn-outline-pink"><i class="fa fa-arrow-left me-1"></i>Kembali</a></div>
    <form method="POST" enctype="multipart/form-data">
        <div class="row g-3">
            <div class="col-md-4"><label class="form-label">ISBN</label><input class="form-control" name="isbn" value="<?= e($data['isbn']) ?>"></div>
            <div class="col-md-8"><label class="form-label">Judul Buku</label><input class="form-control" name="judul" value="<?= e($data['judul']) ?>" required></div>
            <div class="col-md-6"><label class="form-label">Pengarang</label><input class="form-control" name="pengarang" value="<?= e($data['pengarang']) ?>" required></div>
            <div class="col-md-6"><label class="form-label">Penerbit</label><input class="form-control" name="penerbit" value="<?= e($data['penerbit']) ?>"></div>
            <div class="col-md-3"><label class="form-label">Tahun</label><input type="number" min="1900" max="2099" class="form-control" name="tahun_terbit" value="<?= e($data['tahun_terbit']) ?>"></div>
            <div class="col-md-3"><label class="form-label">Kategori</label><input class="form-control" name="kategori" value="<?= e($data['kategori']) ?>" required></div>
            <div class="col-md-3"><label class="form-label">Jumlah Total</label><input type="number" min="0" class="form-control" name="jumlah_total" value="<?= (int)$data['jumlah_total'] ?>" required></div>
            <div class="col-md-3"><label class="form-label">Jumlah Tersedia</label><input type="number" min="0" class="form-control" name="jumlah_tersedia" value="<?= (int)$data['jumlah_tersedia'] ?>" required></div>
            <div class="col-md-6"><label class="form-label">Ganti Cover</label><input type="file" class="form-control" name="cover_buku" accept=".jpg,.jpeg,.png,.webp"><small class="text-muted">Saat ini: <?= e($data['cover_buku'] ?: '-') ?></small></div>
            <div class="col-md-6"><label class="form-label">Ganti PDF</label><input type="file" class="form-control" name="file_pdf" accept=".pdf"><small class="text-muted">Saat ini: <?= e($data['file_pdf'] ?: '-') ?></small></div>
        </div>
        <div class="mt-4"><button class="btn btn-pink"><i class="fa fa-save me-2"></i>Simpan Perubahan</button></div>
    </form>
</div>
<?php render_app_end(); ?>
