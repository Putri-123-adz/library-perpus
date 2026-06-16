<?php
if (session_status() === PHP_SESSION_NONE) {
    session_start();
}

require_once __DIR__ . '/koneksi.php';

function e($value) {
    return htmlspecialchars((string)($value ?? ''), ENT_QUOTES, 'UTF-8');
}

function current_user() {
    return $_SESSION['user'] ?? null;
}

function require_login() {
    if (empty($_SESSION['user'])) {
        header('Location: index.php#login');
        exit;
    }
    return $_SESSION['user'];
}

function is_admin_like($role = null) {
    $role = $role ?? (current_user()['role'] ?? '');
    return in_array($role, ['admin', 'pustakawan'], true);
}

function require_admin() {
    $user = require_login();
    if (!is_admin_like($user['role'] ?? '')) {
        header('Location: dashboard.php');
        exit;
    }
    return $user;
}

function refresh_session_user() {
    global $conn;
    if (empty($_SESSION['user']['id_pengguna'])) {
        return;
    }
    $id = (int)$_SESSION['user']['id_pengguna'];
    $stmt = mysqli_prepare($conn, "SELECT id_pengguna, nama, email, role, status FROM pengguna WHERE id_pengguna=? LIMIT 1");
    mysqli_stmt_bind_param($stmt, 'i', $id);
    mysqli_stmt_execute($stmt);
    $res = mysqli_stmt_get_result($stmt);
    if ($row = mysqli_fetch_assoc($res)) {
        $_SESSION['user'] = $row;
    }
    mysqli_stmt_close($stmt);
}

function redirect_with_message($url, $type, $message) {
    $_SESSION['flash'] = ['type' => $type, 'message' => $message];
    header('Location: ' . $url);
    exit;
}

function flash_message() {
    if (empty($_SESSION['flash'])) {
        return;
    }
    $flash = $_SESSION['flash'];
    unset($_SESSION['flash']);
    $type = $flash['type'] === 'success' ? 'success' : ($flash['type'] === 'warning' ? 'warning' : 'danger');
    echo '<div class="alert alert-' . $type . ' alert-dismissible fade show app-alert" role="alert">' . e($flash['message']) . '<button type="button" class="btn-close" data-bs-dismiss="alert"></button></div>';
}

function log_activity($activity, $user_id = null) {
    global $conn;
    $user_id = $user_id ?? (int)(current_user()['id_pengguna'] ?? 0);
    if ($user_id <= 0) {
        return;
    }
    $ip = $_SERVER['REMOTE_ADDR'] ?? '-';
    $stmt = @mysqli_prepare($conn, "INSERT INTO log_aktivitas (id_pengguna, aktifitas, ip_address, created_at) VALUES (?, ?, ?, NOW())");
    if (!$stmt) {
        return;
    }
    mysqli_stmt_bind_param($stmt, 'iss', $user_id, $activity, $ip);
    @mysqli_stmt_execute($stmt);
    mysqli_stmt_close($stmt);
}

function count_rows($table, $where = '1=1') {
    global $conn;
    $table = preg_replace('/[^a-zA-Z0-9_]/', '', $table);
    $res = mysqli_query($conn, "SELECT COUNT(*) AS total FROM `$table` WHERE $where");
    if (!$res) {
        return 0;
    }
    $row = mysqli_fetch_assoc($res);
    return (int)($row['total'] ?? 0);
}

function render_header($title = 'E-PERPUS') {
    echo '<!DOCTYPE html><html lang="id"><head>';
    echo '<meta charset="UTF-8">';
    echo '<meta name="viewport" content="width=device-width, initial-scale=1">';
    echo '<title>' . e($title) . ' | E-PERPUS</title>';
    echo '<link href="https://cdn.jsdelivr.net/npm/bootstrap@5.3.3/dist/css/bootstrap.min.css" rel="stylesheet">';
    echo '<link href="https://cdnjs.cloudflare.com/ajax/libs/font-awesome/6.5.0/css/all.min.css" rel="stylesheet">';
    echo '<link rel="stylesheet" href="assets/style.css">';
    echo '</head><body>';
}

function render_footer($extra_script = '') {
    echo '<script src="https://cdn.jsdelivr.net/npm/bootstrap@5.3.3/dist/js/bootstrap.bundle.min.js"></script>';
    echo '<script src="assets/app.js"></script>';
    if ($extra_script) {
        echo $extra_script;
    }
    echo '</body></html>';
}

function sidebar_item($href, $icon, $label, $key, $active) {
    $class = $active === $key ? 'active' : '';
    echo '<a href="' . e($href) . '" class="' . $class . '"><i class="' . e($icon) . '"></i><span>' . e($label) . '</span></a>';
}

