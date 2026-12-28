<?php
if (session_status() === PHP_SESSION_NONE) {
    session_start();
}

$host = "localhost";
$user = "root";
$pass = "";
$db   = "db_toko_umkm";

$conn = mysqli_connect($host, $user, $pass, $db);

if (!$conn) {
    die("Koneksi database gagal: " . mysqli_connect_error());
}

mysqli_set_charset($conn, "utf8mb4");

function e($string) {
    return htmlspecialchars((string)$string, ENT_QUOTES, 'UTF-8');
}

function nama_file_menu($nama_produk, $ext) {
    $slug = strtolower(trim(preg_replace('/[^a-zA-Z0-9]+/', '-', $nama_produk), '-'));
    if ($slug === '') {
        $slug = 'menu';
    }

    return $slug . '-' . bin2hex(random_bytes(4)) . '.' . $ext;
}

function cek_admin() {
    if (!isset($_SESSION['user_id'])) {
        header("Location: ../auth/login.php");
        exit;
    }

    if (($_SESSION['role'] ?? '') !== 'admin') {
        http_response_code(403);
        exit('Akses hanya untuk admin.');
    }
}
?>
