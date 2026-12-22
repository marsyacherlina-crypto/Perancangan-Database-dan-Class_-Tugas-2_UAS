<?php

class Sparepart
{
    private PDO $conn;
    private string $table = 'sparepart';

    public function __construct(PDO $db)
    {
        $this->conn = $db;
    }

    public function tambah(string $id, int $idKategori, string $nama, int $stok, int $stokMin, float $harga): bool
    {
        if ($stok < 0 || $stokMin < 0 || $harga < 0) {
            throw new InvalidArgumentException("Stok, stok minimum, dan harga tidak boleh negatif.");
        }

        $sql = "INSERT INTO {$this->table} (id_sparepart, id_kategori, nama_sparepart, stok, stok_minimum, harga)
                VALUES (:id, :id_kategori, :nama, :stok, :stok_min, :harga)";
        $stmt = $this->conn->prepare($sql);
        return $stmt->execute([
            ':id' => $id,
            ':id_kategori' => $idKategori,
            ':nama' => $nama,
            ':stok' => $stok,
            ':stok_min' => $stokMin,
            ':harga' => $harga,
        ]);
    }

    public function semua(): array
    {
        $sql = "SELECT s.*, k.nama_kategori
                FROM {$this->table} s
                JOIN kategori k ON s.id_kategori = k.id_kategori
                ORDER BY s.nama_sparepart ASC";
        $stmt = $this->conn->query($sql);
        return $stmt->fetchAll();
    }

    public function cari(string $keyword): array
    {
        $sql = "SELECT * FROM {$this->table}
                WHERE id_sparepart LIKE :kw OR nama_sparepart LIKE :kw";
        $stmt = $this->conn->prepare($sql);
        $stmt->execute([':kw' => "%{$keyword}%"]);
        return $stmt->fetchAll();
    }

    public function ubah(string $id, int $idKategori, string $nama, int $stok, int $stokMin, float $harga): bool
    {
        if ($stok < 0 || $stokMin < 0 || $harga < 0) {
            throw new InvalidArgumentException("Nilai tidak boleh negatif.");
        }

        $sql = "UPDATE {$this->table}
                SET id_kategori = :id_kategori, nama_sparepart = :nama,
                    stok = :stok, stok_minimum = :stok_min, harga = :harga
                WHERE id_sparepart = :id";
        $stmt = $this->conn->prepare($sql);
        return $stmt->execute([
            ':id' => $id,
            ':id_kategori' => $idKategori,
            ':nama' => $nama,
            ':stok' => $stok,
            ':stok_min' => $stokMin,
            ':harga' => $harga,
        ]);
    }

    public function hapus(string $id): bool
    {
        $sql = "DELETE FROM {$this->table} WHERE id_sparepart = :id";
        $stmt = $this->conn->prepare($sql);
        return $stmt->execute([':id' => $id]);
    }
}