<?php
require_once __DIR__ . '/helpers.php';
$user = require_login();
$role = $user['role'];

if ($_SERVER['REQUEST_METHOD'] === 'POST') {
    if (is_admin_like($role) && isset($_POST['add_user'])) {
        $nama = trim($_POST['nama'] ?? '');
        $email = trim($_POST['email'] ?? '');
        $password = $_POST['password'] ?? '';
        $newRole = $_POST['role'] ?? 'anggota';
        $status = $_POST['status'] ?? 'aktif';
        if ($nama === '' || $email === '' || $password === '') {
            redirect_with_message('kelola_pengguna.php', 'danger', 'Nama, email, dan password wajib diisi.');
        }
        if (!filter_var($email, FILTER_VALIDATE_EMAIL)) {
            redirect_with_message('kelola_pengguna.php', 'danger', 'Format email tidak valid.');
        }
        if (!in_array($newRole, ['admin','anggota'], true)) $newRole = 'anggota';
        if (!in_array($status, ['aktif','nonaktif'], true)) $status = 'aktif';
        $hash = password_hash($password, PASSWORD_DEFAULT);
        $stmt = mysqli_prepare($conn, "INSERT INTO pengguna (nama,email,password,role,status,created_at) VALUES (?,?,?,?,?,NOW())");
        mysqli_stmt_bind_param($stmt, 'sssss', $nama, $email, $hash, $newRole, $status);
        if (@mysqli_stmt_execute($stmt)) {
            log_activity('Menambah pengguna baru: ' . $nama);
            mysqli_stmt_close($stmt);
            redirect_with_message('kelola_pengguna.php', 'success', 'Pengguna berhasil ditambahkan.');
        }
        $err = mysqli_error($conn);
        mysqli_stmt_close($stmt);
        redirect_with_message('kelola_pengguna.php', 'danger', 'Gagal menambah pengguna: ' . $err);
    }

    if (!is_admin_like($role) && isset($_POST['update_profile'])) {
        $id = (int)$user['id_pengguna'];
        $nama = trim($_POST['nama'] ?? '');
        $email = trim($_POST['email'] ?? '');
        $password = $_POST['password'] ?? '';
        if ($nama === '' || $email === '') {
            redirect_with_message('kelola_pengguna.php', 'danger', 'Nama dan email wajib diisi.');
        }
        if ($password !== '') {
            $hash = password_hash($password, PASSWORD_DEFAULT);
            $stmt = mysqli_prepare($conn, "UPDATE pengguna SET nama=?, email=?, password=?, created_at=created_at WHERE id_pengguna=?");
            mysqli_stmt_bind_param($stmt, 'sssi', $nama, $email, $hash, $id);
        } else {
            $stmt = mysqli_prepare($conn, "UPDATE pengguna SET nama=?, email=?, created_at=created_at WHERE id_pengguna=?");
            mysqli_stmt_bind_param($stmt, 'ssi', $nama, $email, $id);
        }
        if (mysqli_stmt_execute($stmt)) {
            mysqli_stmt_close($stmt);
            refresh_session_user();
            log_activity('Memperbarui profil');
            redirect_with_message('kelola_pengguna.php', 'success', 'Profil berhasil diperbarui.');
        }
        $err = mysqli_error($conn);
        mysqli_stmt_close($stmt);
        redirect_with_message('kelola_pengguna.php', 'danger', 'Gagal memperbarui profil: ' . $err);
    }
}

if (is_admin_like($role) && isset($_GET['toggle'])) {
    $id = (int)$_GET['toggle'];
    if ($id === (int)$user['id_pengguna']) {
        redirect_with_message('kelola_pengguna.php', 'warning', 'Status akun sendiri tidak bisa diubah dari halaman ini.');
    }
    $stmt = mysqli_prepare($conn, "UPDATE pengguna SET status=IF(status='aktif','nonaktif','aktif') WHERE id_pengguna=?");
    mysqli_stmt_bind_param($stmt, 'i', $id);
    mysqli_stmt_execute($stmt);
    mysqli_stmt_close($stmt);
    log_activity('Mengubah status pengguna ID ' . $id);
    redirect_with_message('kelola_pengguna.php', 'success', 'Status pengguna berhasil diperbarui.');
}

if (is_admin_like($role) && isset($_GET['delete'])) {
    $id = (int)$_GET['delete'];
    if ($id === (int)$user['id_pengguna']) {
        redirect_with_message('kelola_pengguna.php', 'warning', 'Akun sendiri tidak bisa dihapus.');
    }
    $stmt = mysqli_prepare($conn, "DELETE FROM pengguna WHERE id_pengguna=?");
    mysqli_stmt_bind_param($stmt, 'i', $id);
    mysqli_stmt_execute($stmt);
    mysqli_stmt_close($stmt);
    log_activity('Menghapus pengguna ID ' . $id);
    redirect_with_message('kelola_pengguna.php', 'success', 'Pengguna berhasil dihapus.');
}

