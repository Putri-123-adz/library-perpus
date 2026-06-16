<?php
require_once __DIR__ . '/helpers.php';

$username = trim($_POST['username'] ?? '');
$password = $_POST['password'] ?? '';

if ($username === '' || $password === '') {
    redirect_with_message('index.php#login', 'danger', 'Nama pengguna/email dan password wajib diisi.');
}

$stmt = mysqli_prepare($conn, "SELECT id_pengguna, nama, email, password, role, status FROM pengguna WHERE (nama=? OR email=?) LIMIT 1");
mysqli_stmt_bind_param($stmt, 'ss', $username, $username);
mysqli_stmt_execute($stmt);
$result = mysqli_stmt_get_result($stmt);
$data = mysqli_fetch_assoc($result);
mysqli_stmt_close($stmt);

if (!$data) {
    redirect_with_message('index.php#login', 'danger', 'User tidak ditemukan.');
}

if ($data['status'] !== 'aktif') {
    redirect_with_message('index.php#login', 'danger', 'Akun Anda sedang nonaktif. Hubungi admin.');
}

$password_ok = password_verify($password, $data['password']) || hash_equals((string)$data['password'], (string)$password);

if (!$password_ok) {
    redirect_with_message('index.php#login', 'danger', 'Password salah.');
}

$_SESSION['user'] = [
    'id_pengguna' => $data['id_pengguna'],
    'nama' => $data['nama'],
    'email' => $data['email'],
    'role' => $data['role'],
    'status' => $data['status']
];

log_activity('Login ke sistem', (int)$data['id_pengguna']);
header('Location: dashboard.php');
exit;
?>
