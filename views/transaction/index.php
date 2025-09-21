<?php
$message = '';
$messageType = '';

// Handle form submissions
if ($_SERVER['REQUEST_METHOD'] == 'POST') {
    try {
        if ($action == 'add' || $action == 'edit') {
            $data = [
                'no_transaksi' => trim($_POST['no_transaksi']),
                'tanggal_transaksi' => $_POST['tanggal_transaksi'],
                'id_customer' => $_POST['id_customer'] ?: null,
                'id_sales' => $_POST['id_sales'] ?: null,
                'id_petugas' => $_SESSION['user_id'],
                'subtotal' => floatval($_POST['subtotal']),
                'diskon' => floatval($_POST['diskon']),
                'pajak' => floatval($_POST['pajak']),
                'total' => floatval($_POST['total']),
                'status_transaksi' => $_POST['status_transaksi'],
                'keterangan' => trim($_POST['keterangan'])
            ];
            
            // Process transaction items
            $details = [];
            if (isset($_POST['items']) && is_array($_POST['items'])) {
                foreach ($_POST['items'] as $itemData) {
                    if (!empty($itemData['id_item']) && $itemData['qty'] > 0) {
                        $details[] = [
                            'id_item' => intval($itemData['id_item']),
                            'qty' => intval($itemData['qty']),
                            'harga' => floatval($itemData['harga']),
                            'subtotal' => floatval($itemData['subtotal'])
                        ];
                    }
                }
            }
            
            // Validation
            $errors = [];
            if (empty($data['no_transaksi'])) $errors[] = 'No transaksi harus diisi';
            if (empty($data['tanggal_transaksi'])) $errors[] = 'Tanggal transaksi harus diisi';
            if (empty($details)) $errors[] = 'Minimal harus ada 1 item';
            
            if (empty($errors)) {
                if ($action == 'add') {
                    $result = $transaction->create($data, $details);
                    if ($result) {
                        $message = 'Transaksi berhasil ditambahkan';
                        $messageType = 'success';
                    } else {
                        $message = 'Gagal menambahkan transaksi';
                        $messageType = 'danger';
                    }
                } else { // edit
                    $result = $transaction->update($_POST['id_transaction'], $data, $details);
                    if ($result) {
                        $message = 'Transaksi berhasil diupdate';
                        $messageType = 'success';
                    } else {
                        $message = 'Gagal mengupdate transaksi';
                        $messageType = 'danger';
                    }
                }
            } else {
                $message = implode('<br>', $errors);
                $messageType = 'danger';
            }
        }
    } catch (Exception $e) {
        $message = 'Error: ' . $e->getMessage();
        $messageType = 'danger';
    }
}

// Handle actions
if ($action == 'delete' && isset($_GET['id'])) {
    try {
        $result = $transaction->delete($_GET['id']);
        if ($result) {
            $message = 'Transaksi berhasil dihapus';
            $messageType = 'success';
        } else {
            $message = 'Gagal menghapus transaksi';
            $messageType = 'danger';
        }
    } catch (Exception $e) {
        $message = 'Error: ' . $e->getMessage();
        $messageType = 'danger';
    }
    
    header('Location: ?page=transaction&msg=' . urlencode($message) . '&type=' . $messageType);
    exit;
}

if ($action == 'confirm' && isset($_GET['id'])) {
    try {
        $result = $transaction->confirmTransaction($_GET['id']);
        if ($result) {
            $message = 'Transaksi berhasil dikonfirmasi';
            $messageType = 'success';
        } else {
            $message = 'Gagal mengkonfirmasi transaksi';
            $messageType = 'danger';
        }
    } catch (Exception $e) {
        $message = 'Error: ' . $e->getMessage();
        $messageType = 'danger';
    }
    
    header('Location: ?page=transaction&msg=' . urlencode($message) . '&type=' . $messageType);
    exit;
}

// Show message from redirect
if (isset($_GET['msg'])) {
    $message = $_GET['msg'];
    $messageType = $_GET['type'] ?? 'info';
}

// Get data for edit/view
$editData = null;
$transactionDetails = [];
if (($action == 'edit' || $action == 'view') && isset($_GET['id'])) {
    $editData = $transaction->getById($_GET['id']);
    $transactionDetails = $transaction->getDetails($_GET['id']);
}