function render_sidebar($active = 'dashboard') {
    $user = current_user();
    $role = $user['role'] ?? '';
    echo '<aside class="sidebar" id="sidebar">';
    echo '<div class="brand"><span class="brand-mark">🎀</span><div><strong>E-PERPUS</strong><small>Digital Library</small></div></div>';
    echo '<div class="sidebar-user"><i class="fa fa-user-circle"></i><div><strong>' . e($user['nama'] ?? 'User') . '</strong><small>' . e(ucfirst($role)) . '</small></div></div>';
    echo '<nav class="sidebar-nav">';
    sidebar_item('dashboard.php', 'fa fa-home', 'Dashboard', 'dashboard', $active);
    if (is_admin_like($role)) {
        sidebar_item('anggota.php', 'fa fa-users', 'Anggota', 'anggota', $active);
        sidebar_item('buku.php', 'fa fa-book', 'Buku', 'buku', $active);
        sidebar_item('pinjam.php', 'fa fa-handshake', 'Peminjaman', 'pinjam', $active);
        sidebar_item('log.php', 'fa fa-clock-rotate-left', 'Log Aktivitas', 'log', $active);
        sidebar_item('kelola_pengguna.php', 'fa fa-user-gear', 'Kelola Pengguna', 'pengguna', $active);
    } else {
        sidebar_item('daftar_buku.php', 'fa fa-search', 'Katalog Buku', 'katalog', $active);
        sidebar_item('buku_pinjam.php', 'fa fa-book-reader', 'Buku Dipinjam', 'dipinjam', $active);
        sidebar_item('kelola_pengguna.php', 'fa fa-user-gear', 'Kelola Profil', 'profil', $active);
    }
    echo '</nav>';
    echo '<div class="sidebar-footer"><a href="logout.php" class="logout-link"><i class="fa fa-sign-out-alt"></i><span>Logout</span></a></div>';
    echo '</aside>';
    echo '<div class="sidebar-backdrop" onclick="toggleSidebar()"></div>';
}

function render_app_start($title, $subtitle = '', $active = 'dashboard') {
    render_header($title);
    echo '<div class="app-shell">';
    render_sidebar($active);
    echo '<main class="main-content">';
    echo '<div class="topbar">';
    echo '<button class="btn btn-pink-icon d-lg-none" onclick="toggleSidebar()"><i class="fa fa-bars"></i></button>';
    echo '<div><h1>' . e($title) . '</h1>';
    if ($subtitle !== '') {
        echo '<p>' . e($subtitle) . '</p>';
    }
    echo '</div>';
    echo '<button class="btn btn-light mode-toggle" onclick="toggleDarkMode()" title="Mode gelap/terang"><i class="fa fa-moon"></i></button>';
    echo '</div>';
    flash_message();
}

function render_app_end($extra_script = '') {
    echo '</main></div>';
    render_footer($extra_script);
}

function cover_path($filename) {
    if (!$filename) {
        return '';
    }
    return 'uploads/cover/' . $filename;
}

function pdf_path($filename) {
    if (!$filename) {
        return '';
    }
    return 'uploads/pdf/' . $filename;
}

function status_badge($status) {
    $status = strtolower((string)$status);
    if ($status === 'dikembalikan') {
        return '<span class="badge rounded-pill text-bg-success">Dikembalikan</span>';
    }
    return '<span class="badge rounded-pill badge-pink">Dipinjam</span>';
}

function is_late($tanggal_kembali, $status) {
    return $status !== 'dikembalikan' && $tanggal_kembali < date('Y-m-d');
}

function upload_file($field, $target_dir, $allowed_ext, $old_file = '') {
    if (empty($_FILES[$field]['name'])) {
        return $old_file;
    }
    if (!is_dir($target_dir)) {
        mkdir($target_dir, 0777, true);
    }
    $original = $_FILES[$field]['name'];
    $tmp = $_FILES[$field]['tmp_name'];
    $error = $_FILES[$field]['error'];
    if ($error !== UPLOAD_ERR_OK) {
        throw new Exception('Upload file gagal untuk ' . $field);
    }
    $ext = strtolower(pathinfo($original, PATHINFO_EXTENSION));
    if (!in_array($ext, $allowed_ext, true)) {
        throw new Exception('Format file tidak diperbolehkan: ' . $original);
    }
    $safe_base = preg_replace('/[^a-zA-Z0-9_-]/', '_', pathinfo($original, PATHINFO_FILENAME));
    $filename = time() . '_' . bin2hex(random_bytes(3)) . '_' . $safe_base . '.' . $ext;
    $destination = rtrim($target_dir, '/') . '/' . $filename;
    if (!move_uploaded_file($tmp, $destination)) {
        throw new Exception('File gagal disimpan. Pastikan folder uploads bisa ditulis.');
    }
    return $filename;
}
?>
