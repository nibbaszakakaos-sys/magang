<?php
$host = "localhost";
$user = "root";
$pass = ""; // kosongkan jika pakai default XAMPP
$db   = "pdam";

// Buat koneksi
$conn = mysqli_connect($host, $user, $pass, $db);

// Cek koneksi
if (!$conn) {
    die("Koneksi gagal: " . mysqli_connect_error());
}
?>
