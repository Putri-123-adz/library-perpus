<?php
require_once __DIR__ . '/helpers.php';
$user = require_admin();

if (isset($_GET['clear']) && ($_GET['clear'] === '1')) {
    mysqli_query($conn, "DELETE FROM log_aktivitas");
    log_activity('Menghapus semua log aktivitas');
    redirect_with_message('log.php', 'success', 'Semua log aktivitas berhasil dihapus.');
}

$search = trim($_GET['q'] ?? '');
$filter_user = (int)($_GET['user'] ?? 0);
$page = max(1, (int)($_GET['page'] ?? 1));
$limit = 10;
$offset = ($page - 1) * $limit;
$where = "1=1";
$params = [];
$types = '';
if ($search !== '') { $where .= " AND (l.aktifitas LIKE ? OR l.ip_address LIKE ? OR p.nama LIKE ?)"; $like='%'.$search.'%'; $params[]=$like; $params[]=$like; $params[]=$like; $types.='sss'; }
if ($filter_user > 0) { $where .= " AND l.id_pengguna=?"; $params[]=$filter_user; $types.='i'; }

$countSql = "SELECT COUNT(*) AS total FROM log_aktivitas l LEFT JOIN pengguna p ON l.id_pengguna=p.id_pengguna WHERE $where";
$stmt = mysqli_prepare($conn, $countSql);
if ($types) mysqli_stmt_bind_param($stmt, $types, ...$params);
mysqli_stmt_execute($stmt);
$countRes = mysqli_stmt_get_result($stmt);
$totalRows = (int)(mysqli_fetch_assoc($countRes)['total'] ?? 0);
mysqli_stmt_close($stmt);
$totalPages = max(1, (int)ceil($totalRows / $limit));

$sql = "SELECT l.*, p.nama, p.role FROM log_aktivitas l LEFT JOIN pengguna p ON l.id_pengguna=p.id_pengguna WHERE $where ORDER BY l.created_at DESC LIMIT ? OFFSET ?";
$params2 = $params; $types2 = $types . 'ii'; $params2[] = $limit; $params2[] = $offset;
$stmt = mysqli_prepare($conn, $sql);
mysqli_stmt_bind_param($stmt, $types2, ...$params2);
mysqli_stmt_execute($stmt);
$data = mysqli_stmt_get_result($stmt);
$users = mysqli_query($conn, "SELECT id_pengguna, nama FROM pengguna ORDER BY nama ASC");

render_app_start('Log Aktivitas', 'Rekam jejak aktivitas seluruh pengguna sistem', 'log');
?>
<div class="row g-3 mb-4">
    <div class="col-md-4"><div class="stat-card stat-pink"><i class="fa fa-clock-rotate-left"></i><h3><?= $totalRows ?></h3><p>Total Log Terfilter</p></div></div>
    <div class="col-md-4"><div class="stat-card stat-blue"><i class="fa fa-users"></i><h3><?= count_rows('pengguna') ?></h3><p>Total Pengguna</p></div></div>
    <div class="col-md-4"><div class="stat-card stat-orange"><i class="fa fa-calendar-day"></i><h3><?= count_rows('log_aktivitas', 'DATE(created_at)=CURDATE()') ?></h3><p>Log Hari Ini</p></div></div>
</div>
<div class="app-card">
    <div class="card-header-soft">
        <h5 class="mb-0"><i class="fa fa-list me-2"></i>Daftar Log</h5>
        <form method="GET" class="d-flex gap-2 flex-wrap">
            <input class="form-control" name="q" value="<?= e($search) ?>" placeholder="Cari aktivitas/IP/user...">
            <select class="form-select" name="user" style="max-width:190px"><option value="0">Semua pengguna</option><?php while($u=mysqli_fetch_assoc($users)): ?><option value="<?= (int)$u['id_pengguna'] ?>" <?= $filter_user===(int)$u['id_pengguna']?'selected':'' ?>><?= e($u['nama']) ?></option><?php endwhile; ?></select>
            <button class="btn btn-pink"><i class="fa fa-search"></i></button>
            <a href="log.php" class="btn btn-outline-secondary"><i class="fa fa-rotate-left"></i></a>
            <a href="log.php?clear=1" class="btn btn-danger" onclick="return confirm('Hapus semua log aktivitas?')"><i class="fa fa-trash"></i></a>
        </form>
    </div>
    <div class="table-responsive">
        <table class="table table-hover">
            <thead><tr><th>ID</th><th>Pengguna</th><th>Aktivitas</th><th>IP Address</th><th>Waktu</th></tr></thead>
            <tbody>
            <?php if ($data && mysqli_num_rows($data) > 0): ?>
                <?php while($row=mysqli_fetch_assoc($data)): ?>
                    <tr>
                        <td><?= (int)$row['id_log'] ?></td>
                        <td><strong><?= e($row['nama'] ?? 'Pengguna dihapus') ?></strong><br><span class="badge badge-soft"><?= e($row['role'] ?? '-') ?></span></td>
                        <td><?= e($row['aktifitas']) ?></td>
                        <td><code><?= e($row['ip_address']) ?></code></td>
                        <td><?= e(date('d M Y H:i', strtotime($row['created_at']))) ?></td>
                    </tr>
                <?php endwhile; ?>
            <?php else: ?>
                <tr><td colspan="5"><div class="empty-state"><i class="fa fa-inbox"></i><p>Log aktivitas belum tersedia.</p></div></td></tr>
            <?php endif; ?>
            </tbody>
        </table>
    </div>
    <?php if ($totalPages > 1): ?>
    <nav class="mt-3"><ul class="pagination flex-wrap">
        <?php for($i=1;$i<=$totalPages;$i++): ?><li class="page-item <?= $i===$page?'active':'' ?>"><a class="page-link" href="?page=<?= $i ?>&q=<?= urlencode($search) ?>&user=<?= $filter_user ?>"><?= $i ?></a></li><?php endfor; ?>
    </ul></nav>
    <?php endif; ?>
</div>
<?php mysqli_stmt_close($stmt); render_app_end(); ?>
