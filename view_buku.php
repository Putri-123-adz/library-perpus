<?php
require_once __DIR__ . '/helpers.php';
$user = require_login();
$id = (int)($_GET['id'] ?? 0);
if ($id <= 0) redirect_with_message('buku.php', 'danger', 'ID buku tidak valid.');
$stmt = mysqli_prepare($conn, "SELECT * FROM buku WHERE id_buku=? LIMIT 1");
mysqli_stmt_bind_param($stmt, 'i', $id);
mysqli_stmt_execute($stmt);
$res = mysqli_stmt_get_result($stmt);
$data = mysqli_fetch_assoc($res);
mysqli_stmt_close($stmt);
if (!$data) redirect_with_message(is_admin_like($user['role']) ? 'buku.php' : 'daftar_buku.php', 'danger', 'Buku tidak ditemukan.');
render_app_start('Detail Buku', 'Informasi lengkap koleksi', is_admin_like($user['role']) ? 'buku' : 'katalog');
?>
<div class="row g-4">
    <div class="col-lg-4">
        <div class="app-card text-center">
            <?php $cover = cover_path($data['cover_buku']); ?>
            <?php if ($cover && file_exists($cover)): ?><img src="<?= e($cover) ?>" class="cover-lg" alt="Cover">
            <?php else: ?><div class="placeholder-cover"><i class="fa fa-book fa-5x"></i></div><?php endif; ?>
        </div>
    </div>
    <div class="col-lg-8">
        <div class="app-card">
            <div class="card-header-soft"><h5 class="mb-0"><?= e($data['judul']) ?></h5><a href="<?= is_admin_like($user['role']) ? 'buku.php' : 'daftar_buku.php' ?>" class="btn btn-outline-pink"><i class="fa fa-arrow-left me-1"></i>Kembali</a></div>
            <div class="row g-3">
                <div class="col-md-6"><div class="p-3 rounded bg-light"><small class="text-muted">ISBN</small><br><strong><?= e($data['isbn'] ?: '-') ?></strong></div></div>
                <div class="col-md-6"><div class="p-3 rounded bg-light"><small class="text-muted">Pengarang</small><br><strong><?= e($data['pengarang'] ?: '-') ?></strong></div></div>
                <div class="col-md-6"><div class="p-3 rounded bg-light"><small class="text-muted">Penerbit</small><br><strong><?= e($data['penerbit'] ?: '-') ?></strong></div></div>
                <div class="col-md-6"><div class="p-3 rounded bg-light"><small class="text-muted">Tahun</small><br><strong><?= e($data['tahun_terbit'] ?: '-') ?></strong></div></div>
                <div class="col-md-6"><div class="p-3 rounded bg-light"><small class="text-muted">Kategori</small><br><span class="badge badge-soft"><?= e($data['kategori']) ?></span></div></div>
                <div class="col-md-6"><div class="p-3 rounded bg-light"><small class="text-muted">Stok</small><br><strong><?= (int)$data['jumlah_tersedia'] ?></strong> / <?= (int)$data['jumlah_total'] ?></div></div>
            </div>
            <div class="actions mt-4">
                <?php if (!empty($data['file_pdf']) && file_exists(pdf_path($data['file_pdf']))): ?><a target="_blank" href="<?= e(pdf_path($data['file_pdf'])) ?>" class="btn btn-danger"><i class="fa fa-file-pdf me-1"></i>Baca PDF</a><?php endif; ?>
                <?php if (is_admin_like($user['role'])): ?><a href="edit_buku.php?id=<?= (int)$data['id_buku'] ?>" class="btn btn-warning"><i class="fa fa-edit me-1"></i>Edit</a><?php endif; ?>
                <?php if ($user['role']==='anggota' && (int)$data['jumlah_tersedia'] > 0): ?><a href="view_pinjam.php?id=<?= (int)$data['id_buku'] ?>" class="btn btn-pink"><i class="fa fa-handshake me-1"></i>Pinjam Buku</a><?php endif; ?>
                <button onclick="window.print()" class="btn btn-outline-secondary"><i class="fa fa-print me-1"></i>Cetak</button>
            </div>
        </div>
    </div>
</div>
<?php render_app_end(); ?>
