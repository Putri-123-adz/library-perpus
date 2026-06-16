<?php
require_once __DIR__ . '/helpers.php';
$user = require_admin();

$search = trim($_GET['q'] ?? '');
if ($search !== '') {
    $like = '%' . $search . '%';
    $stmt = mysqli_prepare($conn, "SELECT * FROM pengguna WHERE role='anggota' AND (nama LIKE ? OR email LIKE ?) ORDER BY id_pengguna DESC");
    mysqli_stmt_bind_param($stmt, 'ss', $like, $like);
    mysqli_stmt_execute($stmt);
    $data = mysqli_stmt_get_result($stmt);
} else {
    $data = mysqli_query($conn, "SELECT * FROM pengguna WHERE role='anggota' ORDER BY id_pengguna DESC");
}

render_app_start('Data Anggota', 'Kelola data anggota perpustakaan', 'anggota');
?>
<div class="app-card">
    <div class="card-header-soft">
        <h5 class="mb-0"><i class="fa fa-users me-2"></i>Daftar Anggota</h5>
        <form class="d-flex gap-2" method="GET">
            <input type="text" class="form-control" name="q" value="<?= e($search) ?>" placeholder="Cari anggota...">
            <button class="btn btn-pink" type="submit"><i class="fa fa-search"></i></button>
        </form>
    </div>
    <div class="table-responsive">
        <table class="table table-hover align-middle">
            <thead><tr><th>ID</th><th>Nama</th><th>Email</th><th>Status</th><th>Dibuat</th><th class="text-center">Aksi</th></tr></thead>
            <tbody>
            <?php if ($data && mysqli_num_rows($data) > 0): ?>
                <?php while($row = mysqli_fetch_assoc($data)): ?>
                    <tr>
                        <td><?= (int)$row['id_pengguna'] ?></td>
                        <td><strong><?= e($row['nama']) ?></strong></td>
                        <td><?= e($row['email']) ?></td>
                        <td><span class="badge <?= $row['status']==='aktif'?'text-bg-success':'text-bg-secondary' ?>"><?= e($row['status']) ?></span></td>
                        <td><?= e(date('d M Y H:i', strtotime($row['created_at']))) ?></td>
                        <td class="text-center actions">
                            <a href="edit_anggota.php?id=<?= (int)$row['id_pengguna'] ?>" class="btn btn-sm btn-warning"><i class="fa fa-edit"></i></a>
                            <a href="hapus_anggota.php?id=<?= (int)$row['id_pengguna'] ?>" class="btn btn-sm btn-danger" onclick="return confirm('Hapus anggota ini?')"><i class="fa fa-trash"></i></a>
                        </td>
                    </tr>
                <?php endwhile; ?>
            <?php else: ?>
                <tr><td colspan="6"><div class="empty-state"><i class="fa fa-user-slash"></i><p>Data anggota belum tersedia.</p></div></td></tr>
            <?php endif; ?>
            </tbody>
        </table>
    </div>
</div>
<?php render_app_end(); ?>
