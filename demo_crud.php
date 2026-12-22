<?php

require_once __DIR__ . '/classes/Database.php';
require_once __DIR__ . '/classes/Kategori.php';
require_once __DIR__ . '/classes/Owner.php';
require_once __DIR__ . '/classes/Sparepart.php';
require_once __DIR__ . '/classes/MutasiStok.php';
require_once __DIR__ . '/classes/Faktur.php';

function cetakJudul(string $judul): void
{
    echo "<h3>" . htmlspecialchars($judul) . "</h3>";
}

function cetakOk(string $pesan): void
{
    echo "<p style='color:green;'>[OK] " . htmlspecialchars($pesan) . "</p>";
}

function cetakError(string $pesan): void
{
    echo "<p style='color:red;'>[TERTANGANI] " . htmlspecialchars($pesan) . "</p>";
}

function cetakData(array $data): void
{
    echo "<pre>" . htmlspecialchars(print_r($data, true)) . "</pre>";
}

try {
    // 1. Uji Koneksi Database
    cetakJudul("1. Uji Koneksi Database");
    $db = (new Database())->getKoneksi();
    cetakOk("Koneksi PDO ke database db_sparepart berhasil.");

    $kategori = new Kategori($db);
    $owner = new Owner($db);
    $sparepart = new Sparepart($db);
    $mutasi = new MutasiStok($db);
    $faktur = new Faktur($db);

    // 2. Uji CRUD Kategori
    cetakJudul("2. Uji CRUD Kategori");
    $kategori->tambah("Oli Uji Demo");
    $listKategori = $kategori->cari("Oli Uji Demo");
    $idKategoriUji = (int) $listKategori[0]['id_kategori'];
    cetakOk("Tambah kategori berhasil (ID: {$idKategoriUji}).");

    $kategori->ubah($idKategoriUji, "Oli Mesin Demo");
    cetakOk("Ubah kategori berhasil.");
    cetakData($kategori->cari("Oli Mesin Demo"));

    // 3. Uji CRUD Owner
    cetakJudul("3. Uji CRUD Owner");
    $emailUji = "demo_owner_" . time() . "@example.com";
    $owner->tambah("Cepi Demo", $emailUji, "google-demo-" . time());
    $listOwner = $owner->cari($emailUji);
    $idOwnerUji = (int) $listOwner[0]['id_owner'];
    cetakOk("Tambah owner berhasil (ID: {$idOwnerUji}).");

    $owner->ubah($idOwnerUji, "Cepi Sunarya Demo", $emailUji, $listOwner[0]['google_id']);
    cetakOk("Ubah owner berhasil.");
    cetakData($owner->cari($emailUji));

    // 4. Uji CRUD Sparepart
    cetakJudul("4. Uji CRUD Sparepart");
    $idSparepartUji = "SP-DEMO-" . time();
    $sparepart->tambah($idSparepartUji, $idKategoriUji, "Oli Matic 800ml Demo", 10, 5, 45000);
    cetakOk("Tambah sparepart berhasil (ID: {$idSparepartUji}, stok awal: 10).");

    $sparepart->ubah($idSparepartUji, $idKategoriUji, "Oli Matic 800ml Edit", 12, 5, 48000);
    cetakOk("Ubah sparepart berhasil (stok diubah menjadi 12).");
    cetakData($sparepart->cari($idSparepartUji));

    // 5. Uji Mutasi Stok (Masuk)
    cetakJudul("5. Uji Mutasi Stok");
    $tanggalHariIni = date('Y-m-d');
    $mutasi->tambah($idSparepartUji, $idOwnerUji, 'masuk', 5, 'Restock uji demo', $tanggalHariIni);
    cetakOk("Mutasi masuk (+5) berhasil dicatat.");
    cetakData($sparepart->cari($idSparepartUji));

    // 6. Uji Transaksi Faktur (Otomatis kurangi stok & catat mutasi keluar)
    cetakJudul("6. Uji Transaksi Faktur");
    $noFakturUji = "FKT-DEMO-" . time();
    $faktur->tambah(
        $noFakturUji,
        $idOwnerUji,
        $tanggalHariIni,
        "Bengkel Maju Jaya Demo",
        [
            ['id_sparepart' => $idSparepartUji, 'jumlah' => 2],
        ],
        5000
    );
    cetakOk("Tambah faktur {$noFakturUji} berhasil (beli 2, diskon Rp5.000).");
    cetakData($faktur->cari($noFakturUji));
    cetakData($faktur->detail($noFakturUji));

    // 7. Uji Penanganan Error (Negative Test)
    cetakJudul("7. Uji Input Tidak Valid & Referensi Tidak Tersedia");

    // 7a. Stok negatif
    try {
        $sparepart->tambah("SP-ERR-1", $idKategoriUji, "Barang Salah", -3, 2, 10000);
    } catch (Throwable $e) {
        cetakError("Input stok negatif ditolak: " . $e->getMessage());
    }

    // 7b. Email tidak valid
    try {
        $owner->tambah("Owner Salah", "bukan-email");
    } catch (Throwable $e) {
        cetakError("Email tidak valid ditolak: " . $e->getMessage());
    }

    // 7c. Foreign key kategori tidak ada
    try {
        $sparepart->tambah("SP-ERR-2", 999999, "Kategori Fiktif", 5, 1, 15000);
    } catch (Throwable $e) {
        cetakError("Foreign key id_kategori tidak valid ditolak: " . $e->getMessage());
    }

    // 7d. Transaksi melebihi stok
    try {
        $faktur->tambah(
            "FKT-ERR-" . time(),
            $idOwnerUji,
            $tanggalHariIni,
            "Toko Uji Gagal",
            [['id_sparepart' => $idSparepartUji, 'jumlah' => 999]],
            0
        );
    } catch (Throwable $e) {
        cetakError("Transaksi melebihi stok ditolak: " . $e->getMessage());
    }

    // 8. Bersihkan Data Uji (Hapus sesuai urutan FK agar database tetap bersih)
    cetakJudul("8. Uji Hapus Data Uji");
    $faktur->hapus($noFakturUji);
    cetakOk("Hapus faktur uji berhasil (detail_faktur ikut terhapus CASCADE).");

    $listMutasi = $mutasi->cari("demo");
    foreach ($listMutasi as $m) {
        if ($m['id_sparepart'] === $idSparepartUji) {
            $mutasi->hapus((int) $m['id_mutasi']);
        }
    }
    cetakOk("Hapus riwayat mutasi uji berhasil.");

    $sparepart->hapus($idSparepartUji);
    $kategori->hapus($idKategoriUji);
    $owner->hapus($idOwnerUji);
    cetakOk("Hapus sparepart, kategori, dan owner uji berhasil.");

} catch (Throwable $e) {
    echo "<p style='color:red;'><strong>Fatal Error:</strong> " . htmlspecialchars($e->getMessage()) . "</p>";
}