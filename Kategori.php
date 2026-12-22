<?php

class Kategori
{
    private PDO $conn;
    private ?int $idKategori = null;
    private string $namaKategori = '';

    public function __construct(PDO $db)
    {
        $this->conn = $db;
    }

    // --- Getter & Setter ---
    public function getIdKategori(): ?int
    {
        return $this->idKategori;
    }

    public function getNamaKategori(): string
    {
        return $this->namaKategori;
    }

    public function setIdKategori(?int $idKategori): void
    {
        if ($idKategori !== null && $idKategori <= 0) {
            throw new InvalidArgumentException("ID kategori tidak valid.");
        }
        $this->idKategori = $idKategori;
    }

    public function setNamaKategori(string $namaKategori): void
    {
        $nama = trim($namaKategori);
        if ($nama === '') {
            throw new InvalidArgumentException("Nama kategori wajib diisi.");
        }
        $this->namaKategori = $nama;
    }

    // --- CRUD ---
    public function tambah(string $namaKategori): bool
    {
        $this->setNamaKategori($namaKategori);
        $sql = "INSERT INTO kategori (nama_kategori) VALUES (:nama)";
        $stmt = $this->conn->prepare($sql);
        $hasil = $stmt->execute([':nama' => $this->namaKategori]);

        if ($hasil) {
            $this->idKategori = (int) $this->conn->lastInsertId();
        }
        return $hasil;
    }

    public function semua(): array
    {
        $stmt = $this->conn->query("SELECT * FROM kategori ORDER BY id_kategori ASC");
        return $stmt->fetchAll();
    }

    public function cari(string $keyword): array
    {
        $sql = "SELECT * FROM kategori WHERE nama_kategori LIKE :keyword ORDER BY id_kategori ASC";
        $stmt = $this->conn->prepare($sql);
        $stmt->execute([':keyword' => '%' . trim($keyword) . '%']);
        return $stmt->fetchAll();
    }

    public function ubah(int $idKategori, string $namaKategori): bool
    {
        $this->setIdKategori($idKategori);
        $this->setNamaKategori($namaKategori);

        $sql = "UPDATE kategori SET nama_kategori = :nama WHERE id_kategori = :id";
        $stmt = $this->conn->prepare($sql);
        return $stmt->execute([
            ':id'   => $this->idKategori,
            ':nama' => $this->namaKategori,
        ]);
    }

    public function hapus(int $idKategori): bool
    {
        $this->setIdKategori($idKategori);
        $sql = "DELETE FROM kategori WHERE id_kategori = :id";
        $stmt = $this->conn->prepare($sql);
        return $stmt->execute([':id' => $this->idKategori]);
    }
}