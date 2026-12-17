<?php
// ============================================================
// Modul 3 - CRUD Pengguna (Create, Read, Update, Delete)
// Nama  : Reffa Fabyan Maulana
// Kelas : XI PPLG 3
// Tugas : Remedial Pemrograman Web
//
// Perbaikan dari versi sebelumnya:
// 1. Password disimpan dengan password_hash() (sebelumnya MD5).
// 2. Hapus data memakai POST + token CSRF (sebelumnya link GET,
//    sehingga data bisa terhapus hanya karena link dibuka).
// 3. Validasi username (3-50 karakter: huruf, angka, titik,
//    garis bawah) dan password minimal 6 karakter.
// 4. Semua query memakai prepared statement (anti SQL Injection)
//    dan semua output di-escape dengan htmlspecialchars() (anti XSS).
// ============================================================

if (!isset($_SESSION['id_user'])) {
    exit('Silakan login terlebih dahulu.');
}

// Hanya Admin yang boleh mengelola data pengguna
if (!isset($_SESSION['role']) || $_SESSION['role'] !== 'Admin') {
    echo '<div class="alert alert-danger shadow-sm mt-4">
    <h5><i class="bi bi-shield-lock-fill me-2"></i>Akses Ditolak!</h5>
    <p class="mb-0">Hanya Admin yang dapat mengelola data pengguna.</p>
    </div>';
    return;
}

// Token CSRF: bukti bahwa form dikirim dari halaman ini sendiri
if (empty($_SESSION['csrf_token'])) {
    $_SESSION['csrf_token'] = bin2hex(random_bytes(32));
}
$csrf_token = $_SESSION['csrf_token'];

function csrf_valid($token)
{
    return isset($_SESSION['csrf_token'])
        && is_string($token)
        && hash_equals($_SESSION['csrf_token'], $token);
}

$aksi = isset($_GET['aksi']) ? $_GET['aksi'] : 'view';