// Get supporting data
try {
    $transactions = $transaction->getAll();
    $customers = $customer->getAll();
    $salesList = $sales->getAll();
    $items = $item->getAll();
} catch (Exception $e) {
    $message = 'Error loading data: ' . $e->getMessage();
    $messageType = 'danger';
    $transactions = [];
    $customers = [];
    $salesList = [];
    $items = [];
}
?>

<div class="d-flex justify-content-between align-items-center mb-4">
    <h2>Manajemen Transaksi</h2>
    <a href="?page=transaction&action=add" class="btn btn-primary">Tambah Transaksi</a>
</div>

<?php if ($message): ?>
    <div class="alert alert-<?php echo $messageType; ?>">
        <?php echo $message; ?>
    </div>
<?php endif; ?>

<?php if ($action == 'add' || $action == 'edit'): ?>
    <!-- Add/Edit Form -->
    <div class="card mb-4">
        <div class="card-header">
            <h3><?php echo $action == 'add' ? 'Tambah' : 'Edit'; ?> Transaksi</h3>
        </div>
        <div class="card-body">
            <form method="POST" id="transactionForm">
                <?php if ($action == 'edit'): ?>
                    <input type="hidden" name="id_transaction" value="<?php echo $editData['id_transaction']; ?>">
                <?php endif; ?>
                
                <div style="display: grid; grid-template-columns: 1fr 1fr; gap: 2rem;">
                    <div>
                        <div class="form-group">
                            <label for="no_transaksi">No. Transaksi *</label>
                            <input type="text" id="no_transaksi" name="no_transaksi" class="form-control" required
                                   value="<?php echo $editData['no_transaksi'] ?? $transaction->generateNoTransaksi(); ?>"
                                   <?php echo $action == 'add' ? 'readonly' : ''; ?>>
                        </div>
                        
                        <div class="form-group">
                            <label for="tanggal_transaksi">Tanggal Transaksi *</label>
                            <input type="date" id="tanggal_transaksi" name="tanggal_transaksi" class="form-control" required
                                   value="<?php echo $editData['tanggal_transaksi'] ?? date('Y-m-d'); ?>">
                        </div>
                        
                        <div class="form-group">
                            <label for="id_customer">Customer</label>
                            <select id="id_customer" name="id_customer" class="form-control">
                                <option value="">Pilih Customer</option>
                                <?php foreach ($customers as $cust): ?>
                                    <option value="<?php echo $cust['id_customer']; ?>" 
                                            <?php echo ($editData['id_customer'] ?? '') == $cust['id_customer'] ? 'selected' : ''; ?>>
                                        <?php echo htmlspecialchars($cust['kode_customer'] . ' - ' . $cust['nama_customer']); ?>
                                    </option>
                                <?php endforeach; ?>
                            </select>
                        </div>
                        
                        <div class="form-group">
                            <label for="id_sales">Sales</label>
                            <select id="id_sales" name="id_sales" class="form-control">
                                <option value="">Pilih Sales</option>
                                <?php foreach ($salesList as $sal): ?>
                                    <option value="<?php echo $sal['id_sales']; ?>" 
                                            <?php echo ($editData['id_sales'] ?? '') == $sal['id_sales'] ? 'selected' : ''; ?>>
                                        <?php echo htmlspecialchars($sal['kode_sales'] . ' - ' . $sal['nama_sales']); ?>
                                    </option>
                                <?php endforeach; ?>
                            </select>
                        </div>
                        
                        <div class="form-group">
                            <label for="status_transaksi">Status</label>
                            <select id="status_transaksi" name="status_transaksi" class="form-control">
                                <option value="draft" <?php echo ($editData['status_transaksi'] ?? 'draft') == 'draft' ? 'selected' : ''; ?>>Draft</option>
                                <option value="confirmed" <?php echo ($editData['status_transaksi'] ?? '') == 'confirmed' ? 'selected' : ''; ?>>Confirmed</option>
                                <option value="cancelled" <?php echo ($editData['status_transaksi'] ?? '') == 'cancelled' ? 'selected' : ''; ?>>Cancelled</option>
                            </select>
                        </div>
                    </div>
                    
                    <div>
                        <div class="form-group">
                            <label for="diskon">Diskon</label>
                            <input type="number" id="diskon" name="diskon" class="form-control" min="0" step="0.01"
                                   value="<?php echo $editData['diskon'] ?? '0'; ?>" onchange="calculateTransactionTotal()">
                        </div>
                        
                        <div class="form-group">
                            <label for="pajak">Pajak</label>
                            <input type="number" id="pajak" name="pajak" class="form-control" min="0" step="0.01"
                                   value="<?php echo $editData['pajak'] ?? '0'; ?>" onchange="calculateTransactionTotal()">
                        </div>
                        
                        <div class="form-group">
                            <label>Subtotal</label>
                            <div class="form-control" id="subtotal-display">Rp 0</div>
                            <input type="hidden" id="subtotal" name="subtotal" value="<?php echo $editData['subtotal'] ?? '0'; ?>">
                        </div>
                        
                        <div class="form-group">
                            <label>Total</label>
                            <div class="form-control" style="font-weight: bold; font-size: 1.2em;" id="total-display">Rp 0</div>
                            <input type="hidden" id="total" name="total" value="<?php echo $editData['total'] ?? '0'; ?>">
                        </div>
                        
                        <div class="form-group">
                            <label for="keterangan">Keterangan</label>
                            <textarea id="keterangan" name="keterangan" class="form-control" rows="3"><?php echo htmlspecialchars($editData['keterangan'] ?? ''); ?></textarea>
                        </div>
                    </div>
                </div>
                
                <!-- Item Selection -->
                <div class="form-group mt-4">
                    <label>Tambah Item</label>
                    <div style="display: flex; gap: 1rem; align-items: end;">
                        <div style="flex: 1;">
                            <label for="select_item">Pilih Item</label>
                            <select id="select_item" class="form-control">
                                <option value="">Pilih Item</option>
                                <?php foreach ($items as $itm): ?>
                                    <option value="<?php echo $itm['id_item']; ?>" 
                                            data-kode="<?php echo htmlspecialchars($itm['kode_item']); ?>"
                                            data-nama="<?php echo htmlspecialchars($itm['nama_item']); ?>"
                                            data-satuan="<?php echo htmlspecialchars($itm['satuan']); ?>"
                                            data-harga="<?php echo $itm['harga']; ?>"
                                            data-stok="<?php echo $itm['stok']; ?>">
                                        <?php echo htmlspecialchars($itm['kode_item'] . ' - ' . $itm['nama_item'] . ' (Stok: ' . $itm['stok'] . ')'); ?>
                                    </option>
                                <?php endforeach; ?>
                            </select>
                        </div>
                        <div style="width: 120px;">
                            <label for="item_qty">Qty</label>
                            <input type="number" id="item_qty" class="form-control" min="1" value="1">
                        </div>
                        <div>
                            <button type="button" class="btn btn-success" onclick="addItemToTransaction()">Tambah</button>
                        </div>
                    </div>
                </div>
                
                <!-- Transaction Items Table -->
                <div class="table-container mt-3" id="transaction-items">
                    <table class="table">
                        <thead>
                            <tr>
                                <th>Kode</th>
                                <th>Nama Item</th>
                                <th>Satuan</th>
                                <th>Harga</th>
                                <th>Qty</th>
                                <th>Subtotal</th>
                                <th>Aksi</th>
                            </tr>
                        </thead>
                        <tbody>
                            <!-- Items will be added here by JavaScript -->
                        </tbody>
                    </table>
                </div>
                
                <div class="form-group mt-4">
                    <button type="submit" class="btn btn-success">Simpan Transaksi</button>
                    <a href="?page=transaction" class="btn btn-secondary">Batal</a>
                </div>
            </form>
        </div>
    </div>
    
    <script>
    // Initialize transaction items if editing
    <?php if ($action == 'edit' && !empty($transactionDetails)): ?>
    transactionItems = <?php echo json_encode(array_map(function($detail) {
        return [
            'id_item' => $detail['id_item'],
            'kode_item' => $detail['kode_item'],
            'nama_item' => $detail['nama_item'],
            'satuan' => $detail['satuan'],
            'harga' => floatval($detail['harga']),
            'qty' => intval($detail['qty']),
            'subtotal' => floatval($detail['subtotal'])
        ];
    }, $transactionDetails)); ?>;
    
    updateTransactionTable();
    calculateTransactionTotal();
    <?php endif; ?>
    
    function addItemToTransaction() {
        const select = document.getElementById('select_item');
        const qtyInput = document.getElementById('item_qty');
        
        if (!select.value || qtyInput.value <= 0) {
            alert('Pilih item dan masukkan qty yang valid');
            return;
        }
        
        const option = select.selectedOptions[0];
        const stok = parseInt(option.dataset.stok);
        const qty = parseInt(qtyInput.value);
        
        if (qty > stok) {
            alert('Qty melebihi stok yang tersedia (' + stok + ')');
            return;
        }
        
        const item = {
            id_item: select.value,
            kode_item: option.dataset.kode,
            nama_item: option.dataset.nama,
            satuan: option.dataset.satuan,
            harga: parseFloat(option.dataset.harga),
            qty: qty
        };
        
        addTransactionItem(item);
        
        // Reset form
        select.value = '';
        qtyInput.value = 1;
    }
    
    // Add hidden inputs for items before form submission
    document.getElementById('transactionForm').addEventListener('submit', function() {
        const tbody = this.querySelector('tbody');
        
        // Remove existing hidden inputs
        this.querySelectorAll('input[name^="items["]').forEach(input => input.remove());
        
        // Add hidden inputs for each item
        transactionItems.forEach((item, index) => {
            ['id_item', 'qty', 'harga', 'subtotal'].forEach(field => {
                const input = document.createElement('input');
                input.type = 'hidden';
                input.name = `items[${index}][${field}]`;
                input.value = item[field];
                this.appendChild(input);
            });
        });
    });
    </script>
    
