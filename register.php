<?php
if (session_status() === PHP_SESSION_NONE) session_start();
?>
<!DOCTYPE html>
<html lang="id">
<head>
<meta charset="UTF-8">
<meta name="viewport" content="width=device-width, initial-scale=1">
<title>Daftar Anggota | E-PERPUS</title>
<link href="https://cdn.jsdelivr.net/npm/bootstrap@5.3.3/dist/css/bootstrap.min.css" rel="stylesheet">
<link rel="stylesheet" href="assets/style.css">
</head>
<body class="d-flex align-items-center justify-content-center" style="min-height:100vh;">
<div class="container" style="max-width:480px;">
    <div class="card login-card">
        <div class="card-body p-4 p-md-5">
            <h3 class="fw-bold text-center mb-4" style="color:#d63384;">Daftar Anggota</h3>
            <?php if (!empty($_SESSION['flash'])) { require_once __DIR__ . '/helpers.php'; flash_message(); } ?>
            <form action="proses_register.php" method="POST" autocomplete="off">
                <div class="mb-3">
                    <label class="form-label">Nama Lengkap / Username</label>
                    <input type="text" name="nama" class="form-control" required>
                </div>
                <div class="mb-3">
                    <label class="form-label">Email</label>
                    <input type="email" name="email" class="form-control" required>
                </div>
                <div class="mb-3">
                    <label class="form-label">Password</label>
                    <input type="password" name="password" class="form-control" minlength="4" required>
                </div>
                <button class="btn btn-pink w-100 py-2" type="submit">Daftar</button>
                <a href="index.php#login" class="btn btn-outline-pink w-100 py-2 mt-2">Kembali ke Login</a>
            </form>
        </div>
    </div>
</div>
<script src="https://cdn.jsdelivr.net/npm/bootstrap@5.3.3/dist/js/bootstrap.bundle.min.js"></script>
</body>
</html>
