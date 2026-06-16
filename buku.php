<?php
require_once __DIR__ . '/helpers.php';
$user = require_admin();

$search = trim($_GET['q'] ?? '');
if ($search !== '') {
    $like = '%' . $search . '%';
    $stmt = mysqli_prepare($conn, "SELECT * FROM buku WHERE judul LIKE ? OR pengarang LIKE ? OR kategori LIKE ? OR isbn LIKE ? ORDER BY id_buku DESC");
    mysqli_stmt_bind_param($stmt, 'ssss', $like, $like, $like, $like);
    mysqli_stmt_execute($stmt);
    $data = mysqli_stmt_get_result($stmt);
} else {
    $data = mysqli_query($conn, "SELECT * FROM buku ORDER BY id_buku DESC");
}

render_app_start('Data Buku', 'Kelola koleksi buku digital dan fisik', 'buku');
?>
<div class="app-card">
    <div class="card-header-soft">
        <h5 class="mb-0"><i class="fa fa-book me-2"></i>Daftar Koleksi Buku</h5>
        <div class="d-flex gap-2 flex-wrap">
            <form class="d-flex gap-2" method="GET">
                <input type="text" class="form-control" name="q" value="<?= e($search) ?>" placeholder="Cari buku...">
                <button class="btn btn-pink" type="submit"><i class="fa fa-search"></i></button>
            </form>
            <a href="tambah_buku.php" class="btn btn-pink"><i class="fa fa-plus-circle me-1"></i>Tambah Buku</a>
        </div>
    </div>
    <div class="table-responsive">
        <table class="table table-hover align-middle">
            <thead><tr><th>ID</th><th>Cover</th><th>Judul</th><th>Kategori</th><th>Stok</th><th>PDF</th><th class="text-center">Aksi</th></tr></thead>
            <tbody>
            <?php if ($data && mysqli_num_rows($data) > 0): ?>
                <?php while($row = mysqli_fetch_assoc($data)): ?>
                    <?php $cover = cover_path($row['cover_buku']); ?>
                    <tr>
                        <td><?= (int)$row['id_buku'] ?></td>
                        <td>
                            <?php if ($cover && file_exists($cover)): ?><img src="<?= e($cover) ?>" class="cover-thumb" alt="Cover">
                            <?php else: ?><div class="cover-thumb d-grid place-items-center text-center"><i class="fa fa-book"></i></div><?php endif; ?>
                        </td>
                        <td><strong><?= e($row['judul']) ?></strong><br><span class="text-muted small"><?= e($row['pengarang']) ?> • <?= e($row['tahun_terbit']) ?></span></td>
                        <td><span class="badge badge-soft"><?= e($row['kategori']) ?></span></td>
                        <td><strong><?= (int)$row['jumlah_tersedia'] ?></strong> / <?= (int)$row['jumlah_total'] ?></td>
                        <td>
                            <?php if (!empty($row['file_pdf']) && file_exists(pdf_path($row['file_pdf']))): ?>
                                <a class="btn btn-sm btn-danger" target="_blank" href="<?= e(pdf_path($row['file_pdf'])) ?>"><i class="fa fa-file-pdf"></i></a>
                            <?php else: ?><span class="text-muted small">Tidak ada</span><?php endif; ?>
                        </td>
                        <td class="text-center actions">
                            <a href="view_buku.php?id=<?= (int)$row['id_buku'] ?>" class="btn btn-sm btn-info text-white"><i class="fa fa-eye"></i></a>
                            <a href="edit_buku.php?id=<?= (int)$row['id_buku'] ?>" class="btn btn-sm btn-warning"><i class="fa fa-edit"></i></a>
                            <a href="hapus_buku.php?id=<?= (int)$row['id_buku'] ?>" class="btn btn-sm btn-danger" onclick="return confirm('Hapus buku ini?')"><i class="fa fa-trash"></i></a>
                        </td>
                    </tr>
                <?php endwhile; ?>
            <?php else: ?>
                <tr><td colspan="7"><div class="empty-state"><i class="fa fa-book-open"></i><p>Belum ada data buku.</p></div></td></tr>
            <?php endif; ?>
            </tbody>
        </table>
    </div>
</div>
<?php render_app_end(); ?>
