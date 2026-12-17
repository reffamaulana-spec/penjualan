<?php
// ============================================================
// Login - Aplikasi Penjualan
// Nama  : Reffa Fabyan Maulana
// Kelas : XI PPLG 3
// Tugas : Remedial Pemrograman Web - Modul 3 (CRUD Pengguna)
//
// Perbaikan dari versi sebelumnya:
// Password sekarang dicek dengan password_verify().
// Data lama yang masih MD5 tetap bisa login, lalu otomatis
// di-upgrade menjadi password_hash() yang jauh lebih aman.
// ============================================================

session_start();
require_once 'config/database.php';

if (isset($_SESSION['id_user'])) {
    header('Location: index.php');
    exit;
}

$error = '';

if ($_SERVER['REQUEST_METHOD'] === 'POST') {
    $username       = trim($_POST['username'] ?? '');
    $password_input = $_POST['password'] ?? '';

    // Prepared statement: mencegah SQL Injection
    $stmt = $koneksi->prepare(
        'SELECT id_user, nama, password, role FROM user WHERE username = ?'
    );
    $stmt->bind_param('s', $username);
    $stmt->execute();
    $row = $stmt->get_result()->fetch_assoc();
    $stmt->close();

    if (!$row) {
        $error = 'Username tidak ditemukan dalam sistem!';
    } else {
        $password_cocok = false;

        if (password_verify($password_input, $row['password'])) {
            // Password sudah format baru (password_hash)
            $password_cocok = true;
        } elseif (hash_equals($row['password'], md5($password_input))) {
            // Password masih format lama (MD5) -> cocok, lalu upgrade
            $password_cocok = true;
            $hash_baru = password_hash($password_input, PASSWORD_DEFAULT);
            $upgrade = $koneksi->prepare(
                'UPDATE user SET password = ? WHERE id_user = ?'
            );
            $upgrade->bind_param('si', $hash_baru, $row['id_user']);
            $upgrade->execute();
            $upgrade->close();
        }

        if ($password_cocok) {
            session_regenerate_id(true);
            $_SESSION['id_user'] = $row['id_user'];
            $_SESSION['nama']    = $row['nama'];
            $_SESSION['role']    = $row['role'];
            header('Location: index.php');
            exit;
        }

        $error = 'Password yang Anda masukkan salah!';
    }
}
?>
<!DOCTYPE html>
<html lang="id">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title>Login - Sistem Penjualan</title>
    <link href="https://cdn.jsdelivr.net/npm/bootstrap@5.3.0/dist/css/bootstrap.min.css" rel="stylesheet">
</head>
<body class="bg-light">
<div class="container d-flex justify-content-center align-items-center vh-100">
    <div class="card shadow-sm border-0" style="width:100%;max-width:400px;border-radius:12px;">
        <div class="card-body p-4">
            <div class="text-center mb-4">
                <h3 class="fw-bold text-primary mb-1">Masuk Sistem</h3>
                <p class="text-muted small">Aplikasi Penjualan &amp; Kasir Modern</p>
            </div>
            <?php if ($error !== ''): ?>
                <div class="alert alert-danger py-2 small mb-3"><?= htmlspecialchars($error); ?></div>
            <?php endif; ?>
            <form action="login.php" method="POST">
                <div class="mb-3">
                    <label class="form-label small fw-bold">Username</label>
                    <input type="text" name="username" class="form-control"
                           placeholder="Masukkan username" required autofocus autocomplete="off">
                </div>
                <div class="mb-4">
                    <label class="form-label small fw-bold">Password</label>
                    <input type="password" name="password" class="form-control"
                           placeholder="Masukkan password" required>
                </div>
                <button type="submit" class="btn btn-primary w-100 py-2 rounded-pill fw-bold">Masuk Sekarang</button>
            </form>
        </div>
    </div>
</div>
</body>
</html>
