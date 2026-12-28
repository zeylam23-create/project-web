<?php
require_once 'config/koneksi.php';

function cari_foto_menu($nama_file) {
    if (empty($nama_file)) return '';
    $base = pathinfo($nama_file, PATHINFO_FILENAME);
    $exts = ['jpg', 'jpeg', 'png', 'webp', 'JPG', 'JPEG', 'PNG', 'WEBP'];
    if (file_exists("assets/uploads/" . $nama_file)) {
        return "assets/uploads/" . $nama_file;
    }
    foreach ($exts as $ext) {
        if (file_exists("assets/uploads/" . $base . "." . $ext)) {
            return "assets/uploads/" . $base . "." . $ext;
        }
    }
    return '';
}

$cari        = isset($_GET['cari']) ? trim($_GET['cari']) : '';
$kategori_id = isset($_GET['kategori']) ? (int)$_GET['kategori'] : 0;

$pesan_sukses = '';
$pesan_error  = '';

if ($_SERVER['REQUEST_METHOD'] === 'POST' && isset($_POST['kirim_pesanan'])) {
    $produk_pilih  = isset($_POST['produk_pilih']) ? $_POST['produk_pilih'] : [];
    $jumlah_pilih  = isset($_POST['jumlah_pilih']) ? $_POST['jumlah_pilih'] : [];
    $nama_pembeli  = trim($_POST['nama_pembeli']);
    $no_wa         = trim($_POST['no_wa']);
    $jenis_layanan = trim($_POST['jenis_layanan']);
    $alamat        = trim($_POST['alamat']);
    $catatan       = trim($_POST['catatan']);

    if (empty($produk_pilih) || empty($nama_pembeli) || empty($no_wa)) {
        $pesan_error = "Mohon centang minimal 1 menu hidangan, serta isi nama dan nomor WhatsApp!";
    } elseif ($jenis_layanan === 'Pesan Antar (Delivery)' && empty($alamat)) {
        $pesan_error = "Alamat pengiriman wajib diisi untuk layanan Pesan Antar (Delivery)!";
    } else {
        $alamat_lengkap = ($jenis_layanan === 'Makan di Tempat (Dine-In)' && empty($alamat))
                          ? "Makan di Tempat (Dine-In)"
                          : "[" . $jenis_layanan . "] " . $alamat;

        $daftar_berhasil = [];
        $grand_total     = 0;

        foreach ($produk_pilih as $pid) {
            $pid = (int)$pid;
            $qty = isset($jumlah_pilih[$pid]) ? (int)$jumlah_pilih[$pid] : 1;
            if ($qty <= 0) $qty = 1;

            $stmt_p = mysqli_prepare($conn, "SELECT nama_produk, harga, stok FROM produk WHERE id = ?");
            mysqli_stmt_bind_param($stmt_p, "i", $pid);
            mysqli_stmt_execute($stmt_p);
            $item_pilih = mysqli_fetch_assoc(mysqli_stmt_get_result($stmt_p));

            if ($item_pilih && $qty <= $item_pilih['stok']) {
                $sub_total = $item_pilih['harga'] * $qty;
                $stmt_ins  = mysqli_prepare($conn, "INSERT INTO pesanan (produk_id, nama_pembeli, no_wa, alamat, jumlah, total_harga, catatan) VALUES (?, ?, ?, ?, ?, ?, ?)");
                mysqli_stmt_bind_param($stmt_ins, "isssiis", $pid, $nama_pembeli, $no_wa, $alamat_lengkap, $qty, $sub_total, $catatan);

                if (mysqli_stmt_execute($stmt_ins)) {
                    $sisa_stok = $item_pilih['stok'] - $qty;
                    $stmt_upd  = mysqli_prepare($conn, "UPDATE produk SET stok = ? WHERE id = ?");
                    mysqli_stmt_bind_param($stmt_upd, "ii", $sisa_stok, $pid);
                    mysqli_stmt_execute($stmt_upd);

                    $daftar_berhasil[] = $item_pilih['nama_produk'] . " (" . $qty . "x)";
                    $grand_total      += $sub_total;
                }
            }
        }

        if (!empty($daftar_berhasil)) {
            $pesan_sukses = "Pesanan berhasil dikirim: " . implode(", ", $daftar_berhasil) . ". Total: Rp " . number_format($grand_total, 0, ',', '.');
        } else {
            $pesan_error = "Pesanan gagal diproses atau stok menu tidak mencukupi.";
        }
    }
}

