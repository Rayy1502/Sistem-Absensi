<?php

namespace App\Config;

use PDO;
use PDOException;

class Database
{
    private string $host = '127.0.0.1';
    private string $user = 'root';
    private string $pass = '';
    private string $dbname = 'sistem_absensi';
    private ?PDO $connection = null;

    public function connect(): PDO
    {
        if ($this->connection === null) {
            try {
                $dsn = "mysql:host={$this->host};dbname={$this->dbname};charset=utf8mb4";
                
                $options = [
                    PDO::ATTR_ERRMODE            => PDO::ERRMODE_EXCEPTION,
                    PDO::ATTR_DEFAULT_FETCH_MODE => PDO::FETCH_ASSOC,
                    PDO::ATTR_EMULATE_PREPARES   => false,
                ];

                $this->connection = new PDO($dsn, $this->user, $this->pass, $options);
            } catch (PDOException $e) {
                error_log($e->getMessage());
                die('Database connection failed.');
            }
        }

        return $this->connection;
    }
}
