<?php
require_once __DIR__ . '/helpers.php';

$nama = trim($_POST['nama'] ?? '');
$email = trim($_POST['email'] ?? '');
$password = $_POST['password'] ?? '';

if ($nama === '' || $email === '' || $password === '') {
    redirect_with_message('register.php', 'danger', 'Semua field wajib diisi.');
}

if (!filter_var($email, FILTER_VALIDATE_EMAIL)) {
    redirect_with_message('register.php', 'danger', 'Format email tidak valid.');
}

$stmt = mysqli_prepare($conn, "SELECT id_pengguna FROM pengguna WHERE nama=? OR email=? LIMIT 1");
mysqli_stmt_bind_param($stmt, 'ss', $nama, $email);
mysqli_stmt_execute($stmt);
mysqli_stmt_store_result($stmt);
if (mysqli_stmt_num_rows($stmt) > 0) {
    mysqli_stmt_close($stmt);
    redirect_with_message('register.php', 'danger', 'Username atau email sudah terdaftar.');
}
mysqli_stmt_close($stmt);

$hash = password_hash($password, PASSWORD_DEFAULT);
$role = 'anggota';
$status = 'aktif';
$stmt = mysqli_prepare($conn, "INSERT INTO pengguna (nama, email, password, role, status, created_at) VALUES (?, ?, ?, ?, ?, NOW())");
mysqli_stmt_bind_param($stmt, 'sssss', $nama, $email, $hash, $role, $status);
if (mysqli_stmt_execute($stmt)) {
    $new_id = mysqli_insert_id($conn);
    log_activity('Registrasi anggota baru: ' . $nama, $new_id);
    mysqli_stmt_close($stmt);
    redirect_with_message('index.php#login', 'success', 'Berhasil mendaftar. Silakan login.');
}
$error = mysqli_error($conn);
mysqli_stmt_close($stmt);
redirect_with_message('register.php', 'danger', 'Pendaftaran gagal: ' . $error);
?>