switch ($aksi) {

    // ========================================================
    // READ - Menampilkan daftar pengguna + fitur pencarian
    // ========================================================
    case 'view':
        $keyword = isset($_GET['cari']) ? trim($_GET['cari']) : '';

        if ($keyword !== '') {
            $param = '%' . $keyword . '%';
            $stmt = $koneksi->prepare(
                "SELECT id_user, nama, username, role
                 FROM user
                 WHERE nama LIKE ? OR username LIKE ?
                 ORDER BY id_user DESC"
            );
            $stmt->bind_param("ss", $param, $param);
            $stmt->execute();
            $result = $stmt->get_result();
        } else {
            $result = $koneksi->query(
                "SELECT id_user, nama, username, role
                 FROM user
                 ORDER BY id_user DESC"
            );
        }
?>
        <div class="d-flex justify-content-between align-items-center mb-3">
            <h5 class="fw-bold m-0">Data Pengguna Sistem</h5>
            <a href="index.php?page=user&aksi=tambah" class="btn btn-primary btn-sm rounded-pill">
                <i class="bi bi-person-plus-fill me-1"></i> Tambah User
            </a>
        </div>

        <form action="index.php" method="GET" class="mb-4">
            <input type="hidden" name="page" value="user">
            <div class="input-group shadow-sm">
                <input type="text" name="cari" class="form-control" placeholder="Cari nama atau username.." value="<?= htmlspecialchars($keyword); ?>">
                <button class="btn btn-primary" type="submit">
                    <i class="bi bi-search"></i> Cari
                </button>
            </div>
        </form>

        <div class="row g-3">
            <?php if ($result && $result->num_rows > 0) { ?>
                <?php while ($row = $result->fetch_assoc()) {
                    $warna = ($row['role'] === 'Admin') ? 'bg-danger' : 'bg-primary';
                ?>
                    <div class="col-12 col-md-6 col-lg-4">
                        <div class="card border-0 shadow-sm h-100">
                            <div class="card-body">
                                <div class="d-flex align-items-center mb-3">
                                    <div class="bg-light rounded-circle d-flex justify-content-center align-items-center me-3 border" style="width: 45px;height: 45px;">
                                        <i class="bi bi-person-badge fs-5"></i>
                                    </div>
                                    <div>
                                        <h6 class="fw-bold mb-0"><?= htmlspecialchars($row['nama']); ?></h6>
                                        <span class="badge <?= $warna; ?>"><?= htmlspecialchars($row['role']); ?></span>
                                    </div>
                                </div>
                                <p class="text-muted small mb-3">
                                    <i class="bi bi-at me-1"></i><?= htmlspecialchars($row['username']); ?>
                                </p>
                                <div class="d-flex gap-2">
                                    <a class="btn btn-outline-warning btn-sm rounded-pill w-50" href="index.php?page=user&aksi=edit&id=<?= (int)$row['id_user']; ?>">
                                        <i class="bi bi-pencil"></i> Edit
                                    </a>
                                    <!-- Hapus memakai form POST + CSRF, bukan link GET -->
                                    <form action="index.php?page=user&aksi=hapus" method="POST" class="w-50"
                                          onsubmit="return confirm('Yakin ingin menghapus pengguna ini?');">
                                        <input type="hidden" name="id" value="<?= (int)$row['id_user']; ?>">
                                        <input type="hidden" name="csrf_token" value="<?= htmlspecialchars($csrf_token); ?>">
                                        <button type="submit" class="btn btn-outline-danger btn-sm rounded-pill w-100">
                                            <i class="bi bi-trash"></i> Hapus
                                        </button>
                                    </form>
                                </div>
                            </div>
                        </div>
                    </div>
                <?php } ?>
            <?php } else { ?>
                <div class="col-12">
                    <div class="alert alert-light border text-center">
                        Data pengguna tidak ditemukan.
                    </div>
                </div>
            <?php } ?>
        </div>
<?php
        if (isset($stmt)) {
            $stmt->close();
        }
        break;

    // ========================================================
    // CREATE - Menambah pengguna baru
    // ========================================================
    case 'tambah':
        $pesan = '';
        if (isset($_POST['simpan'])) {
            $nama           = trim($_POST['nama'] ?? '');
            $username       = trim($_POST['username'] ?? '');
            $password_input = $_POST['password'] ?? '';
            $role           = $_POST['role'] ?? '';

            if (!csrf_valid($_POST['csrf_token'] ?? '')) {
                $pesan = 'Sesi form tidak valid. Silakan muat ulang halaman.';
            } elseif (!in_array($role, ['Admin', 'Kasir'], true)) {
                $pesan = 'Role yang dipilih tidak valid.';
            } elseif ($nama === '' || $username === '' || $password_input === '') {
                $pesan = 'Semua kolom wajib diisi.';
            } elseif (!preg_match('/^[a-zA-Z0-9_.]{3,50}$/', $username)) {
                $pesan = 'Username harus 3-50 karakter (huruf, angka, titik, atau garis bawah).';
            } elseif (strlen($password_input) < 6) {
                $pesan = 'Password minimal 6 karakter.';
            } else {
                // Cek username belum dipakai pengguna lain
                $cek = $koneksi->prepare("SELECT id_user FROM user WHERE username = ?");
                $cek->bind_param("s", $username);
                $cek->execute();
                $sudah_ada = $cek->get_result()->num_rows > 0;
                $cek->close();

                if ($sudah_ada) {
                    $pesan = 'Username sudah digunakan. Silakan pilih username lain.';
                } else {
                    // password_hash jauh lebih aman daripada MD5
                    $password = password_hash($password_input, PASSWORD_DEFAULT);
                    $stmt = $koneksi->prepare(
                        "INSERT INTO user (nama, username, password, role) VALUES (?, ?, ?, ?)"
                    );
                    $stmt->bind_param("ssss", $nama, $username, $password, $role);
                    if ($stmt->execute()) {
                        $stmt->close();
                        echo "<script>
                        alert('Pengguna berhasil ditambahkan!');
                        window.location='index.php?page=user';
                        </script>";
                        exit;
                    } else {
                        $pesan = 'Gagal menyimpan data pengguna.';
                    }
                    $stmt->close();
                }
            }
        }
?>
        <h5 class="fw-bold mb-3">Tambah Pengguna Baru</h5>
        <?php if ($pesan !== '') { ?>
            <div class="alert alert-warning"><?= htmlspecialchars($pesan); ?></div>
        <?php } ?>
        <div class="card border-0 shadow-sm">
            <div class="card-body">
                <form action="index.php?page=user&aksi=tambah" method="POST">
                    <input type="hidden" name="csrf_token" value="<?= htmlspecialchars($csrf_token); ?>">
                    <div class="mb-3">
                        <label class="form-label fw-bold">Nama Lengkap</label>
                        <input type="text" name="nama" class="form-control" maxlength="100" required>
                    </div>
                    <div class="mb-3">
                        <label class="form-label fw-bold">Username</label>
                        <input type="text" name="username" class="form-control" maxlength="50" required>
                        <div class="form-text">3-50 karakter: huruf, angka, titik, atau garis bawah.</div>
                    </div>
                    <div class="mb-3">
                        <label class="form-label fw-bold">Password</label>
                        <input type="password" name="password" class="form-control" minlength="6" required>
                        <div class="form-text">Minimal 6 karakter.</div>
                    </div>
                    <div class="mb-4">
                        <label class="form-label fw-bold">Hak Akses</label>
                        <select name="role" class="form-select" required>
                            <option value="">-- Pilih Role --</option>
                            <option value="Admin">Admin</option>
                            <option value="Kasir">Kasir</option>
                        </select>
                    </div>
                    <button type="submit" name="simpan" class="btn btn-primary w-100 mb-2">Simpan Pengguna</button>
                    <a href="index.php?page=user" class="btn btn-light w-100">Batal</a>
                </form>
            </div>
        </div>
<?php
        break;

    // ========================================================
    // UPDATE - Mengubah data pengguna
    // ========================================================
    case 'edit':
        $id = filter_input(INPUT_GET, 'id', FILTER_VALIDATE_INT);
        if (!$id || $id < 1) {
            echo '<div class="alert alert-warning">ID pengguna tidak valid.</div>';
            break;
        }

        $stmt_get = $koneksi->prepare("SELECT id_user, nama, username, role FROM user WHERE id_user = ?");
        $stmt_get->bind_param("i", $id);
        $stmt_get->execute();
        $data = $stmt_get->get_result()->fetch_assoc();
        $stmt_get->close();

        if (!$data) {
            echo '<div class="alert alert-warning">Data pengguna tidak ditemukan.</div>';
            break;
        }

        $pesan = '';
        if (isset($_POST['update'])) {
            $nama           = trim($_POST['nama'] ?? '');
            $username       = trim($_POST['username'] ?? '');
            $password_input = $_POST['password'] ?? '';
            $role           = $_POST['role'] ?? '';

            if (!csrf_valid($_POST['csrf_token'] ?? '')) {
                $pesan = 'Sesi form tidak valid. Silakan muat ulang halaman.';
            } elseif (!in_array($role, ['Admin', 'Kasir'], true)) {
                $pesan = 'Role yang dipilih tidak valid.';
            } elseif ($nama === '' || $username === '') {
                $pesan = 'Nama dan username wajib diisi.';
            } elseif (!preg_match('/^[a-zA-Z0-9_.]{3,50}$/', $username)) {
                $pesan = 'Username harus 3-50 karakter (huruf, angka, titik, atau garis bawah).';
            } elseif ($password_input !== '' && strlen($password_input) < 6) {
                $pesan = 'Password baru minimal 6 karakter.';
            } else {
                // Username boleh sama dengan milik sendiri, tidak boleh milik orang lain
                $cek = $koneksi->prepare("SELECT id_user FROM user WHERE username = ? AND id_user <> ?");
                $cek->bind_param("si", $username, $id);
                $cek->execute();
                $username_dipakai = $cek->get_result()->num_rows > 0;
                $cek->close();

                if ($username_dipakai) {
                    $pesan = 'Username sudah digunakan oleh pengguna lain.';
                } else {
                    if ($password_input !== '') {
                        // Password diisi -> sekalian ganti password
                        $password = password_hash($password_input, PASSWORD_DEFAULT);
                        $stmt = $koneksi->prepare(
                            "UPDATE user SET nama = ?, username = ?, password = ?, role = ? WHERE id_user = ?"
                        );
                        $stmt->bind_param("ssssi", $nama, $username, $password, $role, $id);
                    } else {
                        // Password kosong -> password lama tetap dipakai
                        $stmt = $koneksi->prepare(
                            "UPDATE user SET nama = ?, username = ?, role = ? WHERE id_user = ?"
                        );
                        $stmt->bind_param("sssi", $nama, $username, $role, $id);
                    }

                    if ($stmt->execute()) {
                        $stmt->close();
                        echo "<script>
                        alert('Data pengguna berhasil diperbarui!');
                        window.location='index.php?page=user';
                        </script>";
                        exit;
                    } else {
                        $pesan = 'Gagal memperbarui data pengguna.';
                    }
                    $stmt->close();
                }
            }
            $data['nama']     = $nama;
            $data['username'] = $username;
            $data['role']     = $role;
        }
?>
        <h5 class="fw-bold mb-3">Edit Pengguna</h5>
        <?php if ($pesan !== '') { ?>
            <div class="alert alert-warning"><?= htmlspecialchars($pesan); ?></div>
        <?php } ?>
        <div class="card border-0 shadow-sm">
            <div class="card-body">
                <form action="index.php?page=user&aksi=edit&id=<?= (int)$id; ?>" method="POST">
                    <input type="hidden" name="csrf_token" value="<?= htmlspecialchars($csrf_token); ?>">
                    <div class="mb-3">
                        <label class="form-label fw-bold">Nama Lengkap</label>
                        <input type="text" name="nama" class="form-control" value="<?= htmlspecialchars($data['nama']); ?>" maxlength="100" required>
                    </div>
                    <div class="mb-3">
                        <label class="form-label fw-bold">Username</label>
                        <input type="text" name="username" class="form-control" value="<?= htmlspecialchars($data['username']); ?>" maxlength="50" required>
                    </div>
                    <div class="mb-3">
                        <label class="form-label fw-bold">Password Baru</label>
                        <input type="password" name="password" class="form-control" placeholder="Kosongkan jika tidak ingin mengubah password">
                        <div class="form-text">Password lama tetap digunakan jika kolom ini kosong. Minimal 6 karakter jika diisi.</div>
                    </div>
                    <div class="mb-4">
                        <label class="form-label fw-bold">Hak Akses</label>
                        <select name="role" class="form-select" required>
                            <option value="Admin" <?= $data['role'] === 'Admin' ? 'selected' : ''; ?>>Admin</option>
                            <option value="Kasir" <?= $data['role'] === 'Kasir' ? 'selected' : ''; ?>>Kasir</option>
                        </select>
                    </div>
                    <button type="submit" name="update" class="btn btn-success w-100 mb-2">Update Pengguna</button>
                    <a href="index.php?page=user" class="btn btn-light w-100">Batal</a>
                </form>
            </div>
        </div>
<?php
        break;

    // ========================================================
    // DELETE - Menghapus pengguna (POST + CSRF)
    // ========================================================
    case 'hapus':
        if ($_SERVER['REQUEST_METHOD'] !== 'POST' || !csrf_valid($_POST['csrf_token'] ?? '')) {
            echo "<script>
            alert('Permintaan hapus tidak valid.');
            window.location='index.php?page=user';
            </script>";
            exit;
        }

        $id = filter_input(INPUT_POST, 'id', FILTER_VALIDATE_INT);
        if (!$id || $id < 1) {
            echo "<script>
            alert('ID pengguna tidak valid.');
            window.location='index.php?page=user';
            </script>";
            exit;
        }

        // Admin tidak boleh menghapus akunnya sendiri yang sedang dipakai
        if ($id == $_SESSION['id_user']) {
            echo "<script>
            alert('Gagal! Anda tidak dapat menghapus akun yang sedang digunakan.');
            window.location='index.php?page=user';
            </script>";
            exit;
        }

        $stmt = $koneksi->prepare("DELETE FROM user WHERE id_user = ?");
        $stmt->bind_param("i", $id);

        if ($stmt->execute() && $stmt->affected_rows > 0) {
            $pesan_hapus = 'Pengguna berhasil dihapus.';
        } else {
            $pesan_hapus = 'Pengguna gagal dihapus atau data tidak ditemukan.';
        }
        $stmt->close();

        echo "<script>
        alert(" . json_encode($pesan_hapus) . ");
        window.location='index.php?page=user';
        </script>";
        exit;

    default:
        echo '<div class="alert alert-warning">
        Aksi tidak dikenali. Silakan kembali ke daftar pengguna.
        </div>';
        break;
}
?>
