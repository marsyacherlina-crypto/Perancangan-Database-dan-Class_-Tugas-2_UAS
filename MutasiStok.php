<?php

/**
 * Catatan desain:
 * Method ubah() sengaja tidak disediakan pada MutasiStok untuk menjaga keaslian
 * riwayat keluar-masuk stok (audit trail). Jika ada kesalahan pencatatan,
 * koreksi dilakukan dengan menambah entri mutasi penyesuaian baru.
 */
class MutasiStok
{
    private PDO $conn;
    private ?int $idMutasi = null;
    private string $idSparepart = '';
    private int $idOwner = 0;
    private string $jenisMutasi = 'masuk';
    private int $jumlah = 0;
    private string $keterangan = '';
    private string $tanggal = '';

    public function __construct(PDO $db)
    {
        $this->conn = $db;
    }

    // --- Getter & Setter ---
    public function getIdMutasi(): ?int
    {
        return $this->idMutasi;
    }

    public function getIdSparepart(): string
    {
        return $this->idSparepart;
    }

    public function getIdOwner(): int
    {
        return $this->idOwner;
    }

    public function getJenisMutasi(): string
    {
        return $this->jenisMutasi;
    }

    public function getJumlah(): int
    {
        return $this->jumlah;
    }

    public function getKeterangan(): string
    {
        return $this->keterangan;
    }

    public function getTanggal(): string
    {
        return $this->tanggal;
    }

    public function setIdSparepart(string $idSparepart): void
    {
        $id = trim($idSparepart);
        if ($id === '') {
            throw new InvalidArgumentException("ID sparepart wajib diisi.");
        }
        $this->idSparepart = $id;
    }

    public function setIdOwner(int $idOwner): void
    {
        if ($idOwner <= 0) {
            throw new InvalidArgumentException("ID owner tidak valid.");
        }
        $this->idOwner = $idOwner;
    }

    public function setJenisMutasi(string $jenisMutasi): void
    {
        $j = strtolower(trim($jenisMutasi));
        if (!in_array($j, ['masuk', 'keluar', 'penyesuaian'], true)) {
            throw new InvalidArgumentException("Jenis mutasi harus 'masuk', 'keluar', atau 'penyesuaian'.");
        }
        $this->jenisMutasi = $j;
    }

    public function setJumlah(int $jumlah): void
    {
        if ($jumlah <= 0) {
            throw new InvalidArgumentException("Jumlah mutasi harus lebih dari 0.");
        }
        $this->jumlah = $jumlah;
    }

    public function setKeterangan(string $keterangan): void
    {
        $this->keterangan = trim($keterangan);
    }

    public function setTanggal(string $tanggal): void
    {
        $tgl = trim($tanggal);
        if ($tgl === '') {
            throw new InvalidArgumentException("Tanggal mutasi wajib diisi.");
        }
        $this->tanggal = $tgl;
    }

    // --- CRUD & Transaksi ---
    public function tambah(
        string $idSparepart,
        int $idOwner,
        string $jenisMutasi,
        int $jumlah,
        string $keterangan,
        string $tanggal
    ): bool {
        $this->setIdSparepart($idSparepart);
        $this->setIdOwner($idOwner);
        $this->setJenisMutasi($jenisMutasi);
        $this->setJumlah($jumlah);
        $this->setKeterangan($keterangan);
        $this->setTanggal($tanggal);

        $this->conn->beginTransaction();
        try {
            $stmtStok = $this->conn->prepare("SELECT stok, nama_sparepart FROM sparepart WHERE id_sparepart = :id FOR UPDATE");
            $stmtStok->execute([':id' => $this->idSparepart]);
            $barang = $stmtStok->fetch();

            if (!$barang) {
                throw new RuntimeException("Sparepart tidak ditemukan.");
            }

            $stokSaatIni = (int) $barang['stok'];
            if ($this->jenisMutasi === 'masuk') {
                $stokBaru = $stokSaatIni + $this->jumlah;
            } elseif ($this->jenisMutasi === 'keluar') {
                $stokBaru = $stokSaatIni - $this->jumlah;
            } else {
                // penyesuaian: nilai jumlah menjadi stok baru
                $stokBaru = $this->jumlah;
            }

            if ($stokBaru < 0) {
                throw new RuntimeException("Stok tidak cukup untuk {$barang['nama_sparepart']} (sisa: {$stokSaatIni}).");
            }

            $stmtUpdate = $this->conn->prepare("UPDATE sparepart SET stok = :stok WHERE id_sparepart = :id");
            $stmtUpdate->execute([':stok' => $stokBaru, ':id' => $this->idSparepart]);

            $sql = "INSERT INTO mutasi_stok (id_sparepart, id_owner, jenis_mutasi, jumlah, keterangan, tanggal)
                    VALUES (:id_sparepart, :id_owner, :jenis_mutasi, :jumlah, :keterangan, :tanggal)";
            $stmtInsert = $this->conn->prepare($sql);
            $stmtInsert->execute([
                ':id_sparepart' => $this->idSparepart,
                ':id_owner'     => $this->idOwner,
                ':jenis_mutasi' => $this->jenisMutasi,
                ':jumlah'       => $this->jumlah,
                ':keterangan'   => $this->keterangan,
                ':tanggal'      => $this->tanggal,
            ]);

            $this->idMutasi = (int) $this->conn->lastInsertId();
            $this->conn->commit();
            return true;
        } catch (Throwable $e) {
            $this->conn->rollBack();
            throw $e;
        }
    }

    public function semua(): array
    {
        $sql = "SELECT m.*, s.nama_sparepart, o.nama AS nama_owner
                FROM mutasi_stok m
                JOIN sparepart s ON m.id_sparepart = s.id_sparepart
                JOIN owner o ON m.id_owner = o.id_owner
                ORDER BY m.id_mutasi DESC";
        return $this->conn->query($sql)->fetchAll();
    }

    public function cari(string $keyword): array
    {
        $sql = "SELECT m.*, s.nama_sparepart, o.nama AS nama_owner
                FROM mutasi_stok m
                JOIN sparepart s ON m.id_sparepart = s.id_sparepart
                JOIN owner o ON m.id_owner = o.id_owner
                WHERE m.keterangan LIKE :keyword
                   OR m.id_sparepart LIKE :keyword
                   OR s.nama_sparepart LIKE :keyword
                ORDER BY m.id_mutasi DESC";
        $stmt = $this->conn->prepare($sql);
        $stmt->execute([':keyword' => '%' . trim($keyword) . '%']);
        return $stmt->fetchAll();
    }

    public function hapus(int $idMutasi): bool
    {
        if ($idMutasi <= 0) {
            throw new InvalidArgumentException("ID mutasi tidak valid.");
        }
        $stmt = $this->conn->prepare("DELETE FROM mutasi_stok WHERE id_mutasi = :id");
        return $stmt->execute([':id' => $idMutasi]);
    }
}