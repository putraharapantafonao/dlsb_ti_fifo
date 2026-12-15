<?php
require 'auth.php';
require 'koneksi.php';
require __DIR__ . '/includes/layout.php';

$role = $_SESSION['role'] ?? 'mahasiswa';
if ($role !== 'admin') {
    header("Location: index.php");
    exit;
}

$nama_admin = $_SESSION['nama'] ?? 'Administrator';
$err  = '';
$msg  = '';

/*
 |--------------------------------------
 | HAPUS MAHASISWA
 |--------------------------------------
*/
if (isset($_GET['hapus'])) {
    $nim_hapus = $_GET['hapus'];
    $nim_safe  = mysqli_real_escape_string($conn, $nim_hapus);

    // Hapus juga riwayat peminjaman miliknya (opsional)
    mysqli_query($conn, "DELETE FROM peminjaman WHERE nim = '$nim_safe'");
    mysqli_query($conn, "DELETE FROM mahasiswa WHERE nim = '$nim_safe'");

    $msg = "Data mahasiswa dengan NIM $nim_hapus telah dihapus.";
}

/*
 |--------------------------------------
 | RESET PASSWORD -> JADI NIM
 |--------------------------------------
*/
if (isset($_GET['reset'])) {
    $nim_reset = $_GET['reset'];
    $nim_safe  = mysqli_real_escape_string($conn, $nim_reset);

    $cek = mysqli_query($conn, "SELECT nim FROM mahasiswa WHERE nim = '$nim_safe' LIMIT 1");
    if ($row = mysqli_fetch_assoc($cek)) {
        $password_baru = $nim_reset; // password baru = NIM
        $hash          = password_hash($password_baru, PASSWORD_DEFAULT);

        $hash_safe   = mysqli_real_escape_string($conn, $hash);
        $plain_safe  = mysqli_real_escape_string($conn, $password_baru);

        mysqli_query($conn,
            "UPDATE mahasiswa
             SET password = '$hash_safe',
                 password_text = '$plain_safe'
             WHERE nim = '$nim_safe'
             LIMIT 1"
        );

        $msg = "Password mahasiswa dengan NIM $nim_reset telah di-reset menjadi NIM ( $nim_reset ).";
    } else {
        $err = "NIM yang akan di-reset tidak ditemukan.";
    }
}

/*
 |--------------------------------------
 | UPDATE PASSWORD DARI TABEL
 |--------------------------------------
*/
if ($_SERVER['REQUEST_METHOD'] === 'POST' && isset($_POST['update_password'])) {
    $nim_upd       = trim($_POST['nim'] ?? '');
    $password_baru = trim($_POST['password_baru'] ?? '');

    if ($nim_upd === '' || $password_baru === '') {
        $err = "NIM dan Password baru harus diisi untuk update.";
    } else {
        $nim_safe  = mysqli_real_escape_string($conn, $nim_upd);
        $cek = mysqli_query($conn, "SELECT nim FROM mahasiswa WHERE nim = '$nim_safe' LIMIT 1");

        if (!mysqli_fetch_assoc($cek)) {
            $err = "NIM yang akan diubah password-nya tidak ditemukan.";
        } else {
            $hash        = password_hash($password_baru, PASSWORD_DEFAULT);
            $hash_safe   = mysqli_real_escape_string($conn, $hash);
            $plain_safe  = mysqli_real_escape_string($conn, $password_baru);

            mysqli_query($conn,
                "UPDATE mahasiswa
                 SET password = '$hash_safe',
                     password_text = '$plain_safe'
                 WHERE nim = '$nim_safe'
                 LIMIT 1"
            );

            $msg = "Password mahasiswa dengan NIM $nim_upd berhasil diupdate.";
        }
    }
}

/*
 |--------------------------------------
 | TAMBAH MAHASISWA BARU
 |--------------------------------------
*/
if ($_SERVER['REQUEST_METHOD'] === 'POST' && isset($_POST['tambah'])) {
    $nim      = trim($_POST['nim'] ?? '');
    $nama     = trim($_POST['nama'] ?? '');
    $password = trim($_POST['password'] ?? '');
    $prodi    = trim($_POST['prodi'] ?? '');
    $no_hp    = trim($_POST['no_hp'] ?? '');

    if ($nim === '' || $nama === '' || $password === '') {
        $err = "NIM, Nama, dan Password wajib diisi.";
    } else {
        $nim_safe = mysqli_real_escape_string($conn, $nim);

        // Cek apakah NIM sudah ada
        $cek = mysqli_query($conn, "SELECT nim FROM mahasiswa WHERE nim = '$nim_safe' LIMIT 1");
        if (mysqli_fetch_assoc($cek)) {
            $err = "NIM sudah terdaftar. Silakan gunakan NIM lain atau hapus data lama.";
        } else {
            $password_hash = password_hash($password, PASSWORD_DEFAULT);

            $nama_safe  = mysqli_real_escape_string($conn, $nama);
            $prodi_safe = mysqli_real_escape_string($conn, $prodi);
            $nohp_safe  = mysqli_real_escape_string($conn, $no_hp);
            $hash_safe  = mysqli_real_escape_string($conn, $password_hash);
            $plain_safe = mysqli_real_escape_string($conn, $password);

            mysqli_query($conn,
                "INSERT INTO mahasiswa (nim, nama, password, password_text, prodi, no_hp)
                 VALUES (
                    '$nim_safe',
                    '$nama_safe',
                    '$hash_safe',
                    '$plain_safe',
                    '$prodi_safe',
                    '$nohp_safe'
                 )"
            );

            $msg = "Mahasiswa dengan NIM $nim berhasil ditambahkan.";
        }
    }
}

