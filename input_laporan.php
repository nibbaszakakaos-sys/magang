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

function sanitize_input($conn, $data) {
    return mysqli_real_escape_string($conn, htmlspecialchars(strip_tags(trim($data))));
}

$toast = '';
if ($_SERVER['REQUEST_METHOD'] === 'POST') {
    $tanggal = sanitize_input($conn, $_POST['tanggal']);
    $jenis_pekerjaan = sanitize_input($conn, $_POST['jenis_pekerjaan']);
    $ukuran_pipa = sanitize_input($conn, $_POST['ukuran_pipa']);
    $alamat_pekerjaan = sanitize_input($conn, $_POST['alamat_pekerjaan']);
    $dma_pekerjaan = sanitize_input($conn, $_POST['dma_pekerjaan']);
    $keterangan = sanitize_input($conn, $_POST['keterangan']);

    $jenis_pipa = 'Tidak Diketahui';
    if (is_numeric($ukuran_pipa)) {
        $u = (int)$ukuran_pipa;
        if ($u >= 90 && $u <= 110) $jenis_pipa = 'JDL';
        elseif ($u >= 120 && $u <= 250) $jenis_pipa = 'JDB';
        elseif ($u > 250) $jenis_pipa = 'JDU';
    }

    $foto_bukti = "";
    if (isset($_FILES['foto_bukti']) && $_FILES['foto_bukti']['error'] === UPLOAD_ERR_OK) {
        $upload_dir = "upload/";
        if (!is_dir($upload_dir)) mkdir($upload_dir, 0777, true);
        $ext = pathinfo($_FILES['foto_bukti']['name'], PATHINFO_EXTENSION);
        $unique = time() . "_" . preg_replace('/[^a-zA-Z0-9]/', '_', $jenis_pekerjaan) . "." . $ext;
        $target = $upload_dir . $unique;
        if (move_uploaded_file($_FILES['foto_bukti']['tmp_name'], $target)) $foto_bukti = $target;
    }

    $stmt = mysqli_prepare($conn, "INSERT INTO laporan_pekerjaan (tanggal, jenis_pekerjaan, jenis_pipa, ukuran_pipa, alamat_pekerjaan, dma_pekerjaan, keterangan, foto_bukti) VALUES (?, ?, ?, ?, ?, ?, ?, ?)");
    mysqli_stmt_bind_param($stmt, 'ssssssss', $tanggal, $jenis_pekerjaan, $jenis_pipa, $ukuran_pipa, $alamat_pekerjaan, $dma_pekerjaan, $keterangan, $foto_bukti);
    
    if (mysqli_stmt_execute($stmt)) {
        header("Location: index.php?status=success");
        exit();
    } else {
        $toast = ['type'=>'error','msg'=>'Gagal menyimpan: '.mysqli_error($conn)];
    }
}
?>

