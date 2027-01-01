# Sistem Pengadaan Koperasi

Aplikasi web untuk mencatat barang, stok, dan transaksi pengadaan di koperasi pegawai. Dibuat dengan PHP tanpa framework dan MySQL, sebagai project belajar.

![Dashboard: jumlah data, stok menipis, dan transaksi terbaru](docs/dashboard.png)

## Yang bisa dilakukan

- **Stok menipis:** barang yang stoknya sudah di bawah atau sama dengan stok minimum muncul di dashboard.
- **Barang masuk:** penerimaan dari supplier dicatat dengan jumlah dan nomor surat jalan.
- **Cek fisik:** hasil hitung fisik dibandingkan dengan stok sistem, lalu selisihnya dicatat sebagai koreksi.
- **Riwayat dan laporan:** setiap perubahan stok tercatat dengan waktu dan petugasnya. Laporan per periode bisa dicetak atau diunduh sebagai CSV.
- **Transaksi:** satu transaksi bisa berisi banyak barang, dengan diskon, pajak, dan cetak.
- **Data master:** barang, customer, sales, dan petugas.
- **Dua level akses:** admin dan operator. Hanya admin yang bisa mengelola petugas.

![Form transaksi dengan daftar barang dan total](docs/transaksi.png)

## Aturan stok

| Kejadian | Stok |
|---|---|
| Transaksi disimpan sebagai draft | Tidak berubah |
| Draft dikonfirmasi | Berkurang sesuai qty |
| Stok tidak cukup | Konfirmasi ditolak, tidak ada yang berubah |
| Transaksi terkonfirmasi dihapus | Dikembalikan |
| Barang masuk dari supplier | Bertambah |
| Cek fisik berbeda dengan sistem | Disamakan dengan hasil hitung fisik |

Semua perubahan stok lewat satu fungsi, `ubahStok` di `classes/Database.php`, yang sekaligus menulis riwayatnya. Karena itu, di laporan selalu berlaku: stok awal + masuk - keluar + koreksi = stok akhir.

![Laporan stok per periode](docs/laporan.png)

Transaksi yang sudah dikonfirmasi tidak bisa diubah atau dikonfirmasi ulang, jadi stok tidak terpotong dua kali. Harga dan total dihitung di server dari data barang, bukan dari angka yang dikirim browser.

## Menjalankan

Butuh PHP 7.4 atau lebih baru dan MySQL atau MariaDB. Paling gampang memakai [Laragon](https://laragon.org) atau XAMPP.

1. Taruh folder ini di `C:\laragon\www` atau `htdocs`.
2. Import `sql/database.sql` lewat phpMyAdmin. Database `koperasi_pengadaan` dan data contohnya dibuat otomatis.
3. Buka `http://localhost/procurement-system/`.
4. Masuk dengan salah satu akun demo di bawah.

### Akun demo

| Username | Password | Bisa membuka |
| --- | --- | --- |
| `admin` | `admin123` | Semua menu, termasuk Petugas |
| `operator` | `operator123` | Semua menu kecuali Petugas |

Kedua akun ini cuma ada di data contoh `sql/database.sql`. Ganti password-nya di menu Petugas sebelum dipakai di luar komputer sendiri.

Kalau akun MySQL-nya bukan `root` tanpa password, ubah `config/database.php` atau isi environment variable `DB_HOST`, `DB_USER`, `DB_PASS`, dan `DB_NAME`.

Database dari versi lama perlu diimport ulang, karena cara menyimpan password dan struktur tabelnya sudah berubah.

## Keamanan

- Password disimpan dengan `password_hash`.
- Query yang memakai input pengguna memakai prepared statement.
- Semua form memakai token CSRF. Hapus dan konfirmasi hanya lewat POST.

## Isi folder

- `classes/`: satu class per tabel. Aturan stok ada di `Transaction.php` dan `Stok.php`.
- `views/`: halaman per menu.
- `config/`: koneksi database dan fungsi keamanan.
- `sql/database.sql`: struktur tabel dan data contoh.

## Batasan

Belum ada retur barang, pesanan pembelian ke supplier, dan persetujuan bertingkat. Tanggal di laporan mengikuti waktu perubahan stok dicatat, bukan tanggal di transaksi.
