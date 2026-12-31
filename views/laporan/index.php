<?php
/** Tanggal dari alamat halaman, atau nilai bawaan kalau kosong atau tidak valid. */
function tanggalLaporan($nama, $bawaan) {
    $isi = $_GET[$nama] ?? '';
    $cek = is_string($isi) ? DateTime::createFromFormat('!Y-m-d', $isi) : false;
    return $cek && $cek->format('Y-m-d') === $isi ? $isi : $bawaan;
}

$dari = tanggalLaporan('dari', date('Y-m-01'));
$sampai = tanggalLaporan('sampai', date('Y-m-d'));
if ($dari > $sampai) {
    [$dari, $sampai] = [$sampai, $dari];
}
$laporan = $stok->laporan($dari, $sampai);

if ($action == 'csv') {
    ob_end_clean();
    header('Content-Type: text/csv; charset=utf-8');
    header('Content-Disposition: attachment; filename="laporan-stok-' . $dari . '-sampai-' . $sampai . '.csv"');
    $keluaran = fopen('php://output', 'w');
    fwrite($keluaran, "\xEF\xBB\xBF"); // supaya Excel membaca huruf dengan benar
    fputcsv($keluaran, ['Kode', 'Nama Barang', 'Satuan', 'Stok Awal', 'Masuk', 'Keluar', 'Koreksi', 'Stok Akhir'], ',', '"', '');
    foreach ($laporan as $baris) {
        foreach (['kode_item', 'nama_item', 'satuan'] as $kolom) {
            // Teks yang diawali tanda ini dibaca Excel sebagai rumus.
            if (preg_match('/^[=+\-@\t\r]/', (string) $baris[$kolom])) {
                $baris[$kolom] = "'" . $baris[$kolom];
            }
        }
        fputcsv($keluaran, array_values($baris), ',', '"', '');
    }
    exit;
}
?>

<div class="d-flex justify-content-between align-items-center mb-4">
    <h2>Laporan Stok</h2>
    <div>
        <button type="button" onclick="printElement('laporan')" class="btn btn-secondary">Print</button>
        <a href="?page=laporan&action=csv&dari=<?php echo $dari; ?>&sampai=<?php echo $sampai; ?>" class="btn btn-success">Unduh CSV</a>
    </div>
</div>

<div class="card mb-4">
    <div class="card-body">
        <form method="GET" style="display: flex; gap: 1rem; flex-wrap: wrap; align-items: flex-end;">
            <input type="hidden" name="page" value="laporan">
            <div>
                <label for="dari">Dari</label>
                <input type="date" id="dari" name="dari" class="form-control" value="<?php echo $dari; ?>">
            </div>
            <div>
                <label for="sampai">Sampai</label>
                <input type="date" id="sampai" name="sampai" class="form-control" value="<?php echo $sampai; ?>">
            </div>
            <button type="submit" class="btn btn-primary">Tampilkan</button>
        </form>
    </div>
</div>

<div class="card" id="laporan">
    <div class="card-header">
        <h3>Periode <?php echo date('d/m/Y', strtotime($dari)); ?> sampai <?php echo date('d/m/Y', strtotime($sampai)); ?></h3>
    </div>
    <div class="card-body">
        <div class="table-container">
            <table class="table" id="laporanTable">
                <thead>
                    <tr>
                        <th>Kode</th>
                        <th>Nama Barang</th>
                        <th>Satuan</th>
                        <th>Stok Awal</th>
                        <th>Masuk</th>
                        <th>Keluar</th>
                        <th>Koreksi</th>
                        <th>Stok Akhir</th>
                    </tr>
                </thead>
                <tbody>
                    <?php foreach ($laporan as $baris): ?>
                        <tr>
                            <td><?php echo e($baris['kode_item']); ?></td>
                            <td><?php echo e($baris['nama_item']); ?></td>
                            <td><?php echo e($baris['satuan']); ?></td>
                            <td><?php echo $baris['awal']; ?></td>
                            <td><?php echo $baris['masuk']; ?></td>
                            <td><?php echo $baris['keluar']; ?></td>
                            <td><?php echo $baris['koreksi']; ?></td>
                            <td><?php echo $baris['akhir']; ?></td>
                        </tr>
                    <?php endforeach; ?>
                </tbody>
            </table>
        </div>
    </div>
</div>
