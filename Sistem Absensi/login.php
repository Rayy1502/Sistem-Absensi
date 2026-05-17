<?php
session_start();

if (isset($_SESSION['role'])) {
    if ($_SESSION['role'] === 'admin') header('Location: admin/index.php');
    else header('Location: karyawan/index.php');
    exit;
}

require_once __DIR__ . '/app/Config/Database.php';
require_once __DIR__ . '/app/Models/Employee.php';

$error = '';

if ($_SERVER['REQUEST_METHOD'] === 'POST') {
    $username = $_POST['username'] ?? '';
    $password = $_POST['password'] ?? '';

    if ($username === 'Admin' && $password === 'NexusCorp3001') {
        $_SESSION['role'] = 'admin';
        $_SESSION['user_name'] = 'Administrator';
        header('Location: admin/index.php');
        exit;
    }

    $db = new \App\Config\Database();
    $empModel = new \App\Models\Employee($db);
    $employee = $empModel->getEmployeeByUsername($username);

    if ($employee && password_verify($password, $employee['password_hash'])) {
        $_SESSION['role'] = 'karyawan';
        $_SESSION['user_id'] = $employee['id'];
        $_SESSION['user_name'] = $employee['full_name'];
        $_SESSION['employee_code'] = $employee['employee_code'];
        header('Location: karyawan/index.php');
        exit;
    } else {
        $error = 'Username atau kata sandi salah!';
    }
}
?>
<!DOCTYPE html>
<html lang="id">
<head>
    <meta charset="UTF-8">
    <title>Login | Nexus Portal</title>
    <link rel="stylesheet" href="public/css/style.css">
    <style>
        .auth-container { width: 400px; padding: 2.5rem; }
        .form-group { margin-bottom: 1.5rem; text-align: left; }
        .form-group label { display: block; margin-bottom: 0.5rem; color: var(--text-muted); }
        .form-group input {
            width: 100%; padding: 0.8rem; background: rgba(255, 255, 255, 0.05);
            border: 1px solid var(--glass-border); color: #fff; border-radius: 8px;
        }
        .form-group input:focus { outline: none; border-color: var(--primary-neon); }
        .error-msg { color: #ef4444; margin-bottom: 1rem; font-size: 0.9rem; }
        .link { color: var(--primary-neon); text-decoration: none; font-size: 0.9rem; display: inline-block; margin-top: 1rem; }
        .link:hover { text-decoration: underline; }
    </style>
</head>
<body>
    <div class="scanner-container auth-container">
        <h2 style="margin-bottom: 1.5rem; background: linear-gradient(to right, var(--primary-neon), #fff); -webkit-background-clip: text; background-clip: text; -webkit-text-fill-color: transparent;">Sistem Login</h2>
        <?php if ($error): ?>
            <div class="error-msg"><?= htmlspecialchars($error) ?></div>
        <?php endif; ?>
        <form method="POST">
            <div class="form-group">
                <label>Username</label>
                <input type="text" name="username" required>
            </div>
            <div class="form-group">
                <label>Kata Sandi</label>
                <input type="password" name="password" required>
            </div>
            <button type="submit" class="btn" style="width: 100%;">Masuk</button>
        </form>
        <a href="register.php" class="link">Belum punya akun? Daftar Karyawan</a>
    </div>
</body>
</html>
