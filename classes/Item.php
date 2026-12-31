<?php
require_once 'Database.php';

class Item extends Database {
    
    public function __construct() {
        parent::__construct();
    }
    
    public function getAll() {
        try {
            $sql = "SELECT * FROM item ORDER BY nama_item ASC";
            $result = $this->query($sql);
            
            $items = [];
            while ($row = $result->fetch_assoc()) {
                $items[] = $row;
            }
            
            return $items;
        } catch (Exception $e) {
            throw new Exception("Get all items error: " . $e->getMessage());
        }
    }
    
    public function getById($id) {
        try {
            $sql = "SELECT * FROM item WHERE id_item = ?";
            $stmt = $this->prepare($sql);
            $stmt->bind_param("i", $id);
            $stmt->execute();
            
            $result = $stmt->get_result();
            return $result->fetch_assoc();
        } catch (Exception $e) {
            throw new Exception("Get item by ID error: " . $e->getMessage());
        }
    }
    
    /** Stok awal dicatat sebagai mutasi, sama seperti perubahan stok lainnya. */
    public function create($data) {
        $this->beginTransaction();
        try {
            $sql = "INSERT INTO item (kode_item, nama_item, kategori, satuan, harga, stok_minimum, deskripsi, status) 
                    VALUES (?, ?, ?, ?, ?, ?, ?, ?)";
            $stmt = $this->prepare($sql);
            $stmt->bind_param("ssssdiss", 
                $data['kode_item'], 
                $data['nama_item'], 
                $data['kategori'], 
                $data['satuan'], 
                $data['harga'], 
                $data['stok_minimum'], 
                $data['deskripsi'], 
                $data['status']
            );
            $stmt->execute();
            $id = $this->getLastInsertId();
            
            if ($data['stok'] > 0) {
                $this->ubahStok($id, $data['stok'], 'awal', 'Stok awal');
            }
            
            $this->commit();
            return $id;
        } catch (Exception $e) {
            $this->rollback();
            throw $e;
        }
    }
    
    /** Stok tidak diubah di sini. Pakai barang masuk atau cek fisik supaya ada catatannya. */
    public function update($id, $data) {
        try {
            $sql = "UPDATE item SET kode_item = ?, nama_item = ?, kategori = ?, satuan = ?, 
                    harga = ?, stok_minimum = ?, deskripsi = ?, status = ? WHERE id_item = ?";
            $stmt = $this->prepare($sql);
            $stmt->bind_param("ssssdissi", 
                $data['kode_item'], 
                $data['nama_item'], 
                $data['kategori'], 
                $data['satuan'], 
                $data['harga'], 
                $data['stok_minimum'], 
                $data['deskripsi'], 
                $data['status'], 
                $id
            );
            
            return $stmt->execute();
        } catch (Exception $e) {
            throw new Exception("Update item error: " . $e->getMessage());
        }
    }
    
    public function delete($id) {
        $stmt = $this->prepare("SELECT (SELECT COUNT(*) FROM transaction_detail WHERE id_item = ?)
                                     + (SELECT COUNT(*) FROM mutasi_stok WHERE id_item = ? AND jenis <> 'awal') AS jumlah");
        $stmt->bind_param("ii", $id, $id);
        $stmt->execute();
        if ($stmt->get_result()->fetch_assoc()['jumlah'] > 0) {
            throw new Exception("Item sudah punya riwayat, jadi tidak bisa dihapus. Ubah statusnya menjadi non-aktif.");
        }
        
        $stmt = $this->prepare("DELETE FROM item WHERE id_item = ?");
        $stmt->bind_param("i", $id);
        return $stmt->execute();
    }
    
    public function checkKodeExists($kode, $excludeId = null) {
        try {
            if ($excludeId) {
                $sql = "SELECT id_item FROM item WHERE kode_item = ? AND id_item != ?";
                $stmt = $this->prepare($sql);
                $stmt->bind_param("si", $kode, $excludeId);
            } else {
                $sql = "SELECT id_item FROM item WHERE kode_item = ?";
                $stmt = $this->prepare($sql);
                $stmt->bind_param("s", $kode);
            }
            
            $stmt->execute();
            $result = $stmt->get_result();
            
            return $result->num_rows > 0;
        } catch (Exception $e) {
            throw new Exception("Check item code error: " . $e->getMessage());
        }
    }
    
    public function generateKode() {
        try {
            $sql = "SELECT kode_item FROM item ORDER BY kode_item DESC LIMIT 1";
            $result = $this->query($sql);
            
            if ($result->num_rows > 0) {
                $row = $result->fetch_assoc();
                $lastKode = $row['kode_item'];
                $number = (int)substr($lastKode, 3);
                $newNumber = $number + 1;
                return 'ITM' . str_pad($newNumber, 3, '0', STR_PAD_LEFT);
            } else {
                return 'ITM001';
            }
        } catch (Exception $e) {
            throw new Exception("Generate item code error: " . $e->getMessage());
        }
    }
    
    public function getLowStockItems() {
        try {
            $sql = "SELECT * FROM item WHERE stok <= stok_minimum AND status = 'aktif' ORDER BY nama_item ASC";
            $result = $this->query($sql);
            
            $items = [];
            while ($row = $result->fetch_assoc()) {
                $items[] = $row;
            }
            
            return $items;
        } catch (Exception $e) {
            throw new Exception("Get low stock items error: " . $e->getMessage());
        }
    }
}
?>