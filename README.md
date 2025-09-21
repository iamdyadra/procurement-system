# Sistem Pengadaan Barang dan Perlengkapan Rumah Tangga - Koperasi Pegawai

## Deskripsi Sistem

Aplikasi web-based untuk mengelola pengadaan barang dan perlengkapan rumah tangga pada koperasi pegawai. Sistem ini dibuat menggunakan **PHP Native** dengan **OOP (Object-Oriented Programming)** dan **MySQL** sebagai database.

## Fitur Sistem

### 🔐 Autentikasi
- Login system dengan level user (Admin/Operator)
- Session management

### 📊 Dashboard
- Statistik umum sistem
- Monitoring stok menipis
- Transaksi terbaru
- Quick actions

### 👥 Manajemen Data Master
1. **Customer Management**
   - CRUD Customer (Perorangan/Instansi)
   - Generate kode otomatis
   - Status aktif/nonaktif

2. **Sales Management**
   - CRUD Sales dengan sistem komisi
   - Generate kode otomatis
   - Tracking performa sales

3. **Item Management**
   - CRUD Item/Barang
   - Manajemen stok dan harga
   - Kategori dan satuan
   - Alert stok minimum

4. **Petugas Management** (Admin Only)
   - CRUD User petugas
   - Level akses (Admin/Operator)
   - Profile management

### 💰 Transaksi
- **Transaction Management**
  - Buat transaksi baru
  - Multi-item per transaksi
  - Perhitungan otomatis (subtotal, diskon, pajak, total)
  - Status transaksi (Draft/Confirmed/Cancelled)
  - Update stok otomatis saat konfirmasi
  - Print transaksi
  - View detail transaksi

## Teknologi yang Digunakan

- **Backend**: PHP 7.4+ (Native dengan OOP)
- **Database**: MySQL 5.7+
- **Frontend**: HTML5, CSS3, JavaScript (Vanilla)
- **Web Server**: Apache/Nginx
- **Architecture**: MVC Pattern

## Struktur Database

```sql
- petugas (users/login)
- customer (data pelanggan)
- sales (data sales)
- item (data barang)
- transaction (header transaksi)
- transaction_detail (detail item transaksi)
```

## Langkah Instalasi

### 1. Persiapan Environment
```bash
# Pastikan sudah terinstall:
- PHP 7.4 atau lebih tinggi
- MySQL 5.7 atau lebih tinggi
- Apache/Nginx Web Server
- Web browser modern
```

### 2. Download/Clone Project
```bash
# Clone atau download project ke direktori web server
# Contoh: xampp/htdocs/ atau /var/www/html/
```

### 3. Setup Database
```bash
# 1. Buat database baru
CREATE DATABASE koperasi_pengadaan;

# 2. Import file sql/database.sql
mysql -u username -p koperasi_pengadaan < sql/database.sql

# 3. Atau copy-paste isi file database.sql ke phpMyAdmin
```

### 4. Konfigurasi Database
Edit file `config/database.php`:
```php
define('DB_HOST', 'localhost');     // Host database
define('DB_USER', 'root');          // Username database  
define('DB_PASS', '');              // Password database
define('DB_NAME', 'koperasi_pengadaan'); // Nama database
define('BASE_URL', 'http://localhost/procurement-system/'); // URL aplikasi
```

### 5. Setup Permissions (Linux/Mac)
```bash
# Berikan permission yang tepat
chmod -R 755 procurement-system/
chown -R www-data:www-data procurement-system/
```

### 6. Akses Aplikasi
```
URL: http://localhost/procurement-system/
Default Login:
- Username: admin
- Password: admin123
```

## Struktur Project

