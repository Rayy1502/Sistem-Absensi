<?php
session_start();
if (!isset($_SESSION['role']) || $_SESSION['role'] !== 'karyawan') {
    header('Location: ../login.php');
    exit;
}
$_SESSION['csrf_token'] = bin2hex(random_bytes(32));
?>
<!DOCTYPE html>
<html lang="id">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title>Dashboard Karyawan | Nexus Portal</title>
    <link href="https://fonts.googleapis.com/css2?family=Inter:wght@400;600;700&display=swap" rel="stylesheet">
    <link rel="stylesheet" href="../public/css/style.css">
    <style>
        .nav-bar { width: 90%; max-width: 480px; display: flex; justify-content: space-between; align-items: center; margin-bottom: 1rem; color: #fff;}
        .logout-btn { color: #ef4444; text-decoration: none; font-size: 0.9rem; border: 1px solid #ef4444; padding: 0.3rem 0.8rem; border-radius: 8px;}
    </style>
</head>
<body style="flex-direction: column;">
    <div class="nav-bar">
        <div>Halo, <b><?= htmlspecialchars($_SESSION['user_name']) ?></b></div>
        <a href="../logout.php" class="logout-btn">Keluar</a>
    </div>

    <div class="scanner-container">
        <div class="header">
            <h1>ABSENSI KAMERA</h1>
            <p>Pindai ID Card Anda di area Kantor</p>
        </div>

        <div id="reader"></div>

        <div class="status-box">
            <div class="status-item">
                <span class="status-label">Geofence Status:</span>
                <span id="geo-status" class="status-value waiting">Mencari Satelit...</span>
            </div>
            <div class="status-item">
                <span class="status-label">Koneksi Sistem:</span>
                <span id="sys-status" class="status-value success">Aktif</span>
            </div>
        </div>

        <button id="scan-btn" class="btn" disabled>Buka Kamera & Scan QR</button>
        <input type="hidden" id="csrf" value="<?= $_SESSION['csrf_token'] ?>">
    </div>

    <script src="https://unpkg.com/html5-qrcode"></script>
    <script>
    document.addEventListener('DOMContentLoaded', () => {
        const geoStatus = document.getElementById('geo-status');
        const scanBtn = document.getElementById('scan-btn');
        const csrfToken = document.getElementById('csrf').value;
        
        let userLat = null;
        let userLng = null;
        let html5QrcodeScanner = null;

        function requestLocation() {
            if (!navigator.geolocation) {
                geoStatus.textContent = 'Geolocation tidak didukung';
                geoStatus.className = 'status-value error';
                return;
            }

            navigator.geolocation.getCurrentPosition(
                (position) => {
                    userLat = position.coords.latitude;
                    userLng = position.coords.longitude;
                    geoStatus.textContent = `Terkunci (${userLat.toFixed(4)}, ${userLng.toFixed(4)})`;
                    geoStatus.className = 'status-value success';
                    scanBtn.disabled = false;
                },
                (error) => {
                    geoStatus.textContent = 'Akses Lokasi Ditolak';
                    geoStatus.className = 'status-value error';
                },
                { enableHighAccuracy: true }
            );
        }

        function onScanSuccess(decodedText, decodedResult) {
            if (html5QrcodeScanner) {
                html5QrcodeScanner.clear();
            }

            geoStatus.textContent = 'Memverifikasi...';
            geoStatus.className = 'status-value waiting';

            fetch('../api/process_absen.php', {
                method: 'POST',
                headers: { 'Content-Type': 'application/json', 'X-CSRF-Token': csrfToken },
                body: JSON.stringify({ qr_payload: decodedText, latitude: userLat, longitude: userLng })
            })
            .then(res => res.json())
            .then(data => {
                if (data.status === 'success') {
                    geoStatus.textContent = 'Absen Berhasil Dicatat!';
                    geoStatus.className = 'status-value success';
                } else {
                    geoStatus.textContent = data.message;
                    geoStatus.className = 'status-value error';
                }
            })
            .catch(() => {
                geoStatus.textContent = 'Kesalahan Jaringan';
                geoStatus.className = 'status-value error';
            });
        }

        scanBtn.addEventListener('click', () => {
            scanBtn.style.display = 'none';
            html5QrcodeScanner = new Html5QrcodeScanner(
                "reader", { fps: 10, qrbox: { width: 250, height: 250 } }
            );
            html5QrcodeScanner.render(onScanSuccess);
        });

        requestLocation();
    });
    </script>
</body>
</html>
