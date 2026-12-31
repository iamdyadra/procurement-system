<?php
// Fungsi bantu keamanan dan pesan, dipakai semua halaman.

function e($teks) {
    return htmlspecialchars((string) $teks, ENT_QUOTES, 'UTF-8');
}

function csrfToken() {
    if (empty($_SESSION['csrf'])) {
        $_SESSION['csrf'] = bin2hex(random_bytes(32));
    }
    return $_SESSION['csrf'];
}

function csrfField() {
    return '<input type="hidden" name="csrf" value="' . e(csrfToken()) . '">';
}

/** Hentikan permintaan POST yang tidak berasal dari form aplikasi ini. */
function cekCsrf() {
    $kiriman = $_POST['csrf'] ?? '';
    if (!is_string($kiriman) || !hash_equals(csrfToken(), $kiriman)) {
        http_response_code(403);
        exit('Sesi form sudah habis. Muat ulang halaman lalu coba lagi.');
    }
}

/** Simpan pesan untuk ditampilkan sekali, lalu pindah ke daftar halaman itu. */
function pindahDenganPesan($page, $pesan, $tipe) {
    $_SESSION['pesan'] = ['teks' => $pesan, 'tipe' => $tipe];
    header('Location: ?page=' . urlencode($page));
    exit;
}

function ambilPesan() {
    $pesan = $_SESSION['pesan'] ?? null;
    unset($_SESSION['pesan']);
    return $pesan;
}

/** Tombol aksi yang mengubah data, dikirim lewat POST. */
function tombolAksi($page, $action, $id, $label, $kelas, $konfirmasi) {
    return '<form method="POST" action="?page=' . e($page) . '&amp;action=' . e($action) . '" style="display:inline"'
        . ' data-konfirmasi="' . e($konfirmasi) . '">'
        . csrfField()
        . '<input type="hidden" name="id" value="' . e($id) . '">'
        . '<button type="submit" class="btn ' . e($kelas) . ' btn-sm">' . e($label) . '</button></form>';
}
