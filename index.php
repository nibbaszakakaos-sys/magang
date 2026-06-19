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

// === PAGINATION SETUP ===
$limit = isset($_GET['limit']) ? (int)$_GET['limit'] : 10;
$page = isset($_GET['page']) ? (int)$_GET['page'] : 1;
$offset = ($page - 1) * $limit;
if ($limit < 1) $limit = 10;
if ($page < 1) $page = 1;

// === FILTERS ===
$bulan = isset($_GET['bulan']) && is_numeric($_GET['bulan']) ? sprintf('%02d', $_GET['bulan']) : date('m');
$tahun = isset($_GET['tahun']) && is_numeric($_GET['tahun']) ? $_GET['tahun'] : date('Y');
$filter_jenis_pekerjaan = isset($_GET['jenis_pekerjaan']) ? trim($_GET['jenis_pekerjaan']) : '';
$filter_jenis_pipa = isset($_GET['jenis_pipa']) ? trim($_GET['jenis_pipa']) : '';
$filter_dma = isset($_GET['dma']) ? trim($_GET['dma']) : '';
$filter_alamat = isset($_GET['alamat']) ? trim($_GET['alamat']) : '';
$sort = isset($_GET['sort']) ? $_GET['sort'] : 'tanggal';
$order = isset($_GET['order']) && in_array(strtolower($_GET['order']), ['asc','desc']) ? strtolower($_GET['order']) : 'desc';

$allowed_sort = ['tanggal','jenis_pekerjaan','jenis_pipa','ukuran_pipa','dma_pekerjaan','alamat_pekerjaan'];
if (!in_array($sort, $allowed_sort)) $sort = 'tanggal';

// === BUILD WHERE CLAUSE ===
$where = "WHERE MONTH(tanggal)=? AND YEAR(tanggal)=?";
$params = [$bulan, $tahun];
$types = 'ss';

if ($filter_jenis_pekerjaan !== '') {
    $where .= " AND jenis_pekerjaan=?";
    $params[] = $filter_jenis_pekerjaan;
    $types .= 's';
}
if ($filter_jenis_pipa !== '') {
    $where .= " AND jenis_pipa=?";
    $params[] = $filter_jenis_pipa;
    $types .= 's';
}
if ($filter_dma !== '') {
    $where .= " AND dma_pekerjaan=?";
    $params[] = $filter_dma;
    $types .= 's';
}
if ($filter_alamat !== '') {
    $where .= " AND alamat_pekerjaan LIKE ?";
    $params[] = "%" . $filter_alamat . "%";
    $types .= 's';
}

// === COUNT TOTAL ===
$count_sql = "SELECT COUNT(*) as total FROM laporan_pekerjaan $where";
$stmt_count = mysqli_prepare($conn, $count_sql);
mysqli_stmt_bind_param($stmt_count, $types, ...$params);
mysqli_stmt_execute($stmt_count);
$total_rows = mysqli_fetch_assoc(mysqli_stmt_get_result($stmt_count))['total'];
$total_pages = ceil($total_rows / $limit);
if ($page > $total_pages && $total_pages > 0) $page = $total_pages;
$offset = ($page - 1) * $limit;

// === FETCH DATA ===
$data_sql = "SELECT * FROM laporan_pekerjaan $where ORDER BY $sort $order LIMIT ? OFFSET ?";
$stmt_data = mysqli_prepare($conn, $data_sql);
$types_data = $types . 'ii';
$params_data = array_merge($params, [$limit, $offset]);
mysqli_stmt_bind_param($stmt_data, $types_data, ...$params_data);
mysqli_stmt_execute($stmt_data);
$data = mysqli_stmt_get_result($stmt_data);

// === SUMMARY COUNTS ===
$summary_sql = "SELECT
    SUM(CASE WHEN jenis_pipa='JDL' THEN 1 ELSE 0 END) as count_jdl,
    SUM(CASE WHEN jenis_pipa='JDB' THEN 1 ELSE 0 END) as count_jdb,
    SUM(CASE WHEN jenis_pipa='JDU' THEN 1 ELSE 0 END) as count_jdu,
    COUNT(*) as total
FROM laporan_pekerjaan WHERE MONTH(tanggal)=? AND YEAR(tanggal)=?";
$stmt_summary = mysqli_prepare($conn, $summary_sql);
mysqli_stmt_bind_param($stmt_summary, 'ss', $bulan, $tahun);
mysqli_stmt_execute($stmt_summary);
$summary = mysqli_fetch_assoc(mysqli_stmt_get_result($stmt_summary));

// === CHART DATA ===
$chart_pekerjaan_sql = "SELECT jenis_pekerjaan, COUNT(*) as total FROM laporan_pekerjaan WHERE MONTH(tanggal)=? AND YEAR(tanggal)=? GROUP BY jenis_pekerjaan ORDER BY total DESC";
$stmt_cp = mysqli_prepare($conn, $chart_pekerjaan_sql);
mysqli_stmt_bind_param($stmt_cp, 'ss', $bulan, $tahun);
mysqli_stmt_execute($stmt_cp);
$cp_result = mysqli_stmt_get_result($stmt_cp);
$pekerjaan_labels = []; $pekerjaan_data = [];
while ($r = mysqli_fetch_assoc($cp_result)) { $pekerjaan_labels[] = $r['jenis_pekerjaan']; $pekerjaan_data[] = $r['total']; }

$chart_pipa_sql = "SELECT ukuran_pipa, COUNT(*) as total FROM laporan_pekerjaan WHERE MONTH(tanggal)=? AND YEAR(tanggal)=? AND ukuran_pipa!='' GROUP BY ukuran_pipa ORDER BY total DESC LIMIT 8";
$stmt_cp2 = mysqli_prepare($conn, $chart_pipa_sql);
mysqli_stmt_bind_param($stmt_cp2, 'ss', $bulan, $tahun);
mysqli_stmt_execute($stmt_cp2);
$cp2_result = mysqli_stmt_get_result($stmt_cp2);
$ukuran_labels = []; $ukuran_data = [];
while ($r = mysqli_fetch_assoc($cp2_result)) { $ukuran_labels[] = $r['ukuran_pipa'] . ' mm'; $ukuran_data[] = $r['total']; }

