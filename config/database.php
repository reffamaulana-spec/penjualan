<?php
// ============================================================
// Koneksi Database - Aplikasi Penjualan
// Nama  : Reffa Fabyan Maulana
// Kelas : XI PPLG 3
// Tugas : Remedial Pemrograman Web - Modul 3 (CRUD Pengguna)
// ============================================================

$host = 'localhost';
$user = 'root';
$pass = '';
$db   = 'penjualan';

$koneksi = new mysqli($host, $user, $pass, $db);

// Jika koneksi gagal, tampilkan pesan yang jelas (bukan halaman kosong)
if ($koneksi->connect_error) {
    die('Koneksi database gagal: ' . $koneksi->connect_error);
}

$koneksi->set_charset('utf8mb4');
