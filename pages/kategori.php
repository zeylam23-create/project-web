<?php
require_once '../config/koneksi.php';
cek_admin();

$error     = '';
$sukses    = '';
$edit_data = null;

if ($_SERVER['REQUEST_METHOD'] === 'POST' && isset($_POST['tambah_kategori'])) {
    $nama = trim($_POST['nama_kategori']);
    if (!empty($nama)) {
        $stmt = mysqli_prepare($conn, "INSERT INTO kategori (nama_kategori) VALUES (?)");
        mysqli_stmt_bind_param($stmt, "s", $nama);
        mysqli_stmt_execute($stmt);
        $sukses = "Kategori berhasil ditambahkan.";
    }
}

if ($_SERVER['REQUEST_METHOD'] === 'POST' && isset($_POST['update_kategori'])) {
    $id   = (int)$_POST['id'];
    $nama = trim($_POST['nama_kategori']);
    if (!empty($nama) && $id > 0) {
        $stmt = mysqli_prepare($conn, "UPDATE kategori SET nama_kategori = ? WHERE id = ?");
        mysqli_stmt_bind_param($stmt, "si", $nama, $id);
        mysqli_stmt_execute($stmt);
        header("Location: kategori.php?pesan=Kategori berhasil diperbarui");
        exit;
    }
}

if (isset($_GET['hapus'])) {
    $id   = (int)$_GET['hapus'];
    $stmt = mysqli_prepare($conn, "DELETE FROM kategori WHERE id = ?");
    mysqli_stmt_bind_param($stmt, "i", $id);
    if (@mysqli_stmt_execute($stmt)) {
        header("Location: kategori.php?pesan=Kategori berhasil dihapus");
        exit;
    } else {
        $error = "Kategori tidak bisa dihapus karena masih digunakan oleh daftar menu!";
    }
}

if (isset($_GET['edit'])) {
    $id   = (int)$_GET['edit'];
    $stmt = mysqli_prepare($conn, "SELECT * FROM kategori WHERE id = ?");
    mysqli_stmt_bind_param($stmt, "i", $id);
    mysqli_stmt_execute($stmt);
    $edit_data = mysqli_fetch_assoc(mysqli_stmt_get_result($stmt));
}

$list_kategori = mysqli_query($conn, "SELECT * FROM kategori ORDER BY id ASC");
?>
<!DOCTYPE html>
<html lang="id">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title>Kelola Kategori - Bale Rasa Admin</title>
    <link rel="stylesheet" href="../assets/css/style.css">
</head>
<body>
    <header class="navbar-dark">
        <div class="container nav-flex">
            <a href="dashboard.php" class="brand-orange"><span class="brand-icon">🍲</span> Bale <span>Rasa</span> Admin</a>
            <nav class="nav-links-dark">
                <a href="../index.php" target="_blank">Lihat Web Publik</a>
                <a href="dashboard.php">Menu & Pesanan</a>
                <a href="kategori.php" class="active">Kelola Kategori</a>
                <a href="../auth/logout.php" class="btn btn-danger btn-sm">Logout</a>
            </nav>
        </div>
    </header>

    <main class="container main-content">
        <section class="card form-card">
            <h2><?= $edit_data ? 'Edit Kategori Menu' : 'Tambah Kategori Baru'; ?></h2>

            <?php if ($error): ?><div class="alert alert-danger"><?= e($error); ?></div><?php endif; ?>
            <?php if ($sukses || isset($_GET['pesan'])): ?>
                <div class="alert alert-success"><?= e($sukses ?: $_GET['pesan']); ?></div>
            <?php endif; ?>

            <form method="POST" action="" class="filter-bar">
                <?php if ($edit_data): ?>
                    <input type="hidden" name="id" value="<?= $edit_data['id']; ?>">
                <?php endif; ?>
                <input type="text" name="nama_kategori" value="<?= $edit_data ? e($edit_data['nama_kategori']) : ''; ?>" placeholder="Nama kategori baru..." required>
                <?php if ($edit_data): ?>
                    <button type="submit" name="update_kategori" class="btn btn-orange">Simpan Perubahan</button>
                    <a href="kategori.php" class="btn btn-outline">Batal</a>
                <?php else: ?>
                    <button type="submit" name="tambah_kategori" class="btn btn-orange">+ Tambah</button>
                <?php endif; ?>
            </form>

            <div class="table-responsive" style="margin-top: 20px;">
                <table>
                    <thead>
                        <tr>
                            <th>No</th>
                            <th>Nama Kategori</th>
                            <th>Aksi</th>
                        </tr>
                    </thead>
                    <tbody>
                        <?php $no = 1; while ($row = mysqli_fetch_assoc($list_kategori)): ?>
                            <tr>
                                <td><?= $no++; ?></td>
                                <td><strong><?= e($row['nama_kategori']); ?></strong></td>
                                <td class="action-buttons">
                                    <a href="kategori.php?edit=<?= $row['id']; ?>" class="btn btn-warning btn-sm">Edit</a>
                                    <a href="kategori.php?hapus=<?= $row['id']; ?>" class="btn btn-danger btn-sm" onclick="return confirm('Hapus kategori ini?')">Hapus</a>
                                </td>
                            </tr>
                        <?php endwhile; ?>
                    </tbody>
                </table>
            </div>
        </section>
    </main>

    <footer class="footer">
        <p>&copy; <?= date('Y'); ?> Bale Rasa Indonesia - Admin Panel</p>
    </footer>
</body>
</html>
