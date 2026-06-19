<?php
session_start();
// If not logged in, kick to login page
if (!isset($_SESSION['user_id'])) {
    header('Location: login.php');
    exit;
}
// Optional: role-based restriction
// if ($_SESSION['role'] !== 'admin') { /* restrict certain actions */ }
?>
<?php
include 'db.php';

// === Proses Simpan Data ===
if ($_SERVER['REQUEST_METHOD'] === 'POST') {
    $jenis_pekerjaan  = $_POST['jenis_pekerjaan'];
    $ukuran_pipa      = $_POST['ukuran_pipa'];
    $alamat_pekerjaan = $_POST['alamat_pekerjaan'];
    $dma_pekerjaan    = $_POST['dma_pekerjaan'];
    $keterangan       = $_POST['keterangan'];

    // Tentukan jenis pipa otomatis
    if ($ukuran_pipa >= 90 && $ukuran_pipa <= 110) {
        $jenis_pipa = 'JDB';
    } elseif ($ukuran_pipa >= 120 && $ukuran_pipa <= 250) {
        $jenis_pipa = 'JDL';
    } elseif ($ukuran_pipa > 250) {
        $jenis_pipa = 'JDU';
    } else {
        $jenis_pipa = 'Tidak Diketahui';
    }

    // Upload foto
    $upload_dir = "upload/";
    if (!is_dir($upload_dir)) mkdir($upload_dir, 0777, true);

    $foto_name = $_FILES['foto_bukti']['name'];
    $tmp_name  = $_FILES['foto_bukti']['tmp_name'];
    $target_path = $upload_dir . time() . "_" . basename($foto_name);

    if (move_uploaded_file($tmp_name, $target_path)) {
        $foto_bukti = $target_path;
    } else {
        $foto_bukti = "";
    }

    // Simpan ke database
    $tanggal = date('Y-m-d');
    $sql = "INSERT INTO laporan_pekerjaan 
            (tanggal, jenis_pekerjaan, jenis_pipa, ukuran_pipa, alamat_pekerjaan, dma_pekerjaan, keterangan, foto_bukti)
            VALUES 
            ('$tanggal', '$jenis_pekerjaan', '$jenis_pipa', '$ukuran_pipa', '$alamat_pekerjaan', '$dma_pekerjaan', '$keterangan', '$foto_bukti')";

    if (mysqli_query($conn, $sql)) {
        echo "<div style='text-align:center; margin:20px;'>
                <h3 style='color:green;'>✅ Data berhasil disimpan!</h3>
                <a href='index.php' style='margin-right:15px;'>← Kembali ke Form</a>
                <a href='export_excel.php' style='color:blue;'>📊 Export ke Excel</a>
              </div>";
    } else {
        echo "<h3 style='color:red;'>❌ Gagal menyimpan data:</h3> " . mysqli_error($conn);
    }
}

// === Ambil data dari database untuk ditampilkan ===
$data = mysqli_query($conn, "SELECT * FROM laporan_pekerjaan ORDER BY id DESC");
?>

<!DOCTYPE html>
<html lang="id">
<head>
    <meta charset="UTF-8">
    <title>Laporan Pekerjaan</title>
    <style>
        body {
            font-family: Arial, sans-serif;
            background: #f5f5f5;
            margin: 30px;
        }
        h2 {
            text-align: center;
            color: #333;
        }
        table {
            width: 100%;
            border-collapse: collapse;
            background: #fff;
            margin-top: 20px;
        }
        th, td {
            border: 1px solid #ddd;
            padding: 10px;
            text-align: center;
        }
        th {
            background: #007bff;
            color: white;
        }
        tr:nth-child(even) {
            background: #f9f9f9;
        }
        img {
            width: 100px;
            border-radius: 6px;
        }
        .actions a {
            text-decoration: none;
            font-weight: bold;
            padding: 6px 10px;
            border-radius: 4px;
        }
        .actions a.edit {
            background-color: #ffc107;
            color: black;
        }
        .actions a.delete {
            background-color: #dc3545;
            color: white;
        }
        .actions a:hover {
            opacity: 0.8;
        }
    </style>
</head>
<body>

<h2>📋 Data Laporan Pekerjaan</h2>

<table>
    <tr>
        <th>No</th>
        <th>Tanggal</th>
        <th>Jenis Pekerjaan</th>
        <th>Jenis Pipa</th>
        <th>Ukuran Pipa</th>
        <th>Alamat</th>
        <th>DMA</th>
        <th>Keterangan</th>
        <th>Foto Bukti</th>
        <th>Aksi</th>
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
                <td><img src='{$row['foto_bukti']}' alt='foto'></td>
                <td class='actions'>
                    <a href='edit.php?id={$row['id']}' class='edit'>✏️ Edit</a>
                    <a href='hapus.php?id={$row['id']}' class='delete' onclick=\"return confirm('Yakin hapus data ini?')\">🗑️ Hapus</a>
                </td>
              </tr>";
        $no++;
    }
    ?>
</table>

</body>
</html>
