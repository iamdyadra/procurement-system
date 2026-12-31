<?php
require_once 'config/database.php';

// Check if user is logged in
if (!isset($_SESSION['logged_in']) || $_SESSION['logged_in'] !== true) {
    header('Location: views/login.php');
    exit;
}

require_once 'classes/Customer.php';
require_once 'classes/Sales.php';
require_once 'classes/Item.php';
require_once 'classes/Transaction.php';
require_once 'classes/Stok.php';

// Halaman bisa pindah (redirect) setelah memproses form, jadi output ditahan dulu.
ob_start();

if ($_SERVER['REQUEST_METHOD'] === 'POST') {
    cekCsrf();
}

// Get current page
$page = isset($_GET['page']) ? $_GET['page'] : 'dashboard';
$action = isset($_GET['action']) ? $_GET['action'] : '';

// Initialize objects
$customer = new Customer();
$sales = new Sales();
$item = new Item();
$transaction = new Transaction();
$stok = new Stok();
?>
<!DOCTYPE html>
<html lang="id">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title><?php echo SITE_NAME; ?></title>
    <link rel="stylesheet" href="assets/css/style.css">
</head>
<body>
    <script src="assets/js/script.js"></script>
    <div class="header">
        <div class="container">
            <h1><?php echo SITE_NAME; ?></h1>
            <p>Selamat datang, <?php echo htmlspecialchars($_SESSION['nama_petugas']); ?> (<?php echo ucfirst($_SESSION['level']); ?>)</p>
        </div>
    </div>
    
    <nav class="nav">
        <div class="container">
            <ul>
                <li><a href="?page=dashboard" <?php echo $page == 'dashboard' ? 'class="active"' : ''; ?>>Dashboard</a></li>
                <li><a href="?page=customer" <?php echo $page == 'customer' ? 'class="active"' : ''; ?>>Customer</a></li>
                <li><a href="?page=sales" <?php echo $page == 'sales' ? 'class="active"' : ''; ?>>Sales</a></li>
                <li><a href="?page=item" <?php echo $page == 'item' ? 'class="active"' : ''; ?>>Item</a></li>
                <li><a href="?page=stok" <?php echo $page == 'stok' ? 'class="active"' : ''; ?>>Stok</a></li>
                <li><a href="?page=transaction" <?php echo $page == 'transaction' ? 'class="active"' : ''; ?>>Transaction</a></li>
                <li><a href="?page=laporan" <?php echo $page == 'laporan' ? 'class="active"' : ''; ?>>Laporan</a></li>
                <?php if ($_SESSION['level'] == 'admin'): ?>
                <li><a href="?page=petugas" <?php echo $page == 'petugas' ? 'class="active"' : ''; ?>>Petugas</a></li>
                <?php endif; ?>
                <li><a href="logout.php" onclick="return confirm('Yakin ingin logout?')">Logout</a></li>
            </ul>
        </div>
    </nav>
    
    <div class="container">
        <?php
        // Handle different pages
        switch ($page) {
            case 'dashboard':
                include 'views/dashboard.php';
                break;
            case 'customer':
                include 'views/customer/index.php';
                break;
            case 'sales':
                include 'views/sales/index.php';
                break;
            case 'item':
                include 'views/item/index.php';
                break;
            case 'transaction':
                include 'views/transaction/index.php';
                break;
            case 'stok':
                include 'views/stok/index.php';
                break;
            case 'laporan':
                include 'views/laporan/index.php';
                break;
            case 'petugas':
                if ($_SESSION['level'] == 'admin') {
                    include 'views/petugas/index.php';
                } else {
                    echo '<div class="alert alert-danger">Access denied. Admin only.</div>';
                }
                break;
            default:
                include 'views/dashboard.php';
                break;
        }
        ?>
    </div>
    
</body>
</html>