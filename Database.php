<?php

class Database
{
    private string $host = 'localhost';
    private string $db_name = 'db_sparepart';
    private string $username = 'root';
    private string $password = '';
    private ?PDO $conn = null;

    public function __construct()
    {
        try {
            $dsn = "mysql:host={$this->host};dbname={$this->db_name};charset=utf8mb4";
            $this->conn = new PDO($dsn, $this->username, $this->password, [
                PDO::ATTR_ERRMODE => PDO::ERRMODE_EXCEPTION,
                PDO::ATTR_DEFAULT_FETCH_MODE => PDO::FETCH_ASSOC,
            ]);
        } catch (PDOException $e) {
            throw new RuntimeException("Koneksi database gagal: " . $e->getMessage());
        }
    }

    public function getKoneksi(): PDO
    {
        return $this->conn;
    }
}