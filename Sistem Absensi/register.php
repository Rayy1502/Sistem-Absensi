<?php
session_start();
if (isset($_SESSION['role'])) {
    header('Location: login.php');
    exit;
}

require_once __DIR__ . '/app/Config/Database.php';
require_once __DIR__ . '/app/Models/Employee.php';
require_once __DIR__ . '/app/Models/Token.php';

$error = '';
$success = '';

if ($_SERVER['REQUEST_METHOD'] === 'POST') {
    $code = $_POST['employee_code'] ?? '';
    $username = $_POST['username'] ?? '';
    $name = $_POST['full_name'] ?? '';
    $password = $_POST['password'] ?? '';

    if (empty($code) || empty($username) || empty($name) || empty($password)) {
        $error = 'Semua field wajib diisi!';
    } else {
        $db = new \App\Config\Database();
        $tokenModel = new \App\Models\Token($db);
        $empModel = new \App\Models\Employee($db);
        
        if ($tokenModel->validateAndUseToken($code)) {
            $hash = password_hash($password, PASSWORD_DEFAULT);
            try {
                if ($empModel->createEmployee($code, $username, $name, $hash)) {
                    $success = 'Pendaftaran berhasil. Silakan login.';
                } else {
                    $error = 'Gagal menyimpan profil karyawan.';
                }
            } catch (\PDOException $e) {
                $error = 'Username sudah digunakan oleh akun lain.';
            }
        } else {
            $error = 'Kode Pendaftaran TIDAK VALID atau SUDAH TERPAKAI!';
        }
    }
}
?>
<!DOCTYPE html>
<html lang="id">
<head>
    <meta charset="UTF-8">
    <title>Register Karyawan | Nexus Portal</title>
    <link rel="stylesheet" href="public/css/style.css">
    <style>
        .auth-container { width: 400px; padding: 2.5rem; }
        .form-group { margin-bottom: 1.2rem; text-align: left; }
        .form-group label { display: block; margin-bottom: 0.5rem; color: var(--text-muted); font-size: 0.9rem;}
        .form-group input {
            width: 100%; padding: 0.8rem; background: rgba(255, 255, 255, 0.05);
            border: 1px solid var(--glass-border); color: #fff; border-radius: 8px;
        }
        .form-group input:focus { outline: none; border-color: var(--primary-neon); }
        .error-msg { color: #ef4444; margin-bottom: 1rem; font-size: 0.9rem; }
        .success-msg { color: #22c55e; margin-bottom: 1rem; font-size: 0.9rem; }
        .link { color: var(--primary-neon); text-decoration: none; font-size: 0.9rem; display: inline-block; margin-top: 1rem; }
        .link:hover { text-decoration: underline; }
    </style>
</head>
<body>
    <div class="scanner-container auth-container">
        <h2 style="margin-bottom: 1.5rem; background: linear-gradient(to right, var(--primary-neon), #fff); -webkit-background-clip: text; background-clip: text; -webkit-text-fill-color: transparent;">Registrasi Tertutup</h2>
        
        <?php if ($error): ?><div class="error-msg"><?= htmlspecialchars($error) ?></div><?php endif; ?>
        <?php if ($success): ?><div class="success-msg"><?= htmlspecialchars($success) ?></div><?php endif; ?>
        
        <form method="POST">
            <div class="form-group">
                <label>Kode Undangan Resmi (Dari Admin)</label>
                <input type="text" name="employee_code" placeholder="Contoh: EMP-X8B9Q" required>
            </div>
            <div class="form-group">
                <label>Nama Lengkap Anda</label>
                <input type="text" name="full_name" required>
            </div>
            <div class="form-group">
                <label>Pilih Username Login</label>
                <input type="text" name="username" required>
            </div>
            <div class="form-group">
                <label>Buat Kata Sandi</label>
                <input type="password" name="password" required>
            </div>
            <button type="submit" class="btn" style="width: 100%; margin-top: 0.5rem;">Verifikasi & Daftar</button>
        </form>
        <a href="login.php" class="link">Kembali ke Login</a>
    </div>
</body>
</html>
