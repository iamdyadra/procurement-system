<?php
require_once 'Database.php';

/** Barang masuk, cek fisik, riwayat, dan laporan stok. */
class Stok extends Database {
    
    public function barangMasuk($idItem, $jumlah, $supplier, $noDokumen, $keterangan) {
        if ($jumlah <= 0) {
            throw new Exception("Jumlah masuk harus lebih dari 0");
        }
        $this->beginTransaction();
        try {
            $this->stokTerkunci($idItem);
            $this->ubahStok($idItem, $jumlah, 'masuk', $keterangan ?: 'Barang masuk', $noDokumen, $supplier);
            $this->commit();
        } catch (Exception $e) {
            $this->rollback();
            throw $e;
        }
    }
    
    /** Samakan stok sistem dengan hasil hitung fisik. Mengembalikan selisihnya (fisik dikurangi sistem). */
    public function cekFisik($idItem, $stokFisik, $keterangan) {
        if ($stokFisik < 0) {
            throw new Exception("Stok fisik tidak boleh negatif");
        }
        $this->beginTransaction();
        try {
            $selisih = $stokFisik - $this->stokTerkunci($idItem);
            if ($selisih !== 0) {
                $this->ubahStok($idItem, $selisih, 'koreksi', $keterangan ?: 'Cek fisik');
            }
            $this->commit();
            return $selisih;
        } catch (Exception $e) {
            $this->rollback();
            throw $e;
        }
    }
    
    /** Baris barang dikunci sampai transaksi selesai, supaya stoknya tidak berubah di tengah hitungan. */
    private function stokTerkunci($idItem) {
        $stmt = $this->prepare("SELECT stok FROM item WHERE id_item = ? FOR UPDATE");
        $stmt->bind_param("i", $idItem);
        $stmt->execute();
        $row = $stmt->get_result()->fetch_assoc();
        if (!$row) {
            throw new Exception("Item tidak ditemukan");
        }
        return (int) $row['stok'];
    }
    
    /** Riwayat perubahan stok, terbaru di atas. idItem 0 berarti semua barang. */
    public function riwayat($idItem = 0, $batas = 100) {
        $stmt = $this->prepare("SELECT m.*, i.kode_item, i.nama_item, i.satuan, p.nama_petugas
                                FROM mutasi_stok m
                                JOIN item i ON i.id_item = m.id_item
                                LEFT JOIN petugas p ON p.id_petugas = m.id_petugas
                                WHERE ? = 0 OR m.id_item = ?
                                ORDER BY m.id_mutasi DESC LIMIT ?");
        $stmt->bind_param("iii", $idItem, $idItem, $batas);
        $stmt->execute();
        return $stmt->get_result()->fetch_all(MYSQLI_ASSOC);
    }
    
    /**
     * Ringkasan per barang dalam satu periode: awal + masuk - keluar + koreksi = akhir.
     * Transaksi yang dihapus mengurangi angka keluar.
     */
    public function laporan($dari, $sampai) {
        $stmt = $this->prepare("SELECT i.kode_item, i.nama_item, i.satuan,
                COALESCE(SUM(CASE WHEN m.created_at < ? OR m.jenis = 'awal' THEN m.jumlah END), 0) AS awal,
                COALESCE(SUM(CASE WHEN m.created_at >= ? AND m.jenis = 'masuk' THEN m.jumlah END), 0) AS masuk,
                COALESCE(-SUM(CASE WHEN m.created_at >= ? AND m.jenis IN ('keluar', 'batal') THEN m.jumlah END), 0) AS keluar,
                COALESCE(SUM(CASE WHEN m.created_at >= ? AND m.jenis = 'koreksi' THEN m.jumlah END), 0) AS koreksi,
                COALESCE(SUM(m.jumlah), 0) AS akhir
            FROM item i
            LEFT JOIN mutasi_stok m ON m.id_item = i.id_item AND m.created_at < DATE_ADD(?, INTERVAL 1 DAY)
            GROUP BY i.id_item, i.kode_item, i.nama_item, i.satuan
            ORDER BY i.nama_item");
        $stmt->bind_param("sssss", $dari, $dari, $dari, $dari, $sampai);
        $stmt->execute();
        return $stmt->get_result()->fetch_all(MYSQLI_ASSOC);
    }
}
