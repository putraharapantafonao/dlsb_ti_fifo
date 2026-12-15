<?php
require 'auth.php';
require 'koneksi.php';
require __DIR__ . '/includes/layout.php';

$role        = $_SESSION['role'] ?? 'mahasiswa';
$nim_session = $_SESSION['nim'] ?? null;

// Ambil ID transaksi dari URL
$id = isset($_GET['id']) ? (int)$_GET['id'] : 0;
if ($id <= 0) {
    header("Location: peminjaman.php");
    exit;
}

// Kalau mahasiswa, hanya boleh lihat punyanya sendiri
$where_extra = "";
if ($role !== 'admin' && $nim_session) {
    $nim_safe    = mysqli_real_escape_string($conn, $nim_session);
    $where_extra = " AND p.nim = '$nim_safe' ";
}

$sql = "SELECT
            p.*,
            m.nama        AS nama_mhs,
            m.prodi,
            m.no_hp,
            b.nama_barang,
            b.kode_barang
        FROM peminjaman p
        JOIN mahasiswa m ON p.nim = m.nim
        JOIN barang b    ON p.id_barang = b.id_barang
        WHERE p.id_pinjam = $id $where_extra
        LIMIT 1";

$res  = mysqli_query($conn, $sql);
$data = mysqli_fetch_assoc($res);

// Kalau tidak ada data / tidak berhak
if (!$data) {
    header("Location: peminjaman.php");
    exit;
}

// Hitung lama peminjaman
$lama_hari = '-';
if (!empty($data['tgl_pinjam'])) {
    $start = new DateTime($data['tgl_pinjam']);
    if (!empty($data['tgl_kembali_real'])) {
        $end = new DateTime($data['tgl_kembali_real']);
    } else {
        $end = new DateTime(); // sekarang
    }
    $diff      = $start->diff($end);
    $lama_hari = $diff->days . ' hari';
}

$status_text = strtoupper($data['status']);
$is_borrowed = ($data['status'] === 'dipinjam');

render_head('Detail Transaksi #' . $data['id_pinjam'] . ' • DLSB FIFO');
render_topbar('peminjaman');
?>

