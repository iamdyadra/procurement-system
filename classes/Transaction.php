<?php
require_once 'Database.php';

class Transaction extends Database {
    
    public function __construct() {
        parent::__construct();
    }
    
    public function getAll() {
        try {
            $sql = "SELECT t.*, c.nama_customer, s.nama_sales, p.nama_petugas 
                    FROM transaction t
                    LEFT JOIN customer c ON t.id_customer = c.id_customer
                    LEFT JOIN sales s ON t.id_sales = s.id_sales
                    LEFT JOIN petugas p ON t.id_petugas = p.id_petugas
                    ORDER BY t.tanggal_transaksi DESC, t.no_transaksi DESC";
            $result = $this->query($sql);
            
            $transactions = [];
            while ($row = $result->fetch_assoc()) {
                $transactions[] = $row;
            }
            
            return $transactions;
        } catch (Exception $e) {
            throw new Exception("Get all transactions error: " . $e->getMessage());
        }
    }
    
    public function getById($id) {
        try {
            $sql = "SELECT t.*, c.nama_customer, s.nama_sales, p.nama_petugas 
                    FROM transaction t
                    LEFT JOIN customer c ON t.id_customer = c.id_customer
                    LEFT JOIN sales s ON t.id_sales = s.id_sales
                    LEFT JOIN petugas p ON t.id_petugas = p.id_petugas
                    WHERE t.id_transaction = ?";
            $stmt = $this->prepare($sql);
            $stmt->bind_param("i", $id);
            $stmt->execute();
            
            $result = $stmt->get_result();
            return $result->fetch_assoc();
        } catch (Exception $e) {
            throw new Exception("Get transaction by ID error: " . $e->getMessage());
        }
    }
    
    public function getDetails($transactionId) {
        try {
            $sql = "SELECT td.*, i.kode_item, i.nama_item, i.satuan
                    FROM transaction_detail td
                    LEFT JOIN item i ON td.id_item = i.id_item
                    WHERE td.id_transaction = ?
                    ORDER BY td.id_detail ASC";
            $stmt = $this->prepare($sql);
            $stmt->bind_param("i", $transactionId);
            $stmt->execute();
            
            $result = $stmt->get_result();
            $details = [];
            while ($row = $result->fetch_assoc()) {
                $details[] = $row;
            }
            
            return $details;
        } catch (Exception $e) {
            throw new Exception("Get transaction details error: " . $e->getMessage());
        }
    }
    
