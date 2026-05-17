<?php

namespace App\Models;

use PDO;
use App\Config\Database;

class Employee
{
    private PDO $db;

    public function __construct(Database $database)
    {
        $this->db = $database->connect();
    }

    public function getAllEmployees(): array
    {
        $query = "SELECT id, employee_code, username, full_name, created_at FROM employees ORDER BY id DESC";
        $stmt = $this->db->prepare($query);
        $stmt->execute();
        
        return $stmt->fetchAll();
    }

    public function createEmployee(string $code, string $username, string $name, string $passwordHash): bool
    {
        $query = "INSERT INTO employees (employee_code, username, full_name, password_hash) VALUES (:code, :username, :name, :pass)";
        $stmt = $this->db->prepare($query);
        
        return $stmt->execute([
            ':code' => $code,
            ':username' => $username,
            ':name' => $name,
            ':pass' => $passwordHash
        ]);
    }

    public function getEmployeeByUsername(string $username): ?array
    {
        $query = "SELECT id, employee_code, username, full_name, password_hash FROM employees WHERE username = :username LIMIT 1";
        $stmt = $this->db->prepare($query);
        $stmt->execute([':username' => $username]);
        
        $result = $stmt->fetch();
        return $result ?: null;
    }

    public function getEmployeeById(int $id): ?array
    {
        $query = "SELECT id, employee_code, username, full_name FROM employees WHERE id = :id LIMIT 1";
        $stmt = $this->db->prepare($query);
        $stmt->execute([':id' => $id]);
        
        $result = $stmt->fetch();
        return $result ?: null;
    }

    public function deleteEmployee(int $id): bool
    {
        $query = "DELETE FROM employees WHERE id = :id";
        $stmt = $this->db->prepare($query);
        
        return $stmt->execute([':id' => $id]);
    }
}
