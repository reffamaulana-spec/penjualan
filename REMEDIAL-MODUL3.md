# Remedial Pemrograman Web — Modul 3 CRUD Pengguna

**Nama:** Reffa Fabyan Maulana
**Kelas:** XI PPLG 3
**Mata Pelajaran:** Pemrograman Web

File ini mencatat perbaikan Modul 3 (CRUD Pengguna) untuk remedial.
Kode yang diperbaiki ada di `modul/user/index.php`, `login.php`, dan
`config/database.php`. File database ada di `database/penjualan.sql`.

## Fitur CRUD Pengguna

- **Create** — Tambah pengguna baru (nama, username, password, role Admin/Kasir)
- **Read** — Daftar pengguna dalam bentuk kartu + pencarian nama/username
- **Update** — Edit data pengguna; password baru opsional (kosong = tetap lama)
- **Delete** — Hapus pengguna dengan konfirmasi; admin tidak bisa menghapus
  akunnya sendiri yang sedang dipakai
- Hanya role **Admin** yang bisa membuka halaman pengelolaan pengguna

## Perbaikan dari Versi Sebelumnya

1. **Password lebih aman** — sebelumnya disimpan dengan MD5, sekarang memakai
   `password_hash()` dan dicek dengan `password_verify()`. Akun lama yang
   masih MD5 tetap bisa login dan otomatis di-upgrade saat login pertama.
2. **Hapus data lebih aman** — sebelumnya hapus memakai link GET, sekarang
   memakai form POST + token CSRF, jadi data tidak bisa terhapus hanya
   karena link dibuka orang lain.
3. **Validasi input** — username harus 3–50 karakter (huruf, angka, titik,
   garis bawah), password minimal 6 karakter, username tidak boleh duplikat.
4. **Anti SQL Injection** — semua query memakai prepared statement
   (`prepare` + `bind_param`), bukan menggabungkan string langsung.
5. **Anti XSS** — semua data yang ditampilkan di-escape dengan
   `htmlspecialchars()`.
