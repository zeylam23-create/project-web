DROP DATABASE IF EXISTS db_toko_umkm;
CREATE DATABASE db_toko_umkm;
USE db_toko_umkm;

CREATE TABLE users (
    id INT AUTO_INCREMENT PRIMARY KEY,
    nama_lengkap VARCHAR(100) NOT NULL,
    username VARCHAR(50) NOT NULL UNIQUE,
    password VARCHAR(255) NOT NULL,
    role ENUM('admin', 'user') NOT NULL DEFAULT 'user',
    created_at TIMESTAMP DEFAULT CURRENT_TIMESTAMP
) ENGINE=InnoDB;

CREATE TABLE kategori (
    id INT AUTO_INCREMENT PRIMARY KEY,
    nama_kategori VARCHAR(100) NOT NULL
) ENGINE=InnoDB;

CREATE TABLE produk (
    id INT AUTO_INCREMENT PRIMARY KEY,
    kategori_id INT NOT NULL,
    nama_produk VARCHAR(150) NOT NULL,
    harga INT NOT NULL,
    stok INT NOT NULL DEFAULT 20,
    deskripsi TEXT,
    foto VARCHAR(255) DEFAULT NULL,
    created_at TIMESTAMP DEFAULT CURRENT_TIMESTAMP,
    CONSTRAINT fk_produk_kategori FOREIGN KEY (kategori_id) 
        REFERENCES kategori(id) ON DELETE RESTRICT ON UPDATE CASCADE
) ENGINE=InnoDB;

CREATE TABLE pesanan (
    id INT AUTO_INCREMENT PRIMARY KEY,
    produk_id INT NOT NULL,
    nama_pembeli VARCHAR(100) NOT NULL,
    no_wa VARCHAR(25) NOT NULL,
    alamat TEXT NOT NULL,
    jumlah INT NOT NULL DEFAULT 1,
    total_harga INT NOT NULL,
    catatan VARCHAR(255) DEFAULT NULL,
    status_pesanan ENUM('Pending', 'Diproses', 'Selesai') NOT NULL DEFAULT 'Pending',
    tanggal_pesan TIMESTAMP DEFAULT CURRENT_TIMESTAMP,
    CONSTRAINT fk_pesanan_produk FOREIGN KEY (produk_id) 
        REFERENCES produk(id) ON DELETE CASCADE ON UPDATE CASCADE
) ENGINE=InnoDB;

INSERT INTO kategori (nama_kategori) VALUES 
('Ikan & Seafood'),
('Daging & Sate'),
('Nasi & Mie'),
('Minuman Segar');

INSERT INTO users (nama_lengkap, username, password, role) VALUES 
('Admin Bale Rasa', 'admin', '$2y$12$gGhTUNFNdmYpl1tJLuCWRuRoL4RTktezmZaJppRyt3LDye.eim/Zq', 'admin');

INSERT INTO produk (kategori_id, nama_produk, harga, stok, deskripsi, foto) VALUES
(1, 'Gurame Bakar Parape', 95000, 15, 'Ikan gurame segar dibakar dengan olesan bumbu parape manis gurih khas Nusantara.', '1798345762_6b30942240c5f.png'),
(1, 'Udang Bakar Madu', 78000, 20, 'Udang pilihan dibakar dengan saus madu karamel dan rempah tradisional.', '1798345862_6b309486359dd.jpg'),
(2, 'Ayam Bakar Taliwang', 48000, 25, 'Ayam kampung muda dibakar dengan bumbu pedas gurih khas Taliwang.', '1798346129_6b309591187b8.png'),
(2, 'Sate Maranggi', 62000, 30, 'Potongan daging sapi empuk yang dimarinasi rempah manis gurih dan dibakar arang.', '1798346261_6b309615c855f.png'),
(3, 'Nasi Liwet Komplit', 42000, 25, 'Nasi liwet gurih santan dan daun salam disajikan lengkap dengan lauk pendamping.', '1798346486_6b3096f652efd.png'),
(4, 'Es Kopi Gula Aren', 24000, 40, 'Perpaduan espresso kopi pilihan dengan susu segar dan gula aren murni.', '1798346715_6b3097dbc1fa4.png'),
(4, 'Es Kopi Pandan', 26000, 35, 'Kopi susu dingin dengan aroma ekstrak daun pandan wangi yang lembut.', '1798346948_6b3098c4abd3c.png'),
(4, 'Es Markisa Bunga Telang', 28000, 30, 'Kesegaran buah markisa asam manis berpadu sari bunga telang alami.', '1798347367_6b309a6717c16.png'),
(4, 'Es Teh Leci', 22000, 45, 'Teh seduh dingin dengan sirup buah leci manis dan potongan buah leci segar.', '1798347912_6b309c8829a52.png'),
(4, 'Es Cendol', 25000, 35, 'Minuman tradisional cendol hijau lembut dengan kuah santan gurih dan gula merah.', '1798348085_6b309d35050f4.png');
