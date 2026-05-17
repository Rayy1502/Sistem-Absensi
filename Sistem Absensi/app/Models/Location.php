<?php

namespace App\Models;

use PDO;
use App\Config\Database;

class Location
{
    private PDO $db;

    public function __construct(Database $database)
    {
        $this->db = $database->connect();
    }

    public function getAllLocations(): array
    {
        $query = "SELECT id, name, latitude, longitude, radius_meters FROM locations ORDER BY id ASC";
        $stmt = $this->db->prepare($query);
        $stmt->execute();
        
        return $stmt->fetchAll();
    }

    public function createLocation(string $name, float $lat, float $lng, int $radius): bool
    {
        $query = "INSERT INTO locations (name, latitude, longitude, radius_meters) VALUES (:name, :lat, :lng, :radius)";
        $stmt = $this->db->prepare($query);
        
        return $stmt->execute([
            ':name' => $name,
            ':lat' => $lat,
            ':lng' => $lng,
            ':radius' => $radius
        ]);
    }

    public function deleteLocation(int $id): bool
    {
        $query = "DELETE FROM locations WHERE id = :id";
        $stmt = $this->db->prepare($query);
        
        return $stmt->execute([':id' => $id]);
    }
}
