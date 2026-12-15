<?php
// setup_db.php - Jalankan sekali di browser untuk membuat tabel database, lalu HAPUS file ini.
require 'koneksi.php';

$queries = [
    "mahasiswa" => "CREATE TABLE IF NOT EXISTS mahasiswa (
        nim VARCHAR(20) PRIMARY KEY,
        nama VARCHAR(100) NOT NULL,
        password VARCHAR(255) NOT NULL,
        password_text VARCHAR(100) DEFAULT '',
        prodi VARCHAR(100) DEFAULT '',
        no_hp VARCHAR(20) DEFAULT ''
    ) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4",

    "barang" => "CREATE TABLE IF NOT EXISTS barang (
        id_barang INT AUTO_INCREMENT PRIMARY KEY,
        kode_barang VARCHAR(50) NOT NULL,
        nama_barang VARCHAR(150) NOT NULL,
        kategori VARCHAR(100) DEFAULT '',
        lokasi VARCHAR(100) DEFAULT '',
        stok INT NOT NULL DEFAULT 0,
        satuan VARCHAR(50) DEFAULT ''
    ) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4",

    "peminjaman" => "CREATE TABLE IF NOT EXISTS peminjaman (
        id_pinjam INT AUTO_INCREMENT PRIMARY KEY,
        nim VARCHAR(20) NOT NULL,
        kelas_mk VARCHAR(100) NOT NULL,
        nama_dosen VARCHAR(100) NOT NULL,
        id_barang INT NOT NULL,
        jumlah INT NOT NULL,
        tgl_pinjam DATETIME NOT NULL,
        tgl_kembali_rencana DATETIME NULL,
        tgl_kembali_real DATETIME NULL,
        status VARCHAR(20) NOT NULL DEFAULT 'dipinjam',
        keterangan TEXT NULL
    ) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4"
];

echo "<h2>Setup Database DLSB FIFO</h2><ul>";
foreach ($queries as $table => $sql) {
    if (mysqli_query($conn, $sql)) {
        echo "<li style='color:green;'>Tabel <b>$table</b> berhasil dibuat / sudah ada.</li>";
    } else {
        echo "<li style='color:red;'>Gagal membuat tabel <b>$table</b>: " . htmlspecialchars(mysqli_error($conn)) . "</li>";
    }
}
echo "</ul><p><b>Selesai!</b> Sekarang Anda bisa menghapus file <code>setup_db.php</code> dan buka <a href='login.php'>login.php</a>.</p>";
