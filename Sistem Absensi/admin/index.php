<?php
session_start();
if (!isset($_SESSION['role']) || $_SESSION['role'] !== 'admin') {
    header('Location: ../login.php');
    exit;
}

require_once __DIR__ . '/../app/Config/Database.php';
require_once __DIR__ . '/../app/Models/Employee.php';
require_once __DIR__ . '/../app/Models/Location.php';
require_once __DIR__ . '/../app/Models/Token.php';

use App\Config\Database;
use App\Models\Employee;
use App\Models\Location;
use App\Models\Token;

$db = new Database();
$employeeModel = new Employee($db);
$locationModel = new Location($db);
$tokenModel = new Token($db);

if ($_SERVER['REQUEST_METHOD'] === 'POST') {
    $action = $_POST['action'] ?? '';
    
    if ($action === 'add_location') {
        $locationModel->createLocation($_POST['name'], (float)$_POST['lat'], (float)$_POST['lng'], (int)$_POST['radius']);
    } elseif ($action === 'delete_location') {
        $locationModel->deleteLocation((int)$_POST['id']);
    } elseif ($action === 'delete_employee') {
        $employeeModel->deleteEmployee((int)$_POST['id']);
    } elseif ($action === 'generate_token') {
        $tokenModel->generateToken();
    }
    header('Location: index.php');
    exit;
}

$employees = $employeeModel->getAllEmployees();
$locations = $locationModel->getAllLocations();
$tokens = $tokenModel->getAllTokens();

$conn = $db->connect();
$stmt = $conn->query("SELECT a.*, e.full_name, e.employee_code FROM attendances a JOIN employees e ON a.employee_id = e.id ORDER BY a.scan_time DESC LIMIT 50");
$attendances = $stmt->fetchAll();

