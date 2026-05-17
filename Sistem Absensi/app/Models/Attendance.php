<?php

namespace App\Models;

use PDO;
use App\Config\Database;

class Attendance
{
    private PDO $db;

    public function __construct(Database $database)
    {
        $this->db = $database->connect();
    }

    public function recordAttendance(int $employeeId, string $scanType, string $method, ?float $lat, ?float $lng, bool $isValidLocation): bool
    {
        $query = "INSERT INTO attendances (employee_id, scan_time, scan_type, method, latitude, longitude, is_valid_location) 
                  VALUES (:employee_id, NOW(), :scan_type, :method, :latitude, :longitude, :is_valid_location)";
        
        $stmt = $this->db->prepare($query);
        
        return $stmt->execute([
            ':employee_id' => $employeeId,
            ':scan_type' => $scanType,
            ':method' => $method,
            ':latitude' => $lat,
            ':longitude' => $lng,
            ':is_valid_location' => (int)$isValidLocation
        ]);
    }

    public function getEmployeeByCode(string $code): ?array
    {
        $query = "SELECT id, full_name, pin_hash FROM employees WHERE employee_code = :code LIMIT 1";
        $stmt = $this->db->prepare($query);
        $stmt->execute([':code' => $code]);
        
        $result = $stmt->fetch();
        return $result ?: null;
    }
    
    public function getLocationData(int $locationId): ?array
    {
        $query = "SELECT latitude, longitude, radius_meters FROM locations WHERE id = :id LIMIT 1";
        $stmt = $this->db->prepare($query);
        $stmt->execute([':id' => $locationId]);
        
        $result = $stmt->fetch();
        return $result ?: null;
    }
}
