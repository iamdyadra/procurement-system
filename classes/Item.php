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
    
    public function create($data) {
        try {
            $sql = "INSERT INTO item (kode_item, nama_item, kategori, satuan, harga, stok, stok_minimum, deskripsi, status) 
                    VALUES (?, ?, ?, ?, ?, ?, ?, ?, ?)";
            $stmt = $this->prepare($sql);
            $stmt->bind_param("ssssdiiis", 
                $data['kode_item'], 
                $data['nama_item'], 
                $data['kategori'], 
                $data['satuan'], 
                $data['harga'], 
                $data['stok'], 
                $data['stok_minimum'], 
                $data['deskripsi'], 
                $data['status']
            );
            
            $result = $stmt->execute();
            
            if ($result) {
                return $this->getLastInsertId();
            }
            
            return false;
        } catch (Exception $e) {
            throw new Exception("Create item error: " . $e->getMessage());
        }
    }
    
    public function update($id, $data) {
        try {
            $sql = "UPDATE item SET kode_item = ?, nama_item = ?, kategori = ?, satuan = ?, 
                    harga = ?, stok = ?, stok_minimum = ?, deskripsi = ?, status = ? WHERE id_item = ?";
            $stmt = $this->prepare($sql);
            $stmt->bind_param("ssssdiiisi", 
                $data['kode_item'], 
                $data['nama_item'], 
                $data['kategori'], 
                $data['satuan'], 
                $data['harga'], 
                $data['stok'], 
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
        try {
            // Check if item has transaction details
            $checkSql = "SELECT COUNT(*) as count FROM transaction_detail WHERE id_item = ?";
            $stmt = $this->prepare($checkSql);
            $stmt->bind_param("i", $id);
            $stmt->execute();
            $result = $stmt->get_result();
            $count = $result->fetch_assoc()['count'];
            
            if ($count > 0) {
                throw new Exception("Cannot delete item. Item has transaction records.");
            }
            
            $sql = "DELETE FROM item WHERE id_item = ?";
            $stmt = $this->prepare($sql);
            $stmt->bind_param("i", $id);
            
            return $stmt->execute();
        } catch (Exception $e) {
            throw new Exception("Delete item error: " . $e->getMessage());
        }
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
    
    public function updateStok($id, $qty, $operation = 'reduce') {
        try {
            $item = $this->getById($id);
            if (!$item) {
                throw new Exception("Item not found");
            }
            
            $newStok = ($operation == 'reduce') ? $item['stok'] - $qty : $item['stok'] + $qty;
            
            if ($newStok < 0) {
                throw new Exception("Insufficient stock");
            }
            
            $sql = "UPDATE item SET stok = ? WHERE id_item = ?";
            $stmt = $this->prepare($sql);
            $stmt->bind_param("ii", $newStok, $id);
            
            return $stmt->execute();
        } catch (Exception $e) {
            throw new Exception("Update stock error: " . $e->getMessage());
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