```
procurement-system/
├── config/
│   └── database.php          # Konfigurasi database
├── classes/                  # Model classes (OOP)
│   ├── Database.php         # Database connection class
│   ├── Customer.php         # Customer model
│   ├── Sales.php           # Sales model  
│   ├── Item.php            # Item model
│   ├── Transaction.php     # Transaction model
│   └── Petugas.php         # User/Petugas model
├── assets/
│   ├── css/
│   │   └── style.css       # Main stylesheet
│   └── js/
│       └── script.js       # JavaScript functions
├── views/                   # View files
│   ├── login.php           # Login form
│   ├── dashboard.php       # Dashboard
│   ├── customer/
│   │   └── index.php       # Customer management
│   ├── sales/
│   │   └── index.php       # Sales management
│   ├── item/
│   │   └── index.php       # Item management
│   ├── transaction/
│   │   └── index.php       # Transaction management
│   └── petugas/
│       └── index.php       # User management
├── sql/
│   └── database.sql        # Database schema + sample data
├── index.php               # Main application file
├── logout.php              # Logout script
└── README.md              # This file
```

## Fitur Keamanan

1. **SQL Injection Prevention**
   - Menggunakan prepared statements
   - Parameter binding untuk semua query

2. **XSS Protection**
   - HTML escaping dengan `htmlspecialchars()`
   - Input validation dan sanitization

3. **Session Security**
   - Secure session configuration
   - Session timeout handling
   - CSRF protection

4. **Access Control**
   - Role-based access (Admin/Operator)
   - Authentication checks pada setiap halaman

## Testing & Debugging

### 1. Test Data
Database sudah dilengkapi dengan sample data untuk testing:
- 1 Admin user (admin/admin123)
- 2 Sample customers
- 2 Sample sales
- 4 Sample items
- Ready untuk testing transaksi

### 2. Error Handling
- Try-catch blocks untuk database operations
- User-friendly error messages
- Logging untuk debugging

### 3. Browser Testing
- Tested on Chrome, Firefox, Safari
- Responsive design untuk mobile
- Cross-browser compatibility

## Dokumentasi API Functions

### Database Class
```php
- connect()              // Koneksi database
- query($sql)           // Execute query
- prepare($sql)         // Prepared statement
- escape($string)       // Escape string
- beginTransaction()    // Start transaction
- commit()              // Commit transaction
- rollback()           // Rollback transaction
```

### Model Classes
Setiap model class memiliki fungsi standar:
```php
- getAll()              // Get all records
- getById($id)          // Get by ID
- create($data)         // Insert new record
- update($id, $data)    // Update record
- delete($id)           // Delete record
- checkExists()         // Check duplicate
- generateKode()        // Generate code
```

## Troubleshooting

### 1. Error Koneksi Database
```
Error: Connection failed
Solution: 
- Cek konfigurasi di config/database.php
- Pastikan MySQL service running
- Cek username/password database
```

### 2. Error Permission Denied
```
Error: Permission denied
Solution:
- Cek permission folder (755)
- Cek ownership (www-data)
```

### 3. Error Session
```
Error: Headers already sent
Solution:
- Pastikan tidak ada output sebelum session_start()
- Cek BOM di file PHP
```

### 4. Error JavaScript
```
Error: Function not defined
Solution:
- Pastikan script.js ter-load dengan benar
- Cek console browser untuk error JavaScript
- Pastikan tidak ada typo di function names
```

### 5. Error Database Query
```
Error: Query error
Solution:
- Enable error reporting: error_reporting(E_ALL)
- Cek syntax SQL di query
- Pastikan table dan field exist
```

## Performance Optimization

### 1. Database Optimization
```sql
-- Index yang disarankan
ALTER TABLE customer ADD INDEX idx_kode_customer (kode_customer);
ALTER TABLE sales ADD INDEX idx_kode_sales (kode_sales);
ALTER TABLE item ADD INDEX idx_kode_item (kode_item);
ALTER TABLE transaction ADD INDEX idx_no_transaksi (no_transaksi);
ALTER TABLE transaction ADD INDEX idx_tanggal (tanggal_transaksi);
```

### 2. PHP Optimization
- Enable OPCache untuk production
- Optimize query dengan limit dan pagination
- Use prepared statements untuk query berulang

