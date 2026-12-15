<?php
require 'auth.php';
require 'koneksi.php';
require __DIR__ . '/includes/layout.php';

$nama = $_SESSION['nama'] ?? 'User';
$role = $_SESSION['role'] ?? 'mahasiswa';

$total_mahasiswa = 0;
$total_barang    = 0;
$total_dipinjam  = 0;
$total_transaksi = 0;
$recent          = null;

if ($role === 'admin') {
    $r1 = mysqli_fetch_assoc(mysqli_query($conn, "SELECT COUNT(*) AS jml FROM mahasiswa"));
    $total_mahasiswa = $r1['jml'] ?? 0;

    $r2 = mysqli_fetch_assoc(mysqli_query($conn, "SELECT COUNT(*) AS jml FROM barang"));
    $total_barang = $r2['jml'] ?? 0;

    $r3 = mysqli_fetch_assoc(mysqli_query($conn, "SELECT COUNT(*) AS jml FROM peminjaman WHERE status='dipinjam'"));
    $total_dipinjam = $r3['jml'] ?? 0;

    $r4 = mysqli_fetch_assoc(mysqli_query($conn, "SELECT COUNT(*) AS jml FROM peminjaman"));
    $total_transaksi = $r4['jml'] ?? 0;

    $recent = mysqli_query($conn,
        "SELECT
            p.id_pinjam,
            p.nim,
            p.kelas_mk,
            p.nama_dosen,
            m.nama       AS nama_mhs,
            b.nama_barang,
            p.jumlah,
            p.tgl_pinjam,
            p.tgl_kembali_real,
            p.status
         FROM peminjaman p
         JOIN mahasiswa m ON p.nim = m.nim
         JOIN barang b    ON p.id_barang = b.id_barang
         ORDER BY p.id_pinjam DESC
         LIMIT 10"
    );
}

render_head('Dashboard • DLSB FIFO');
render_topbar('index');
?>