refresh_session_user();
$user = current_user();
$active = is_admin_like($role) ? 'pengguna' : 'profil';
$title = is_admin_like($role) ? 'Kelola Pengguna' : 'Kelola Profil';
$subtitle = is_admin_like($role) ? 'Atur akun, status, dan role pengguna' : 'Perbarui data profil akun Anda';
render_app_start($title, $subtitle, $active);
?>
<?php if (is_admin_like($role)): ?>
<div class="row g-4">
    <div class="col-lg-4">
        <div class="app-card">
            <div class="card-header-soft"><h5 class="mb-0"><i class="fa fa-user-plus me-2"></i>Tambah Pengguna</h5></div>
            <form method="POST">
                <input type="hidden" name="add_user" value="1">
                <div class="mb-3"><label class="form-label">Nama</label><input class="form-control" name="nama" required></div>
                <div class="mb-3"><label class="form-label">Email</label><input type="email" class="form-control" name="email" required></div>
                <div class="mb-3"><label class="form-label">Password</label><input type="password" class="form-control" name="password" required></div>
                <div class="mb-3"><label class="form-label">Role</label><select class="form-select" name="role"><option value="anggota">Anggota</option><option value="admin">Admin</option></select></div>
                <div class="mb-3"><label class="form-label">Status</label><select class="form-select" name="status"><option value="aktif">Aktif</option><option value="nonaktif">Nonaktif</option></select></div>
                <button class="btn btn-pink w-100">Simpan Pengguna</button>
            </form>
        </div>
    </div>
    <div class="col-lg-8">
        <div class="app-card">
            <div class="card-header-soft"><h5 class="mb-0"><i class="fa fa-users-gear me-2"></i>Daftar Pengguna</h5></div>
            <div class="table-responsive">
                <table class="table table-hover">
                    <thead><tr><th>ID</th><th>Nama</th><th>Email</th><th>Role</th><th>Status</th><th class="text-center">Aksi</th></tr></thead>
                    <tbody>
                    <?php $users = mysqli_query($conn, "SELECT * FROM pengguna ORDER BY id_pengguna DESC"); ?>
                    <?php while($r = mysqli_fetch_assoc($users)): ?>
                        <tr>
                            <td><?= (int)$r['id_pengguna'] ?></td>
                            <td><strong><?= e($r['nama']) ?></strong></td>
                            <td><?= e($r['email']) ?></td>
                            <td><span class="badge badge-soft"><?= e($r['role']) ?></span></td>
                            <td><span class="badge <?= $r['status']==='aktif'?'text-bg-success':'text-bg-secondary' ?>"><?= e($r['status']) ?></span></td>
                            <td class="text-center actions">
                                <a class="btn btn-sm btn-warning" href="edit_anggota.php?id=<?= (int)$r['id_pengguna'] ?>"><i class="fa fa-edit"></i></a>
                                <?php if ((int)$r['id_pengguna'] !== (int)$user['id_pengguna']): ?>
                                    <a class="btn btn-sm btn-outline-secondary" href="kelola_pengguna.php?toggle=<?= (int)$r['id_pengguna'] ?>" onclick="return confirm('Ubah status pengguna ini?')"><i class="fa fa-power-off"></i></a>
                                    <a class="btn btn-sm btn-danger" href="kelola_pengguna.php?delete=<?= (int)$r['id_pengguna'] ?>" onclick="return confirm('Hapus pengguna ini?')"><i class="fa fa-trash"></i></a>
                                <?php endif; ?>
                            </td>
                        </tr>
                    <?php endwhile; ?>
                    </tbody>
                </table>
            </div>
        </div>
    </div>
</div>
<?php else: ?>
<div class="app-card" style="max-width:720px;">
    <div class="card-header-soft"><h5 class="mb-0"><i class="fa fa-user-edit me-2"></i>Profil Saya</h5></div>
    <form method="POST">
        <input type="hidden" name="update_profile" value="1">
        <div class="mb-3"><label class="form-label">Nama</label><input class="form-control" name="nama" value="<?= e($user['nama']) ?>" required></div>
        <div class="mb-3"><label class="form-label">Email</label><input type="email" class="form-control" name="email" value="<?= e($user['email'] ?? '') ?>" required></div>
        <div class="mb-3"><label class="form-label">Password Baru <span class="text-muted fw-normal">(kosongkan jika tidak ingin mengganti)</span></label><input type="password" class="form-control" name="password"></div>
        <button class="btn btn-pink" type="submit"><i class="fa fa-save me-2"></i>Simpan Profil</button>
    </form>
</div>
<?php endif; ?>
<?php render_app_end(); ?>
