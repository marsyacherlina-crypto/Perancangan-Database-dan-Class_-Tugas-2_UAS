<?php

class Faktur
{
    private PDO $conn;
    private string $noFaktur = '';
    private int $idOwner = 0;
    private string $tanggal = '';
    private string $namaTokoPembeli = '';
    private float $subtotal = 0.0;
    private float $diskon = 0.0;
    private float $total = 0.0;

    public function __construct(PDO $db)
    {
        $this->conn = $db;
    }

    // --- Getter & Setter ---
    public function getNoFaktur(): string
    {
        return $this->noFaktur;
    }

    public function getIdOwner(): int
    {
        return $this->idOwner;
    }

    public function getTanggal(): string
    {
        return $this->tanggal;
    }

    public function getNamaTokoPembeli(): string
    {
        return $this->namaTokoPembeli;
    }

    public function getSubtotal(): float
    {
        return $this->subtotal;
    }

    public function getDiskon(): float
    {
        return $this->diskon;
    }

    public function getTotal(): float
    {
        return $this->total;
    }

    public function setNoFaktur(string $noFaktur): void
    {
        $no = trim($noFaktur);
        if ($no === '') {
            throw new InvalidArgumentException("Nomor faktur wajib diisi.");
        }
        $this->noFaktur = $no;
    }

    public function setIdOwner(int $idOwner): void
    {
        if ($idOwner <= 0) {
            throw new InvalidArgumentException("ID owner tidak valid.");
        }
        $this->idOwner = $idOwner;
    }

    public function setTanggal(string $tanggal): void
    {
        $tgl = trim($tanggal);
        if ($tgl === '') {
            throw new InvalidArgumentException("Tanggal faktur wajib diisi.");
        }
        $this->tanggal = $tgl;
    }

    public function setNamaTokoPembeli(string $namaTokoPembeli): void
    {
        $nama = trim($namaTokoPembeli);
        if ($nama === '') {
            throw new InvalidArgumentException("Nama toko pembeli wajib diisi.");
        }
        $this->namaTokoPembeli = $nama;
    }

    public function setDiskon(float $diskon): void
    {
        if ($diskon < 0) {
            throw new InvalidArgumentException("Diskon tidak boleh negatif.");
        }
        $this->diskon = $diskon;
    }

    // --- CRUD & Transaksi ---
    public function tambah(
        string $noFaktur,
        int $idOwner,
        string $tanggal,
        string $namaTokoPembeli,
        array $items,
        float $diskon = 0
    ): bool {
        $this->setNoFaktur($noFaktur);
        $this->setIdOwner($idOwner);
        $this->setTanggal($tanggal);
        $this->setNamaTokoPembeli($namaTokoPembeli);
        $this->setDiskon($diskon);

        if (empty($items)) {
            throw new InvalidArgumentException("Minimal harus ada 1 item sparepart.");
        }

        $this->conn->beginTransaction();
        try {
            $subtotal = 0.0;
            $itemValid = [];

            foreach ($items as $item) {
                $idSparepart = trim((string) ($item['id_sparepart'] ?? ''));
                $jumlah = (int) ($item['jumlah'] ?? 0);

                if ($idSparepart === '' || $jumlah <= 0) {
                    throw new InvalidArgumentException("ID sparepart dan jumlah item tidak valid.");
                }

                $stmtBarang = $this->conn->prepare("SELECT nama_sparepart, stok, harga FROM sparepart WHERE id_sparepart = :id FOR UPDATE");
                $stmtBarang->execute([':id' => $idSparepart]);
                $barang = $stmtBarang->fetch();

                if (!$barang) {
                    throw new RuntimeException("Sparepart {$idSparepart} tidak ditemukan.");
                }

                $stokSaatIni = (int) $barang['stok'];
                if ($jumlah > $stokSaatIni) {
                    throw new RuntimeException("Stok tidak cukup untuk {$barang['nama_sparepart']} (sisa: {$stokSaatIni}).");
                }

                $hargaSatuan = (float) $barang['harga'];
                $subtotal += $hargaSatuan * $jumlah;

                $itemValid[] = [
                    'id_sparepart' => $idSparepart,
                    'jumlah'       => $jumlah,
                    'harga_satuan' => $hargaSatuan,
                    'stok_baru'    => $stokSaatIni - $jumlah,
                ];
            }

            if ($this->diskon > $subtotal) {
                throw new InvalidArgumentException("Diskon tidak boleh melebihi subtotal.");
            }

            $this->subtotal = $subtotal;
            $this->total = $subtotal - $this->diskon;

            $sqlFaktur = "INSERT INTO faktur (no_faktur, id_owner, tanggal, nama_toko_pembeli, subtotal, diskon, total)
                          VALUES (:no_faktur, :id_owner, :tanggal, :nama_toko_pembeli, :subtotal, :diskon, :total)";
            $stmtFaktur = $this->conn->prepare($sqlFaktur);
            $stmtFaktur->execute([
                ':no_faktur'         => $this->noFaktur,
                ':id_owner'          => $this->idOwner,
                ':tanggal'           => $this->tanggal,
                ':nama_toko_pembeli' => $this->namaTokoPembeli,
                ':subtotal'          => $this->subtotal,
                ':diskon'            => $this->diskon,
                ':total'             => $this->total,
            ]);

            $stmtDetail = $this->conn->prepare(
                "INSERT INTO detail_faktur (no_faktur, id_sparepart, jumlah, harga_satuan)
                 VALUES (:no_faktur, :id_sparepart, :jumlah, :harga_satuan)"
            );
            $stmtUpdateStok = $this->conn->prepare(
                "UPDATE sparepart SET stok = :stok WHERE id_sparepart = :id"
            );
            $stmtMutasi = $this->conn->prepare(
                "INSERT INTO mutasi_stok (id_sparepart, id_owner, jenis_mutasi, jumlah, keterangan, tanggal)
                 VALUES (:id_sparepart, :id_owner, 'keluar', :jumlah, :keterangan, :tanggal)"
            );

            foreach ($itemValid as $v) {
                $stmtDetail->execute([
                    ':no_faktur'    => $this->noFaktur,
                    ':id_sparepart' => $v['id_sparepart'],
                    ':jumlah'       => $v['jumlah'],
                    ':harga_satuan' => $v['harga_satuan'],
                ]);

                $stmtUpdateStok->execute([
                    ':stok' => $v['stok_baru'],
                    ':id'   => $v['id_sparepart'],
                ]);

                $stmtMutasi->execute([
                    ':id_sparepart' => $v['id_sparepart'],
                    ':id_owner'     => $this->idOwner,
                    ':jumlah'       => $v['jumlah'],
                    ':keterangan'   => "Penjualan faktur {$this->noFaktur}",
                    ':tanggal'      => $this->tanggal,
                ]);
            }

            $this->conn->commit();
            return true;
        } catch (Throwable $e) {
            $this->conn->rollBack();
            throw $e;
        }
    }