/*
 |--------------------------------------
 | AMBIL SEMUA MAHASISWA
 |--------------------------------------
*/
$list = mysqli_query($conn, "SELECT * FROM mahasiswa ORDER BY nim ASC");
$total_mhs = $list ? mysqli_num_rows($list) : 0;

render_head('Data Mahasiswa • DLSB FIFO');
render_topbar('mahasiswa');
?>

<main class="page-shell">

    <div class="page-header">
        <div>
            <div class="page-eyebrow">Manajemen Akun</div>
            <h1 class="page-title">Data Mahasiswa Peminjam</h1>
            <p class="page-subtitle">Daftarkan mahasiswa baru, kelola kredensial login, atau reset password ke NIM default.</p>
        </div>
        <div class="page-actions">
            <a href="index.php" class="btn btn-secondary">← Kembali ke Dashboard</a>
        </div>
    </div>

    <!-- NOTIFIKASI -->
    <?php if ($err): ?>
        <div class="alert alert-error">
            <svg viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2" stroke-linecap="round" stroke-linejoin="round"><circle cx="12" cy="12" r="10"/><line x1="12" y1="8" x2="12" y2="12"/><line x1="12" y1="16" x2="12.01" y2="16"/></svg>
            <span><?php echo htmlspecialchars($err); ?></span>
        </div>
    <?php endif; ?>

    <?php if ($msg && !$err): ?>
        <div class="alert alert-success">
            <svg viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2" stroke-linecap="round" stroke-linejoin="round"><path d="M22 11.08V12a10 10 0 1 1-5.93-9.14"/><polyline points="22 4 12 14.01 9 11.01"/></svg>
            <span><?php echo htmlspecialchars($msg); ?></span>
        </div>
    <?php endif; ?>

    <!-- FORM TAMBAH MAHASISWA -->
    <section class="card">
        <div class="card-header">
            <div class="card-title-group">
                <div class="card-icon">
                    <svg viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2" stroke-linecap="round" stroke-linejoin="round"><path d="M16 21v-2a4 4 0 0 0-4-4H5a4 4 0 0 0-4 4v2"/><circle cx="8.5" cy="7" r="4"/><line x1="20" y1="8" x2="20" y2="14"/><line x1="23" y1="11" x2="17" y2="11"/></svg>
                </div>
                <div>
                    <h2 class="card-title">Tambah Mahasiswa Baru</h2>
                    <p class="card-desc">Lengkapi biodata dan kredensial akses login mahasiswa.</p>
                </div>
            </div>
        </div>
        <div class="card-body">
            <form method="post">
                <input type="hidden" name="tambah" value="1">
                <div class="form-grid">
                    <div class="form-group">
                        <label for="mhs-nim">NIM Mahasiswa <span class="required-mark">*</span></label>
                        <input type="text" id="mhs-nim" name="nim" placeholder="Contoh: 240170030" required>
                    </div>

                    <div class="form-group">
                        <label for="mhs-nama">Nama Mahasiswa <span class="required-mark">*</span></label>
                        <input type="text" id="mhs-nama" name="nama" placeholder="Nama lengkap sesuai KTM" required>
                    </div>

                    <div class="form-group">
                        <label for="mhs-pass">Password Login <span class="required-mark">*</span></label>
                        <div class="input-password-wrap">
                            <input type="password" id="mhs-pass" name="password" placeholder="Password akun mahasiswa" required>
                            <button type="button" class="toggle-pass-btn" data-toggle-password="mhs-pass" aria-label="Lihat password">
                                <svg width="16" height="16" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2" stroke-linecap="round" stroke-linejoin="round"><path d="M1 12s4-8 11-8 11 8 11 8-4 8-11 8-11-8-11-8z"/><circle cx="12" cy="12" r="3"/></svg>
                            </button>
                        </div>
                    </div>

                    <div class="form-group">
                        <label for="mhs-prodi">Program Studi</label>
                        <input type="text" id="mhs-prodi" name="prodi" placeholder="Contoh: S1 Teknik Informatika">
                    </div>

                    <div class="form-group span-2">
                        <label for="mhs-hp">Nomor HP / WhatsApp</label>
                        <input type="text" id="mhs-hp" name="no_hp" placeholder="08xxxxxxxxxx">
                    </div>
                </div>

                <div class="form-actions">
                    <button type="submit" class="btn btn-primary">
                        <svg viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2" stroke-linecap="round" stroke-linejoin="round"><path d="M19 21H5a2 2 0 0 1-2-2V5a2 2 0 0 1 2-2h11l5 5v11a2 2 0 0 1-2 2z"/><polyline points="17 21 17 13 7 13 7 21"/><polyline points="7 3 7 8 15 8"/></svg>
                        Simpan Mahasiswa
                    </button>
                </div>
            </form>
        </div>
    </section>

    <!-- TABEL DAFTAR MAHASISWA -->
    <section class="card">
        <div class="card-header">
            <div class="card-title-group">
                <div class="card-icon">
                    <svg viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2" stroke-linecap="round" stroke-linejoin="round"><path d="M17 21v-2a4 4 0 0 0-4-4H5a4 4 0 0 0-4 4v2"/><circle cx="9" cy="7" r="4"/><path d="M23 21v-2a4 4 0 0 0-3-3.87"/><path d="M16 3.13a4 4 0 0 1 0 7.75"/></svg>
                </div>
                <div>
                    <h2 class="card-title">Daftar Mahasiswa Terdaftar (<?php echo $total_mhs; ?>)</h2>
                    <p class="card-desc">Ubah password langsung pada baris tabel atau reset ke NIM.</p>
                </div>
            </div>
            <div class="search-box">
                <svg viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2" stroke-linecap="round" stroke-linejoin="round"><circle cx="11" cy="11" r="8"/><line x1="21" y1="21" x2="16.65" y2="16.65"/></svg>
                <input type="text" placeholder="Cari NIM, nama, prodi..." data-table-filter="mahasiswa-table">
            </div>
        </div>
        <div class="table-wrapper">
            <table id="mahasiswa-table">
                <thead>
                    <tr>
                        <th>NIM</th>
                        <th>Nama Mahasiswa</th>
                        <th>Program Studi</th>
                        <th>No. HP</th>
                        <th>Password (Teks)</th>
                        <th>Aksi</th>
                    </tr>
                </thead>
                <tbody>
                    <?php if ($total_mhs > 0): ?>
                        <?php while ($m = mysqli_fetch_assoc($list)): ?>
                            <tr data-filter-row>
                                <td class="mono cell-strong"><?php echo htmlspecialchars($m['nim']); ?></td>
                                <td class="cell-strong"><?php echo htmlspecialchars($m['nama']); ?></td>
                                <td><?php echo $m['prodi'] ? htmlspecialchars($m['prodi']) : '—'; ?></td>
                                <td class="mono cell-muted"><?php echo $m['no_hp'] ? htmlspecialchars($m['no_hp']) : '—'; ?></td>

                                <!-- FORM EDIT PASSWORD LANGSUNG DI TABEL -->
                                <td>
                                    <form method="post" class="inline-form">
                                        <input type="hidden" name="update_password" value="1">
                                        <input type="hidden" name="nim" value="<?php echo htmlspecialchars($m['nim']); ?>">
                                        <input type="text"
                                               name="password_baru"
                                               class="inline-input"
                                               value="<?php echo htmlspecialchars($m['password_text']); ?>"
                                               aria-label="Password baru untuk <?php echo htmlspecialchars($m['nim']); ?>">
                                        <button type="submit" class="btn btn-secondary btn-sm">Simpan</button>
                                    </form>
                                </td>

                                <td>
                                    <div class="action-group">
                                        <a href="mahasiswa.php?reset=<?php echo urlencode($m['nim']); ?>"
                                           class="action-link primary"
                                           onclick="return confirm('Reset password mahasiswa ini menjadi NIM (<?php echo htmlspecialchars($m['nim'], ENT_QUOTES); ?>)?')">
                                            Reset
                                        </a>
                                        <a href="mahasiswa.php?hapus=<?php echo urlencode($m['nim']); ?>"
                                           class="action-link danger"
                                           onclick="return confirm('Hapus mahasiswa ini beserta riwayat peminjamannya?')">
                                            Hapus
                                        </a>
                                    </div>
                                </td>
                            </tr>
                        <?php endwhile; ?>
                        <tr data-empty-search style="display:none;">
                            <td colspan="6">
                                <div class="empty-state">
                                    <p>Data mahasiswa tidak ditemukan.</p>
                                </div>
                            </td>
                        </tr>
                    <?php else: ?>
                        <tr>
                            <td colspan="6">
                                <div class="empty-state">
                                    <p>Belum ada mahasiswa terdaftar.</p>
                                </div>
                            </td>
                        </tr>
                    <?php endif; ?>
                </tbody>
            </table>
        </div>
    </section>

</main>

<?php render_footer('Modul Data Mahasiswa'); ?>
