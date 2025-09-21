<?php
$message = '';
$messageType = '';

// Handle form submissions
if ($_SERVER['REQUEST_METHOD'] == 'POST') {
    try {
        if ($action == 'add' || $action == 'edit') {
            $data = [
                'kode_sales' => trim($_POST['kode_sales']),
                'nama_sales' => trim($_POST['nama_sales']),
                'email' => trim($_POST['email']),
                'telepon' => trim($_POST['telepon']),
                'alamat' => trim($_POST['alamat']),
                'komisi' => floatval($_POST['komisi']),
                'status' => $_POST['status']
            ];
            
            // Validation
            $errors = [];
            if (empty($data['kode_sales'])) $errors[] = 'Kode sales harus diisi';
            if (empty($data['nama_sales'])) $errors[] = 'Nama sales harus diisi';
            if ($data['komisi'] < 0 || $data['komisi'] > 100) $errors[] = 'Komisi harus antara 0-100%';
            
            // Check if code exists
            $excludeId = ($action == 'edit') ? $_POST['id_sales'] : null;
            if ($sales->checkKodeExists($data['kode_sales'], $excludeId)) {
                $errors[] = 'Kode sales sudah digunakan';
            }
            
            if (empty($errors)) {
                if ($action == 'add') {
                    $result = $sales->create($data);
                    if ($result) {
                        $message = 'Sales berhasil ditambahkan';
                        $messageType = 'success';
                    } else {
                        $message = 'Gagal menambahkan sales';
                        $messageType = 'danger';
                    }
                } else { // edit
                    $result = $sales->update($_POST['id_sales'], $data);
                    if ($result) {
                        $message = 'Sales berhasil diupdate';
                        $messageType = 'success';
                    } else {
                        $message = 'Gagal mengupdate sales';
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

// Handle delete
if ($action == 'delete' && isset($_GET['id'])) {
    try {
        $result = $sales->delete($_GET['id']);
        if ($result) {
            $message = 'Sales berhasil dihapus';
            $messageType = 'success';
        } else {
            $message = 'Gagal menghapus sales';
            $messageType = 'danger';
        }
    } catch (Exception $e) {
        $message = 'Error: ' . $e->getMessage();
        $messageType = 'danger';
    }
    
    header('Location: ?page=sales&msg=' . urlencode($message) . '&type=' . $messageType);
    exit;
}

// Show message from redirect
if (isset($_GET['msg'])) {
    $message = $_GET['msg'];
    $messageType = $_GET['type'] ?? 'info';
}

// Get data for edit
$editData = null;
if ($action == 'edit' && isset($_GET['id'])) {
    $editData = $sales->getById($_GET['id']);
}

// Get all sales
try {
    $salesList = $sales->getAll();
} catch (Exception $e) {
    $message = 'Error loading sales: ' . $e->getMessage();
    $messageType = 'danger';
    $salesList = [];
}
?>

<div class="d-flex justify-content-between align-items-center mb-4">
    <h2>Manajemen Sales</h2>
    <a href="?page=sales&action=add" class="btn btn-primary">Tambah Sales</a>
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
            <h3><?php echo $action == 'add' ? 'Tambah' : 'Edit'; ?> Sales</h3>
        </div>
        <div class="card-body">
            <form method="POST" id="salesForm">
                <?php if ($action == 'edit'): ?>
                    <input type="hidden" name="id_sales" value="<?php echo $editData['id_sales']; ?>">
                <?php endif; ?>
                
                <div class="form-group">
                    <label for="kode_sales">Kode Sales *</label>
                    <input type="text" id="kode_sales" name="kode_sales" class="form-control" required
                           value="<?php echo $editData['kode_sales'] ?? $sales->generateKode(); ?>"
                           <?php echo $action == 'add' ? 'readonly' : ''; ?>>
                </div>
                
                <div class="form-group">
                    <label for="nama_sales">Nama Sales *</label>
                    <input type="text" id="nama_sales" name="nama_sales" class="form-control" required
                           value="<?php echo htmlspecialchars($editData['nama_sales'] ?? ''); ?>">
                </div>
                
                <div class="form-group">
                    <label for="email">Email</label>
                    <input type="email" id="email" name="email" class="form-control"
                           value="<?php echo htmlspecialchars($editData['email'] ?? ''); ?>">
                </div>
                
                <div class="form-group">
                    <label for="telepon">Telepon</label>
                    <input type="text" id="telepon" name="telepon" class="form-control"
                           value="<?php echo htmlspecialchars($editData['telepon'] ?? ''); ?>">
                </div>
                
                <div class="form-group">
                    <label for="alamat">Alamat</label>
                    <textarea id="alamat" name="alamat" class="form-control" rows="3"><?php echo htmlspecialchars($editData['alamat'] ?? ''); ?></textarea>
                </div>
                
                <div class="form-group">
                    <label for="komisi">Komisi (%)</label>
                    <input type="number" id="komisi" name="komisi" class="form-control" min="0" max="100" step="0.01"
                           value="<?php echo $editData['komisi'] ?? '0.00'; ?>">
                </div>
                
                <div class="form-group">
                    <label for="status">Status</label>
                    <select id="status" name="status" class="form-control">
                        <option value="aktif" <?php echo ($editData['status'] ?? 'aktif') == 'aktif' ? 'selected' : ''; ?>>Aktif</option>
                        <option value="nonaktif" <?php echo ($editData['status'] ?? '') == 'nonaktif' ? 'selected' : ''; ?>>Non-aktif</option>
                    </select>
                </div>
                
                <div class="form-group">
                    <button type="submit" class="btn btn-success">Simpan</button>
                    <a href="?page=sales" class="btn btn-secondary">Batal</a>
                </div>
            </form>
        </div>
    </div>
<?php endif; ?>

<!-- Sales List -->
<div class="card">
    <div class="card-header">
        <h3>Daftar Sales</h3>
    </div>
    <div class="card-body">
        <div class="form-group mb-3">
            <input type="text" id="searchSales" class="form-control" placeholder="Cari sales..." 
                   data-search-table="salesTable">
        </div>
        
        <div class="table-container">
            <table class="table" id="salesTable">
                <thead>
                    <tr>
                        <th>Kode</th>
                        <th>Nama Sales</th>
                        <th>Email</th>
                        <th>Telepon</th>
                        <th>Komisi (%)</th>
                        <th>Status</th>
                        <th>Aksi</th>
                    </tr>
                </thead>
                <tbody>
                    <?php if (empty($salesList)): ?>
                        <tr>
                            <td colspan="7" class="text-center">Tidak ada data sales</td>
                        </tr>
                    <?php else: ?>
                        <?php foreach ($salesList as $sal): ?>
                            <tr>
                                <td><?php echo htmlspecialchars($sal['kode_sales']); ?></td>
                                <td><?php echo htmlspecialchars($sal['nama_sales']); ?></td>
                                <td><?php echo htmlspecialchars($sal['email'] ?: '-'); ?></td>
                                <td><?php echo htmlspecialchars($sal['telepon'] ?: '-'); ?></td>
                                <td><?php echo number_format($sal['komisi'], 2); ?>%</td>
                                <td>
                                    <span class="badge <?php echo $sal['status'] == 'aktif' ? 'badge-success' : 'badge-danger'; ?>">
                                        <?php echo ucfirst($sal['status']); ?>
                                    </span>
                                </td>
                                <td>
                                    <a href="?page=sales&action=edit&id=<?php echo $sal['id_sales']; ?>" 
                                       class="btn btn-warning btn-sm">Edit</a>
                                    <a href="?page=sales&action=delete&id=<?php echo $sal['id_sales']; ?>" 
                                       class="btn btn-danger btn-sm"
                                       onclick="return confirmDelete('Yakin ingin menghapus sales <?php echo htmlspecialchars($sal['nama_sales']); ?>?')">Hapus</a>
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
    searchTable('searchSales', 'salesTable');
    
    // Form validation
    const form = document.getElementById('salesForm');
    if (form) {
        form.addEventListener('submit', function(e) {
            if (!validateForm('salesForm')) {
                e.preventDefault();
            }
        });
    }
});
</script>