<?php
require_once 'Database.php';

class Customer extends Database {
    
    public function __construct() {
        parent::__construct();
    }
    
    public function getAll() {
        try {
            $sql = "SELECT * FROM customer ORDER BY nama_customer ASC";
            $result = $this->query($sql);
            
            $customers = [];
            while ($row = $result->fetch_assoc()) {
                $customers[] = $row;
            }
            
            return $customers;
        } catch (Exception $e) {
            throw new Exception("Get all customers error: " . $e->getMessage());
        }
    }
    
    public function getById($id) {
        try {
            $sql = "SELECT * FROM customer WHERE id_customer = ?";
            $stmt = $this->prepare($sql);
            $stmt->bind_param("i", $id);
            $stmt->execute();
            
            $result = $stmt->get_result();
            return $result->fetch_assoc();
        } catch (Exception $e) {
            throw new Exception("Get customer by ID error: " . $e->getMessage());
        }
    }
    
    public function create($data) {
        try {
            $sql = "INSERT INTO customer (kode_customer, nama_customer, email, telepon, alamat, jenis_customer, status) 
                    VALUES (?, ?, ?, ?, ?, ?, ?)";
            $stmt = $this->prepare($sql);
            $stmt->bind_param("sssssss", 
                $data['kode_customer'], 
                $data['nama_customer'], 
                $data['email'], 
                $data['telepon'], 
                $data['alamat'], 
                $data['jenis_customer'], 
                $data['status']
            );
            
            $result = $stmt->execute();
            
            if ($result) {
                return $this->getLastInsertId();
            }
            
            return false;
        } catch (Exception $e) {
            throw new Exception("Create customer error: " . $e->getMessage());
        }
    }
    
    public function update($id, $data) {
        try {
            $sql = "UPDATE customer SET kode_customer = ?, nama_customer = ?, email = ?, 
                    telepon = ?, alamat = ?, jenis_customer = ?, status = ? WHERE id_customer = ?";
            $stmt = $this->prepare($sql);
            $stmt->bind_param("sssssssi", 
                $data['kode_customer'], 
                $data['nama_customer'], 
                $data['email'], 
                $data['telepon'], 
                $data['alamat'], 
                $data['jenis_customer'], 
                $data['status'], 
                $id
            );
            
            return $stmt->execute();
        } catch (Exception $e) {
            throw new Exception("Update customer error: " . $e->getMessage());
        }
    }
    
    public function delete($id) {
        try {
            // Check if customer has transactions
            $checkSql = "SELECT COUNT(*) as count FROM transaction WHERE id_customer = ?";
            $stmt = $this->prepare($checkSql);
            $stmt->bind_param("i", $id);
            $stmt->execute();
            $result = $stmt->get_result();
            $count = $result->fetch_assoc()['count'];
            
            if ($count > 0) {
                throw new Exception("Cannot delete customer. Customer has transaction records.");
            }
            
            $sql = "DELETE FROM customer WHERE id_customer = ?";
            $stmt = $this->prepare($sql);
            $stmt->bind_param("i", $id);
            
            return $stmt->execute();
        } catch (Exception $e) {
            throw new Exception("Delete customer error: " . $e->getMessage());
        }
    }
    
    public function checkKodeExists($kode, $excludeId = null) {
        try {
            if ($excludeId) {
                $sql = "SELECT id_customer FROM customer WHERE kode_customer = ? AND id_customer != ?";
                $stmt = $this->prepare($sql);
                $stmt->bind_param("si", $kode, $excludeId);
            } else {
                $sql = "SELECT id_customer FROM customer WHERE kode_customer = ?";
                $stmt = $this->prepare($sql);
                $stmt->bind_param("s", $kode);
            }
            
            $stmt->execute();
            $result = $stmt->get_result();
            
            return $result->num_rows > 0;
        } catch (Exception $e) {
            throw new Exception("Check customer code error: " . $e->getMessage());
        }
    }
    
    public function generateKode() {
        try {
            $sql = "SELECT kode_customer FROM customer ORDER BY kode_customer DESC LIMIT 1";
            $result = $this->query($sql);
            
            if ($result->num_rows > 0) {
                $row = $result->fetch_assoc();
                $lastKode = $row['kode_customer'];
                $number = (int)substr($lastKode, 3);
                $newNumber = $number + 1;
                return 'CST' . str_pad($newNumber, 3, '0', STR_PAD_LEFT);
            } else {
                return 'CST001';
            }
        } catch (Exception $e) {
            throw new Exception("Generate customer code error: " . $e->getMessage());
        }
    }
}
?>