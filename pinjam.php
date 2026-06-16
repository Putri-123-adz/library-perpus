<?php
require_once __DIR__ . '/helpers.php';
$user = require_login();
$role = $user['role'];
$search = trim($_GET['q'] ?? '');
$status = $_GET['status'] ?? '';

if (is_admin_like($role)) {
    $where = "1=1";
    if ($status === 'dipinjam' || $status === 'dikembalikan') $where .= " AND p.status='" . mysqli_real_escape_string($conn, $status) . "'";
    if ($search !== '') {
        $like = '%' . $search . '%';
        $stmt = mysqli_prepare($conn, "SELECT p.*, u.nama, u.email, b.judul, b.pengarang FROM pinjam p JOIN pengguna u ON p.id_pengguna=u.id_pengguna JOIN buku b ON p.id_buku=b.id_buku WHERE $where AND (u.nama LIKE ? OR b.judul LIKE ?) ORDER BY p.id_pinjam DESC");
        mysqli_stmt_bind_param($stmt, 'ss', $like, $like);
        mysqli_stmt_execute($stmt);
        $data = mysqli_stmt_get_result($stmt);
    } else {
        $data = mysqli_query($conn, "SELECT p.*, u.nama, u.email, b.judul, b.pengarang FROM pinjam p JOIN pengguna u ON p.id_pengguna=u.id_pengguna JOIN buku b ON p.id_buku=b.id_buku WHERE $where ORDER BY p.id_pinjam DESC");
    }
} else {
    $id = (int)$user['id_pengguna'];
    $data = mysqli_query($conn, "SELECT p.*, u.nama, u.email, b.judul, b.pengarang FROM pinjam p JOIN pengguna u ON p.id_pengguna=u.id_pengguna JOIN buku b ON p.id_buku=b.id_buku WHERE p.id_pengguna=$id ORDER BY p.id_pinjam DESC");
}

render_app_start(is_admin_like($role) ? 'Data Peminjaman' : 'Peminjaman Saya', 'Pantau status peminjaman dan pengembalian buku', 'pinjam');
?>
<div class="app-card">
    <div class="card-header-soft">
        <h5 class="mb-0"><i class="fa fa-handshake me-2"></i>Daftar Peminjaman</h5>
        <?php if (is_admin_like($role)): ?>
        <div class="d-flex gap-2 flex-wrap">
            <form method="GET" class="d-flex gap-2 flex-wrap">
                <input class="form-control" name="q" value="<?= e($search) ?>" placeholder="Cari anggota/buku...">
                <select class="form-select" name="status" style="max-width:170px"><option value="">Semua Status</option><option value="dipinjam" <?= $status==='dipinjam'?'selected':'' ?>>Dipinjam</option><option value="dikembalikan" <?= $status==='dikembalikan'?'selected':'' ?>>Dikembalikan</option></select>
                <button class="btn btn-pink"><i class="fa fa-search"></i></button>
            </form>
            <a href="tambah_peminjaman.php" class="btn btn-pink"><i class="fa fa-plus me-1"></i>Tambah Pinjam</a>
        </div>
        <?php endif; ?>
    </div>
    <div class="table-responsive">
        <table class="table table-hover">
            <thead><tr><th>ID</th><th>Anggota</th><th>Buku</th><th>Tanggal Pinjam</th><th>Tanggal Kembali</th><th>Status</th><th class="text-center">Aksi</th></tr></thead>
            <tbody>
            <?php if ($data && mysqli_num_rows($data) > 0): ?>
                <?php while($row = mysqli_fetch_assoc($data)): ?>
                    <?php $late = is_late($row['tanggal_kembali'], $row['status']); ?>
                    <tr>
                        <td><?= (int)$row['id_pinjam'] ?></td>
                        <td><strong><?= e($row['nama']) ?></strong><br><span class="text-muted small"><?= e($row['email']) ?></span></td>
                        <td><strong><?= e($row['judul']) ?></strong><br><span class="text-muted small"><?= e($row['pengarang']) ?></span></td>
                        <td><?= e(date('d M Y', strtotime($row['tanggal_pinjam']))) ?></td>
                        <td class="<?= $late ? 'text-danger fw-bold' : '' ?>"><?= e(date('d M Y', strtotime($row['tanggal_kembali']))) ?></td>
                        <td><?= $late ? '<span class="badge status-late">Terlambat</span>' : status_badge($row['status']) ?></td>
                        <td class="text-center actions">
                            <?php if ($row['status'] === 'dipinjam'): ?><a href="proses_kembali.php?id_pinjam=<?= (int)$row['id_pinjam'] ?>&id_buku=<?= (int)$row['id_buku'] ?>" class="btn btn-sm btn-success" onclick="return confirm('Tandai buku sudah dikembalikan?')"><i class="fa fa-undo"></i></a><?php else: ?><span class="text-muted small">Selesai</span><?php endif; ?>
                        </td>
                    </tr>
                <?php endwhile; ?>
            <?php else: ?>
                <tr><td colspan="7"><div class="empty-state"><i class="fa fa-inbox"></i><p>Belum ada data peminjaman.</p></div></td></tr>
            <?php endif; ?>
            </tbody>
        </table>
    </div>
</div>
<?php render_app_end(); ?>