$kategori_list = mysqli_query($conn, "SELECT id, nama_kategori FROM kategori ORDER BY id ASC");

$sql = "SELECT produk.*, kategori.nama_kategori 
        FROM produk 
        JOIN kategori ON produk.kategori_id = kategori.id 
        WHERE 1=1";
$params = [];
$types  = "";

if ($cari !== '') {
    $sql .= " AND (produk.nama_produk LIKE ? OR produk.deskripsi LIKE ?)";
    $like = "%" . $cari . "%";
    $params[] = $like;
    $params[] = $like;
    $types   .= "ss";
}

if ($kategori_id > 0) {
    $sql .= " AND produk.kategori_id = ?";
    $params[] = $kategori_id;
    $types   .= "i";
}

$sql .= " ORDER BY produk.kategori_id ASC, produk.id ASC";
$stmt = mysqli_prepare($conn, $sql);
if (!empty($params)) {
    mysqli_stmt_bind_param($stmt, $types, ...$params);
}
mysqli_stmt_execute($stmt);
$result_produk = mysqli_stmt_get_result($stmt);

$menu_dropdown = mysqli_query($conn, "SELECT id, nama_produk, harga, stok FROM produk WHERE stok > 0 ORDER BY nama_produk ASC");
?>
<!DOCTYPE html>
<html lang="id">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title>Bale Rasa Indonesia - Restoran Keluarga & Katalog Kuliner</title>
    <link rel="stylesheet" href="assets/css/style.css">
