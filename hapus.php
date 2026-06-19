<?php
include 'db.php';

if (isset($_GET['id'])) {
    $id = $_GET['id'];

    // Hapus foto dari folder upload
    $result = mysqli_query($conn, "SELECT foto_bukti FROM laporan_pekerjaan WHERE id='$id'");
    $data = mysqli_fetch_assoc($result);
    if ($data && file_exists($data['foto_bukti'])) {
        unlink($data['foto_bukti']);
    }

    // Hapus data dari database
    $query = "DELETE FROM laporan_pekerjaan WHERE id='$id'";
    if (mysqli_query($conn, $query)) {
        echo "<script>alert('✅ Data berhasil dihapus!'); window.location='tampil.php';</script>";
    } else {
        echo "<script>alert('❌ Gagal menghapus data!'); window.location='tampil.php';</script>";
    }
} else {
    header('Location: tampil.php');
}
?>
