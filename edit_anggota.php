<?php
require_once __DIR__ . '/helpers.php';
$user = require_admin();

$id = (int)($_GET['id'] ?? 0);
if ($id <= 0) {
    redirect_with_message('anggota.php', 'danger', 'ID pengguna tidak valid.');
}

$stmt = mysqli_prepare($conn, "SELECT * FROM pengguna WHERE id_pengguna=? LIMIT 1");
mysqli_stmt_bind_param($stmt, 'i', $id);
mysqli_stmt_execute($stmt);
$res = mysqli_stmt_get_result($stmt);
$data = mysqli_fetch_assoc($res);
mysqli_stmt_close($stmt);
if (!$data) {
    redirect_with_message('anggota.php', 'danger', 'Data pengguna tidak ditemukan.');
}

if ($_SERVER['REQUEST_METHOD'] === 'POST') {
    $nama = trim($_POST['nama'] ?? '');
    $email = trim($_POST['email'] ?? '');
    $role = $_POST['role'] ?? 'anggota';
    $status = $_POST['status'] ?? 'aktif';
    $password = $_POST['password'] ?? '';
    if ($nama === '' || $email === '') {
        redirect_with_message('edit_anggota.php?id='.$id, 'danger', 'Nama dan email wajib diisi.');
    }
    if (!in_array($role, ['admin','anggota'], true)) $role = 'anggota';
    if (!in_array($status, ['aktif','nonaktif'], true)) $status = 'aktif';
    if ($password !== '') {
        $hash = password_hash($password, PASSWORD_DEFAULT);
        $stmt = mysqli_prepare($conn, "UPDATE pengguna SET nama=?, email=?, password=?, role=?, status=? WHERE id_pengguna=?");
        mysqli_stmt_bind_param($stmt, 'sssssi', $nama, $email, $hash, $role, $status, $id);
    } else {
        $stmt = mysqli_prepare($conn, "UPDATE pengguna SET nama=?, email=?, role=?, status=? WHERE id_pengguna=?");
        mysqli_stmt_bind_param($stmt, 'ssssi', $nama, $email, $role, $status, $id);
    }
    if (mysqli_stmt_execute($stmt)) {
        mysqli_stmt_close($stmt);
        log_activity('Mengedit data pengguna: ' . $nama);
        if ($id === (int)$user['id_pengguna']) refresh_session_user();
        redirect_with_message($role === 'anggota' ? 'anggota.php' : 'kelola_pengguna.php', 'success', 'Data pengguna berhasil diperbarui.');
    }
    $err = mysqli_error($conn);
    mysqli_stmt_close($stmt);
    redirect_with_message('edit_anggota.php?id='.$id, 'danger', 'Gagal menyimpan data: ' . $err);
}

render_app_start('Edit Pengguna', 'Perbarui data akun pengguna', $data['role']==='anggota' ? 'anggota' : 'pengguna');
?>
<div class="app-card" style="max-width:760px;">
    <div class="card-header-soft">
        <h5 class="mb-0"><i class="fa fa-user-edit me-2"></i>Edit Data</h5>
        <a href="<?= $data['role']==='anggota' ? 'anggota.php' : 'kelola_pengguna.php' ?>" class="btn btn-outline-pink"><i class="fa fa-arrow-left me-1"></i>Kembali</a>
    </div>
    <form method="POST">
        <div class="row g-3">
            <div class="col-md-6"><label class="form-label">Nama</label><input class="form-control" name="nama" value="<?= e($data['nama']) ?>" required></div>
            <div class="col-md-6"><label class="form-label">Email</label><input type="email" class="form-control" name="email" value="<?= e($data['email']) ?>" required></div>
            <div class="col-md-6"><label class="form-label">Role</label><select class="form-select" name="role"><option value="anggota" <?= $data['role']==='anggota'?'selected':'' ?>>Anggota</option><option value="admin" <?= $data['role']==='admin'?'selected':'' ?>>Admin</option></select></div>
            <div class="col-md-6"><label class="form-label">Status</label><select class="form-select" name="status"><option value="aktif" <?= $data['status']==='aktif'?'selected':'' ?>>Aktif</option><option value="nonaktif" <?= $data['status']==='nonaktif'?'selected':'' ?>>Nonaktif</option></select></div>
            <div class="col-12"><label class="form-label">Password Baru <span class="text-muted fw-normal">(kosongkan jika tidak diganti)</span></label><input type="password" class="form-control" name="password"></div>
        </div>
        <div class="mt-4"><button class="btn btn-pink"><i class="fa fa-save me-2"></i>Simpan Perubahan</button></div>
    </form>
</div>
<?php render_app_end(); ?>
