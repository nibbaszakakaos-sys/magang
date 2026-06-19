<?php
$conn = mysqli_connect("localhost", "root", "", "pdam", 3307);


if ($conn) {
    echo "✅ Koneksi berhasil";
} else {
    echo "❌ Gagal koneksi: " . mysqli_connect_error();
}
?>