?>
<!DOCTYPE html>
<html lang="id">
<head>
    <meta charset="UTF-8">
    <title>Admin Dashboard</title>
    <link rel="stylesheet" href="../public/css/style.css">
    <style>
        body { align-items: flex-start; padding: 2rem; overflow-y: auto;}
        .admin-layout { width: 100%; max-width: 1200px; margin: 0 auto; display: flex; flex-direction: column; gap: 2rem; }
        .panel {
            background: var(--glass-bg); backdrop-filter: blur(16px);
            border: 1px solid var(--glass-border); border-radius: 16px;
            padding: 2rem;
        }
        table { width: 100%; border-collapse: collapse; margin-top: 1rem; color: #fff; font-size: 0.9rem;}
        th, td { padding: 0.8rem; text-align: left; border-bottom: 1px solid rgba(255,255,255,0.1); }
        th { color: var(--primary-neon); }
        .btn-small { padding: 0.4rem 0.8rem; font-size: 0.8rem; border-radius: 6px; border: none; cursor: pointer; text-decoration: none; display: inline-block;}
        .bg-red { background: rgba(239, 68, 68, 0.2); color: #ef4444; border: 1px solid #ef4444;}
        .bg-purple { background: rgba(138, 43, 226, 0.2); color: #e9d5ff; border: 1px solid var(--secondary-neon);}
        .bg-green { background: rgba(34, 197, 94, 0.2); color: #22c55e; border: 1px solid #22c55e;}
        .bg-gray { background: rgba(255, 255, 255, 0.1); color: #94a3b8; border: 1px solid #94a3b8;}
        
        .form-row { display: flex; gap: 1rem; margin-bottom: 1rem; align-items: flex-end;}
        .form-row .group { flex: 1; }
        .form-row label { display: block; font-size: 0.8rem; color: var(--text-muted); margin-bottom: 0.3rem;}
        .form-row input { width: 100%; padding: 0.6rem; background: rgba(0,0,0,0.2); border: 1px solid var(--glass-border); color: #fff; border-radius: 6px;}
        .nav-bar { display: flex; justify-content: space-between; align-items: center; margin-bottom: 1rem;}
        
        .header-flex { display: flex; justify-content: space-between; align-items: center; margin-bottom: 1rem; }
    </style>
</head>
<body>
    <div class="admin-layout">
        <div class="nav-bar">
            <h2>NEXUS <span style="color:var(--primary-neon)">ADMIN</span></h2>
            <a href="../logout.php" class="btn-small bg-red">Keluar</a>
        </div>
        
        <div class="panel">
            <div class="header-flex">
                <h3 style="color:#eab308;">Kode Pendaftaran / Undangan Karyawan</h3>
                <form method="POST" style="display:inline;">
                    <input type="hidden" name="action" value="generate_token">
                    <button class="btn-small bg-green">+ Buat Kode Registrasi</button>
                </form>
            </div>
            <p style="color:var(--text-muted); font-size:0.85rem; margin-bottom:1rem;">Berikan kode berstatus <b>Tersedia</b> di bawah ini kepada calon karyawan agar mereka dapat mendaftar. Kode ini juga akan bertindak sebagai <b>Kode Karyawan</b> (Employee ID) mereka secara permanen.</p>
            <table>
                <tr><th>Token (Kode Karyawan)</th><th>Status</th><th>Tanggal Dibuat</th></tr>
                <?php foreach($tokens as $t): ?>
                <tr>
                    <td style="font-family: monospace; font-size: 1.1rem;"><?= htmlspecialchars($t['token']) ?></td>
                    <td>
                        <?php if($t['is_used']): ?>
                            <span class="bg-red btn-small" style="cursor:default;">Sudah Terpakai</span>
                        <?php else: ?>
                            <span class="bg-green btn-small" style="cursor:default;">Tersedia</span>
                        <?php endif; ?>
                    </td>
                    <td><?= $t['created_at'] ?></td>
                </tr>
                <?php endforeach; ?>
            </table>
        </div>

        <div class="panel">
            <h3 style="color:var(--secondary-neon); margin-bottom: 1rem;">Data Karyawan Terdaftar & Cetak QR</h3>
            <table>
                <tr><th>Kode (Dari Token)</th><th>Username</th><th>Nama Lengkap</th><th>Aksi</th></tr>
                <?php foreach($employees as $emp): ?>
                <tr>
                    <td><?= htmlspecialchars($emp['employee_code']) ?></td>
                    <td><?= htmlspecialchars($emp['username']) ?></td>
                    <td><?= htmlspecialchars($emp['full_name']) ?></td>
                    <td>
                        <a href="cetak_qr.php?code=<?= urlencode($emp['employee_code']) ?>&name=<?= urlencode($emp['full_name']) ?>" target="_blank" class="btn-small bg-purple">Cetak QR Card</a>
                        <form method="POST" style="display:inline;">
                            <input type="hidden" name="action" value="delete_employee">
                            <input type="hidden" name="id" value="<?= $emp['id'] ?>">
                            <button class="btn-small bg-red" onclick="return confirm('Hapus karyawan ini?')">Hapus</button>
                        </form>
                    </td>
                </tr>
                <?php endforeach; ?>
            </table>
        </div>

        <div class="panel">
            <h3 style="color:var(--primary-neon); margin-bottom: 1rem;">Manajemen Lokasi (Geofence)</h3>
            <form method="POST" class="form-row">
                <input type="hidden" name="action" value="add_location">
                <div class="group"><label>Nama Lokasi</label><input type="text" name="name" required placeholder="Kantor Pusat"></div>
                <div class="group"><label>Latitude</label><input type="number" step="any" name="lat" required placeholder="-6.200000"></div>
                <div class="group"><label>Longitude</label><input type="number" step="any" name="lng" required placeholder="106.816666"></div>
                <div class="group"><label>Radius (Meter)</label><input type="number" name="radius" required placeholder="500"></div>
                <button type="submit" class="btn" style="padding: 0.6rem 1.5rem; font-size:0.9rem;">Tambah</button>
            </form>

            <table>
                <tr><th>Nama</th><th>Koordinat</th><th>Radius</th><th>Aksi</th></tr>
                <?php foreach($locations as $loc): ?>
                <tr>
                    <td><?= htmlspecialchars($loc['name']) ?></td>
                    <td><?= $loc['latitude'] ?>, <?= $loc['longitude'] ?></td>
                    <td><?= $loc['radius_meters'] ?> m</td>
                    <td>
                        <form method="POST" style="display:inline;">
                            <input type="hidden" name="action" value="delete_location">
                            <input type="hidden" name="id" value="<?= $loc['id'] ?>">
                            <button class="btn-small bg-red">Hapus</button>
                        </form>
                    </td>
                </tr>
                <?php endforeach; ?>
            </table>
        </div>
        
        <div class="panel">
            <h3 style="color:#22c55e; margin-bottom: 1rem;">Monitoring Kehadiran Real-time</h3>
            <table>
                <tr><th>Waktu</th><th>Nama</th><th>Kode</th><th>Tipe</th><th>Metode</th><th>Lokasi Valid</th></tr>
                <?php foreach($attendances as $att): ?>
                <tr>
                    <td><?= $att['scan_time'] ?></td>
                    <td><?= htmlspecialchars($att['full_name']) ?></td>
                    <td><?= htmlspecialchars($att['employee_code']) ?></td>
                    <td><?= $att['scan_type'] ?></td>
                    <td><?= $att['method'] ?></td>
                    <td><?= $att['is_valid_location'] ? '<span style="color:#22c55e">Ya</span>' : '<span style="color:#ef4444">Di Luar Zona</span>' ?></td>
                </tr>
                <?php endforeach; ?>
            </table>
        </div>

    </div>
</body>
</html>
