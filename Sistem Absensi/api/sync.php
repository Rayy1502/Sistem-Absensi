<?php

require_once __DIR__ . '/../app/Config/Database.php';
require_once __DIR__ . '/../app/Models/Attendance.php';

use App\Config\Database;
use App\Models\Attendance;

header('Content-Type: application/json');

if ($_SERVER['REQUEST_METHOD'] !== 'POST') {
    http_response_code(405);
    echo json_encode(['error' => 'Method Not Allowed']);
    exit;
}

$headers = apache_request_headers();
$apiKey = $headers['X-Device-Token'] ?? '';

if (empty($apiKey)) {
    http_response_code(401);
    echo json_encode(['error' => 'Unauthorized Device']);
    exit;
}

$rawInput = file_get_contents('php://input');
$data = json_decode($rawInput, true);

if (!is_array($data) || empty($data['records'])) {
    http_response_code(400);
    echo json_encode(['error' => 'Invalid Payload']);
    exit;
}

$db = new Database();
$attendanceModel = new Attendance($db);
$successCount = 0;

foreach ($data['records'] as $record) {
    if (!isset($record['employee_code'], $record['scan_type'])) {
        continue;
    }

    $employee = $attendanceModel->getEmployeeByCode($record['employee_code']);
    
    if ($employee) {
        $recorded = $attendanceModel->recordAttendance(
            $employee['id'],
            $record['scan_type'],
            'HARDWARE',
            null,
            null,
            true 
        );

        if ($recorded) {
            $successCount++;
        }
    }
}

echo json_encode([
    'status' => 'success',
    'processed' => $successCount,
    'total' => count($data['records'])
]);
