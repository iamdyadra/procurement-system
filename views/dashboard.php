<?php
try {
    // Get statistics
    $totalCustomers = count($customer->getAll());
    $totalSales = count($sales->getAll());
    $totalItems = count($item->getAll());
    $totalTransactions = count($transaction->getAll());
    
    // Get low stock items
    $lowStockItems = $item->getLowStockItems();
    
    // Get recent transactions (last 5)
    $recentTransactions = array_slice($transaction->getAll(), 0, 5);
    
} catch (Exception $e) {
    echo '<div class="alert alert-danger">Error loading dashboard data: ' . $e->getMessage() . '</div>';
    return;
}
?>

<h2>Dashboard</h2>

<!-- Statistics Cards -->
<div style="display: grid; grid-template-columns: repeat(auto-fit, minmax(250px, 1fr)); gap: 1rem; margin-bottom: 2rem;">
    <div class="card" style="background: linear-gradient(135deg, #667eea 0%, #764ba2 100%); color: white;">
        <div class="card-body">
            <h3 style="margin: 0; color: white;"><?php echo $totalCustomers; ?></h3>
            <p style="margin: 0.5rem 0 0 0; opacity: 0.9;">Total Customer</p>
        </div>
    </div>
    
    <div class="card" style="background: linear-gradient(135deg, #4facfe 0%, #00f2fe 100%); color: white;">
        <div class="card-body">
            <h3 style="margin: 0; color: white;"><?php echo $totalSales; ?></h3>
            <p style="margin: 0.5rem 0 0 0; opacity: 0.9;">Total Sales</p>
        </div>
    </div>
    
    <div class="card" style="background: linear-gradient(135deg, #fa709a 0%, #fee140 100%); color: white;">
        <div class="card-body">
            <h3 style="margin: 0; color: white;"><?php echo $totalItems; ?></h3>
            <p style="margin: 0.5rem 0 0 0; opacity: 0.9;">Total Items</p>
        </div>
    </div>
    
    <div class="card" style="background: linear-gradient(135deg, #ff6b6b 0%, #ee5a52 100%); color: white;">
        <div class="card-body">
            <h3 style="margin: 0; color: white;"><?php echo $totalTransactions; ?></h3>
            <p style="margin: 0.5rem 0 0 0; opacity: 0.9;">Total Transactions</p>
        </div>
    </div>
</div>

<div style="display: grid; grid-template-columns: 1fr 1fr; gap: 2rem;">
    <!-- Low Stock Items -->
    <div class="card">
        <div class="card-header">
            <h3>Stok Menipis</h3>
        </div>
        <div class="card-body">
            <?php if (empty($lowStockItems)): ?>
                <p class="text-muted">Tidak ada item dengan stok menipis.</p>
            <?php else: ?>
                <div class="table-container">
                    <table class="table">
                        <thead>
                            <tr>
                                <th>Kode</th>
                                <th>Nama Item</th>
                                <th>Stok</th>
                                <th>Min. Stok</th>
                            </tr>
                        </thead>
                        <tbody>
                            <?php foreach ($lowStockItems as $lowItem): ?>
                                <tr>
                                    <td><?php echo htmlspecialchars($lowItem['kode_item']); ?></td>
                                    <td><?php echo htmlspecialchars($lowItem['nama_item']); ?></td>
                                    <td>
                                        <span class="badge badge-danger"><?php echo $lowItem['stok']; ?></span>
                                    </td>
                                    <td><?php echo $lowItem['stok_minimum']; ?></td>
                                </tr>
                            <?php endforeach; ?>
                        </tbody>
                    </table>
                </div>
            <?php endif; ?>
        </div>
    </div>
    
    <!-- Recent Transactions -->
    <div class="card">
        <div class="card-header">
            <h3>Transaksi Terbaru</h3>
        </div>
        <div class="card-body">
            <?php if (empty($recentTransactions)): ?>
                <p class="text-muted">Belum ada transaksi.</p>
            <?php else: ?>
                <div class="table-container">
                    <table class="table">
                        <thead>
                            <tr>
                                <th>No. Transaksi</th>
                                <th>Tanggal</th>
                                <th>Customer</th>
                                <th>Total</th>
                                <th>Status</th>
                            </tr>
                        </thead>
                        <tbody>
                            <?php foreach ($recentTransactions as $trans): ?>
                                <tr>
                                    <td><?php echo htmlspecialchars($trans['no_transaksi']); ?></td>
                                    <td><?php echo date('d/m/Y', strtotime($trans['tanggal_transaksi'])); ?></td>
                                    <td><?php echo htmlspecialchars($trans['nama_customer'] ?: '-'); ?></td>
                                    <td>Rp <?php echo number_format($trans['total'], 0, ',', '.'); ?></td>
                                    <td>
                                        <?php
                                        $badgeClass = '';
                                        switch ($trans['status_transaksi']) {
                                            case 'confirmed':
                                                $badgeClass = 'badge-success';
                                                break;
                                            case 'cancelled':
                                                $badgeClass = 'badge-danger';
                                                break;
                                            default:
                                                $badgeClass = 'badge-warning';
                                        }
                                        ?>
                                        <span class="badge <?php echo $badgeClass; ?>">
                                            <?php echo ucfirst($trans['status_transaksi']); ?>
                                        </span>
                                    </td>
                                </tr>
                            <?php endforeach; ?>
                        </tbody>
                    </table>
                </div>
            <?php endif; ?>
        </div>
    </div>
</div>

<!-- Quick Actions -->
<div class="card mt-4">
    <div class="card-header">
        <h3>Quick Actions</h3>
    </div>
    <div class="card-body">
        <div style="display: flex; gap: 1rem; flex-wrap: wrap;">
            <a href="?page=customer&action=add" class="btn btn-primary">Tambah Customer Baru</a>
            <a href="?page=item&action=add" class="btn btn-success">Tambah Item Baru</a>
            <a href="?page=stok&action=masuk" class="btn btn-primary">Catat Barang Masuk</a>
            <a href="?page=transaction&action=add" class="btn btn-warning">Buat Transaksi Baru</a>
            <?php if ($_SESSION['level'] == 'admin'): ?>
                <a href="?page=petugas&action=add" class="btn btn-secondary">Tambah Petugas</a>
            <?php endif; ?>
        </div>
    </div>
</div>