<main class="page-shell">

    <div class="page-header no-print">
        <div>
            <div class="page-eyebrow">Bukti &amp; Audit Sirkulasi</div>
            <h1 class="page-title">Detail Transaksi Peminjaman</h1>
            <p class="page-subtitle">Informasi lengkap mengenai peminjam, item inventaris, dan durasi peminjaman.</p>
        </div>
        <div class="page-actions">
            <button type="button" class="btn btn-secondary" onclick="window.print()">
                <svg viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2" stroke-linecap="round" stroke-linejoin="round"><polyline points="6 9 6 2 18 2 18 9"/><path d="M6 18H4a2 2 0 0 1-2-2v-5a2 2 0 0 1 2-2h16a2 2 0 0 1 2 2v5a2 2 0 0 1-2 2h-2"/><rect x="6" y="14" width="12" height="8"/></svg>
                Cetak Bukti
            </button>
            <a href="javascript:history.back()" class="btn btn-primary">← Kembali</a>
        </div>
    </div>

    <!-- HERO SUMMARY STRIP -->
    <div class="detail-hero">
        <div class="detail-hero-left">
            <div class="detail-id-badge">#<?php echo (int)$data['id_pinjam']; ?></div>
            <div>
                <div style="font-size:16px; font-weight:800; color:var(--text-primary);">
                    <?php echo htmlspecialchars($data['nama_barang']); ?>
                </div>
                <div class="cell-muted">
                    Dipinjam oleh <strong><?php echo htmlspecialchars($data['nama_mhs']); ?></strong> (<?php echo htmlspecialchars($data['nim']); ?>)
                </div>
            </div>
        </div>
        <div class="action-group">
            <span class="stock-pill">Durasi: <?php echo htmlspecialchars($lama_hari); ?></span>
            <span class="status-badge <?php echo $is_borrowed ? 'status-borrowed' : 'status-returned'; ?>">
                <span class="status-dot"></span>
                <?php echo htmlspecialchars($status_text); ?>
            </span>
        </div>
    </div>

    <div class="detail-grid">
        <!-- RINGKASAN TRANSAKSI -->
        <section class="card">
            <div class="card-header">
                <div class="card-title-group">
                    <div class="card-icon">
                        <svg viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2" stroke-linecap="round" stroke-linejoin="round"><circle cx="12" cy="12" r="10"/><polyline points="12 6 12 12 16 14"/></svg>
                    </div>
                    <h2 class="card-title">Ringkasan Transaksi</h2>
                </div>
            </div>
            <div class="card-body">
                <div class="kv-list">
                    <div class="kv-row">
                        <span class="kv-label">ID Transaksi</span>
                        <span class="kv-value mono">#<?php echo (int)$data['id_pinjam']; ?></span>
                    </div>
                    <div class="kv-row">
                        <span class="kv-label">Status</span>
                        <span class="kv-value">
                            <span class="status-badge <?php echo $is_borrowed ? 'status-borrowed' : 'status-returned'; ?>">
                                <span class="status-dot"></span>
                                <?php echo htmlspecialchars($status_text); ?>
                            </span>
                        </span>
                    </div>
                    <div class="kv-row">
                        <span class="kv-label">Waktu Pinjam</span>
                        <span class="kv-value mono"><?php echo htmlspecialchars($data['tgl_pinjam']); ?></span>
                    </div>
                    <div class="kv-row">
                        <span class="kv-label">Waktu Kembali</span>
                        <span class="kv-value mono"><?php echo $data['tgl_kembali_real'] ? htmlspecialchars($data['tgl_kembali_real']) : 'Belum dikembalikan'; ?></span>
                    </div>
                    <div class="kv-row">
                        <span class="kv-label">Lama Peminjaman</span>
                        <span class="kv-value"><?php echo htmlspecialchars($lama_hari); ?></span>
                    </div>
                    <div class="kv-row">
                        <span class="kv-label">Keterangan</span>
                        <span class="kv-value"><?php echo $data['keterangan'] ? htmlspecialchars($data['keterangan']) : '—'; ?></span>
                    </div>
                </div>
            </div>
        </section>

        <!-- DATA PEMINJAM -->
        <section class="card">
            <div class="card-header">
                <div class="card-title-group">
                    <div class="card-icon">
                        <svg viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2" stroke-linecap="round" stroke-linejoin="round"><path d="M20 21v-2a4 4 0 0 0-4-4H8a4 4 0 0 0-4 4v2"/><circle cx="12" cy="7" r="4"/></svg>
                    </div>
                    <h2 class="card-title">Data Peminjam</h2>
                </div>
            </div>
            <div class="card-body">
                <div class="kv-list">
                    <div class="kv-row">
                        <span class="kv-label">NIM</span>
                        <span class="kv-value mono"><?php echo htmlspecialchars($data['nim']); ?></span>
                    </div>
                    <div class="kv-row">
                        <span class="kv-label">Nama Mahasiswa</span>
                        <span class="kv-value"><?php echo htmlspecialchars($data['nama_mhs']); ?></span>
                    </div>
                    <div class="kv-row">
                        <span class="kv-label">Program Studi</span>
                        <span class="kv-value"><?php echo $data['prodi'] ? htmlspecialchars($data['prodi']) : '—'; ?></span>
                    </div>
                    <div class="kv-row">
                        <span class="kv-label">Kelas / Mata Kuliah</span>
                        <span class="kv-value"><?php echo htmlspecialchars($data['kelas_mk']); ?></span>
                    </div>
                    <div class="kv-row">
                        <span class="kv-label">Dosen Pengampu</span>
                        <span class="kv-value"><?php echo htmlspecialchars($data['nama_dosen']); ?></span>
                    </div>
                    <div class="kv-row">
                        <span class="kv-label">Nomor HP</span>
                        <span class="kv-value mono"><?php echo $data['no_hp'] ? htmlspecialchars($data['no_hp']) : '—'; ?></span>
                    </div>
                </div>
            </div>
        </section>

        <!-- DATA BARANG -->
        <section class="card">
            <div class="card-header">
                <div class="card-title-group">
                    <div class="card-icon">
                        <svg viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2" stroke-linecap="round" stroke-linejoin="round"><path d="m7.5 4.27 9 5.15"/><path d="M21 8a2 2 0 0 0-1-1.73l-7-4a2 2 0 0 0-2 0l-7 4A2 2 0 0 0 3 8v8a2 2 0 0 0 1 1.73l7 4a2 2 0 0 0 2 0l7-4A2 2 0 0 0 21 16Z"/><path d="m3.3 7 8.7 5 8.7-5"/><path d="M12 22V12"/></svg>
                    </div>
                    <h2 class="card-title">Data Barang</h2>
                </div>
            </div>
            <div class="card-body">
                <div class="kv-list">
                    <div class="kv-row">
                        <span class="kv-label">Kode Barang</span>
                        <span class="kv-value mono"><?php echo htmlspecialchars($data['kode_barang']); ?></span>
                    </div>
                    <div class="kv-row">
                        <span class="kv-label">Nama Barang</span>
                        <span class="kv-value"><?php echo htmlspecialchars($data['nama_barang']); ?></span>
                    </div>
                    <div class="kv-row">
                        <span class="kv-label">Jumlah Dipinjam</span>
                        <span class="kv-value">
                            <span class="stock-pill"><?php echo (int)$data['jumlah']; ?> unit</span>
                        </span>
                    </div>
                </div>
            </div>
        </section>
    </div>

</main>

<?php render_footer('Detail Transaksi'); ?>
