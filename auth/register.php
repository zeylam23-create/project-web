<?php
require_once '../config/koneksi.php';

if (isset($_SESSION['user_id'])) {
    header("Location: " . (($_SESSION['role'] ?? '') === 'admin' ? "../pages/dashboard.php" : "../index.php"));
    exit;
}

$error  = '';
$sukses = '';

if ($_SERVER['REQUEST_METHOD'] === 'POST') {
    $nama_lengkap = trim($_POST['nama_lengkap']);
    $username     = trim($_POST['username']);
    $password     = $_POST['password'];
    $konfirmasi   = $_POST['konfirmasi_password'];

    if (empty($nama_lengkap) || empty($username) || empty($password)) {
        $error = "Semua kolom wajib diisi!";
    } elseif ($password !== $konfirmasi) {
        $error = "Konfirmasi password tidak cocok!";
    } else {
        $stmt_cek = mysqli_prepare($conn, "SELECT id FROM users WHERE username = ?");
        mysqli_stmt_bind_param($stmt_cek, "s", $username);
        mysqli_stmt_execute($stmt_cek);
        mysqli_stmt_store_result($stmt_cek);

        if (mysqli_stmt_num_rows($stmt_cek) > 0) {
            $error = "Username sudah digunakan, silakan pilih yang lain.";
        } else {
            $hashed_password = password_hash($password, PASSWORD_DEFAULT);
            $role_default    = 'user';
            $stmt_insert     = mysqli_prepare($conn, "INSERT INTO users (nama_lengkap, username, password, role) VALUES (?, ?, ?, ?)");
            mysqli_stmt_bind_param($stmt_insert, "ssss", $nama_lengkap, $username, $hashed_password, $role_default);

            if (mysqli_stmt_execute($stmt_insert)) {
                $sukses = "Pendaftaran berhasil! Silakan <a href='login.php' style='color:#166534; font-weight:700;'>Masuk di sini</a>.";
            } else {
                $error = "Terjadi kesalahan saat mendaftar.";
            }
            mysqli_stmt_close($stmt_insert);
        }
        mysqli_stmt_close($stmt_cek);
    }
}
?>
<!DOCTYPE html>
<html lang="id">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title>Daftar Pelanggan - Bale Rasa Indonesia</title>
    <link rel="stylesheet" href="../assets/css/style.css">
</head>
<body class="auth-body">
    <main class="auth-container">
        <section class="auth-card">
            <header class="auth-header">
                <h1>Daftar Pelanggan</h1>
                <p>Buat akun member Bale Rasa Indonesia</p>
            </header>

            <?php if ($error): ?>
                <div class="alert alert-danger"><?= e($error); ?></div>
            <?php endif; ?>

            <?php if ($sukses): ?>
                <div class="alert alert-success"><?= $sukses; ?></div>
            <?php endif; ?>

            <form method="POST" action="">
                <div class="form-group">
                    <label for="nama_lengkap">Nama Lengkap</label>
                    <input type="text" id="nama_lengkap" name="nama_lengkap" required placeholder="Masukkan nama lengkap">
                </div>
                <div class="form-group">
                    <label for="username">Username</label>
                    <input type="text" id="username" name="username" required placeholder="Buat username">
                </div>
                <div class="form-group">
                    <label for="password">Password</label>
                    <input type="password" id="password" name="password" required placeholder="Masukkan password">
                </div>
                <div class="form-group">
                    <label for="konfirmasi_password">Konfirmasi Password</label>
                    <input type="password" id="konfirmasi_password" name="konfirmasi_password" required placeholder="Ulangi password">
                </div>
                <button type="submit" class="btn btn-orange btn-block">Daftar Sekarang</button>
            </form>

            <footer class="auth-footer">
                <p>Sudah punya akun? <a href="login.php" style="color:#f97316;">Masuk di sini</a></p>
                <p style="margin-top:8px;"><a href="../index.php" style="color:#64748b;">&larr; Kembali ke Beranda</a></p>
            </footer>
        </section>
    </main>
</body>
</html>
