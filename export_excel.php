<?php
include 'db.php';

// Header agar file langsung diunduh sebagai Excel
header("Content-type: application/vnd-ms-excel");
header("Content-Disposition: attachment; filename=Laporan_PDAM_Tirta_Siak.xls");

// Ambil data bulan & tahun saat ini
$bulan = isset($_GET['bulan']) ? $_GET['bulan'] : date('m');
$tahun = isset($_GET['tahun']) ? $_GET['tahun'] : date('Y');
$data = mysqli_query($conn, "SELECT * FROM laporan_pekerjaan WHERE MONTH(tanggal)='$bulan' AND YEAR(tanggal)='$tahun'");


// Hitung jumlah pipa
$count_jdb = mysqli_num_rows(mysqli_query($conn, "SELECT * FROM laporan_pekerjaan WHERE jenis_pipa='JDB' AND MONTH(tanggal)='$bulan' AND YEAR(tanggal)='$tahun'"));
$count_jdl = mysqli_num_rows(mysqli_query($conn, "SELECT * FROM laporan_pekerjaan WHERE jenis_pipa='JDL' AND MONTH(tanggal)='$bulan' AND YEAR(tanggal)='$tahun'"));
$count_jdu = mysqli_num_rows(mysqli_query($conn, "SELECT * FROM laporan_pekerjaan WHERE jenis_pipa='JDU' AND MONTH(tanggal)='$bulan' AND YEAR(tanggal)='$tahun'"));
?>

<h2 style="text-align:center; text-transform:uppercase;">
    PDAM TIRTA SIAK BULAN <?= strtoupper(date('F Y')) ?>
</h2>

<table border="1" cellspacing="0" cellpadding="5">
    <tr style="background:#007bff; color:white; text-align:center;">
        <th>No</th>
        <th>Tanggal</th>
        <th>Jenis Pekerjaan</th>
        <th>Jenis Pipa</th>
        <th>Ukuran Pipa</th>
        <th>Alamat</th>
        <th>DMA</th>
        <th>Keterangan</th>
        <th>Foto Bukti</th>
    </tr>
    <?php
    $no = 1;
    while ($row = mysqli_fetch_assoc($data)) {
        echo "<tr>
            <td>{$no}</td>
            <td>{$row['tanggal']}</td>
            <td>{$row['jenis_pekerjaan']}</td>
            <td>{$row['jenis_pipa']}</td>
            <td>{$row['ukuran_pipa']}</td>
            <td>{$row['alamat_pekerjaan']}</td>
            <td>{$row['dma_pekerjaan']}</td>
            <td>{$row['keterangan']}</td>
            <td>{$row['foto_bukti']}</td>
        </tr>";
        $no++;
    }
    ?>
</table>

<br><br>
<b>KETERANGAN:</b><br>
Jumlah Pipa JDL : <?= $count_jdl ?><br>
Jumlah Pipa JDB : <?= $count_jdb ?><br>
Jumlah Pipa JDU : <?= $count_jdu ?><br>
