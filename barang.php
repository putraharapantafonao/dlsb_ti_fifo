<?php
require 'auth.php';
include 'koneksi.php';
require __DIR__ . '/includes/layout.php';

// hapus
if (isset($_GET['hapus'])) {
    $id_barang = (int)$_GET['hapus'];
    mysqli_query($conn, "DELETE FROM peminjaman WHERE id_barang = $id_barang");
    mysqli_query($conn, "DELETE FROM barang WHERE id_barang = $id_barang");
    header("Location: barang.php");
    exit;
}

// simpan
if (isset($_POST['simpan'])) {
    $mode        = $_POST['mode'];
    $kode        = $_POST['kode_barang'];
    $nama        = $_POST['nama_barang'];
    $kategori    = $_POST['kategori'];
    $lokasi      = $_POST['lokasi'];
    $stok        = (int)$_POST['stok'];
    $satuan      = $_POST['satuan'];

    if ($mode == 'tambah') {
        mysqli_query($conn, "INSERT INTO barang
            (kode_barang, nama_barang, kategori, lokasi, stok, satuan)
            VALUES('$kode','$nama','$kategori','$lokasi',$stok,'$satuan')");
    } else {
        $id_lama = (int)$_POST['id_lama'];
        mysqli_query($conn, "UPDATE barang SET
            kode_barang='$kode',
            nama_barang='$nama',
            kategori='$kategori',
            lokasi='$lokasi',
            stok=$stok,
            satuan='$satuan'
            WHERE id_barang=$id_lama");
    }
    header("Location: barang.php");
    exit;
}

// edit
$mode = "tambah";
$id_edit = "";
$kode_edit = "";
$nama_edit = "";
$kategori_edit = "";
$lokasi_edit = "";
$stok_edit = "";
$satuan_edit = "";

if (isset($_GET['edit'])) {
    $id_edit = (int)$_GET['edit'];
    $q = mysqli_query($conn, "SELECT * FROM barang WHERE id_barang=$id_edit");
    $data = mysqli_fetch_assoc($q);
    if ($data) {
        $mode = "edit";
        $kode_edit = $data['kode_barang'];
        $nama_edit = $data['nama_barang'];
        $kategori_edit = $data['kategori'];
        $lokasi_edit = $data['lokasi'];
        $stok_edit = $data['stok'];
        $satuan_edit = $data['satuan'];
    }
}

$result = mysqli_query($conn, "SELECT * FROM barang ORDER BY nama_barang");
$total_brg = $result ? mysqli_num_rows($result) : 0;

render_head('Data Barang • DLSB FIFO');
render_topbar('barang');
?>

<main class="page-shell">

    <div class="page-header">
        <div>
            <div class="page-eyebrow">Inventaris Laboratorium</div>
            <h1 class="page-title">Data Barang Inventaris</h1>
            <p class="page-subtitle">Daftar perlengkapan dan perangkat yang dapat dipinjam.</p>
        </div>
        <div class="page-actions">
            <a href="index.php" class="btn btn-secondary">← Kembali ke Dashboard</a>
        </div>
    </div>

    <section class="card <?php echo ($mode === 'edit') ? 'card-highlight' : ''; ?>">
        <div class="card-header">
            <div class="card-title-group">
                <div class="card-icon">
                    <svg viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2" stroke-linecap="round" stroke-linejoin="round"><path d="m7.5 4.27 9 5.15"/><path d="M21 8a2 2 0 0 0-1-1.73l-7-4a2 2 0 0 0-2 0l-7 4A2 2 0 0 0 3 8v8a2 2 0 0 0 1 1.73l7 4a2 2 0 0 0 2 0l7-4A2 2 0 0 0 21 16Z"/><path d="m3.3 7 8.7 5 8.7-5"/><path d="M12 22V12"/></svg>
                </div>
                <div>
                    <h2 class="card-title">
                        <?php echo ($mode === 'edit') ? 'Edit Data Barang #' . htmlspecialchars($id_edit) : 'Tambah Barang Baru'; ?>
                    </h2>
                    <p class="card-desc">
                        <?php echo ($mode === 'edit') ? 'Perbarui informasi barang lalu simpan perubahan.' : 'Masukkan detail kode, nama, lokasi, serta jumlah stok barang.'; ?>
                    </p>
                </div>
            </div>
            <span class="role-chip <?php echo ($mode === 'edit') ? 'mahasiswa' : 'admin'; ?>">
                <?php echo strtoupper($mode); ?>
            </span>
        </div>

        <div class="card-body">
            <form method="post">
                <input type="hidden" name="mode" value="<?php echo htmlspecialchars($mode); ?>">
                <input type="hidden" name="id_lama" value="<?php echo htmlspecialchars($id_edit); ?>">

                <div class="form-grid-3">
                    <div class="form-group">
                        <label for="brg-kode">Kode Barang <span class="required-mark">*</span></label>
                        <input type="text" id="brg-kode" name="kode_barang" placeholder="Contoh: TI-PRJ-01" required value="<?php echo htmlspecialchars($kode_edit); ?>">
                    </div>

                    <div class="form-group span-2">
                        <label for="brg-nama">Nama Barang <span class="required-mark">*</span></label>
                        <input type="text" id="brg-nama" name="nama_barang" placeholder="Contoh: Proyektor Epson EB-X500" required value="<?php echo htmlspecialchars($nama_edit); ?>">
                    </div>

                    <div class="form-group">
                        <label for="brg-kategori">Kategori</label>
                        <input type="text" id="brg-kategori" name="kategori" placeholder="Contoh: Multimedia / Jaringan" value="<?php echo htmlspecialchars($kategori_edit); ?>">
                    </div>

                    <div class="form-group">
                        <label for="brg-lokasi">Lokasi Penyimpanan</label>
                        <input type="text" id="brg-lokasi" name="lokasi" placeholder="Contoh: Lemari Lab 1" value="<?php echo htmlspecialchars($lokasi_edit); ?>">
                    </div>

                    <div class="form-group">
                        <div class="export-form-row">
                            <div class="form-group">
                                <label for="brg-stok">Stok <span class="required-mark">*</span></label>
                                <input type="number" id="brg-stok" name="stok" min="0" required value="<?php echo htmlspecialchars($stok_edit); ?>">
                            </div>
                            <div class="form-group">
                                <label for="brg-satuan">Satuan</label>
                                <input type="text" id="brg-satuan" name="satuan" placeholder="Unit / Pcs" value="<?php echo htmlspecialchars($satuan_edit); ?>">
                            </div>
                        </div>
                    </div>
                </div>

                <div class="form-actions">
                    <button type="submit" name="simpan" class="btn btn-primary">
                        <svg viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2" stroke-linecap="round" stroke-linejoin="round"><path d="M19 21H5a2 2 0 0 1-2-2V5a2 2 0 0 1 2-2h11l5 5v11a2 2 0 0 1-2 2z"/><polyline points="17 21 17 13 7 13 7 21"/><polyline points="7 3 7 8 15 8"/></svg>
                        <?php echo ($mode === 'edit') ? 'Update Barang' : 'Simpan Data'; ?>
                    </button>
                    <?php if ($mode === 'edit'): ?>
                        <a href="barang.php" class="btn btn-secondary">Batal Edit</a>
                    <?php endif; ?>
                </div>
            </form>
        </div>
    </section>

    <section class="card">
        <div class="card-header">
            <div class="card-title-group">
                <div class="card-icon">
                    <svg viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2" stroke-linecap="round" stroke-linejoin="round"><line x1="8" y1="6" x2="21" y2="6"/><line x1="8" y1="12" x2="21" y2="12"/><line x1="8" y1="18" x2="21" y2="18"/><line x1="3" y1="6" x2="3.01" y2="6"/><line x1="3" y1="12" x2="3.01" y2="12"/><line x1="3" y1="18" x2="3.01" y2="18"/></svg>
                </div>
                <div>
                    <h2 class="card-title">Daftar Barang (<?php echo $total_brg; ?>)</h2>
                    <p class="card-desc">Inventaris aktif beserta lokasi dan ketersediaan stok.</p>
                </div>
            </div>
            <div class="search-box">
                <svg viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2" stroke-linecap="round" stroke-linejoin="round"><circle cx="11" cy="11" r="8"/><line x1="21" y1="21" x2="16.65" y2="16.65"/></svg>
                <input type="text" placeholder="Cari kode, nama, lokasi..." data-table-filter="barang-table">
            </div>
        </div>
        <div class="table-wrapper">
            <table id="barang-table">
                <thead>
                    <tr>
                        <th>ID</th>
                        <th>Kode</th>
                        <th>Nama Barang</th>
                        <th>Kategori</th>
                        <th>Lokasi</th>
                        <th>Stok</th>
                        <th>Satuan</th>
                        <th>Aksi</th>
                    </tr>
                </thead>
                <tbody>
                    <?php if ($total_brg > 0): ?>
                        <?php while($row = mysqli_fetch_assoc($result)): ?>
                            <?php
                                $stok_num = (int)$row['stok'];
                                $stok_class = $stok_num <= 0 ? 'empty' : ($stok_num <= 2 ? 'low' : '');
                            ?>
                            <tr data-filter-row>
                                <td class="mono cell-muted">#<?php echo (int)$row['id_barang']; ?></td>
                                <td class="mono cell-strong"><?php echo htmlspecialchars($row['kode_barang']); ?></td>
                                <td class="cell-strong"><?php echo htmlspecialchars($row['nama_barang']); ?></td>
                                <td><?php echo $row['kategori'] ? htmlspecialchars($row['kategori']) : '—'; ?></td>
                                <td><?php echo $row['lokasi'] ? htmlspecialchars($row['lokasi']) : '—'; ?></td>
                                <td>
                                    <span class="stock-pill <?php echo $stok_class; ?>">
                                        <?php echo $stok_num; ?>
                                    </span>
                                </td>
                                <td class="cell-muted"><?php echo $row['satuan'] ? htmlspecialchars($row['satuan']) : '—'; ?></td>
                                <td>
                                    <div class="action-group">
                                        <a href="barang.php?edit=<?php echo (int)$row['id_barang']; ?>" class="action-link primary">Edit</a>
                                        <a href="barang.php?hapus=<?php echo (int)$row['id_barang']; ?>"
                                           class="action-link danger"
                                           onclick="return confirm('Hapus data barang dan histori peminjaman barang ini?')">Hapus</a>
                                    </div>
                                </td>
                            </tr>
                        <?php endwhile; ?>
                        <tr data-empty-search style="display:none;">
                            <td colspan="8">
                                <div class="empty-state">
                                    <p>Barang yang dicari tidak ditemukan.</p>
                                </div>
                            </td>
                        </tr>
                    <?php else: ?>
                        <tr>
                            <td colspan="8">
                                <div class="empty-state">
                                    <p>Belum ada data barang yang terdaftar.</p>
                                </div>
                            </td>
                        </tr>
                    <?php endif; ?>
                </tbody>
            </table>
        </div>
    </section>

</main>

<?php render_footer('Modul Barang'); ?>
