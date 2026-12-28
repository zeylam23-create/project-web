<?php
require_once '../config/koneksi.php';
cek_admin();

$cari        = isset($_GET['cari']) ? trim($_GET['cari']) : '';
$kategori_id = isset($_GET['kategori']) ? (int)$_GET['kategori'] : 0;

if ($_SERVER['REQUEST_METHOD'] === 'POST' && isset($_POST['ubah_status'])) {
    $pesanan_id     = (int)$_POST['pesanan_id'];
    $status_pesanan = $_POST['status_pesanan'];
    $stmt_st = mysqli_prepare($conn, "UPDATE pesanan SET status_pesanan = ? WHERE id = ?");
    mysqli_stmt_bind_param($stmt_st, "si", $status_pesanan, $pesanan_id);
    mysqli_stmt_execute($stmt_st);
    header("Location: dashboard.php?pesan=Status pesanan berhasil diperbarui");
    exit;
}

$stat_produk  = mysqli_fetch_assoc(mysqli_query($conn, "SELECT COUNT(*) as jml, COALESCE(SUM(stok), 0) as total_stok FROM produk"));
$stat_pesanan = mysqli_fetch_assoc(mysqli_query($conn, "SELECT COUNT(*) as jml_order FROM pesanan WHERE status_pesanan = 'Pending'"));

$kategori_list = mysqli_query($conn, "SELECT id, nama_kategori FROM kategori ORDER BY nama_kategori ASC");

$sql = "SELECT produk.*, kategori.nama_kategori 
        FROM produk 
        JOIN kategori ON produk.kategori_id = kategori.id 
        WHERE 1=1";
$params = [];
$types  = "";

if ($cari !== '') {
    $sql .= " AND produk.nama_produk LIKE ?";
    $params[] = "%" . $cari . "%";
    $types   .= "s";
}

if ($kategori_id > 0) {
    $sql .= " AND produk.kategori_id = ?";
    $params[] = $kategori_id;
    $types   .= "i";
}

$sql .= " ORDER BY produk.id DESC";
$stmt = mysqli_prepare($conn, $sql);
if (!empty($params)) {
    mysqli_stmt_bind_param($stmt, $types, ...$params);
}
mysqli_stmt_execute($stmt);
$result_produk = mysqli_stmt_get_result($stmt);

$result_pesanan = mysqli_query($conn, "SELECT pesanan.*, produk.nama_produk FROM pesanan JOIN produk ON pesanan.produk_id = produk.id ORDER BY pesanan.id DESC");
?>
<!DOCTYPE html>
<html lang="id">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title>Dashboard Admin - Bale Rasa Indonesia</title>
    <link rel="stylesheet" href="../assets/css/style.css">
