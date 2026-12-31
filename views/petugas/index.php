<?php
require_once 'classes/Petugas.php';
$petugasObj = new Petugas();

$message = '';
$messageType = '';

// Handle form submissions
if ($_SERVER['REQUEST_METHOD'] == 'POST') {
    try {
        if ($action == 'add' || $action == 'edit') {
            $data = [
                'nama_petugas' => trim($_POST['nama_petugas']),
                'username' => trim($_POST['username']),
                'password' => $_POST['password'],
                'level' => $_POST['level'],
                'email' => trim($_POST['email']),
                'telepon' => trim($_POST['telepon']),
                'alamat' => trim($_POST['alamat']),
                'status' => $_POST['status']
            ];
            
            // Validation
            $errors = [];
            if (empty($data['nama_petugas'])) $errors[] = 'Nama petugas harus diisi';
            if (empty($data['username'])) $errors[] = 'Username harus diisi';
            if ($action == 'add' && empty($data['password'])) $errors[] = 'Password harus diisi';
            if ($action == 'edit' && !empty($data['password']) && strlen($data['password']) < 6) {
                $errors[] = 'Password minimal 6 karakter';
            }
            if ($action == 'add' && strlen($data['password']) < 6) {
                $errors[] = 'Password minimal 6 karakter';
            }
            
            // Check if username exists
            $excludeId = ($action == 'edit') ? $_POST['id_petugas'] : null;
            if ($petugasObj->checkUsernameExists($data['username'], $excludeId)) {
                $errors[] = 'Username sudah digunakan';
            }
            
            if (empty($errors)) {
                if ($action == 'add') {
                    $result = $petugasObj->create($data);
                    if ($result) {
                        $message = 'Petugas berhasil ditambahkan';
                        $messageType = 'success';
                    } else {
                        $message = 'Gagal menambahkan petugas';
                        $messageType = 'danger';
                    }
                } else { // edit
                    $result = $petugasObj->update($_POST['id_petugas'], $data);
                    if ($result) {
                        $message = 'Petugas berhasil diupdate';
                        $messageType = 'success';
                    } else {
                        $message = 'Gagal mengupdate petugas';
                        $messageType = 'danger';
                    }
                }
            } else {
                $message = implode("
", $errors);
                $messageType = 'danger';
            }

            if ($messageType == 'success') {
                pindahDenganPesan('petugas', $message, $messageType);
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
        if ((int) $_POST['id'] === (int) $_SESSION['user_id']) {
            $message = 'Tidak bisa menghapus akun sendiri';
            $messageType = 'danger';
        } else {
            $result = $petugasObj->delete((int) $_POST['id']);
            if ($result) {
                $message = 'Petugas berhasil dihapus';
                $messageType = 'success';
            } else {
                $message = 'Gagal menghapus petugas';
                $messageType = 'danger';
            }
        }
    } catch (Exception $e) {
        $message = 'Error: ' . $e->getMessage();
        $messageType = 'danger';
    }
    
    pindahDenganPesan('petugas', $message, $messageType);
}

// Show message from redirect
if ($pesan = ambilPesan()) {
    $message = $pesan['teks'];
    $messageType = $pesan['tipe'];
}

// Get data for edit
$editData = null;
if ($action == 'edit' && isset($_GET['id'])) {
    $editData = $petugasObj->getById($_GET['id']);
}

// Get all petugas
try {
    $petugasList = $petugasObj->getAll();
} catch (Exception $e) {
    $message = 'Error loading petugas: ' . $e->getMessage();
    $messageType = 'danger';
    $petugasList = [];
}
?>

<div class="d-flex justify-content-between align-items-center mb-4">
    <h2>Manajemen Petugas</h2>
    <a href="?page=petugas&action=add" class="btn btn-primary">Tambah Petugas</a>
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
            <h3><?php echo $action == 'add' ? 'Tambah' : 'Edit'; ?> Petugas</h3>
        </div>
        <div class="card-body">
            <form method="POST" id="petugasForm">
                <?php echo csrfField(); ?>
                <?php if ($action == 'edit'): ?>
                    <input type="hidden" name="id_petugas" value="<?php echo $editData['id_petugas']; ?>">
                <?php endif; ?>
                
                <div style="display: grid; grid-template-columns: 1fr 1fr; gap: 2rem;">
                    <div>
                        <div class="form-group">
                            <label for="nama_petugas">Nama Petugas *</label>
                            <input type="text" id="nama_petugas" name="nama_petugas" class="form-control" required
                                   value="<?php echo htmlspecialchars($editData['nama_petugas'] ?? ''); ?>">
                        </div>
                        
                        <div class="form-group">
                            <label for="username">Username *</label>
                            <input type="text" id="username" name="username" class="form-control" required
                                   value="<?php echo htmlspecialchars($editData['username'] ?? ''); ?>">
                        </div>
                        
                        <div class="form-group">
                            <label for="password">Password <?php echo $action == 'add' ? '*' : '(Kosongkan jika tidak diubah)'; ?></label>
                            <input type="password" id="password" name="password" class="form-control" 
                                   <?php echo $action == 'add' ? 'required' : ''; ?>>
                            <?php if ($action == 'edit'): ?>
                                <small class="text-muted">Kosongkan jika tidak ingin mengubah password</small>
                            <?php endif; ?>
                        </div>
                        
                        <div class="form-group">
                            <label for="level">Level</label>
                            <select id="level" name="level" class="form-control">
                                <option value="operator" <?php echo ($editData['level'] ?? 'operator') == 'operator' ? 'selected' : ''; ?>>Operator</option>
                                <option value="admin" <?php echo ($editData['level'] ?? '') == 'admin' ? 'selected' : ''; ?>>Admin</option>
                            </select>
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
                            <textarea id="alamat" name="alamat" class="form-control" rows="4"><?php echo htmlspecialchars($editData['alamat'] ?? ''); ?></textarea>
                        </div>
                    </div>
                </div>
                
                <div class="form-group mt-3">
                    <button type="submit" class="btn btn-success">Simpan</button>
                    <a href="?page=petugas" class="btn btn-secondary">Batal</a>
                </div>
            </form>
        </div>
    </div>
<?php endif; ?>

<!-- Petugas List -->
<div class="card">
    <div class="card-header">
        <h3>Daftar Petugas</h3>
    </div>
    <div class="card-body">
        <div class="form-group mb-3">
            <input type="text" id="searchPetugas" class="form-control" placeholder="Cari petugas..." 
                   data-search-table="petugasTable">
        </div>
        
        <div class="table-container">
            <table class="table" id="petugasTable">
                <thead>
                    <tr>
                        <th>Nama Petugas</th>
                        <th>Username</th>
                        <th>Level</th>
                        <th>Email</th>
                        <th>Telepon</th>
                        <th>Status</th>
                        <th>Terdaftar</th>
                        <th>Aksi</th>
                    </tr>
                </thead>
                <tbody>
                    <?php if (empty($petugasList)): ?>
                        <tr>
                            <td colspan="8" class="text-center">Tidak ada data petugas</td>
                        </tr>
                    <?php else: ?>
                        <?php foreach ($petugasList as $petugas): ?>
                            <tr>
                                <td><?php echo htmlspecialchars($petugas['nama_petugas']); ?></td>
                                <td><?php echo htmlspecialchars($petugas['username']); ?></td>
                                <td>
                                    <span class="badge <?php echo $petugas['level'] == 'admin' ? 'badge-danger' : 'badge-success'; ?>">
                                        <?php echo ucfirst($petugas['level']); ?>
                                    </span>
                                </td>
                                <td><?php echo htmlspecialchars($petugas['email'] ?: '-'); ?></td>
                                <td><?php echo htmlspecialchars($petugas['telepon'] ?: '-'); ?></td>
                                <td>
                                    <span class="badge <?php echo $petugas['status'] == 'aktif' ? 'badge-success' : 'badge-danger'; ?>">
                                        <?php echo ucfirst($petugas['status']); ?>
                                    </span>
                                </td>
                                <td><?php echo date('d/m/Y', strtotime($petugas['created_at'])); ?></td>
                                <td>
                                    <a href="?page=petugas&action=edit&id=<?php echo $petugas['id_petugas']; ?>" 
                                       class="btn btn-warning btn-sm">Edit</a>
                                    <?php if ($petugas['id_petugas'] != $_SESSION['user_id']): ?>
                                        <?php echo tombolAksi('petugas', 'delete', $petugas['id_petugas'], 'Hapus', 'btn-danger', 'Yakin ingin menghapus petugas ' . $petugas['nama_petugas'] . '?'); ?>
                                    <?php endif; ?>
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
    const form = document.getElementById('petugasForm');
    if (form) {
        form.addEventListener('submit', function(e) {
            if (!validateForm('petugasForm')) {
                e.preventDefault();
            }
            
            // Additional password validation
            const password = document.getElementById('password').value;
            const isEdit = document.querySelector('input[name="id_petugas"]') !== null;
            
            if (!isEdit && password.length < 6) {
                showError(document.getElementById('password'), 'Password minimal 6 karakter');
                e.preventDefault();
            } else if (isEdit && password && password.length < 6) {
                showError(document.getElementById('password'), 'Password minimal 6 karakter');
                e.preventDefault();
            }
        });
    }
});
</script>