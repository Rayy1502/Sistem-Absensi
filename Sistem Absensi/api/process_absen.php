<?php
session_start();

if (!isset($_SESSION['role']) || $_SESSION['role'] !== 'karyawan') {
    http_response_code(401);
    echo json_encode(['status' => 'error', 'message' => 'Unauthorized']);
    exit;
}

require_once __DIR__ . '/../app/Config/Database.php';
require_once __DIR__ . '/../app/Models/Attendance.php';
require_once __DIR__ . '/../app/Models/Location.php';
require_once __DIR__ . '/../app/Services/GeofenceValidator.php';
require_once __DIR__ . '/../app/Services/SecurityManager.php';

use App\Config\Database;
use App\Models\Attendance;
use App\Models\Location;
use App\Services\GeofenceValidator;
use App\Services\SecurityManager;

header('Content-Type: application/json');

if ($_SERVER['REQUEST_METHOD'] !== 'POST') {
    http_response_code(405);
    exit;
}

$headers = apache_request_headers();
$csrfHeader = $headers['X-CSRF-Token'] ?? '';
$sessionCsrf = $_SESSION['csrf_token'] ?? '';

if (empty($csrfHeader) || !hash_equals($sessionCsrf, $csrfHeader)) {
    http_response_code(403);
    echo json_encode(['status' => 'error', 'message' => 'Token Tidak Valid']);
    exit;
}

$rawInput = file_get_contents('php://input');
$data = json_decode($rawInput, true);

if (!isset($data['qr_payload'], $data['latitude'], $data['longitude'])) {
    http_response_code(400);
    echo json_encode(['status' => 'error', 'message' => 'Data tidak lengkap']);
    exit;
}

$securityManager = new SecurityManager('SecretCompanyKey2026');
$scannedCode = $securityManager->validateQRPayload($data['qr_payload'], 30);

if ($scannedCode === null) {
    http_response_code(401);
    echo json_encode(['status' => 'error', 'message' => 'QR Code Tidak Valid / Bukan QR Sistem']);
    exit;
}

if ($scannedCode !== $_SESSION['employee_code']) {
    http_response_code(403);
    echo json_encode(['status' => 'error', 'message' => 'Ini bukan QR Code milik Anda!']);
    exit;
}

$db = new Database();
$attendanceModel = new Attendance($db);
$locationModel = new Location($db);
$geofenceValidator = new GeofenceValidator();

$locations = $locationModel->getAllLocations();
$isValidLocation = false;

foreach ($locations as $loc) {
    if ($geofenceValidator->isWithinRadius(
        (float)$loc['latitude'], 
        (float)$loc['longitude'], 
        (float)$data['latitude'], 
        (float)$data['longitude'], 
        (int)$loc['radius_meters']
    )) {
        $isValidLocation = true;
        break;
    }
}

if (!$isValidLocation) {
    http_response_code(403);
    echo json_encode(['status' => 'error', 'message' => 'Di luar radius kantor']);
    exit;
}

$success = $attendanceModel->recordAttendance(
    $_SESSION['user_id'],
    'IN',
    'WEB',
    $data['latitude'],
    $data['longitude'],
    $isValidLocation
);

if ($success) {
    echo json_encode(['status' => 'success']);
} else {
    http_response_code(500);
    echo json_encode(['status' => 'error', 'message' => 'Gagal menyimpan database']);
}
