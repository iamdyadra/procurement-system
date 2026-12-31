<?php
class Database {
    private $host;
    private $username;
    private $password;
    private $database;
    protected $connection;
    
    public function __construct() {
        $this->host = DB_HOST;
        $this->username = DB_USER;
        $this->password = DB_PASS;
        $this->database = DB_NAME;
        
        $this->connect();
    }
    
    private function connect() {
        // Samakan perilaku di semua versi PHP: kesalahan query selalu jadi exception.
        mysqli_report(MYSQLI_REPORT_ERROR | MYSQLI_REPORT_STRICT);
        
        try {
            $this->connection = new mysqli(
                $this->host, 
                $this->username, 
                $this->password, 
                $this->database
            );
            
            if ($this->connection->connect_error) {
                throw new Exception("Connection failed: " . $this->connection->connect_error);
            }
            
            $this->connection->set_charset("utf8mb4");
            $this->connection->query("SET time_zone = '+07:00'");
        } catch (Exception $e) {
            error_log($e->getMessage());
            http_response_code(500);
            die("Tidak bisa terhubung ke database. Cek pengaturan di config/database.php.");
        }
    }
    
    /**
     * Satu-satunya jalan mengubah stok. Setiap perubahan dicatat di mutasi_stok,
     * jadi jumlah semua mutasi satu barang selalu sama dengan stoknya.
     * Panggil di dalam transaksi database.
     */
    protected function ubahStok($idItem, $jumlah, $jenis, $keterangan, $noDokumen = null, $supplier = null) {
        $stmt = $this->prepare("UPDATE item SET stok = stok + ? WHERE id_item = ? AND stok + ? >= 0");
        $stmt->bind_param("iii", $jumlah, $idItem, $jumlah);
        $stmt->execute();
        if ($stmt->affected_rows !== 1) {
            throw new Exception("Stok tidak cukup untuk transaksi ini");
        }
        
        $petugas = $_SESSION['user_id'] ?? null;
        $stmt = $this->prepare("INSERT INTO mutasi_stok (id_item, jenis, jumlah, stok_akhir, keterangan, no_dokumen, supplier, id_petugas)
                                SELECT id_item, ?, ?, stok, ?, ?, ?, ? FROM item WHERE id_item = ?");
        $stmt->bind_param("sisssii", $jenis, $jumlah, $keterangan, $noDokumen, $supplier, $petugas, $idItem);
        $stmt->execute();
    }
    
    public function getConnection() {
        return $this->connection;
    }
    
    public function query($sql) {
        $result = $this->connection->query($sql);
        if (!$result) {
            throw new Exception("Query error: " . $this->connection->error);
        }
        return $result;
    }
    
    public function prepare($sql) {
        $stmt = $this->connection->prepare($sql);
        if (!$stmt) {
            throw new Exception("Prepare error: " . $this->connection->error);
        }
        return $stmt;
    }
    
    public function escape($string) {
        return $this->connection->real_escape_string($string);
    }
    
    public function getLastInsertId() {
        return $this->connection->insert_id;
    }
    
    public function getAffectedRows() {
        return $this->connection->affected_rows;
    }
    
    public function beginTransaction() {
        return $this->connection->begin_transaction();
    }
    
    public function commit() {
        return $this->connection->commit();
    }
    
    public function rollback() {
        return $this->connection->rollback();
    }
    
    public function close() {
        if ($this->connection) {
            $this->connection->close();
        }
    }
    
    public function __destruct() {
        $this->close();
    }
}
?>