    public function create($data, $details) {
        $this->beginTransaction();
        try {
            $details = $this->hitungDetail($details);
            $data = $this->hitungTotal($data, $details);
            
            $sql = "INSERT INTO transaction (no_transaksi, tanggal_transaksi, id_customer, id_sales, id_petugas, 
                    subtotal, diskon, pajak, total, status_transaksi, keterangan) 
                    VALUES (?, ?, ?, ?, ?, ?, ?, ?, ?, ?, ?)";
            $stmt = $this->prepare($sql);
            $stmt->bind_param("ssiiiddddss", 
                $data['no_transaksi'], 
                $data['tanggal_transaksi'], 
                $data['id_customer'], 
                $data['id_sales'], 
                $data['id_petugas'], 
                $data['subtotal'], 
                $data['diskon'], 
                $data['pajak'], 
                $data['total'], 
                $data['status_transaksi'], 
                $data['keterangan']
            );
            $stmt->execute();
            $transactionId = $this->getLastInsertId();
            
            $this->simpanDetail($transactionId, $details);
            if ($data['status_transaksi'] == 'confirmed') {
                $this->kurangiStok($details);
            }
            
            $this->commit();
            return $transactionId;
        } catch (Exception $e) {
            $this->rollback();
            throw $e;
        }
    }
    
    /** Hanya transaksi draft yang boleh diubah, karena stoknya belum berkurang. */
    public function update($id, $data, $details) {
        $this->beginTransaction();
        try {
            $this->pastikanDraft($id);
            
            // Barang yang sudah ada di transaksi memakai harga saat transaksi dibuat.
            $hargaLama = array_column($this->getDetails($id), 'harga', 'id_item');
            $details = $this->hitungDetail($details, $hargaLama);
            $data = $this->hitungTotal($data, $details);
            
            $sql = "UPDATE transaction SET no_transaksi = ?, tanggal_transaksi = ?, id_customer = ?, 
                    id_sales = ?, id_petugas = ?, subtotal = ?, diskon = ?, pajak = ?, total = ?, 
                    status_transaksi = ?, keterangan = ? WHERE id_transaction = ?";
            $stmt = $this->prepare($sql);
            $stmt->bind_param("ssiiiddddssi", 
                $data['no_transaksi'], 
                $data['tanggal_transaksi'], 
                $data['id_customer'], 
                $data['id_sales'], 
                $data['id_petugas'], 
                $data['subtotal'], 
                $data['diskon'], 
                $data['pajak'], 
                $data['total'], 
                $data['status_transaksi'], 
                $data['keterangan'], 
                $id
            );
            $stmt->execute();
            
            $hapus = $this->prepare("DELETE FROM transaction_detail WHERE id_transaction = ?");
            $hapus->bind_param("i", $id);
            $hapus->execute();
            
            $this->simpanDetail($id, $details);
            if ($data['status_transaksi'] == 'confirmed') {
                $this->kurangiStok($details);
            }
            
            $this->commit();
            return true;
        } catch (Exception $e) {
            $this->rollback();
            throw $e;
        }
    }
    
    /** Hapus transaksi. Stok dikembalikan kalau transaksinya sudah dikonfirmasi. */
    public function delete($id) {
        $this->beginTransaction();
        try {
            if ($this->kunciStatus($id) == 'confirmed') {
                $this->kembalikanStok($this->getDetails($id));
            }
            
            // Detailnya ikut terhapus lewat ON DELETE CASCADE.
            $stmt = $this->prepare("DELETE FROM transaction WHERE id_transaction = ?");
            $stmt->bind_param("i", $id);
            $stmt->execute();
            
            $this->commit();
            return true;
        } catch (Exception $e) {
            $this->rollback();
            throw $e;
        }
    }
    
    public function generateNoTransaksi() {
        try {
            $today = date('Ymd');
            $prefix = 'TRX' . $today;
            
            $sql = "SELECT no_transaksi FROM transaction WHERE no_transaksi LIKE ? ORDER BY no_transaksi DESC LIMIT 1";
            $stmt = $this->prepare($sql);
            $likePattern = $prefix . '%';
            $stmt->bind_param("s", $likePattern);
            $stmt->execute();
            $result = $stmt->get_result();
            
            if ($result->num_rows > 0) {
                $row = $result->fetch_assoc();
                $lastNo = $row['no_transaksi'];
                $number = (int)substr($lastNo, -3);
                $newNumber = $number + 1;
                return $prefix . str_pad($newNumber, 3, '0', STR_PAD_LEFT);
            } else {
                return $prefix . '001';
            }
        } catch (Exception $e) {
            throw new Exception("Generate transaction number error: " . $e->getMessage());
        }
    }
    
    public function confirmTransaction($id) {
        $this->beginTransaction();
        try {
            $this->pastikanDraft($id);
            $this->kurangiStok($this->getDetails($id));
            
            $stmt = $this->prepare("UPDATE transaction SET status_transaksi = 'confirmed' WHERE id_transaction = ?");
            $stmt->bind_param("i", $id);
            $stmt->execute();
            
            $this->commit();
            return true;
        } catch (Exception $e) {
            $this->rollback();
            throw $e;
        }
    }
    
    /** Kunci baris transaksi supaya dua permintaan bersamaan tidak memotong stok dua kali. */
    private function kunciStatus($id) {
        $stmt = $this->prepare("SELECT status_transaksi FROM transaction WHERE id_transaction = ? FOR UPDATE");
        $stmt->bind_param("i", $id);
        $stmt->execute();
        $row = $stmt->get_result()->fetch_assoc();
        
        if (!$row) {
            throw new Exception("Transaksi tidak ditemukan");
        }
        return $row['status_transaksi'];
    }
    
    private function pastikanDraft($id) {
        if ($this->kunciStatus($id) != 'draft') {
            throw new Exception("Hanya transaksi draft yang bisa diubah atau dikonfirmasi");
        }
    }
    
    /** Harga dan subtotal dihitung dari database, bukan dari angka yang dikirim browser. */
    private function hitungDetail($details, $hargaLama = []) {
        $stmt = $this->prepare("SELECT harga FROM item WHERE id_item = ?");
        $hasil = [];
        foreach ($details as $detail) {
            $id = (int) $detail['id_item'];
            $qty = (int) $detail['qty'];
            if ($qty <= 0) {
                throw new Exception("Qty harus lebih dari 0");
            }
            
            $stmt->bind_param("i", $id);
            $stmt->execute();
            $item = $stmt->get_result()->fetch_assoc();
            if (!$item) {
                throw new Exception("Item tidak ditemukan");
            }
            
            $harga = (float) ($hargaLama[$id] ?? $item['harga']);
            $hasil[] = ['id_item' => $id, 'qty' => $qty, 'harga' => $harga, 'subtotal' => $qty * $harga];
        }
        return $hasil;
    }
    
    private function hitungTotal($data, $details) {
        $data['subtotal'] = array_sum(array_column($details, 'subtotal'));
        if ($data['diskon'] < 0 || $data['pajak'] < 0) {
            throw new Exception("Diskon dan pajak tidak boleh negatif");
        }
        if ($data['diskon'] > $data['subtotal']) {
            throw new Exception("Diskon tidak boleh melebihi subtotal");
        }
        $data['total'] = $data['subtotal'] - $data['diskon'] + $data['pajak'];
        return $data;
    }
    
    private function simpanDetail($transactionId, $details) {
        $stmt = $this->prepare("INSERT INTO transaction_detail (id_transaction, id_item, qty, harga, subtotal) 
                                VALUES (?, ?, ?, ?, ?)");
        foreach ($details as $detail) {
            $stmt->bind_param("iiidd", 
                $transactionId, 
                $detail['id_item'], 
                $detail['qty'], 
                $detail['harga'], 
                $detail['subtotal']
            );
            $stmt->execute();
        }
    }
    
    /** Stok hanya berkurang kalau cukup, jadi tidak pernah minus. */
    private function kurangiStok($details) {
        $stmt = $this->prepare("UPDATE item SET stok = stok - ? WHERE id_item = ? AND stok >= ?");
        foreach ($details as $detail) {
            $stmt->bind_param("iii", $detail['qty'], $detail['id_item'], $detail['qty']);
            $stmt->execute();
            if ($stmt->affected_rows !== 1) {
                throw new Exception("Stok tidak cukup untuk transaksi ini");
            }
        }
    }
    
    private function kembalikanStok($details) {
        $stmt = $this->prepare("UPDATE item SET stok = stok + ? WHERE id_item = ?");
        foreach ($details as $detail) {
            $stmt->bind_param("ii", $detail['qty'], $detail['id_item']);
            $stmt->execute();
        }
    }
}
