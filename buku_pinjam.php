<?php
require_once __DIR__ . '/helpers.php';
$user = require_login();
if ($user['role'] !== 'anggota') { header('Location: pinjam.php'); exit; }
$id = (int)$user['id_pengguna'];
$stmt = mysqli_prepare($conn, "SELECT p.*, b.judul, b.pengarang, b.cover_buku, b.file_pdf FROM pinjam p JOIN buku b ON p.id_buku=b.id_buku WHERE p.id_pengguna=? ORDER BY p.tanggal_pinjam DESC");
mysqli_stmt_bind_param($stmt, 'i', $id);
mysqli_stmt_execute($stmt);
$data = mysqli_stmt_get_result($stmt);
render_app_start('Buku Dipinjam', 'Daftar buku yang pernah dan sedang Anda pinjam', 'dipinjam');
?>
<div class="app-card">
    <div class="card-header-soft"><h5 class="mb-0"><i class="fa fa-book-reader me-2"></i>Riwayat Peminjaman Saya</h5><a href="daftar_buku.php" class="btn btn-pink"><i class="fa fa-search me-1"></i>Cari Buku</a></div>
    <div class="table-responsive">
        <table class="table table-hover">
            <thead><tr><th>Cover</th><th>Buku</th><th>Pinjam</th><th>Kembali</th><th>Status</th><th class="text-center">Aksi</th></tr></thead>
            <tbody>
            <?php if ($data && mysqli_num_rows($data) > 0): ?>
                <?php while($row = mysqli_fetch_assoc($data)): ?>
                    <?php $late = is_late($row['tanggal_kembali'], $row['status']); $cover=cover_path($row['cover_buku']); ?>
                    <tr>
                        <td><?php if($cover && file_exists($cover)): ?><img src="<?= e($cover) ?>" class="cover-thumb"><?php else: ?><div class="cover-thumb"><i class="fa fa-book"></i></div><?php endif; ?></td>
                        <td><strong><?= e($row['judul']) ?></strong><br><span class="text-muted small"><?= e($row['pengarang']) ?></span></td>
                        <td><?= e(date('d M Y', strtotime($row['tanggal_pinjam']))) ?></td>
                        <td class="<?= $late ? 'text-danger fw-bold' : '' ?>"><?= e(date('d M Y', strtotime($row['tanggal_kembali']))) ?></td>
                        <td><?= $late ? '<span class="badge status-late">Terlambat</span>' : status_badge($row['status']) ?></td>
                        <td class="text-center actions">
                            <?php if (!empty($row['file_pdf']) && file_exists(pdf_path($row['file_pdf']))): ?><a target="_blank" href="<?= e(pdf_path($row['file_pdf'])) ?>" class="btn btn-sm btn-danger"><i class="fa fa-file-pdf"></i></a><?php endif; ?>
                            <?php if ($row['status'] === 'dipinjam'): ?><a href="proses_kembali.php?id_pinjam=<?= (int)$row['id_pinjam'] ?>&id_buku=<?= (int)$row['id_buku'] ?>" class="btn btn-sm btn-success" onclick="return confirm('Kembalikan buku ini?')"><i class="fa fa-undo"></i></a><?php endif; ?>
                        </td>
                    </tr>
                <?php endwhile; ?>
            <?php else: ?>
                <tr><td colspan="6"><div class="empty-state"><i class="fa fa-book-open"></i><p>Anda belum meminjam buku.</p></div></td></tr>
            <?php endif; ?>
            </tbody>
        </table>
    </div>
</div>
<?php mysqli_stmt_close($stmt); render_app_end(); ?>
