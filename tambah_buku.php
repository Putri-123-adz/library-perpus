<?php
require_once __DIR__ . '/helpers.php';
$user = require_admin();

if ($_SERVER['REQUEST_METHOD'] === 'POST') {
    try {
        $isbn = trim($_POST['isbn'] ?? '');
        $judul = trim($_POST['judul'] ?? '');
        $pengarang = trim($_POST['pengarang'] ?? '');
        $penerbit = trim($_POST['penerbit'] ?? '');
        $tahun = trim($_POST['tahun_terbit'] ?? '');
        $kategori = trim($_POST['kategori'] ?? '');
        $jumlah_total = max(0, (int)($_POST['jumlah_total'] ?? 0));
        if ($judul === '' || $pengarang === '' || $kategori === '' || $jumlah_total <= 0) {
            throw new Exception('Judul, pengarang, kategori, dan jumlah total wajib diisi dengan benar.');
        }
        $cover = upload_file('cover_buku', __DIR__ . '/uploads/cover', ['jpg','jpeg','png','webp']);
        $pdf = upload_file('file_pdf', __DIR__ . '/uploads/pdf', ['pdf']);
        $stmt = mysqli_prepare($conn, "INSERT INTO buku (isbn, judul, pengarang, penerbit, tahun_terbit, kategori, jumlah_total, jumlah_tersedia, file_pdf, cover_buku, created_at) VALUES (?, ?, ?, ?, ?, ?, ?, ?, ?, ?, NOW())");
        mysqli_stmt_bind_param($stmt, 'ssssssiiss', $isbn, $judul, $pengarang, $penerbit, $tahun, $kategori, $jumlah_total, $jumlah_total, $pdf, $cover);
        if (!mysqli_stmt_execute($stmt)) {
            throw new Exception(mysqli_error($conn));
        }
        mysqli_stmt_close($stmt);
        log_activity('Menambah buku baru: ' . $judul);
        redirect_with_message('buku.php', 'success', 'Buku berhasil ditambahkan.');
    } catch (Exception $e) {
        redirect_with_message('tambah_buku.php', 'danger', $e->getMessage());
    }
}

render_app_start('Tambah Buku', 'Masukkan data koleksi buku baru', 'buku');
?>
<div class="app-card" style="max-width:980px;">
    <div class="card-header-soft"><h5 class="mb-0"><i class="fa fa-plus-circle me-2"></i>Form Tambah Buku</h5><a href="buku.php" class="btn btn-outline-pink"><i class="fa fa-arrow-left me-1"></i>Kembali</a></div>
    <form method="POST" enctype="multipart/form-data">
        <div class="row g-3">
            <div class="col-md-4"><label class="form-label">ISBN</label><input class="form-control" name="isbn"></div>
            <div class="col-md-8"><label class="form-label">Judul Buku</label><input class="form-control" name="judul" required></div>
            <div class="col-md-6"><label class="form-label">Pengarang</label><input class="form-control" name="pengarang" required></div>
            <div class="col-md-6"><label class="form-label">Penerbit</label><input class="form-control" name="penerbit"></div>
            <div class="col-md-4"><label class="form-label">Tahun Terbit</label><input type="number" min="1900" max="2099" class="form-control" name="tahun_terbit" value="<?= date('Y') ?>"></div>
            <div class="col-md-4"><label class="form-label">Kategori</label><input class="form-control" name="kategori" required></div>
            <div class="col-md-4"><label class="form-label">Jumlah Total</label><input type="number" min="1" class="form-control" name="jumlah_total" required></div>
            <div class="col-md-6"><label class="form-label">Cover Buku</label><input type="file" class="form-control" name="cover_buku" accept=".jpg,.jpeg,.png,.webp"></div>
            <div class="col-md-6"><label class="form-label">File PDF</label><input type="file" class="form-control" name="file_pdf" accept=".pdf"></div>
        </div>
        <div class="mt-4"><button class="btn btn-pink"><i class="fa fa-save me-2"></i>Simpan Buku</button></div>
    </form>
</div>
<?php render_app_end(); ?>
