<?php
session_start();
include 'db.php';

// Already logged in? Redirect to dashboard
if (isset($_SESSION['user_id'])) {
    header('Location: index.php');
    exit;
}

$error = '';
$username = '';

if ($_SERVER['REQUEST_METHOD'] === 'POST') {
    $username = trim($_POST['username'] ?? '');
    $password = $_POST['password'] ?? '';
    $remember = isset($_POST['remember']);

    if (empty($username) || empty($password)) {
        $error = 'Username dan password wajib diisi.';
    } else {
        $stmt = mysqli_prepare($conn, "SELECT id, nama, username, password, role FROM users WHERE username = ? LIMIT 1");
        mysqli_stmt_bind_param($stmt, 's', $username);
        mysqli_stmt_execute($stmt);
        $result = mysqli_stmt_get_result($stmt);
        $user = mysqli_fetch_assoc($result);

        if ($user) {
            $valid = false;
            
            // 1. Check modern hashed password
            if (password_verify($password, $user['password'])) {
                $valid = true;
            }
            // 2. Legacy fallback: plaintext (for your existing '12345' data)
            // TODO: Run this once to hash existing passwords: 
            // UPDATE users SET password = CONCAT('$2y$10$', ...) -- or use a migration script
            elseif ($password === $user['password']) {
                $valid = true;
                // Auto-upgrade to secure hash on successful login
                $hash = password_hash($password, PASSWORD_DEFAULT);
                $upd = mysqli_prepare($conn, "UPDATE users SET password = ? WHERE id = ?");
                mysqli_stmt_bind_param($upd, 'si', $hash, $user['id']);
                mysqli_stmt_execute($upd);
            }

            if ($valid) {
                $_SESSION['user_id']   = $user['id'];
                $_SESSION['nama']      = $user['nama'];
                $_SESSION['username']  = $user['username'];
                $_SESSION['role']      = $user['role'];
                session_regenerate_id(true);

                // Optional: Remember me cookie (30 days)
                if ($remember) {
                    $token = bin2hex(random_bytes(32));
                    $hash_token = hash('sha256', $token);
                    $expiry = time() + 60 * 60 * 24 * 30;
                    setcookie('pdam_remember', $token, $expiry, '/', '', false, true);
                    // Store hash_token in DB if you want server-side validation
                }

                header('Location: index.php');
                exit;
            }
        }
        $error = 'Username atau password salah.';
    }
}
?>
<!DOCTYPE html>
<html lang="id" data-theme="light">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title>Login — PDAM Tirta Siak</title>
    <link href="https://fonts.googleapis.com/css2?family=Inter:wght@300;400;500;600;700;800&display=swap" rel="stylesheet">
    <style>
        :root {
            --bg: #f1f5f9; --surface: #ffffff; --surface-2: #f8fafc;
            --text: #0f172a; --text-2: #475569; --text-3: #94a3b8;
            --border: #e2e8f0; --primary: #2563eb; --primary-2: #1d4ed8; --primary-light: #dbeafe;
            --danger: #dc2626; --danger-light: #fee2e2;
            --radius: 16px; --radius-sm: 10px;
            --shadow: 0 1px 3px rgba(0,0,0,0.08); --shadow-lg: 0 20px 50px rgba(0,0,0,0.12);
        }
        [data-theme="dark"] {
            --bg: #0f172a; --surface: #1e293b; --surface-2: #334155;
            --text: #f1f5f9; --text-2: #cbd5e1; --text-3: #64748b;
            --border: #334155; --primary: #3b82f6; --primary-2: #2563eb; --primary-light: rgba(59,130,246,0.15);
            --danger: #ef4444; --danger-light: rgba(239,68,68,0.15);
            --shadow-lg: 0 20px 50px rgba(0,0,0,0.4);
        }
        * { box-sizing: border-box; margin: 0; padding: 0; }
        body {
            font-family: 'Inter', system-ui, sans-serif;
            background: var(--bg);
            color: var(--text);
            min-height: 100vh;
            display: flex;
            align-items: center;
            justify-content: center;
            padding: 20px;
            transition: background 0.3s, color 0.3s;
            position: relative;
            overflow: hidden;
        }
        /* Subtle background decoration */
        body::before {
            content: '';
            position: absolute;
            width: 600px; height: 600px;
            border-radius: 50%;
            background: radial-gradient(circle, rgba(37,99,235,0.08) 0%, transparent 70%);
            top: -200px; right: -200px;
            pointer-events: none;
        }
        body::after {
            content: '';
            position: absolute;
            width: 500px; height: 500px;
            border-radius: 50%;
            background: radial-gradient(circle, rgba(6,182,212,0.06) 0%, transparent 70%);
            bottom: -150px; left: -150px;
            pointer-events: none;
        }

        .login-card {
            background: var(--surface);
            border-radius: var(--radius);
            box-shadow: var(--shadow-lg);
            border: 1px solid var(--border);
            width: 100%;
            max-width: 420px;
            padding: 40px 36px;
            position: relative;
            z-index: 1;
            animation: cardIn 0.4s ease;
        }
        @keyframes cardIn {
            from { opacity: 0; transform: translateY(20px) scale(0.98); }
            to { opacity: 1; transform: translateY(0) scale(1); }
        }

        .login-header {
            text-align: center;
            margin-bottom: 32px;
        }
        .brand-logo {
            width: 64px; height: 64px;
            object-fit: contain;
            margin-bottom: 16px;
            filter: drop-shadow(0 4px 8px rgba(0,0,0,0.1));
        }
        .login-header h1 {
            font-size: 22px;
            font-weight: 700;
            color: var(--text);
            margin-bottom: 4px;
        }
        .login-header p {
            font-size: 13.5px;
            color: var(--text-3);
        }

        .form-group {
            margin-bottom: 18px;
            position: relative;
        }
        .form-group label {
            display: block;
            font-size: 12px;
            font-weight: 600;
            color: var(--text-2);
            margin-bottom: 6px;
            text-transform: uppercase;
            letter-spacing: 0.5px;
        }
        .input-wrap {
            position: relative;
        }
        .input-wrap input {
            width: 100%;
            padding: 12px 14px 12px 42px;
            border-radius: var(--radius-sm);
            border: 1px solid var(--border);
            background: var(--surface-2);
            color: var(--text);
            font-family: inherit;
            font-size: 14px;
            transition: all 0.2s;
            outline: none;
        }
        .input-wrap input:focus {
            border-color: var(--primary);
            box-shadow: 0 0 0 3px rgba(37,99,235,0.12);
            background: var(--surface);
        }
        .input-icon {
            position: absolute;
            left: 14px;
            top: 50%;
            transform: translateY(-50%);
            font-size: 16px;
            color: var(--text-3);
            pointer-events: none;
        }
        .toggle-password {
            position: absolute;
            right: 12px;
            top: 50%;
            transform: translateY(-50%);
            background: none;
            border: none;
            color: var(--text-3);
            cursor: pointer;
            font-size: 16px;
            padding: 4px;
            display: flex;
            align-items: center;
            justify-content: center;
        }
        .toggle-password:hover { color: var(--primary); }

        .options-row {
            display: flex;
            align-items: center;
            justify-content: space-between;
            margin-bottom: 24px;
            font-size: 13px;
        }
        .remember-me {
            display: flex;
            align-items: center;
            gap: 8px;
            color: var(--text-2);
            cursor: pointer;
            font-weight: 500;
        }
        .remember-me input {
            width: 16px; height: 16px;
            accent-color: var(--primary);
            cursor: pointer;
        }
        .forgot-link {
            color: var(--primary);
            text-decoration: none;
            font-weight: 600;
            font-size: 13px;
            transition: color 0.2s;
        }
        .forgot-link:hover { color: var(--primary-2); text-decoration: underline; }

        .btn-login {
            width: 100%;
            padding: 14px;
            border-radius: var(--radius-sm);
            border: none;
            background: linear-gradient(135deg, var(--primary), var(--primary-2));
            color: #fff;
            font-family: inherit;
            font-size: 15px;
            font-weight: 600;
            cursor: pointer;
            box-shadow: 0 4px 12px rgba(37,99,235,0.25);
            transition: all 0.2s;
            display: flex;
            align-items: center;
            justify-content: center;
            gap: 8px;
        }
        .btn-login:hover {
            transform: translateY(-1px);
            box-shadow: 0 6px 20px rgba(37,99,235,0.35);
        }
        .btn-login:active { transform: translateY(0); }
        .btn-login.loading {
            opacity: 0.8;
            pointer-events: none;
        }

        .error-toast {
            background: var(--danger-light);
            color: var(--danger);
            padding: 12px 16px;
            border-radius: var(--radius-sm);
            font-size: 13.5px;
            font-weight: 500;
            margin-bottom: 20px;
            display: flex;
            align-items: center;
            gap: 8px;
            animation: shake 0.4s ease;
            border: 1px solid rgba(220,38,38,0.15);
        }
        @keyframes shake {
            0%, 100% { transform: translateX(0); }
            25% { transform: translateX(-6px); }
            75% { transform: translateX(6px); }
        }

        .theme-toggle {
            position: fixed;
            top: 20px;
            right: 20px;
            width: 40px;
            height: 40px;
            border-radius: 50%;
            border: 1px solid var(--border);
            background: var(--surface);
            color: var(--text-2);
            display: flex;
            align-items: center;
            justify-content: center;
            cursor: pointer;
            font-size: 18px;
            box-shadow: var(--shadow);
            z-index: 10;
            transition: all 0.2s;
        }
        .theme-toggle:hover {
            background: var(--primary-light);
            color: var(--primary);
            border-color: var(--primary);
            transform: rotate(15deg);
        }

        .footer-text {
            text-align: center;
            margin-top: 24px;
            font-size: 12px;
            color: var(--text-3);
        }

        @media (max-width: 480px) {
            .login-card { padding: 32px 24px; }
        }
    </style>