<main class="page-shell">

    <div class="page-header">
        <div>
            <div class="page-eyebrow">Portal Sirkulasi Inventaris</div>
            <h1 class="page-title">Selamat Datang, <?php echo htmlspecialchars($nama); ?></h1>
            <p class="page-subtitle">
                <?php echo ($role === 'admin')
                    ? 'Pantau stok inventaris, kelola akun mahasiswa, dan ekspor laporan transaksi secara terpusat.'
                    : 'Ajukan peminjaman barang laboratorium serta pantau status pengembalian Anda.'; ?>
            </p>
        </div>
        <div class="page-actions">
            <a href="peminjaman.php" class="btn btn-primary">
                <svg viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2" stroke-linecap="round" stroke-linejoin="round"><line x1="12" y1="5" x2="12" y2="19"/><line x1="5" y1="12" x2="19" y2="12"/></svg>
                <?php echo ($role === 'admin') ? 'Catat Peminjaman' : 'Ajukan Peminjaman'; ?>
            </a>
        </div>
    </div>

    <!-- MENU UTAMA -->
    <div class="menu-grid">
        <?php if ($role === 'admin'): ?>
            <a href="mahasiswa.php" class="menu-item">
                <div class="menu-icon">
                    <svg viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2" stroke-linecap="round" stroke-linejoin="round"><path d="M16 21v-2a4 4 0 0 0-4-4H6a4 4 0 0 0-4 4v2"/><circle cx="9" cy="7" r="4"/><path d="M22 21v-2a4 4 0 0 0-3-3.87"/><path d="M16 3.13a4 4 0 0 1 0 7.75"/></svg>
                </div>
                <div class="menu-content">
                    <div class="menu-title">Data Mahasiswa</div>
                    <div class="menu-desc">Kelola akun, biodata, dan reset password mahasiswa peminjam.</div>
                </div>
                <div class="menu-arrow">→</div>
            </a>

            <a href="barang.php" class="menu-item">
                <div class="menu-icon">
                    <svg viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2" stroke-linecap="round" stroke-linejoin="round"><path d="m7.5 4.27 9 5.15"/><path d="M21 8a2 2 0 0 0-1-1.73l-7-4a2 2 0 0 0-2 0l-7 4A2 2 0 0 0 3 8v8a2 2 0 0 0 1 1.73l7 4a2 2 0 0 0 2 0l7-4A2 2 0 0 0 21 16Z"/><path d="m3.3 7 8.7 5 8.7-5"/><path d="M12 22V12"/></svg>
                </div>
                <div class="menu-content">
                    <div class="menu-title">Data Barang</div>
                    <div class="menu-desc">Daftar inventaris, lokasi penyimpanan, dan kontrol stok barang TI.</div>
                </div>
                <div class="menu-arrow">→</div>
            </a>
        <?php endif; ?>

        <a href="peminjaman.php" class="menu-item">
            <div class="menu-icon">
                <svg viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2" stroke-linecap="round" stroke-linejoin="round"><path d="M8 3 4 7l4 4"/><path d="M4 7h16"/><path d="m16 21 4-4-4-4"/><path d="M20 17H4"/></svg>
            </div>
            <div class="menu-content">
                <div class="menu-title">Peminjaman &amp; Pengembalian</div>
                <div class="menu-desc">
                    <?php echo ($role === 'admin')
                        ? 'Kelola seluruh transaksi sirkulasi barang dan konfirmasi pengembalian.'
                        : 'Ajukan peminjaman baru dan konfirmasi pengembalian barangmu.'; ?>
                </div>
            </div>
            <div class="menu-arrow">→</div>
        </a>
    </div>

    <?php if ($role === 'admin'): ?>

        <!-- STATISTIK -->
        <div class="stats-grid">
            <div class="stat-card">
                <div class="stat-info">
                    <span class="stat-label">Total Mahasiswa</span>
                    <span class="stat-value"><?php echo number_format((int)$total_mahasiswa); ?></span>
                    <span class="stat-sub">Akun peminjam aktif</span>
                </div>
                <div class="stat-icon indigo">
                    <svg viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2" stroke-linecap="round" stroke-linejoin="round"><path d="M16 21v-2a4 4 0 0 0-4-4H6a4 4 0 0 0-4 4v2"/><circle cx="9" cy="7" r="4"/><path d="M22 21v-2a4 4 0 0 0-3-3.87"/><path d="M16 3.13a4 4 0 0 1 0 7.75"/></svg>
                </div>
            </div>

            <div class="stat-card">
                <div class="stat-info">
                    <span class="stat-label">Jenis Barang</span>
                    <span class="stat-value"><?php echo number_format((int)$total_barang); ?></span>
                    <span class="stat-sub">Item inventaris terdaftar</span>
                </div>
                <div class="stat-icon sky">
                    <svg viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2" stroke-linecap="round" stroke-linejoin="round"><path d="m7.5 4.27 9 5.15"/><path d="M21 8a2 2 0 0 0-1-1.73l-7-4a2 2 0 0 0-2 0l-7 4A2 2 0 0 0 3 8v8a2 2 0 0 0 1 1.73l7 4a2 2 0 0 0 2 0l7-4A2 2 0 0 0 21 16Z"/><path d="m3.3 7 8.7 5 8.7-5"/><path d="M12 22V12"/></svg>
                </div>
            </div>

            <div class="stat-card">
                <div class="stat-info">
                    <span class="stat-label">Sedang Dipinjam</span>
                    <span class="stat-value"><?php echo number_format((int)$total_dipinjam); ?></span>
                    <span class="stat-sub">Menunggu pengembalian</span>
                </div>
                <div class="stat-icon amber">
                    <svg viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2" stroke-linecap="round" stroke-linejoin="round"><circle cx="12" cy="12" r="10"/><polyline points="12 6 12 12 16 14"/></svg>
                </div>
            </div>

            <div class="stat-card">
                <div class="stat-info">
                    <span class="stat-label">Total Transaksi</span>
                    <span class="stat-value"><?php echo number_format((int)$total_transaksi); ?></span>
                    <span class="stat-sub">Akumulasi riwayat sirkulasi</span>
                </div>
                <div class="stat-icon emerald">
                    <svg viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2" stroke-linecap="round" stroke-linejoin="round"><polyline points="22 12 18 12 15 21 9 3 6 12 2 12"/></svg>
                </div>
            </div>
        </div>

        <!-- 10 TRANSAKSI TERBARU -->
        <section class="card">
            <div class="card-header">
                <div class="card-title-group">
                    <div class="card-icon">
                        <svg viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2" stroke-linecap="round" stroke-linejoin="round"><path d="M14 2H6a2 2 0 0 0-2 2v16a2 2 0 0 0 2 2h12a2 2 0 0 0 2-2V8z"/><polyline points="14 2 14 8 20 8"/><line x1="16" y1="13" x2="8" y2="13"/><line x1="16" y1="17" x2="8" y2="17"/></svg>
                    </div>
                    <div>
                        <h2 class="card-title">10 Transaksi Peminjaman Terbaru</h2>
                        <p class="card-desc">Monitoring aktivitas peminjaman dan pengembalian terkini.</p>
                    </div>
                </div>
                <div class="table-toolbar">
                    <div class="search-box">
                        <svg viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2" stroke-linecap="round" stroke-linejoin="round"><circle cx="11" cy="11" r="8"/><line x1="21" y1="21" x2="16.65" y2="16.65"/></svg>
                        <input type="text" placeholder="Cari transaksi..." data-table-filter="recent-table">
                    </div>
                    <a href="peminjaman.php" class="btn btn-secondary btn-sm">Lihat Semua</a>
                </div>
            </div>
            <div class="table-wrapper">
                <table id="recent-table">
                    <thead>
                        <tr>
                            <th>ID</th>
                            <th>Mahasiswa</th>
                            <th>Kelas / MK</th>
                            <th>Dosen Pengampu</th>
                            <th>Barang</th>
                            <th>Jml</th>
                            <th>Waktu Pinjam</th>
                            <th>Kembali Real</th>
                            <th>Status</th>
                            <th>Detail</th>
                        </tr>
                    </thead>
                    <tbody>
                        <?php if ($recent && mysqli_num_rows($recent) > 0): ?>
                            <?php while ($row = mysqli_fetch_assoc($recent)): ?>
                                <?php $is_borrowed = ($row['status'] === 'dipinjam'); ?>
                                <tr data-filter-row>
                                    <td class="mono cell-strong">#<?php echo htmlspecialchars($row['id_pinjam']); ?></td>
                                    <td>
                                        <div class="cell-strong"><?php echo htmlspecialchars($row['nama_mhs']); ?></div>
                                        <div class="cell-muted mono"><?php echo htmlspecialchars($row['nim']); ?></div>
                                    </td>
                                    <td><?php echo htmlspecialchars($row['kelas_mk']); ?></td>
                                    <td><?php echo htmlspecialchars($row['nama_dosen']); ?></td>
                                    <td class="cell-strong"><?php echo htmlspecialchars($row['nama_barang']); ?></td>
                                    <td class="mono"><?php echo (int)$row['jumlah']; ?></td>
                                    <td class="mono cell-muted"><?php echo htmlspecialchars($row['tgl_pinjam']); ?></td>
                                    <td class="mono cell-muted"><?php echo $row['tgl_kembali_real'] ? htmlspecialchars($row['tgl_kembali_real']) : '—'; ?></td>
                                    <td>
                                        <span class="status-badge <?php echo $is_borrowed ? 'status-borrowed' : 'status-returned'; ?>">
                                            <span class="status-dot"></span>
                                            <?php echo strtoupper(htmlspecialchars($row['status'])); ?>
                                        </span>
                                    </td>
                                    <td>
                                        <a href="detail_transaksi.php?id=<?php echo (int)$row['id_pinjam']; ?>" class="action-link primary">
                                            Lihat
                                        </a>
                                    </td>
                                </tr>
                            <?php endwhile; ?>
                            <tr data-empty-search style="display:none;">
                                <td colspan="10">
                                    <div class="empty-state">
                                        <p>Tidak ada transaksi yang cocok dengan pencarian Anda.</p>
                                    </div>
                                </td>
                            </tr>
                        <?php else: ?>
                            <tr>
                                <td colspan="10">
                                    <div class="empty-state">
                                        <p>Belum ada transaksi peminjaman yang tercatat.</p>
                                    </div>
                                </td>
                            </tr>
                        <?php endif; ?>
                    </tbody>
                </table>
            </div>
        </section>

        <!-- EXPORT LAPORAN – EXCEL -->
        <section class="card">
            <div class="card-header">
                <div class="card-title-group">
                    <div class="card-icon" style="background: var(--success-bg); color: var(--success);">
                        <svg viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2" stroke-linecap="round" stroke-linejoin="round"><path d="M21 15v4a2 2 0 0 1-2 2H5a2 2 0 0 1-2-2v-4"/><polyline points="7 10 12 15 17 10"/><line x1="12" y1="15" x2="12" y2="3"/></svg>
                    </div>
                    <div>
                        <h2 class="card-title">Export Laporan Transaksi (Excel)</h2>
                        <p class="card-desc">Unduh rekapitulasi peminjaman dalam format spreadsheet (.xls).</p>
                    </div>
                </div>
            </div>
            <div class="card-body">
                <div class="export-grid">
                    <!-- KIRI: EXPORT PER TANGGAL -->
                    <div class="export-card">
                        <div class="export-card-head">
                            <div class="export-badge-icon">
                                <svg viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2" stroke-linecap="round" stroke-linejoin="round"><rect x="3" y="4" width="18" height="18" rx="2" ry="2"/><line x1="16" y1="2" x2="16" y2="6"/><line x1="8" y1="2" x2="8" y2="6"/><line x1="3" y1="10" x2="21" y2="10"/></svg>
                            </div>
                            <div>
                                <h4>Export Per Rentang Tanggal</h4>
                                <p>Pilih tanggal awal dan tanggal akhir transaksi.</p>
                            </div>
                        </div>

                        <form method="get" action="export_transaksi_excel.php">
                            <input type="hidden" name="mode" value="range">
                            <div class="export-form-row">
                                <div class="form-group">
                                    <label for="export-start">Dari Tanggal</label>
                                    <input type="date" id="export-start" name="start" required>
                                </div>
                                <div class="form-group">
                                    <label for="export-end">Sampai Tanggal</label>
                                    <input type="date" id="export-end" name="end" required>
                                </div>
                            </div>
                            <div style="margin-top:14px;">
                                <button type="submit" class="btn btn-success" style="width:100%;">
                                    <svg viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2" stroke-linecap="round" stroke-linejoin="round"><path d="M21 15v4a2 2 0 0 1-2 2H5a2 2 0 0 1-2-2v-4"/><polyline points="7 10 12 15 17 10"/><line x1="12" y1="15" x2="12" y2="3"/></svg>
                                    Download Excel (Per Tanggal)
                                </button>
                            </div>
                        </form>
                    </div>

                    <!-- KANAN: EXPORT BULANAN -->
                    <div class="export-card">
                        <div class="export-card-head">
                            <div class="export-badge-icon">
                                <svg viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2" stroke-linecap="round" stroke-linejoin="round"><path d="M14 2H6a2 2 0 0 0-2 2v16a2 2 0 0 0 2 2h12a2 2 0 0 0 2-2V8z"/><polyline points="14 2 14 8 20 8"/><path d="M8 13h2"/><path d="M8 17h2"/><path d="M14 13h2"/><path d="M14 17h2"/></svg>
                            </div>
                            <div>
                                <h4>Laporan Bulanan Otomatis</h4>
                                <p>Ekspor seluruh transaksi pada bulan tertentu.</p>
                            </div>
                        </div>

                        <form method="get" action="export_transaksi_excel.php">
                            <input type="hidden" name="mode" value="month">
                            <div class="form-group">
                                <label for="export-month">Pilih Bulan &amp; Tahun</label>
                                <input type="month" id="export-month" name="bulan" required>
                            </div>
                            <div style="margin-top:14px;">
                                <button type="submit" class="btn btn-primary" style="width:100%;">
                                    <svg viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2" stroke-linecap="round" stroke-linejoin="round"><path d="M21 15v4a2 2 0 0 1-2 2H5a2 2 0 0 1-2-2v-4"/><polyline points="7 10 12 15 17 10"/><line x1="12" y1="15" x2="12" y2="3"/></svg>
                                    Download Excel (Bulanan)
                                </button>
                            </div>
                        </form>
                    </div>
                </div>
            </div>
        </section>

    <?php else: ?>

        <div class="alert alert-info">
            <svg viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2" stroke-linecap="round" stroke-linejoin="round"><circle cx="12" cy="12" r="10"/><line x1="12" y1="16" x2="12" y2="12"/><line x1="12" y1="8" x2="12.01" y2="8"/></svg>
            <span>
                Anda login sebagai <strong>Mahasiswa</strong>. Silakan buka menu <strong>Peminjaman &amp; Pengembalian</strong> untuk mengajukan peminjaman barang baru atau mengonfirmasi pengembalian barang.
            </span>
        </div>

    <?php endif; ?>

</main>

<?php render_footer($role === 'admin' ? 'Dashboard Administrator' : 'Portal Peminjam'); ?>
