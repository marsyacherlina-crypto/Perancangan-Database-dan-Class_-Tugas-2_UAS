<?php

class Owner
{
    private PDO $conn;
    private ?int $idOwner = null;
    private string $nama = '';
    private string $email = '';
    private ?string $googleId = null;

    public function __construct(PDO $db)
    {
        $this->conn = $db;
    }

    // --- Getter & Setter ---
    public function getIdOwner(): ?int
    {
        return $this->idOwner;
    }

    public function getNama(): string
    {
        return $this->nama;
    }

    public function getEmail(): string
    {
        return $this->email;
    }

    public function getGoogleId(): ?string
    {
        return $this->googleId;
    }

    public function setIdOwner(?int $idOwner): void
    {
        if ($idOwner !== null && $idOwner <= 0) {
            throw new InvalidArgumentException("ID owner tidak valid.");
        }
        $this->idOwner = $idOwner;
    }

    public function setNama(string $nama): void
    {
        $bersih = trim($nama);
        if ($bersih === '') {
            throw new InvalidArgumentException("Nama wajib diisi dan format email harus valid.");
        }
        $this->nama = $bersih;
    }

    public function setEmail(string $email): void
    {
        $bersih = trim($email);
        if (!filter_var($bersih, FILTER_VALIDATE_EMAIL)) {
            throw new InvalidArgumentException("Nama wajib diisi dan format email harus valid.");
        }
        $this->email = $bersih;
    }

    public function setGoogleId(?string $googleId): void
    {
        $this->googleId = $googleId !== null ? trim($googleId) : null;
    }

    // --- CRUD ---
    public function tambah(string $nama, string $email, ?string $googleId = null): bool
    {
        $this->setNama($nama);
        $this->setEmail($email);
        $this->setGoogleId($googleId);

        $sql = "INSERT INTO owner (nama, email, google_id) VALUES (:nama, :email, :google_id)";
        $stmt = $this->conn->prepare($sql);
        $hasil = $stmt->execute([
            ':nama'      => $this->nama,
            ':email'     => $this->email,
            ':google_id' => $this->googleId,
        ]);

        if ($hasil) {
            $this->idOwner = (int) $this->conn->lastInsertId();
        }
        return $hasil;
    }

    public function semua(): array
    {
        $stmt = $this->conn->query("SELECT * FROM owner ORDER BY id_owner ASC");
        return $stmt->fetchAll();
    }

    public function cari(string $keyword): array
    {
        $sql = "SELECT * FROM owner WHERE nama LIKE :keyword OR email LIKE :keyword ORDER BY id_owner ASC";
        $stmt = $this->conn->prepare($sql);
        $stmt->execute([':keyword' => '%' . trim($keyword) . '%']);
        return $stmt->fetchAll();
    }

    public function ubah(int $idOwner, string $nama, string $email, ?string $googleId = null): bool
    {
        $this->setIdOwner($idOwner);
        $this->setNama($nama);
        $this->setEmail($email);
        $this->setGoogleId($googleId);

        $sql = "UPDATE owner SET nama = :nama, email = :email, google_id = :google_id WHERE id_owner = :id";
        $stmt = $this->conn->prepare($sql);
        return $stmt->execute([
            ':id'        => $this->idOwner,
            ':nama'      => $this->nama,
            ':email'     => $this->email,
            ':google_id' => $this->googleId,
        ]);
    }

    public function hapus(int $idOwner): bool
    {
        $this->setIdOwner($idOwner);
        $sql = "DELETE FROM owner WHERE id_owner = :id";
        $stmt = $this->conn->prepare($sql);
        return $stmt->execute([':id' => $this->idOwner]);
    }
}