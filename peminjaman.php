<?php
require 'auth.php';
require 'koneksi.php';
require __DIR__ . '/includes/layout.php';

$role     = $_SESSION['role'] ?? 'mahasiswa';
$is_admin = ($role === 'admin');
$user_nim = $_SESSION['nim'] ?? null;

// Ambil list mahasiswa & barang (untuk admin)
$mhs_list = mysqli_query($conn, "SELECT * FROM mahasiswa ORDER BY nim");
$brg_list = mysqli_query($conn, "SELECT * FROM barang ORDER BY nama_barang");

$error = "";

/*
 |--------------------------------------
 | PROSES PENGEMBALIAN BARANG
 |--------------------------------------
*/
if (isset($_GET['kembali'])) {
    $id_pinjam = (int)$_GET['kembali'];

    if ($is_admin) {
        $where_extra = "";
    } else {
        $nim_safe    = mysqli_real_escape_string($conn, $user_nim);
        $where_extra = " AND nim = '$nim_safe'";
    }

    mysqli_query($conn,
        "UPDATE peminjaman
         SET status = 'dikembalikan',
             tgl_kembali_real = NOW()
         WHERE id_pinjam = $id_pinjam $where_extra"
    );

    header("Location: peminjaman.php");
    exit;
}

/*
 |--------------------------------------
 | SIMPAN PEMINJAMAN BARU
 |--------------------------------------
*/
if (isset($_POST['simpan'])) {

    if ($is_admin) {
        $nim = trim($_POST['nim'] ?? '');
    } else {
        $nim = $user_nim;
    }

    $id_barang   = (int)($_POST['id_barang'] ?? 0);
    $jumlah      = (int)($_POST['jumlah'] ?? 0);
    $kelas_mk    = trim($_POST['kelas_mk'] ?? '');
    $nama_dosen  = trim($_POST['nama_dosen'] ?? '');
    $keterangan  = trim($_POST['keterangan'] ?? '');

    if ($nim === '' || !$id_barang || $jumlah <= 0) {
        $error = "NIM / Barang / Jumlah tidak boleh kosong.";
    } elseif ($kelas_mk === '' || $nama_dosen === '') {
        $error = "Kelas/MK dan Dosen Pengampu wajib diisi.";
    } else {

        // Cek apakah NIM ada di tabel mahasiswa
        $nim_safe = mysqli_real_escape_string($conn, $nim);
        $cek_mhs  = mysqli_query($conn,
            "SELECT nim, nama FROM mahasiswa WHERE nim = '$nim_safe' LIMIT 1"
        );
        $mhs = mysqli_fetch_assoc($cek_mhs);
        if (!$mhs) {
            $error = "NIM tidak terdaftar sebagai mahasiswa. Hubungi Administrator.";
        } else {

            // Cek stok barang
            $q_barang = mysqli_query($conn,
                "SELECT id_barang, nama_barang, stok
                 FROM barang
                 WHERE id_barang = $id_barang
                 LIMIT 1"
            );
            $data_barang = mysqli_fetch_assoc($q_barang);

            if (!$data_barang) {
                $error = "Barang tidak ditemukan.";
            } else {
                $stok_total = (int)$data_barang['stok'];
                $nama_brg   = $data_barang['nama_barang'];

                // Hitung total yang sedang dipinjam
                $q_dipinjam = mysqli_query($conn,
                    "SELECT COALESCE(SUM(jumlah),0) AS total_dipinjam
                     FROM peminjaman
                     WHERE id_barang = $id_barang AND status = 'dipinjam'"
                );
                $data_pinjam     = mysqli_fetch_assoc($q_dipinjam);
                $sedang_dipinjam = (int)$data_pinjam['total_dipinjam'];

                $tersedia = $stok_total - $sedang_dipinjam;

                if ($tersedia <= 0) {
                    $error = "Stok \"$nama_brg\" habis. Semua unit sedang dipinjam.";
                } elseif ($jumlah > $tersedia) {
                    $error = "Stok \"$nama_brg\" tidak mencukupi. Tersedia hanya $tersedia dari $stok_total unit (sedang dipinjam $sedang_dipinjam unit).";
                } else {
                    // Stok cukup → simpan peminjaman
                    $kelas_safe   = mysqli_real_escape_string($conn, $kelas_mk);
                    $dosen_safe   = mysqli_real_escape_string($conn, $nama_dosen);
                    $ket_safe     = mysqli_real_escape_string($conn, $keterangan);

                    mysqli_query($conn,
                        "INSERT INTO peminjaman
                         (nim, kelas_mk, nama_dosen, id_barang, jumlah, tgl_pinjam, tgl_kembali_rencana, status, keterangan)
                         VALUES (
                            '$nim_safe',
                            '$kelas_safe',
                            '$dosen_safe',
                            $id_barang,
                            $jumlah,
                            NOW(),
                            DATE_ADD(NOW(), INTERVAL 1 DAY),
                            'dipinjam',
                            '$ket_safe'
                         )"
                    );

                    header("Location: peminjaman.php");
                    exit;
                }
            }
        }
    }
}

