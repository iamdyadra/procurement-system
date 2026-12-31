<?php
$message = '';
$messageType = '';

if ($_SERVER['REQUEST_METHOD'] == 'POST') {
    try {
        $idItem = (int) ($_POST['id_item'] ?? 0);
        $keterangan = trim($_POST['keterangan'] ?? '');
        $angka = filter_var($_POST['jumlah'] ?? null, FILTER_VALIDATE_INT);
        if ($angka === false) {
            throw new Exception('Jumlah harus berupa angka bulat');
        }
        
        if ($action == 'masuk') {
            $supplier = trim($_POST['supplier'] ?? '');
            if ($supplier === '') {
                throw new Exception('Supplier harus diisi');
            }
            $stok->barangMasuk($idItem, $angka, $supplier, trim($_POST['no_dokumen'] ?? '') ?: null, $keterangan);
            pindahDenganPesan('stok', 'Barang masuk berhasil dicatat', 'success');
        } elseif ($action == 'fisik') {
            $selisih = $stok->cekFisik($idItem, $angka, $keterangan);
            if ($selisih === 0) {
                $hasil = 'Stok fisik cocok dengan sistem';
            } else {
                $hasil = 'Stok disamakan dengan hasil hitung fisik. Selisih: ' . ($selisih > 0 ? 'lebih ' : 'kurang ') . abs($selisih);
            }
            pindahDenganPesan('stok', $hasil, 'success');
        }
    } catch (Exception $e) {
        $message = $e->getMessage();
        $messageType = 'danger';
    }
}

if ($pesan = ambilPesan()) {
    $message = $pesan['teks'];
    $messageType = $pesan['tipe'];
}

$items = $item->getAll();
$pilihan = (int) ($_POST['id_item'] ?? $_GET['id'] ?? 0);
$riwayat = $stok->riwayat($_SERVER['REQUEST_METHOD'] == 'POST' ? 0 : $pilihan);
$labelJenis = [
    'awal' => ['Stok awal', 'badge-secondary'],
    'masuk' => ['Masuk', 'badge-success'],
    'keluar' => ['Keluar', 'badge-warning'],
    'batal' => ['Batal', 'badge-secondary'],
    'koreksi' => ['Koreksi', 'badge-danger'],
];
?>

<div class="d-flex justify-content-between align-items-center mb-4">
    <h2>Stok</h2>
    <div>
        <a href="?page=stok&action=masuk" class="btn btn-primary">Barang Masuk</a>
        <a href="?page=stok&action=fisik" class="btn btn-warning">Cek Fisik</a>
    </div>
</div>

<?php if ($message): ?>
    <div class="alert alert-<?php echo e($messageType); ?>"><?php echo e($message); ?></div>
<?php endif; ?>