</head>
<body>
    <header class="navbar-dark">
        <div class="container nav-flex">
            <a href="index.php" class="brand-logo-link">
                <img src="assets/images/bale-rasa-logo.svg" alt="Bale Rasa">
            </a>
            <nav class="nav-links-dark">
                <a href="#menu">Menu</a>
                <a href="#keunggulan">Keunggulan</a>
                <a href="#ulasan">Review</a>
                <a href="#pesan">Pesan</a>
                <a href="pages/pesanan_saya.php">Cek Pesanan</a>
                <?php if (isset($_SESSION['user_id']) && ($_SESSION['role'] ?? '') === 'admin'): ?>
                    <a href="pages/dashboard.php" class="btn btn-orange btn-sm">Dashboard Admin</a>
                <?php elseif (isset($_SESSION['user_id'])): ?>
                    <span style="color:#fdba74; font-size:0.9rem; font-weight:600;">Halo, <?= e($_SESSION['nama_lengkap']); ?></span>
                    <a href="auth/logout.php" class="btn btn-outline-orange btn-sm">Logout</a>
                <?php else: ?>
                    <a href="auth/login.php" class="btn btn-outline-orange btn-sm">Masuk</a>
                <?php endif; ?>
            </nav>
        </div>
    </header>

    <section class="hero-express">
        <div class="container hero-express-grid">
            <div class="hero-left">
                <span class="promo-pill">🔥 Restoran Keluarga Tepi Air · Dine-In & Delivery</span>
                <h1>Citarasa Nusantara, <span>hangat tersaji</span> untuk keluarga.</h1>
                <p>Nikmati suasana saung tepi air yang asri di Bale Rasa atau pesan langsung hidangan khas Indonesia ke rumah Anda dengan bahan segar pilihan.</p>
                <div class="hero-cta-group">
                    <a href="#menu" class="btn btn-orange">Lihat Menu</a>
                    <a href="#pesan" class="btn btn-outline-light">Pesan Sekarang</a>
                </div>

                <div class="hero-mini-stats">
                    <div class="mini-stat-box">
                        <strong>Setiap hari</strong>
                        <span>10.00–22.00 WIB</span>
                    </div>
                    <div class="mini-stat-box">
                        <strong>20+ Menu</strong>
                        <span>hidangan Nusantara</span>
                    </div>
                    <div class="mini-stat-box">
                        <strong>100% Halal</strong>
                        <span>bahan segar pilihan</span>
                    </div>
                </div>
            </div>

            <div class="hero-right">
                <?php
                $q_slide = mysqli_query($conn, "SELECT nama_produk, foto FROM produk WHERE foto IS NOT NULL AND foto != '' ORDER BY id ASC");
                $slides  = [];
                while (count($slides) < 5 && ($row_s = mysqli_fetch_assoc($q_slide))) {
                    $fp = cari_foto_menu($row_s['foto']);
                    if ($fp !== '') {
                        $row_s['path_valid'] = $fp;
                        $slides[] = $row_s;
                    }
                }
                if (!empty($slides)) {
                    $valid_slides = $slides;
                    while (count($slides) < 5) {
                        $slides[] = $valid_slides[count($slides) % count($valid_slides)];
                    }
                }
                $durasi_total = 15;
                $fallback_thumb = $slides[0]['path_valid'] ?? 'assets/uploads/resto.jpg';
                $thumb1 = $fallback_thumb;
                $thumb1_alt = 'Sate Maranggi';
                $q_thumb_sate = mysqli_query($conn, "SELECT nama_produk, foto FROM produk WHERE nama_produk LIKE 'Sate Maranggi%' AND foto IS NOT NULL AND foto != '' ORDER BY id ASC LIMIT 1");
                if ($row_thumb_sate = mysqli_fetch_assoc($q_thumb_sate)) {
                    $thumb1 = cari_foto_menu($row_thumb_sate['foto']) ?: $fallback_thumb;
                    $thumb1_alt = $row_thumb_sate['nama_produk'];
                }

                $thumb2 = $fallback_thumb;
                $thumb2_alt = 'Bebek Goreng';
                $q_thumb_bebek = mysqli_query($conn, "SELECT nama_produk, foto FROM produk WHERE nama_produk LIKE 'Bebek Goreng%' AND foto IS NOT NULL AND foto != '' ORDER BY id ASC LIMIT 1");
                if ($row_thumb_bebek = mysqli_fetch_assoc($q_thumb_bebek)) {
                    $thumb2 = cari_foto_menu($row_thumb_bebek['foto']) ?: $fallback_thumb;
                    $thumb2_alt = $row_thumb_bebek['nama_produk'];
                }
                ?>
                <div class="hero-collage">
                    <div class="collage-main">
                        <?php if (!empty($slides)): ?>
                            <?php foreach ($slides as $idx => $sl): ?>
                                <div class="slide-dynamic-box" style="animation-duration: <?= $durasi_total; ?>s; animation-delay: <?= ($idx * 3) - 0.5; ?>s;">
                                    <img src="<?= e($sl['path_valid']); ?>" alt="<?= e($sl['nama_produk']); ?>" loading="eager">
                                    <span class="floating-tag">🔥 <?= e($sl['nama_produk']); ?></span>
                                </div>
                            <?php endforeach; ?>
                        <?php else: ?>
                            <div class="menu-art-fallback">
                                <span>🍲</span>
                                <small>Bale Rasa Signature</small>
                            </div>
                        <?php endif; ?>
                    </div>
                    <div class="collage-sub-row">
                        <img src="<?= e($thumb1); ?>" alt="<?= e($thumb1_alt); ?>" class="collage-thumb" onerror="this.onerror=null;this.src='<?= e($fallback_thumb); ?>';">
                        <img src="<?= e($thumb2); ?>" alt="<?= e($thumb2_alt); ?>" class="collage-thumb" onerror="this.onerror=null;this.src='<?= e($fallback_thumb); ?>';">
                    </div>
                </div>
            </div>
        </div>
    </section>
    <main id="menu" class="container main-content">
        <div class="menu-header-bar">
            <h2>Menu <span>terfavorit</span></h2>
            <div class="category-pills">
                <a href="index.php#menu" class="pill-btn <?= ($kategori_id == 0) ? 'active' : ''; ?>">Semua</a>
                <?php mysqli_data_seek($kategori_list, 0); ?>
                <?php while ($kat = mysqli_fetch_assoc($kategori_list)): ?>
                    <a href="index.php?kategori=<?= $kat['id']; ?>#menu" class="pill-btn <?= ($kategori_id == $kat['id']) ? 'active' : ''; ?>">
                        <?= e($kat['nama_kategori']); ?>
                    </a>
                <?php endwhile; ?>
            </div>
        </div>

        <form method="GET" action="#menu" class="search-express-bar">
            <?php if ($kategori_id > 0): ?>
                <input type="hidden" name="kategori" value="<?= $kategori_id; ?>">
            <?php endif; ?>
            <input type="text" name="cari" value="<?= e($cari); ?>" placeholder="Cari gurame bakar, sate maranggi, pisang goreng, es kopi...">
            <button type="submit" class="btn btn-orange">Cari Menu</button>
            <?php if ($cari !== '' || $kategori_id > 0): ?>
                <a href="index.php#menu" class="btn btn-outline">Reset</a>
            <?php endif; ?>
        </form>

        <?php
        $produk_per_kategori = [];
        while ($item = mysqli_fetch_assoc($result_produk)) {
            $produk_per_kategori[$item['kategori_id']]['nama']    = $item['nama_kategori'];
            $produk_per_kategori[$item['kategori_id']]['items'][] = $item;
        }
        ?>

        <?php if (!empty($produk_per_kategori)): ?>
            <?php $no_kat = 1; foreach ($produk_per_kategori as $kid => $grup): ?>
                <div style="margin-bottom: 44px;">
                    <div style="border-bottom: 2px solid #f5f5f4; padding-bottom: 10px; margin-bottom: 20px;">
                        <span style="font-size: 0.78rem; font-weight: 700; letter-spacing: 1.5px; color: #f97316; text-transform: uppercase;">
                            0<?= $no_kat++; ?> · KATEGORI MENU
                        </span>
                        <h3 style="font-size: 1.55rem; font-weight: 800; color: #1c1917; margin-top: 2px;">
                            <?= e($grup['nama']); ?>
                        </h3>
                    </div>

                    <section class="express-menu-grid">
                        <?php foreach ($grup['items'] as $item): ?>
                            <article class="express-card">
                                <div class="express-card-img">
                                    <?php $path_foto = cari_foto_menu($item['foto']); ?>
                                    <?php if ($path_foto !== ''): ?>
                                        <img src="<?= e($path_foto); ?>" alt="<?= e($item['nama_produk']); ?>">
                                    <?php else: ?>
                                        <div class="menu-art-fallback">
                                            <span>🍽️</span>
                                            <small><?= e($item['nama_kategori']); ?></small>
                                        </div>
                                    <?php endif; ?>
                                    <span class="express-cat-tag"><?= e($item['nama_kategori']); ?></span>
                                </div>
                                <div class="express-card-body">
                                    <h3><?= e($item['nama_produk']); ?></h3>
                                    <p><?= e($item['deskripsi']); ?></p>
                                    <div class="express-card-footer">
                                        <div>
                                            <span class="express-price">Rp<?= number_format($item['harga'], 0, ',', '.'); ?></span>
                                            <small class="express-stok">Stok: <?= e($item['stok']); ?></small>
                                        </div>
                                        <?php if ($item['stok'] > 0): ?>
                                            <a href="index.php?pilih=<?= $item['id']; ?>#pesan" class="btn-plus-circle" title="Pesan Menu Ini">+</a>
                                        <?php else: ?>
                                            <span class="badge badge-danger">Habis</span>
                                        <?php endif; ?>
                                    </div>
                                </div>
                            </article>
                        <?php endforeach; ?>
                    </section>
                </div>
            <?php endforeach; ?>
        <?php else: ?>
            <p class="text-center" style="padding: 40px 0;">Menu yang Anda cari belum tersedia.</p>
        <?php endif; ?>
    </main>

    <section id="keunggulan" class="why-us-section">
        <div class="container">
            <div class="section-center-title">
                <h2>Kenapa <span>pilih kami?</span></h2>
                <p>Menghadirkan pengalaman bersantap keluarga di saung tepi air yang tenang maupun layanan pesan antar cepat.</p>
            </div>
            <div class="why-grid">
                <div class="why-card">
                    <div class="why-icon bg-soft-orange">🏡</div>
                    <h4>Saung Tepi Air</h4>
                    <p>Area makan outdoor & saung keluarga dengan suasana alam yang sejuk dan nyaman.</p>
                </div>
                <div class="why-card">
                    <div class="why-icon bg-soft-green">🌿</div>
                    <h4>Bahan Segar Pilihan</h4>
                    <p>Ikan, daging, dan rempah dipilih segar setiap hari dengan jaminan 100% halal.</p>
                </div>
                <div class="why-card">
                    <div class="why-icon bg-soft-amber">🔥</div>
                    <h4>Resep Autentik</h4>
                    <p>Diracik dari bumbu warisan Nusantara dengan cita rasa tradisional yang konsisten.</p>
                </div>
                <div class="why-card">
                    <div class="why-icon bg-soft-yellow">⚡</div>
                    <h4>Dine-In & Delivery</h4>
                    <p>Bisa pesan hidangan untuk makan di tempat maupun diantar hangat ke rumah.</p>
                </div>
            </div>
        </div>
    </section>

    <section id="ulasan" class="review-section">
        <div class="container">
            <div class="section-center-title">
                <h2>Apa kata <span>pelanggan?</span></h2>
                <p>Cerita asli dari para tamu yang telah bersantap di Bale Rasa Indonesia.</p>
            </div>
            <div class="review-grid">
                <div class="review-card">
                    <div class="review-user">
                        <div class="avatar-circle">E</div>
                        <div>
                            <strong>Erny Sagita</strong>
                            <div class="stars">★★★★★</div>
                        </div>
                    </div>
                    <p>"Suasana saung tepi airnya adem banget buat kumpul keluarga. Gurame bakar parapenya juara dan bumbunya meresap!"</p>
                </div>
                <div class="review-card">
                    <div class="review-user">
                        <div class="avatar-circle">D</div>
                        <div>
                            <strong>Dimas Pratama</strong>
                            <div class="stars">★★★★★</div>
                        </div>
                    </div>
                    <p>"Sate maranggi dan nasi liwetnya pas banget porsinya. Es kopi pandannya juga wangi dan segar."</p>
                </div>
                <div class="review-card">
                    <div class="review-user">
                        <div class="avatar-circle">F</div>
                        <div>
                            <strong>Faroh Habibah</strong>
                            <div class="stars">★★★★★</div>
                        </div>
                    </div>
                    <p>"Bisa pesan menu dulu lewat web sebelum datang ke saung atau minta diantar ke rumah. Praktis dan pelayanannya ramah."</p>
                </div>
            </div>
        </div>
    </section>
    <section id="pesan" class="order-dark-section">
        <div class="container order-split-grid">
            <div class="order-left-info">
                <h2>Siap bersantap di <span>Bale Rasa?</span></h2>
                <p>Centang menu favoritmu untuk makan di tempat (Dine-In) maupun pesan antar (Delivery), atau hubungi WhatsApp kami untuk reservasi saung keluarga.</p>
                <div class="hero-cta-group">
                    <a href="pages/pesanan_saya.php" class="btn btn-orange">Cek Status Pesanan</a>
                    <a href="https://wa.me" target="_blank" class="btn btn-outline-light">Reservasi via WA</a>
                </div>
            </div>
            <div class="order-form-card">
                <?php if ($pesan_sukses): ?><div class="alert alert-success"><?= e($pesan_sukses); ?></div><?php endif; ?>
                <?php if ($pesan_error): ?><div class="alert alert-danger"><?= e($pesan_error); ?></div><?php endif; ?>

                <form method="POST" action="#pesan" oninput="let tot=0; document.querySelectorAll('.m-row').forEach(r=>{let cb=r.querySelector('input[type=checkbox]'); let qt=r.querySelector('input[type=number]'); if(cb && cb.checked){tot += Number(cb.dataset.harga)*Number(qt.value||1);}}); document.getElementById('total-estimasi').innerText='Rp '+tot.toLocaleString('id-ID');">
                    <div class="form-group">
                        <label>Pilih Menu Hidangan (Bisa centang 1 atau banyak)</label>
                        <input type="text" placeholder="🔍 Ketik nama menu untuk mencari..." style="margin-bottom:8px; padding:8px 12px; font-size:0.88rem;" onkeyup="let q=this.value.toLowerCase(); document.querySelectorAll('.m-row').forEach(el=>el.style.display=el.innerText.toLowerCase().includes(q)?'flex':'none');">
                        
                        <div class="multi-menu-scroll" style="max-height: 155px; overflow-y: auto; border: 1px solid #e7e5e4; border-radius: 10px; padding: 4px 10px; background: #fafaf9;">
                            <?php $pilih_id = isset($_GET['pilih']) ? (int)$_GET['pilih'] : 0; ?>
                            <?php while ($m = mysqli_fetch_assoc($menu_dropdown)): ?>
                                <div class="m-row" style="display:flex; justify-content:space-between; align-items:center; gap:10px; padding:7px 2px; border-bottom:1px solid #e7e5e4;">
                                    <label style="display:flex; align-items:center; gap:8px; margin:0; cursor:pointer; font-weight:normal; flex:1;">
                                        <input type="checkbox" name="produk_pilih[]" value="<?= $m['id']; ?>" data-harga="<?= $m['harga']; ?>" <?= ($pilih_id == $m['id']) ? 'checked' : ''; ?> style="width:16px; height:16px; accent-color:#f97316; flex-shrink:0;">
                                        <span style="font-size:0.86rem; line-height:1.3;">
                                            <strong><?= e($m['nama_produk']); ?></strong> — Rp <?= number_format($m['harga'], 0, ',', '.'); ?> <small style="color:#78716c;">(Stok: <?= $m['stok']; ?>)</small>
                                        </span>
                                    </label>
                                    <input type="number" name="jumlah_pilih[<?= $m['id']; ?>]" min="1" max="<?= $m['stok']; ?>" value="1" style="width:54px; padding:4px 6px; text-align:center; font-size:0.85rem; flex-shrink:0;">
                                </div>
                            <?php endwhile; ?>
                        </div>
                    </div>

                    <div id="box-estimasi" style="background:#fff7ed; border:1px solid #fed7aa; padding:10px 14px; border-radius:10px; margin-bottom:14px; display:flex; justify-content:space-between; align-items:center;">
                        <span style="font-size:0.88rem; color:#7c2d12; font-weight:600;">Estimasi Total Pesanan:</span>
                        <strong id="total-estimasi" style="font-size:1.05rem; color:#ea580c;">Rp 0</strong>
                    </div>

                    <div class="form-row-2">
                        <div class="form-group">
                            <label for="nama_pembeli">Nama Kamu</label>
                            <input type="text" id="nama_pembeli" name="nama_pembeli" value="<?= isset($_SESSION['nama_lengkap']) ? e($_SESSION['nama_lengkap']) : ''; ?>" required placeholder="Nama lengkap">
                        </div>
                        <div class="form-group">
                            <label for="no_wa">WhatsApp</label>
                            <input type="text" id="no_wa" name="no_wa" required placeholder="08xxxxxxxxxx">
                        </div>
                    </div>

                    <div class="form-group">
                        <label for="jenis_layanan">Jenis Layanan</label>
                        <select id="jenis_layanan" name="jenis_layanan" required>
                            <option value="Makan di Tempat (Dine-In)">Makan di Tempat (Dine-In)</option>
                            <option value="Pesan Antar (Delivery)">Pesan Antar (Delivery)</option>
                        </select>
                    </div>

                    <div class="form-group">
                        <label for="alamat">Alamat Pengiriman <small style="color:#78716c; font-weight:normal;">(Kosongkan jika Makan di Tempat)</small></label>
                        <input type="text" id="alamat" name="alamat" placeholder="Contoh: Jl. Kemang Raya No. 45, Jakarta Selatan">
                    </div>

                    <div class="form-group">
                        <label for="catatan">Catatan (Opsional)</label>
                        <input type="text" id="catatan" name="catatan" placeholder="Contoh: sambal dipisah, datang jam 19.00">
                    </div>

                    <button type="submit" name="kirim_pesanan" class="btn btn-orange btn-block">Konfirmasi Pesanan</button>
                </form>
            </div>
        </div>

        <footer class="container footer-3-col">
            <div class="f-col-brand">
                <a href="index.php" class="brand-logo-link"><img src="assets/images/bale-rasa-logo.svg" alt="Bale Rasa"></a>
                <p>Bale Rasa Indonesia adalah restoran keluarga bernuansa saung tepi air yang menyajikan hidangan tradisional Nusantara dengan resep autentik, segar, dan halal.</p>
            </div>
            <div class="f-col-links">
                <h4>Tautan Penting</h4>
                <a href="#menu">Menu Makanan</a>
                <a href="#keunggulan">Fasilitas & Keunggulan</a>
                <a href="#ulasan">Ulasan Tamu</a>
                <a href="pages/pesanan_saya.php">Cek Status Pesanan</a>
            </div>
            <div class="f-col-contact">
                <h4>Lokasi & Kontak</h4>
                <p>Jl. Kemang Raya No. 45, Jakarta Selatan</p>
                <p>10.00 - 22.00 WIB (Setiap Hari)</p>
                <p>WhatsApp: 0812-3456-7890</p>
            </div>
        </footer>

        <div class="container footer-copyright">
            <p>&copy; <?= date('Y'); ?> Bale Rasa Indonesia. Hak cipta dilindungi.</p>
        </div>
    </section>
</body>
</html>