/*
 |--------------------------------------
 | QUERY RIWAYAT PEMINJAMAN
 |--------------------------------------
*/
if ($is_admin) {
    $sql = "SELECT
                p.*,
                m.nama AS nama_mhs,
                b.nama_barang
            FROM peminjaman p
            JOIN mahasiswa m ON p.nim = m.nim
            JOIN barang b    ON p.id_barang = b.id_barang
            ORDER BY p.tgl_pinjam DESC, p.id_pinjam DESC";
} else {
    $nim_safe = mysqli_real_escape_string($conn, $user_nim);
    $sql = "SELECT
                p.*,
                m.nama AS nama_mhs,
                b.nama_barang
            FROM peminjaman p
            JOIN mahasiswa m ON p.nim = m.nim
            JOIN barang b    ON p.id_barang = b.id_barang
            WHERE p.nim = '$nim_safe'
            ORDER BY p.tgl_pinjam DESC, p.id_pinjam DESC";
}
$result = mysqli_query($conn, $sql);
$total_riwayat = $result ? mysqli_num_rows($result) : 0;

/*
 |--------------------------------------
 | INFO MAHASISWA LOGIN
 |--------------------------------------
*/
$mhs_login = null;
if (!$is_admin && $user_nim) {
    $qm = mysqli_query($conn,
        "SELECT nim, nama, prodi, no_hp
         FROM mahasiswa
         WHERE nim = '".mysqli_real_escape_string($conn, $user_nim)."'
         LIMIT 1"
    );
    $mhs_login = mysqli_fetch_assoc($qm);
}

render_head('Peminjaman & Pengembalian • DLSB FIFO');
render_topbar('peminjaman');
?>