<?php if ($action == 'masuk' || $action == 'fisik'): ?>
    <div class="card mb-4">
        <div class="card-header">
            <h3><?php echo $action == 'masuk' ? 'Catat Barang Masuk' : 'Cek Stok Fisik'; ?></h3>
        </div>
        <div class="card-body">
            <form method="POST" id="stokForm">
                <?php echo csrfField(); ?>
                <div class="form-group">
                    <label for="id_item">Barang *</label>
                    <select id="id_item" name="id_item" class="form-control" required>
                        <option value="">Pilih barang</option>
                        <?php foreach ($items as $itm): ?>
                            <option value="<?php echo $itm['id_item']; ?>" <?php echo $itm['id_item'] == $pilihan ? 'selected' : ''; ?>>
                                <?php echo e($itm['kode_item'] . ' - ' . $itm['nama_item'] . ' (stok sistem: ' . $itm['stok'] . ' ' . $itm['satuan'] . ')'); ?>
                            </option>
                        <?php endforeach; ?>
                    </select>
                </div>
                <div class="form-group">
                    <label for="jumlah"><?php echo $action == 'masuk' ? 'Jumlah Masuk *' : 'Stok Fisik Hasil Hitung *'; ?></label>
                    <input type="number" id="jumlah" name="jumlah" class="form-control" required step="1"
                           min="<?php echo $action == 'masuk' ? 1 : 0; ?>" value="<?php echo e($_POST['jumlah'] ?? ''); ?>">
                </div>
                <?php if ($action == 'masuk'): ?>
                    <div class="form-group">
                        <label for="supplier">Supplier *</label>
                        <input type="text" id="supplier" name="supplier" class="form-control" required maxlength="100"
                               value="<?php echo e($_POST['supplier'] ?? ''); ?>">
                    </div>
                    <div class="form-group">
                        <label for="no_dokumen">No. Surat Jalan</label>
                        <input type="text" id="no_dokumen" name="no_dokumen" class="form-control" maxlength="50"
                               value="<?php echo e($_POST['no_dokumen'] ?? ''); ?>">
                    </div>
                <?php endif; ?>
                <div class="form-group">
                    <label for="keterangan">Keterangan</label>
                    <input type="text" id="keterangan" name="keterangan" class="form-control" maxlength="255"
                           value="<?php echo e($_POST['keterangan'] ?? ''); ?>">
                </div>
                <button type="submit" class="btn btn-success">Simpan</button>
                <a href="?page=stok" class="btn btn-secondary">Batal</a>
            </form>
        </div>
    </div>
<?php endif; ?>

<div class="card">
    <div class="card-header">
        <h3>Riwayat Stok</h3>
    </div>
    <div class="card-body">
        <form method="GET" class="form-group">
            <input type="hidden" name="page" value="stok">
            <label for="filter_item">Tampilkan barang</label>
            <select id="filter_item" name="id" class="form-control" onchange="this.form.submit()">
                <option value="0">Semua barang (100 perubahan terakhir)</option>
                <?php foreach ($items as $itm): ?>
                    <option value="<?php echo $itm['id_item']; ?>" <?php echo $itm['id_item'] == $pilihan ? 'selected' : ''; ?>>
                        <?php echo e($itm['kode_item'] . ' - ' . $itm['nama_item']); ?>
                    </option>
                <?php endforeach; ?>
            </select>
        </form>
        <div class="table-container">
            <table class="table" id="riwayatTable">
                <thead>
                    <tr>
                        <th>Waktu</th>
                        <th>Barang</th>
                        <th>Jenis</th>
                        <th>Jumlah</th>
                        <th>Stok Akhir</th>
                        <th>Dokumen</th>
                        <th>Keterangan</th>
                        <th>Petugas</th>
                    </tr>
                </thead>
                <tbody>
                    <?php if (empty($riwayat)): ?>
                        <tr><td colspan="8" class="text-center">Belum ada perubahan stok</td></tr>
                    <?php endif; ?>
                    <?php foreach ($riwayat as $m): ?>
                        <tr>
                            <td><?php echo date('d/m/Y H:i', strtotime($m['created_at'])); ?></td>
                            <td><?php echo e($m['kode_item'] . ' - ' . $m['nama_item']); ?></td>
                            <td><span class="badge <?php echo $labelJenis[$m['jenis']][1]; ?>"><?php echo $labelJenis[$m['jenis']][0]; ?></span></td>
                            <td><?php echo ($m['jumlah'] > 0 ? '+' : '') . $m['jumlah']; ?></td>
                            <td><?php echo $m['stok_akhir']; ?></td>
                            <td><?php echo e($m['no_dokumen'] ?: '-'); ?></td>
                            <td><?php echo e(($m['supplier'] ? $m['supplier'] . '. ' : '') . $m['keterangan']); ?></td>
                            <td><?php echo e($m['nama_petugas'] ?: '-'); ?></td>
                        </tr>
                    <?php endforeach; ?>
                </tbody>
            </table>
        </div>
    </div>
</div>
