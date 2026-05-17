<?php

namespace App\Models;

use PDO;
use App\Config\Database;

class Token
{
    private PDO $db;

    public function __construct(Database $database)
    {
        $this->db = $database->connect();
    }

    public function getAllTokens(): array
    {
        $query = "SELECT * FROM registration_tokens ORDER BY id DESC";
        $stmt = $this->db->prepare($query);
        $stmt->execute();
        
        return $stmt->fetchAll();
    }

    public function generateToken(string $prefix = 'EMP-'): string
    {
        $random = strtoupper(substr(str_shuffle("0123456789ABCDEFGHIJKLMNOPQRSTUVWXYZ"), 0, 5));
        $token = $prefix . $random;
        
        $query = "INSERT INTO registration_tokens (token) VALUES (:token)";
        $stmt = $this->db->prepare($query);
        $stmt->execute([':token' => $token]);
        
        return $token;
    }

    public function validateAndUseToken(string $token): bool
    {
        $query = "SELECT id FROM registration_tokens WHERE token = :token AND is_used = 0 LIMIT 1";
        $stmt = $this->db->prepare($query);
        $stmt->execute([':token' => $token]);
        $result = $stmt->fetch();

        if ($result) {
            $update = "UPDATE registration_tokens SET is_used = 1 WHERE id = :id";
            $stmtUpdate = $this->db->prepare($update);
            return $stmtUpdate->execute([':id' => $result['id']]);
        }

        return false;
    }
}