<?php elseif ($action == 'view'): ?>
    <!-- View Transaction Detail -->
    <div class="card mb-4">
        <div class="card-header">
            <h3>Detail Transaksi</h3>
        </div>
        <div class="card-body">
            <div style="display: grid; grid-template-columns: 1fr 1fr; gap: 2rem;">
                <div>
                    <table class="table">
                        <tr><td><strong>No. Transaksi</strong></td><td><?php echo htmlspecialchars($editData['no_transaksi']); ?></td></tr>
                        <tr><td><strong>Tanggal</strong></td><td><?php echo date('d/m/Y', strtotime($editData['tanggal_transaksi'])); ?></td></tr>
                        <tr><td><strong>Customer</strong></td><td><?php echo htmlspecialchars($editData['nama_customer'] ?: '-'); ?></td></tr>
                        <tr><td><strong>Sales</strong></td><td><?php echo htmlspecialchars($editData['nama_sales'] ?: '-'); ?></td></tr>
                        <tr><td><strong>Petugas</strong></td><td><?php echo htmlspecialchars($editData['nama_petugas']); ?></td></tr>
                    </table>
                </div>
                <div>
                    <table class="table">
                        <tr><td><strong>Status</strong></td><td><span class="badge <?php 
                            echo $editData['status_transaksi'] == 'confirmed' ? 'badge-success' : 
                                ($editData['status_transaksi'] == 'cancelled' ? 'badge-danger' : 'badge-warning'); 
                        ?>"><?php echo ucfirst($editData['status_transaksi']); ?></span></td></tr>
                        <tr><td><strong>Subtotal</strong></td><td>Rp <?php echo number_format($editData['subtotal'], 0, ',', '.'); ?></td></tr>
                        <tr><td><strong>Diskon</strong></td><td>Rp <?php echo number_format($editData['diskon'], 0, ',', '.'); ?></td></tr>
                        <tr><td><strong>Pajak</strong></td><td>Rp <?php echo number_format($editData['pajak'], 0, ',', '.'); ?></td></tr>
                        <tr><td><strong>Total</strong></td><td><strong>Rp <?php echo number_format($editData['total'], 0, ',', '.'); ?></strong></td></tr>
                    </table>
                </div>
            </div>
            
            <?php if (!empty($editData['keterangan'])): ?>
                <div class="mt-3">
                    <strong>Keterangan:</strong><br>
                    <?php echo nl2br(htmlspecialchars($editData['keterangan'])); ?>
                </div>
            <?php endif; ?>
            
            <!-- Transaction Items -->
            <h4 class="mt-4">Detail Item</h4>
            <div class="table-container">
                <table class="table">
                    <thead>
                        <tr>
                            <th>Kode</th>
                            <th>Nama Item</th>
                            <th>Satuan</th>
                            <th>Harga</th>
                            <th>Qty</th>
                            <th>Subtotal</th>
                        </tr>
                    </thead>
                    <tbody>
                        <?php foreach ($transactionDetails as $detail): ?>
                            <tr>
                                <td><?php echo htmlspecialchars($detail['kode_item']); ?></td>
                                <td><?php echo htmlspecialchars($detail['nama_item']); ?></td>
                                <td><?php echo htmlspecialchars($detail['satuan']); ?></td>
                                <td>Rp <?php echo number_format($detail['harga'], 0, ',', '.'); ?></td>
                                <td><?php echo $detail['qty']; ?></td>
                                <td>Rp <?php echo number_format($detail['subtotal'], 0, ',', '.'); ?></td>
                            </tr>
                        <?php endforeach; ?>
                    </tbody>
                </table>
            </div>
            
            <div class="mt-3">
                <a href="?page=transaction" class="btn btn-secondary">Kembali</a>
                <?php if ($editData['status_transaksi'] == 'draft'): ?>
                    <a href="?page=transaction&action=edit&id=<?php echo $editData['id_transaction']; ?>" class="btn btn-warning">Edit</a>
                    <a href="?page=transaction&action=confirm&id=<?php echo $editData['id_transaction']; ?>" 
                       class="btn btn-success" onclick="return confirm('Yakin ingin mengkonfirmasi transaksi ini?')">Konfirmasi</a>
                <?php endif; ?>
                <button onclick="printElement('transaction-detail')" class="btn btn-primary">Print</button>
            </div>
        </div>
    </div>
    
    <div style="display: none;" id="transaction-detail">
        <h2>Detail Transaksi</h2>
        <table style="width: 100%; margin-bottom: 20px;">
            <tr>
                <td><strong>No. Transaksi:</strong> <?php echo htmlspecialchars($editData['no_transaksi']); ?></td>
                <td><strong>Tanggal:</strong> <?php echo date('d/m/Y', strtotime($editData['tanggal_transaksi'])); ?></td>
            </tr>
            <tr>
                <td><strong>Customer:</strong> <?php echo htmlspecialchars($editData['nama_customer'] ?: '-'); ?></td>
                <td><strong>Sales:</strong> <?php echo htmlspecialchars($editData['nama_sales'] ?: '-'); ?></td>
            </tr>
        </table>
        
        <table style="width: 100%; border-collapse: collapse;">
            <thead>
                <tr style="border-bottom: 2px solid #333;">
                    <th style="text-align: left; padding: 8px;">Kode</th>
                    <th style="text-align: left; padding: 8px;">Nama Item</th>
                    <th style="text-align: center; padding: 8px;">Qty</th>
                    <th style="text-align: right; padding: 8px;">Harga</th>
                    <th style="text-align: right; padding: 8px;">Subtotal</th>
                </tr>
            </thead>
            <tbody>
                <?php foreach ($transactionDetails as $detail): ?>
                    <tr>
                        <td style="padding: 5px; border-bottom: 1px solid #ddd;"><?php echo htmlspecialchars($detail['kode_item']); ?></td>
                        <td style="padding: 5px; border-bottom: 1px solid #ddd;"><?php echo htmlspecialchars($detail['nama_item']); ?></td>
                        <td style="padding: 5px; border-bottom: 1px solid #ddd; text-align: center;"><?php echo $detail['qty']; ?></td>
                        <td style="padding: 5px; border-bottom: 1px solid #ddd; text-align: right;">Rp <?php echo number_format($detail['harga'], 0, ',', '.'); ?></td>
                        <td style="padding: 5px; border-bottom: 1px solid #ddd; text-align: right;">Rp <?php echo number_format($detail['subtotal'], 0, ',', '.'); ?></td>
                    </tr>
                <?php endforeach; ?>
            </tbody>
        </table>
        
        <table style="width: 100%; margin-top: 20px;">
            <tr><td style="text-align: right;"><strong>Subtotal: Rp <?php echo number_format($editData['subtotal'], 0, ',', '.'); ?></strong></td></tr>
            <tr><td style="text-align: right;">Diskon: Rp <?php echo number_format($editData['diskon'], 0, ',', '.'); ?></td></tr>
            <tr><td style="text-align: right;">Pajak: Rp <?php echo number_format($editData['pajak'], 0, ',', '.'); ?></td></tr>
            <tr><td style="text-align: right; font-size: 18px;"><strong>Total: Rp <?php echo number_format($editData['total'], 0, ',', '.'); ?></strong></td></tr>
        </table>
    </div>

