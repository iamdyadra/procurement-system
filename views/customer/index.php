<?php
$message = '';
$messageType = '';

// Handle form submissions
if ($_SERVER['REQUEST_METHOD'] == 'POST') {
    try {
        if ($action == 'add' || $action == 'edit') {
            $data = [
                'kode_customer' => trim($_POST['kode_customer']),
                'nama_customer' => trim($_POST['nama_customer']),
                'email' => trim($_POST['email']),
                'telepon' => trim($_POST['telepon']),
                'alamat' => trim($_POST['alamat']),
                'jenis_customer' => $_POST['jenis_customer'],
                'status' => $_POST['status']
            ];
            
            // Validation
            $errors = [];
            if (empty($data['kode_customer'])) $errors[] = 'Kode customer harus diisi';
            if (empty($data['nama_customer'])) $errors[] = 'Nama customer harus diisi';
            
            // Check if code exists
            $excludeId = ($action == 'edit') ? $_POST['id_customer'] : null;
            if ($customer->checkKodeExists($data['kode_customer'], $excludeId)) {
                $errors[] = 'Kode customer sudah digunakan';
            }
            
            if (empty($errors)) {
                if ($action == 'add') {
                    $result = $customer->create($data);
                    if ($result) {
                        $message = 'Customer berhasil ditambahkan';
                        $messageType = 'success';
                    } else {
                        $message = 'Gagal menambahkan customer';
                        $messageType = 'danger';
                    }
                } else { // edit
                    $result = $customer->update($_POST['id_customer'], $data);
                    if ($result) {
                        $message = 'Customer berhasil diupdate';
                        $messageType = 'success';
                    } else {
                        $message = 'Gagal mengupdate customer';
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
        $result = $customer->delete($_GET['id']);
        if ($result) {
            $message = 'Customer berhasil dihapus';
            $messageType = 'success';
        } else {
            $message = 'Gagal menghapus customer';
            $messageType = 'danger';
        }
    } catch (Exception $e) {
        $message = 'Error: ' . $e->getMessage();
        $messageType = 'danger';
    }
    
    // Redirect to prevent resubmission
    header('Location: ?page=customer&msg=' . urlencode($message) . '&type=' . $messageType);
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
    $editData = $customer->getById($_GET['id']);
}

// Get all customers
try {
    $customers = $customer->getAll();
} catch (Exception $e) {
    $message = 'Error loading customers: ' . $e->getMessage();
    $messageType = 'danger';
    $customers = [];
}
?>

<div class="d-flex justify-content-between align-items-center mb-4">
    <h2>Manajemen Customer</h2>
    <a href="?page=customer&action=add" class="btn btn-primary">Tambah Customer</a>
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
            <h3><?php echo $action == 'add' ? 'Tambah' : 'Edit'; ?> Customer</h3>
        </div>
        <div class="card-body">
            <form method="POST" id="customerForm">
                <?php if ($action == 'edit'): ?>
                    <input type="hidden" name="id_customer" value="<?php echo $editData['id_customer']; ?>">
                <?php endif; ?>
                
                <div class="form-group">
                    <label for="kode_customer">Kode Customer *</label>
                    <input type="text" id="kode_customer" name="kode_customer" class="form-control" required
                           value="<?php echo $editData['kode_customer'] ?? $customer->generateKode(); ?>"
                           <?php echo $action == 'add' ? 'readonly' : ''; ?>>
                </div>
                
                <div class="form-group">
                    <label for="nama_customer">Nama Customer *</label>
                    <input type="text" id="nama_customer" name="nama_customer" class="form-control" required
                           value="<?php echo htmlspecialchars($editData['nama_customer'] ?? ''); ?>">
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
                    <label for="jenis_customer">Jenis Customer</label>
                    <select id="jenis_customer" name="jenis_customer" class="form-control">
                        <option value="perorangan" <?php echo ($editData['jenis_customer'] ?? '') == 'perorangan' ? 'selected' : ''; ?>>Perorangan</option>
                        <option value="instansi" <?php echo ($editData['jenis_customer'] ?? '') == 'instansi' ? 'selected' : ''; ?>>Instansi</option>
                    </select>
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
                    <a href="?page=customer" class="btn btn-secondary">Batal</a>
                </div>
            </form>
        </div>
    </div>
<?php endif; ?>

<!-- Customer List -->
<div class="card">
    <div class="card-header">
        <h3>Daftar Customer</h3>
    </div>
    <div class="card-body">
        <div class="form-group mb-3">
            <input type="text" id="searchCustomer" class="form-control" placeholder="Cari customer..." 
                   data-search-table="customerTable">
        </div>
        
        <div class="table-container">
            <table class="table" id="customerTable">
                <thead>
                    <tr>
                        <th>Kode</th>
                        <th>Nama Customer</th>
                        <th>Email</th>
                        <th>Telepon</th>
                        <th>Jenis</th>
                        <th>Status</th>
                        <th>Aksi</th>
                    </tr>
                </thead>
                <tbody>
                    <?php if (empty($customers)): ?>
                        <tr>
                            <td colspan="7" class="text-center">Tidak ada data customer</td>
                        </tr>
                    <?php else: ?>
                        <?php foreach ($customers as $cust): ?>
                            <tr>
                                <td><?php echo htmlspecialchars($cust['kode_customer']); ?></td>
                                <td><?php echo htmlspecialchars($cust['nama_customer']); ?></td>
                                <td><?php echo htmlspecialchars($cust['email'] ?: '-'); ?></td>
                                <td><?php echo htmlspecialchars($cust['telepon'] ?: '-'); ?></td>
                                <td><?php echo ucfirst($cust['jenis_customer']); ?></td>
                                <td>
                                    <span class="badge <?php echo $cust['status'] == 'aktif' ? 'badge-success' : 'badge-danger'; ?>">
                                        <?php echo ucfirst($cust['status']); ?>
                                    </span>
                                </td>
                                <td>
                                    <a href="?page=customer&action=edit&id=<?php echo $cust['id_customer']; ?>" 
                                       class="btn btn-warning btn-sm">Edit</a>
                                    <a href="?page=customer&action=delete&id=<?php echo $cust['id_customer']; ?>" 
                                       class="btn btn-danger btn-sm"
                                       onclick="return confirmDelete('Yakin ingin menghapus customer <?php echo htmlspecialchars($cust['nama_customer']); ?>?')">Hapus</a>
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
    searchTable('searchCustomer', 'customerTable');
    
    // Form validation
    const form = document.getElementById('customerForm');
    if (form) {
        form.addEventListener('submit', function(e) {
            if (!validateForm('customerForm')) {
                e.preventDefault();
            }
        });
    }
});
</script>