<?php
// includes/layout.php - Shared HTML Head, Topbar Navigation, and Footer Helpers

if (!function_exists('render_head')) {
    function render_head(string $title, string $body_class = ''): void {
        $safe_title = htmlspecialchars($title, ENT_QUOTES, 'UTF-8');
        $safe_class = htmlspecialchars($body_class, ENT_QUOTES, 'UTF-8');
        ?>
<!DOCTYPE html>
<html lang="id">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1">
    <title><?php echo $safe_title; ?></title>
    <link rel="preconnect" href="https://fonts.googleapis.com">
    <link rel="preconnect" href="https://fonts.gstatic.com" crossorigin>
    <link href="https://fonts.googleapis.com/css2?family=JetBrains+Mono:wght@500;600;700&family=Plus+Jakarta+Sans:wght@400;500;600;700;800&display=swap" rel="stylesheet">
    <link rel="stylesheet" href="style.css?v=2">
</head>
<body<?php echo $safe_class ? ' class="' . $safe_class . '"' : ''; ?>>
        <?php
    }
}

if (!function_exists('render_topbar')) {
    function render_topbar(string $active_page = 'index'): void {
        $nama = $_SESSION['nama'] ?? 'User';
        $role = $_SESSION['role'] ?? 'mahasiswa';
        $is_admin = ($role === 'admin');

        // Build 1-2 character avatar initials
        $words = preg_split('/\s+/', trim($nama));
        $initials = '';
        foreach ($words as $w) {
            if ($w !== '') {
                $initials .= strtoupper(substr($w, 0, 1));
            }
            if (strlen($initials) >= 2) break;
        }
        if ($initials === '') $initials = 'U';
        ?>
<header class="topbar">
    <div class="topbar-inner">
        <a href="index.php" class="brand-link">
            <div class="logo-frame" style="background: linear-gradient(135deg, #4f46e5, #0284c7); border: none; color: #fff;">
                <svg width="22" height="22" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2.2" stroke-linecap="round" stroke-linejoin="round" aria-hidden="true">
                    <path d="M21 8a2 2 0 0 0-1-1.73l-7-4a2 2 0 0 0-2 0l-7 4A2 2 0 0 0 3 8v8a2 2 0 0 0 1 1.73l7 4a2 2 0 0 0 2 0l7-4A2 2 0 0 0 21 16Z"/>
                    <path d="m3.3 7 8.7 5 8.7-5"/>
                    <path d="M12 22V12"/>
                </svg>
            </div>
            <div class="brand-text">
                <span class="brand-title">DLSB FIFO</span>
                <span class="brand-subtitle">Sistem Sirkulasi Barang</span>
            </div>
        </a>

        <nav class="nav-links" aria-label="Menu Utama">
            <a href="index.php" class="nav-link <?php echo $active_page === 'index' ? 'active' : ''; ?>">
                <svg viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2" stroke-linecap="round" stroke-linejoin="round"><rect x="3" y="3" width="7" height="7" rx="1"/><rect x="14" y="3" width="7" height="7" rx="1"/><rect x="14" y="14" width="7" height="7" rx="1"/><rect x="3" y="14" width="7" height="7" rx="1"/></svg>
                Dashboard
            </a>
            <?php if ($is_admin): ?>
                <a href="mahasiswa.php" class="nav-link <?php echo $active_page === 'mahasiswa' ? 'active' : ''; ?>">
                    <svg viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2" stroke-linecap="round" stroke-linejoin="round"><path d="M16 21v-2a4 4 0 0 0-4-4H6a4 4 0 0 0-4 4v2"/><circle cx="9" cy="7" r="4"/><path d="M22 21v-2a4 4 0 0 0-3-3.87"/><path d="M16 3.13a4 4 0 0 1 0 7.75"/></svg>
                    Mahasiswa
                </a>
                <a href="barang.php" class="nav-link <?php echo $active_page === 'barang' ? 'active' : ''; ?>">
                    <svg viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2" stroke-linecap="round" stroke-linejoin="round"><path d="m7.5 4.27 9 5.15"/><path d="M21 8a2 2 0 0 0-1-1.73l-7-4a2 2 0 0 0-2 0l-7 4A2 2 0 0 0 3 8v8a2 2 0 0 0 1 1.73l7 4a2 2 0 0 0 2 0l7-4A2 2 0 0 0 21 16Z"/><path d="m3.3 7 8.7 5 8.7-5"/><path d="M12 22V12"/></svg>
                    Data Barang
                </a>
            <?php endif; ?>
            <a href="peminjaman.php" class="nav-link <?php echo $active_page === 'peminjaman' ? 'active' : ''; ?>">
                <svg viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2" stroke-linecap="round" stroke-linejoin="round"><path d="M8 3 4 7l4 4"/><path d="M4 7h16"/><path d="m16 21 4-4-4-4"/><path d="M20 17H4"/></svg>
                Peminjaman
            </a>
        </nav>

        <div class="topbar-user">
            <div class="user-pill" title="<?php echo htmlspecialchars($nama, ENT_QUOTES, 'UTF-8'); ?>">
                <div class="user-avatar"><?php echo htmlspecialchars($initials, ENT_QUOTES, 'UTF-8'); ?></div>
                <div class="user-meta">
                    <span class="user-name"><?php echo htmlspecialchars($nama, ENT_QUOTES, 'UTF-8'); ?></span>
                    <span class="role-chip <?php echo $is_admin ? 'admin' : 'mahasiswa'; ?>">
                        <?php echo strtoupper(htmlspecialchars($role, ENT_QUOTES, 'UTF-8')); ?>
                    </span>
                </div>
            </div>
            <a href="logout.php" class="btn btn-logout" onclick="return confirm('Keluar dari sistem DLSB FIFO?')">
                <svg viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2" stroke-linecap="round" stroke-linejoin="round"><path d="M9 21H5a2 2 0 0 1-2-2V5a2 2 0 0 1 2-2h4"/><polyline points="16 17 21 12 16 7"/><line x1="21" y1="12" x2="9" y2="12"/></svg>
                Logout
            </a>
        </div>
    </div>
</header>
        <?php
    }
}