</head>
<body>
    <header class="navbar-dark">
        <div class="container nav-flex">
            <a href="dashboard.php" class="brand-orange"><span class="brand-icon">🍲</span> Bale <span>Rasa</span> Admin</a>
            <nav class="nav-links-dark">
                <a href="../index.php" target="_blank">Lihat Web Publik</a>
                <a href="dashboard.php" class="active">Menu & Pesanan</a>
                <a href="kategori.php">Kelola Kategori</a>
                <a href="../auth/logout.php" class="btn btn-danger btn-sm" onclick="return confirm('Yakin ingin keluar?')">Logout (<?= e($_SESSION['nama_lengkap']); ?>)</a>
            </nav>
        </div>
    </header>

    <main class="container main-content">
        <section class="stats-grid">
            <div class="stat-card">
                <h3>Total Jenis Menu</h3>
                <p class="stat-number"><?= e($stat_produk['jml']); ?></p>
            </div>
            <div class="stat-card">
                <h3>Total Porsi Tersedia</h3>
                <p class="stat-number"><?= e($stat_produk['total_stok']); ?> Porsi</p>
            </div>
            <div class="stat-card">
                <h3>Pesanan Baru (Pending)</h3>
                <p class="stat-number text-danger"><?= e($stat_pesanan['jml_order']); ?></p>
            </div>
        </section>

        <?php if (isset($_GET['pesan'])): ?>
            <div class="alert alert-success"><?= e($_GET['pesan']); ?></div>
        <?php endif; ?>

        <section class="card" style="margin-bottom: 28px;">
            <div class="card-header-flex">
                <h2>Kelola Katalog Menu</h2>
                <a href="tambah.php" class="btn btn-orange">+ Tambah Menu</a>
            </div>

            <form method="GET" action="" class="filter-bar">
                <input type="text" name="cari" value="<?= e($cari); ?>" placeholder="Cari nama menu...">
                <select name="kategori">
                    <option value="0">-- Semua Kategori --</option>
                    <?php while ($kat = mysqli_fetch_assoc($kategori_list)): ?>
                        <option value="<?= $kat['id']; ?>" <?= ($kategori_id == $kat['id']) ? 'selected' : ''; ?>>
                            <?= e($kat['nama_kategori']); ?>
                        </option>
                    <?php endwhile; ?>
                </select>
                <button type="submit" class="btn btn-secondary">Filter</button>
                <?php if ($cari !== '' || $kategori_id > 0): ?>
                    <a href="dashboard.php" class="btn btn-outline">Reset</a>
                <?php endif; ?>
            </form>
            <div class="table-responsive">
                <table>
                    <thead>
                        <tr>
                            <th>No</th>
                            <th>Foto</th>
                            <th>Nama Menu</th>
                            <th>Kategori</th>
                            <th>Harga</th>
                            <th>Stok</th>
                            <th>Aksi</th>
                        </tr>
                    </thead>
                    <tbody>
                        <?php if (mysqli_num_rows($result_produk) > 0): ?>
                            <?php $no = 1; while ($row = mysqli_fetch_assoc($result_produk)): ?>
                                <tr>
                                    <td><?= $no++; ?></td>
                                    <td>
                                        <?php if (!empty($row['foto']) && file_exists("../assets/uploads/" . $row['foto'])): ?>
                                            <img src="../assets/uploads/<?= e($row['foto']); ?>" alt="Foto" class="thumb-img">
                                        <?php else: ?>
                                            <span class="no-img">Tanpa Foto</span>
                                        <?php endif; ?>
                                    </td>
                                    <td><strong><?= e($row['nama_produk']); ?></strong></td>
                                    <td><?= e($row['nama_kategori']); ?></td>
                                    <td>Rp <?= number_format($row['harga'], 0, ',', '.'); ?></td>
                                    <td><?= e($row['stok']); ?></td>
                                    <td class="action-buttons">
                                        <a href="edit.php?id=<?= $row['id']; ?>" class="btn btn-warning btn-sm">Edit</a>
                                        <a href="hapus.php?id=<?= $row['id']; ?>" class="btn btn-danger btn-sm" onclick="return confirm('Hapus menu <?= e($row['nama_produk']); ?>?')">Hapus</a>
                                    </td>
                                </tr>
                            <?php endwhile; ?>
                        <?php else: ?>
                            <tr><td colspan="7" class="text-center">Data menu tidak ditemukan.</td></tr>
                        <?php endif; ?>
                    </tbody>
                </table>
            </div>
        </section>

        <section class="card">
            <div class="card-header-flex">
                <h2>Daftar Pesanan Masuk dari Pelanggan</h2>
            </div>
            <div class="table-responsive">
                <table>
                    <thead>
                        <tr>
                            <th>No</th>
                            <th>Pembeli & WhatsApp</th>
                            <th>Menu</th>
                            <th>Jumlah</th>
                            <th>Total Harga</th>
                            <th>Layanan / Alamat & Catatan</th>
                            <th>Status</th>
                        </tr>
                    </thead>
                    <tbody>
                        <?php if (mysqli_num_rows($result_pesanan) > 0): ?>
                            <?php $no_p = 1; while ($ord = mysqli_fetch_assoc($result_pesanan)): ?>
                                <tr>
                                    <td><?= $no_p++; ?></td>
                                    <td>
                                        <strong><?= e($ord['nama_pembeli']); ?></strong><br>
                                        <small><?= e($ord['no_wa']); ?></small>
                                    </td>
                                    <td><?= e($ord['nama_produk']); ?></td>
                                    <td><?= e($ord['jumlah']); ?> porsi</td>
                                    <td><strong>Rp <?= number_format($ord['total_harga'], 0, ',', '.'); ?></strong></td>
                                    <td>
                                        <?= e($ord['alamat']); ?>
                                        <?php if (!empty($ord['catatan'])): ?>
                                            <br><small style="color:#64748b;">Catatan: <?= e($ord['catatan']); ?></small>
                                        <?php endif; ?>
                                    </td>
                                    <td>
                                        <form method="POST" action="" style="display:flex; gap:6px;">
                                            <input type="hidden" name="pesanan_id" value="<?= $ord['id']; ?>">
                                            <select name="status_pesanan" style="padding:4px 8px; border-radius:6px; border:1px solid #cbd5e1;">
                                                <option value="Pending" <?= ($ord['status_pesanan'] === 'Pending') ? 'selected' : ''; ?>>Pending</option>
                                                <option value="Diproses" <?= ($ord['status_pesanan'] === 'Diproses') ? 'selected' : ''; ?>>Diproses</option>
                                                <option value="Selesai" <?= ($ord['status_pesanan'] === 'Selesai') ? 'selected' : ''; ?>>Selesai</option>
                                            </select>
                                            <button type="submit" name="ubah_status" class="btn btn-orange btn-sm">Simpan</button>
                                        </form>
                                    </td>
                                </tr>
                            <?php endwhile; ?>
                        <?php else: ?>
                            <tr><td colspan="7" class="text-center">Belum ada pesanan masuk.</td></tr>
                        <?php endif; ?>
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
