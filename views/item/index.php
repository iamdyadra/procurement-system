<?php
$message = '';
$messageType = '';

// Handle form submissions
if ($_SERVER['REQUEST_METHOD'] == 'POST') {
    try {
        if ($action == 'add' || $action == 'edit') {
            $data = [
                'kode_item' => trim($_POST['kode_item']),
                'nama_item' => trim($_POST['nama_item']),
                'kategori' => trim($_POST['kategori']),
                'satuan' => trim($_POST['satuan']),
                'harga' => floatval($_POST['harga']),
                'stok' => intval($_POST['stok'] ?? 0),
                'stok_minimum' => intval($_POST['stok_minimum']),
                'deskripsi' => trim($_POST['deskripsi']),
                'status' => $_POST['status']
            ];
            
            // Validation
            $errors = [];
            if (empty($data['kode_item'])) $errors[] = 'Kode item harus diisi';
            if (empty($data['nama_item'])) $errors[] = 'Nama item harus diisi';
            if ($data['harga'] <= 0) $errors[] = 'Harga harus lebih dari 0';
            if ($data['stok'] < 0) $errors[] = 'Stok tidak boleh negatif';
            if ($data['stok_minimum'] < 0) $errors[] = 'Stok minimum tidak boleh negatif';
            
            // Check if code exists
            $excludeId = ($action == 'edit') ? $_POST['id_item'] : null;
            if ($item->checkKodeExists($data['kode_item'], $excludeId)) {
                $errors[] = 'Kode item sudah digunakan';
            }
            
            if (empty($errors)) {
                if ($action == 'add') {
                    $result = $item->create($data);
                    if ($result) {
                        $message = 'Item berhasil ditambahkan';
                        $messageType = 'success';
                    } else {
                        $message = 'Gagal menambahkan item';
                        $messageType = 'danger';
                    }
                } else { // edit
                    $result = $item->update($_POST['id_item'], $data);
                    if ($result) {
                        $message = 'Item berhasil diupdate';
                        $messageType = 'success';
                    } else {
                        $message = 'Gagal mengupdate item';
                        $messageType = 'danger';
                    }
                }
            } else {
                $message = implode("
", $errors);
                $messageType = 'danger';
            }

            if ($messageType == 'success') {
                pindahDenganPesan('item', $message, $messageType);
            }
        }
    } catch (Exception $e) {
        $message = 'Error: ' . $e->getMessage();
        $messageType = 'danger';
    }
}

// Handle delete
if ($action == 'delete' && $_SERVER['REQUEST_METHOD'] == 'POST' && isset($_POST['id'])) {
    try {
        $result = $item->delete((int) $_POST['id']);
        if ($result) {
            $message = 'Item berhasil dihapus';
            $messageType = 'success';
        } else {
            $message = 'Gagal menghapus item';
            $messageType = 'danger';
        }
    } catch (Exception $e) {
        $message = 'Error: ' . $e->getMessage();
        $messageType = 'danger';
    }
    
    pindahDenganPesan('item', $message, $messageType);
}

// Show message from redirect
if ($pesan = ambilPesan()) {
    $message = $pesan['teks'];
    $messageType = $pesan['tipe'];
}

// Get data for edit
$editData = null;
if ($action == 'edit' && isset($_GET['id'])) {
    $editData = $item->getById($_GET['id']);
}

// Get all items
try {
    $items = $item->getAll();
} catch (Exception $e) {
    $message = 'Error loading items: ' . $e->getMessage();
    $messageType = 'danger';
    $items = [];
}
?>

<div class="d-flex justify-content-between align-items-center mb-4">
    <h2>Manajemen Item</h2>
    <a href="?page=item&action=add" class="btn btn-primary">Tambah Item</a>
</div>

<?php if ($message): ?>
    <div class="alert alert-<?php echo e($messageType); ?>">
        <?php echo nl2br(e($message)); ?>
    </div>
<?php endif; ?>

<?php if ($action == 'add' || $action == 'edit'): ?>
    <!-- Add/Edit Form -->
    <div class="card mb-4">
        <div class="card-header">
            <h3><?php echo $action == 'add' ? 'Tambah' : 'Edit'; ?> Item</h3>
        </div>
        <div class="card-body">
            <form method="POST" id="itemForm">
                <?php echo csrfField(); ?>
                <?php if ($action == 'edit'): ?>
                    <input type="hidden" name="id_item" value="<?php echo $editData['id_item']; ?>">
                <?php endif; ?>
                
                <div style="display: grid; grid-template-columns: 1fr 1fr; gap: 1rem;">
                    <div>
                        <div class="form-group">
                            <label for="kode_item">Kode Item *</label>
                            <input type="text" id="kode_item" name="kode_item" class="form-control" required
                                   value="<?php echo $editData['kode_item'] ?? $item->generateKode(); ?>"
                                   <?php echo $action == 'add' ? 'readonly' : ''; ?>>
                        </div>
                        
                        <div class="form-group">
                            <label for="nama_item">Nama Item *</label>
                            <input type="text" id="nama_item" name="nama_item" class="form-control" required
                                   value="<?php echo htmlspecialchars($editData['nama_item'] ?? ''); ?>">
                        </div>
                        
                        <div class="form-group">
                            <label for="kategori">Kategori</label>
                            <input type="text" id="kategori" name="kategori" class="form-control"
                                   value="<?php echo htmlspecialchars($editData['kategori'] ?? ''); ?>"
                                   list="kategori-list">
                            <datalist id="kategori-list">
                                <option value="Furniture">
                                <option value="Elektronik">
                                <option value="Alat Tulis">
                                <option value="Perlengkapan Kantor">
                                <option value="Komputer & Aksesoris">
                            </datalist>
                        </div>
                        
                        <div class="form-group">
                            <label for="satuan">Satuan</label>
                            <input type="text" id="satuan" name="satuan" class="form-control"
                                   value="<?php echo htmlspecialchars($editData['satuan'] ?? 'pcs'); ?>"
                                   list="satuan-list">
                            <datalist id="satuan-list">
                                <option value="pcs">
                                <option value="set">
                                <option value="unit">
                                <option value="box">
                                <option value="pack">
                            </datalist>
                        </div>
                        
                        <div class="form-group">
                            <label for="status">Status</label>
                            <select id="status" name="status" class="form-control">
                                <option value="aktif" <?php echo ($editData['status'] ?? 'aktif') == 'aktif' ? 'selected' : ''; ?>>Aktif</option>
                                <option value="nonaktif" <?php echo ($editData['status'] ?? '') == 'nonaktif' ? 'selected' : ''; ?>>Non-aktif</option>
                            </select>
                        </div>
                    </div>
                    
                    <div>
                        <div class="form-group">
                            <label for="harga">Harga *</label>
                            <input type="number" id="harga" name="harga" class="form-control" min="0" step="0.01" required
                                   value="<?php echo $editData['harga'] ?? ''; ?>">
                        </div>
                        
                        <div class="form-group">
                            <?php if ($action == 'add'): ?>
                                <label for="stok">Stok Awal</label>
                                <input type="number" id="stok" name="stok" class="form-control" min="0" value="0">
                            <?php else: ?>
                                <label>Stok</label>
                                <p><?php echo $editData['stok'] ?? 0; ?>, diubah lewat <a href="?page=stok&action=masuk&id=<?php echo $editData['id_item'] ?? 0; ?>">barang masuk</a> atau <a href="?page=stok&action=fisik&id=<?php echo $editData['id_item'] ?? 0; ?>">cek fisik</a>.</p>
                            <?php endif; ?>
                        </div>
                        
                        <div class="form-group">
                            <label for="stok_minimum">Stok Minimum</label>
                            <input type="number" id="stok_minimum" name="stok_minimum" class="form-control" min="0"
                                   value="<?php echo $editData['stok_minimum'] ?? '0'; ?>">
                        </div>
                        
                        <div class="form-group">
                            <label for="deskripsi">Deskripsi</label>
                            <textarea id="deskripsi" name="deskripsi" class="form-control" rows="4"><?php echo htmlspecialchars($editData['deskripsi'] ?? ''); ?></textarea>
                        </div>
                    </div>
                </div>
                
                <div class="form-group mt-3">
                    <button type="submit" class="btn btn-success">Simpan</button>
                    <a href="?page=item" class="btn btn-secondary">Batal</a>
                </div>
            </form>
        </div>
    </div>
<?php endif; ?>

<!-- Item List -->
<div class="card">
    <div class="card-header">
        <h3>Daftar Item</h3>
    </div>
    <div class="card-body">
        <div class="form-group mb-3">
            <input type="text" id="searchItem" class="form-control" placeholder="Cari item..." 
                   data-search-table="itemTable">
        </div>
        
        <div class="table-container">
            <table class="table" id="itemTable">
                <thead>
                    <tr>
                        <th>Kode</th>
                        <th>Nama Item</th>
                        <th>Kategori</th>
                        <th>Satuan</th>
                        <th>Harga</th>
                        <th>Stok</th>
                        <th>Min. Stok</th>
                        <th>Status</th>
                        <th>Aksi</th>
                    </tr>
                </thead>
                <tbody>
                    <?php if (empty($items)): ?>
                        <tr>
                            <td colspan="9" class="text-center">Tidak ada data item</td>
                        </tr>
                    <?php else: ?>
                        <?php foreach ($items as $itm): ?>
                            <tr>
                                <td><?php echo htmlspecialchars($itm['kode_item']); ?></td>
                                <td><?php echo htmlspecialchars($itm['nama_item']); ?></td>
                                <td><?php echo htmlspecialchars($itm['kategori'] ?: '-'); ?></td>
                                <td><?php echo htmlspecialchars($itm['satuan']); ?></td>
                                <td>Rp <?php echo number_format($itm['harga'], 0, ',', '.'); ?></td>
                                <td>
                                    <?php if ($itm['stok'] <= $itm['stok_minimum']): ?>
                                        <span class="badge badge-danger"><?php echo $itm['stok']; ?></span>
                                    <?php else: ?>
                                        <span class="badge badge-success"><?php echo $itm['stok']; ?></span>
                                    <?php endif; ?>
                                </td>
                                <td><?php echo $itm['stok_minimum']; ?></td>
                                <td>
                                    <span class="badge <?php echo $itm['status'] == 'aktif' ? 'badge-success' : 'badge-danger'; ?>">
                                        <?php echo ucfirst($itm['status']); ?>
                                    </span>
                                </td>
                                <td>
                                    <a href="?page=item&action=edit&id=<?php echo $itm['id_item']; ?>" 
                                       class="btn btn-warning btn-sm">Edit</a>
                                    <a href="?page=stok&id=<?php echo $itm['id_item']; ?>" 
                                       class="btn btn-secondary btn-sm">Riwayat</a>
                                    <?php echo tombolAksi('item', 'delete', $itm['id_item'], 'Hapus', 'btn-danger', 'Yakin ingin menghapus item ' . $itm['nama_item'] . '?'); ?>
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
    // Form validation
    const form = document.getElementById('itemForm');
    if (form) {
        form.addEventListener('submit', function(e) {
            if (!validateForm('itemForm')) {
                e.preventDefault();
            }
        });
        
        // Format currency input
        const hargaInput = document.getElementById('harga');
        hargaInput.addEventListener('input', function() {
            // Remove non-numeric characters except decimal point
            this.value = this.value.replace(/[^0-9.]/g, '');
        });
    }
});
</script>