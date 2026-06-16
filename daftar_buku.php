<?php
require_once __DIR__ . '/helpers.php';
$user = require_login();
if (is_admin_like($user['role'])) {
    header('Location: buku.php');
    exit;
}
$search = trim($_GET['q'] ?? '');
if ($search !== '') {
    $like = '%' . $search . '%';
    $stmt = mysqli_prepare($conn, "SELECT * FROM buku WHERE judul LIKE ? OR pengarang LIKE ? OR kategori LIKE ? ORDER BY created_at DESC");
    mysqli_stmt_bind_param($stmt, 'sss', $like, $like, $like);
    mysqli_stmt_execute($stmt);
    $data = mysqli_stmt_get_result($stmt);
} else {
    $data = mysqli_query($conn, "SELECT * FROM buku ORDER BY created_at DESC");
}
render_app_start('Katalog Buku', 'Cari dan pinjam koleksi buku tersedia', 'katalog');
?>
<div class="app-card mb-4">
    <form method="GET" class="search-box">
        <i class="fa fa-search"></i>
        <input class="form-control" name="q" value="<?= e($search) ?>" placeholder="Cari judul, pengarang, atau kategori...">
    </form>
</div>
<div class="row g-4">
<?php if ($data && mysqli_num_rows($data) > 0): ?>
    <?php while($row = mysqli_fetch_assoc($data)): ?>
        <?php $cover = cover_path($row['cover_buku']); ?>
        <div class="col-12 col-sm-6 col-xl-3">
            <div class="card book-card h-100">
                <?php if ($cover && file_exists($cover)): ?><img src="<?= e($cover) ?>" class="card-img-top" alt="Cover">
                <?php else: ?><div class="placeholder-cover"><i class="fa fa-book fa-4x"></i></div><?php endif; ?>
                <div class="card-body">
                    <h6 class="book-title mb-1"><?= e($row['judul']) ?></h6>
                    <p class="text-muted small mb-2"><?= e($row['pengarang']) ?></p>
                    <div class="mb-3"><span class="badge badge-soft"><?= e($row['kategori']) ?></span> <?php if ((int)$row['jumlah_tersedia']>0): ?><span class="badge text-bg-success">Tersedia</span><?php else: ?><span class="badge text-bg-danger">Kosong</span><?php endif; ?></div>
                    <div class="d-grid gap-2 mt-auto">
                        <a href="view_buku.php?id=<?= (int)$row['id_buku'] ?>" class="btn btn-outline-pink btn-sm">Detail</a>
                        <?php if ((int)$row['jumlah_tersedia'] > 0): ?>
                            <a href="view_pinjam.php?id=<?= (int)$row['id_buku'] ?>" class="btn btn-pink btn-sm">Pinjam</a>
                        <?php else: ?>
                            <button class="btn btn-secondary btn-sm" disabled>Stok Habis</button>
                        <?php endif; ?>
                    </div>
                </div>
            </div>
        </div>
    <?php endwhile; ?>
<?php else: ?>
    <div class="col-12"><div class="empty-state app-card"><i class="fa fa-book-open"></i><p>Buku tidak ditemukan.</p></div></div>
<?php endif; ?>
</div>
<?php render_app_end(); ?>