// === DROPDOWN LISTS ===
$list_pekerjaan = mysqli_query($conn, "SELECT DISTINCT jenis_pekerjaan FROM laporan_pekerjaan ORDER BY jenis_pekerjaan ASC");
$list_pipa = mysqli_query($conn, "SELECT DISTINCT jenis_pipa FROM laporan_pekerjaan ORDER BY jenis_pipa ASC");
$list_dma = mysqli_query($conn, "SELECT DISTINCT dma_pekerjaan FROM laporan_pekerjaan ORDER BY dma_pekerjaan ASC");

$nama_bulan = date('F Y', mktime(0,0,0,$bulan,1,$tahun));

// Toast message from redirect
$toast = '';
if (isset($_GET['status'])) {
    if ($_GET['status'] === 'success') $toast = ['type'=>'success','msg'=>'Data berhasil disimpan!'];
    if ($_GET['status'] === 'updated') $toast = ['type'=>'success','msg'=>'Data berhasil diperbarui!'];
    if ($_GET['status'] === 'deleted') $toast = ['type'=>'success','msg'=>'Data berhasil dihapus!'];
    if ($_GET['status'] === 'error') $toast = ['type'=>'error','msg'=>'Terjadi kesalahan. Silakan coba lagi.'];
}
?>

<!DOCTYPE html>
<html lang="id" data-theme="light">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title>Dashboard — PDAM Tirta Siak</title>
    <link rel="preconnect" href="https://fonts.googleapis.com">
    <link href="https://fonts.googleapis.com/css2?family=Inter:wght@300;400;500;600;700;800&display=swap" rel="stylesheet">
    <script src="https://cdn.jsdelivr.net/npm/chart.js@4.4.1/dist/chart.umd.min.js"></script>
    <style>
        :root {
            --bg: #f1f5f9; --surface: #ffffff; --surface-2: #f8fafc;
            --text: #0f172a; --text-2: #475569; --text-3: #94a3b8;
            --border: #e2e8f0; --border-2: #cbd5e1;
            --primary: #2563eb; --primary-2: #1d4ed8; --primary-light: #dbeafe;
            --success: #059669; --success-light: #d1fae5;
            --warning: #d97706; --warning-light: #fef3c7;
            --danger: #dc2626; --danger-light: #fee2e2;
            --info: #0891b2; --info-light: #cffafe;
            --sidebar-bg: linear-gradient(180deg, #0f172a 0%, #1e293b 100%);
            --sidebar-w: 260px; --header-h: 64px;
            --radius: 12px; --radius-sm: 8px;
            --shadow: 0 1px 3px rgba(0,0,0,0.08), 0 1px 2px rgba(0,0,0,0.06);
            --shadow-md: 0 4px 12px rgba(0,0,0,0.08), 0 2px 4px rgba(0,0,0,0.05);
            --shadow-lg: 0 10px 30px rgba(0,0,0,0.10);
        }
        [data-theme="dark"] {
            --bg: #0f172a; --surface: #1e293b; --surface-2: #334155;
            --text: #f1f5f9; --text-2: #cbd5e1; --text-3: #64748b;
            --border: #334155; --border-2: #475569;
            --primary: #3b82f6; --primary-2: #2563eb; --primary-light: rgba(59,130,246,0.15);
            --success: #10b981; --success-light: rgba(16,185,129,0.15);
            --warning: #f59e0b; --warning-light: rgba(245,158,11,0.15);
            --danger: #ef4444; --danger-light: rgba(239,68,68,0.15);
            --info: #06b6d4; --info-light: rgba(6,182,212,0.15);
            --sidebar-bg: linear-gradient(180deg, #020617 0%, #0f172a 100%);
            --shadow: 0 1px 3px rgba(0,0,0,0.3), 0 1px 2px rgba(0,0,0,0.2);
            --shadow-md: 0 4px 12px rgba(0,0,0,0.4);
        }
        * { box-sizing: border-box; margin: 0; padding: 0; }
        body { font-family: 'Inter', system-ui, sans-serif; background: var(--bg); color: var(--text); display: flex; min-height: 100vh; font-size: 14px; line-height: 1.5; transition: background 0.3s, color 0.3s; }
        
        /* SIDEBAR */
        .sidebar { width: var(--sidebar-w); background: var(--sidebar-bg); position: fixed; height: 100vh; top: 0; left: 0; z-index: 300; display: flex; flex-direction: column; overflow: hidden; transition: transform 0.3s ease; }
        .sidebar-overlay { display: none; position: fixed; inset: 0; background: rgba(0,0,0,0.5); z-index: 299; backdrop-filter: blur(2px); }
        .sidebar-logo { padding: 24px 20px; display: flex; align-items: center; gap: 12px; border-bottom: 1px solid rgba(255,255,255,0.08); }
        .sidebar-logo img { width: 36px; height: 36px; object-fit: contain; filter: drop-shadow(0 2px 4px rgba(0,0,0,0.2)); }
        .sidebar-logo-text { display: flex; flex-direction: column; }
        .sidebar-logo-text .brand { font-size: 13px; font-weight: 700; color: #fff; letter-spacing: 0.5px; }
        .sidebar-logo-text .sub { font-size: 11px; color: #38bdf8; font-weight: 500; }
        .sidebar-section { padding: 20px 16px 8px; font-size: 10px; font-weight: 700; letter-spacing: 1.2px; color: rgba(255,255,255,0.35); text-transform: uppercase; }
        .sidebar nav { flex: 1; padding: 0 12px; overflow-y: auto; }
        .nav-item { display: flex; align-items: center; gap: 11px; padding: 11px 14px; border-radius: var(--radius-sm); color: rgba(255,255,255,0.55); text-decoration: none; font-size: 13.5px; font-weight: 500; margin-bottom: 2px; transition: all 0.2s; position: relative; border: 1px solid transparent; }
        .nav-item .icon { width: 20px; height: 20px; display: flex; align-items: center; justify-content: center; font-size: 16px; flex-shrink: 0; }
        .nav-item:hover { background: rgba(255,255,255,0.07); color: rgba(255,255,255,0.9); }
        .nav-item.active { background: linear-gradient(135deg, rgba(56,189,248,0.2), rgba(37,99,235,0.15)); color: #fff; border-color: rgba(56,189,248,0.25); }
        .nav-item.active::before { content: ''; position: absolute; left: 0; top: 20%; height: 60%; width: 3px; border-radius: 0 2px 2px 0; background: linear-gradient(180deg, #38bdf8, #3b82f6); }
        .sidebar-footer { padding: 16px 12px; border-top: 1px solid rgba(255,255,255,0.08); }
        .sidebar-footer a { display: flex; align-items: center; gap: 10px; padding: 10px 14px; border-radius: var(--radius-sm); color: rgba(255,255,255,0.4); text-decoration: none; font-size: 13px; font-weight: 500; transition: all 0.2s; }
        .sidebar-footer a:hover { background: rgba(239,68,68,0.15); color: #fca5a5; }
        .mobile-toggle { display: none; position: fixed; top: 16px; left: 16px; z-index: 400; width: 40px; height: 40px; border-radius: 10px; background: var(--surface); border: 1px solid var(--border); box-shadow: var(--shadow-md); align-items: center; justify-content: center; cursor: pointer; font-size: 18px; color: var(--text); }
        
        /* HEADER */
        .topbar { position: fixed; top: 0; left: var(--sidebar-w); right: 0; height: var(--header-h); background: var(--surface); border-bottom: 1px solid var(--border); z-index: 200; display: flex; align-items: center; padding: 0 28px; gap: 12px; box-shadow: var(--shadow); transition: background 0.3s, border-color 0.3s; }
        .topbar-breadcrumb { display: flex; align-items: center; gap: 6px; font-size: 13px; }
        .topbar-breadcrumb .crumb { color: var(--text-3); }
        .topbar-breadcrumb .sep { color: var(--border-2); }
        .topbar-breadcrumb .current { color: var(--text-2); font-weight: 600; }
        .topbar-right { margin-left: auto; display: flex; align-items: center; gap: 10px; }
        .topbar-badge { background: linear-gradient(135deg, var(--primary), #06b6d4); color: white; padding: 5px 14px; border-radius: 20px; font-size: 12px; font-weight: 600; letter-spacing: 0.3px; }
        .btn-icon { width: 36px; height: 36px; border-radius: 10px; border: 1px solid var(--border); background: var(--surface-2); color: var(--text-2); display: inline-flex; align-items: center; justify-content: center; cursor: pointer; font-size: 16px; transition: all 0.2s; }
        .btn-icon:hover { background: var(--primary-light); color: var(--primary); border-color: var(--primary); }
        
        /* MAIN */
        .main { margin-left: var(--sidebar-w); padding-top: var(--header-h); min-height: 100vh; width: 100%; transition: margin-left 0.3s; }
        .content { padding: 28px; max-width: 1440px; }
        .page-header { margin-bottom: 24px; }
        .page-header h2 { font-size: 22px; font-weight: 700; letter-spacing: -0.3px; }
        .page-header p { font-size: 13.5px; color: var(--text-3); margin-top: 3px; }
        
        /* CARDS */
        .cards-grid { display: grid; grid-template-columns: repeat(auto-fit, minmax(200px, 1fr)); gap: 16px; margin-bottom: 24px; }
        .stat-card { background: var(--surface); border-radius: var(--radius); padding: 20px 22px; box-shadow: var(--shadow); border: 1px solid var(--border); display: flex; align-items: center; gap: 16px; transition: all 0.2s; }
        .stat-card:hover { transform: translateY(-2px); box-shadow: var(--shadow-md); }
        .stat-icon { width: 48px; height: 48px; border-radius: 12px; display: flex; align-items: center; justify-content: center; font-size: 22px; flex-shrink: 0; }
        .stat-icon.green { background: var(--success-light); color: var(--success); }
        .stat-icon.amber { background: var(--warning-light); color: var(--warning); }
        .stat-icon.red { background: var(--danger-light); color: var(--danger); }
        .stat-icon.blue { background: var(--primary-light); color: var(--primary); }
        .stat-info { flex: 1; }
        .stat-label { font-size: 11.5px; font-weight: 600; color: var(--text-3); text-transform: uppercase; letter-spacing: 0.6px; margin-bottom: 4px; }
        .stat-value { font-size: 28px; font-weight: 800; line-height: 1; letter-spacing: -1px; }
        .stat-sub { font-size: 11.5px; color: var(--text-3); margin-top: 2px; }
        
        /* CHARTS */
        .charts-grid { display: grid; grid-template-columns: repeat(auto-fit, minmax(320px, 1fr)); gap: 16px; margin-bottom: 24px; }
        .chart-card { background: var(--surface); border-radius: var(--radius); padding: 22px; box-shadow: var(--shadow); border: 1px solid var(--border); }
        .chart-header { display: flex; align-items: center; gap: 10px; margin-bottom: 18px; }
        .chart-header .dot { width: 8px; height: 8px; border-radius: 50%; background: linear-gradient(135deg, var(--primary), #06b6d4); }
        .chart-header h4 { font-size: 14px; font-weight: 600; color: var(--text-2); }
        .chart-wrap { position: relative; height: 220px; }
        
        /* FILTER */
        .filter-card { background: var(--surface); border-radius: var(--radius); padding: 20px 22px; box-shadow: var(--shadow); border: 1px solid var(--border); margin-bottom: 20px; }
        .filter-header { display: flex; align-items: center; justify-content: space-between; margin-bottom: 16px; flex-wrap: wrap; gap: 10px; }
        .filter-header h4 { font-size: 14px; font-weight: 600; color: var(--text-2); display: flex; align-items: center; gap: 7px; }
        .filter-row { display: flex; flex-wrap: wrap; gap: 10px; align-items: flex-end; }
        .filter-field { display: flex; flex-direction: column; gap: 5px; }
        .filter-field label { font-size: 11.5px; font-weight: 600; color: var(--text-3); text-transform: uppercase; letter-spacing: 0.5px; }
        .filter-field select, .filter-field input { height: 38px; padding: 0 12px; border-radius: var(--radius-sm); border: 1px solid var(--border); background: var(--surface-2); font-family: inherit; font-size: 13.5px; color: var(--text); outline: none; transition: all 0.2s; min-width: 130px; }
        .filter-field select:focus, .filter-field input:focus { border-color: var(--primary); box-shadow: 0 0 0 3px rgba(37,99,235,0.12); background: var(--surface); }
        .btn { height: 38px; padding: 0 18px; border-radius: var(--radius-sm); border: none; cursor: pointer; font-family: inherit; font-size: 13.5px; font-weight: 600; display: inline-flex; align-items: center; gap: 7px; text-decoration: none; transition: all 0.2s; white-space: nowrap; }
        .btn-primary { background: linear-gradient(135deg, var(--primary), var(--primary-2)); color: white; box-shadow: 0 2px 6px rgba(37,99,235,0.25); }
        .btn-primary:hover { transform: translateY(-1px); box-shadow: 0 4px 12px rgba(37,99,235,0.35); }
        .btn-success { background: linear-gradient(135deg, var(--success), #10b981); color: white; box-shadow: 0 2px 6px rgba(5,150,105,0.25); }
        .btn-success:hover { transform: translateY(-1px); box-shadow: 0 4px 12px rgba(5,150,105,0.3); }
        .btn-secondary { background: var(--surface-2); color: var(--text-2); border: 1px solid var(--border); }
        .btn-secondary:hover { background: var(--border); }
        
        /* TABLE */
        .table-card { background: var(--surface); border-radius: var(--radius); box-shadow: var(--shadow); border: 1px solid var(--border); overflow: hidden; }
        .table-header { padding: 16px 22px; border-bottom: 1px solid var(--border); display: flex; align-items: center; justify-content: space-between; flex-wrap: wrap; gap: 10px; }
        .table-header h4 { font-size: 14px; font-weight: 600; color: var(--text-2); }
        .table-count { font-size: 12px; color: var(--text-3); background: var(--surface-2); padding: 3px 10px; border-radius: 20px; }
        .table-wrap { overflow-x: auto; }
        table { width: 100%; border-collapse: collapse; }
        thead th { background: var(--surface-2); padding: 11px 16px; text-align: left; font-size: 11px; font-weight: 700; color: var(--text-3); text-transform: uppercase; letter-spacing: 0.7px; border-bottom: 1px solid var(--border); white-space: nowrap; cursor: pointer; user-select: none; }
        thead th:hover { color: var(--primary); }
        thead th .sort-icon { margin-left: 4px; opacity: 0.5; font-size: 10px; }
        thead th.active-sort { color: var(--primary); }
        thead th.active-sort .sort-icon { opacity: 1; }
        tbody td { padding: 13px 16px; font-size: 13.5px; color: var(--text); border-bottom: 1px solid var(--border); vertical-align: middle; }
        tbody tr:last-child td { border-bottom: none; }
        tbody tr:hover td { background: var(--primary-light); }
        
        /* BADGES */
        .badge { display: inline-flex; align-items: center; padding: 3px 10px; border-radius: 20px; font-size: 11.5px; font-weight: 600; white-space: nowrap; }
        .badge-green { background: var(--success-light); color: var(--success); }
        .badge-amber { background: var(--warning-light); color: var(--warning); }
        .badge-red { background: var(--danger-light); color: var(--danger); }
        .badge-blue { background: var(--primary-light); color: var(--primary-2); }
        .badge-gray { background: var(--surface-2); color: var(--text-3); }
        .wtype { display: inline-flex; align-items: center; gap: 5px; font-weight: 500; }
        .wtype-dot { width: 7px; height: 7px; border-radius: 50%; flex-shrink: 0; }
        
        /* PHOTO */
        td img.thumb { width: 44px; height: 44px; object-fit: cover; border-radius: 8px; cursor: pointer; border: 2px solid var(--border); transition: all 0.2s; }
        td img.thumb:hover { transform: scale(1.08); border-color: var(--primary); }
        
        /* ACTIONS */
        .action-btns { display: flex; gap: 6px; }
        .btn-xs { height: 30px; padding: 0 10px; border-radius: 6px; font-size: 12px; font-weight: 600; display: inline-flex; align-items: center; gap: 4px; text-decoration: none; transition: all 0.15s; border: none; cursor: pointer; }
        .btn-xs.edit { background: var(--primary-light); color: var(--primary-2); }
        .btn-xs.edit:hover { background: var(--primary); color: #fff; }
        .btn-xs.del { background: var(--danger-light); color: var(--danger); }
        .btn-xs.del:hover { background: var(--danger); color: #fff; }
        
        /* EMPTY */
        .empty-state { text-align: center; padding: 48px 24px; color: var(--text-3); }
        .empty-state .empty-icon { font-size: 40px; margin-bottom: 12px; }
        .empty-state p { font-size: 14px; }
        
        /* ROW NUMBER */
        .row-no { width: 28px; height: 28px; background: var(--surface-2); border-radius: 6px; display: inline-flex; align-items: center; justify-content: center; font-size: 12px; font-weight: 600; color: var(--text-3); }
        
        /* PAGINATION */
        .pagination { display: flex; align-items: center; justify-content: space-between; padding: 16px 22px; border-top: 1px solid var(--border); flex-wrap: wrap; gap: 10px; }
        .pagination-info { font-size: 12px; color: var(--text-3); }
        .pagination-btns { display: flex; gap: 6px; }
        .page-btn { min-width: 32px; height: 32px; padding: 0 8px; border-radius: 8px; border: 1px solid var(--border); background: var(--surface); color: var(--text-2); font-family: inherit; font-size: 13px; font-weight: 500; cursor: pointer; display: inline-flex; align-items: center; justify-content: center; text-decoration: none; transition: all 0.2s; }
        .page-btn:hover:not(:disabled) { background: var(--primary-light); color: var(--primary); border-color: var(--primary); }
        .page-btn.active { background: var(--primary); color: #fff; border-color: var(--primary); }
        .page-btn:disabled { opacity: 0.4; cursor: not-allowed; }
        
        /* TOAST */
        .toast-container { position: fixed; top: 20px; right: 20px; z-index: 500; display: flex; flex-direction: column; gap: 10px; }
        .toast { background: var(--surface); border: 1px solid var(--border); border-radius: var(--radius-sm); padding: 14px 18px; box-shadow: var(--shadow-lg); display: flex; align-items: center; gap: 10px; min-width: 280px; animation: slideIn 0.3s ease; transform-origin: top right; }
        .toast.success { border-left: 4px solid var(--success); }
        .toast.error { border-left: 4px solid var(--danger); }
        .toast.info { border-left: 4px solid var(--info); }
        .toast-icon { font-size: 18px; flex-shrink: 0; }
        .toast.success .toast-icon { color: var(--success); }
        .toast.error .toast-icon { color: var(--danger); }
        .toast.info .toast-icon { color: var(--info); }
        .toast-msg { font-size: 13.5px; font-weight: 500; color: var(--text); }
        .toast-close { margin-left: auto; background: none; border: none; color: var(--text-3); cursor: pointer; font-size: 16px; padding: 0 4px; }
        @keyframes slideIn { from { opacity: 0; transform: translateX(20px); } to { opacity: 1; transform: translateX(0); } }
        @keyframes fadeOut { from { opacity: 1; } to { opacity: 0; } }
        
        /* MODAL */
        .modal-overlay { display: none; position: fixed; inset: 0; background: rgba(0,0,0,0.6); backdrop-filter: blur(4px); z-index: 400; align-items: center; justify-content: center; padding: 20px; }
        .modal-overlay.active { display: flex; }
        .modal { background: var(--surface); border-radius: var(--radius); box-shadow: var(--shadow-lg); max-width: 420px; width: 100%; padding: 24px; animation: modalIn 0.2s ease; border: 1px solid var(--border); }
        .modal-lg { max-width: 900px; }
        @keyframes modalIn { from { opacity: 0; transform: scale(0.95); } to { opacity: 1; transform: scale(1); } }
        .modal-title { font-size: 16px; font-weight: 700; margin-bottom: 8px; }
        .modal-text { font-size: 14px; color: var(--text-2); margin-bottom: 20px; line-height: 1.6; }
        .modal-actions { display: flex; gap: 10px; justify-content: flex-end; }
        .modal-img { width: 100%; max-height: 70vh; object-fit: contain; border-radius: var(--radius-sm); }
        
        /* LIGHTBOX */
        .lightbox { display: none; position: fixed; inset: 0; background: rgba(0,0,0,0.9); z-index: 450; align-items: center; justify-content: center; padding: 40px; cursor: zoom-out; }
        .lightbox.active { display: flex; }
        .lightbox img { max-width: 100%; max-height: 90vh; object-fit: contain; border-radius: 8px; box-shadow: 0 20px 50px rgba(0,0,0,0.5); }
        
        /* BACK TO TOP */
        .back-to-top { position: fixed; bottom: 24px; right: 24px; width: 44px; height: 44px; border-radius: 50%; background: var(--primary); color: #fff; border: none; cursor: pointer; display: none; align-items: center; justify-content: center; font-size: 18px; box-shadow: var(--shadow-md); z-index: 250; transition: all 0.2s; }
        .back-to-top:hover { transform: translateY(-2px); background: var(--primary-2); }
        .back-to-top.visible { display: flex; }
        
        /* RESPONSIVE */
        @media (max-width: 1024px) {
            .sidebar { transform: translateX(-100%); }
            .sidebar.open { transform: translateX(0); }
            .sidebar-overlay.active { display: block; }
            .main { margin-left: 0; }
            .topbar { left: 0; }
            .mobile-toggle { display: flex; }
            .content { padding: 20px; padding-top: 80px; }
        }
        @media (max-width: 640px) {
            .cards-grid { grid-template-columns: 1fr; }
            .charts-grid { grid-template-columns: 1fr; }
            .filter-row { flex-direction: column; align-items: stretch; }
            .filter-field select, .filter-field input { width: 100%; }
        }
        
        /* PRINT */
        @media print {
            .sidebar, .topbar, .mobile-toggle, .filter-card, .charts-grid, .action-btns, .pagination, .btn-icon, .back-to-top { display: none !important; }
            .main { margin-left: 0; padding-top: 0; }
            .table-card { box-shadow: none; border: 1px solid #ddd; }
            tbody tr:hover td { background: transparent; }
        }
        
        /* SHORTCUT HINT */
        .kbd { display: inline-flex; align-items: center; justify-content: center; padding: 2px 6px; border-radius: 4px; background: var(--surface-2); border: 1px solid var(--border); font-size: 11px; font-family: monospace; color: var(--text-3); min-width: 20px; }
    </style>
</head>
<body>

<!-- Mobile Toggle -->
<button class="mobile-toggle" onclick="toggleSidebar()">☰</button>
<div class="sidebar-overlay" onclick="toggleSidebar()"></div>

<!-- Sidebar -->
<aside class="sidebar" id="sidebar">
    <div class="sidebar-logo">
        <img src="assets/logo_pdam.png" alt="Logo PDAM">
        <div class="sidebar-logo-text">
            <span class="brand">PDAM TIRTA SIAK</span>
            <span class="sub">Manajemen Laporan</span>
        </div>
    </div>
    <div class="sidebar-section">Menu</div>
    <nav>
        <a href="input_laporan.php" class="nav-item">
            <span class="icon">✏️</span> Input Laporan Baru
        </a>
        <a href="index.php" class="nav-item active">
            <span class="icon">📊</span> Data Laporan Pekerjaan
        </a>
    </nav>
    <div class="sidebar-footer">
        <a href="logout.php"><span>⬅</span> Keluar</a>
    </div>
</aside>

<!-- Topbar -->
<div class="topbar">
    <div class="topbar-breadcrumb">
        <span class="crumb">Dashboard</span>
        <span class="sep">›</span>
        <span class="current">Data Laporan Pekerjaan</span>
    </div>
    <div class="topbar-right">
        <button class="btn-icon" onclick="toggleTheme()" title="Toggle Dark Mode">🌓</button>
        <span class="topbar-badge">📅 <?= htmlspecialchars($nama_bulan) ?></span>
    </div>
</div>

<!-- Toast Container -->
<div class="toast-container" id="toastContainer"></div>

<!-- Delete Modal -->
<div class="modal-overlay" id="deleteModal">
    <div class="modal">
        <div class="modal-title">🗑️ Konfirmasi Hapus</div>
        <div class="modal-text">Apakah Anda yakin ingin menghapus data laporan ini? Tindakan ini tidak dapat dibatalkan.</div>
        <div class="modal-actions">
            <button class="btn btn-secondary" onclick="closeModal('deleteModal')">Batal</button>
            <a href="#" class="btn btn-primary" id="confirmDeleteBtn" style="background: linear-gradient(135deg, #dc2626, #ef4444);">Ya, Hapus</a>
        </div>
    </div>
</div>

<!-- Lightbox -->
<div class="lightbox" id="lightbox" onclick="closeLightbox()">
    <img src="" alt="Full size" id="lightboxImg">
</div>

<!-- Main -->
<main class="main">
<div class="content">

    <div class="page-header">
        <h2>Laporan Pekerjaan Bulan <?= htmlspecialchars($nama_bulan) ?></h2>
        <p>Ringkasan aktivitas pekerjaan jaringan pipa PDAM Tirta Siak</p>
    </div>

    <!-- Summary Cards -->
    <div class="cards-grid">
        <div class="stat-card">
            <div class="stat-icon green">💧</div>
            <div class="stat-info">
                <div class="stat-label">Pipa JDL (Kecil)</div>
                <div class="stat-value" style="color: var(--success)"><?= $summary['count_jdl'] ?? 0 ?></div>
                <div class="stat-sub">Ukuran 90–110 mm</div>
            </div>
        </div>
        <div class="stat-card">
            <div class="stat-icon amber">🔧</div>
            <div class="stat-info">
                <div class="stat-label">Pipa JDB (Menengah)</div>
                <div class="stat-value" style="color: var(--warning)"><?= $summary['count_jdb'] ?? 0 ?></div>
                <div class="stat-sub">Ukuran 120–250 mm</div>
            </div>
        </div>
        <div class="stat-card">
            <div class="stat-icon red">⚙️</div>
            <div class="stat-info">
                <div class="stat-label">Pipa JDU (Besar)</div>
                <div class="stat-value" style="color: var(--danger)"><?= $summary['count_jdu'] ?? 0 ?></div>
                <div class="stat-sub">Ukuran > 250 mm</div>
            </div>
        </div>
        <div class="stat-card">
            <div class="stat-icon blue">📋</div>
            <div class="stat-info">
                <div class="stat-label">Total Pekerjaan</div>
                <div class="stat-value" style="color: var(--primary)"><?= $summary['total'] ?? 0 ?></div>
                <div class="stat-sub">Semua jenis pipa</div>
            </div>
        </div>
    </div>

    <!-- Charts -->
    <div class="charts-grid">
        <div class="chart-card">
            <div class="chart-header">
                <div class="dot"></div>
                <h4>Distribusi Jenis Pekerjaan</h4>
            </div>
            <div class="chart-wrap">
                <canvas id="pekerjaanChart"></canvas>
            </div>
        </div>
        <div class="chart-card">
            <div class="chart-header">
                <div class="dot"></div>
                <h4>Distribusi Ukuran Pipa</h4>
            </div>
            <div class="chart-wrap">
                <canvas id="ukuranPipaChart"></canvas>
            </div>
        </div>
    </div>

    <!-- Filter Panel -->
    <div class="filter-card">
        <div class="filter-header">
            <h4>🔍 Filter & Pencarian</h4>
            <a href="export_excel.php?bulan=<?= $bulan ?>&tahun=<?= $tahun ?>&jenis_pekerjaan=<?= urlencode($filter_jenis_pekerjaan) ?>&jenis_pipa=<?= urlencode($filter_jenis_pipa) ?>&dma=<?= urlencode($filter_dma) ?>&alamat=<?= urlencode($filter_alamat) ?>" class="btn btn-success">
                📊 Export Excel
            </a>
        </div>
        <form method="GET" id="filterForm">
            <div class="filter-row">
                <div class="filter-field">
                    <label>Bulan</label>
                    <select name="bulan">
                        <?php for ($i=1; $i<=12; $i++): $val = sprintf('%02d',$i); $sel = ($bulan==$val)?'selected':''; ?>
                        <option value="<?= $val ?>" <?= $sel ?>><?= date('F', mktime(0,0,0,$i,1)) ?></option>
                        <?php endfor; ?>
                    </select>
                </div>
                <div class="filter-field">
                    <label>Tahun</label>
                    <select name="tahun">
                        <?php for ($t=date('Y')-3; $t<=date('Y'); $t++): $sel=($tahun==$t)?'selected':''; ?>
                        <option value="<?= $t ?>" <?= $sel ?>><?= $t ?></option>
                        <?php endfor; ?>
                    </select>
                </div>
                <div class="filter-field">
                    <label>Jenis Pekerjaan</label>
                    <select name="jenis_pekerjaan">
                        <option value="">Semua</option>
                        <?php mysqli_data_seek($list_pekerjaan,0); while($p=mysqli_fetch_assoc($list_pekerjaan)): $sel=($filter_jenis_pekerjaan==$p['jenis_pekerjaan'])?'selected':''; ?>
                        <option value="<?= htmlspecialchars($p['jenis_pekerjaan']) ?>" <?= $sel ?>><?= htmlspecialchars($p['jenis_pekerjaan']) ?></option>
                        <?php endwhile; ?>
                    </select>
                </div>
                <div class="filter-field">
                    <label>Jenis Pipa</label>
                    <select name="jenis_pipa">
                        <option value="">Semua</option>
                        <?php mysqli_data_seek($list_pipa,0); while($j=mysqli_fetch_assoc($list_pipa)): $sel=($filter_jenis_pipa==$j['jenis_pipa'])?'selected':''; ?>
                        <option value="<?= htmlspecialchars($j['jenis_pipa']) ?>" <?= $sel ?>><?= htmlspecialchars($j['jenis_pipa']) ?></option>
                        <?php endwhile; ?>
                    </select>
                </div>
                <div class="filter-field">
                    <label>DMA</label>
                    <select name="dma">
                        <option value="">Semua</option>
                        <?php mysqli_data_seek($list_dma,0); while($d=mysqli_fetch_assoc($list_dma)): $sel=($filter_dma==$d['dma_pekerjaan'])?'selected':''; ?>
                        <option value="<?= htmlspecialchars($d['dma_pekerjaan']) ?>" <?= $sel ?>><?= htmlspecialchars($d['dma_pekerjaan']) ?></option>
                        <?php endwhile; ?>
                    </select>
                </div>
                <div class="filter-field">
                    <label>Cari Alamat</label>
                    <input type="text" name="alamat" value="<?= htmlspecialchars($filter_alamat) ?>" placeholder="Ketik alamat..." id="searchInput">
                </div>
                <button type="submit" class="btn btn-primary">🔍 Tampilkan</button>
                <a href="index.php" class="btn btn-secondary">Reset</a>
            </div>
        </form>
    </div>

    <!-- Data Table -->
    <div class="table-card">
        <div class="table-header">
            <h4>📋 Daftar Laporan Pekerjaan</h4>
            <span class="table-count"><?= $total_rows ?> entri</span>
        </div>
        <div class="table-wrap">
            <table>
                <thead>
                    <tr>
                        <th style="width:52px">No</th>
                        <th onclick="sortTable('tanggal')">Tanggal <span class="sort-icon"><?= $sort=='tanggal' ? ($order=='desc'?'▼':'▲') : '⇅' ?></span></th>
                        <th onclick="sortTable('jenis_pekerjaan')">Jenis Pekerjaan <span class="sort-icon"><?= $sort=='jenis_pekerjaan' ? ($order=='desc'?'▼':'▲') : '⇅' ?></span></th>
                        <th onclick="sortTable('jenis_pipa')">Jenis Pipa <span class="sort-icon"><?= $sort=='jenis_pipa' ? ($order=='desc'?'▼':'▲') : '⇅' ?></span></th>
                        <th onclick="sortTable('ukuran_pipa')">Ukuran (mm) <span class="sort-icon"><?= $sort=='ukuran_pipa' ? ($order=='desc'?'▼':'▲') : '⇅' ?></span></th>
                        <th onclick="sortTable('dma_pekerjaan')">DMA <span class="sort-icon"><?= $sort=='dma_pekerjaan' ? ($order=='desc'?'▼':'▲') : '⇅' ?></span></th>
                        <th onclick="sortTable('alamat_pekerjaan')">Alamat <span class="sort-icon"><?= $sort=='alamat_pekerjaan' ? ($order=='desc'?'▼':'▲') : '⇅' ?></span></th>
                        <th>Keterangan</th>
                        <th>Foto</th>
                        <th>Aksi</th>
                    </tr>
                </thead>
                <tbody>
                <?php
                $no = $offset + 1;
                $wtype_colors = ['Perbaikan'=>'#3b82f6','Pembuatan WO'=>'#8b5cf6','Pemutusan'=>'#ef4444','Koneksi'=>'#10b981','Perawatan'=>'#f59e0b'];
                $pipe_badge = ['JDL'=>'badge-green','JDB'=>'badge-amber','JDU'=>'badge-red'];
                if (mysqli_num_rows($data) > 0) {
                    while ($row = mysqli_fetch_assoc($data)) {
                        $dot_color = $wtype_colors[$row['jenis_pekerjaan']] ?? '#94a3b8';
                        $pipe_cls = $pipe_badge[$row['jenis_pipa']] ?? 'badge-gray';
                ?>
                    <tr>
                        <td style="text-align:center"><span class="row-no"><?= $no ?></span></td>
                        <td style="white-space:nowrap; font-weight:500"><?= htmlspecialchars($row['tanggal']) ?></td>
                        <td>
                            <span class="wtype">
                                <span class="wtype-dot" style="background:<?= $dot_color ?>"></span>
                                <?= htmlspecialchars($row['jenis_pekerjaan']) ?>
                            </span>
                        </td>
                        <td><span class="badge <?= $pipe_cls ?>"><?= htmlspecialchars($row['jenis_pipa']) ?></span></td>
                        <td style="text-align:center; font-weight:600"><?= htmlspecialchars($row['ukuran_pipa']) ?></td>
                        <td><span class="badge badge-blue"><?= htmlspecialchars($row['dma_pekerjaan']) ?></span></td>
                        <td style="max-width:180px; white-space:nowrap; overflow:hidden; text-overflow:ellipsis" title="<?= htmlspecialchars($row['alamat_pekerjaan']) ?>"><?= htmlspecialchars($row['alamat_pekerjaan']) ?></td>
                        <td style="max-width:160px; white-space:nowrap; overflow:hidden; text-overflow:ellipsis; color:var(--text-3)" title="<?= htmlspecialchars($row['keterangan']) ?>"><?= htmlspecialchars($row['keterangan']) ?: '—' ?></td>
                        <td>
                            <?php if (!empty($row['foto_bukti'])): ?>
                                <img src="<?= htmlspecialchars($row['foto_bukti']) ?>" alt="Foto" class="thumb" onclick="openLightbox('<?= htmlspecialchars($row['foto_bukti']) ?>')">
                            <?php else: ?>
                                <span style="color:var(--text-3); font-size:12px">—</span>
                            <?php endif; ?>
                        </td>
                        <td>
                            <div class="action-btns">
                                <a href="edit.php?id=<?= $row['id'] ?>" class="btn-xs edit">✏️ Edit</a>
                                <button type="button" class="btn-xs del" onclick="confirmDelete(<?= $row['id'] ?>)">🗑️</button>
                            </div>
                        </td>
                    </tr>
                <?php $no++; } } else { ?>
                    <tr><td colspan="10">
                        <div class="empty-state">
                            <div class="empty-icon">📭</div>
                            <p>Tidak ada data laporan untuk filter ini.</p>
                        </div>
                    </td></tr>
                <?php } ?>
                </tbody>
            </table>
        </div>
        
        <!-- Pagination -->
        <?php if ($total_pages > 1): ?>
        <div class="pagination">
            <div class="pagination-info">Menampilkan <?= $offset+1 ?>–<?= min($offset+$limit, $total_rows) ?> dari <?= $total_rows ?> data</div>
            <div class="pagination-btns">
                <?php
                $base_params = "bulan=$bulan&tahun=$tahun&jenis_pekerjaan=".urlencode($filter_jenis_pekerjaan)."&jenis_pipa=".urlencode($filter_jenis_pipa)."&dma=".urlencode($filter_dma)."&alamat=".urlencode($filter_alamat)."&sort=$sort&order=$order&limit=$limit";
                $prev = max(1, $page-1); $next = min($total_pages, $page+1);
                ?>
                <a href="?<?= $base_params ?>&page=1" class="page-btn" title="First">«</a>
                <a href="?<?= $base_params ?>&page=<?= $prev ?>" class="page-btn" title="Previous">‹</a>
                <?php for ($p = max(1, $page-2); $p <= min($total_pages, $page+2); $p++): ?>
                    <a href="?<?= $base_params ?>&page=<?= $p ?>" class="page-btn <?= $p==$page?'active':'' ?>"><?= $p ?></a>
                <?php endfor; ?>
                <a href="?<?= $base_params ?>&page=<?= $next ?>" class="page-btn" title="Next">›</a>
                <a href="?<?= $base_params ?>&page=<?= $total_pages ?>" class="page-btn" title="Last">»</a>
            </div>
        </div>
        <?php endif; ?>
    </div>

</div>
</main>

<button class="back-to-top" id="backToTop" onclick="window.scrollTo({top:0, behavior:'smooth'})">↑</button>

<script>
// Theme Toggle
function toggleTheme() {
    const html = document.documentElement;
    const current = html.getAttribute('data-theme');
    const next = current === 'dark' ? 'light' : 'dark';
    html.setAttribute('data-theme', next);
    localStorage.setItem('theme', next);
}
// Load saved theme
const savedTheme = localStorage.getItem('theme');
if (savedTheme) document.documentElement.setAttribute('data-theme', savedTheme);

// Sidebar Toggle
function toggleSidebar() {
    document.getElementById('sidebar').classList.toggle('open');
    document.querySelector('.sidebar-overlay').classList.toggle('active');
}

// Toast System
function showToast(msg, type='success') {
    const container = document.getElementById('toastContainer');
    const toast = document.createElement('div');
    toast.className = `toast ${type}`;
    const icons = { success: '✅', error: '❌', info: 'ℹ️' };
    toast.innerHTML = `<span class="toast-icon">${icons[type]}</span><span class="toast-msg">${msg}</span><button class="toast-close" onclick="this.parentElement.remove()">×</button>`;
    container.appendChild(toast);
    setTimeout(() => { toast.style.animation = 'fadeOut 0.3s ease'; setTimeout(() => toast.remove(), 300); }, 4000);
}

// Show toast from PHP redirect
<?php if ($toast): ?>
showToast("<?= addslashes($toast['msg']) ?>", "<?= $toast['type'] ?>");
<?php endif; ?>

// Modal System
function confirmDelete(id) {
    document.getElementById('confirmDeleteBtn').href = 'hapus.php?id=' + id;
    document.getElementById('deleteModal').classList.add('active');
}
function closeModal(id) { document.getElementById(id).classList.remove('active'); }

// Lightbox
function openLightbox(src) {
    document.getElementById('lightboxImg').src = src;
    document.getElementById('lightbox').classList.add('active');
}
function closeLightbox() { document.getElementById('lightbox').classList.remove('active'); }

// Sort Table
function sortTable(column) {
    const url = new URL(window.location.href);
    const currentSort = url.searchParams.get('sort');
    const currentOrder = url.searchParams.get('order');
    let newOrder = 'desc';
    if (currentSort === column && currentOrder === 'desc') newOrder = 'asc';
    url.searchParams.set('sort', column);
    url.searchParams.set('order', newOrder);
    window.location.href = url.toString();
}

// Back to Top
const backToTop = document.getElementById('backToTop');
window.addEventListener('scroll', () => {
    backToTop.classList.toggle('visible', window.scrollY > 400);
});

// Keyboard Shortcuts
document.addEventListener('keydown', (e) => {
    if (e.ctrlKey && e.key === 'k') { e.preventDefault(); document.getElementById('searchInput').focus(); }
    if (e.ctrlKey && e.key === 'n') { e.preventDefault(); window.location.href = 'input_laporan.php'; }
    if (e.key === 'Escape') { closeModal('deleteModal'); closeLightbox(); }
});

// Charts
const pekerjaanLabels = <?= json_encode($pekerjaan_labels) ?>;
const pekerjaanData = <?= json_encode($pekerjaan_data) ?>;
const ukuranLabels = <?= json_encode($ukuran_labels) ?>;
const ukuranData = <?= json_encode($ukuran_data) ?>;

const isDark = document.documentElement.getAttribute('data-theme') === 'dark';
const gridColor = isDark ? 'rgba(255,255,255,0.08)' : 'rgba(0,0,0,0.05)';
const textColor = isDark ? '#94a3b8' : '#64748b';

Chart.defaults.font.family = "'Inter', system-ui, sans-serif";
Chart.defaults.color = textColor;

if (pekerjaanLabels.length > 0) {
    new Chart(document.getElementById('pekerjaanChart'), {
        type: 'doughnut',
        data: {
            labels: pekerjaanLabels,
            datasets: [{
                data: pekerjaanData,
                backgroundColor: ['#3b82f6','#06b6d4','#10b981','#f59e0b','#ef4444','#8b5cf6','#64748b'],
                borderWidth: 2,
                borderColor: isDark ? '#1e293b' : '#fff',
                hoverOffset: 6
            }]
        },
        options: {
            responsive: true, maintainAspectRatio: false,
            plugins: { legend: { position: 'right', labels: { boxWidth: 12, padding: 14, font: { size: 12 } } } },
            cutout: '60%'
        }
    });
} else {
    document.getElementById('pekerjaanChart').parentElement.innerHTML = '<div class="empty-state" style="padding:24px"><div class="empty-icon">📊</div><p>Tidak ada data untuk ditampilkan</p></div>';
}

if (ukuranLabels.length > 0) {
    new Chart(document.getElementById('ukuranPipaChart'), {
        type: 'bar',
        data: {
            labels: ukuranLabels,
            datasets: [{
                label: 'Jumlah Pekerjaan',
                data: ukuranData,
                backgroundColor: 'rgba(37,99,235,0.75)',
                borderRadius: 6,
                borderSkipped: false
            }]
        },
        options: {
            responsive: true, maintainAspectRatio: false,
            plugins: { legend: { display: false } },
            scales: {
                y: { beginAtZero: true, grid: { color: gridColor, drawBorder: false }, ticks: { stepSize: 1, font: { size: 11 } } },
                x: { grid: { display: false }, ticks: { font: { size: 11 } } }
            }
        }
    });
} else {
    document.getElementById('ukuranPipaChart').parentElement.innerHTML = '<div class="empty-state" style="padding:24px"><div class="empty-icon">📊</div><p>Tidak ada data untuk ditampilkan</p></div>';
}
</script>

</body>
</html>