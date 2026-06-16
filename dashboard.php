<?php
require_once __DIR__ . '/helpers.php';
$user = require_login();
$role = $user['role'];

$totalAnggota = count_rows('pengguna', "role='anggota'");
$totalPengguna = count_rows('pengguna');
$totalBuku = count_rows('buku');
$totalDipinjam = count_rows('pinjam', "status='dipinjam'");
$totalTerlambat = count_rows('pinjam', "status='dipinjam' AND tanggal_kembali < CURDATE()");

$labels = [];
$values = [];
for ($i = 5; $i >= 0; $i--) {
    $monthStart = date('Y-m-01', strtotime("-$i month"));
    $monthEnd = date('Y-m-t', strtotime($monthStart));
    $labels[] = date('M Y', strtotime($monthStart));
    $stmt = mysqli_prepare($conn, "SELECT COUNT(*) AS total FROM pinjam WHERE tanggal_pinjam BETWEEN ? AND ?");
    mysqli_stmt_bind_param($stmt, 'ss', $monthStart, $monthEnd);
    mysqli_stmt_execute($stmt);
    $res = mysqli_stmt_get_result($stmt);
    $values[] = (int)(mysqli_fetch_assoc($res)['total'] ?? 0);
    mysqli_stmt_close($stmt);
}

if (is_admin_like($role)) {
    $latest = mysqli_query($conn, "SELECT l.*, p.nama FROM log_aktivitas l LEFT JOIN pengguna p ON l.id_pengguna=p.id_pengguna ORDER BY l.created_at DESC LIMIT 6");
} else {
    $id = (int)$user['id_pengguna'];
    $latest = mysqli_query($conn, "SELECT p.*, b.judul FROM pinjam p JOIN buku b ON p.id_buku=b.id_buku WHERE p.id_pengguna=$id ORDER BY p.tanggal_pinjam DESC LIMIT 5");
}

render_app_start('Dashboard', 'Ringkasan sistem perpustakaan digital', 'dashboard');
?>
<div class="row g-3 mb-4">
    <?php if (is_admin_like($role)): ?>
        <div class="col-md-3 col-sm-6"><div class="stat-card stat-pink"><i class="fa fa-users"></i><h3><?= $totalAnggota ?></h3><p>Total Anggota</p></div></div>
        <div class="col-md-3 col-sm-6"><div class="stat-card stat-purple"><i class="fa fa-user-gear"></i><h3><?= $totalPengguna ?></h3><p>Total Pengguna</p></div></div>
        <div class="col-md-3 col-sm-6"><div class="stat-card stat-blue"><i class="fa fa-book"></i><h3><?= $totalBuku ?></h3><p>Total Buku</p></div></div>
        <div class="col-md-3 col-sm-6"><div class="stat-card stat-orange"><i class="fa fa-handshake"></i><h3><?= $totalDipinjam ?></h3><p>Sedang Dipinjam</p></div></div>
    <?php else: ?>
        <div class="col-md-4"><div class="stat-card stat-blue"><i class="fa fa-book"></i><h3><?= $totalBuku ?></h3><p>Total Katalog Buku</p></div></div>
        <div class="col-md-4"><div class="stat-card stat-pink"><i class="fa fa-book-reader"></i><h3><?= count_rows('pinjam', 'id_pengguna='.(int)$user['id_pengguna']." AND status='dipinjam'") ?></h3><p>Buku Sedang Dipinjam</p></div></div>
        <div class="col-md-4"><div class="stat-card stat-orange"><i class="fa fa-triangle-exclamation"></i><h3><?= count_rows('pinjam', 'id_pengguna='.(int)$user['id_pengguna']." AND status='dipinjam' AND tanggal_kembali < CURDATE()") ?></h3><p>Perlu Dikembalikan</p></div></div>
    <?php endif; ?>
</div>

<?php if ($totalTerlambat > 0 && is_admin_like($role)): ?>
<div class="alert alert-warning app-alert"><i class="fa fa-bell me-2"></i>Ada <?= $totalTerlambat ?> peminjaman yang sudah melewati tanggal kembali.</div>
<?php endif; ?>

<div class="row g-4">
    <div class="col-lg-8">
        <div class="app-card h-100">
            <div class="card-header-soft"><h5 class="mb-0"><i class="fa fa-chart-column me-2"></i>Grafik Peminjaman 6 Bulan Terakhir</h5></div>
            <canvas id="loanChart" height="120"></canvas>
        </div>
    </div>
    <div class="col-lg-4">
        <div class="app-card h-100">
            <div class="card-header-soft">
                <h5 class="mb-0"><i class="fa fa-clock me-2"></i><?= is_admin_like($role) ? 'Aktivitas Terbaru' : 'Riwayat Peminjaman' ?></h5>
            </div>
            <?php if ($latest && mysqli_num_rows($latest) > 0): ?>
                <div class="list-group list-group-flush">
                    <?php while($row = mysqli_fetch_assoc($latest)): ?>
                        <?php if (is_admin_like($role)): ?>
                            <div class="list-group-item px-0 bg-transparent">
                                <strong><?= e($row['nama'] ?? 'Pengguna') ?></strong><br>
                                <small><?= e($row['aktifitas']) ?></small><br>
                                <span class="text-muted small"><?= e(date('d M Y H:i', strtotime($row['created_at']))) ?></span>
                            </div>
                        <?php else: ?>
                            <div class="list-group-item px-0 bg-transparent">
                                <strong><?= e($row['judul']) ?></strong><br>
                                <small>Pinjam: <?= e(date('d M Y', strtotime($row['tanggal_pinjam']))) ?> — Kembali: <?= e(date('d M Y', strtotime($row['tanggal_kembali']))) ?></small><br>
                                <?= status_badge($row['status']) ?>
                            </div>
                        <?php endif; ?>
                    <?php endwhile; ?>
                </div>
            <?php else: ?>
                <div class="empty-state"><i class="fa fa-inbox"></i><p>Belum ada data terbaru.</p></div>
            <?php endif; ?>
        </div>
    </div>
</div>
<?php
$labelsJson = json_encode($labels);
$valuesJson = json_encode($values);
$script = "<script src='https://cdn.jsdelivr.net/npm/chart.js'></script><script>new Chart(document.getElementById('loanChart'),{type:'bar',data:{labels:$labelsJson,datasets:[{label:'Jumlah Peminjaman',data:$valuesJson,borderWidth:1}]},options:{responsive:true,plugins:{legend:{display:false}},scales:{y:{beginAtZero:true,ticks:{precision:0}}}}});</script>";
render_app_end($script);
?>