    public function semua(): array
    {
        return $this->conn->query("SELECT * FROM faktur ORDER BY tanggal DESC, no_faktur DESC")->fetchAll();
    }

    public function cari(string $keyword): array
    {
        $sql = "SELECT * FROM faktur
                WHERE no_faktur LIKE :keyword OR nama_toko_pembeli LIKE :keyword
                ORDER BY tanggal DESC, no_faktur DESC";
        $stmt = $this->conn->prepare($sql);
        $stmt->execute([':keyword' => '%' . trim($keyword) . '%']);
        return $stmt->fetchAll();
    }

    public function detail(string $noFaktur): array
    {
        $sql = "SELECT d.*, s.nama_sparepart
                FROM detail_faktur d
                JOIN sparepart s ON d.id_sparepart = s.id_sparepart
                WHERE d.no_faktur = :no_faktur
                ORDER BY d.id_detail ASC";
        $stmt = $this->conn->prepare($sql);
        $stmt->execute([':no_faktur' => trim($noFaktur)]);
        return $stmt->fetchAll();
    }

    public function ubah(string $noFaktur, string $tanggal, string $namaTokoPembeli, float $diskon): bool
    {
        $this->setNoFaktur($noFaktur);
        $this->setTanggal($tanggal);
        $this->setNamaTokoPembeli($namaTokoPembeli);
        $this->setDiskon($diskon);

        $stmtSub = $this->conn->prepare("SELECT subtotal FROM faktur WHERE no_faktur = :no_faktur");
        $stmtSub->execute([':no_faktur' => $this->noFaktur]);
        $row = $stmtSub->fetch();

        if (!$row) {
            throw new RuntimeException("Faktur {$this->noFaktur} tidak ditemukan.");
        }

        $this->subtotal = (float) $row['subtotal'];
        if ($this->diskon > $this->subtotal) {
            throw new InvalidArgumentException("Diskon tidak boleh melebihi subtotal.");
        }
        $this->total = $this->subtotal - $this->diskon;

        $sql = "UPDATE faktur
                SET tanggal = :tanggal, nama_toko_pembeli = :nama_toko_pembeli, diskon = :diskon, total = :total
                WHERE no_faktur = :no_faktur";
        $stmt = $this->conn->prepare($sql);
        return $stmt->execute([
            ':no_faktur'         => $this->noFaktur,
            ':tanggal'           => $this->tanggal,
            ':nama_toko_pembeli' => $this->namaTokoPembeli,
            ':diskon'            => $this->diskon,
            ':total'             => $this->total,
        ]);
    }

    public function hapus(string $noFaktur): bool
    {
        $this->setNoFaktur($noFaktur);
        $stmt = $this->conn->prepare("DELETE FROM faktur WHERE no_faktur = :no_faktur");
        return $stmt->execute([':no_faktur' => $this->noFaktur]);
    }
}