<?php
require_once '../config/koneksi.php';
cek_admin();

$id = isset($_GET['id']) ? (int)$_GET['id'] : 0;
$stmt_get = mysqli_prepare($conn, "SELECT * FROM produk WHERE id = ?");
mysqli_stmt_bind_param($stmt_get, "i", $id);
mysqli_stmt_execute($stmt_get);
$produk = mysqli_fetch_assoc(mysqli_stmt_get_result($stmt_get));

if (!$produk) {
    header("Location: dashboard.php?pesan=Menu tidak ditemukan");
    exit;
}

$error = '';
$kategori_list = mysqli_query($conn, "SELECT id, nama_kategori FROM kategori ORDER BY nama_kategori ASC");

if ($_SERVER['REQUEST_METHOD'] === 'POST') {
    $nama_produk = trim($_POST['nama_produk']);
    $kategori_id = (int)$_POST['kategori_id'];
    $harga       = (int)$_POST['harga'];
    $stok        = (int)$_POST['stok'];
    $deskripsi   = trim($_POST['deskripsi']);
    $foto_simpan = $produk['foto'];

    if (empty($nama_produk) || $kategori_id <= 0 || $harga <= 0) {
        $error = "Nama menu, kategori, dan harga wajib diisi!";
    } else {
        if (isset($_FILES['foto']) && $_FILES['foto']['error'] !== UPLOAD_ERR_NO_FILE) {
            $file_name = $_FILES['foto']['name'];
            $file_size = $_FILES['foto']['size'];
            $file_tmp  = $_FILES['foto']['tmp_name'];
            $ext       = strtolower(pathinfo($file_name, PATHINFO_EXTENSION));
            $allowed   = ['jpg', 'jpeg', 'png', 'webp'];

            if (!in_array($ext, $allowed)) {
                $error = "Format foto harus JPG, JPEG, PNG, atau WEBP!";
            } elseif ($file_size > 2 * 1024 * 1024) {
                $error = "Ukuran foto maksimal 2 MB!";
            } else {
                $nama_file_baru = nama_file_menu($nama_produk, $ext);
                if (move_uploaded_file($file_tmp, "../assets/uploads/" . $nama_file_baru)) {
                    if (!empty($produk['foto']) && file_exists("../assets/uploads/" . $produk['foto'])) {
                        unlink("../assets/uploads/" . $produk['foto']);
                    }
                    $foto_simpan = $nama_file_baru;
                } else {
                    $error = "Gagal mengunggah foto baru.";
                }
            }
        }

        if ($error === '') {
            $stmt_upd = mysqli_prepare($conn, "UPDATE produk SET kategori_id=?, nama_produk=?, harga=?, stok=?, deskripsi=?, foto=? WHERE id=?");
            mysqli_stmt_bind_param($stmt_upd, "isiissi", $kategori_id, $nama_produk, $harga, $stok, $deskripsi, $foto_simpan, $id);

            if (mysqli_stmt_execute($stmt_upd)) {
                header("Location: dashboard.php?pesan=Menu berhasil diperbarui");
                exit;
            } else {
                $error = "Gagal memperbarui menu.";
            }
        }
    }
}
?>
<!DOCTYPE html>
<html lang="id">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title>Edit Menu - Bale Rasa Admin</title>
    <link rel="stylesheet" href="../assets/css/style.css">
</head>
<body>
    <header class="navbar-dark">
        <div class="container nav-flex">
            <a href="dashboard.php" class="brand-orange"><span class="brand-icon">🍲</span> Bale <span>Rasa</span> Admin</a>
            <nav class="nav-links-dark">
                <a href="dashboard.php">Kembali ke Dashboard</a>
            </nav>
        </div>
    </header>

    <main class="container main-content">
        <section class="card form-card">
            <h2>Edit Data Menu</h2>
            <?php if ($error): ?><div class="alert alert-danger"><?= e($error); ?></div><?php endif; ?>

            <form method="POST" action="" enctype="multipart/form-data">
                <div class="form-group">
                    <label for="nama_produk">Nama Menu</label>
                    <input type="text" id="nama_produk" name="nama_produk" value="<?= e($produk['nama_produk']); ?>" required>
                </div>
                <div class="form-group">
                    <label for="kategori_id">Kategori Menu</label>
                    <select id="kategori_id" name="kategori_id" required>
                        <?php while ($kat = mysqli_fetch_assoc($kategori_list)): ?>
                            <option value="<?= $kat['id']; ?>" <?= ($produk['kategori_id'] == $kat['id']) ? 'selected' : ''; ?>>
                                <?= e($kat['nama_kategori']); ?>
                            </option>
                        <?php endwhile; ?>
                    </select>
                </div>
                <div class="form-group">
                    <label for="harga">Harga (Rp)</label>
                    <input type="number" id="harga" name="harga" min="100" value="<?= e($produk['harga']); ?>" required>
                </div>
                <div class="form-group">
                    <label for="stok">Jumlah Porsi Tersedia</label>
                    <input type="number" id="stok" name="stok" min="0" value="<?= e($produk['stok']); ?>" required>
                </div>
                <div class="form-group">
                    <label for="deskripsi">Deskripsi Singkat</label>
                    <input type="text" id="deskripsi" name="deskripsi" value="<?= e($produk['deskripsi']); ?>">
                </div>
                <div class="form-group">
                    <label for="foto">Ganti Foto Menu (Kosongkan jika tidak diubah)</label>
                    <?php if (!empty($produk['foto'])): ?>
                        <div style="margin-bottom: 8px;">
                            <img src="../assets/uploads/<?= e($produk['foto']); ?>" alt="Foto" class="thumb-img">
                        </div>
                    <?php endif; ?>
                    <input type="file" id="foto" name="foto" accept=".jpg,.jpeg,.png,.webp">
                </div>
                <div class="form-actions">
                    <button type="submit" class="btn btn-orange">Simpan Perubahan</button>
                    <a href="dashboard.php" class="btn btn-outline">Batal</a>
                </div>
            </form>
        </section>
    </main>
</body>
</html>
