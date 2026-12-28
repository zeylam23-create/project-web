<?php
require_once '../config/koneksi.php';
cek_admin();

$id = isset($_GET['id']) ? (int)$_GET['id'] : 0;

if ($id > 0) {
    $stmt_get = mysqli_prepare($conn, "SELECT foto FROM produk WHERE id = ?");
    mysqli_stmt_bind_param($stmt_get, "i", $id);
    mysqli_stmt_execute($stmt_get);
    $data = mysqli_fetch_assoc(mysqli_stmt_get_result($stmt_get));

    if ($data) {
        $stmt_del = mysqli_prepare($conn, "DELETE FROM produk WHERE id = ?");
        mysqli_stmt_bind_param($stmt_del, "i", $id);

        if (mysqli_stmt_execute($stmt_del)) {
            if (!empty($data['foto'])) {
                $stmt_cek = mysqli_prepare($conn, "SELECT COUNT(*) as jml FROM produk WHERE foto = ?");
                mysqli_stmt_bind_param($stmt_cek, "s", $data['foto']);
                mysqli_stmt_execute($stmt_cek);
                $sisa = mysqli_fetch_assoc(mysqli_stmt_get_result($stmt_cek));

                if ($sisa['jml'] == 0 && file_exists("../assets/uploads/" . $data['foto'])) {
                    unlink("../assets/uploads/" . $data['foto']);
                }
            }
            header("Location: dashboard.php?pesan=Menu berhasil dihapus");
            exit;
        }
    }
}

header("Location: dashboard.php");
exit;
?>
