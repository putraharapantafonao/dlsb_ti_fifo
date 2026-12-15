<?php
require 'koneksi.php';
require __DIR__ . '/includes/layout.php';
session_start();

// Jika sudah login, arahkan ke halaman sesuai role
if (isset($_SESSION['role'])) {
    if ($_SESSION['role'] === 'admin') {
        header("Location: index.php");
    } else {
        header("Location: peminjaman.php");
    }
    exit;
}

$error = '';

if ($_SERVER['REQUEST_METHOD'] === 'POST') {
    $tipe_login = $_POST['tipe_login'] ?? 'mahasiswa';
    $username   = trim($_POST['username'] ?? '');
    $password   = trim($_POST['password'] ?? '');

    if ($username === '' || $password === '') {
        $error = 'Username dan Password wajib diisi.';
    } else {

        // ============ LOGIN ADMIN ============
        if ($tipe_login === 'admin') {
            // Admin hardcode sederhana
            if ($username === 'admin_ti' && $password === 'admin123') {
                $_SESSION['role'] = 'admin';
                $_SESSION['nama'] = 'Administrator';
                $_SESSION['nim']  = null;

                header("Location: index.php");
                exit;
            } else {
                $error = "Username atau password admin salah.";
            }
        }

        // ============ LOGIN MAHASISWA ============
        else {
            // Username = NIM
            $nim_input = $username;
            $nim_safe  = mysqli_real_escape_string($conn, $nim_input);

            $q = mysqli_query($conn,
                "SELECT nim, nama, password
                 FROM mahasiswa
                 WHERE nim = '$nim_safe'
                 LIMIT 1"
            );

            $mhs = mysqli_fetch_assoc($q);

            if (!$mhs) {
                $error = "NIM tidak terdaftar. Silakan hubungi Administrator.";
            } else {
                // Cek password hash
                if (password_verify($password, $mhs['password'])) {
                    // Sukses login
                    $_SESSION['role'] = 'mahasiswa';
                    $_SESSION['nim']  = $mhs['nim'];
                    $_SESSION['nama'] = $mhs['nama'];

                    header("Location: peminjaman.php");
                    exit;
                } else {
                    $error = "Password salah. Silakan coba lagi.";
                }
            }
        }
    }
}

