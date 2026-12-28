<?php
require_once '../config/koneksi.php';

$no_wa       = isset($_GET['no_wa']) ? trim($_GET['no_wa']) : '';
$nama_member = (isset($_SESSION['user_id']) && ($_SESSION['role'] ?? '') === 'user') ? $_SESSION['nama_lengkap'] : '';

$daftar_pesanan = [];

if ($no_wa !== '') {
    $stmt = mysqli_prepare($conn, "SELECT pesanan.*, produk.nama_produk, produk.foto 
                                   FROM pesanan 
                                   JOIN produk ON pesanan.produk_id = produk.id 
                                   WHERE pesanan.no_wa = ? 
                                   ORDER BY pesanan.id DESC");
    mysqli_stmt_bind_param($stmt, "s", $no_wa);
    mysqli_stmt_execute($stmt);
    $res = mysqli_stmt_get_result($stmt);
    while ($row = mysqli_fetch_assoc($res)) {
        $daftar_pesanan[] = $row;
    }
} elseif ($nama_member !== '') {
    $stmt = mysqli_prepare($conn, "SELECT pesanan.*, produk.nama_produk, produk.foto 
                                   FROM pesanan 
                                   JOIN produk ON pesanan.produk_id = produk.id 
                                   WHERE pesanan.nama_pembeli = ? 
                                   ORDER BY pesanan.id DESC");
    mysqli_stmt_bind_param($stmt, "s", $nama_member);
    mysqli_stmt_execute($stmt);
    $res = mysqli_stmt_get_result($stmt);
    while ($row = mysqli_fetch_assoc($res)) {
        $daftar_pesanan[] = $row;
    }
}
?>
<!DOCTYPE html>
<html lang="id">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title>Cek Status Pesanan - Bale Rasa Indonesia</title>
    <link rel="stylesheet" href="../assets/css/style.css">
</head>
<body>
    <header class="navbar-dark">
        <div class="container nav-flex">
            <a href="../index.php" class="brand-orange"><span class="brand-icon">🍲</span> Bale <span>Rasa</span></a>
            <nav class="nav-links-dark">
                <a href="../index.php#menu">Menu</a>
                <a href="../index.php#pesan">Pesan Lagi</a>
                <a href="pesanan_saya.php" class="active">Cek Pesanan</a>
            </nav>
        </div>
    </header>

    <main class="container main-content">
        <section class="card" style="max-width: 860px; margin: 0 auto;">
            <div class="card-header-flex">
                <h2>Lacak & Status Pesanan Saya</h2>
            </div>
            <p style="color:#78716c; font-size:0.92rem; margin-bottom:18px;">
                Masukkan <strong>Nomor WhatsApp</strong> yang Anda gunakan saat memesan untuk melihat status pemrosesan dapur.
            </p>

            <form method="GET" action="" class="filter-bar">
                <input type="text" name="no_wa" value="<?= e($no_wa); ?>" placeholder="Masukkan nomor WhatsApp (Contoh: 081234567890)..." required>
                <button type="submit" class="btn btn-orange">Cek Status</button>
                <?php if ($no_wa !== ''): ?>
                    <a href="pesanan_saya.php" class="btn btn-outline">Reset</a>
                <?php endif; ?>
            </form>

            <?php if ($no_wa !== '' || $nama_member !== ''): ?>
                <div class="table-responsive" style="margin-top: 16px;">
                    <table>
                        <thead>
                            <tr>
                                <th>Waktu Pesan</th>
                                <th>Menu Hidangan</th>
                                <th>Jumlah</th>
                                <th>Total</th>
                                <th>Layanan / Tujuan</th>
                                <th>Status</th>
                            </tr>
                        </thead>
                        <tbody>
                            <?php if (!empty($daftar_pesanan)): ?>
                                <?php foreach ($daftar_pesanan as $ord): ?>
                                    <tr>
                                        <td><small><?= date('d M Y, H:i', strtotime($ord['tanggal_pesan'])); ?></small></td>
                                        <td><strong><?= e($ord['nama_produk']); ?></strong></td>
                                        <td><?= e($ord['jumlah']); ?> porsi</td>
                                        <td><strong>Rp <?= number_format($ord['total_harga'], 0, ',', '.'); ?></strong></td>
                                        <td>
                                            <?= e($ord['alamat']); ?>
                                            <?php if (!empty($ord['catatan'])): ?>
                                                <br><small style="color:#78716c;">Catatan: <?= e($ord['catatan']); ?></small>
                                            <?php endif; ?>
                                        </td>
                                        <td>
                                            <?php
                                            $bg = '#fef3c7'; $clr = '#92400e';
                                            if ($ord['status_pesanan'] === 'Diproses') { $bg = '#dbeafe'; $clr = '#1e40af'; }
                                            if ($ord['status_pesanan'] === 'Selesai')  { $bg = '#dcfce7'; $clr = '#166534'; }
                                            ?>
                                            <span class="badge" style="background:<?= $bg; ?>; color:<?= $clr; ?>;">
                                                <?= e($ord['status_pesanan']); ?>
                                            </span>
                                        </td>
                                    </tr>
                                <?php endforeach; ?>
                            <?php else: ?>
                                <tr>
                                    <td colspan="6" class="text-center">Belum ditemukan riwayat pesanan untuk data tersebut.</td>
                                </tr>
                            <?php endif; ?>
                        </tbody>
                    </table>
                </div>
            <?php endif; ?>
        </section>
    </main>

    <footer class="footer">
        <p>&copy; <?= date('Y'); ?> Bale Rasa Indonesia. Hak cipta dilindungi.</p>
    </footer>
</body>
</html>