<!DOCTYPE html>
<html lang="id" data-theme="light">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title>Input Laporan — PDAM Tirta Siak</title>
    <link href="https://fonts.googleapis.com/css2?family=Inter:wght@300;400;500;600;700;800&display=swap" rel="stylesheet">
    <style>
        :root {
            --bg: #f1f5f9; --surface: #ffffff; --surface-2: #f8fafc;
            --text: #0f172a; --text-2: #475569; --text-3: #94a3b8;
            --border: #e2e8f0; --primary: #2563eb; --primary-2: #1d4ed8; --primary-light: #dbeafe;
            --success: #059669; --danger: #dc2626; --warning: #d97706;
            --sidebar-bg: linear-gradient(180deg, #0f172a 0%, #1e293b 100%);
            --sidebar-w: 260px; --header-h: 64px; --radius: 12px; --radius-sm: 8px;
            --shadow: 0 1px 3px rgba(0,0,0,0.08); --shadow-md: 0 4px 12px rgba(0,0,0,0.08);
        }
        [data-theme="dark"] {
            --bg: #0f172a; --surface: #1e293b; --surface-2: #334155;
            --text: #f1f5f9; --text-2: #cbd5e1; --text-3: #64748b;
            --border: #334155; --primary: #3b82f6; --primary-2: #2563eb; --primary-light: rgba(59,130,246,0.15);
            --success: #10b981; --danger: #ef4444; --warning: #f59e0b;
            --sidebar-bg: linear-gradient(180deg, #020617 0%, #0f172a 100%);
            --shadow: 0 1px 3px rgba(0,0,0,0.3); --shadow-md: 0 4px 12px rgba(0,0,0,0.4);
        }
        * { box-sizing: border-box; margin: 0; padding: 0; }
        body { font-family: 'Inter', system-ui, sans-serif; background: var(--bg); color: var(--text); display: flex; min-height: 100vh; font-size: 14px; }
        
        .sidebar { width: var(--sidebar-w); background: var(--sidebar-bg); position: fixed; height: 100vh; top: 0; left: 0; z-index: 300; display: flex; flex-direction: column; transition: transform 0.3s; }
        .sidebar-overlay { display: none; position: fixed; inset: 0; background: rgba(0,0,0,0.5); z-index: 299; backdrop-filter: blur(2px); }
        .sidebar-logo { padding: 24px 20px; display: flex; align-items: center; gap: 12px; border-bottom: 1px solid rgba(255,255,255,0.08); }
        .sidebar-logo img { width: 36px; height: 36px; object-fit: contain; filter: drop-shadow(0 2px 4px rgba(0,0,0,0.2)); }
        .sidebar-logo-text .brand { font-size: 13px; font-weight: 700; color: #fff; letter-spacing: 0.5px; }
        .sidebar-logo-text .sub { font-size: 11px; color: #38bdf8; font-weight: 500; }
        .sidebar-section { padding: 20px 16px 8px; font-size: 10px; font-weight: 700; letter-spacing: 1.2px; color: rgba(255,255,255,0.35); text-transform: uppercase; }
        .sidebar nav { flex: 1; padding: 0 12px; }
        .nav-item { display: flex; align-items: center; gap: 11px; padding: 11px 14px; border-radius: var(--radius-sm); color: rgba(255,255,255,0.55); text-decoration: none; font-size: 13.5px; font-weight: 500; margin-bottom: 2px; transition: all 0.2s; border: 1px solid transparent; }
        .nav-item:hover { background: rgba(255,255,255,0.07); color: rgba(255,255,255,0.9); }
        .nav-item.active { background: linear-gradient(135deg, rgba(56,189,248,0.2), rgba(37,99,235,0.15)); color: #fff; border-color: rgba(56,189,248,0.25); }
        .nav-item.active::before { content: ''; position: absolute; left: 0; top: 20%; height: 60%; width: 3px; border-radius: 0 2px 2px 0; background: linear-gradient(180deg, #38bdf8, #3b82f6); }
        .sidebar-footer { padding: 16px 12px; border-top: 1px solid rgba(255,255,255,0.08); }
        .sidebar-footer a { display: flex; align-items: center; gap: 10px; padding: 10px 14px; border-radius: var(--radius-sm); color: rgba(255,255,255,0.4); text-decoration: none; font-size: 13px; transition: all 0.2s; }
        .sidebar-footer a:hover { background: rgba(239,68,68,0.15); color: #fca5a5; }
        .mobile-toggle { display: none; position: fixed; top: 16px; left: 16px; z-index: 400; width: 40px; height: 40px; border-radius: 10px; background: var(--surface); border: 1px solid var(--border); box-shadow: var(--shadow-md); align-items: center; justify-content: center; cursor: pointer; font-size: 18px; color: var(--text); }
        
        .topbar { position: fixed; top: 0; left: var(--sidebar-w); right: 0; height: var(--header-h); background: var(--surface); border-bottom: 1px solid var(--border); z-index: 200; display: flex; align-items: center; padding: 0 28px; gap: 12px; box-shadow: var(--shadow); transition: background 0.3s, border-color 0.3s; }
        .topbar-breadcrumb { display: flex; align-items: center; gap: 6px; font-size: 13px; }
        .topbar-breadcrumb .crumb { color: var(--text-3); }
        .topbar-breadcrumb .current { color: var(--text-2); font-weight: 600; }
        .topbar-right { margin-left: auto; display: flex; align-items: center; gap: 10px; }
        .btn-icon { width: 36px; height: 36px; border-radius: 10px; border: 1px solid var(--border); background: var(--surface-2); color: var(--text-2); display: inline-flex; align-items: center; justify-content: center; cursor: pointer; font-size: 16px; transition: all 0.2s; }
        .btn-icon:hover { background: var(--primary-light); color: var(--primary); border-color: var(--primary); }
        
        .main { margin-left: var(--sidebar-w); padding-top: var(--header-h); min-height: 100vh; width: 100%; }
        .content { padding: 28px; max-width: 800px; margin: 0 auto; }
        .page-header { margin-bottom: 24px; }
        .page-header h2 { font-size: 22px; font-weight: 700; }
        .page-header p { font-size: 13.5px; color: var(--text-3); margin-top: 3px; }
        
        .form-card { background: var(--surface); border-radius: var(--radius); padding: 32px; box-shadow: var(--shadow); border: 1px solid var(--border); }
        .form-card h3 { text-align: center; color: var(--text); margin-bottom: 28px; font-size: 18px; font-weight: 700; }
        
        .form-group { margin-bottom: 20px; position: relative; }
        .form-group label { display: block; font-size: 12.5px; font-weight: 600; color: var(--text-2); margin-bottom: 6px; text-transform: uppercase; letter-spacing: 0.5px; }
        .form-group input, .form-group select, .form-group textarea {
            width: 100%; padding: 12px 14px; border-radius: var(--radius-sm); border: 1px solid var(--border);
            background: var(--surface-2); color: var(--text); font-family: inherit; font-size: 14px;
            transition: all 0.2s; outline: none;
        }
        .form-group input:focus, .form-group select:focus, .form-group textarea:focus {
            border-color: var(--primary); box-shadow: 0 0 0 3px rgba(37,99,235,0.12); background: var(--surface);
        }
        .form-group textarea { resize: vertical; min-height: 80px; }
        
        .pipe-preview { display: inline-flex; align-items: center; gap: 8px; margin-top: 8px; padding: 6px 12px; border-radius: 20px; font-size: 12px; font-weight: 600; background: var(--surface-2); color: var(--text-3); border: 1px solid var(--border); transition: all 0.3s; }
        .pipe-preview.active-jdl { background: rgba(5,150,105,0.12); color: var(--success); border-color: rgba(5,150,105,0.3); }
        .pipe-preview.active-jdb { background: rgba(217,119,6,0.12); color: var(--warning); border-color: rgba(217,119,6,0.3); }
        .pipe-preview.active-jdu { background: rgba(220,38,38,0.12); color: var(--danger); border-color: rgba(220,38,38,0.3); }
        
        .file-drop-zone { border: 2px dashed var(--border); border-radius: var(--radius-sm); padding: 24px; text-align: center; cursor: pointer; transition: all 0.2s; background: var(--surface-2); position: relative; }
        .file-drop-zone:hover, .file-drop-zone.dragover { border-color: var(--primary); background: var(--primary-light); }
        .file-drop-zone input[type="file"] { position: absolute; inset: 0; opacity: 0; cursor: pointer; width: 100%; height: 100%; }
        .file-drop-icon { font-size: 32px; margin-bottom: 8px; color: var(--text-3); }
        .file-drop-text { font-size: 13px; color: var(--text-2); font-weight: 500; }
        .file-drop-hint { font-size: 11px; color: var(--text-3); margin-top: 4px; }
        .file-preview { display: none; margin-top: 12px; }
        .file-preview img { width: 120px; height: 120px; object-fit: cover; border-radius: var(--radius-sm); border: 2px solid var(--border); }
        .file-preview .remove-file { margin-left: 12px; padding: 6px 12px; border-radius: 6px; border: 1px solid var(--danger); background: var(--danger-light); color: var(--danger); font-size: 12px; font-weight: 600; cursor: pointer; }
        
        .btn-submit { width: 100%; padding: 14px; border-radius: var(--radius-sm); border: none; background: linear-gradient(135deg, var(--primary), var(--primary-2)); color: #fff; font-family: inherit; font-size: 15px; font-weight: 600; cursor: pointer; box-shadow: 0 2px 8px rgba(37,99,235,0.25); transition: all 0.2s; display: flex; align-items: center; justify-content: center; gap: 8px; }
        .btn-submit:hover { transform: translateY(-1px); box-shadow: 0 4px 16px rgba(37,99,235,0.35); }
        .btn-submit:active { transform: translateY(0); }
        .btn-submit.loading { opacity: 0.8; pointer-events: none; }
        
        .draft-notice { display: none; align-items: center; gap: 8px; padding: 10px 14px; border-radius: var(--radius-sm); background: var(--warning-light); color: var(--warning); font-size: 13px; margin-bottom: 16px; font-weight: 500; }
        .draft-notice button { background: none; border: none; color: var(--warning); text-decoration: underline; cursor: pointer; font-weight: 600; }
        
        .toast-container { position: fixed; top: 20px; right: 20px; z-index: 500; display: flex; flex-direction: column; gap: 10px; }
        .toast { background: var(--surface); border: 1px solid var(--border); border-radius: var(--radius-sm); padding: 14px 18px; box-shadow: var(--shadow-md); display: flex; align-items: center; gap: 10px; min-width: 280px; animation: slideIn 0.3s ease; }
        .toast.success { border-left: 4px solid var(--success); } .toast.error { border-left: 4px solid var(--danger); }
        .toast-icon { font-size: 18px; } .toast.success .toast-icon { color: var(--success); } .toast.error .toast-icon { color: var(--danger); }
        .toast-msg { font-size: 13.5px; font-weight: 500; color: var(--text); }
        @keyframes slideIn { from { opacity: 0; transform: translateX(20px); } to { opacity: 1; transform: translateX(0); } }
        
        @media (max-width: 1024px) {
            .sidebar { transform: translateX(-100%); } .sidebar.open { transform: translateX(0); }
            .sidebar-overlay.active { display: block; } .main { margin-left: 0; } .topbar { left: 0; }
            .mobile-toggle { display: flex; } .content { padding: 20px; padding-top: 80px; }
        }
    </style>
</head>
<body>

<button class="mobile-toggle" onclick="toggleSidebar()">☰</button>
<div class="sidebar-overlay" onclick="toggleSidebar()"></div>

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
        <a href="input_laporan.php" class="nav-item active"><span class="icon">✏️</span> Input Laporan Baru</a>
        <a href="index.php" class="nav-item"><span class="icon">📊</span> Data Laporan Pekerjaan</a>
    </nav>
    <div class="sidebar-footer">
        <a href="logout.php"><span>⬅</span> Keluar</a>
    </div>
</aside>

<div class="topbar">
    <div class="topbar-breadcrumb">
        <span class="crumb">Dashboard</span><span style="color:var(--text-3)">›</span>
        <span class="current">Input Laporan Baru</span>
    </div>
    <div class="topbar-right">
        <button class="btn-icon" onclick="toggleTheme()">🌓</button>
    </div>
</div>

<div class="toast-container" id="toastContainer"></div>

<main class="main">
<div class="content">
    <div class="page-header">
        <h2>Input Laporan Pekerjaan</h2>
        <p>Catat pekerjaan harian jaringan pipa dengan mudah dan cepat</p>
    </div>

    <div class="draft-notice" id="draftNotice">
        💾 Draft tersimpan ditemukan. <button onclick="restoreDraft()">Muat kembali</button> atau <button onclick="clearDraft()">Hapus</button>
    </div>

    <div class="form-card">
        <h3>Form Data Pekerjaan Harian</h3>
        <form method="POST" enctype="multipart/form-data" id="laporanForm" onsubmit="return handleSubmit()">
            <div class="form-group">
                <label>Tanggal Pekerjaan</label>
                <input type="date" name="tanggal" id="tanggal" required value="<?= date('Y-m-d') ?>">
            </div>

            <div class="form-group">
                <label>Jenis Pekerjaan</label>
                <select name="jenis_pekerjaan" id="jenis_pekerjaan" required>
                    <option value="Perbaikan">Perbaikan</option>
                    <option value="Pembuatan WO">Pembuatan WO</option>
                    <option value="Pemutusan">Pemutusan</option>
                    <option value="Koneksi">Koneksi</option>
                    <option value="Perawatan">Perawatan</option>
                </select>
            </div>

            <div class="form-group">
                <label>Ukuran Pipa (mm)</label>
                <input type="text" name="ukuran_pipa" id="ukuran_pipa" required placeholder="Contoh: 150">
                <div class="pipe-preview" id="pipePreview">Masukkan ukuran untuk melihat jenis pipa</div>
            </div>

            <div class="form-group">
                <label>Alamat Pekerjaan</label>
                <textarea name="alamat_pekerjaan" id="alamat_pekerjaan" rows="3" required placeholder="Alamat lengkap lokasi pekerjaan..."></textarea>
            </div>

            <div class="form-group">
                <label>DMA Pekerjaan</label>
                <input type="text" name="dma_pekerjaan" id="dma_pekerjaan" required placeholder="Contoh: DMA 05">
            </div>

            <div class="form-group">
                <label>Foto Bukti</label>
                <div class="file-drop-zone" id="dropZone">
                    <input type="file" name="foto_bukti" id="foto_bukti" accept="image/*" required>
                    <div class="file-drop-icon">📷</div>
                    <div class="file-drop-text">Klik atau seret foto ke sini</div>
                    <div class="file-drop-hint">Format: JPG, PNG, WEBP (Maks. 5MB)</div>
                </div>
                <div class="file-preview" id="filePreview">
                    <img src="#" alt="Preview" id="previewImg">
                    <button type="button" class="remove-file" onclick="removeFile()">Hapus Foto</button>
                </div>
            </div>

            <div class="form-group">
                <label>Keterangan</label>
                <textarea name="keterangan" id="keterangan" rows="3" placeholder="Keterangan tambahan (opsional)..."></textarea>
            </div>

            <button type="submit" class="btn-submit" id="submitBtn">
                <span>💾</span> Simpan Laporan
            </button>
        </form>
    </div>
</div>
</main>

<script>
// Theme
function toggleTheme() {
    const html = document.documentElement;
    const next = html.getAttribute('data-theme') === 'dark' ? 'light' : 'dark';
    html.setAttribute('data-theme', next);
    localStorage.setItem('theme', next);
}
const savedTheme = localStorage.getItem('theme');
if (savedTheme) document.documentElement.setAttribute('data-theme', savedTheme);

function toggleSidebar() {
    document.getElementById('sidebar').classList.toggle('open');
    document.querySelector('.sidebar-overlay').classList.toggle('active');
}

// Toast
function showToast(msg, type='success') {
    const container = document.getElementById('toastContainer');
    const toast = document.createElement('div');
    toast.className = `toast ${type}`;
    const icons = { success: '✅', error: '❌' };
    toast.innerHTML = `<span class="toast-icon">${icons[type]}</span><span class="toast-msg">${msg}</span>`;
    container.appendChild(toast);
    setTimeout(() => toast.remove(), 4000);
}
<?php if ($toast): ?>
showToast("<?= addslashes($toast['msg']) ?>", "<?= $toast['type'] ?>");
<?php endif; ?>

// Real-time Pipe Type Calculator
const pipeInput = document.getElementById('ukuran_pipa');
const pipePreview = document.getElementById('pipePreview');
pipeInput.addEventListener('input', function() {
    const val = parseInt(this.value);
    let text = 'Masukkan ukuran untuk melihat jenis pipa';
    let cls = '';
    if (!isNaN(val)) {
        if (val >= 90 && val <= 110) { text = `✓ JDL (Kecil) — ${val} mm`; cls = 'active-jdl'; }
        else if (val >= 120 && val <= 250) { text = `✓ JDB (Menengah) — ${val} mm`; cls = 'active-jdb'; }
        else if (val > 250) { text = `✓ JDU (Besar) — ${val} mm`; cls = 'active-jdu'; }
        else { text = `✗ Ukuran tidak dikenali — ${val} mm`; cls = ''; }
    }
    pipePreview.textContent = text;
    pipePreview.className = 'pipe-preview ' + cls;
});

// File Upload with Preview & Drag-Drop
const dropZone = document.getElementById('dropZone');
const fileInput = document.getElementById('foto_bukti');
const filePreview = document.getElementById('filePreview');
const previewImg = document.getElementById('previewImg');

['dragenter','dragover','dragleave','drop'].forEach(e => {
    dropZone.addEventListener(e, (ev) => { ev.preventDefault(); ev.stopPropagation(); });
});
['dragenter','dragover'].forEach(e => dropZone.addEventListener(e, () => dropZone.classList.add('dragover')));
['dragleave','drop'].forEach(e => dropZone.addEventListener(e, () => dropZone.classList.remove('dragover')));
dropZone.addEventListener('drop', (e) => { fileInput.files = e.dataTransfer.files; handleFileSelect(); });

fileInput.addEventListener('change', handleFileSelect);
function handleFileSelect() {
    const file = fileInput.files[0];
    if (file && file.type.startsWith('image/')) {
        const reader = new FileReader();
        reader.onload = (e) => { previewImg.src = e.target.result; filePreview.style.display = 'flex'; dropZone.style.display = 'none'; };
        reader.readAsDataURL(file);
    }
}
function removeFile() { fileInput.value = ''; filePreview.style.display = 'none'; dropZone.style.display = 'block'; }

// Auto-Save Draft to localStorage
const form = document.getElementById('laporanForm');
const formFields = ['tanggal','jenis_pekerjaan','ukuran_pipa','alamat_pekerjaan','dma_pekerjaan','keterangan'];
const DRAFT_KEY = 'pdam_draft_input';

function saveDraft() {
    const draft = {};
    formFields.forEach(id => draft[id] = document.getElementById(id).value);
    localStorage.setItem(DRAFT_KEY, JSON.stringify(draft));
}
form.addEventListener('input', saveDraft);
setInterval(saveDraft, 3000);

function checkDraft() {
    const draft = localStorage.getItem(DRAFT_KEY);
    if (draft) {
        const data = JSON.parse(draft);
        const hasData = formFields.some(id => data[id] && data[id] !== document.getElementById(id).defaultValue);
        if (hasData) document.getElementById('draftNotice').style.display = 'flex';
    }
}
function restoreDraft() {
    const draft = JSON.parse(localStorage.getItem(DRAFT_KEY) || '{}');
    formFields.forEach(id => { if (draft[id]) document.getElementById(id).value = draft[id]; });
    document.getElementById('draftNotice').style.display = 'none';
    pipeInput.dispatchEvent(new Event('input'));
}
function clearDraft() {
    localStorage.removeItem(DRAFT_KEY);
    document.getElementById('draftNotice').style.display = 'none';
}
checkDraft();

// Submit handling
function handleSubmit() {
    const btn = document.getElementById('submitBtn');
    btn.classList.add('loading');
    btn.innerHTML = '<span>⏳</span> Menyimpan...';
    localStorage.removeItem(DRAFT_KEY);
    return true;
}

// Keyboard shortcuts
document.addEventListener('keydown', (e) => {
    if (e.ctrlKey && e.key === 'Enter') { e.preventDefault(); form.requestSubmit(); }
});
</script>
</body>
</html>