if (!function_exists('render_footer')) {
    function render_footer(string $module_label = 'DLSB FIFO'): void {
        ?>
<footer class="page-footer no-print">
    <span><?php echo htmlspecialchars($module_label, ENT_QUOTES, 'UTF-8'); ?> • Digitalisasi Layanan Sirkulasi Barang</span>
    <span>Sistem Manajemen Inventaris &amp; Peminjaman</span>
</footer>
<script>
// Live table filter helper
document.querySelectorAll('[data-table-filter]').forEach(function (input) {
    var targetId = input.getAttribute('data-table-filter');
    var table = document.getElementById(targetId);
    if (!table) return;
    input.addEventListener('input', function () {
        var q = input.value.trim().toLowerCase();
        var rows = table.querySelectorAll('tbody tr[data-filter-row]');
        var visible = 0;
        rows.forEach(function (row) {
            var text = row.textContent.toLowerCase();
            var match = !q || text.indexOf(q) !== -1;
            row.style.display = match ? '' : 'none';
            if (match) visible++;
        });
        var emptyRow = table.querySelector('tbody tr[data-empty-search]');
        if (emptyRow) {
            emptyRow.style.display = (rows.length > 0 && visible === 0) ? '' : 'none';
        }
    });
});

// Password visibility toggle helper
document.querySelectorAll('[data-toggle-password]').forEach(function (btn) {
    btn.addEventListener('click', function () {
        var targetId = btn.getAttribute('data-toggle-password');
        var input = document.getElementById(targetId);
        if (!input) return;
        var isHidden = input.type === 'password';
        input.type = isHidden ? 'text' : 'password';
        btn.setAttribute('aria-label', isHidden ? 'Sembunyikan password' : 'Lihat password');
    });
});
</script>
</body>
</html>
        <?php
    }
}
