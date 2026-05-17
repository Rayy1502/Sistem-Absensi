<?php
require_once __DIR__ . '/../app/Services/SecurityManager.php';
use App\Services\SecurityManager;

$employeeCode = $_GET['code'] ?? '';
$employeeName = $_GET['name'] ?? 'Karyawan';

if (empty($employeeCode)) die("Kode Karyawan tidak valid.");

$securityManager = new SecurityManager('SecretCompanyKey2026');
$qrPayload = $securityManager->generateStaticQRPayload($employeeCode);
?>
<!DOCTYPE html>
<html lang="id">
<head>
    <meta charset="UTF-8">
    <title>Cetak ID Card - <?= htmlspecialchars($employeeName) ?></title>
    <style>
        @import url('https://fonts.googleapis.com/css2?family=Inter:wght@400;700&display=swap');
        body { font-family: 'Inter', sans-serif; display: flex; justify-content: center; align-items: center; height: 100vh; margin: 0; background: #f0f2f5; }
        .id-card { width: 320px; background: #fff; border-radius: 16px; box-shadow: 0 10px 25px rgba(0,0,0,0.1); overflow: hidden; text-align: center; border: 2px solid #e2e8f0; }
        .card-header { background: linear-gradient(135deg, #0f172a, #1e293b); color: #00f0ff; padding: 1.5rem 0; font-weight: 700; letter-spacing: 2px; }
        .qr-container { padding: 2rem; background: #fff; }
        .qr-container img { width: 200px; height: 200px; border: 4px solid #f8fafc; border-radius: 8px; }
        .employee-info { padding: 0 2rem 2rem; }
        .employee-name { font-size: 1.25rem; font-weight: 700; color: #1e293b; margin: 0 0 0.5rem; }
        .employee-code { color: #64748b; font-size: 0.9rem; letter-spacing: 1px; }
        @media print { body { background: #fff; } .id-card { box-shadow: none; border: 1px solid #000; } }
    </style>
</head>
<body>
    <div class="id-card">
        <div class="card-header">NEXUS CORP</div>
        <div class="qr-container">
            <img src="https://api.qrserver.com/v1/create-qr-code/?size=300x300&data=<?= urlencode($qrPayload) ?>" alt="QR Code">
        </div>
        <div class="employee-info">
            <h2 class="employee-name"><?= htmlspecialchars($employeeName) ?></h2>
            <div class="employee-code"><?= htmlspecialchars($employeeCode) ?></div>
        </div>
    </div>
    <script>window.onload = function() { setTimeout(() => { window.print(); }, 500); };</script>
</body>
</html>