$selected_role = $_POST['tipe_login'] ?? 'mahasiswa';
render_head('Login • DLSB FIFO', 'login-page');
?>
<div class="login-shell">
    <div class="login-card">
        <div class="login-brand">
            <div class="login-logo-box" style="background: linear-gradient(135deg, #4f46e5, #0284c7); border: none; color: #fff;">
                <svg width="32" height="32" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2" stroke-linecap="round" stroke-linejoin="round" aria-hidden="true">
                    <path d="M21 8a2 2 0 0 0-1-1.73l-7-4a2 2 0 0 0-2 0l-7 4A2 2 0 0 0 3 8v8a2 2 0 0 0 1 1.73l7 4a2 2 0 0 0 2 0l7-4A2 2 0 0 0 21 16Z"/>
                    <path d="m3.3 7 8.7 5 8.7-5"/>
                    <path d="M12 22V12"/>
                </svg>
            </div>
            <span class="login-app-pill">DLSB FIFO</span>
            <h1 class="login-title">Digitalisasi Layanan Sirkulasi Barang</h1>
            <p class="login-subtitle">Sistem Manajemen Inventaris &amp; Peminjaman</p>
        </div>

        <?php if ($error): ?>
            <div class="alert alert-error">
                <svg viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2" stroke-linecap="round" stroke-linejoin="round"><circle cx="12" cy="12" r="10"/><line x1="12" y1="8" x2="12" y2="12"/><line x1="12" y1="16" x2="12.01" y2="16"/></svg>
                <span><?php echo htmlspecialchars($error); ?></span>
            </div>
        <?php endif; ?>

        <form method="post" class="login-form">
            <div class="form-group">
                <label>Masuk Sebagai</label>
                <div class="role-segmented">
                    <label class="role-option">
                        <input type="radio" name="tipe_login" value="mahasiswa"
                            <?php echo ($selected_role !== 'admin') ? 'checked' : ''; ?>>
                        <span class="role-option-label">
                            <svg width="15" height="15" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2" stroke-linecap="round" stroke-linejoin="round"><path d="M22 10v6M2 10l10-5 10 5-10 5z"/><path d="M6 12v5c3 3 9 3 12 0v-5"/></svg>
                            Mahasiswa
                        </span>
                    </label>
                    <label class="role-option">
                        <input type="radio" name="tipe_login" value="admin"
                            <?php echo ($selected_role === 'admin') ? 'checked' : ''; ?>>
                        <span class="role-option-label">
                            <svg width="15" height="15" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2" stroke-linecap="round" stroke-linejoin="round"><path d="M12 22s8-4 8-10V5l-8-3-8 3v7c0 6 8 10 8 10z"/></svg>
                            Administrator
                        </span>
                    </label>
                </div>
            </div>

            <div class="form-group">
                <label for="login-username" id="username-label">
                    <?php echo ($selected_role === 'admin') ? 'Username Admin' : 'NIM Mahasiswa'; ?>
                </label>
                <input type="text"
                       id="login-username"
                       name="username"
                       value="<?php echo htmlspecialchars($_POST['username'] ?? '', ENT_QUOTES, 'UTF-8'); ?>"
                       placeholder="<?php echo ($selected_role === 'admin') ? 'Masukkan username admin (admin_ti)' : 'Masukkan NIM terdaftar Anda'; ?>"
                       autocomplete="username"
                       required>
            </div>

            <div class="form-group">
                <label for="login-password">Password</label>
                <div class="input-password-wrap">
                    <input type="password"
                           id="login-password"
                           name="password"
                           placeholder="Masukkan password akun Anda"
                           autocomplete="current-password"
                           required>
                    <button type="button" class="toggle-pass-btn" data-toggle-password="login-password" aria-label="Lihat password">
                        <svg width="17" height="17" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2" stroke-linecap="round" stroke-linejoin="round"><path d="M1 12s4-8 11-8 11 8 11 8-4 8-11 8-11-8-11-8z"/><circle cx="12" cy="12" r="3"/></svg>
                    </button>
                </div>
            </div>

            <button type="submit" class="btn btn-primary" style="width:100%; padding: 11px 16px; margin-top: 4px;">
                <svg viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2" stroke-linecap="round" stroke-linejoin="round"><path d="M15 3h4a2 2 0 0 1 2 2v14a2 2 0 0 1-2 2h-4"/><polyline points="10 17 15 12 10 7"/><line x1="15" y1="12" x2="3" y2="12"/></svg>
                Masuk ke Sistem
            </button>
        </form>

        <div class="login-footer">
            DLSB FIFO • Sistem Peminjaman &amp; Pengembalian Barang Inventaris
        </div>
    </div>
</div>

<script>
document.querySelectorAll('input[name="tipe_login"]').forEach(function (radio) {
    radio.addEventListener('change', function () {
        var label = document.getElementById('username-label');
        var input = document.getElementById('login-username');
        if (this.value === 'admin') {
            label.textContent = 'Username Admin';
            input.placeholder = 'Masukkan username admin (admin_ti)';
        } else {
            label.textContent = 'NIM Mahasiswa';
            input.placeholder = 'Masukkan NIM terdaftar Anda';
        }
    });
});
document.querySelectorAll('[data-toggle-password]').forEach(function (btn) {
    btn.addEventListener('click', function () {
        var input = document.getElementById(btn.getAttribute('data-toggle-password'));
        if (!input) return;
        input.type = (input.type === 'password') ? 'text' : 'password';
    });
});
</script>
</body>
</html>