<main class="page-shell">

    <div class="page-header">
        <div>
            <div class="page-eyebrow">Sirkulasi Barang</div>
            <h1 class="page-title">Peminjaman &amp; Pengembalian Barang</h1>
            <p class="page-subtitle">
                <?php if ($is_admin): ?>
                    Kelola seluruh transaksi peminjaman &amp; pengembalian barang dengan kontrol ketersediaan stok.
                <?php else: ?>
                    Ajukan peminjaman barang praktikum dan konfirmasi pengembalian barang yang Anda pinjam.
                <?php endif; ?>
            </p>
        </div>
        <div class="page-actions">
            <a href="index.php" class="btn btn-secondary">← Kembali ke Dashboard</a>
        </div>
    </div>

    <?php if ($error): ?>
        <div class="alert alert-error">
            <svg viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2" stroke-linecap="round" stroke-linejoin="round"><circle cx="12" cy="12" r="10"/><line x1="12" y1="8" x2="12" y2="12"/><line x1="12" y1="16" x2="12.01" y2="16"/></svg>
            <span><?php echo htmlspecialchars($error); ?></span>
        </div>
    <?php endif; ?>

    <?php if (isset($_GET['reset']) && $_GET['reset'] === 'ok'): ?>
        <div class="alert alert-success">
            <svg viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2" stroke-linecap="round" stroke-linejoin="round"><path d="M22 11.08V12a10 10 0 1 1-5.93-9.14"/><polyline points="22 4 12 14.01 9 11.01"/></svg>
            <span>Seluruh data transaksi peminjaman berhasil direset.</span>
        </div>
    <?php endif; ?>

    <!-- FORM PEMINJAMAN -->
    <section class="card">
        <div class="card-header">
            <div class="card-title-group">
                <div class="card-icon">
                    <svg viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2" stroke-linecap="round" stroke-linejoin="round"><path d="M12 5v14"/><path d="M5 12h14"/></svg>
                </div>
                <div>
                    <h2 class="card-title">Form Peminjaman Barang</h2>
                    <p class="card-desc">Stok akan divalidasi otomatis terhadap unit yang sedang dipinjam.</p>
                </div>
            </div>
        </div>
        <div class="card-body">
            <form method="post">
                <div class="form-grid">
                    <div class="form-group">
                        <label for="pinjam-mhs">Mahasiswa <span class="required-mark">*</span></label>
                        <?php if ($is_admin): ?>
                            <select id="pinjam-mhs" name="nim" required>
                                <option value="">-- Pilih Mahasiswa --</option>
                                <?php
                                mysqli_data_seek($mhs_list, 0);
                                while ($m = mysqli_fetch_assoc($mhs_list)) {
                                    echo "<option value='".htmlspecialchars($m['nim'], ENT_QUOTES)."'>".htmlspecialchars($m['nim']." - ".$m['nama'])."</option>";
                                }
                                ?>
                            </select>
                        <?php else: ?>
                            <input type="text" id="pinjam-mhs" disabled
                                   value="<?php
                                       echo htmlspecialchars($mhs_login
                                           ? ($mhs_login['nim'].' - '.$mhs_login['nama'])
                                           : $user_nim);
                                   ?>">
                        <?php endif; ?>
                    </div>

                    <div class="form-group">
                        <label for="pinjam-barang">Barang <span class="required-mark">*</span></label>
                        <select id="pinjam-barang" name="id_barang" required>
                            <option value="">-- Pilih Barang --</option>
                            <?php
                            mysqli_data_seek($brg_list, 0);
                            while ($b = mysqli_fetch_assoc($brg_list)) {
                                echo "<option value='".(int)$b['id_barang']."'>[".htmlspecialchars($b['kode_barang'])."] ".htmlspecialchars($b['nama_barang'])."</option>";
                            }
                            ?>
                        </select>
                    </div>

                    <div class="form-group">
                        <label for="pinjam-jumlah">Jumlah <span class="required-mark">*</span></label>
                        <input type="number" id="pinjam-jumlah" name="jumlah" min="1" placeholder="Minimal 1 unit" required>
                    </div>

                    <div class="form-group">
                        <label for="pinjam-kelas">Kelas / Mata Kuliah <span class="required-mark">*</span></label>
                        <input type="text" id="pinjam-kelas" name="kelas_mk" placeholder="Contoh: TI A6 / Praktikum RPL" required>
                    </div>

                    <div class="form-group">
                        <label for="pinjam-dosen">Dosen Pengampu <span class="required-mark">*</span></label>
                        <input type="text" id="pinjam-dosen" name="nama_dosen" placeholder="Contoh: Bapak/Ibu ..." required>
                    </div>

                    <div class="form-group">
                        <label for="pinjam-ket">Keterangan (opsional)</label>
                        <input type="text" id="pinjam-ket" name="keterangan" placeholder="Keperluan praktikum / kegiatan">
                    </div>
                </div>

                <div class="form-actions">
                    <button type="submit" name="simpan" class="btn btn-primary">
                        <svg viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2" stroke-linecap="round" stroke-linejoin="round"><path d="M19 21H5a2 2 0 0 1-2-2V5a2 2 0 0 1 2-2h11l5 5v11a2 2 0 0 1-2 2z"/><polyline points="17 21 17 13 7 13 7 21"/><polyline points="7 3 7 8 15 8"/></svg>
                        Simpan Peminjaman
                    </button>
                </div>
            </form>
        </div>
    </section>

    <!-- RIWAYAT PEMINJAMAN -->
    <section class="card">
        <div class="card-header">
            <div class="card-title-group">
                <div class="card-icon">
                    <svg viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2" stroke-linecap="round" stroke-linejoin="round"><circle cx="12" cy="12" r="10"/><polyline points="12 6 12 12 16 14"/></svg>
                </div>
                <div>
                    <h2 class="card-title">Riwayat Peminjaman (<?php echo $total_riwayat; ?>)</h2>
                    <p class="card-desc">Daftar seluruh catatan peminjaman dan status pengembalian.</p>
                </div>
            </div>
            <div class="search-box">
                <svg viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2" stroke-linecap="round" stroke-linejoin="round"><circle cx="11" cy="11" r="8"/><line x1="21" y1="21" x2="16.65" y2="16.65"/></svg>
                <input type="text" placeholder="Cari mahasiswa, barang, status..." data-table-filter="peminjaman-table">
            </div>
        </div>
        <div class="table-wrapper">
            <table id="peminjaman-table">
                <thead>
                    <tr>
                        <th>ID</th>
                        <th>Mahasiswa</th>
                        <th>Kelas / MK</th>
                        <th>Dosen Pengampu</th>
                        <th>Barang</th>
                        <th>Jml</th>
                        <th>Waktu Pinjam</th>
                        <th>Waktu Kembali</th>
                        <th>Status</th>
                        <th>Keterangan</th>
                        <th>Aksi</th>
                    </tr>
                </thead>
                <tbody>
                    <?php if ($total_riwayat > 0): ?>
                        <?php while ($row = mysqli_fetch_assoc($result)): ?>
                            <?php $is_borrowed = ($row['status'] === 'dipinjam'); ?>
                            <tr data-filter-row>
                                <td class="mono cell-strong">#<?php echo (int)$row['id_pinjam']; ?></td>
                                <td>
                                    <div class="cell-strong"><?php echo htmlspecialchars($row['nama_mhs']); ?></div>
                                    <?php if ($is_admin): ?>
                                        <div class="cell-muted mono"><?php echo htmlspecialchars($row['nim']); ?></div>
                                    <?php endif; ?>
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
                                <td class="cell-muted"><?php echo $row['keterangan'] ? htmlspecialchars($row['keterangan']) : '—'; ?></td>
                                <td>
                                    <div class="action-group">
                                        <a href="detail_transaksi.php?id=<?php echo (int)$row['id_pinjam']; ?>" class="action-link">
                                            Detail
                                        </a>
                                        <?php if ($is_borrowed): ?>
                                            <a href="peminjaman.php?kembali=<?php echo (int)$row['id_pinjam']; ?>"
                                               class="action-link success"
                                               onclick="return confirm('Konfirmasi pengembalian barang?')">
                                               Kembalikan
                                            </a>
                                        <?php endif; ?>
                                    </div>
                                </td>
                            </tr>
                        <?php endwhile; ?>
                        <tr data-empty-search style="display:none;">
                            <td colspan="11">
                                <div class="empty-state">
                                    <p>Transaksi yang dicari tidak ditemukan.</p>
                                </div>
                            </td>
                        </tr>
                    <?php else: ?>
                        <tr>
                            <td colspan="11">
                                <div class="empty-state">
                                    <p>Belum ada riwayat peminjaman barang.</p>
                                </div>
                            </td>
                        </tr>
                    <?php endif; ?>
                </tbody>
            </table>
        </div>
    </section>

</main>

<?php render_footer('Modul Peminjaman & Pengembalian'); ?>