<?php endif; ?>

<!-- Transaction List -->
<div class="card">
    <div class="card-header">
        <h3>Daftar Transaksi</h3>
    </div>
    <div class="card-body">
        <div class="form-group mb-3">
            <input type="text" id="searchTransaction" class="form-control" placeholder="Cari transaksi..." 
                   data-search-table="transactionTable">
        </div>
        
        <div class="table-container">
            <table class="table" id="transactionTable">
                <thead>
                    <tr>
                        <th>No. Transaksi</th>
                        <th>Tanggal</th>
                        <th>Customer</th>
                        <th>Sales</th>
                        <th>Total</th>
                        <th>Status</th>
                        <th>Aksi</th>
                    </tr>
                </thead>
                <tbody>
                    <?php if (empty($transactions)): ?>
                        <tr>
                            <td colspan="7" class="text-center">Tidak ada data transaksi</td>
                        </tr>
                    <?php else: ?>
                        <?php foreach ($transactions as $trans): ?>
                            <tr>
                                <td><?php echo htmlspecialchars($trans['no_transaksi']); ?></td>
                                <td><?php echo date('d/m/Y', strtotime($trans['tanggal_transaksi'])); ?></td>
                                <td><?php echo htmlspecialchars($trans['nama_customer'] ?: '-'); ?></td>
                                <td><?php echo htmlspecialchars($trans['nama_sales'] ?: '-'); ?></td>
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
                                <td>
                                    <a href="?page=transaction&action=view&id=<?php echo $trans['id_transaction']; ?>" 
                                       class="btn btn-primary btn-sm">View</a>
                                    <?php if ($trans['status_transaksi'] == 'draft'): ?>
                                        <a href="?page=transaction&action=edit&id=<?php echo $trans['id_transaction']; ?>" 
                                           class="btn btn-warning btn-sm">Edit</a>
                                        <a href="?page=transaction&action=confirm&id=<?php echo $trans['id_transaction']; ?>" 
                                           class="btn btn-success btn-sm"
                                           onclick="return confirm('Yakin ingin mengkonfirmasi transaksi ini?')">Confirm</a>
                                    <?php endif; ?>
                                    <a href="?page=transaction&action=delete&id=<?php echo $trans['id_transaction']; ?>" 
                                       class="btn btn-danger btn-sm"
                                       onclick="return confirmDelete('Yakin ingin menghapus transaksi <?php echo htmlspecialchars($trans['no_transaksi']); ?>?')">Hapus</a>
                                </td>
                            </tr>
                        <?php endforeach; ?>
                    <?php endif; ?>
                </tbody>
            </table>
        </div>
    </div>
</div>

<script>
document.addEventListener('DOMContentLoaded', function() {
    // Initialize search
    searchTable('searchTransaction', 'transactionTable');
    
    // Form validation
    const form = document.getElementById('transactionForm');
    if (form) {
        form.addEventListener('submit', function(e) {
            if (transactionItems.length === 0) {
                alert('Minimal harus ada 1 item dalam transaksi');
                e.preventDefault();
                return;
            }
            
            if (!validateForm('transactionForm')) {
                e.preventDefault();
            }
        });
    }
});
</script>