### 3. Frontend Optimization
- Minify CSS/JavaScript untuk production
- Optimize images
- Enable browser caching

## Deployment ke Production

### 1. Server Requirements
```
- PHP 7.4+
- MySQL 5.7+
- Apache/Nginx
- SSL Certificate (recommended)
- Backup system
```

### 2. Security Hardening
```php
// Disable error display di production
ini_set('display_errors', 0);
error_reporting(0);

// Enable HTTPS
ini_set('session.cookie_secure', 1);

// Set proper file permissions
find . -type f -exec chmod 644 {} \;
find . -type d -exec chmod 755 {} \;
```

### 3. Backup Strategy
```bash
# Database backup script
mysqldump -u username -p koperasi_pengadaan > backup_$(date +%Y%m%d).sql

# File backup
tar -czf backup_files_$(date +%Y%m%d).tar.gz /path/to/procurement-system/
```

## Customization Guide

### 1. Menambah Field Baru
```php
// 1. Alter table database
ALTER TABLE customer ADD COLUMN npwp VARCHAR(20);

// 2. Update model class (Customer.php)
public function create($data) {
    $sql = "INSERT INTO customer (..., npwp) VALUES (..., ?)";
    // Update bind_param
}

// 3. Update view form
<input type="text" name="npwp" class="form-control">
```

### 2. Menambah Validasi
```php
// Tambahkan di model class
if (!preg_match('/^[0-9]{15,16}$/', $data['npwp'])) {
    $errors[] = 'Format NPWP tidak valid';
}
```

### 3. Menambah Menu Baru
```php
// 1. Tambahkan di navigation (index.php)
<li><a href="?page=report">Report</a></li>

// 2. Tambahkan case di switch
case 'report':
    include 'views/report/index.php';
    break;

// 3. Buat view file baru
// views/report/index.php
```

## Testing Checklist

### ✅ Functional Testing
- [ ] Login/logout berfungsi
- [ ] CRUD operations semua module
- [ ] Validasi form bekerja
- [ ] Generate code otomatis
- [ ] Perhitungan transaksi akurat
- [ ] Stock update otomatis
- [ ] Print function
- [ ] Search/filter function

### ✅ Security Testing
- [ ] SQL injection protection
- [ ] XSS protection  
- [ ] Authentication bypass
- [ ] Session management
- [ ] File upload security
- [ ] Access control testing

### ✅ Performance Testing
- [ ] Load time < 3 detik
- [ ] Database query optimization
- [ ] Memory usage acceptable
- [ ] Concurrent user testing

### ✅ Browser Compatibility
- [ ] Chrome (latest)
- [ ] Firefox (latest)
- [ ] Safari (latest)
- [ ] Edge (latest)
- [ ] Mobile responsive

## Maintenance

### 1. Regular Backup
```bash
# Setup cron job untuk backup harian
0 2 * * * /path/to/backup_script.sh
```

### 2. Log Monitoring
```php
// Tambahkan logging untuk monitoring
error_log("Transaction created: " . $transactionId, 3, "logs/app.log");
```

### 3. Database Maintenance
```sql
-- Cleanup old sessions
DELETE FROM sessions WHERE expires < NOW();

-- Optimize tables
OPTIMIZE TABLE customer, sales, item, transaction, transaction_detail;
```

## Support & Contact

Untuk bantuan dan support:
- 📧 Email: developer@example.com
- 📱 WhatsApp: +62xxx-xxxx-xxxx
- 🌐 Documentation: [Link to docs]

## Changelog

### v1.0.0 (2024-12-XX)
- ✨ Initial release
- ✅ Complete CRUD operations
- ✅ Transaction management
- ✅ User authentication
- ✅ Dashboard analytics
- ✅ Print functionality
- ✅ Responsive design

### Future Updates
- 📊 Advanced reporting
- 📱 Mobile app
- 🔄 API endpoints
- 📈 Advanced analytics
- 🔔 Notification system

---

**© 2024 Sistem Pengadaan Koperasi - Developed for Educational Purpose**