<?php
require_once 'Database.php';

class Sales extends Database {
    
    public function __construct() {
        parent::__construct();
    }
    
    public function getAll() {
        try {
            $sql = "SELECT * FROM sales ORDER BY nama_sales ASC";
            $result = $this->query($sql);
            
            $sales = [];
            while ($row = $result->fetch_assoc()) {
                $sales[] = $row;
            }
            
            return $sales;
        } catch (Exception $e) {
            throw new Exception("Get all sales error: " . $e->getMessage());
        }
    }
    
    public function getById($id) {
        try {
            $sql = "SELECT * FROM sales WHERE id_sales = ?";
            $stmt = $this->prepare($sql);
            $stmt->bind_param("i", $id);
            $stmt->execute();
            
            $result = $stmt->get_result();
            return $result->fetch_assoc();
        } catch (Exception $e) {
            throw new Exception("Get sales by ID error: " . $e->getMessage());
        }
    }
    
    public function create($data) {
        try {
            $sql = "INSERT INTO sales (kode_sales, nama_sales, email, telepon, alamat, komisi, status) 
                    VALUES (?, ?, ?, ?, ?, ?, ?)";
            $stmt = $this->prepare($sql);
            $stmt->bind_param("sssssds", 
                $data['kode_sales'], 
                $data['nama_sales'], 
                $data['email'], 
                $data['telepon'], 
                $data['alamat'], 
                $data['komisi'], 
                $data['status']
            );
            
            $result = $stmt->execute();
            
            if ($result) {
                return $this->getLastInsertId();
            }
            
            return false;
        } catch (Exception $e) {
            throw new Exception("Create sales error: " . $e->getMessage());
        }
    }
    
    public function update($id, $data) {
        try {
            $sql = "UPDATE sales SET kode_sales = ?, nama_sales = ?, email = ?, 
                    telepon = ?, alamat = ?, komisi = ?, status = ? WHERE id_sales = ?";
            $stmt = $this->prepare($sql);
            $stmt->bind_param("sssssdsi", 
                $data['kode_sales'], 
                $data['nama_sales'], 
                $data['email'], 
                $data['telepon'], 
                $data['alamat'], 
                $data['komisi'], 
                $data['status'], 
                $id
            );
            
            return $stmt->execute();
        } catch (Exception $e) {
            throw new Exception("Update sales error: " . $e->getMessage());
        }
    }
    
    public function delete($id) {
        try {
            // Check if sales has transactions
            $checkSql = "SELECT COUNT(*) as count FROM transaction WHERE id_sales = ?";
            $stmt = $this->prepare($checkSql);
            $stmt->bind_param("i", $id);
            $stmt->execute();
            $result = $stmt->get_result();
            $count = $result->fetch_assoc()['count'];
            
            if ($count > 0) {
                throw new Exception("Cannot delete sales. Sales has transaction records.");
            }
            
            $sql = "DELETE FROM sales WHERE id_sales = ?";
            $stmt = $this->prepare($sql);
            $stmt->bind_param("i", $id);
            
            return $stmt->execute();
        } catch (Exception $e) {
            throw new Exception("Delete sales error: " . $e->getMessage());
        }
    }
    
    public function checkKodeExists($kode, $excludeId = null) {
        try {
            if ($excludeId) {
                $sql = "SELECT id_sales FROM sales WHERE kode_sales = ? AND id_sales != ?";
                $stmt = $this->prepare($sql);
                $stmt->bind_param("si", $kode, $excludeId);
            } else {
                $sql = "SELECT id_sales FROM sales WHERE kode_sales = ?";
                $stmt = $this->prepare($sql);
                $stmt->bind_param("s", $kode);
            }
            
            $stmt->execute();
            $result = $stmt->get_result();
            
            return $result->num_rows > 0;
        } catch (Exception $e) {
            throw new Exception("Check sales code error: " . $e->getMessage());
        }
    }
    
    public function generateKode() {
        try {
            $sql = "SELECT kode_sales FROM sales ORDER BY kode_sales DESC LIMIT 1";
            $result = $this->query($sql);
            
            if ($result->num_rows > 0) {
                $row = $result->fetch_assoc();
                $lastKode = $row['kode_sales'];
                $number = (int)substr($lastKode, 3);
                $newNumber = $number + 1;
                return 'SLS' . str_pad($newNumber, 3, '0', STR_PAD_LEFT);
            } else {
                return 'SLS001';
            }
        } catch (Exception $e) {
            throw new Exception("Generate sales code error: " . $e->getMessage());
        }
    }
}
?>