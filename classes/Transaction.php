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
        try {
            $this->beginTransaction();
            
            // Insert transaction header
            $sql = "INSERT INTO transaction (no_transaksi, tanggal_transaksi, id_customer, id_sales, id_petugas, 
                    subtotal, diskon, pajak, total, status_transaksi, keterangan) 
                    VALUES (?, ?, ?, ?, ?, ?, ?, ?, ?, ?, ?)";
            $stmt = $this->prepare($sql);
            $stmt->bind_param("ssiiidddsss", 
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
            
            $result = $stmt->execute();
            
            if (!$result) {
                $this->rollback();
                return false;
            }
            
            $transactionId = $this->getLastInsertId();
            
            // Insert transaction details
            foreach ($details as $detail) {
                $detailSql = "INSERT INTO transaction_detail (id_transaction, id_item, qty, harga, subtotal) 
                              VALUES (?, ?, ?, ?, ?)";
                $detailStmt = $this->prepare($detailSql);
                $detailStmt->bind_param("iiidd", 
                    $transactionId, 
                    $detail['id_item'], 
                    $detail['qty'], 
                    $detail['harga'], 
                    $detail['subtotal']
                );
                
                if (!$detailStmt->execute()) {
                    $this->rollback();
                    return false;
                }
                
                // Update item stock if transaction is confirmed
                if ($data['status_transaksi'] == 'confirmed') {
                    $stockSql = "UPDATE item SET stok = stok - ? WHERE id_item = ?";
                    $stockStmt = $this->prepare($stockSql);
                    $stockStmt->bind_param("ii", $detail['qty'], $detail['id_item']);
                    
                    if (!$stockStmt->execute()) {
                        $this->rollback();
                        return false;
                    }
                }
            }
            
            $this->commit();
            return $transactionId;
        } catch (Exception $e) {
            $this->rollback();
            throw new Exception("Create transaction error: " . $e->getMessage());
        }
    }
    
    public function update($id, $data, $details) {
        try {
            $this->beginTransaction();
            
            // Get current transaction status
            $currentTransaction = $this->getById($id);
            $oldStatus = $currentTransaction['status_transaksi'];
            
            // Update transaction header
            $sql = "UPDATE transaction SET no_transaksi = ?, tanggal_transaksi = ?, id_customer = ?, 
                    id_sales = ?, id_petugas = ?, subtotal = ?, diskon = ?, pajak = ?, total = ?, 
                    status_transaksi = ?, keterangan = ? WHERE id_transaction = ?";
            $stmt = $this->prepare($sql);
            $stmt->bind_param("ssiiidddsssi", 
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
            
            if (!$stmt->execute()) {
                $this->rollback();
                return false;
            }
            
            // Get old details for stock adjustment
            $oldDetails = $this->getDetails($id);
            
            // Delete old details
            $deleteSql = "DELETE FROM transaction_detail WHERE id_transaction = ?";
            $deleteStmt = $this->prepare($deleteSql);
            $deleteStmt->bind_param("i", $id);
            
            if (!$deleteStmt->execute()) {
                $this->rollback();
                return false;
            }
            
            // Restore stock from old transaction if it was confirmed
            if ($oldStatus == 'confirmed') {
                foreach ($oldDetails as $oldDetail) {
                    $restoreStockSql = "UPDATE item SET stok = stok + ? WHERE id_item = ?";
                    $restoreStmt = $this->prepare($restoreStockSql);
                    $restoreStmt->bind_param("ii", $oldDetail['qty'], $oldDetail['id_item']);
                    
                    if (!$restoreStmt->execute()) {
                        $this->rollback();
                        return false;
                    }
                }
            }
            
            // Insert new details
            foreach ($details as $detail) {
                $detailSql = "INSERT INTO transaction_detail (id_transaction, id_item, qty, harga, subtotal) 
                              VALUES (?, ?, ?, ?, ?)";
                $detailStmt = $this->prepare($detailSql);
                $detailStmt->bind_param("iiidd", 
                    $id, 
                    $detail['id_item'], 
                    $detail['qty'], 
                    $detail['harga'], 
                    $detail['subtotal']
                );
                
                if (!$detailStmt->execute()) {
                    $this->rollback();
                    return false;
                }
                
                // Reduce stock if new transaction is confirmed
                if ($data['status_transaksi'] == 'confirmed') {
                    $stockSql = "UPDATE item SET stok = stok - ? WHERE id_item = ?";
                    $stockStmt = $this->prepare($stockSql);
                    $stockStmt->bind_param("ii", $detail['qty'], $detail['id_item']);
                    
                    if (!$stockStmt->execute()) {
                        $this->rollback();
                        return false;
                    }
                }
            }
            
            $this->commit();
            return true;
        } catch (Exception $e) {
            $this->rollback();
            throw new Exception("Update transaction error: " . $e->getMessage());
        }
    }
    
    public function delete($id) {
        try {
            $this->beginTransaction();
            
            // Get transaction details for stock restoration
            $transaction = $this->getById($id);
            $details = $this->getDetails($id);
            
            // Restore stock if transaction was confirmed
            if ($transaction['status_transaksi'] == 'confirmed') {
                foreach ($details as $detail) {
                    $stockSql = "UPDATE item SET stok = stok + ? WHERE id_item = ?";
                    $stockStmt = $this->prepare($stockSql);
                    $stockStmt->bind_param("ii", $detail['qty'], $detail['id_item']);
                    
                    if (!$stockStmt->execute()) {
                        $this->rollback();
                        return false;
                    }
                }
            }
            
            // Delete transaction details
            $deleteDetailsSql = "DELETE FROM transaction_detail WHERE id_transaction = ?";
            $deleteDetailsStmt = $this->prepare($deleteDetailsSql);
            $deleteDetailsStmt->bind_param("i", $id);
            
            if (!$deleteDetailsStmt->execute()) {
                $this->rollback();
                return false;
            }
            
            // Delete transaction
            $sql = "DELETE FROM transaction WHERE id_transaction = ?";
            $stmt = $this->prepare($sql);
            $stmt->bind_param("i", $id);
            
            $result = $stmt->execute();
            
            if ($result) {
                $this->commit();
                return true;
            } else {
                $this->rollback();
                return false;
            }
        } catch (Exception $e) {
            $this->rollback();
            throw new Exception("Delete transaction error: " . $e->getMessage());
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
        try {
            $this->beginTransaction();
            
            // Update transaction status
            $sql = "UPDATE transaction SET status_transaksi = 'confirmed' WHERE id_transaction = ?";
            $stmt = $this->prepare($sql);
            $stmt->bind_param("i", $id);
            
            if (!$stmt->execute()) {
                $this->rollback();
                return false;
            }
            
            // Update item stock
            $details = $this->getDetails($id);
            foreach ($details as $detail) {
                $stockSql = "UPDATE item SET stok = stok - ? WHERE id_item = ?";
                $stockStmt = $this->prepare($stockSql);
                $stockStmt->bind_param("ii", $detail['qty'], $detail['id_item']);
                
                if (!$stockStmt->execute()) {
                    $this->rollback();
                    return false;
                }
            }
            
            $this->commit();
            return true;
        } catch (Exception $e) {
            $this->rollback();
            throw new Exception("Confirm transaction error: " . $e->getMessage());
        }
    }
}
?>