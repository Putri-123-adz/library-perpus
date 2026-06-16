<?php
require_once __DIR__ . '/helpers.php';
$id = (int)($_GET['id'] ?? 0);
if ($id <= 0) redirect_with_message('index.php#katalog', 'danger', 'ID buku tidak valid.');
$stmt = mysqli_prepare($conn, "SELECT * FROM buku WHERE id_buku=? LIMIT 1");
mysqli_stmt_bind_param($stmt, 'i', $id);
mysqli_stmt_execute($stmt);
$res = mysqli_stmt_get_result($stmt);
$buku = mysqli_fetch_assoc($res);
mysqli_stmt_close($stmt);
if (!$buku) redirect_with_message('index.php#katalog', 'danger', 'Buku tidak ditemukan.');
$user = current_user();
?>
<!DOCTYPE html>
<html lang="id">
<head>
<meta charset="UTF-8"><meta name="viewport" content="width=device-width, initial-scale=1">
<title>Detail Buku | E-PERPUS</title>
<link href="https://cdn.jsdelivr.net/npm/bootstrap@5.3.3/dist/css/bootstrap.min.css" rel="stylesheet">
<link href="https://cdnjs.cloudflare.com/ajax/libs/font-awesome/6.5.0/css/all.min.css" rel="stylesheet">
<link rel="stylesheet" href="assets/style.css">
</head>
<body>
<nav class="navbar navbar-dark public-nav"><div class="container"><a class="navbar-brand fw-bold" href="index.php">🎀 E-PERPUS</a><a href="index.php#katalog" class="btn btn-light text-danger fw-bold btn-sm"><i class="fa fa-arrow-left me-1"></i>Kembali</a></div></nav>
<section class="py-5">
<div class="container">
    <div class="row g-4 align-items-start">
        <div class="col-lg-4"><div class="app-card text-center"><?php $cover=cover_path($buku['cover_buku']); if($cover && file_exists($cover)): ?><img src="<?= e($cover) ?>" class="cover-lg" alt="Cover"><?php else: ?><div class="placeholder-cover"><i class="fa fa-book fa-5x"></i></div><?php endif; ?></div></div>
        <div class="col-lg-8"><div class="app-card">
            <h2 class="public-section-title"><?= e($buku['judul']) ?></h2>
            <p class="text-muted">ISBN: <?= e($buku['isbn'] ?: '-') ?></p>
            <div class="row g-3 my-3">
                <div class="col-md-6"><div class="p-3 rounded bg-light"><small class="text-muted">Pengarang</small><br><strong><?= e($buku['pengarang']) ?></strong></div></div>
                <div class="col-md-6"><div class="p-3 rounded bg-light"><small class="text-muted">Penerbit</small><br><strong><?= e($buku['penerbit']) ?></strong></div></div>
                <div class="col-md-6"><div class="p-3 rounded bg-light"><small class="text-muted">Kategori</small><br><span class="badge badge-soft"><?= e($buku['kategori']) ?></span></div></div>
                <div class="col-md-6"><div class="p-3 rounded bg-light"><small class="text-muted">Stok</small><br><strong><?= (int)$buku['jumlah_tersedia'] ?></strong> / <?= (int)$buku['jumlah_total'] ?></div></div>
            </div>
            <div class="actions mt-4">
                <?php if (!empty($buku['file_pdf']) && file_exists(pdf_path($buku['file_pdf']))): ?><a target="_blank" href="<?= e(pdf_path($buku['file_pdf'])) ?>" class="btn btn-danger"><i class="fa fa-file-pdf me-1"></i>Baca PDF</a><?php endif; ?>
                <?php if ($user && ($user['role'] ?? '') === 'anggota' && (int)$buku['jumlah_tersedia'] > 0): ?><a href="view_pinjam.php?id=<?= (int)$buku['id_buku'] ?>" class="btn btn-pink"><i class="fa fa-handshake me-1"></i>Pinjam Buku</a><?php elseif (!$user): ?><a href="index.php#login" class="btn btn-pink"><i class="fa fa-sign-in-alt me-1"></i>Login untuk Pinjam</a><?php endif; ?>
            </div>
        </div></div>
    </div>
</div>
</section>
<script src="https://cdn.jsdelivr.net/npm/bootstrap@5.3.3/dist/js/bootstrap.bundle.min.js"></script>
</body>
</html>
