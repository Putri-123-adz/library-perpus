<?php
require_once __DIR__ . '/helpers.php';

$keyword = trim($_GET['q'] ?? '');
if ($keyword !== '') {
    $like = '%' . $keyword . '%';
    $stmt = mysqli_prepare($conn, "SELECT * FROM buku WHERE judul LIKE ? OR pengarang LIKE ? OR kategori LIKE ? ORDER BY created_at DESC");
    mysqli_stmt_bind_param($stmt, 'sss', $like, $like, $like);
    mysqli_stmt_execute($stmt);
    $result = mysqli_stmt_get_result($stmt);
} else {
    $result = mysqli_query($conn, "SELECT * FROM buku ORDER BY created_at DESC");
}
?>
<!DOCTYPE html>
<html lang="id">
<head>
<meta charset="UTF-8">
<meta name="viewport" content="width=device-width, initial-scale=1">
<title>E-PERPUS Digital Library</title>
<link href="https://cdn.jsdelivr.net/npm/bootstrap@5.3.3/dist/css/bootstrap.min.css" rel="stylesheet">
<link href="https://cdnjs.cloudflare.com/ajax/libs/font-awesome/6.5.0/css/all.min.css" rel="stylesheet">
<link rel="stylesheet" href="assets/style.css">
</head>
<body>
<nav class="navbar navbar-expand-lg navbar-dark public-nav sticky-top">
    <div class="container">
        <a class="navbar-brand fw-bold" href="index.php">🎀 E-PERPUS</a>
        <button class="navbar-toggler" type="button" data-bs-toggle="collapse" data-bs-target="#nav"><span class="navbar-toggler-icon"></span></button>
        <div class="collapse navbar-collapse" id="nav">
            <ul class="navbar-nav ms-auto align-items-lg-center gap-lg-2">
                <li class="nav-item"><a class="nav-link" href="#katalog">Katalog</a></li>
                <?php if (!empty($_SESSION['user'])): ?>
                    <li class="nav-item"><a class="btn btn-light text-danger fw-bold" href="dashboard.php">Dashboard</a></li>
                <?php else: ?>
                    <li class="nav-item"><a class="btn btn-light text-danger fw-bold" href="#login">Login</a></li>
                <?php endif; ?>
            </ul>
        </div>
    </div>
</nav>
<section class="hero-section" id="login">
    <div class="container">
        <div class="row align-items-center g-5">
            <div class="col-lg-6 text-center text-lg-start">
                <h1 class="display-4 public-title">Akses buku lebih mudah, rapi, dan cepat.</h1>
                <p class="lead mt-3">Sistem perpustakaan digital untuk mengelola katalog, anggota, peminjaman, dan riwayat aktivitas dalam satu tempat.</p>
                <a href="#katalog" class="btn btn-light text-danger fw-bold px-4 py-2 mt-2">Lihat Katalog</a>
            </div>
            <div class="col-lg-5 ms-auto">
                <div class="card login-card">
                    <div class="card-body p-4 p-md-5">
                        <h3 class="fw-bold text-center mb-4" style="color:#d63384;">Login Akun</h3>
                        <form action="proses_login.php" method="POST" autocomplete="off">
                            <div class="mb-3">
                                <label class="form-label">Nama pengguna atau email</label>
                                <input type="text" class="form-control" name="username" required>
                            </div>
                            <div class="mb-3">
                                <label class="form-label">Password</label>
                                <input type="password" class="form-control" name="password" required>
                            </div>
                            <button type="submit" class="btn btn-pink w-100 py-2">Login Sekarang</button>
                            <a href="register.php" class="btn btn-outline-pink w-100 py-2 mt-2">Daftar Anggota Baru</a>
                            <p class="text-muted small text-center mt-3 mb-0">Contoh admin dari SQL: nama <b>admin</b>, password <b>admin</b>.</p>
                        </form>
                    </div>
                </div>
            </div>
        </div>
    </div>
</section>
<section class="py-5" id="katalog">
    <div class="container">
        <div class="d-flex justify-content-between align-items-center flex-wrap gap-3 mb-4">
            <h2 class="public-section-title mb-0">Katalog Buku</h2>
            <form class="d-flex gap-2" method="GET" action="index.php#katalog">
                <input class="form-control" name="q" value="<?= htmlspecialchars($keyword) ?>" placeholder="Cari judul/penulis/kategori">
                <button class="btn btn-pink" type="submit"><i class="fa fa-search"></i></button>
            </form>
        </div>
        <div class="row g-4">
            <?php if ($result && mysqli_num_rows($result) > 0): ?>
                <?php while($row = mysqli_fetch_assoc($result)): ?>
                    <?php $cover = !empty($row['cover_buku']) ? 'uploads/cover/' . $row['cover_buku'] : ''; ?>
                    <div class="col-12 col-sm-6 col-lg-3">
                        <div class="card book-card h-100">
                            <?php if ($cover && file_exists($cover)): ?>
                                <img src="<?= e($cover) ?>" class="card-img-top" alt="Cover <?= e($row['judul']) ?>">
                            <?php else: ?>
                                <div class="placeholder-cover"><i class="fa fa-book fa-4x"></i></div>
                            <?php endif; ?>
                            <div class="card-body">
                                <h6 class="book-title mb-1"><?= e($row['judul']) ?></h6>
                                <p class="text-muted small mb-2"><?= e($row['pengarang']) ?></p>
                                <div class="mb-3">
                                    <span class="badge badge-soft"><?= e($row['kategori']) ?></span>
                                    <?php if ((int)$row['jumlah_tersedia'] > 0): ?>
                                        <span class="badge text-bg-success">Tersedia <?= (int)$row['jumlah_tersedia'] ?></span>
                                    <?php else: ?>
                                        <span class="badge text-bg-danger">Kosong</span>
                                    <?php endif; ?>
                                </div>
                                <a href="detail_buku.php?id=<?= (int)$row['id_buku'] ?>" class="btn btn-outline-pink btn-sm mt-auto">Detail Buku</a>
                            </div>
                        </div>
                    </div>
                <?php endwhile; ?>
            <?php else: ?>
                <div class="col-12"><div class="empty-state app-card"><i class="fa fa-book-open"></i><h5>Belum ada buku</h5><p>Katalog akan tampil setelah admin menambahkan data buku.</p></div></div>
            <?php endif; ?>
        </div>
    </div>
</section>
<footer class="footer-pink py-4 mt-4"><div class="container text-center">&copy; 2026 E-PERPUS Digital Library</div></footer>
<script src="https://cdn.jsdelivr.net/npm/bootstrap@5.3.3/dist/js/bootstrap.bundle.min.js"></script>
</body>
</html>