</head>
<body>

    <button class="theme-toggle" onclick="toggleTheme()" title="Toggle Dark Mode">🌓</button>

    <div class="login-card">
        <div class="login-header">
            <img src="assets/logo_pdam.png" alt="Logo PDAM" class="brand-logo" onerror="this.style.display='none'">
            <h1>PDAM Tirta Siak</h1>
            <p>Sistem Manajemen Laporan Pekerjaan</p>
        </div>

        <?php if ($error): ?>
        <div class="error-toast">
            <span>⚠️</span>
            <span><?= htmlspecialchars($error) ?></span>
        </div>
        <?php endif; ?>

        <form method="POST" action="" id="loginForm" onsubmit="return handleSubmit()">
            <div class="form-group">
                <label>Username</label>
                <div class="input-wrap">
                    <span class="input-icon">👤</span>
                    <input 
                        type="text" 
                        name="username" 
                        placeholder="Masukkan username" 
                        required 
                        autofocus
                        value="<?= htmlspecialchars($username) ?>"
                        autocomplete="username"
                    >
                </div>
            </div>

            <div class="form-group">
                <label>Password</label>
                <div class="input-wrap">
                    <span class="input-icon">🔒</span>
                    <input 
                        type="password" 
                        name="password" 
                        id="password" 
                        placeholder="Masukkan password" 
                        required
                        autocomplete="current-password"
                    >
                    <button type="button" class="toggle-password" onclick="togglePassword()" title="Tampilkan/Sembunyikan">👁️</button>
                </div>
            </div>

            <div class="options-row">
                <label class="remember-me">
                    <input type="checkbox" name="remember" <?= isset($_POST['remember']) ? 'checked' : '' ?>>
                    <span>Ingat saya</span>
                </label>
                <!-- <a href="#" class="forgot-link">Lupa password?</a> -->
            </div>

            <button type="submit" class="btn-login" id="submitBtn">
                <span>🔐</span> Masuk ke Dashboard
            </button>
        </form>

        <div class="footer-text">
            © <?= date('Y') ?> PDAM Tirta Siak. Seluruh hak cipta dilindungi.
        </div>
    </div>

    <script>
        // Theme toggle
        function toggleTheme() {
            const html = document.documentElement;
            const next = html.getAttribute('data-theme') === 'dark' ? 'light' : 'dark';
            html.setAttribute('data-theme', next);
            localStorage.setItem('theme', next);
        }
        const savedTheme = localStorage.getItem('theme');
        if (savedTheme) document.documentElement.setAttribute('data-theme', savedTheme);

        // Password visibility toggle
        function togglePassword() {
            const pw = document.getElementById('password');
            const btn = document.querySelector('.toggle-password');
            if (pw.type === 'password') {
                pw.type = 'text';
                btn.textContent = '🙈';
                btn.title = 'Sembunyikan password';
            } else {
                pw.type = 'password';
                btn.textContent = '👁️';
                btn.title = 'Tampilkan password';
            }
        }

        // Loading state
        function handleSubmit() {
            const btn = document.getElementById('submitBtn');
            btn.classList.add('loading');
            btn.innerHTML = '<span>⏳</span> Memverifikasi...';
            return true;
        }

        // Auto-focus username if empty
        document.addEventListener('DOMContentLoaded', () => {
            const userInput = document.querySelector('input[name="username"]');
            if (!userInput.value) userInput.focus();
        });
    </script>
</body>
</html>