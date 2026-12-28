<?php
require_once '../config/koneksi.php';

$id = isset($_GET['id']) ? (int)$_GET['id'] : 0;
$stmt = mysqli_prepare($conn, "SELECT produk.*, kategori.nama_kategori FROM produk JOIN kategori ON produk.kategori_id = kategori.id WHERE produk.id = ?");
mysqli_stmt_bind_param($stmt, "i", $id);
mysqli_stmt_execute($stmt);
$produk = mysqli_fetch_assoc(mysqli_stmt_get_result($stmt));

if (!$produk || $produk['stok'] <= 0) {
    header("Location: ../index.php#menu");
    exit;
}

$error = '';

if ($_SERVER['REQUEST_METHOD'] === 'POST') {
    $nama_pembeli = trim($_POST['nama_pembeli']);
    $no_wa        = trim($_POST['no_wa']);
    $alamat       = trim($_POST['alamat']);
    $jumlah       = (int)$_POST['jumlah'];
    $catatan      = trim($_POST['catatan']);

    if (empty($nama_pembeli) || empty($no_wa) || empty($alamat) || $jumlah <= 0) {
        $error = "Semua kolom wajib diisi dengan benar!";
    } elseif ($jumlah > $produk['stok']) {
        $error = "Jumlah pesanan melebihi sisa stok (" . $produk['stok'] . " porsi)!";
    } else {
        $total_harga = $produk['harga'] * $jumlah;

        $stmt_ins = mysqli_prepare($conn, "INSERT INTO pesanan (produk_id, nama_pembeli, no_wa, alamat, jumlah, total_harga, catatan) VALUES (?, ?, ?, ?, ?, ?, ?)");
        mysqli_stmt_bind_param($stmt_ins, "isssiis", $id, $nama_pembeli, $no_wa, $alamat, $jumlah, $total_harga, $catatan);

        if (mysqli_stmt_execute($stmt_ins)) {
            $sisa_stok = $produk['stok'] - $jumlah;
            $stmt_upd = mysqli_prepare($conn, "UPDATE produk SET stok = ? WHERE id = ?");
            mysqli_stmt_bind_param($stmt_upd, "ii", $sisa_stok, $id);
            mysqli_stmt_execute($stmt_upd);

            header("Location: ../index.php#pesan");
            exit;
        } else {
            $error = "Terjadi kesalahan saat memproses pesanan.";
        }
    }
}
?>
<!DOCTYPE html>
<html lang="id">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title>Pesan <?= e($produk['nama_produk']); ?> - Bale Rasa</title>
    <link rel="stylesheet" href="../assets/css/style.css">
</head>
<body>
    <header class="navbar-dark">
        <div class="container nav-flex">
            <a href="../index.php" class="brand-orange"><span class="brand-icon">🍲</span> Bale <span>Rasa</span></a>
            <nav class="nav-links-dark">
                <a href="../index.php#menu">Kembali ke Menu</a>
            </nav>
        </div>
    </header>

    <main class="container main-content">
        <section class="card form-card">
            <h2>Formulir Pemesanan Menu</h2>

            <div class="checkout-summary">
                <strong><?= e($produk['nama_produk']); ?></strong>
                <p>Harga: Rp <?= number_format($produk['harga'], 0, ',', '.'); ?> | Sisa Stok: <?= e($produk['stok']); ?> porsi</p>
            </div>

            <?php if ($error): ?><div class="alert alert-danger"><?= e($error); ?></div><?php endif; ?>

            <form method="POST" action="">
                <div class="form-group">
                    <label for="nama_pembeli">Nama Lengkap Pembeli</label>
                    <input type="text" id="nama_pembeli" name="nama_pembeli" required placeholder="Masukkan nama Anda">
                </div>
                <div class="form-group">
                    <label for="no_wa">Nomor WhatsApp Aktif</label>
                    <input type="text" id="no_wa" name="no_wa" required placeholder="Contoh: 081234567890">
                </div>
                <div class="form-group">
                    <label for="jumlah">Jumlah Porsi</label>
                    <input type="number" id="jumlah" name="jumlah" min="1" max="<?= $produk['stok']; ?>" value="1" required>
                </div>
                <div class="form-group">
                    <label for="catatan">Catatan Tambahan (Opsional)</label>
                    <input type="text" id="catatan" name="catatan" placeholder="Contoh: Sambal dipisah">
                </div>
                <div class="form-group">
                    <label for="alamat">Alamat Pengiriman Lengkap</label>
                    <input type="text" id="alamat" name="alamat" required placeholder="Nama jalan, nomor rumah, kecamatan, kota">
                </div>
                <div class="form-actions">
                    <button type="submit" class="btn btn-orange">Konfirmasi Pesanan</button>
                    <a href="../index.php#menu" class="btn btn-outline">Batal</a>
                </div>
            </form>
        </section>
    </main>
</body>
</html>
