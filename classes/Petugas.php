<?php
require_once 'Database.php';

class Petugas extends Database {
    
    public function __construct() {
        parent::__construct();
    }
    
    public function login($username, $password) {
        try {
            $sql = "SELECT * FROM petugas WHERE username = ? AND status = 'aktif'";
            $stmt = $this->prepare($sql);
            $stmt->bind_param("s", $username);
            $stmt->execute();
            
            $result = $stmt->get_result();
            
            $user = $result->fetch_assoc();
            
            if ($user && password_verify($password, $user['password'])) {
                unset($user['password']);
                return $user;
            }
            
            return false;
        } catch (Exception $e) {
            throw new Exception("Login error: " . $e->getMessage());
        }
    }
    
    public function getAll() {
        try {
            $sql = "SELECT * FROM petugas ORDER BY nama_petugas ASC";
            $result = $this->query($sql);
            
            $petugas = [];
            while ($row = $result->fetch_assoc()) {
                $petugas[] = $row;
            }
            
            return $petugas;
        } catch (Exception $e) {
            throw new Exception("Get all petugas error: " . $e->getMessage());
        }
    }
    
    public function getById($id) {
        try {
            $sql = "SELECT * FROM petugas WHERE id_petugas = ?";
            $stmt = $this->prepare($sql);
            $stmt->bind_param("i", $id);
            $stmt->execute();
            
            $result = $stmt->get_result();
            return $result->fetch_assoc();
        } catch (Exception $e) {
            throw new Exception("Get petugas by ID error: " . $e->getMessage());
        }
    }
    
    public function create($data) {
        try {
            $sql = "INSERT INTO petugas (nama_petugas, username, password, level, email, telepon, alamat, status) 
                    VALUES (?, ?, ?, ?, ?, ?, ?, ?)";
            $passwordHash = password_hash($data['password'], PASSWORD_DEFAULT);
            $stmt = $this->prepare($sql);
            $stmt->bind_param("ssssssss", 
                $data['nama_petugas'], 
                $data['username'], 
                $passwordHash, 
                $data['level'], 
                $data['email'], 
                $data['telepon'], 
                $data['alamat'], 
                $data['status']
            );
            
            $result = $stmt->execute();
            
            if ($result) {
                return $this->getLastInsertId();
            }
            
            return false;
        } catch (Exception $e) {
            throw new Exception("Create petugas error: " . $e->getMessage());
        }
    }
    
    public function update($id, $data) {
        try {
            if (!empty($data['password'])) {
                $sql = "UPDATE petugas SET nama_petugas = ?, username = ?, password = ?, 
                        level = ?, email = ?, telepon = ?, alamat = ?, status = ? WHERE id_petugas = ?";
                $passwordHash = password_hash($data['password'], PASSWORD_DEFAULT);
                $stmt = $this->prepare($sql);
                $stmt->bind_param("ssssssssi", 
                    $data['nama_petugas'], 
                    $data['username'], 
                    $passwordHash, 
                    $data['level'], 
                    $data['email'], 
                    $data['telepon'], 
                    $data['alamat'], 
                    $data['status'], 
                    $id
                );
            } else {
                $sql = "UPDATE petugas SET nama_petugas = ?, username = ?, 
                        level = ?, email = ?, telepon = ?, alamat = ?, status = ? WHERE id_petugas = ?";
                $stmt = $this->prepare($sql);
                $stmt->bind_param("sssssssi", 
                    $data['nama_petugas'], 
                    $data['username'], 
                    $data['level'], 
                    $data['email'], 
                    $data['telepon'], 
                    $data['alamat'], 
                    $data['status'], 
                    $id
                );
            }
            
            return $stmt->execute();
        } catch (Exception $e) {
            throw new Exception("Update petugas error: " . $e->getMessage());
        }
    }
    
    public function delete($id) {
        try {
            $sql = "DELETE FROM petugas WHERE id_petugas = ?";
            $stmt = $this->prepare($sql);
            $stmt->bind_param("i", $id);
            
            return $stmt->execute();
        } catch (Exception $e) {
            throw new Exception("Delete petugas error: " . $e->getMessage());
        }
    }
    
    public function checkUsernameExists($username, $excludeId = null) {
        try {
            if ($excludeId) {
                $sql = "SELECT id_petugas FROM petugas WHERE username = ? AND id_petugas != ?";
                $stmt = $this->prepare($sql);
                $stmt->bind_param("si", $username, $excludeId);
            } else {
                $sql = "SELECT id_petugas FROM petugas WHERE username = ?";
                $stmt = $this->prepare($sql);
                $stmt->bind_param("s", $username);
            }
            
            $stmt->execute();
            $result = $stmt->get_result();
            
            return $result->num_rows > 0;
        } catch (Exception $e) {
            throw new Exception("Check username error: " . $e->getMessage());
        }
    }
}
?>